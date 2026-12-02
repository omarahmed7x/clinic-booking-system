<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateOwner extends Command
{
    protected $signature = 'clinic:owner {username : اسم المستخدم (حروف إنجليزية)} {--name=صاحب العيادة}';

    protected $description = 'إنشاء (أو تحديث) حساب صاحب العيادة باسم مستخدم وكلمة سر.';

    public function handle(): int
    {
        $username = strtolower(trim((string) $this->argument('username')));
        if (! preg_match('/^[a-zA-Z0-9_.-]{3,30}$/', $username)) {
            $this->error('اسم المستخدم لازم يكون حروف إنجليزية أو أرقام من 3 لـ 30 (بدون مسافات).');

            return self::FAILURE;
        }

        $password = $this->secret('كلمة السر (12 حرف على الأقل، فيها حروف وأرقام)');
        if (strlen((string) $password) < 12) {
            $this->error('كلمة السر قصيرة.');

            return self::FAILURE;
        }

        $user = User::where('username', $username)->first() ?? new User(['username' => $username]);
        if (! $user->exists) {
            $user->name = $this->option('name');
        }
        $user->password = $password;
        $user->role = User::OWNER;
        $user->is_active = true;
        $user->save();

        $this->info("تم. اسم المستخدم [{$username}] دلوقتي صاحب العيادة ويقدر يدخل من /admin");

        return self::SUCCESS;
    }
}
