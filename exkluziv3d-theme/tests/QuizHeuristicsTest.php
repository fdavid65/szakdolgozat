<?php

declare(strict_types=1);

/**
 * Standalone logic test for Gift Finder heuristics.
 *
 * Run:
 * php tests/QuizHeuristicsTest.php
 */

if (! defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

final class MockProduct
{
    private int $id;
    private string $name;
    private bool $inStock;

    public function __construct(int $id, string $name, bool $inStock)
    {
        $this->id = $id;
        $this->name = $name;
        $this->inStock = $inStock;
    }

    public function get_id(): int
    {
        return $this->id;
    }

    public function get_name(): string
    {
        return $this->name;
    }

    public function is_in_stock(): bool
    {
        return $this->inStock;
    }

    public function get_price_html(): string
    {
        return '$0.00';
    }
}

$GLOBALS['quiz_mock_products'] = [
    101 => new MockProduct(101, 'Product A (The Artist)', true),
    102 => new MockProduct(102, 'Product B (The Tool)', true),
    103 => new MockProduct(103, 'Product C (The All-rounder)', true),
];

$GLOBALS['quiz_mock_meta'] = [
    101 => [
        '_utility_score'     => 1,
        '_is_customizable'   => 'yes',
        '_print_time_hours'  => 48,
        '_target_groups'     => ['partner'],
    ],
    102 => [
        '_utility_score'     => 5,
        '_is_customizable'   => 'no',
        '_print_time_hours'  => 4,
        '_target_groups'     => ['friend'],
    ],
    103 => [
        '_utility_score'     => 3,
        '_is_customizable'   => 'yes',
        '_print_time_hours'  => 12,
        '_target_groups'     => ['partner', 'parent'],
    ],
];

$GLOBALS['quiz_mock_terms'] = [
    101 => ['memory', 'decor'],
    102 => ['utility', 'fun'],
    103 => ['memory', 'utility'],
];

if (! function_exists('add_action')) {
    function add_action($hook, $callback, $priority = 10, $accepted_args = 1): void
    {
    }
}

if (! function_exists('check_ajax_referer')) {
    function check_ajax_referer($action, $query_arg = false, $die = true): bool
    {
        return true;
    }
}

if (! function_exists('wc_clean')) {
    function wc_clean($var)
    {
        return $var;
    }
}

if (! function_exists('wp_unslash')) {
    function wp_unslash($value)
    {
        return $value;
    }
}

if (! function_exists('wp_send_json_error')) {
    function wp_send_json_error($data = null): void
    {
        throw new RuntimeException('wp_send_json_error called: ' . json_encode($data));
    }
}

if (! function_exists('wp_send_json_success')) {
    function wp_send_json_success($data = null): void
    {
        echo json_encode($data) . PHP_EOL;
    }
}

if (! function_exists('get_posts')) {
    function get_posts(array $args = []): array
    {
        return array_keys($GLOBALS['quiz_mock_products']);
    }
}

if (! function_exists('wc_get_product')) {
    function wc_get_product($product_id)
    {
        return $GLOBALS['quiz_mock_products'][$product_id] ?? null;
    }
}

if (! function_exists('get_post_meta')) {
    function get_post_meta($post_id, $key = '', $single = false)
    {
        $meta = $GLOBALS['quiz_mock_meta'][$post_id][$key] ?? null;
        if ($single) {
            return $meta;
        }

        return [$meta];
    }
}

if (! function_exists('taxonomy_exists')) {
    function taxonomy_exists($taxonomy): bool
    {
        return true;
    }
}

if (! function_exists('has_term')) {
    function has_term($term, $taxonomy, $post_id): bool
    {
        $terms = $GLOBALS['quiz_mock_terms'][$post_id] ?? [];
        return in_array($term, $terms, true);
    }
}

if (! function_exists('sanitize_text_field')) {
    function sanitize_text_field($str): string
    {
        return is_scalar($str) ? trim((string) $str) : '';
    }
}

if (! function_exists('sanitize_key')) {
    function sanitize_key($key): string
    {
        return preg_replace('/[^a-z0-9_\-]/', '', strtolower((string) $key)) ?? '';
    }
}

if (! function_exists('get_permalink')) {
    function get_permalink($post_id): string
    {
        return 'https://example.test/product/' . (int) $post_id;
    }
}

if (! function_exists('get_the_post_thumbnail_url')) {
    function get_the_post_thumbnail_url($post_id, $size = 'thumbnail'): string
    {
        return 'https://example.test/image/' . (int) $post_id . '.jpg';
    }
}

if (! function_exists('wc_placeholder_img_src')) {
    function wc_placeholder_img_src(): string
    {
        return 'https://example.test/image/placeholder.jpg';
    }
}

if (! function_exists('get_the_ID')) {
    function get_the_ID(): int
    {
        return 0;
    }
}

if (! function_exists('woocommerce_wp_select')) {
    function woocommerce_wp_select(array $args): void
    {
    }
}

if (! function_exists('woocommerce_wp_checkbox')) {
    function woocommerce_wp_checkbox(array $args): void
    {
    }
}

if (! function_exists('woocommerce_wp_text_input')) {
    function woocommerce_wp_text_input(array $args): void
    {
    }
}

if (! function_exists('checked')) {
    function checked($checked, $current = true, $display = true): string
    {
        return ((string) $checked === (string) $current) ? 'checked="checked"' : '';
    }
}

if (! function_exists('esc_attr')) {
    function esc_attr($text): string
    {
        return (string) $text;
    }
}

if (! function_exists('esc_html')) {
    function esc_html($text): string
    {
        return (string) $text;
    }
}

if (! function_exists('current_user_can')) {
    function current_user_can($capability, $object_id = null): bool
    {
        return true;
    }
}

if (! function_exists('update_post_meta')) {
    function update_post_meta($post_id, $meta_key, $meta_value, $prev_value = ''): bool
    {
        return true;
    }
}

if (! function_exists('wp_unslash')) {
    function wp_unslash($value)
    {
        return $value;
    }
}

require_once __DIR__ . '/../inc/quiz-engine.php';

function assert_true(bool $condition, string $message): void
{
    if (! $condition) {
        throw new RuntimeException('Assertion failed: ' . $message);
    }
}

/**
 * @return array{winner_name: string, winner_percentage: int, excluded: array<int, string>}
 */
function execute_scenario(string $scenarioName, array $survey): array
{
    $products = [];
    $maxScore = 0;
    $excluded = [];

    foreach ($GLOBALS['quiz_mock_products'] as $productId => $product) {
        if (! exkluziv3d_passes_hard_filters($product, $survey)) {
            $excluded[$productId] = $product->get_name();
            continue;
        }

        $score = exkluziv3d_calculate_product_score($product, $survey);
        $products[$productId] = [
            'name' => $product->get_name(),
            'score' => $score,
        ];
        $maxScore = max($maxScore, $score);
    }

    foreach ($products as $productId => $data) {
        $products[$productId]['match_percentage'] = exkluziv3d_normalize_score($data['score'], $maxScore);
    }

    uasort(
        $products,
        static function (array $a, array $b): int {
            return $b['match_percentage'] <=> $a['match_percentage'];
        }
    );

    $winner = reset($products);
    if (! is_array($winner)) {
        throw new RuntimeException('No winner found in scenario: ' . $scenarioName);
    }

    return [
        'winner_name' => (string) $winner['name'],
        'winner_percentage' => (int) $winner['match_percentage'],
        'excluded' => $excluded,
    ];
}

try {
    $scenarioUrgentPractical = execute_scenario(
        'Urgent & Practical',
        [
            'goal' => 'utility',
            'recipient' => 'friend',
            'style_priority' => 'function',
            'personalization' => 'no',
            'urgency' => '24',
        ]
    );

    assert_true(
        $scenarioUrgentPractical['winner_name'] === 'Product B (The Tool)',
        'Scenario 1 winner must be Product B.'
    );
    assert_true(
        in_array('Product A (The Artist)', $scenarioUrgentPractical['excluded'], true),
        'Scenario 1 must exclude Product A by hard filter.'
    );

    echo sprintf(
        "Scenario Urgent & Practical: Winner is %s with %d%%.%s",
        $scenarioUrgentPractical['winner_name'],
        $scenarioUrgentPractical['winner_percentage'],
        PHP_EOL
    );

    $scenarioSentimentalPartner = execute_scenario(
        'Sentimental Partner',
        [
            'goal' => 'memory',
            'recipient' => 'partner',
            'style_priority' => 'style',
            'personalization' => 'yes',
            'urgency' => '168',
        ]
    );

    assert_true(
        $scenarioSentimentalPartner['winner_name'] === 'Product A (The Artist)',
        'Scenario 2 winner must be Product A.'
    );
    assert_true(
        $scenarioSentimentalPartner['winner_percentage'] > 90,
        'Scenario 2 winner percentage must be greater than 90.'
    );

    echo sprintf(
        "Scenario Sentimental Partner: Winner is %s with %d%%.%s",
        $scenarioSentimentalPartner['winner_name'],
        $scenarioSentimentalPartner['winner_percentage'],
        PHP_EOL
    );
} catch (Throwable $exception) {
    fwrite(STDERR, 'Logic test failed: ' . $exception->getMessage() . PHP_EOL);
    exit(1);
}

