<?php

namespace Tests\Feature\Admin;

use App\Models\GalleryAlbum;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GalleryAlbumFivePhotosTest extends TestCase
{
    use RefreshDatabase;

    public function test_creating_album_requires_exactly_five_photos_and_exposes_them_in_public_api(): void
    {
        Storage::fake('public');

        $admin = User::factory()->create([
            'role' => 'admin_full_access',
            'is_active' => true,
        ]);

        // Fewer than 5 photos must fail validation
        $this->actingAs($admin, 'web')
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Album Kurang Foto',
                'gdrive_folder_url' => 'https://drive.google.com/drive/folders/abc123XYZ',
                'photos' => [
                    UploadedFile::fake()->image('p1.jpg'),
                    UploadedFile::fake()->image('p2.jpg'),
                ],
            ])
            ->assertSessionHasErrors('photos');

        // Exactly 5 photos succeeds
        $this->actingAs($admin, 'web')
            ->post(route('admin.gallery-albums.store'), [
                'title' => 'Dokumentasi Weekly Run #45',
                'description' => 'Keseruan lari bersama SH3',
                'gdrive_folder_url' => 'https://drive.google.com/drive/folders/abc123XYZ',
                'photos' => [
                    UploadedFile::fake()->image('p1.jpg'),
                    UploadedFile::fake()->image('p2.jpg'),
                    UploadedFile::fake()->image('p3.jpg'),
                    UploadedFile::fake()->image('p4.jpg'),
                    UploadedFile::fake()->image('p5.jpg'),
                ],
            ])
            ->assertRedirect(route('admin.gallery-albums.index'))
            ->assertSessionHasNoErrors();

        $album = GalleryAlbum::where('title', 'Dokumentasi Weekly Run #45')->firstOrFail();
        $this->assertSame(5, $album->galleries()->count());

        $this->getJson('/api/v1/gallery-albums/'.$album->id)
            ->assertOk()
            ->assertJsonPath('data.title', 'Dokumentasi Weekly Run #45')
            ->assertJsonPath('data.galleries_count', 5)
            ->assertJsonCount(5, 'data.galleries')
            ->assertJsonPath('data.gdrive_folder_url', 'https://drive.google.com/drive/folders/abc123XYZ');
    }
}
