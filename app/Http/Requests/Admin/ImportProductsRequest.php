<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportProductsRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        $maximumKilobytes = max(1, (int) config('catalogue.import.max_file_kilobytes', 10240));

        return [
            'brand' => ['required', 'string', 'max:80', 'exists:brands,id'],
            'file' => ['required', 'file', 'extensions:xlsx', 'max:'.$maximumKilobytes],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'brand.required' => 'برند را انتخاب کنید.',
            'brand.exists' => 'برند انتخاب‌شده پیدا نشد.',
            'file.required' => 'فایل اکسل را انتخاب کنید.',
            'file.file' => 'فایل انتخاب‌شده معتبر نیست.',
            'file.extensions' => 'فقط فایل اکسل با پسوند xlsx پذیرفته می‌شود.',
            'file.max' => 'حجم فایل اکسل بیش از حد مجاز است.',
        ];
    }

    /**
     * @return array<string, string>
     */
    public function attributes(): array
    {
        return [
            'brand' => 'برند',
            'file' => 'فایل اکسل',
        ];
    }
}
