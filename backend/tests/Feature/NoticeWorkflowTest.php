<?php

namespace Tests\Feature;

use App\Models\Notice;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class NoticeWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_notice_management_requires_authentication_and_manage_notices_permission(): void
    {
        $this->getJson('/api/notices')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/notices')->assertForbidden();
        $this->postJson('/api/notices', ['title' => 'No access', 'body' => 'Body'])->assertForbidden();
        $this->putJson('/api/notices/1', ['title' => 'No access'])->assertForbidden();
        $this->deleteJson('/api/notices/1')->assertForbidden();
        $this->assertDatabaseCount('notices', 0);
    }

    public function test_notice_can_be_created_viewed_updated_and_deleted(): void
    {
        $this->authenticateWithNoticePermission();

        $created = $this->postJson('/api/notices', [
            'title' => 'Winter vacation',
            'body' => 'School is closed from 20 December.',
            'publish_date' => '2026-12-01',
            'expiry_date' => '2026-12-31',
            'is_published' => true,
            'target' => 'all',
        ])->assertCreated()->assertJsonPath('title', 'Winter vacation');
        $id = $created->json('id');

        $this->getJson("/api/notices/$id")->assertOk()->assertJsonPath('expiry_date', '2026-12-31');
        $this->putJson("/api/notices/$id", ['title' => 'Winter vacation (updated)', 'is_published' => false])->assertOk();
        $this->assertDatabaseHas('notices', ['id' => $id, 'title' => 'Winter vacation (updated)', 'is_published' => false, 'body' => 'School is closed from 20 December.']);

        $this->deleteJson("/api/notices/$id")->assertOk();
        $this->assertDatabaseMissing('notices', ['id' => $id]);
        $this->getJson("/api/notices/$id")->assertNotFound();
    }

    public function test_notice_input_is_validated(): void
    {
        $this->authenticateWithNoticePermission();
        $valid = ['title' => 'Valid notice', 'body' => 'Valid body'];

        $this->postJson('/api/notices', [])->assertUnprocessable()->assertJsonValidationErrors(['title', 'body']);
        $this->postJson('/api/notices', [...$valid, 'title' => str_repeat('a', 256)])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->postJson('/api/notices', [...$valid, 'publish_date' => 'soon'])->assertUnprocessable()->assertJsonValidationErrors('publish_date');
        $this->postJson('/api/notices', [...$valid, 'publish_date' => '2026-12-10', 'expiry_date' => '2026-12-01'])
            ->assertUnprocessable()->assertJsonValidationErrors('expiry_date');
        $this->postJson('/api/notices', [...$valid, 'target' => 'everyone-else'])->assertUnprocessable()->assertJsonValidationErrors('target');
        $this->postJson('/api/notices', [...$valid, 'is_published' => 'maybe'])->assertUnprocessable()->assertJsonValidationErrors('is_published');
        $this->assertDatabaseCount('notices', 0);

        $this->postJson('/api/notices', [...$valid, 'publish_date' => '2026-12-10', 'expiry_date' => '2026-12-10', 'target' => 'teachers', 'is_published' => false])->assertCreated();
        $this->postJson('/api/notices', [...$valid, 'expiry_date' => '2026-12-31'])->assertCreated();
    }

    public function test_notice_update_is_validated_but_allows_partial_changes(): void
    {
        $this->authenticateWithNoticePermission();
        $notice = Notice::query()->create(['title' => 'Editable', 'body' => 'Body', 'publish_date' => '2026-12-10']);

        $this->putJson("/api/notices/$notice->id", ['is_published' => false])->assertOk();
        $this->putJson("/api/notices/$notice->id", ['title' => ''])->assertUnprocessable()->assertJsonValidationErrors('title');
        $this->putJson("/api/notices/$notice->id", ['body' => ''])->assertUnprocessable()->assertJsonValidationErrors('body');
        $this->putJson("/api/notices/$notice->id", ['expiry_date' => '2026-12-01'])->assertUnprocessable()->assertJsonValidationErrors('expiry_date');

        $this->assertDatabaseHas('notices', ['id' => $notice->id, 'title' => 'Editable', 'is_published' => false]);
    }

    public function test_new_notice_is_published_to_everyone_by_default(): void
    {
        $this->authenticateWithNoticePermission();

        $created = $this->postJson('/api/notices', ['title' => 'Defaults', 'body' => 'Body'])->assertCreated();

        $this->assertDatabaseHas('notices', ['id' => $created->json('id'), 'is_published' => true, 'target' => 'all']);
    }

    public function test_notices_can_be_searched_and_paginated_in_the_admin_list(): void
    {
        $this->authenticateWithNoticePermission();
        Notice::query()->create(['title' => 'Exam routine', 'body' => 'Midterm details']);
        Notice::query()->create(['title' => 'Holiday', 'body' => 'Eid vacation']);
        Notice::query()->create(['title' => 'Draft', 'body' => 'Not ready', 'is_published' => false]);

        $this->getJson('/api/notices')->assertOk()->assertJsonCount(3, 'data');
        $this->getJson('/api/notices?search=vacation')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.title', 'Holiday');
        $this->getJson('/api/notices?per_page=2')->assertOk()->assertJsonCount(2, 'data')->assertJsonPath('total', 3);
    }

    public function test_public_notice_list_shows_only_published_notices_without_login(): void
    {
        Notice::query()->create(['title' => 'Visible', 'body' => 'Public body', 'is_published' => true]);
        Notice::query()->create(['title' => 'Hidden draft', 'body' => 'Private body', 'is_published' => false]);

        $response = $this->getJson('/api/notices-public')->assertOk()->assertJsonCount(1, 'data');

        $this->assertSame('Visible', $response->json('data.0.title'));
        $this->assertStringNotContainsString('Hidden draft', $response->getContent());
    }

    public function test_public_notice_list_is_newest_first_and_paginated_by_twenty(): void
    {
        foreach (range(1, 22) as $number) {
            $notice = Notice::query()->create(['title' => "Notice $number", 'body' => 'Body']);
            $notice->created_at = now()->addMinutes($number);
            $notice->save();
        }

        $response = $this->getJson('/api/notices-public')->assertOk()->assertJsonCount(20, 'data')->assertJsonPath('total', 22);

        $this->assertSame('Notice 22', $response->json('data.0.title'));
        $this->getJson('/api/notices-public?page=2')->assertOk()->assertJsonCount(2, 'data');
    }

    public function test_website_home_includes_only_the_five_latest_published_notices(): void
    {
        foreach (range(1, 7) as $number) {
            $notice = Notice::query()->create(['title' => "Notice $number", 'body' => 'Body']);
            $notice->created_at = now()->addMinutes($number);
            $notice->save();
        }
        Notice::query()->create(['title' => 'Draft', 'body' => 'Body', 'is_published' => false]);

        $response = $this->getJson('/api/website')->assertOk()->assertJsonCount(5, 'notices');

        $titles = collect($response->json('notices'))->pluck('title');
        $this->assertSame('Notice 7', $titles->first());
        $this->assertNotContains('Draft', $titles->all());
    }

    public function test_expired_and_scheduled_notices_are_hidden_from_the_public_site(): void
    {
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->notice('No dates');
        $this->notice('Started yesterday', publishDate: '2026-12-14');
        $this->notice('Starts today', publishDate: '2026-12-15');
        $this->notice('Expires today', expiryDate: '2026-12-15');
        $this->notice('Expires in future', publishDate: '2026-12-01', expiryDate: '2026-12-31');
        $this->notice('Expired yesterday', expiryDate: '2026-12-14');
        $this->notice('Long expired', publishDate: '2026-01-01', expiryDate: '2026-01-31');
        $this->notice('Starts tomorrow', publishDate: '2026-12-16');
        $this->notice('Draft with valid dates', publishDate: '2026-12-01', expiryDate: '2026-12-31', published: false);

        $visible = ['No dates', 'Started yesterday', 'Starts today', 'Expires today', 'Expires in future'];
        $listed = collect($this->getJson('/api/notices-public')->assertOk()->json('data'))->pluck('title')->all();
        $home = collect($this->getJson('/api/website')->assertOk()->json('notices'))->pluck('title')->all();

        $this->assertEqualsCanonicalizing($visible, $listed);
        $this->assertEqualsCanonicalizing($visible, $home);
        $this->getJson('/api/notices-public')->assertJsonPath('total', 5);
        Carbon::setTestNow();
    }

    public function test_a_notice_disappears_after_its_expiry_date_and_appears_on_its_publish_date(): void
    {
        $this->notice('Scheduled', publishDate: '2026-12-10', expiryDate: '2026-12-12');

        foreach (['2026-12-09' => 0, '2026-12-10' => 1, '2026-12-12' => 1, '2026-12-13' => 0] as $day => $expected) {
            Carbon::setTestNow("$day 12:00:00");
            $this->getJson('/api/notices-public')->assertOk()->assertJsonCount($expected, 'data');
        }
        Carbon::setTestNow();
    }

    public function test_notices_for_students_or_teachers_are_not_shown_on_the_public_site(): void
    {
        $this->authenticateWithNoticePermission();
        $this->notice('For everyone');
        $this->notice('Students only', target: 'students');
        $this->notice('Teachers only', target: 'teachers');

        $this->assertSame(['For everyone'], collect($this->getJson('/api/notices-public')->assertOk()->json('data'))->pluck('title')->all());
        $this->assertSame(['For everyone'], collect($this->getJson('/api/website')->assertOk()->json('notices'))->pluck('title')->all());
        $this->getJson('/api/notices-public')->assertJsonPath('total', 1);
        $this->assertStringNotContainsString('Teachers only', $this->getJson('/api/website')->getContent());
        $this->getJson('/api/notices')->assertOk()->assertJsonCount(3, 'data');
    }

    public function test_expired_notices_stay_in_the_admin_list_so_they_can_be_managed(): void
    {
        $this->authenticateWithNoticePermission();
        Carbon::setTestNow('2026-12-15 10:00:00');
        $this->notice('Expired yesterday', expiryDate: '2026-12-14');
        $this->notice('Scheduled', publishDate: '2026-12-20');

        $this->getJson('/api/notices')->assertOk()->assertJsonCount(2, 'data');
        $this->getJson('/api/notices-public')->assertOk()->assertJsonCount(0, 'data');
        Carbon::setTestNow();
    }

    public function test_unpublishing_a_notice_removes_it_from_the_public_site(): void
    {
        $this->authenticateWithNoticePermission();
        $notice = Notice::query()->create(['title' => 'Temporary', 'body' => 'Body']);
        $this->getJson('/api/notices-public')->assertOk()->assertJsonCount(1, 'data');

        $this->putJson("/api/notices/$notice->id", ['is_published' => false])->assertOk();

        $this->getJson('/api/notices-public')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/notices')->assertOk()->assertJsonCount(1, 'data');
    }

    private function notice(string $title, ?string $publishDate = null, ?string $expiryDate = null, bool $published = true, string $target = 'all'): Notice
    {
        return Notice::query()->create([
            'title' => $title,
            'body' => 'Body',
            'publish_date' => $publishDate,
            'expiry_date' => $expiryDate,
            'is_published' => $published,
            'target' => $target,
        ]);
    }

    private function authenticateWithNoticePermission(): User
    {
        $permission = Permission::query()->create(['name' => 'manage-notices', 'guard_name' => 'web']);
        $role = Role::query()->create(['name' => 'notice-manager', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);
        $user = User::factory()->create();
        $user->assignRole($role);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }
}
