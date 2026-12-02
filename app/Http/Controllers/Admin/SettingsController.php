<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSection;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSettingsRequest;
use App\Models\Setting;
use App\Services\CatalogueService;
use Illuminate\Http\RedirectResponse;

class SettingsController extends Controller
{
    public function update(UpdateSettingsRequest $request, CatalogueService $catalogue): RedirectResponse
    {
        $data = $request->validated();

        Setting::put([
            'site_name' => (string) ($data['site_name'] ?? ''),
            'site_logo' => (string) ($data['site_logo'] ?? ''),
            'about' => (string) ($data['about'] ?? ''),
            'seo_title' => (string) ($data['seo_title'] ?? ''),
            'seo_description' => (string) ($data['seo_description'] ?? ''),
            'seo_keywords' => (string) ($data['seo_keywords'] ?? ''),
            'seo_image' => (string) ($data['seo_image'] ?? ''),
        ]);

        $catalogue->refresh();

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Settings->value])
            ->with('notice', 'تنظیمات سئو و برند ذخیره شد.');
    }

    public function clearCache(CatalogueService $catalogue): RedirectResponse
    {
        $catalogue->refresh();
        Setting::forgetCache();

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Settings->value])
            ->with('notice', 'کش کاتالوگ و سئو پاک شد. صفحه‌ها از این پس تازه ساخته می‌شوند.');
    }
}
