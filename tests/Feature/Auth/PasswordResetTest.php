<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use App\Notifications\ResetPasswordOtpNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class PasswordResetTest extends TestCase
{
    use RefreshDatabase;

    public function test_reset_password_link_screen_can_be_rendered(): void
    {
        $response = $this->get('/forgot-password');

        $response->assertStatus(200);
    }

    public function test_reset_password_link_can_be_requested(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $response = $this->post('/forgot-password', ['email' => $user->email]);

        $response->assertRedirect(route('password.otp'));
        Notification::assertSentTo($user, ResetPasswordOtpNotification::class);
    }

    public function test_reset_password_screen_can_be_rendered(): void
    {
        $user = User::factory()->create();

        $this->withSession(['reset_password_email' => $user->email])
            ->get(route('password.otp'))
            ->assertOk();
    }

    public function test_password_can_be_reset_with_valid_token(): void
    {
        Notification::fake();

        $user = User::factory()->create();

        $this->post('/forgot-password', ['email' => $user->email]);

        Notification::assertSentTo($user, ResetPasswordOtpNotification::class, function ($notification) use ($user) {
            $otp = $notification->otp;

            $verifyResponse = $this->withSession(['reset_password_email' => $user->email])
                ->post(route('password.otp.verify'), [
                    'otp' => $otp,
                    'email' => $user->email,
                ]);

            $verifyResponse->assertRedirect();
            $token = session('password_reset_token');

            $resetResponse = $this->post('/reset-password', [
                'token' => $token,
                'email' => $user->email,
                'password' => 'password123',
                'password_confirmation' => 'password123',
            ]);

            $resetResponse
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login'));

            return true;
        });
    }
}
