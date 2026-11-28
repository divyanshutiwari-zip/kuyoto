<?php

namespace App\Console\Commands;

use App\Models\Admin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

/** php artisan kuyoto:make-superadmin — creates/updates the owner account. 2FA is enrolled on first login. */
class MakeSuperadmin extends Command
{
    protected $signature = 'kuyoto:make-superadmin {--email=} {--name=Owner} {--password=}';

    protected $description = 'Create or reset the Kuyoto superadmin (owner) account';

    public function handle(): int
    {
        $email = strtolower((string) ($this->option('email') ?: $this->ask('Superadmin email')));
        $password = (string) ($this->option('password') ?: $this->secret('Password (min 12, upper+lower+number+symbol)'));
        $v = Validator::make(['email' => $email, 'password' => $password], ['email' => 'required|email', 'password' => ['required', Password::min(12)->mixedCase()->numbers()->symbols()]]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }
        $a = Admin::updateOrCreate(['email' => $email], ['name' => (string) $this->option('name'), 'password' => $password, 'is_super' => true, 'status' => 'active']);
        $path = trim((string) config('kuyoto.admin_path'), '/');
        $this->info("Superadmin ready: {$a->email}");
        $this->line($path === '' ? 'WARNING: ADMIN_PATH is empty in .env — set a secret path (e.g. ADMIN_PATH=kx-control-7781) to enable the panel.' : 'Login: '.url('/'.$path.'/login').'  (2FA setup on first login)');

        return self::SUCCESS;
    }
}
