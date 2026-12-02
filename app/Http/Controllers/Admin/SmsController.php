<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdminSection;
use App\Http\Controllers\Controller;
use App\Services\KavenegarSmsService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Throwable;

class SmsController extends Controller
{
    public function send(Request $request, KavenegarSmsService $sms): RedirectResponse
    {
        $validated = $request->validate(
            [
                'phone' => ['required', 'string', 'max:32'],
                'distributor' => ['required', 'string', 'max:80', 'exists:distributors,id'],
            ],
            [
                'phone.required' => 'شمارهٔ موبایل گیرنده را وارد کنید.',
                'phone.max' => 'شمارهٔ موبایل معتبر نیست.',
                'distributor.required' => 'پخش موردنظر را از فهرست انتخاب کنید.',
                'distributor.exists' => 'پخش موردنظر را از فهرست انتخاب کنید.',
            ]
        );

        try {
            $sms->send($validated['phone'], $validated['distributor']);
        } catch (ValidationException $error) {
            throw $error;
        } catch (Throwable $error) {
            report($error);

            return redirect()
                ->route('admin.index', ['section' => AdminSection::Sms->value])
                ->withInput()
                ->with('error', 'ارسال پیامک تأیید نشد.');
        }

        return redirect()
            ->route('admin.index', ['section' => AdminSection::Sms->value])
            ->with('notice', 'درگاه پیامک، ارسال لینک کاتالوگ را پذیرفت.');
    }
}
