<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\Car;
use App\Models\Media;
use App\Models\Post;
use App\Models\TourPackage;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class MediaLibraryTest extends TestCase
{
    use LazilyRefreshDatabase;

    public function test_staff_can_upload_edit_and_delete_an_image(): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $image = UploadedFile::fake()->createWithContent('Fleet.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        $this->actingAs($admin)->postJson(route('api.admin.media.store'), ['file' => $image])
            ->assertCreated()->assertJsonPath('data.title', 'Fleet')->assertJsonPath('data.width', 1)
            ->assertJsonPath('data.uploader', $admin->name);

        $media = Media::query()->sole();
        $disk->assertExists($media->path);
        $this->patchJson(route('api.admin.media.update', $media), [
            'alt_text' => 'Taxi by the station', 'path' => 'other.png', 'uploaded_by' => null,
        ])->assertOk()->assertJsonPath('data.alt_text', 'Taxi by the station');
        $this->getJson(route('api.admin.media.show', $media))->assertOk()
            ->assertJsonPath('data.url', '/storage/'.$media->path)->assertJsonPath('data.uploader', $admin->name);
        $this->deleteJson(route('api.admin.media.destroy', $media))->assertNoContent();
        $disk->assertMissing($media->path);
        $this->assertModelMissing($media);
    }

    #[TestWith(['avif'])]
    #[TestWith(['webp'])]
    public function test_admin_can_upload_modern_images_with_dimensions(string $extension): void
    {
        $disk = Storage::fake('public');
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $image = new UploadedFile(__DIR__."/../Fixtures/car.{$extension}", "car.{$extension}", test: true);

        $this->actingAs($admin)->postJson(route('api.admin.media.store'), ['file' => $image])
            ->assertCreated()
            ->assertJsonPath('data.mime_type', "image/{$extension}")
            ->assertJsonPath('data.width', 16)
            ->assertJsonPath('data.height', 12);

        $media = Media::query()->sole();
        $this->assertStringEndsWith(".{$extension}", $media->path);
        $disk->assertExists($media->path);
    }

    public function test_search_and_type_filter_apply_before_pagination(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $first = Media::factory()->create(['caption' => 'Airport shuttle']);
        Media::factory()->create(['title' => 'Airport pickup']);
        Media::factory()->create(['title' => 'Airport receipt', 'mime_type' => 'application/pdf']);

        $this->actingAs($admin)->getJson(route('api.admin.media.index', [
            'search' => 'Airport', 'type' => 'image', 'page' => 2, 'per_page' => 1,
        ]))->assertOk()->assertJsonPath('meta.total', 2)->assertJsonPath('data.0.id', $first->id);
        $this->getJson(route('api.admin.media.index', ['type' => 'pdf']))->assertOk()->assertJsonPath('meta.total', 1);
    }

    public function test_anonymous_and_customer_requests_are_denied(): void
    {
        $this->getJson(route('api.admin.media.index'))->assertUnauthorized();
        $customer = User::factory()->create(['role' => UserRole::Customer]);
        $this->actingAs($customer)->postJson(route('api.admin.media.store'))->assertForbidden();
    }

    public function test_invalid_or_oversized_files_return_422(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $files = [
            UploadedFile::fake()->createWithContent('photo.png', '<script>alert(1)</script>'),
            UploadedFile::fake()->create('large.pdf', 2049, 'application/pdf'),
        ];

        foreach ($files as $file) {
            $this->postJson(route('api.admin.media.store'), ['file' => $file])->assertUnprocessable()->assertJsonValidationErrors('file');
        }
        $this->assertDatabaseCount('media', 0);
    }

    public function test_deleting_an_image_embedded_in_page_content_returns_409(): void
    {
        $media = Media::factory()->create();
        Post::factory()->create(['post_type' => 'page', 'content' => '![Taxi]('.$media->url().')']);

        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))
            ->deleteJson(route('api.admin.media.destroy', $media))->assertConflict();
        $this->assertModelExists($media);
    }

    public function test_deleting_referenced_files_returns_409(): void
    {
        Storage::fake('public');
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]));
        $references = [
            [Car::class, 'car_image'],
            [Post::class, 'featured_image'],
            [TourPackage::class, 'banner_image'],
            [TourPackage::class, 'featured_image'],
            [User::class, 'profile_image'],
        ];

        foreach ($references as [$model, $field]) {
            $media = Media::factory()->create();
            $model::factory()->create([$field => $media->url()]);
            $this->deleteJson(route('api.admin.media.destroy', $media))->assertConflict();
            $this->assertModelExists($media);
        }
    }
}
