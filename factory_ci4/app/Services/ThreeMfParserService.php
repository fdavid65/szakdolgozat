<?php

namespace App\Services;

use ZipArchive;

class ThreeMfParserService
{
    public function parse(string $filePath): array
    {
        $result = [
            'estimated_minutes' => null,
            'filament_required_g' => null,
            'material_type' => null,
            'source_file' => null,
        ];

        if ($filePath === '' || ! is_file($filePath)) {
            return $result;
        }

        if (! class_exists(ZipArchive::class)) {
            return $result;
        }

        $archive = new ZipArchive();
        if ($archive->open($filePath) !== true) {
            return $result;
        }

        try {
            $entries = $this->collectEntries($archive);

            foreach ($entries as $entry) {
                $this->extractFromContent($entry['content'], $entry['name'], $result);

                if ($this->isComplete($result)) {
                    break;
                }
            }
        } finally {
            $archive->close();
        }

        return $result;
    }

    private function collectEntries(ZipArchive $archive): array
    {
        $candidates = [];

        for ($index = 0; $index < $archive->numFiles; $index++) {
            $stat = $archive->statIndex($index);
            if (! is_array($stat)) {
                continue;
            }

            $name = (string) ($stat['name'] ?? '');
            if ($name === '' || str_ends_with($name, '/')) {
                continue;
            }

            $extension = strtolower(pathinfo($name, PATHINFO_EXTENSION));
            if (! in_array($extension, ['json', 'config', 'xml', 'txt'], true)) {
                continue;
            }

            $priority = 0;
            $normalizedName = strtolower($name);
            if (str_contains($normalizedName, 'slice_info')) {
                $priority = 100;
            } elseif (preg_match('/plate_\d+\.json$/i', $name) === 1) {
                $priority = 90;
            } elseif (str_contains($normalizedName, 'project_settings')) {
                $priority = 80;
            } elseif (str_contains($normalizedName, 'model_settings')) {
                $priority = 70;
            } elseif (str_contains($normalizedName, 'metadata')) {
                $priority = 60;
            } elseif ($extension === 'config') {
                $priority = 50;
            }

            $content = $archive->getFromIndex($index);
            if ($content === false || $content === '') {
                continue;
            }

            $candidates[] = [
                'name' => $name,
                'priority' => $priority,
                'content' => $content,
            ];
        }

        usort($candidates, static function (array $left, array $right): int {
            return ($right['priority'] <=> $left['priority']) ?: strcmp($left['name'], $right['name']);
        });

        return $candidates;
    }

    private function extractFromContent(string $content, string $sourceName, array &$result): void
    {
        $decoded = $this->decodeContent($content);

        if (is_array($decoded) || is_object($decoded)) {
            $this->applyStructuredPayload($decoded, $sourceName, $result);
        }

        $this->applyRawFallbacks($content, $sourceName, $result);
    }

    private function decodeContent(string $content): array|object|null
    {
        $trimmed = ltrim($content);
        if ($trimmed === '') {
            return null;
        }

        if ($trimmed[0] === '{' || $trimmed[0] === '[') {
            $decoded = json_decode($content, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        if ($trimmed[0] === '<') {
            $xml = @simplexml_load_string($content, 'SimpleXMLElement', LIBXML_NOCDATA);
            if ($xml !== false) {
                return $this->xmlToArray($xml);
            }
        }

        return null;
    }

    private function xmlToArray(\SimpleXMLElement $element): array|string
    {
        $children = $element->children();
        $attributes = [];

        foreach ($element->attributes() as $name => $value) {
            $attributes[(string) $name] = (string) $value;
        }

        $result = [];
        if ($attributes !== []) {
            $result['@attributes'] = $attributes;
        }

        foreach ($children as $childName => $childElement) {
            $childValue = $this->xmlToArray($childElement);

            if (array_key_exists($childName, $result)) {
                if (! is_array($result[$childName]) || ! array_is_list($result[$childName])) {
                    $result[$childName] = [$result[$childName]];
                }

                $result[$childName][] = $childValue;
                continue;
            }

            $result[$childName] = $childValue;
        }

        $text = trim((string) $element);
        if ($text !== '') {
            if ($result === []) {
                return $text;
            }

            $result['@value'] = $text;
        }

        return $result;
    }

    private function applyStructuredPayload(array|object $payload, string $sourceName, array &$result): void
    {
        if ($result['material_type'] === null) {
            $material = $this->findValueByKeys($payload, ['material_type', 'materialtype', 'filament_type', 'filamenttype', 'filament_material', 'filamentmaterial', 'material_name', 'materialname', 'material']);
            $normalized = $this->normalizeMaterialType($material);
            if ($normalized !== null) {
                $result['material_type'] = $normalized;
                $result['source_file'] = $sourceName;
            }
        }

        if ($result['filament_required_g'] === null) {
            $filament = $this->findValueByKeys($payload, ['filament_total_g', 'filamenttotalg', 'filament_g', 'filamentg', 'material_weight_g', 'materialweightg', 'weight_g', 'weightg', 'filament_used_g', 'filamentusedg']);
            $grams = $this->normalizeGrams($filament);
            if ($grams !== null) {
                $result['filament_required_g'] = $grams;
                $result['source_file'] = $sourceName;
            }
        }

        if ($result['estimated_minutes'] === null) {
            $time = $this->findValueByKeys($payload, ['estimated_time', 'estimatedtime', 'print_time', 'printtime', 'printing_time', 'printingtime', 'total_time', 'totaltime', 'estimated_minutes', 'estimatedminutes', 'duration_minutes', 'durationminutes']);
            $minutes = $this->normalizeMinutes($time);
            if ($minutes !== null) {
                $result['estimated_minutes'] = $minutes;
                $result['source_file'] = $sourceName;
            }
        }
    }

    private function applyRawFallbacks(string $content, string $sourceName, array &$result): void
    {
        if ($result['material_type'] === null && preg_match('/\b(PLA\+?|PETG|ABS|ASA|TPU|PVA|PA12|PA6|PC|HIPS|PET)\b/i', $content, $matches) === 1) {
            $result['material_type'] = strtoupper($matches[1]);
            $result['source_file'] = $sourceName;
        }

        if ($result['filament_required_g'] === null && preg_match('/(?:filament|material|weight|mass)[^0-9]{0,40}(\d+(?:[.,]\d+)?)\s*g/i', $content, $matches) === 1) {
            $grams = $this->normalizeGrams($matches[1]);
            if ($grams !== null) {
                $result['filament_required_g'] = $grams;
                $result['source_file'] = $sourceName;
            }
        }

        if ($result['estimated_minutes'] === null && preg_match('/(?:estimated|print|printing|slice|time|duration)[^0-9]{0,40}((?:\d+\s*h\s*)?(?:\d+\s*m\s*)?(?:\d+\s*s\s*)?|\d{1,3}:\d{2}(?::\d{2})?|\d+(?:[.,]\d+)?)/i', $content, $matches) === 1) {
            $minutes = $this->normalizeMinutes($matches[1]);
            if ($minutes !== null) {
                $result['estimated_minutes'] = $minutes;
                $result['source_file'] = $sourceName;
            }
        }
    }

    private function findValueByKeys(array|object $payload, array $needleKeys): mixed
    {
        $normalizedNeedles = array_fill_keys(array_map([$this, 'normalizeKey'], $needleKeys), true);

        return $this->walkForKey($payload, $normalizedNeedles);
    }

    private function walkForKey(array|object $payload, array $needleKeys): mixed
    {
        if (is_object($payload)) {
            $payload = get_object_vars($payload);
        }

        foreach ($payload as $key => $value) {
            $normalizedKey = $this->normalizeKey((string) $key);
            if (isset($needleKeys[$normalizedKey])) {
                return $value;
            }

            if (is_array($value) || is_object($value)) {
                $found = $this->walkForKey($value, $needleKeys);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }

    private function normalizeKey(string $key): string
    {
        return preg_replace('/[^a-z0-9]/', '', strtolower($key)) ?? '';
    }

    private function normalizeMaterialType(mixed $value): ?string
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        $text = preg_replace('/\s+/', ' ', $text) ?: $text;

        return strtoupper($text);
    }

    private function normalizeGrams(mixed $value): ?int
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_float($value)) {
            return $value > 0 ? (int) round($value) : null;
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)/', $text, $matches) !== 1) {
            return null;
        }

        $number = (float) str_replace(',', '.', $matches[1]);

        return $number > 0 ? (int) round($number) : null;
    }

    private function normalizeMinutes(mixed $value): ?int
    {
        if (is_array($value)) {
            $value = reset($value);
        }

        if (is_int($value)) {
            return $value > 0 ? $value : null;
        }

        if (is_float($value)) {
            return $value > 0 ? (int) round($value) : null;
        }

        if (! is_scalar($value)) {
            return null;
        }

        $text = trim((string) $value);
        if ($text === '') {
            return null;
        }

        if (preg_match('/^(\d+)\s*:\s*(\d{1,2})(?:\s*:\s*(\d{1,2}))?$/', $text, $matches) === 1) {
            $hours = (int) $matches[1];
            $minutes = (int) $matches[2];
            $seconds = isset($matches[3]) ? (int) $matches[3] : 0;

            return (int) round(($hours * 3600 + $minutes * 60 + $seconds) / 60);
        }

        $hours = 0.0;
        $minutes = 0.0;
        $seconds = 0.0;
        $matched = false;

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*h/i', $text, $matches) === 1) {
            $hours = (float) str_replace(',', '.', $matches[1]);
            $matched = true;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*m/i', $text, $matches) === 1) {
            $minutes = (float) str_replace(',', '.', $matches[1]);
            $matched = true;
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)\s*s/i', $text, $matches) === 1) {
            $seconds = (float) str_replace(',', '.', $matches[1]);
            $matched = true;
        }

        if ($matched) {
            return (int) round($hours * 60 + $minutes + ($seconds / 60));
        }

        if (preg_match('/(\d+(?:[.,]\d+)?)/', $text, $matches) === 1) {
            $number = (float) str_replace(',', '.', $matches[1]);
            if ($number <= 0) {
                return null;
            }

            if ($number > 300) {
                return (int) round($number / 60);
            }

            return (int) round($number);
        }

        return null;
    }

    private function isComplete(array $result): bool
    {
        return $result['estimated_minutes'] !== null
            && $result['filament_required_g'] !== null
            && $result['material_type'] !== null;
    }
}