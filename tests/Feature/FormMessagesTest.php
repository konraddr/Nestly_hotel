<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * T88 – komunikaty o błędnych danych po polsku, z nazwą pola zrozumiałą dla użytkownika,
 * oraz ikona karty przeglądarki z logo Nestly.
 */
class FormMessagesTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_errors_are_human_readable_in_polish(): void
    {
        $this->from(route('register'))
            ->post(route('register'), [
                'name' => '',
                'email' => 'to-nie-jest-email',
                'password' => 'abc',
                'password_confirmation' => 'xyz',
            ])
            ->assertSessionHasErrors([
                'name' => 'Uzupełnij pole „imię”.',
                'email' => 'Wpisz poprawny adres e-mail, np. jan@przyklad.pl.',
            ]);

        $errors = session('errors');
        $this->assertStringNotContainsString('string', implode(' ', $errors->all()));
        $this->assertStringNotContainsString('field', implode(' ', $errors->all()));
    }

    public function test_layout_uses_nestly_favicon(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('favicon.svg', false)
            ->assertSee('apple-touch-icon.png', false);

        $this->assertFileExists(public_path('favicon.svg'));
    }
}
