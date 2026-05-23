<?php

declare(strict_types=1);

/**
 * Asset helpers for optimized static file delivery.
 */

if (! function_exists('minify_css_string')) {
    /**
     * Minify CSS: strip block comments and collapse whitespace outside of
     * quoted strings and url(...) (including data URIs).
     */
    function minify_css_string(string $css): string
    {
        $findClosingParen = static function (string $subject, int $openParen): int {
            $depth = 1;
            $length = strlen($subject);
            $i = $openParen + 1;

            while ($i < $length) {
                $c = $subject[$i];

                if ($c === '/' && $i + 1 < $length && $subject[$i + 1] === '*') {
                    $end = strpos($subject, '*/', $i + 2);
                    if ($end === false) {
                        return $openParen;
                    }
                    $i = $end + 2;

                    continue;
                }

                if ($c === '"' || $c === "'") {
                    $quote = $c;
                    $i++;
                    while ($i < $length) {
                        if ($subject[$i] === '\\' && $i + 1 < $length) {
                            $i += 2;

                            continue;
                        }
                        if ($subject[$i] === $quote) {
                            $i++;

                            break;
                        }
                        $i++;
                    }

                    continue;
                }

                if ($c === '(') {
                    $depth++;
                } elseif ($c === ')') {
                    $depth--;
                    if ($depth === 0) {
                        return $i;
                    }
                }

                $i++;
            }

            return $openParen;
        };

        $segments = [];
        $length = strlen($css);
        $i = 0;
        $buffer = '';

        $flushBuffer = static function () use (&$buffer, &$segments): void {
            if ($buffer === '') {
                return;
            }

            $collapsed = preg_replace('/[\r\n\t\f\v]+/', ' ', $buffer);
            if (is_string($collapsed)) {
                $buffer = $collapsed;
            }

            $collapsed = preg_replace('/ {2,}/', ' ', $buffer);
            if (is_string($collapsed)) {
                $buffer = $collapsed;
            }

            $segments[] = $buffer;
            $buffer = '';
        };

        while ($i < $length) {
            if ($css[$i] === '/' && $i + 1 < $length && $css[$i + 1] === '*') {
                $flushBuffer();
                $end = strpos($css, '*/', $i + 2);
                $i = $end === false ? $length : $end + 2;

                continue;
            }

            if ($css[$i] === '"' || $css[$i] === "'") {
                $flushBuffer();
                $start = $i;
                $quote = $css[$i];
                $i++;
                while ($i < $length) {
                    if ($css[$i] === '\\' && $i + 1 < $length) {
                        $i += 2;

                        continue;
                    }
                    if ($css[$i] === $quote) {
                        $i++;

                        break;
                    }
                    $i++;
                }
                $segments[] = substr($css, $start, $i - $start);

                continue;
            }

            $tail = substr($css, $i);
            if (preg_match('/^url\s*\(/i', $tail) === 1) {
                $flushBuffer();
                $openParen = strpos($css, '(', $i);
                if ($openParen === false) {
                    $buffer .= $css[$i];
                    $i++;

                    continue;
                }
                $close = $findClosingParen($css, $openParen);
                $segments[] = substr($css, $i, $close - $i + 1);
                $i = $close + 1;

                continue;
            }

            $buffer .= $css[$i];
            $i++;
        }

        $flushBuffer();

        return implode('', $segments);
    }
}

if (! function_exists('minified_css')) {
    /**
     * Return a cache-busted URL for CSS. In production, serves or rebuilds a sibling `.min.css`.
     */
    function minified_css(string $filePath): string
    {
        if (! function_exists('base_url')) {
            helper('url');
        }

        $relative = ltrim($filePath, '/');
        $absolute = FCPATH . $relative;

        if (! is_file($absolute)) {
            return base_url($relative) . '?v=' . time();
        }

        $sourceMtime = (int) filemtime($absolute);
        $environment = defined('ENVIRONMENT') ? ENVIRONMENT : (string) ($_SERVER['CI_ENVIRONMENT'] ?? 'development');

        if ($environment !== 'production') {
            return base_url($relative) . '?v=' . $sourceMtime;
        }

        $minRelative = (string) preg_replace('/\.css$/i', '.min.css', $relative);
        $minAbsolute = FCPATH . $minRelative;

        $needsBuild = ! is_file($minAbsolute) || ((int) filemtime($minAbsolute)) < $sourceMtime;

        if ($needsBuild) {
            $raw = (string) file_get_contents($absolute);
            $minified = minify_css_string($raw);
            if (file_put_contents($minAbsolute, $minified) === false) {
                return base_url($relative) . '?v=' . $sourceMtime;
            }
        }

        return base_url($minRelative) . '?v=' . (string) filemtime($minAbsolute);
    }
}
