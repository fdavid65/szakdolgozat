<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class ThemeSetupTest extends BaseTestCase
{
    public function testThemeSetupFileRegistersExpectedHooks(): void
    {
        if (function_exists('exkluziv3d_setup')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('after_setup_theme', 'exkluziv3d_setup')->andReturn(true);
        Functions\expect('add_action')->once()->with('widgets_init', 'exkluziv3d_widgets_init')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/theme-setup.php';

        self::assertTrue(function_exists('exkluziv3d_setup'));
        self::assertTrue(function_exists('exkluziv3d_widgets_init'));
    }

    public function testSetupRegistersThemeSupportsAndMenus(): void
    {
        Functions\expect('get_template_directory')->once()->andReturn('/tmp/theme');
        Functions\expect('load_theme_textdomain')
            ->once()
            ->with('exkluziv3d-theme', '/tmp/theme/languages')
            ->andReturn(true);

        Functions\expect('add_theme_support')->once()->with('automatic-feed-links')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('title-tag')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('post-thumbnails')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('woocommerce')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('wc-product-gallery-zoom')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('wc-product-gallery-lightbox')->andReturn(true);
        Functions\expect('add_theme_support')->once()->with('wc-product-gallery-slider')->andReturn(true);
        Functions\expect('add_theme_support')
            ->once()
            ->with(
                'html5',
                ['search-form', 'comment-form', 'comment-list', 'gallery', 'caption', 'style', 'script']
            )
            ->andReturn(true);
        Functions\when('__')->returnArg();

        Functions\expect('register_nav_menus')
            ->once()
            ->with(
                Mockery::on(static function ($menus): bool {
                    return is_array($menus)
                        && isset($menus['primary'], $menus['footer_legal'], $menus['footer_information']);
                })
            )
            ->andReturn(true);

        exkluziv3d_setup();
        self::assertTrue(true);
    }
}

