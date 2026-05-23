<?php

declare(strict_types=1);

use Brain\Monkey\Functions;

require_once dirname(__DIR__) . '/BaseTestCase.php';

final class AjaxContactTest extends BaseTestCase
{
    public function testAjaxContactFileRegistersHooks(): void
    {
        if (function_exists('exkluziv3d_send_contact_mail_handler')) {
            self::assertTrue(true);
            return;
        }

        Functions\expect('add_action')->once()->with('wp_ajax_exkluziv3d_send_contact_mail', 'exkluziv3d_send_contact_mail_handler')->andReturn(true);
        Functions\expect('add_action')->once()->with('wp_ajax_nopriv_exkluziv3d_send_contact_mail', 'exkluziv3d_send_contact_mail_handler')->andReturn(true);

        require dirname(__DIR__, 2) . '/inc/ajax-contact.php';
        self::assertTrue(function_exists('exkluziv3d_send_contact_mail_handler'));
    }

    public function testMissingRequiredFieldsReturnsJsonError(): void
    {
        $_POST = [
            'contact_name' => '',
            'contact_email' => '',
            'contact_subject' => '',
            'contact_message' => '',
        ];

        Functions\expect('check_ajax_referer')->once()->with('exkluziv3d_contact_nonce', 'security')->andReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\when('sanitize_text_field')->returnArg();
        Functions\when('sanitize_email')->returnArg();
        Functions\when('sanitize_textarea_field')->returnArg();
        Functions\expect('wp_send_json_error')
            ->once()
            ->with(['message' => 'Kérjük, töltsd ki az összes mezőt!'])
            ->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_send_contact_mail_handler();
            self::fail('Expected JSON error for missing fields.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testInvalidEmailReturnsJsonError(): void
    {
        $_POST = [
            'contact_name' => 'Teszt',
            'contact_email' => 'hibas-email',
            'contact_subject' => 'Targy',
            'contact_message' => 'Uzenet',
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\expect('wp_unslash')->times(4)->andReturnUsing(static fn($v) => $v);
        Functions\expect('sanitize_text_field')->times(2)->andReturnUsing(static fn($v) => $v);
        Functions\expect('sanitize_email')->once()->with('hibas-email')->andReturn('hibas-email');
        Functions\expect('sanitize_textarea_field')->once()->with('Uzenet')->andReturn('Uzenet');
        Functions\expect('is_email')->once()->with('hibas-email')->andReturn(false);
        Functions\expect('wp_send_json_error')
            ->once()
            ->with(['message' => 'Helytelen e-mail cím formátum.'])
            ->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_send_contact_mail_handler();
            self::fail('Expected JSON error for invalid email.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }

    public function testSuccessfulSendCallsWpMailAndReturnsSuccess(): void
    {
        $_POST = [
            'contact_name' => 'Teszt Elek',
            'contact_email' => 'teszt@example.test',
            'contact_subject' => 'Uzenet targya',
            'contact_message' => 'Ez egy uzenet',
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\when('wp_unslash')->returnArg();
        Functions\expect('sanitize_text_field')->times(2)->andReturnUsing(static fn($v) => trim((string) $v));
        Functions\expect('sanitize_email')->once()->with('teszt@example.test')->andReturn('teszt@example.test');
        Functions\expect('sanitize_textarea_field')->once()->with('Ez egy uzenet')->andReturn('Ez egy uzenet');
        Functions\expect('is_email')->once()->with('teszt@example.test')->andReturn(true);
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.test');
        Functions\expect('get_bloginfo')->once()->with('name')->andReturn('Exkluziv3D');
        Functions\when('esc_html')->returnArg();

        Functions\expect('wp_mail')
            ->once()
            ->with(
                'admin@example.test',
                '[Weboldal Üzenet] Uzenet targya',
                \Mockery::on(static fn($body): bool => is_string($body) && str_contains($body, 'Teszt Elek') && str_contains($body, 'Ez egy uzenet')),
                \Mockery::on(static fn($headers): bool => is_array($headers) && count($headers) === 3)
            )
            ->andReturn(true);

        Functions\expect('wp_send_json_success')
            ->once()
            ->with(['message' => 'Köszönjük! Üzenetedet sikeresen elküldtük.'])
            ->andThrow(new RuntimeException('json_success'));

        try {
            exkluziv3d_send_contact_mail_handler();
            self::fail('Expected JSON success response.');
        } catch (RuntimeException $e) {
            self::assertSame('json_success', $e->getMessage());
        }
    }

    public function testWpMailFailureReturnsJsonError(): void
    {
        $_POST = [
            'contact_name' => 'Teszt Elek',
            'contact_email' => 'teszt@example.test',
            'contact_subject' => 'Targy',
            'contact_message' => 'Uzenet',
        ];

        Functions\when('check_ajax_referer')->justReturn(true);
        Functions\expect('wp_unslash')->times(4)->andReturnUsing(static fn($v) => $v);
        Functions\expect('sanitize_text_field')->times(2)->andReturnUsing(static fn($v) => $v);
        Functions\expect('sanitize_email')->once()->with('teszt@example.test')->andReturn('teszt@example.test');
        Functions\expect('sanitize_textarea_field')->once()->with('Uzenet')->andReturn('Uzenet');
        Functions\expect('is_email')->once()->with('teszt@example.test')->andReturn(true);
        Functions\expect('get_option')->once()->with('admin_email')->andReturn('admin@example.test');
        Functions\expect('get_bloginfo')->once()->with('name')->andReturn('Exkluziv3D');
        Functions\when('esc_html')->returnArg();
        Functions\expect('wp_mail')->once()->andReturn(false);
        Functions\expect('wp_send_json_error')
            ->once()
            ->with(['message' => 'Hiba történt a küldés során. Ellenőrizd az SMTP beállításokat!'])
            ->andThrow(new RuntimeException('json_error'));

        try {
            exkluziv3d_send_contact_mail_handler();
            self::fail('Expected JSON error when wp_mail fails.');
        } catch (RuntimeException $e) {
            self::assertSame('json_error', $e->getMessage());
        }
    }
}

