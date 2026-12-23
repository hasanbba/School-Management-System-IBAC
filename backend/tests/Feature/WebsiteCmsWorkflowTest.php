<?php

namespace Tests\Feature;

use App\Models\AdmissionEnquiry;
use App\Models\Gallery;
use App\Models\SchoolSetting;
use App\Models\Slider;
use App\Models\Student;
use App\Models\Teacher;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WebsiteCmsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_cms_endpoints_require_authentication_and_manage_notices_permission(): void
    {
        $this->getJson('/api/cms/setting')->assertUnauthorized();
        $this->getJson('/api/cms/enquiries')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/cms/setting')->assertForbidden();
        $this->putJson('/api/cms/setting', ['school_name' => 'Hacked'])->assertForbidden();
        $this->getJson('/api/cms/sliders')->assertForbidden();
        $this->postJson('/api/cms/sliders', ['title' => 'Nope'])->assertForbidden();
        $this->deleteJson('/api/cms/galleries/1')->assertForbidden();
        $this->getJson('/api/cms/enquiries')->assertForbidden();
        $this->putJson('/api/cms/enquiries/1', ['status' => 'closed'])->assertForbidden();
        $this->assertDatabaseCount('school_settings', 0);
    }

    public function test_school_settings_can_be_saved_and_updated(): void
    {
        $this->authenticateWithCmsPermission();

        $this->putJson('/api/cms/setting', [
            'school_name' => 'Bright Future School',
            'tagline' => 'Learn and grow',
            'phone' => '01700000000',
            'principal_name' => 'Principal Name',
        ])->assertOk()->assertJsonPath('school_name', 'Bright Future School');
        $this->putJson('/api/cms/setting', ['tagline' => 'Updated tagline'])->assertOk();

        $this->assertDatabaseCount('school_settings', 1);
        $this->getJson('/api/cms/setting')
            ->assertOk()
            ->assertJsonPath('school_name', 'Bright Future School')
            ->assertJsonPath('tagline', 'Updated tagline');
    }

    public function test_school_logo_upload_is_stored_and_validated(): void
    {
        Storage::fake('public');
        $this->authenticateWithCmsPermission();

        $response = $this->post('/api/cms/setting', ['_method' => 'PUT', 'school_name' => 'Logo School', 'logo' => UploadedFile::fake()->image('logo.png')], ['Accept' => 'application/json'])->assertOk();

        Storage::disk('public')->assertExists($response->json('logo'));
        $this->postJson('/api/cms/setting', [])->assertStatus(405);
        $this->putJson('/api/cms/setting', ['logo' => UploadedFile::fake()->create('logo.pdf', 10, 'application/pdf')])
            ->assertUnprocessable()->assertJsonValidationErrors('logo');
    }

    public function test_unknown_fields_cannot_be_written_into_school_settings(): void
    {
        $this->authenticateWithCmsPermission();

        $this->putJson('/api/cms/setting', ['school_name' => 'Safe School', 'id' => 99, 'created_at' => '2000-01-01'])->assertOk();

        $this->assertNotSame(99, SchoolSetting::query()->firstOrFail()->id);
        $this->assertDatabaseMissing('school_settings', ['id' => 99]);
    }

    public function test_sliders_can_be_created_with_an_image_listed_in_order_and_deleted(): void
    {
        Storage::fake('public');
        $this->authenticateWithCmsPermission();

        $second = $this->postJson('/api/cms/sliders', ['title' => 'Second', 'sort_order' => 2])->assertCreated();
        $first = $this->post('/api/cms/sliders', ['title' => 'First', 'sort_order' => 1, 'image' => UploadedFile::fake()->image('banner.jpg')], ['Accept' => 'application/json'])->assertCreated();
        Storage::disk('public')->assertExists($first->json('image'));

        $this->getJson('/api/cms/sliders')->assertOk()->assertJsonCount(2)->assertJsonPath('0.title', 'First')->assertJsonPath('1.title', 'Second');
        $this->postJson('/api/cms/sliders', ['title' => 'Bad', 'image' => UploadedFile::fake()->create('notes.txt', 5, 'text/plain')])
            ->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->deleteJson('/api/cms/sliders/'.$second->json('id'))->assertOk();
        $this->deleteJson('/api/cms/sliders/9999')->assertNotFound();
        $this->getJson('/api/cms/sliders')->assertOk()->assertJsonCount(1);
    }

    public function test_gallery_images_can_be_added_listed_and_deleted(): void
    {
        Storage::fake('public');
        $this->authenticateWithCmsPermission();

        $created = $this->post('/api/cms/galleries', ['title' => 'Sports day', 'category' => 'Events', 'image' => UploadedFile::fake()->image('sports.png')], ['Accept' => 'application/json'])->assertCreated();
        Storage::disk('public')->assertExists($created->json('image'));
        $this->post('/api/cms/galleries', ['title' => 'Oversized', 'image' => UploadedFile::fake()->image('big.png')->size(6000)], ['Accept' => 'application/json'])
            ->assertUnprocessable()->assertJsonValidationErrors('image');

        $this->getJson('/api/cms/galleries')->assertOk()->assertJsonCount(1)->assertJsonPath('0.category', 'Events');
        $this->deleteJson('/api/cms/galleries/'.$created->json('id'))->assertOk();
        $this->assertDatabaseCount('galleries', 0);
        $this->deleteJson('/api/cms/galleries/9999')->assertNotFound();
    }

    public function test_public_website_shows_active_content_without_login(): void
    {
        SchoolSetting::query()->create(['school_name' => 'Public School']);
        Slider::query()->create(['title' => 'Later', 'sort_order' => 2, 'is_active' => true]);
        Slider::query()->create(['title' => 'Earlier', 'sort_order' => 1, 'is_active' => true]);
        Slider::query()->create(['title' => 'Hidden', 'sort_order' => 0, 'is_active' => false]);
        foreach (range(1, 14) as $number) {
            Gallery::query()->create(['title' => "Photo $number"]);
        }
        foreach (range(1, 10) as $number) {
            Teacher::query()->create(['name' => "Active $number"]);
        }
        Teacher::query()->create(['name' => 'Retired', 'status' => 'inactive']);
        Student::query()->create(['name' => 'Student One']);

        $response = $this->getJson('/api/website')->assertOk();

        $response->assertJsonPath('setting.school_name', 'Public School')
            ->assertJsonCount(2, 'sliders')
            ->assertJsonPath('sliders.0.title', 'Earlier')
            ->assertJsonCount(12, 'gallery')
            ->assertJsonCount(8, 'teachers')
            ->assertJsonPath('stats.students', 1)
            ->assertJsonPath('stats.teachers', 11);
        $this->assertNotContains('Retired', collect($response->json('teachers'))->pluck('name')->all());
        $this->assertNotContains('Hidden', collect($response->json('sliders'))->pluck('title')->all());
    }

    public function test_public_website_never_exposes_private_teacher_details(): void
    {
        Teacher::query()->create([
            'name' => 'Public Teacher',
            'designation' => 'Head Teacher',
            'email' => 'private@example.com',
            'phone' => '01799999999',
            'nid' => '1234567890',
            'address' => 'Private address',
            'qualification' => 'MSc',
            'salary' => 45000,
            'joining_date' => '2020-01-01',
            'photo' => 'photos/private.jpg',
        ]);

        $response = $this->getJson('/api/website')->assertOk();

        $teacher = $response->json('teachers.0');
        $this->assertSame(['designation', 'id', 'name'], collect($teacher)->keys()->sort()->values()->all());
        $this->assertSame('Public Teacher', $teacher['name']);
        $this->assertSame('Head Teacher', $teacher['designation']);
        foreach (['private@example.com', '01799999999', '1234567890', 'Private address', '45000'] as $secret) {
            $this->assertStringNotContainsString($secret, $response->getContent());
        }
    }

    public function test_public_gallery_is_paginated_by_twenty_four(): void
    {
        foreach (range(1, 26) as $number) {
            Gallery::query()->create(['title' => "Photo $number"]);
        }

        $this->getJson('/api/website/gallery')->assertOk()->assertJsonCount(24, 'data')->assertJsonPath('total', 26);
        $this->getJson('/api/website/gallery?page=2')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_public_admission_enquiry_can_be_submitted_and_is_validated(): void
    {
        $this->postJson('/api/admission-enquiry', [
            'student_name' => 'Little Learner',
            'phone' => '01700000000',
            'guardian_name' => 'Parent Name',
            'class' => 'Class 1',
            'message' => 'Please call me.',
        ])->assertCreated()->assertJsonPath('student_name', 'Little Learner');

        $this->assertDatabaseHas('admission_enquiries', ['student_name' => 'Little Learner', 'status' => 'new']);
        $this->postJson('/api/admission-enquiry', [])->assertUnprocessable()->assertJsonValidationErrors(['student_name', 'phone']);
        $this->postJson('/api/admission-enquiry', ['student_name' => 'X', 'phone' => '1', 'message' => str_repeat('a', 2001)])
            ->assertUnprocessable()->assertJsonValidationErrors('message');
        $this->postJson('/api/admission-enquiry', ['student_name' => 'X', 'phone' => '1', 'status' => 'admitted'])->assertCreated();
        $this->assertDatabaseHas('admission_enquiries', ['student_name' => 'X', 'status' => 'new']);
    }

    public function test_public_admission_enquiry_is_rate_limited(): void
    {
        $payload = ['student_name' => 'Spam', 'phone' => '01700000000'];

        foreach (range(1, 5) as $attempt) {
            $this->postJson('/api/admission-enquiry', $payload)->assertCreated();
        }
        $this->postJson('/api/admission-enquiry', $payload)->assertTooManyRequests();
        $this->assertDatabaseCount('admission_enquiries', 5);
    }

    public function test_enquiries_can_be_searched_filtered_and_their_status_updated(): void
    {
        $this->authenticateWithCmsPermission();
        $first = AdmissionEnquiry::query()->create(['student_name' => 'Alpha Child', 'phone' => '01711111111', 'class' => 'Class 1']);
        AdmissionEnquiry::query()->create(['student_name' => 'Beta Child', 'phone' => '01722222222', 'guardian_name' => 'Beta Parent', 'status' => 'contacted']);
        AdmissionEnquiry::query()->create(['student_name' => 'Gamma Child', 'phone' => '01733333333']);

        $this->getJson('/api/cms/enquiries')->assertOk()->assertJsonCount(3, 'data')->assertJsonPath('new_enquiries_count', 2);
        $this->getJson('/api/cms/enquiries?search=Beta Parent')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.student_name', 'Beta Child');
        $this->getJson('/api/cms/enquiries?search=01733')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/cms/enquiries?status=contacted')->assertOk()->assertJsonCount(1, 'data');
        $this->getJson('/api/cms/enquiries?status=bogus')->assertOk()->assertJsonCount(3, 'data');

        $this->putJson("/api/cms/enquiries/$first->id", ['status' => 'admitted'])->assertOk()->assertJsonPath('status', 'admitted');
        $this->putJson("/api/cms/enquiries/$first->id", ['status' => 'bogus'])->assertUnprocessable()->assertJsonValidationErrors('status');
        $this->putJson('/api/cms/enquiries/9999', ['status' => 'closed'])->assertNotFound();
        $this->getJson('/api/cms/enquiries')->assertOk()->assertJsonPath('new_enquiries_count', 1);
    }

    private function authenticateWithCmsPermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-notices', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'cms-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
