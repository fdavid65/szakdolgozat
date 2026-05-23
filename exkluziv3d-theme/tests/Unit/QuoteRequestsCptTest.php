<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class QuoteRequestsCptTest extends BaseTestCase
{
    public function testQuoteRequestsFileRegistersInitAndAdminHooks(): void
    {
        if (function_exists('ex3d_register_quote_request_cpt')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('admin_post_ex3d_quote_download_file', 'ex3d_quote_download_file_handler')->andReturn(true);
        Functions\expect('add_action')->once()->with('init', 'ex3d_register_quote_request_cpt')->andReturn(true);
        Functions\expect('add_action')->once()->with('add_meta_boxes', 'ex3d_quote_request_add_meta_box')->andReturn(true);
        Functions\expect('add_action')->once()->with('manage_ex3d_quote_request_posts_custom_column', 'ex3d_quote_request_column_content', 10, 2)->andReturn(true);
        Functions\expect('add_filter')->once()->with('manage_ex3d_quote_request_posts_columns', 'ex3d_quote_request_columns')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/quote-requests-cpt.php';

        self::assertTrue(function_exists('ex3d_register_quote_request_cpt'));
    }

    public function testRegisterQuoteRequestCptRegistersExpectedPostTypeConfig(): void
    {
        Functions\expect('register_post_type')
            ->once()
            ->with(
                'ex3d_quote_request',
                \Mockery::on(static function ($args): bool {
                    return is_array($args)
                        && isset($args['labels'], $args['supports'])
                        && is_array($args['labels'])
                        && is_array($args['supports'])
                        && $args['public'] === false
                        && $args['show_ui'] === true
                        && $args['show_in_menu'] === true
                        && $args['has_archive'] === false
                        && in_array('title', $args['supports'], true)
                        && isset($args['labels']['name'], $args['labels']['singular_name']);
                })
            )
            ->andReturn(true);

        ex3d_register_quote_request_cpt();
        self::assertTrue(true);
    }

    public function testQuoteDownloadUrlBuildsExpectedAdminUrl(): void
    {
        Functions\expect('wp_create_nonce')->once()->with('ex3d_quote_download_42_2')->andReturn('my-nonce');
        Functions\expect('admin_url')->once()->with('admin-post.php')->andReturn('https://example.test/wp-admin/admin-post.php');
        Functions\expect('add_query_arg')
            ->once()
            ->with(
                \Mockery::on(static function ($query): bool {
                    return is_array($query)
                        && $query['action'] === 'ex3d_quote_download_file'
                        && $query['post'] === 42
                        && $query['file'] === 2
                        && $query['nonce'] === 'my-nonce';
                }),
                'https://example.test/wp-admin/admin-post.php'
            )
            ->andReturn('https://example.test/wp-admin/admin-post.php?action=ex3d_quote_download_file');

        $url = ex3d_quote_get_download_url(42, 2);

        self::assertStringContainsString('action=ex3d_quote_download_file', $url);
    }
}

