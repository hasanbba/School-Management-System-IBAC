<?php

namespace Tests\Feature;

use App\Support\ImageStorage;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ImageStorageTest extends TestCase
{
    public function test_png_is_stored_as_webp_at_half_size_with_same_dimensions(): void
    {
        Storage::fake('public');
        $file = $this->noisyPng(800, 600);

        $path = ImageStorage::storeAsWebp($file, 'photos');

        $this->assertStringEndsWith('.webp', $path);
        Storage::disk('public')->assertExists($path);
        $stored = Storage::disk('public')->get($path);
        $this->assertLessThanOrEqual($file->getSize() * 0.5, strlen($stored));
        [$width, $height, $type] = getimagesizefromstring($stored);
        $this->assertSame([800, 600, IMAGETYPE_WEBP], [$width, $height, $type]);
    }

    public function test_max_side_caps_the_longest_edge_keeping_ratio(): void
    {
        Storage::fake('public');

        $path = ImageStorage::storeAsWebp($this->noisyPng(2400, 1200), 'photos', 'public', 1600);

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([1600, 800], [$width, $height]);
    }

    public function test_images_below_the_cap_keep_their_dimensions(): void
    {
        Storage::fake('public');

        $path = ImageStorage::storeAsWebp($this->noisyPng(900, 1200), 'photos', 'public', 1600);

        [$width, $height] = getimagesizefromstring(Storage::disk('public')->get($path));
        $this->assertSame([900, 1200], [$width, $height]);
    }

    public function test_transparency_survives_conversion(): void
    {
        Storage::fake('public');
        $image = imagecreatetruecolor(40, 40);
        imagesavealpha($image, true);
        imagealphablending($image, false);
        imagefill($image, 0, 0, imagecolorallocatealpha($image, 0, 0, 0, 127));
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($image, $path);

        $stored = ImageStorage::storeAsWebp(new UploadedFile($path, 'logo.png', 'image/png', null, true), 'website');

        $result = imagecreatefromstring(Storage::disk('public')->get($stored));
        $this->assertSame(127, (imagecolorat($result, 5, 5) >> 24) & 0x7F);
    }

    public function test_unreadable_images_fall_back_to_the_original_file(): void
    {
        Storage::fake('public');
        $path = tempnam(sys_get_temp_dir(), 'bad');
        file_put_contents($path, 'not an image');

        $stored = ImageStorage::storeAsWebp(new UploadedFile($path, 'x.png', 'image/png', null, true), 'photos');

        Storage::disk('public')->assertExists($stored);
        $this->assertStringEndsNotWith('.webp', $stored);
    }

    private function noisyPng(int $width, int $height): UploadedFile
    {
        $image = imagecreatetruecolor($width, $height);
        for ($x = 0; $x < $width; $x += 4) {
            for ($y = 0; $y < $height; $y += 4) {
                imagefilledrectangle($image, $x, $y, $x + 3, $y + 3, imagecolorallocate($image, ($x * 7) % 256, ($y * 5) % 256, ($x + $y) % 256));
            }
        }
        $path = tempnam(sys_get_temp_dir(), 'png');
        imagepng($image, $path, 0);

        return new UploadedFile($path, 'photo.png', 'image/png', null, true);
    }
}
