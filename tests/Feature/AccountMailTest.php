<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\PasswordChanged;
use App\Notifications\WelcomeUser;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Tests\TestCase;

class AccountMailTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_new_accounts_receive_a_welcome_and_admin_password_changes_invalidate_old_links(): void
    {
        Notification::fake();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->postJson(route('api.admin.users.store'), [
            'name' => 'Ravi', 'email' => 'ravi@example.test', 'role' => 'customer', 'password' => 'Original123',
        ])->assertCreated();

        $user = User::where('email', 'ravi@example.test')->sole();
        Notification::assertSentTo($user, WelcomeUser::class);
        $token = Password::createToken($user);
        $this->patchJson(route('api.admin.users.update', $user), ['password' => 'Replacement123'])->assertOk();
        $this->assertFalse(Password::tokenExists($user, $token));
        Notification::assertSentTo($user, PasswordChanged::class);
    }

    public function test_forgot_password_has_the_same_response_for_unknown_and_throttled_accounts(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $url = route('api.public.password.email');
        $message = $this->postJson($url, ['email' => $user->email])->assertOk()->json('message');
        $this->postJson($url, ['email' => 'missing@example.test'])->assertOk()->assertJsonPath('message', $message);
        $this->postJson($url, ['email' => $user->email])->assertOk()->assertJsonPath('message', $message);
        Notification::assertSentToTimes($user, ResetPassword::class, 1);
        Notification::assertCount(1);
    }

    public function test_a_reset_link_works_once_revokes_tokens_and_sends_a_confirmation(): void
    {
        Notification::fake();
        $user = User::factory()->create(['role' => UserRole::Admin, 'email' => 'staff+taxi@example.test']);
        $user->createToken('admin-panel');
        $this->withoutVite()->get(route('password.request'))->assertOk();
        $this->postJson(route('api.public.password.email'), ['email' => $user->email])->assertOk();
        $notification = Notification::sent($user, ResetPassword::class)->sole();
        $url = $notification->toMail($user)->actionUrl;
        $this->assertStringStartsWith(rtrim(config('app.url'), '/').'/admin/reset-password#', $url);
        $this->get(parse_url($url, PHP_URL_PATH))->assertOk();
        parse_str(parse_url($url, PHP_URL_FRAGMENT), $credentials);
        $this->assertSame($user->email, $credentials['email']);
        $credentials += ['password' => 'Replaced123', 'password_confirmation' => 'Replaced123'];

        $this->postJson(route('api.public.password.update'), $credentials)->assertOk();
        $this->assertTrue(Hash::check('Replaced123', $user->refresh()->password));
        $this->assertDatabaseCount('personal_access_tokens', 0);
        $this->postJson(route('api.public.password.update'), $credentials)->assertUnprocessable()->assertJsonValidationErrors('token');
        Notification::assertSentToTimes($user, PasswordChanged::class, 1);
    }

    public function test_mismatched_passwords_and_expired_links_return_422(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $credentials = [
            'email' => $user->email, 'token' => Password::createToken($user),
            'password' => 'Updated123', 'password_confirmation' => 'Mismatch123',
        ];
        $url = route('api.public.password.update');
        $this->postJson($url, $credentials)->assertUnprocessable()->assertJsonValidationErrors('password');
        $this->travel(61)->minutes();
        $credentials['password_confirmation'] = 'Updated123';
        $this->postJson($url, $credentials)->assertUnprocessable()->assertJsonValidationErrors('token');
        $this->assertSame($user->password, $user->fresh()->password);
        Notification::assertNothingSent();
    }

    public function test_log_mailer_records_account_emails_without_plaintext_passwords(): void
    {
        $path = tempnam(sys_get_temp_dir(), 'account-mail');
        config([
            'mail.default' => 'log',
            'mail.mailers.log.channel' => 'mail-test',
            'logging.channels.mail-test' => ['driver' => 'single', 'path' => $path],
        ]);

        try {
            $admin = User::factory()->create(['role' => UserRole::Admin]);
            $this->actingAs($admin)->postJson(route('api.admin.users.store'), [
                'name' => 'Ravi', 'email' => 'ravi@example.test', 'role' => 'driver', 'password' => 'Original123',
            ])->assertCreated();
            $this->postJson(route('api.public.password.email'), ['email' => 'ravi@example.test'])->assertOk();
            $user = User::where('email', 'ravi@example.test')->sole();
            $this->patchJson(route('api.admin.users.update', $user), ['password' => 'Replacement123'])->assertOk();

            $log = file_get_contents($path);
            $this->assertStringContainsString('To: ravi@example.test', $log);
            $this->assertStringContainsString('Welcome to '.config('app.name'), $log);
            $this->assertStringContainsString('/admin/forgot-password', $log);
            $this->assertStringContainsString('/admin/reset-password#', $log);
            $this->assertStringContainsString('password has changed', $log);
            $this->assertStringNotContainsString('Original123', $log);
            $this->assertStringNotContainsString('Replacement123', $log);
        } finally {
            unlink($path);
        }
    }
}
