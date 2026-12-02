{{-- قالب إيميل موحّد (RTL) — . بيتوصّل بالإرسال الفعلي في المرحلة 1 --}}
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', config('clinic.name'))</title>
</head>
<body style="margin:0;background:#f1f5f9;font-family:Tahoma,Arial,sans-serif;direction:rtl;text-align:right;color:#0f172a">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f1f5f9;padding:24px 12px">
    <tr><td align="center">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width:560px;background:#ffffff;border-radius:16px;overflow:hidden">
            <tr><td style="background:#2558eb;background-image:linear-gradient(135deg,#2558eb,#1d45d8);padding:20px 24px;color:#ffffff;font-size:20px;font-weight:bold">
                {{ config('clinic.name') }}
            </td></tr>
            <tr><td style="padding:24px;font-size:15px;line-height:1.9">
                @yield('content')
            </td></tr>
            <tr><td style="padding:16px 24px;background:#f8fafc;color:#64748b;font-size:12px;line-height:1.8">
                الرسالة دي اتبعتت تلقائيًا من {{ config('clinic.name') }}. لو مش إنت اللي طلبتها تجاهلها.
            </td></tr>
        </table>
    </td></tr>
</table>
</body>
</html>
