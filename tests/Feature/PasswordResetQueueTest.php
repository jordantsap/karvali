<?php

namespace Tests\Feature;

use App\Models\User;
use App\Notifications\QueuedResetPassword;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class PasswordResetQueueTest extends TestCase
{
    use RefreshDatabase;

    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        config(['auto_translate.enabled' => false]);
        $this->user = User::create([
            'fullname' => 'Reset User', 'username' => 'resetuser',
            'email' => 'reset@example.test', 'password' => self::passwordHash(),
        ]);
        $this->user->forceFill(['email_verified_at' => now(), 'active' => 1])->save();
    }

    public function test_forgot_password_queues_notification_and_answers_immediately_el()
    {
        Notification::fake();

        $this->from('/el/password/reset')
            ->post('/el/password/email', ['email' => 'reset@example.test'])
            ->assertRedirect('/el/password/reset')
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'reset@example.test') && str_contains($m, 'ουρά αποστολής'))
            ->assertSessionHas('alert-type', 'info');

        Notification::assertSentTo($this->user, QueuedResetPassword::class,
            fn ($notification) => $notification instanceof ShouldQueue
                && $notification->locale === 'el'
                && $notification->queue === 'mail');
    }

    public function test_unknown_email_gets_same_generic_message_and_no_notification_en()
    {
        Notification::fake();

        $this->from('/en/password/reset')
            ->post('/en/password/email', ['email' => 'missing@example.test'])
            ->assertRedirect('/en/password/reset')
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'missing@example.test')
                && str_contains($m, 'queued for sending'))
            ->assertSessionHas('alert-type', 'info');

        Notification::assertNothingSent();
    }

    public function test_notification_mail_is_localized_with_token_url_and_expiry()
    {
        $el = (new QueuedResetPassword('token-el', 'el'))->toMail($this->user);
        $this->assertSame('Επαναφορά κωδικού Καρβάλη', $el->subject);
        $this->assertStringContainsString('/el/password/reset/token-el', $el->viewData['url']);
        $this->assertStringContainsString('email=reset%40example.test', $el->viewData['url']);
        $this->assertSame(60, $el->viewData['expire']);

        $en = (new QueuedResetPassword('token-en', 'en'))->toMail($this->user);
        $this->assertSame('Karvali password reset', $en->subject);
        $this->assertStringContainsString('/en/password/reset/token-en', $en->viewData['url']);
        $this->assertSame('en', $en->viewData['locale']);
    }

    public function test_token_reset_changes_password_and_shows_exact_toast()
    {
        $token = Password::broker()->createToken($this->user);

        $this->from('/el/password/reset/' . $token)
            ->post('/el/password/reset', [
                'token' => $token,
                'email' => 'reset@example.test',
                'password' => 'newpassword123',
                'password_confirmation' => 'newpassword123',
            ])
            ->assertRedirect()
            ->assertSessionHas('message', fn ($m) =>
                str_contains($m, 'Ο κωδικός άλλαξε με επαναφορά')
                && !str_contains($m, 'newpassword123'));

        $this->assertTrue(Hash::check('newpassword123', $this->user->fresh()->password));
        $this->assertAuthenticatedAs($this->user);
    }

    public function test_forgot_password_post_is_throttled()
    {
        Notification::fake();

        for ($i = 0; $i < 5; $i++) {
            $this->from('/en/password/reset')
                ->post('/en/password/email', ['email' => 'missing@example.test'])
                ->assertRedirect('/en/password/reset');
        }

        $this->post('/en/password/email', ['email' => 'missing@example.test'])
            ->assertStatus(429);
    }
}
