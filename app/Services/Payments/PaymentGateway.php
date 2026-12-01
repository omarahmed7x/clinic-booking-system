<?php

namespace App\Services\Payments;

/**
 * واجهة بوابة الدفع. النسخة الحالية فيها بوابات يدوية بس (كاش / إنستاباي / محفظة):
 * مفيش أي بوابة إلكترونية حقيقية (Paymob / Fawry) متربطة حتى الآن.
 * لما مفاتيح بوابة حقيقية تتاح، اعمل كلاس بيطبّق الواجهة دي وضيفه في PaymentMethods.
 */
interface PaymentGateway
{
    /** مفتاح ثابت بيتخزن في قاعدة البيانات */
    public function key(): string;

    /** الاسم المعروض للمريض والموظف */
    public function label(): string;

    /** هل الطريقة متاحة للمريض (من الإعدادات) */
    public function isEnabled(): bool;

    /** تعليمات الدفع اللي بتظهر للمريض بعد الحجز (رقم محفظة / عنوان إنستاباي مثلاً) */
    public function instructions(): ?string;

    /** هل المريض يقدر يسيب رقم مرجع أو إيصال لإثبات التحويل؟ */
    public function acceptsProof(): bool;
}
