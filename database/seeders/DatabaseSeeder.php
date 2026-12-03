<?php

namespace Database\Seeders;

use App\Models\Appointment;
use App\Models\Doctor;
use App\Models\Service;
use App\Models\Specialty;
use App\Models\User;
use App\Models\WorkingHour;
use App\Services\SlotService;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class DatabaseSeeder extends Seeder
{
    private string $seedPassword = 'password123';

    private function account(array $attrs, string $role): User
    {
        $query = isset($attrs['username'])
            ? User::where('username', $attrs['username'])
            : User::where('email', $attrs['email']);
        $user = $query->first();
        if (! $user) {
            $user = new User($attrs + ['password' => $this->seedPassword]);
            $user->role = $role;
            $user->is_active = true;
            $user->save();
        }

        return $user;
    }

    public function run(): void
    {
        // أمان: في production ممنوع السيدر إلا بـ --force صريح، وكلمة السر بتتولّد
        // عشوائي وتتطبع في الكونسول مرة واحدة بدل الثابتة المعروفة.
        if (app()->environment('production')) {
            $forced = false;
            try {
                $forced = (bool) $this->command?->option('force'); // db:seed ومigrate:fresh الاتنين عندهم --force
            } catch (\Throwable) {
                $forced = false;
            }
            if (! $forced) {
                $this->command?->error('db:seed مرفوض في production. لو متأكد تمامًا شغّله بـ: php artisan db:seed --force');

                return;
            }
            $this->seedPassword = Str::random(12);
            $this->command?->warn('تحذير: بيانات تجريبية في production! كلمة السر المؤقتة للحسابات: '.$this->seedPassword);
            $this->command?->warn('سجّلها دلوقتي (مش هتتعرض تاني) وغيّرها فورًا بعد أول دخول.');
        }

        // أمان: كلمة السر الثابتة (password123) للديمو المحلي الصريح أو الاختبارات بس.
        // أي تشغيل حقيقي (Docker بدون DEMO_MODE=true، أو سيرفر) بيولّد كلمة سر عشوائية تتطبع مرة واحدة.
        $demoMode = env('DEMO_MODE') === 'true';
        if (! $demoMode && ! app()->environment('testing')) {
            $this->seedPassword = Str::random(14);
            $this->command?->warn('كلمة السر المؤقتة للحسابات التجريبية: '.$this->seedPassword);
            $this->command?->warn('سجّلها دلوقتي (مش هتتعرض تاني) وغيّرها فورًا بعد أول دخول.');
        }

        // حسابات تجريبية. لو الحساب موجود منلمسوش.
        // !! غيّر الباسوردات دي أو احذف الحسابات قبل ما تنشر الموقع لعيادة حقيقية !!
        $this->account(['username' => 'owner', 'name' => 'صاحب العيادة'], User::OWNER);
        $this->account(['username' => 'admin', 'name' => 'مدير العيادة'], User::ADMIN);
        $this->account(['username' => 'secretary', 'name' => 'سكرتير العيادة'], User::SECRETARY);
        $demoPatient = $this->account(['email' => 'patient@clinic.test', 'name' => 'مريض تجريبي', 'phone' => '01012345678'], User::PATIENT);

        $doctors = [
            ['د. أحمد سمير', 'باطنة وقلب', 'استشاري الباطنة والقلب، خبرة أكثر من 15 سنة في تشخيص وعلاج أمراض القلب والضغط والسكر.', 400, 30, '#0e7490', [0, 1, 2, 3, 4], '10:00', '18:00'],
            ['د. منى عبد الرحمن', 'نساء وتوليد', 'متابعة الحمل والولادة والخصوبة، وعيادة نسائية بأحدث الأجهزة.', 350, 30, '#be185d', [0, 2, 4, 6], '12:00', '20:00'],
            ['د. كريم فؤاد', 'أطفال', 'رعاية متكاملة للأطفال من الولادة حتى سن 14 سنة، تطعيمات ومتابعة نمو.', 300, 20, '#1d4ed8', [0, 1, 2, 3, 4, 6], '16:00', '22:00'],
            ['د. هبة محمود', 'جلدية وتجميل', 'علاج مشاكل البشرة والشعر وحب الشباب والليزر والتجميل غير الجراحي.', 350, 30, '#7c3aed', [1, 3, 6], '11:00', '19:00'],
            ['د. طارق حسن', 'عظام ومفاصل', 'علاج إصابات الملاعب وآلام الظهر والمفاصل والعلاج الطبيعي.', 450, 30, '#c2410c', [0, 2, 3], '14:00', '20:00'],
        ];

        $specIcons = ['باطنة وقلب' => 'heart', 'نساء وتوليد' => 'baby', 'أطفال' => 'baby', 'جلدية وتجميل' => 'sparkles', 'عظام ومفاصل' => 'bone'];
        $specIds = [];
        foreach ($specIcons as $specName => $icon) {
            $specIds[$specName] = Specialty::updateOrCreate(['name' => $specName], ['icon' => $icon, 'is_active' => true])->id;
        }

        foreach ($doctors as [$name, $spec, $bio, $fee, $slot, $color, $days, $from, $to]) {
            $doctor = Doctor::updateOrCreate(['name' => $name], [
                'specialty' => $spec, 'specialty_id' => $specIds[$spec], 'bio' => $bio, 'fee' => $fee,
                'slot_minutes' => $slot, 'color' => $color, 'is_active' => true,
            ]);
            foreach (array_keys(WorkingHour::DAYS) as $d) {
                $works = in_array($d, $days, true);
                WorkingHour::updateOrCreate(['doctor_id' => $doctor->id, 'weekday' => $d], [
                    'start_time' => $works ? $from : null,
                    'end_time' => $works ? $to : null,
                    'is_off' => ! $works,
                ]);
            }
        }

        // حساب دكتور تجريبي مربوط بملف أول دكتور
        $firstDoctor = Doctor::where('name', 'د. أحمد سمير')->first();
        if ($firstDoctor) {
            $docUser = $this->account(['username' => 'doctor', 'name' => 'د. أحمد سمير'], User::DOCTOR);
            if (! $firstDoctor->user_id) {
                $firstDoctor->user_id = $docUser->id;
                $firstDoctor->save();
            }
        }

        $services = [
            ['كشف جديد', 'كشف وتشخيص كامل مع كتابة العلاج والتوصيات.', 0, 'stethoscope'],
            ['إعادة كشف', 'متابعة خلال 14 يوم من الكشف الأول بسعر مخفض.', 150, 'repeat'],
            ['تحاليل وأشعة', 'تحاليل معملية وسونار داخل العيادة بنتايج سريعة.', 250, 'flask'],
            ['تطعيمات الأطفال', 'جدول التطعيمات الكامل حسب وزارة الصحة.', 120, 'syringe'],
            ['متابعة حمل', 'متابعة دورية للأم والجنين مع سونار.', 300, 'heart'],
            ['جلسات علاج طبيعي', 'جلسات تأهيل وعلاج طبيعي بإشراف متخصص.', 200, 'bone'],
        ];
        foreach ($services as [$name, $desc, $price, $icon]) {
            // «كشف جديد» سعره لكل دكتور، فمفيش له سعر ثابت
            Service::updateOrCreate(['name' => $name], ['description' => $desc, 'price' => $price, 'icon' => $icon, 'is_active' => true, 'is_checkup' => $name === 'كشف جديد']);
        }

        // حجوزات تجريبية (بتتولّد على الأيام الجاية)
        if (Appointment::count() === 0) {
            $names = ['محمد إبراهيم', 'سارة علي', 'يوسف خالد', 'نورهان أحمد', 'عمر حسين', 'ليلى مصطفى', 'مصطفى عادل', 'آية محمود'];
            $statuses = [Appointment::CONFIRMED, Appointment::PENDING, Appointment::PENDING, Appointment::CONFIRMED, Appointment::CANCELLED];
            $i = 0;
            $slots = app(SlotService::class);
            foreach (Doctor::all() as $doctor) {
                for ($day = 0; $day < 6 && $i < 18; $day++) {
                    $date = Carbon::today()->addDays($day)->toDateString();
                    $free = $slots->available($doctor, $date);
                    if (count($free) < 3) {
                        continue;
                    }
                    $time = $free[1];
                    $status = $statuses[$i % count($statuses)];
                    $start = Carbon::createFromFormat('H:i', $time);
                    Appointment::create([
                        'code' => Appointment::makeCode(),
                        // كل حجز تالت مربوط بالمريض التجريبي، والباقي حجوزات زائر بدون حساب
                        'user_id' => $i % 3 === 0 ? $demoPatient->id : null,
                        'doctor_id' => $doctor->id,
                        'service_id' => Service::inRandomOrder()->first()->id,
                        'patient_name' => $names[$i % count($names)],
                        'patient_phone' => '010'.str_pad((string) (10000000 + $i * 7919), 8, '0'),
                        'date' => $date,
                        'start_time' => $start->format('H:i:s'),
                        'end_time' => $start->copy()->addMinutes($doctor->slot_minutes)->format('H:i:s'),
                        'status' => $status,
                        'slot_key' => $status === Appointment::CANCELLED ? null : Appointment::slotKey($doctor->id, $date, $time),
                        'amount_due' => $doctor->fee,
                    ]);
                    $i++;
                }
            }
        }
    }
}
