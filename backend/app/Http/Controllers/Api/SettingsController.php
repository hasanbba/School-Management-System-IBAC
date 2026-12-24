<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\SchoolSetting;
use App\Support\ImageStorage;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    public const DEFAULT_THEME = [
        'preset' => 'emerald',
        'primary' => '#147461',
        'accent' => '#c59854',
        'sidebar' => 'dark',
        'radius' => 'rounded',
        'design' => 'professional',
        'font' => 'jakarta',
        'icon_color' => null,
        'icon_size' => 'medium',
        'font_size' => 'normal',
        'text_color' => null,
        'sidebar_text' => null,
    ];

    public function show(): JsonResponse
    {
        return response()->json($this->payload(SchoolSetting::current()));
    }

    public function update(Request $request): JsonResponse
    {
        $data = $request->validate([
            'school_name' => 'sometimes|required|string|max:150',
            'tagline' => 'nullable|string|max:200',
            'address' => 'nullable|string|max:300',
            'phone' => 'nullable|string|max:60',
            'email' => 'nullable|email|max:150',
            'about' => 'nullable|string|max:5000',
            'principal_name' => 'nullable|string|max:150',
            'principal_designation' => 'nullable|string|max:150',
            'principal_message' => 'nullable|string|max:5000',
            'established_year' => 'nullable|digits:4',
            'school_code' => 'nullable|string|max:60',
            'website_url' => 'nullable|url|max:255',
            'facebook_url' => 'nullable|url|max:255',
            'office_hours' => 'nullable|string|max:255',
            'footer_text' => 'nullable|string|max:255',
            'logo' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:5120',
            'theme' => 'nullable|array',
            'theme.preset' => 'nullable|string|max:30',
            'theme.primary' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.accent' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.sidebar' => 'nullable|in:dark,light,brand',
            'theme.radius' => 'nullable|in:sharp,rounded,pill',
            'theme.design' => 'nullable|in:professional,executive,modern',
            'theme.icon_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.icon_size' => 'nullable|in:small,medium,large',
            'theme.font_size' => 'nullable|in:normal,large,xlarge',
            'theme.text_color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.sidebar_text' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'theme.font' => 'nullable|in:jakarta,inter,poppins,dmsans,nunito',
        ]);

        $setting = SchoolSetting::current();

        if ($request->hasFile('logo')) {
            $this->deleteLogoFile($setting);
            $data['logo'] = ImageStorage::storeAsWebp($request->file('logo'), 'website');
        } else {
            unset($data['logo']);
        }

        if (array_key_exists('theme', $data)) {
            $data['theme'] = array_merge(self::DEFAULT_THEME, $data['theme'] ?? []);
        }

        $setting->update($data);

        return response()->json($this->payload($setting->refresh()));
    }

    public function removeLogo(): JsonResponse
    {
        $setting = SchoolSetting::current();
        $this->deleteLogoFile($setting);
        $setting->update(['logo' => null]);

        return response()->json($this->payload($setting->refresh()));
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(SchoolSetting $setting): array
    {
        return array_merge($setting->toArray(), [
            'theme' => array_merge(self::DEFAULT_THEME, $setting->theme ?? []),
        ]);
    }

    private function deleteLogoFile(SchoolSetting $setting): void
    {
        if ($setting->logo) {
            Storage::disk('public')->delete($setting->logo);
        }
    }
}
