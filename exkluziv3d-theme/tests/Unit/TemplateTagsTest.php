<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class TemplateTagsTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('esc_attr')->returnArg();
        Functions\when('__')->returnArg();
        Functions\when('wp_get_current_commenter')->justReturn(
            [
                'comment_author' => '',
                'comment_author_email' => '',
                'comment_author_url' => '',
            ]
        );
        Functions\when('get_option')->justReturn(false);
        Functions\when('_n')->alias(static function ($single, $plural, $number) {
            return (int) $number === 1 ? $single : $plural;
        });

        if (! function_exists('exkluziv3d_reading_time')) {
            require_once dirname(__DIR__, 2) . '/inc/template-tags.php';
        }
    }

    public function testReadingTimeReturnsEmptyWhenPostNotFound(): void
    {
        Functions\expect('get_post')->once()->with(null)->andReturn(null);

        self::assertSame('', exkluziv3d_reading_time());
    }

    public function testReadingTimeReturnsLocalizedMinutesText(): void
    {
        $post = (object) [
            'post_content' => str_repeat('szo ', 400),
        ];

        Functions\expect('get_post')->once()->with(null)->andReturn($post);

        self::assertSame('2 perc olvasás', exkluziv3d_reading_time());
    }

    public function testBreadcrumbDefaultsAreCustomized(): void
    {
        $input = [
            'delimiter' => '/',
            'wrap_before' => '<nav>',
            'wrap_after' => '</nav>',
        ];

        $result = exkluziv3d_woocommerce_breadcrumb_defaults($input);

        self::assertStringContainsString('bi-chevron-right', $result['delimiter']);
        self::assertSame('<nav class="woocommerce-breadcrumb mb-4">', $result['wrap_before']);
        self::assertSame('</nav>', $result['wrap_after']);
    }

    public function testSearchRewriteRuleRegistersExpectedPattern(): void
    {
        Functions\expect('add_rewrite_rule')
            ->once()
            ->with('^kereses/([^/]*)/?', 'index.php?s=$matches[1]', 'top')
            ->andReturn(true);

        exkluziv3d_search_rewrite_rule();
        self::assertTrue(true);
    }
}

