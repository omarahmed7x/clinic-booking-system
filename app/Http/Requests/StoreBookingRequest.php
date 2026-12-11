<?php

namespace App\Http\Requests;

use App\Http\Controllers\Auth\RegisterController;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validation for the public booking form (split out of the controller). */
class StoreBookingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            // v53: what is required (specialty and doctor) comes from the service settings, and the final check is in BookingRules
            'doctor_id' => 'nullable|exists:doctors,id',
            'specialty_id' => 'nullable|exists:specialties,id',
            'service_id' => 'nullable|exists:services,id',
            // Re-examination: the previous booking code (the full check is on the server)
            'previous_code' => 'nullable|string|max:12',
            'date' => 'required|date_format:Y-m-d',
            'time' => 'required|date_format:H:i',
            'patient_name' => 'required|string|min:3|max:100',
            'patient_phone' => ['required', 'regex:'.RegisterController::PHONE_REGEX],
            'notes' => 'nullable|string|max:500',
            'patient_email' => 'nullable|email:rfc|max:120',
            // v7: payment methods are disabled, the booking is always cash at the visit, and any value coming from the form is ignored
            'payment_method' => ['nullable', 'string', Rule::in(['cash'])],
            'payment_reference' => 'nullable|string|max:0',
            'privacy' => ['accepted'],
            // A bot trap: the field is hidden, and the request is refused if it is filled in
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
            'doctor_id.exists' => 'الدكتور المختار مش موجود، اختار دكتور من القايمة.',
            'specialty_id.exists' => 'التخصص المختار مش موجود، اختار تخصص من القايمة.',
            'service_id.exists' => 'الخدمة المختارة مش موجودة، اختار خدمة من القايمة.',
        ];
    }
}
