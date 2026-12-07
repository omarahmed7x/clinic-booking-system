<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>تذكرة حجز {{ $a->code }}</title>
<style nonce="{{ request()->attributes->get('csp_nonce') }}">
    * { box-sizing: border-box; }
    body { font-family: 'Segoe UI', Tahoma, sans-serif; margin: 0; background: #f1f5f9; color: #0f172a; display: grid; place-items: center; min-height: 100vh; }
    .slip { width: 340px; background: #fff; border-radius: 16px; padding: 24px; box-shadow: 0 10px 40px rgb(13 23 52 / .15); }
    .clinic { font-size: 18px; font-weight: 800; text-align: center; }
    .sub { text-align: center; font-size: 11px; color: #64748b; margin-top: 4px; }
    .code { text-align: center; margin: 14px 0; font-size: 24px; font-weight: 900; letter-spacing: 2px; border: 2px dashed #cbd5e1; border-radius: 12px; padding: 8px; direction: ltr; }
    dl { margin: 0; }
    .row { display: flex; justify-content: space-between; padding: 7px 0; border-bottom: 1px solid #f1f5f9; font-size: 13px; }
    .row:last-child { border: none; }
    dt { color: #64748b; font-weight: 700; } dd { margin: 0; font-weight: 800; }
    .foot { margin-top: 14px; text-align: center; font-size: 11px; color: #64748b; }
    .pay { margin-top: 12px; text-align: center; font-size: 12px; font-weight: 700; background: #f0fdf4; color: #047857; border-radius: 10px; padding: 8px; }
    @media print { body { background: #fff; } .slip { box-shadow: none; } .noprint { display: none; } }
</style>
</head>
<body>
<div>
    <div class="slip">
        <div class="clinic">{{ $clinic }}</div>
        <div class="sub">تذكرة ميعاد</div>
        <div class="code">{{ $a->code }}</div>
        <dl>
            <div class="row"><dt>المريض</dt><dd>{{ $a->patient_name }}</dd></div>
            <div class="row"><dt>الدكتور</dt><dd>{{ $a->doctor->name }}</dd></div>
            <div class="row"><dt>الخدمة</dt><dd>{{ $a->service?->name ?? 'كشف عادي' }}</dd></div>
            <div class="row"><dt>اليوم</dt><dd>{{ $a->date_label }}</dd></div>
            <div class="row"><dt>الساعة</dt><dd>{{ $a->time_label }}</dd></div>
            <div class="row"><dt>الكشف</dt><dd>@if ($a->price_state === 'unset') غير محدد @elseif ((int) $a->amount_due === 0) مجاني @else {{ $a->amount_due }} {{ \App\Models\Setting::get('currency', 'جنيه') }} @endif</dd></div>
        </dl>
        <div class="pay">الدفع كاش في العيادة عند الزيارة</div>
        <div class="foot">أطُبع {{ now()->format('Y/m/d H:i') }} · {{ config('clinic.name') }}</div>
    </div>
    <div class="noprint slip-actions">
        <button data-print-slip class="slip-print">طباعة</button>
    </div>
</div>
<script nonce="{{ request()->attributes->get('csp_nonce') }}">
    setTimeout(() => window.print(), 300);
    document.querySelector('[data-print-slip]')?.addEventListener('click', () => window.print());
</script>
</body>
</html>
