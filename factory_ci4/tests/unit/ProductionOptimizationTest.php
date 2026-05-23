<?php

declare(strict_types=1);

use App\Models\OrderItemModel;
use App\Models\PrinterModel;
use App\Models\ProductModel;
use App\Models\ProductSpecModel;
use App\Models\ProductionJobItemModel;
use App\Models\ProductionJobModel;
use App\Services\JobAssignmentEvaluator;
use App\Services\PrinterMiddlewareService;
use App\Services\Production\JobAssigner;
use App\Services\ProductionJobFromOrderService;
use CodeIgniter\Database\BaseConnection;
use CodeIgniter\Test\CIUnitTestCase;
use PHPUnit\Framework\MockObject\MockObject;
/**
 * Unit tests for Report #3 production assignment optimization.
 *
 * Covers multi-item job granularity (ProductionJobFromOrderService), cost-based
 * printer selection (JobAssignmentEvaluator), queue awareness via a_p, energy
 * weighting, material compatibility C(p,j), and rationale JSON consistency with
 * the documented total cost formula.
 *
 * @internal
 */
final class ProductionOptimizationTest extends CIUnitTestCase
{
    /**
     * CodeIgniter models forward select/where/orderBy to the query builder via __call;
     * PHPUnit cannot stub those on createMock(), so we add stub methods with no DB.
     *
     * @param class-string $className
     * @param list<string> $onlyNative methods declared on BaseModel / Model
     * @param list<string> $builderAliases chainable builder facades from Model docblocks
     *
     * @return MockObject&T
     *
     * @template T of object
     */
    private function mockCodeIgniterModel(string $className, array $onlyNative, array $builderAliases): object
    {
        $mock = $this->getMockBuilder($className)
            ->disableOriginalConstructor()
            ->onlyMethods($onlyNative)
            ->addMethods($builderAliases)
            ->getMock();

        foreach ($builderAliases as $method) {
            $mock->method($method)->willReturnSelf();
        }

        return $mock;
    }

    /**
     * @param array<string, array{type: string}> $serialToLoadedType keyed by network_serial
     */
    private function createPrinterMiddlewareMock(array $serialToLoadedType): PrinterMiddlewareService
    {
        $mock = $this->createMock(PrinterMiddlewareService::class);
        $mock->method('getPrinterState')->willReturnCallback(static function (string $serial) use ($serialToLoadedType): ?array {
            $key = trim($serial);
            if ($key === '' || ! isset($serialToLoadedType[$key])) {
                return null;
            }

            return [
                'materials' => [
                    ['type' => $serialToLoadedType[$key]['type']],
                ],
            ];
        });

        return $mock;
    }

    /**
     * @param array<string, mixed> $jobRow
     * @param list<array<string, mixed>> $items
     * @param list<array<string, mixed>> $printers
     * @param list<array<string, mixed>> $activeJobsForAvailability
     */
    private function createEvaluatorWithMocks(
        int $jobId,
        array $jobRow,
        array $items,
        array $printers,
        array $activeJobsForAvailability,
        PrinterMiddlewareService $middleware,
    ): JobAssignmentEvaluator {
        /** @var ProductionJobModel&MockObject $jobModel */
        $jobModel = $this->mockCodeIgniterModel(ProductionJobModel::class, ['find', 'findAll'], ['select', 'where', 'whereIn']);
        $jobModel->method('find')->with($jobId)->willReturn($jobRow);
        $jobModel->method('findAll')->willReturn($activeJobsForAvailability);

        /** @var PrinterModel&MockObject $printerModel */
        $printerModel = $this->mockCodeIgniterModel(PrinterModel::class, ['findAll'], ['orderBy']);
        $printerModel->method('findAll')->willReturn($printers);

        /** @var ProductionJobItemModel&MockObject $itemModel */
        $itemModel = $this->mockCodeIgniterModel(ProductionJobItemModel::class, ['findAll'], ['where']);
        $itemModel->method('findAll')->willReturn($items);

        return new JobAssignmentEvaluator($middleware, $jobModel, $printerModel, $itemModel);
    }

    /**
     * Asserts each scored printer row matches total_cost = w_j * (a_p + t_j) + energy_cost.
     *
     * @param array<string, mixed> $rationale
     */
    private function assertRationaleMathMatchesFormula(array $rationale): void
    {
        $this->assertArrayHasKey('scores', $rationale);
        $scores = $rationale['scores'];
        $this->assertIsArray($scores);

        foreach ($scores as $row) {
            if (! is_array($row) || empty($row['compatible'])) {
                continue;
            }

            $wJ = (float) ($row['w_j'] ?? 0);
            $aP = (float) ($row['a_p'] ?? 0);
            $tJ = (float) ($row['t_j'] ?? 0);
            $energyCost = (float) ($row['energy_cost'] ?? 0);
            $weighted = $row['weighted_time_term'] ?? null;
            $cost = $row['cost'] ?? null;

            $this->assertNotNull($weighted, 'weighted_time_term must be set for compatible printers');
            $this->assertNotNull($cost, 'cost must be set for compatible printers');

            $expectedWeighted = $wJ * ($aP + $tJ);
            $this->assertEqualsWithDelta(
                $expectedWeighted,
                (float) $weighted,
                0.0001,
                'weighted_time_term must equal w_j * (a_p + t_j)',
            );

            $this->assertEqualsWithDelta(
                $expectedWeighted + $energyCost,
                (float) $cost,
                0.0001,
                'total cost must equal weighted_time_term + energy_cost',
            );
        }
    }

    private function basePrinter(int $id, string $name, string $printerModelName, string $serial): array
    {
        return [
            'id' => $id,
            'name' => $name,
            'printer_model' => $printerModelName,
            'network_serial' => $serial,
            'build_x_mm' => 256.0,
            'build_y_mm' => 256.0,
            'build_z_mm' => 256.0,
            'has_ams' => 0,
            'status' => 'idle',
        ];
    }

    /**
     * Scenario A: one order with three distinct lines yields three planned production jobs
     * (one job per line), using mocked ProductSpecModel and ProductionJobModel consumers.
     */
    public function testScenarioAGranularityThreeOrderLinesYieldThreePlannedJobs(): void
    {
        $orderId = 9001;
        $lines = [
            ['id' => 101, 'quantity' => 1, 'external_product_id' => 5001, 'sku' => 'sku-a', 'product_name' => 'Part A'],
            ['id' => 102, 'quantity' => 1, 'external_product_id' => 5002, 'sku' => 'sku-b', 'product_name' => 'Part B'],
            ['id' => 103, 'quantity' => 1, 'external_product_id' => 5003, 'sku' => 'sku-c', 'product_name' => 'Part C'],
        ];

        /** @var OrderItemModel&MockObject $orderItemModel */
        $orderItemModel = $this->mockCodeIgniterModel(OrderItemModel::class, ['findAll'], ['where', 'orderBy']);
        $orderItemModel->method('findAll')->willReturn($lines);

        /** @var ProductionJobItemModel&MockObject $jobItemModel */
        $jobItemModel = $this->mockCodeIgniterModel(ProductionJobItemModel::class, ['first'], ['where']);
        $jobItemModel->method('first')->willReturn(null);

        $productRows = [
            ['id' => 201],
            ['id' => 202],
            ['id' => 203],
        ];
        $productCall = 0;
        /** @var ProductModel&MockObject $productModel */
        $productModel = $this->mockCodeIgniterModel(ProductModel::class, ['first'], ['where']);
        $productModel->method('first')->willReturnCallback(static function () use (&$productCall, $productRows) {
            return $productRows[$productCall++ % 3];
        });

        $specRows = [
            [
                'required_material_type' => 'PLA',
                'estimated_time' => 15,
                'ams' => 0,
                'size_x' => 10,
                'size_y' => 10,
                'size_z' => 10,
            ],
            [
                'required_material_type' => 'PLA',
                'estimated_time' => 20,
                'ams' => 0,
                'size_x' => 12,
                'size_y' => 12,
                'size_z' => 12,
            ],
            [
                'required_material_type' => 'PETG',
                'estimated_time' => 25,
                'ams' => 0,
                'size_x' => 8,
                'size_y' => 8,
                'size_z' => 8,
            ],
        ];
        $specCall = 0;
        /** @var ProductSpecModel&MockObject $specModel */
        $specModel = $this->mockCodeIgniterModel(ProductSpecModel::class, ['first'], ['where', 'orderBy']);
        $specModel->method('first')->willReturnCallback(static function () use (&$specCall, $specRows) {
            return $specRows[$specCall++ % 3];
        });

        $svc = new ProductionJobFromOrderService(
            $orderItemModel,
            $jobItemModel,
            null,
            $specModel,
            $productModel,
        );

        $planned = $svc->planPendingProductionJobs($orderId);
        $this->assertCount(3, $planned, 'Three distinct order lines without existing jobs must plan three production jobs.');

        $preview = $svc->previewJobCreation($orderId);
        $this->assertSame(3, $preview['lines_missing_jobs']);
        $this->assertSame(3, $preview['job_count_to_create']);
        $this->assertTrue($preview['can_create']);
    }

    /**
     * Scenario B: higher a_p on the more efficient printer must outweigh lower wattage; P1S idle wins.
     */
    public function testScenarioBQueueAwarenessSelectsIdlePrinterDespiteHigherWatts(): void
    {
        $jobId = 501;
        $jobRow = [
            'id' => $jobId,
            'status' => 'PENDING',
            'estimated_minutes' => 20,
            'priority' => 0,
            'printer_id' => null,
        ];
        $items = [
            ['material_type' => 'PLA', 'requires_ams' => 0, 'bbox_x_mm' => 0, 'bbox_y_mm' => 0, 'bbox_z_mm' => 0],
        ];
        $printers = [
            $this->basePrinter(1, 'Unit-A1', 'Bambu Lab A1 mini', 'serial-a1'),
            $this->basePrinter(2, 'Unit-P1S', 'Bambu Lab P1S', 'serial-p1s'),
        ];
        $active = [
            ['printer_id' => 1, 'estimated_minutes' => 120],
        ];

        $mw = $this->createPrinterMiddlewareMock([
            'serial-a1' => ['type' => 'PLA'],
            'serial-p1s' => ['type' => 'PLA'],
        ]);

        $evaluator = $this->createEvaluatorWithMocks($jobId, $jobRow, $items, $printers, $active, $mw);
        $out = $evaluator->evaluate($jobId);

        $this->assertSame(2, $out['selected_printer_id']);
        $this->assertRationaleMathMatchesFormula($out['rationale']);
    }

    /**
     * Scenario C: both idle, short job; lower-watt A1 mini must win when constraints match.
     */
    public function testScenarioCEnergyTradeOffFavorsLowerWattPrinterWhenIdle(): void
    {
        $jobId = 502;
        $jobRow = [
            'id' => $jobId,
            'status' => 'PENDING',
            'estimated_minutes' => 10,
            'priority' => 0,
            'printer_id' => null,
        ];
        $items = [
            ['material_type' => 'PLA', 'requires_ams' => 0, 'bbox_x_mm' => 0, 'bbox_y_mm' => 0, 'bbox_z_mm' => 0],
        ];
        $printers = [
            $this->basePrinter(1, 'Unit-A1', 'Bambu Lab A1 mini', 'serial-a1'),
            $this->basePrinter(2, 'Unit-P1S', 'Bambu Lab P1S', 'serial-p1s'),
        ];

        $mw = $this->createPrinterMiddlewareMock([
            'serial-a1' => ['type' => 'PLA'],
            'serial-p1s' => ['type' => 'PLA'],
        ]);

        $evaluator = $this->createEvaluatorWithMocks($jobId, $jobRow, $items, $printers, [], $mw);
        $out = $evaluator->evaluate($jobId);

        $this->assertSame(1, $out['selected_printer_id']);
        $this->assertRationaleMathMatchesFormula($out['rationale']);
    }

    /**
     * Scenario D: material mismatch marks C(p,j) as failed; only PLA-loaded printer is eligible.
     */
    public function testScenarioDMaterialCompatibilityExcludesMismatchedFilament(): void
    {
        $jobId = 503;
        $jobRow = [
            'id' => $jobId,
            'status' => 'PENDING',
            'estimated_minutes' => 30,
            'priority' => 0,
            'printer_id' => null,
        ];
        $items = [
            ['material_type' => 'PLA', 'requires_ams' => 0, 'bbox_x_mm' => 0, 'bbox_y_mm' => 0, 'bbox_z_mm' => 0],
        ];
        $printers = [
            $this->basePrinter(1, 'Unit-PETG', 'Bambu Lab A1 mini', 'serial-petg'),
            $this->basePrinter(2, 'Unit-PLA', 'Bambu Lab P1S', 'serial-pla'),
        ];

        $mw = $this->createPrinterMiddlewareMock([
            'serial-petg' => ['type' => 'PETG'],
            'serial-pla' => ['type' => 'PLA'],
        ]);

        $evaluator = $this->createEvaluatorWithMocks($jobId, $jobRow, $items, $printers, [], $mw);
        $out = $evaluator->evaluate($jobId);

        $this->assertSame(2, $out['selected_printer_id']);

        $rowsById = [];
        foreach ($out['printers'] as $pRow) {
            $rowsById[(int) $pRow['id']] = $pRow;
        }

        $this->assertFalse($rowsById[1]['compatible']);
        $this->assertSame('Material', $rowsById[1]['reason']);
        $this->assertFalse($rowsById[1]['c_details']['material_ok']);

        $this->assertTrue($rowsById[2]['compatible']);
        $this->assertRationaleMathMatchesFormula($out['rationale']);
    }

    /**
     * JobAssigner must persist the evaluator rationale as assignment_rationale on assign.
     */
    public function testJobAssignerPersistsEvaluatorRationaleOnAssignment(): void
    {
        $jobId = 601;
        $jobRow = [
            'id' => $jobId,
            'status' => 'PENDING',
            'estimated_minutes' => 10,
            'priority' => 0,
            'printer_id' => null,
        ];
        $printerRow = $this->basePrinter(2, 'Unit-P1S', 'Bambu Lab P1S', 'serial-p1s');

        $rationale = [
            'version' => 2,
            'chosen_printer_id' => 2,
            'scores' => [],
        ];

        $evaluation = [
            'selected_printer_id' => 2,
            'rationale' => $rationale,
        ];

        $evaluator = $this->createMock(JobAssignmentEvaluator::class);
        $evaluator->expects($this->once())->method('evaluate')->with($jobId)->willReturn($evaluation);

        /** @var ProductionJobModel&MockObject $jobModel */
        $jobModel = $this->getMockBuilder(ProductionJobModel::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['find', 'update'])
            ->getMock();
        $jobModel->method('find')->with($jobId)->willReturn($jobRow);

        $capturedRationale = null;
        $jobModel->expects($this->exactly(1))->method('update')->with(
            $jobId,
            $this->callback(static function (array $data) use (&$capturedRationale): bool {
                if (! isset($data['assignment_rationale'])) {
                    return false;
                }
                $capturedRationale = $data['assignment_rationale'];

                return isset($data['printer_id'], $data['status'])
                    && (int) $data['printer_id'] === 2
                    && $data['status'] === 'ASSIGNED';
            }),
        )->willReturn(true);

        /** @var PrinterModel&MockObject $printerModel */
        $printerModel = $this->getMockBuilder(PrinterModel::class)
            ->disableOriginalConstructor()
            ->onlyMethods(['find', 'update'])
            ->getMock();
        $printerModel->method('find')->with(2)->willReturn($printerRow);
        $printerModel->expects($this->once())->method('update')->willReturn(true);

        $db = $this->createMock(BaseConnection::class);
        $db->expects($this->once())->method('transStart');
        $db->expects($this->once())->method('transComplete');
        $db->method('transStatus')->willReturn(true);

        $assigner = new JobAssigner($jobModel, $printerModel, $evaluator, $db);
        $result = $assigner->assignJob($jobId);

        $this->assertTrue($result['assigned']);
        $this->assertSame($rationale, $capturedRationale);
    }
}
