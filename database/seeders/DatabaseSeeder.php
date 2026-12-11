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
        // v61: the demo decision is taken first, because the production branch below used to generate a random password
        // with no condition at all, meaning a demo running on APP_ENV=production would take a random password
        // and the rest stayed as it was: the banner said password123 and nobody could sign in.
        // env() returns a boolean true, so the old `env('DEMO_MODE') === 'true'` comparison always failed.
        $demoMode = (bool) config('clinic.demo');

        // Safety: in production the seeder is refused without an explicit --force, and the password is generated
        // randomly and printed to the console once, instead of the known fixed one.
        if (app()->environment('production')) {
            $forced = false;
            try {
                $forced = (bool) $this->command?->option('force'); // both db:seed and migrate:fresh have --force
            } catch (\Throwable) {
                $forced = false;
            }
            if (! $forced) {
                $this->command?->error('db:seed مرفوض في production. لو متأكد تمامًا شغّله بـ: php artisan db:seed --force');

                return;
            }
            if ($demoMode) {
                $this->command?->warn('تحذير: ديمو مفتوح في production — كلمة السر المعروفة (password123) شغالة. اقفل DEMO_MODE قبل أي بيانات حقيقية.');
            } else {
                $this->seedPassword = Str::random(12);
                $this->command?->warn('تحذير: بيانات تجريبية في production! كلمة السر المؤقتة للحسابات: '.$this->seedPassword);
                $this->command?->warn('سجّلها دلوقتي (مش هتتعرض تاني) وغيّرها فورًا بعد أول دخول.');
            }
        }

        // Safety: the fixed password (password123) is for an explicit local demo or the tests only.
        // Any real run (Docker without DEMO_MODE=true, or a server) generates a random password printed once.
        if (! $demoMode && ! app()->environment('testing')) {
            $this->seedPassword = Str::random(14);
            $this->command?->warn('كلمة السر المؤقتة للحسابات التجريبية: '.$this->seedPassword);
            $this->command?->warn('سجّلها دلوقتي (مش هتتعرض تاني) وغيّرها فورًا بعد أول دخول.');
        }

        // Demo accounts. An account that already exists is left alone.
        // !! Change these passwords or delete these accounts before putting the site in front of a real clinic !!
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

        $specIcons = ['باطنة وقلب' => 'heart', 'نساء وتوليد' => 'baby', 'أطفال' => 'baby', 'جلدية وتجميل' => 'sparkles', 'عظام ومفاصل' => 'bone', 'علاج طبيعي' => 'activity'];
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

        // A demo doctor account linked to the first doctor's profile
        $firstDoctor = Doctor::where('name', 'د. أحمد سمير')->first();
        if ($firstDoctor) {
            $docUser = $this->account(['username' => 'doctor', 'name' => 'د. أحمد سمير'], User::DOCTOR);
            if (! $firstDoctor->user_id) {
                $firstDoctor->user_id = $docUser->id;
                $firstDoctor->save();
            }
        }

        // v53: providers who are not doctors (a lab technician, a radiology technician, a physiotherapist) in the same doctors table with a different type
        $extraProviders = [
            ['أ. سارة فتحي', 'علاج طبيعي', 'أخصائي علاج طبيعي وتأهيل بعد الإصابات والعمليات.', 250, 45, '#0f766e', [0, 2, 4], '12:00', '18:00', Doctor::TYPE_PHYSIO],
            ['أ. محمود صبري', '', 'فني تحاليل معملية داخل العيادة.', 0, 15, '#0369a1', [0, 1, 2, 3, 4], '09:00', '15:00', Doctor::TYPE_LAB],
            ['أ. هدى كمال', '', 'فني أشعة وسونار داخل العيادة.', 0, 20, '#7e22ce', [0, 1, 2, 3, 4], '10:00', '16:00', Doctor::TYPE_RADIOLOGY],
        ];
        foreach ($extraProviders as [$name, $spec, $bio, $fee, $slot, $color, $days, $from, $to, $type]) {
            $provider = Doctor::updateOrCreate(['name' => $name], [
                'provider_type' => $type, 'specialty' => $spec, 'specialty_id' => $spec ? ($specIds[$spec] ?? null) : null,
                'bio' => $bio, 'fee' => $fee, 'slot_minutes' => $slot, 'color' => $color,
                'is_active' => true, 'is_featured' => false, 'sort_order' => 50,
            ]);
            foreach (array_keys(WorkingHour::DAYS) as $d) {
                $works = in_array($d, $days, true);
                WorkingHour::updateOrCreate(['doctor_id' => $provider->id, 'weekday' => $d], [
                    'start_time' => $works ? $from : null, 'end_time' => $works ? $to : null, 'is_off' => ! $works,
                ]);
            }
            $provider->specialties()->sync($spec ? [$specIds[$spec]] : []);
        }

        // v53: the services, with a category, a booking mode (specialty? doctor?), a duration and re-examination
        $services = [
            ['كشف جديد', 'كشف وتشخيص كامل مع كتابة العلاج والتوصيات.', 'الكشف', null, 'stethoscope', true, true, true, 30, false],
            ['إعادة كشف', 'متابعة خلال 14 يوم من الكشف الأول بسعر مخفض.', 'الكشف', 150, 'repeat', false, true, true, 15, true],
            ['تحاليل وأشعة', 'تحاليل معملية وسونار داخل العيادة بنتايج سريعة.', 'تحاليل وأشعة', 250, 'flask', false, false, false, null, false],
            ['تحاليل دم', 'تحاليل دم معملية — الحجز من غير دكتور.', 'تحاليل وأشعة', 150, 'flask', false, false, false, 15, false],
            ['تحاليل بول', 'تحاليل بول معملية — الحجز من غير دكتور.', 'تحاليل وأشعة', 100, 'flask', false, false, false, 15, false],
            ['سونار', 'أشعة سونار مع فني الأشعة.', 'تحاليل وأشعة', 300, 'scan', false, false, true, 20, false],
            ['أشعة عادية', 'أشعة عادية مع فني الأشعة.', 'تحاليل وأشعة', 200, 'scan', false, false, true, 20, false],
            ['تطعيمات الأطفال', 'جدول التطعيمات الكامل حسب وزارة الصحة.', 'تطعيمات ومتابعة', 120, 'syringe', false, true, true, 15, false],
            ['متابعة حمل', 'متابعة دورية للأم والجنين مع سونار.', 'تطعيمات ومتابعة', 300, 'heart', false, true, true, 20, false],
            ['جلسات علاج طبيعي', 'جلسات تأهيل وعلاج طبيعي بإشراف متخصص.', 'علاج طبيعي', 200, 'bone', false, true, true, 45, false],
        ];
        $serviceModels = [];
        foreach ($services as [$name, $desc, $category, $price, $icon, $checkup, $reqSpec, $reqDoc, $duration, $reexam]) {
            $serviceModels[$name] = Service::updateOrCreate(['name' => $name], [
                'description' => $desc, 'category' => $category, 'icon' => $icon, 'is_active' => true,
                'is_checkup' => $checkup, 'requires_specialty' => $reqSpec, 'requires_doctor' => $reqDoc,
                'duration_minutes' => $duration, 'is_reexam' => $reexam,
                'price' => $price === null ? 0 : $price, 'price_set' => $price !== null,
            ]);
        }
        // Sub-services under lab tests and radiology (optional; the clinic is not forced to use them)
        $group = $serviceModels['تحاليل وأشعة'];
        foreach (['تحاليل دم', 'تحاليل بول', 'سونار', 'أشعة عادية'] as $child) {
            $serviceModels[$child]->update(['parent_id' => $group->id]);
        }

        // Linking services to specialties (empty means available to every specialty)
        $serviceModels['تطعيمات الأطفال']->specialties()->sync([$specIds['أطفال']]);
        $serviceModels['متابعة حمل']->specialties()->sync([$specIds['نساء وتوليد']]);
        $serviceModels['جلسات علاج طبيعي']->specialties()->sync([$specIds['علاج طبيعي']]);

        // Who offers what (a specific price and duration when they differ)
        $linkProviders = function (string $serviceName, array $providerNames, array $overrides = []) use ($serviceModels) {
            $ids = [];
            foreach ($providerNames as $pName) {
                $p = Doctor::where('name', $pName)->first();
                if ($p) {
                    $ids[$p->id] = ($overrides[$pName] ?? []) + ['source' => 'manual'];
                }
            }
            $serviceModels[$serviceName]->providers()->sync($ids);
        };

        $linkProviders('كشف جديد', Doctor::doctorsOnly()->pluck('name')->all());
        $linkProviders('إعادة كشف', Doctor::doctorsOnly()->pluck('name')->all());
        // Blood and urine tests run in the clinic with no doctor, so they are not linked to any provider
        $linkProviders('تحاليل دم', []);
        $linkProviders('تحاليل بول', []);
        $linkProviders('سونار', ['أ. هدى كمال']);
        $linkProviders('أشعة عادية', ['أ. هدى كمال']);
        // Child vaccinations: the paediatrician only (not every doctor in the specialty)
        $linkProviders('تطعيمات الأطفال', ['د. كريم فؤاد'], ['د. كريم فؤاد' => ['price' => 120, 'duration_minutes' => 15]]);
        $linkProviders('متابعة حمل', ['د. منى عبد الرحمن'], ['د. منى عبد الرحمن' => ['price' => 320, 'duration_minutes' => 20]]);
        $linkProviders('جلسات علاج طبيعي', ['أ. سارة فتحي', 'د. طارق حسن'], ['أ. سارة فتحي' => ['price' => 250, 'duration_minutes' => 45], 'د. طارق حسن' => ['price' => 200, 'duration_minutes' => 45]]);

        // Each doctor's specialties (primary and additional)
        foreach (Doctor::all() as $d) {
            if ($d->specialty_id) {
                $d->specialties()->syncWithoutDetaching([$d->specialty_id]);
            }
        }

        // Demo appointments (generated over the coming days)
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
                    // A service the doctor actually offers (not a parent or a group service)
                    $service = $doctor->services()->wherePivot('is_active', true)->where('services.is_active', true)
                        ->whereNotExists(function ($q) {
                            $q->select(\DB::raw(1))->from('services as c')->whereColumn('c.parent_id', 'services.id')->where('c.is_active', true);
                        })->inRandomOrder()->first();
                    // A provider with no service linked (such as the lab technician) gets no demo appointments generated
                    if (! $service) {
                        continue;
                    }
                    $duration = $service ? $service->durationForProvider($doctor) : $doctor->slot_minutes;
                    Appointment::create([
                        'code' => Appointment::makeCode(),
                        // Every third appointment belongs to the demo patient, and the rest are guest appointments with no account
                        'user_id' => $i % 3 === 0 ? $demoPatient->id : null,
                        'doctor_id' => $doctor->id,
                        'service_id' => $service?->id,
                        'service_name' => $service?->name,
                        'provider_name' => $doctor->name,
                        'specialty_name' => $doctor->specialty,
                        'specialty_id' => $doctor->specialty_id,
                        'duration_minutes' => $duration,
                        'price_state' => 'paid',
                        'patient_name' => $names[$i % count($names)],
                        'patient_phone' => '010'.str_pad((string) (10000000 + $i * 7919), 8, '0'),
                        'date' => $date,
                        'start_time' => $start->format('H:i:s'),
                        'end_time' => $start->copy()->addMinutes($duration)->format('H:i:s'),
                        'status' => $status,
                        'slot_key' => $status === Appointment::CANCELLED ? null : Appointment::slotKey($doctor->id, $date, $time),
                        'amount_due' => (int) ($service ? ($service->priceForProvider($doctor)['amount'] ?? $doctor->fee) : $doctor->fee),
                    ]);
                    $i++;
                }
            }
        }
    }
}
