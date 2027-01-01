<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Support\Facades\Hash;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class AdminUsersTest extends TestCase
{
    use LazilyRefreshDatabase;

    #[TestWith(['admin'])]
    #[TestWith(['customer'])]
    #[TestWith(['driver'])]
    public function test_admin_can_create_view_and_search_accounts(string $role): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $data = ['name' => 'Ravi', 'email' => 'ravi@example.test', 'phone' => '9876543210', 'role' => $role];
        $id = $this->actingAs($admin)->postJson(route('api.admin.users.store'), $data + ['password' => 'Secret123'])
            ->assertCreated()->assertJsonPath('data.role', $role)->assertJsonMissingPath('data.password')->json('data.id');

        $this->assertDatabaseHas('users', $data);
        $this->assertTrue(Hash::check('Secret123', User::findOrFail($id)->password));
        $this->getJson(route('api.admin.users.show', $id))->assertOk()->assertJsonPath('data.email', $data['email']);
        $this->getJson(route('api.admin.users.index', ['search' => '9876543210', 'per_page' => 1]))
            ->assertOk()->assertJsonPath('meta.total', 1)->assertJsonPath('data.0.id', $id)->assertJsonMissingPath('data.0.password');
    }

    public function test_admin_can_update_credentials_and_roles_and_delete_an_account(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $account = User::factory()->create(['role' => UserRole::Dispatcher]);
        $account->createToken('old');
        $password = $account->password;
        $url = route('api.admin.users.update', $account);

        $this->actingAs($admin)->patchJson($url, ['role' => 'driver', 'password' => '', 'email' => $account->email])
            ->assertOk()->assertJsonPath('data.role', 'driver');
        $this->assertSame($password, $account->refresh()->password);
        $this->assertDatabaseCount('personal_access_tokens', 0);

        $this->patchJson($url, ['email' => 'new@example.test', 'password' => 'Changed123'])->assertOk();
        $this->assertTrue(Hash::check('Changed123', $account->refresh()->password));
        $this->assertNull($account->email_verified_at);
        $account->createToken('old');
        $this->deleteJson(route('api.admin.users.destroy', $account))->assertNoContent();
        $this->assertModelMissing($account);
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_invalid_details_return_422_and_self_deletion_returns_403(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin)->postJson(route('api.admin.users.store'), [
            'email' => $admin->email, 'role' => 'dispatcher', 'password' => 'short',
        ])->assertUnprocessable()->assertJsonValidationErrors(['name', 'role', 'email', 'password']);
        $this->patchJson(route('api.admin.users.update', $admin), ['role' => 'driver'])
            ->assertUnprocessable()->assertJsonValidationErrors('role');
        $this->deleteJson(route('api.admin.users.destroy', $admin))->assertForbidden();
        $this->assertSame(UserRole::Admin, $admin->refresh()->role);
    }

    public function test_password_change_keeps_only_the_current_admin_token(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $current = $admin->createToken('current');
        $other = $admin->createToken('other');

        $this->withToken($current->plainTextToken)->patchJson(route('api.admin.users.update', $admin), [
            'password' => 'NewPassword123',
        ])->assertOk();

        $this->assertTrue(Hash::check('NewPassword123', $admin->refresh()->password));
        $this->assertModelExists($current->accessToken);
        $this->assertModelMissing($other->accessToken);
    }

    public function test_guest_access_returns_401(): void
    {
        $this->getJson(route('api.admin.users.index'))->assertUnauthorized();
    }

    #[TestWith(['customer'])]
    #[TestWith(['driver'])]
    #[TestWith(['dispatcher'])]
    public function test_non_admin_management_requests_return_403(string $role): void
    {
        $user = User::factory()->create(['role' => $role]);
        $target = User::factory()->create();
        $this->actingAs($user)->getJson(route('api.admin.users.index'))->assertForbidden();
        $this->getJson(route('api.admin.users.show', $target))->assertForbidden();
        $this->postJson(route('api.admin.users.store'), ['role' => 'admin'])->assertForbidden();
        $this->patchJson(route('api.admin.users.update', $user), ['role' => 'admin'])->assertForbidden();
        $this->deleteJson(route('api.admin.users.destroy', $target))->assertForbidden();
        $this->assertModelExists($target);
    }
}
