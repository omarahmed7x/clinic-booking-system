<?php

namespace App\Http\Requests;

use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** التحقق من فورم الحجز العام (اتفصل من الكنترولر). */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'doctor_id' => 'required|exists:doctors,id',
            'specialty_id' => 'nullable|exists:specialties,id',
            'service_id' => 'nullable|exists:services,id',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'notes' => 'nullable|string|max:500',
            'patient_email' => 'nullable|email:rfc|max:120',
            // v7: طرق الدفع معطّلة، الحجز دايمًا كاش عند الزيارة، وأي قيمة جاية من الفورم بتتجاهل
            'payment_method' => ['nullable', 'string', Rule::in(['cash'])],
            'payment_reference' => 'nullable|string|max:0',
            'privacy' => ['accepted'],
            // مصيدة بوتات: الخانة مخفية، ولو اتملت الطلب بيترفض
            'website' => ['nullable', 'prohibited'],
        ];
    }

    public function messages(): array
    {
        return [
            'privacy.accepted' => 'لازم توافق على سياسة الخصوصية والشروط قبل الحجز.',
            'website.prohibited' => 'الطلب مش صالح. جرّب تاني من المتصفح.',
            'patient_phone.regex' => 'اكتب رقم موبايل مصري صحيح (مثال: 01012345678)',
            'patient_email.email' => 'اكتب إيميل صحيح أو سيب الخانة فاضية.',
            'time.required' => 'اختار ميعاد من المواعيد المتاحة',
            'date.required' => 'اختار يوم الحجز',
        ];
    }
}
