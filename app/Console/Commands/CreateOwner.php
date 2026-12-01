<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class CreateOwner extends Command
{
    protected $signature = 'clinic:owner {email} {--name=صاحب العيادة}';

    protected $description = 'إنشاء (أو ترقية) حساب صاحب العيادة. بيسأل عن كلمة السر.';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->secret('كلمة السر (8 حروف على الأقل)');
        if (strlen((string) $password) < 8) {
            $this->error('كلمة السر قصيرة.');

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name = $user->exists ? $user->name : $this->option('name');
        $user->password = $password;
        $user->role = User::OWNER;
        $user->is_active = true;
        $user->save();

        $this->info("تم. {$email} دلوقتي صاحب العيادة.");

        return self::SUCCESS;
    }
}
