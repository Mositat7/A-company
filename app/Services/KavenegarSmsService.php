<?php

namespace App\Services;

use App\Models\Distributor;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class KavenegarSmsService
{
    public function isConfigured(): bool
    {
        return $this->publicBase() !== null && trim((string) config('catalogue.kavenegar.key')) !== '';
    }

    public function send(string $phone, string $distributorId): void
    {
        $phone = $this->normalizePhone($phone);
        $distributor = Distributor::query()->find($distributorId);

        if ($distributor === null) {
            throw ValidationException::withMessages([
                'distributor' => 'پخش موردنظر را از فهرست انتخاب کنید.',
            ]);
        }

        $base = $this->publicBase();
        $key = trim((string) config('catalogue.kavenegar.key'));

        if ($base === null || $key === '') {
            throw ValidationException::withMessages([
                'phone' => 'تنظیمات درگاه ارسال پیامک کامل نیست.',
            ]);
        }

        $fields = [
            'receptor' => $phone,
            'message' => 'کاتالوگ '.$distributor->name."\n".$base.'distribution/'.rawurlencode($distributor->id),
        ];
        $sender = trim((string) config('catalogue.kavenegar.sender'));

        if ($sender !== '') {
            $fields['sender'] = $sender;
        }

        try {
            $response = Http::asForm()
                ->connectTimeout(5)
                ->timeout(12)
                ->post('https://api.kavenegar.com/v1/'.rawurlencode($key).'/sms/send.json', $fields);
        } catch (ConnectionException) {
            Log::warning('Catalogue SMS gateway connection failed.');

            throw ValidationException::withMessages([
                'phone' => 'ارسال پیامک تأیید نشد. اتصال به درگاه برقرار نشد.',
            ]);
        }

        $status = (int) data_get($response->json(), 'return.status', 0);

        if ($response->status() !== 200 || $status !== 200) {
            Log::warning('Catalogue SMS gateway refused the request.', [
                'http_status' => $response->status(),
                'gateway_status' => $status,
            ]);

            throw ValidationException::withMessages([
                'phone' => 'درگاه پیامک ارسال را تأیید نکرد. وضعیت ارسال را در پنل پیامک بررسی کنید.',
            ]);
        }
    }

    public function publicBase(): ?string
    {
        $url = trim((string) config('catalogue.public_url'));

        if (! filter_var($url, FILTER_VALIDATE_URL)) {
            return null;
        }

        $parts = parse_url($url);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true)) {
            return null;
        }

        if (array_intersect(['user', 'pass', 'query', 'fragment'], array_keys($parts))) {
            return null;
        }

        return rtrim($url, '/').'/';
    }

    public function normalizePhone(string $value): string
    {
        $value = str_replace(
            preg_split('//u', '۰۱۲۳۴۵۶۷۸۹٠١٢٣٤٥٦٧٨٩', -1, PREG_SPLIT_NO_EMPTY),
            str_split('01234567890123456789'),
            $value
        );
        $value = preg_replace('/[\s()\x{200E}\x{200F}-]+/u', '', $value);

        if ($value === null || ! preg_match('/^(?:0|\+98|0098|98)?(9[0-9]{9})$/D', $value, $matches)) {
            throw ValidationException::withMessages([
                'phone' => 'شمارهٔ موبایل ایران را وارد کنید.',
            ]);
        }

        return '0'.$matches[1];
    }
}
