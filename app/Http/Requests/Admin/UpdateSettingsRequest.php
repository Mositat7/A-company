<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSettingsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return [
            'site_name' => ['required', 'string', 'max:120'],
            'site_logo' => ['nullable', 'string', 'max:80', 'exists:images,id'],
            'about' => ['nullable', 'string', 'max:500'],
            'seo_title' => ['nullable', 'string', 'max:70'],
            'seo_description' => ['nullable', 'string', 'max:170'],
            'seo_keywords' => ['nullable', 'string', 'max:255'],
            'seo_image' => ['nullable', 'string', 'max:80', 'exists:images,id'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'site_name.required' => 'نام مجموعه را وارد کنید.',
            'site_name.max' => 'نام مجموعه حداکثر ۱۲۰ نویسه است.',
            'about.max' => 'توضیح کوتاه حداکثر ۵۰۰ نویسه است.',
            'seo_title.max' => 'عنوان سئو حداکثر ۷۰ نویسه است.',
            'seo_description.max' => 'توضیحات متا حداکثر ۱۷۰ نویسه است.',
            'seo_keywords.max' => 'کلمات کلیدی حداکثر ۲۵۵ نویسه است.',
            'site_logo.exists' => 'لوگوی انتخاب‌شده پیدا نشد.',
            'seo_image.exists' => 'عکس اشتراک‌گذاری انتخاب‌شده پیدا نشد.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'site_name' => 'نام مجموعه',
            'site_logo' => 'لوگوی سایت',
            'about' => 'توضیح کوتاه دربارهٔ مجموعه',
            'seo_title' => 'عنوان سئو',
            'seo_description' => 'توضیحات متا',
            'seo_keywords' => 'کلمات کلیدی',
            'seo_image' => 'عکس اشتراک‌گذاری',
        ];
    }
}
