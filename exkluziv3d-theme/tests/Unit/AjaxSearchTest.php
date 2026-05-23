<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! class_exists('WP_Query')) {
    class WP_Query
    {
        public static array $mockPosts = [];
        public static array $lastArgs = [];
        private int $index = 0;

        public function __construct(array $args)
        {
            self::$lastArgs = $args;
        }

        public function have_posts(): bool
        {
            return $this->index < count(self::$mockPosts);
        }

        public function the_post(): void
        {
            $this->index++;
        }
    }
}

final class AjaxSearchTest extends BaseTestCase
{
    public function testAjaxSearchFileRegistersHooks(): void
    {
        if (function_exists('exkluziv3d_live_search_handler')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('wp_ajax_exkluziv3d_live_search', 'exkluziv3d_live_search_handler')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_exkluziv3d_live_search', 'exkluziv3d_live_search_handler')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/ajax-search.php';
        self::assertTrue(function_exists('exkluziv3d_live_search_handler'));
    }

    public function testMissingTermCallsWpDieWithoutQuery(): void
    {
        $_POST = [];

        Functions\expect('check_ajax_referer')->once()->with('exkluziv3d_search_nonce', 'security')->andReturn(true);
        Functions\expect('wp_die')->once()->andThrow(new RuntimeException('die'));
        Functions\when('wp_reset_postdata')->justReturn(true);

        try {
            exkluziv3d_live_search_handler();
            self::fail('Expected wp_die to stop execution.');
        } catch (RuntimeException $e) {
            self::assertSame('die', $e->getMessage());
        }
    }

    public function testShortOrEmptySanitizedTermStopsExecution(): void
    {
        $_POST = ['term' => ' a '];

        Functions\expect('check_ajax_referer')->once()->with('exkluziv3d_search_nonce', 'security')->andReturn(true);
        Functions\expect('wp_unslash')->once()->with(' a ')->andReturn('a');
        Functions\expect('sanitize_text_field')->once()->with('a')->andReturn('');
        Functions\expect('wp_die')->once()->andThrow(new RuntimeException('die'));

        try {
            exkluziv3d_live_search_handler();
            self::fail('Expected wp_die for empty sanitized term.');
        } catch (RuntimeException $e) {
            self::assertSame('die', $e->getMessage());
        }
    }

    public function testNoResultsRendersNoResultsMarkupAndResetsPostData(): void
    {
        $_POST = ['term' => 'kulcsszo'];
        WP_Query::$mockPosts = [];
        WP_Query::$lastArgs = [];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\expect('wp_unslash')->once()->with('kulcsszo')->andReturn('kulcsszo');
        Functions\expect('sanitize_text_field')->once()->with('kulcsszo')->andReturn('kulcsszo');
        Functions\when('esc_html')->returnArg();
        Functions\expect('wp_reset_postdata')->once()->andReturn(true);
        Functions\expect('wp_die')->once()->andThrow(new RuntimeException('die'));

        ob_start();
        try {
            exkluziv3d_live_search_handler();
        } catch (RuntimeException $e) {
            self::assertSame('die', $e->getMessage());
        }
        $output = (string) ob_get_clean();

        self::assertSame('product', WP_Query::$lastArgs['post_type']);
        self::assertSame('kulcsszo', WP_Query::$lastArgs['s']);
        self::assertStringContainsString('Nincs találat erre', $output);
    }

    public function testSuccessfulSearchRendersResultAndViewAllLink(): void
    {
        $_POST = ['term' => 'lampa'];
        WP_Query::$mockPosts = [['id' => 1]];
        $GLOBALS['product'] = new class() {
            public function get_image(): string
            {
                return '<img src="thumb.jpg" />';
            }

            public function get_price_html(): string
            {
                return '<span>1000 Ft</span>';
            }
        };

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('get_permalink')->justReturn('https://example.test/p/termek');
        Functions\when('get_the_title')->justReturn('Termek cim');
        Functions\when('wp_kses_post')->returnArg();
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\when('home_url')->alias(static fn($path = ''): string => 'https://example.test' . $path);
        Functions\expect('wp_reset_postdata')->once()->andReturn(true);
        Functions\expect('wp_die')->once()->andThrow(new RuntimeException('die'));

        ob_start();
        try {
            exkluziv3d_live_search_handler();
        } catch (RuntimeException $e) {
            self::assertSame('die', $e->getMessage());
        }
        $output = (string) ob_get_clean();

        self::assertStringContainsString('Termek cim', $output);
        self::assertStringContainsString('Összes találat megtekintése', $output);
    }
}

