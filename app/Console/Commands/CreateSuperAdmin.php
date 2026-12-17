<?php

namespace App\Console\Commands;

use App\Models\SuperAdmin;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Create a control-panel (main domain) account, or reset its password if the email exists.
 *
 *   php artisan main:admin admin@sajilobhoj.com --name="Santosh"
 */
class CreateSuperAdmin extends Command
{
    protected $signature = 'main:admin {email} {--name= : Display name (defaults to the part of the email before @)}';

    protected $description = 'Create a control-panel account for the main domain, or reset its password';

    public function handle(): int
    {
        $email = strtolower($this->argument('email'));
        $password = $this->secret('Password (min 8 characters)');

        $validator = Validator::make(['email' => $email, 'password' => $password], [
            'email' => ['required', 'email'],
            'password' => ['required', 'string', 'min:8'],
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $admin = SuperAdmin::firstOrNew(['email' => $email]);
        $existed = $admin->exists;
        $admin->name = $this->option('name') ?: ($admin->name ?: strstr($email, '@', true));
        $admin->password = $password;
        $admin->save();

        $this->info($existed ? "Password updated for {$email}." : "Control-panel account created for {$email}.");

        if ($main = config('app.main_domain')) {
            $this->line("Sign in at http://{$main}/login");
        } else {
            $this->warn('MAIN_DOMAIN is not set in .env, so the control panel is off.');
        }

        return self::SUCCESS;
    }
}
