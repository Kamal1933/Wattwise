<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_links_to_forgot_password(): void
    {
        $this->get(route('login'))
            ->assertOk()
            ->assertSee(route('password.request'), false)
            ->assertSee('Lupa kata sandi?');

        $this->get(route('password.request'))
            ->assertOk()
            ->assertSee('Lupa Kata Sandi?')
            ->assertSee(route('password.email'), false);
    }

    public function test_reset_link_is_emailed_in_indonesian(): void
    {
        Notification::fake();
        $user = User::factory()->create(['email' => 'sari@example.com']);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'sari@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHas('status');

        Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user): bool {
            $mail = $notification->toMail($user);

            return $mail->subject === 'Atur Ulang Kata Sandi WattWise'
                && str_contains($mail->actionUrl, route('password.reset', ['token' => $notification->token], false))
                && str_contains($mail->actionUrl, 'email=sari%40example.com');
        });
    }

    public function test_unknown_email_gets_the_same_answer_and_no_email(): void
    {
        Notification::fake();

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'tidakada@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasNoErrors()
            ->assertSessionHas('status');

        Notification::assertNothingSent();
    }

    public function test_mail_server_failure_shows_a_message_instead_of_an_error_page(): void
    {
        User::factory()->create(['email' => 'sari@example.com']);

        // Nothing listens on this port, so the SMTP connection fails.
        config([
            'mail.default' => 'smtp',
            'mail.mailers.smtp.host' => '127.0.0.1',
            'mail.mailers.smtp.port' => 1,
            'mail.mailers.smtp.timeout' => 2,
        ]);

        $this->from(route('password.request'))
            ->post(route('password.email'), ['email' => 'sari@example.com'])
            ->assertRedirect(route('password.request'))
            ->assertSessionHasErrors(['email' => 'Email gagal dikirim. Silakan coba lagi beberapa saat lagi.']);

        // The token was removed, so a retry is not blocked by the one-minute throttle.
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => 'sari@example.com']);
    }

    public function test_reset_page_prefills_the_email(): void
    {
        $this->get(route('password.reset', ['token' => 'abc123', 'email' => 'sari@example.com']))
            ->assertOk()
            ->assertSee('value="abc123"', false)
            ->assertSee('value="sari@example.com"', false);
    }

    public function test_password_can_be_reset_with_a_valid_token(): void
    {
        $user = User::factory()->create(['email' => 'sari@example.com']);
        $token = Password::createToken($user);

        $this->post(route('password.update'), [
            'token' => $token,
            'email' => 'sari@example.com',
            'password' => 'kataSandiBaru1',
            'password_confirmation' => 'kataSandiBaru1',
        ])
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('kataSandiBaru1', $user->fresh()->password));
        $this->assertGuest();

        // The login page shows the success message with the light on, and the new password works.
        $this->get(route('login'))
            ->assertSee('Kata sandi berhasil diubah')
            ->assertSee('auth-body is-lit', false);

        $this->post(route('login.attempt'), ['email' => 'sari@example.com', 'password' => 'kataSandiBaru1'])
            ->assertRedirect(route('dashboard'));
    }

    public function test_invalid_token_is_rejected(): void
    {
        $user = User::factory()->create(['email' => 'sari@example.com']);
        $oldHash = $user->password;

        $this->from(route('password.reset', ['token' => 'salah']))
            ->post(route('password.update'), [
                'token' => 'salah',
                'email' => 'sari@example.com',
                'password' => 'kataSandiBaru1',
                'password_confirmation' => 'kataSandiBaru1',
            ])
            ->assertSessionHasErrors('email');

        $this->assertStringContainsString('kedaluwarsa', session('errors')->first('email'));
        $this->assertSame($oldHash, $user->fresh()->password);
    }

    public function test_new_password_must_be_confirmed_and_long_enough(): void
    {
        $user = User::factory()->create();

        $this->post(route('password.update'), [
            'token' => Password::createToken($user),
            'email' => $user->email,
            'password' => 'pendek',
            'password_confirmation' => 'beda',
        ])->assertSessionHasErrors('password');
    }
}
