<?php

declare(strict_types=1);

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Manufacturing extends BaseConfig
{
    /**
     * Average power draw (watts) by printer model substring (keys lowercase).
     * Resolved with fuzzy matching: a lowercase printer_model containing the key wins; longest key wins ties.
     *
     * @var array<string, int>
     */
    public const PRINTER_POWER_SPECS = [
        'bambu lab x1 carbon' => 105,
        'bambu lab p1s' => 105,
        'bambu lab p1p' => 100,
        'bambu lab a1 mini' => 57,
        'bambu lab a1' => 95,
    ];

    public const DEFAULT_PRINTER_POWER_WATTS = 150;

    /**
     * Weight applied to energy (kWh) in the assignment cost: energy_cost = kWh * energyWeight.
     * Defaults to PRINT_ENERGY_PRICE_PER_KWH when set, otherwise 1.0.
     */
    public float $energyWeight;

    public function __construct()
    {
        parent::__construct();

        $fromEnv = env('PRINT_ENERGY_PRICE_PER_KWH');
        $this->energyWeight = is_numeric($fromEnv) ? (float) $fromEnv : 1.0;
    }

    public function wattsForPrinterModel(?string $printerModel): int
    {
        $haystack = strtolower(trim((string) $printerModel));
        if ($haystack === '') {
            return self::DEFAULT_PRINTER_POWER_WATTS;
        }

        $bestLength = -1;
        $bestWatts = null;

        foreach (self::PRINTER_POWER_SPECS as $needle => $watts) {
            $needleNorm = strtolower(trim((string) $needle));
            if ($needleNorm === '' || ! str_contains($haystack, $needleNorm)) {
                continue;
            }

            $len = strlen($needleNorm);
            if ($len > $bestLength) {
                $bestLength = $len;
                $bestWatts = (int) $watts;
            }
        }

        return $bestWatts ?? self::DEFAULT_PRINTER_POWER_WATTS;
    }
}
