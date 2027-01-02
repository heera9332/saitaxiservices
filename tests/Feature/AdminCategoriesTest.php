<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Category;
use App\Models\Post;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Tests\TestCase;

class AdminCategoriesTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_staff_can_create_view_edit_and_move_a_category_branch(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $root = $this->postJson(route('api.admin.categories.store'), ['name' => 'Our routes'])
            ->assertCreated()->assertJsonPath('data.slug', 'our-routes')->assertJsonPath('data.status', 'active')
            ->assertJsonPath('data.parent_id', null)->json('data.id');
        $id = $this->postJson(route('api.admin.categories.store'), ['name' => 'Airport', 'parent_id' => $root])
            ->assertCreated()->assertJsonPath('data.parent_id', $root)->json('data.id');
        $child = Category::factory()->create(['parent_id' => $id]);
        Post::factory()->create(['category_id' => $child->id]);

        $this->getJson(route('api.admin.categories.index'))->assertOk()->assertJsonCount(3, 'data')
            ->assertJsonFragment(['id' => $child->id, 'parent_id' => $id, 'posts_count' => 1]);
        $this->getJson(route('api.admin.categories.show', $child))->assertOk()->assertJsonPath('data.parent_id', $id);
        $this->putJson(route('api.admin.categories.update', $id), [
            'name' => 'Airport transfers', 'slug' => '', 'status' => 'inactive', 'description' => 'All airports',
        ])->assertOk()->assertJsonPath('data.slug', 'airport')->assertJsonPath('data.parent_id', $root);
        $this->assertDatabaseHas('categories', ['id' => $id, 'name' => 'Airport transfers', 'status' => 'inactive', 'description' => 'All airports']);

        $this->patchJson(route('api.admin.categories.update', $id), ['parent_id' => null])
            ->assertOk()->assertJsonPath('data.parent_id', null);
        $this->patchJson(route('api.admin.categories.update', $root), ['parent_id' => $child->id])
            ->assertOk()->assertJsonPath('data.parent_id', $child->id);
        $this->assertTrue($child->parent->children->contains($child));
        $this->assertDatabaseHas('categories', ['id' => $root, 'parent_id' => $child->id]);
    }

    public function test_self_descendant_and_missing_parents_return_422(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $root = Category::factory()->create();
        $child = Category::factory()->for($root, 'parent')->create();
        $leaf = Category::factory()->for($child, 'parent')->create();

        foreach ([$root->id, $leaf->id, 99999] as $parent) {
            $this->patchJson(route('api.admin.categories.update', $root), ['parent_id' => $parent])
                ->assertUnprocessable()->assertJsonValidationErrors('parent_id');
        }
        $this->assertNull($root->refresh()->parent_id);
    }

    public function test_duplicate_generated_slugs_and_invalid_fields_return_422(): void
    {
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        Category::factory()->create(['slug' => 'local-rides']);

        $this->postJson(route('api.admin.categories.store'), ['name' => 'Local rides'])
            ->assertUnprocessable()->assertJsonValidationErrors('slug');
        $this->postJson(route('api.admin.categories.store'), ['slug' => 'bad slug', 'status' => 'unknown'])
            ->assertUnprocessable()->assertJsonValidationErrors(['name', 'slug', 'status']);
        $this->assertDatabaseCount('categories', 1);
    }

    public function test_deleting_a_parent_preserves_its_descendants_and_content(): void
    {
        $root = Category::factory()->create();
        $child = Category::factory()->for($root, 'parent')->create();
        $leaf = Category::factory()->for($child, 'parent')->create();
        $page = Post::factory()->for($root)->create(['post_type' => 'page']);
        $post = Post::factory()->for($child)->create();

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->deleteJson(route('api.admin.categories.destroy', $root))->assertNoContent();

        $this->assertModelMissing($root);
        $this->assertNull($child->refresh()->parent_id);
        $this->assertSame($child->id, $leaf->refresh()->parent_id);
        $this->assertNull($page->refresh()->category_id);
        $this->assertSame($child->id, $post->refresh()->category_id);
    }

    public function test_guests_receive_401_and_customers_receive_403_for_category_management(): void
    {
        $this->getJson(route('api.admin.categories.index'))->assertUnauthorized();
        $this->actingAs(User::factory()->create(['role' => UserRole::Customer]))
            ->postJson(route('api.admin.categories.store'), ['name' => 'Restricted'])->assertForbidden();
        $this->assertDatabaseCount('categories', 0);
    }
}
