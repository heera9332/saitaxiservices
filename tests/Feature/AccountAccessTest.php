<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use App\Notifications\WelcomeUser;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

class AccountAccessTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_account_pages_and_shortcuts_open_the_admin_app(): void
    {
        $this->withoutVite();
        foreach (['signin', 'signup', 'forgot-password', 'reset-password'] as $page) {
            $this->get('/admin/'.$page)->assertOk()->assertViewIs('admin');
        }
        $this->get('/admin/sigin')->assertRedirect(route('login'));
        $this->get('/admin/singup')->assertRedirect(route('register'));
    }

    public function test_signup_creates_a_customer_and_sends_a_welcome_without_staff_access(): void
    {
        Notification::fake();
        $credentials = ['email' => 'ravi@example.test', 'password' => 'Secure1234'];
        $this->postJson(route('api.public.signup'), [
            ...$credentials, 'name' => 'Ravi', 'phone' => '9876543210', 'password_confirmation' => 'Secure1234',
        ])->assertCreated()->assertJsonMissingPath('token');

        $user = User::query()->sole();
        $this->assertSame(UserRole::Customer, $user->role);
        $this->assertSame('9876543210', $user->phone);
        $this->assertTrue(Hash::check('Secure1234', $user->password));
        Notification::assertSentTo($user, WelcomeUser::class, fn (WelcomeUser $mail): bool => str_ends_with($mail->toMail($user)->actionUrl, '/#book'));
        $this->postJson(route('api.admin.login'), $credentials)->assertForbidden();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_role_assignment_duplicate_email_and_unconfirmed_passwords_return_422(): void
    {
        Notification::fake();
        $user = User::factory()->create();
        $this->postJson(route('api.public.signup'), [
            'name' => 'Ravi', 'role' => 'admin', 'email' => $user->email, 'password' => 'Secure1234',
        ])->assertUnprocessable()->assertJsonValidationErrors(['email', 'password', 'role']);
        $this->assertDatabaseCount('users', 1);
        Notification::assertNothingSent();
    }

    public function test_admin_can_sign_in_and_load_their_profile(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $token = $this->postJson(route('api.admin.login'), [
            'email' => $admin->email, 'password' => 'password',
        ])->assertOk()->assertJsonPath('user.role', 'admin')->json('token');

        $this->withToken($token)->getJson(route('api.admin.me'))->assertOk()->assertJsonPath('user.id', $admin->id);
    }
}
