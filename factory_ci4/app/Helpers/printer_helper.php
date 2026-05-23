<?php

if (! function_exists('printer_model_options')) {
    function printer_model_options(): array
    {
        return [
            'Bambu Lab A1' => 'Bambu Lab A1',
            'Bambu Lab A1 Mini' => 'Bambu Lab A1 Mini',
            'Bambu Lab P1S' => 'Bambu Lab P1S',
            'Bambu Lab X1 Carbon' => 'Bambu Lab X1 Carbon',
            'Bambu Lab X1E' => 'Bambu Lab X1E',
            'Bambu Lab P2S' => 'Bambu Lab P2S',
            'Bambu Lab H2S' => 'Bambu Lab H2S',
            'Bambu Lab H2D' => 'Bambu Lab H2D',
            'Bambu Lab H2C' => 'Bambu Lab H2C',
            'Bambu Lab X2D' => 'Bambu Lab X2D',
        ];
    }
}

if (! function_exists('printer_nozzle_options')) {
    function printer_nozzle_options(): array
    {
        return [
            '0.2' => '0.2',
            '0.4' => '0.4',
            '0.6' => '0.6',
            '0.8' => '0.8',
        ];
    }
}

if (! function_exists('normalize_printer_model')) {
    function normalize_printer_model(?string $model): string
    {
        $model = trim((string) $model);

        $legacyMap = [
            'BambuLab A1' => 'Bambu Lab A1',
            'BambuLab A1 Mini' => 'Bambu Lab A1 Mini',
            'BambuLab P1S' => 'Bambu Lab P1S',
            'BambuLab X1 Carbon' => 'Bambu Lab X1 Carbon',
            'BambuLab X1E' => 'Bambu Lab X1E',
            'BambuLab P2S' => 'Bambu Lab P2S',
            'BambuLab H2S' => 'Bambu Lab H2S',
            'BambuLab H2D' => 'Bambu Lab H2D',
            'BambuLab H2C' => 'Bambu Lab H2C',
            'BambuLab X2D' => 'Bambu Lab X2D',
        ];

        return $legacyMap[$model] ?? $model;
    }
}

if (! function_exists('printer_build_volume_map')) {
    function printer_build_volume_map(): array
    {
        return [
            'Bambu Lab A1' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab P1S' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab X1 Carbon' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab X1E' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab P2S' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab H2S' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab H2D' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab H2C' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab X2D' => ['x' => 256, 'y' => 256, 'z' => 256],
            'Bambu Lab A1 Mini' => ['x' => 180, 'y' => 180, 'z' => 180],
        ];
    }
}

if (! function_exists('printer_build_volume_for_model')) {
    function printer_build_volume_for_model(?string $model): array
    {
        $normalizedModel = normalize_printer_model($model);
        $map = printer_build_volume_map();

        return $map[$normalizedModel] ?? ['x' => 256, 'y' => 256, 'z' => 256];
    }
}

if (! function_exists('printer_default_nozzle_diameter')) {
    function printer_default_nozzle_diameter(): string
    {
        return '0.4';
    }
}

if (! function_exists('getSlotCount')) {
    function getSlotCount(array $printer): int
    {
        return ! empty($printer['has_ams']) ? 4 : 1;
    }
}