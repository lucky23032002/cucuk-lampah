<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PublicStorageTest extends TestCase
{
    use RefreshDatabase;

    public function test_uploaded_vendor_logo_is_accessible_via_storage_url(): void
    {
        Storage::fake('public');

        $user = User::create([
            'name' => 'Admin Test',
            'email' => 'admin@example.com',
            'password' => bcrypt('password'),
            'role' => 'admin',
            'roles' => ['admin'],
            'is_active' => true,
        ]);

        // Put a real temporary file into the actual public disk path as well to verify /storage/{path} route.
        $rel = 'vendor/test-logo-check.png';
        $full = storage_path('app/public/' . $rel);
        @mkdir(dirname($full), 0777, true);
        file_put_contents($full, base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII='));

        try {
            $res = $this->get('/storage/' . $rel);
            $res->assertOk();

            $this->get('/storage/.gitignore')->assertNotFound();
            $this->get('/storage/../.env')->assertNotFound();
            $this->get('/storage/vendor/nonexistent-file.png')->assertNotFound();
        } finally {
            @unlink($full);
        }

        // Also test vendor upload flow
        $this->actingAs($user)->put('/vendor', [
            'name' => 'Cucuk Lampah',
            'photo' => UploadedFile::fake()->image('logo.png', 100, 100),
        ])->assertRedirect();
    }
}
