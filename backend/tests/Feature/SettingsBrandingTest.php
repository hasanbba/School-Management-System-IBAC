<?php

namespace Tests\Feature;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class SettingsBrandingTest extends TestCase
{
    use RefreshDatabase;

    private function admin(): User
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'manage-settings', 'guard_name' => 'web']));
        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    public function test_settings_require_the_manage_settings_permission(): void
    {
        $this->getJson('/api/settings')->assertUnauthorized();

        Sanctum::actingAs(User::factory()->create(), ['*']);
        $this->getJson('/api/settings')->assertForbidden();
        $this->postJson('/api/settings', ['school_name' => 'X'])->assertForbidden();
        $this->deleteJson('/api/settings/logo')->assertForbidden();
    }

    public function test_defaults_are_returned_and_branding_is_saved_and_public(): void
    {
        Storage::fake('public');
        $this->admin();

        $this->getJson('/api/settings')->assertOk()->assertJsonPath('theme.primary', '#147461');

        $this->post('/api/settings', [
            'school_name' => 'Sunrise School',
            'tagline' => 'Learn',
            'established_year' => '1998',
            'facebook_url' => 'https://facebook.com/sunrise',
            'theme' => ['preset' => 'ocean', 'primary' => '#1f5fa8', 'sidebar' => 'light', 'radius' => 'pill'],
            'logo' => UploadedFile::fake()->image('logo.png', 200, 200),
        ], ['Accept' => 'application/json'])->assertOk()
            ->assertJsonPath('theme.sidebar', 'light')
            ->assertJsonPath('theme.design', 'professional')
            ->assertJsonPath('theme.font', 'jakarta')
            ->assertJsonPath('theme.accent', '#c59854');

        $setting = SchoolSetting::current();
        $this->assertSame('Sunrise School', $setting->school_name);
        Storage::disk('public')->assertExists($setting->logo);

        $this->getJson('/api/website')->assertOk()
            ->assertJsonPath('setting.theme.primary', '#1f5fa8')
            ->assertJsonPath('setting.logo', $setting->logo);
    }

    public function test_a_design_can_be_chosen(): void
    {
        $this->admin();

        $this->postJson('/api/settings', ['theme' => ['design' => 'executive']])->assertOk()->assertJsonPath('theme.design', 'executive');
        $this->getJson('/api/settings')->assertJsonPath('theme.design', 'executive');
    }

    public function test_sidebar_icon_color_can_be_set_and_cleared(): void
    {
        $this->admin();

        $this->postJson('/api/settings', ['theme' => ['icon_color' => '#ff7a59']])->assertOk()->assertJsonPath('theme.icon_color', '#ff7a59');
        $this->postJson('/api/settings', ['theme' => ['icon_color' => '']])->assertOk()->assertJsonPath('theme.icon_color', null);
    }

    public function test_text_and_icon_size_options_are_saved_and_validated(): void
    {
        $this->admin();

        $this->postJson('/api/settings', ['theme' => ['font_size' => 'large', 'icon_size' => 'small', 'text_color' => '#222222', 'sidebar_text' => '#eeeeee']])->assertOk()
            ->assertJsonPath('theme.font_size', 'large')
            ->assertJsonPath('theme.icon_size', 'small')
            ->assertJsonPath('theme.text_color', '#222222')
            ->assertJsonPath('theme.sidebar_text', '#eeeeee');

        $this->postJson('/api/settings', ['theme' => ['font_size' => 'tiny']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['icon_size' => 'huge']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['text_color' => 'black']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['sidebar_text' => 'white']])->assertUnprocessable();
    }

    public function test_invalid_colors_and_urls_are_rejected(): void
    {
        $this->admin();

        $this->postJson('/api/settings', ['theme' => ['primary' => 'red']])->assertUnprocessable()->assertJsonValidationErrors('theme.primary');
        $this->postJson('/api/settings', ['theme' => ['sidebar' => 'neon']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['design' => 'flashy']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['font' => 'comic']])->assertUnprocessable();
        $this->postJson('/api/settings', ['theme' => ['icon_color' => 'gold']])->assertUnprocessable();
        $this->postJson('/api/settings', ['website_url' => 'javascript:alert(1)'])->assertUnprocessable();
        $this->postJson('/api/settings', ['established_year' => '98'])->assertUnprocessable();
    }

    public function test_replacing_and_removing_the_logo_deletes_the_old_file(): void
    {
        Storage::fake('public');
        $this->admin();

        $this->post('/api/settings', ['logo' => UploadedFile::fake()->image('a.png')], ['Accept' => 'application/json'])->assertOk();
        $first = SchoolSetting::current()->logo;
        $this->post('/api/settings', ['logo' => UploadedFile::fake()->image('b.png')], ['Accept' => 'application/json'])->assertOk();
        $second = SchoolSetting::current()->logo;

        Storage::disk('public')->assertMissing($first);
        Storage::disk('public')->assertExists($second);

        $this->deleteJson('/api/settings/logo')->assertOk();
        Storage::disk('public')->assertMissing($second);
        $this->assertNull(SchoolSetting::current()->logo);
    }
}
