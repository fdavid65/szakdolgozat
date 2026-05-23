<?php

declare(strict_types=1);

require_once dirname(__DIR__) . '/BaseTestCase.php';

if (! function_exists('acf_add_local_field_group')) {
    function acf_add_local_field_group(array $group): bool
    {
        $GLOBALS['__acf_group_payload'] = $group;
        return true;
    }
}

final class AcfFieldsTest extends BaseTestCase
{
    private string $targetFile;

    protected function setUp(): void
    {
        parent::setUp();
        $this->targetFile = dirname(__DIR__, 2) . '/inc/acf-fields.php';
        $GLOBALS['__acf_group_payload'] = null;
    }

    public function testAcfFieldsRegistersFieldGroupPayload(): void
    {
        require $this->targetFile;

        self::assertIsArray($GLOBALS['__acf_group_payload']);
        self::assertSame('group_campaign_settings', $GLOBALS['__acf_group_payload']['key']);
        self::assertSame('Kampány Oldal Beállítások', $GLOBALS['__acf_group_payload']['title']);
    }

    public function testAcfFieldGroupContainsExpectedLocationRules(): void
    {
        require $this->targetFile;
        $location = $GLOBALS['__acf_group_payload']['location'];

        self::assertIsArray($location);
        self::assertSame('page_template', $location[0][0]['param']);
        self::assertSame('==', $location[0][0]['operator']);
        self::assertSame('template-campaign.php', $location[0][0]['value']);
    }

    public function testAcfFieldGroupContainsCoreCampaignFields(): void
    {
        require $this->targetFile;
        $fields = $GLOBALS['__acf_group_payload']['fields'];

        $heroField = $this->findFieldByName($fields, 'campaign_hero_bg');
        $subtitleField = $this->findFieldByName($fields, 'campaign_subtitle');
        $quizToggle = $this->findFieldByName($fields, 'show_campaign_quiz_cta');

        self::assertNotNull($heroField);
        self::assertSame('image', $heroField['type']);
        self::assertNotNull($subtitleField);
        self::assertSame('text', $subtitleField['type']);
        self::assertNotNull($quizToggle);
        self::assertSame('true_false', $quizToggle['type']);
    }

    public function testAcfFieldGroupContainsRepeatedProductAndGalleryFields(): void
    {
        require $this->targetFile;
        $fields = $GLOBALS['__acf_group_payload']['fields'];

        $product1 = $this->findFieldByName($fields, 'item_1_product');
        $product4 = $this->findFieldByName($fields, 'item_4_product');
        $gallery1 = $this->findFieldByName($fields, 'gallery_1');
        $gallery6 = $this->findFieldByName($fields, 'gallery_6');

        self::assertNotNull($product1);
        self::assertSame('post_object', $product1['type']);
        self::assertNotNull($product4);
        self::assertSame(['product'], $product4['post_type']);
        self::assertNotNull($gallery1);
        self::assertSame('image', $gallery1['type']);
        self::assertNotNull($gallery6);
        self::assertSame('thumbnail', $gallery6['preview_size']);
    }

    public function testAcfFieldGroupContainsSocialLinkTriplets(): void
    {
        require $this->targetFile;
        $fields = $GLOBALS['__acf_group_payload']['fields'];

        $socialUrl = $this->findFieldByName($fields, 'social_1_url');
        $socialIcon = $this->findFieldByName($fields, 'social_1_icon');
        $socialTooltip = $this->findFieldByName($fields, 'social_1_tooltip');

        self::assertNotNull($socialUrl);
        self::assertSame('url', $socialUrl['type']);
        self::assertNotNull($socialIcon);
        self::assertSame('select', $socialIcon['type']);
        self::assertNotNull($socialTooltip);
        self::assertSame('text', $socialTooltip['type']);
    }

    private function findFieldByName(array $fields, string $name): ?array
    {
        foreach ($fields as $field) {
            if (($field['name'] ?? null) === $name) {
                return $field;
            }
        }

        return null;
    }
}

