<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class SeoMetaTest extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Functions\when('add_action')->justReturn(true);
        Functions\when('add_filter')->justReturn(true);
        Functions\when('is_admin')->justReturn(false);
        Functions\when('esc_url')->returnArg();
        Functions\when('esc_attr')->returnArg();
        Functions\when('get_bloginfo')->justReturn('Exkluziv3D');
        Functions\when('is_singular')->justReturn(false);
        Functions\when('get_the_title')->justReturn('Post title');
        Functions\when('get_the_excerpt')->justReturn('Post excerpt');
        Functions\when('get_permalink')->justReturn('https://example.test/post');
        Functions\when('has_post_thumbnail')->justReturn(false);
        Functions\when('get_the_post_thumbnail_url')->justReturn('');
        Functions\when('wp_strip_all_tags')->alias(static function ($text): string {
            return trim(strip_tags((string) $text));
        });

        if (! function_exists('ex3d_seo_clean_description')) {
            require_once dirname(__DIR__, 2) . '/inc/seo-meta.php';
        }
    }

    public function testSeoCleanDescriptionNormalizesAndTruncates(): void
    {
        $input = "  <p>Hello   world</p>\n\nthis is a long line  ";
        $actual = ex3d_seo_clean_description($input, 15);

        self::assertSame('Hello world th...', $actual);
    }

    public function testFrontPageSeoTitleUsesFilterValue(): void
    {
        Functions\expect('apply_filters')
            ->once()
            ->with('ex3d_front_page_seo_title', 'Exkluzív3D.hu - Prémium 3D Nyomtatott Termékek')
            ->andReturn('  Sajat SEO cim  ');

        self::assertSame('Sajat SEO cim', ex3d_get_front_page_seo_title());
    }

    public function testFrontPageSeoDescriptionIsFilteredAndCleaned(): void
    {
        Functions\expect('apply_filters')
            ->once()
            ->with(
                'ex3d_front_page_seo_description',
                'Az Exkluzív3D egyedi 3D nyomtatott termékeket tervez és készít: ajándékok, dekorációk és személyre szabott ötletek gyors kiszállítással.'
            )
            ->andReturn("  <b>Leiras</b>\n  tobb   space ");

        self::assertSame('Leiras tobb space', ex3d_get_front_page_seo_description());
    }
}

