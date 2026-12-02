@php
    use App\Enums\AdminSection;
@endphp

<section class="panel editor sms-panel" aria-labelledby="sms-title">
  <div class="panel-heading">
    <span class="panel-icon"><x-admin-icon name="chat" /></span>
    <h2 id="sms-title">ارسال لینک کاتالوگ</h2>
  </div>

  @if (! $smsReady)
    <p class="message error">برای فعال‌سازی ارسال، آدرس عمومی کاتالوگ و کلید کاوه‌نگار را در تنظیمات سرور وارد کنید.</p>
  @endif

  @if (empty($state['distributors']))
    <p><a href="{{ route('admin.index', ['section' => AdminSection::Distributors->value]) }}">ابتدا یک پخش ثبت کنید</a>.</p>
  @endif

  <form method="post" class="record-form" id="sms-form" action="{{ route('admin.sms.send') }}">
    @csrf
    <label for="phone">شمارهٔ موبایل گیرنده</label>
    <input id="phone" name="phone" type="tel" inputmode="tel" dir="ltr" autocomplete="off" maxlength="32" placeholder="09123456789" value="{{ old('phone') }}" required>

    <label for="distributor">پخش</label>
    <select id="distributor" name="distributor" required>
      <option value="">انتخاب پخش</option>
      @foreach ($state['distributors'] as $id => $distributor)
        <option value="{{ $id }}" @selected(old('distributor') === (string) $id)>{{ $distributor['name'] }}</option>
      @endforeach
    </select>

    <button class="primary" type="submit" @if (! $smsReady || empty($state['distributors'])) disabled @endif>ارسال لینک کاتالوگ</button>
  </form>
</section>
