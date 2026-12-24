<?php

namespace Tests\Feature;

use App\Models\SchoolClass;
use App\Models\Student;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ConvertImagesToWebpTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_images_are_converted_and_references_updated(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('old.png', 300, 200)->store('photos', 'public');
        $student = Student::query()->create(['name' => 'Photo Student', 'class_id' => SchoolClass::query()->create(['name' => 'One'])->id, 'photo' => $path]);

        $this->artisan('images:convert-to-webp')->assertSuccessful();

        $student->refresh();
        $this->assertStringEndsWith('.webp', $student->photo);
        Storage::disk('public')->assertExists($student->photo);
        Storage::disk('public')->assertMissing($path);
    }

    public function test_dry_run_changes_nothing(): void
    {
        Storage::fake('public');
        $path = UploadedFile::fake()->image('old.png', 300, 200)->store('photos', 'public');
        $student = Student::query()->create(['name' => 'Photo Student', 'class_id' => SchoolClass::query()->create(['name' => 'One'])->id, 'photo' => $path]);

        $this->artisan('images:convert-to-webp --dry-run')->assertSuccessful();

        $this->assertSame($path, $student->refresh()->photo);
        Storage::disk('public')->assertExists($path);
    }
}
