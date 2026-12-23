<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileAvatarTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_cannot_upload(): void
    {
        $this->post('/profile/avatar', [])->assertRedirect('/admin');
    }

    public function test_photo_is_cropped_square_converted_to_webp_and_replaced(): void
    {
        Storage::fake('avatars');
        $user = User::factory()->create();

        // Wide, large photo.
        $this->actingAs($user)->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('me.jpg', 1600, 900)])
            ->assertSessionHasNoErrors();

        $first = $user->fresh()->avatar;
        $this->assertStringEndsWith('.webp', $first);

        $bytes = Storage::disk('avatars')->get($first);
        $this->assertSame('WEBP', substr($bytes, 8, 4));
        $this->assertLessThanOrEqual(200 * 1024, strlen($bytes));
        [$w, $h] = getimagesizefromstring($bytes);
        $this->assertSame($w, $h);
        $this->assertLessThanOrEqual(512, $w);

        // Shared with every page + profile page.
        $url = Storage::disk('avatars')->url($first);
        $this->get('/profile')->assertInertia(fn ($page) => $page->where('profile.avatar_url', $url)->where('auth.user.avatar_url', $url));

        // Replacing removes the old file.
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->image('new.png', 300, 300)]);
        Storage::disk('avatars')->assertMissing($first);
        Storage::disk('avatars')->assertExists($user->fresh()->avatar);

        // Removing clears it.
        $current = $user->fresh()->avatar;
        $this->delete('/profile/avatar')->assertSessionHasNoErrors();
        $this->assertNull($user->fresh()->avatar);
        Storage::disk('avatars')->assertMissing($current);
    }

    public function test_rejects_non_images_and_oversized_files(): void
    {
        Storage::fake('avatars');
        $this->actingAs(User::factory()->create());

        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->create('x.pdf', 10, 'application/pdf')])->assertSessionHasErrors('avatar');
        $this->post('/profile/avatar', ['avatar' => UploadedFile::fake()->create('big.png', 6144, 'image/png')])->assertSessionHasErrors('avatar');
        $this->post('/profile/avatar', [])->assertSessionHasErrors('avatar');
    }
}
