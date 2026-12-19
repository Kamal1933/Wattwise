<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_and_register_pages_share_the_lamp_page_with_the_right_tab_open(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee('data-cord', false)
            ->assertSee('aria-controls="panel-login" aria-selected="true"', false)
            ->assertSee(route('login.attempt'), false)
            ->assertSee(route('register.store'), false)
            ->assertDontSee('auth-body is-lit', false);

        $this->get(route('register'))
            ->assertOk()
            ->assertSee('aria-controls="panel-register" aria-selected="true"', false);
    }

    public function test_failed_login_comes_back_with_the_light_on_and_the_error_shown(): void
    {
        $this->from(route('login'))
            ->post(route('login.attempt'), ['_tab' => 'login', 'email' => 'tidakada@example.com', 'password' => 'salah123'])
            ->assertRedirect(route('login'));

        $this->get(route('login'))
            ->assertSee('auth-body is-lit', false)
            ->assertSee('Email atau kata sandi tidak sesuai.')
            ->assertSee('value="tidakada@example.com"', false);
    }

    public function test_failed_register_reopens_the_register_tab(): void
    {
        $this->from(route('register'))
            ->post(route('register.store'), ['_tab' => 'register', 'name' => 'Budi', 'email' => 'bukan-email', 'password' => 'pendek', 'password_confirmation' => 'pendek'])
            ->assertSessionHasErrors(['email', 'password']);

        $this->get(route('register'))
            ->assertSee('auth-body is-lit', false)
            ->assertSee('aria-controls="panel-register" aria-selected="true"', false)
            ->assertSee('value="Budi"', false);
    }

    public function test_register_still_creates_an_account(): void
    {
        $this->post(route('register.store'), [
            '_tab' => 'register',
            'name' => 'Sari',
            'email' => 'sari@example.com',
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ])->assertRedirect(route('dashboard'));

        $this->assertAuthenticated();
    }
}
