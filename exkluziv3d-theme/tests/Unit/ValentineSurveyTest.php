<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class ValentineSurveyTest extends BaseTestCase
{
    public function testValentineSurveyFileRegistersAjaxHooks(): void
    {
        if (function_exists('exkluziv3d_valentine_survey_handler')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('wp_ajax_submit_valentine_survey', 'exkluziv3d_valentine_survey_handler')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_submit_valentine_survey', 'exkluziv3d_valentine_survey_handler')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/valentine-survey.php';
        self::assertTrue(function_exists('exkluziv3d_valentine_survey_handler'));
    }

    public function testEmptySurveyReturnsJsonError(): void
    {
        $_POST = ['survey' => [], 'user' => [], 'gdpr' => 'false', 'security' => 'ok'];

        Functions\expect('check_ajax_referer')->once()->with('valentine_survey_nonce', 'security')->andReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('wc_clean')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\expect('wp_send_json_error')->once()->with(['message' => 'Kérjük, válaszolj a kérdésekre!'])->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_valentine_survey_handler();
            self::fail('Expected error response.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testGdprMissingWithEmailReturnsJsonError(): void
    {
        $_POST = [
            'survey' => ['q1' => 'a1'],
            'user' => ['email' => 'john@example.test', 'name' => 'John'],
            'gdpr' => 'false',
            'security' => 'ok',
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('wc_clean')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();
        Functions\expect('wp_send_json_error')->once()->with(['message' => 'A nyereményjátékhoz el kell fogadnod az adatkezelési tájékoztatót!'])->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_valentine_survey_handler();
            self::fail('Expected GDPR error.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testSuccessfulSurveySubmissionCallsWpMailAndJsonSuccess(): void
    {
        $_POST = [
            'survey' => ['k1' => 'v1', 'k2' => 'v2'],
            'user' => ['email' => 'john@example.test', 'name' => 'John'],
            'gdpr' => 'true',
            'security' => 'ok',
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('wc_clean')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();
        Functions\when('esc_html')->returnArg();
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.test');
        Functions\expect('wp_mail')
            ->once()
            ->with(
                'admin@example.test',
                'Új Valentin-napi kérdőív kitöltés!',
                \Mockery::on(static fn($message): bool => is_string($message) && str_contains($message, 'k1') && str_contains($message, 'john@example.test'))
            )
            ->andReturn(true);
        Functions\expect('wp_send_json_success')->once()->with(['message' => 'Köszönjük a válaszaidat! Sikeresen részt veszel a játékban.'])->andThrow(new RuntimeException('json_success'));

        try {
            exkluziv3d_valentine_survey_handler();
            self::fail('Expected success response.');
        } catch (RuntimeException $e) {
            self::assertSame('json_success', $e->getMessage());
        }
    }
}

