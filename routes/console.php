<?php

use App\Models\User;
use App\Services\TemplateService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

/*
| Create or promote the portfolio administrator. The password is typed interactively
| (hidden) — it is never stored in code, .env or the frontend.
|   php artisan portfolio:create-admin you@example.com --name="Pedro"
*/
Artisan::command('portfolio:create-admin {email} {--name=Administrator} {--password= : Non-interactive use only (CI); avoid in shell history}', function (string $email) {
    $password = $this->option('password') ?: $this->secret('Admin password (min 10 chars, upper+lower case and a number)');
    if (!$this->option('password')) {
        $confirm = $this->secret('Confirm password');
        if ($confirm !== $password) {
            $this->error('Passwords do not match.');
            return 1;
        }
    }

    $v = Validator::make(['email' => $email, 'password' => $password], [
        'email' => 'required|email|max:190',
        'password' => ['required', Password::min(10)->mixedCase()->numbers()],
    ]);
    if ($v->fails()) {
        foreach ($v->errors()->all() as $e) $this->error($e);
        return 1;
    }

    $user = User::firstOrNew(['email' => $email]);
    $user->username = $user->username ?: $this->option('name');
    $user->password = Hash::make($password);
    $user->is_admin = true;
    $user->save();
    $user->tokens()->delete();

    $this->info("Administrator ready: {$email}");
    return 0;
})->purpose('Create or update the portfolio admin account');

Artisan::command('portfolio:sync-templates', function (TemplateService $templates) {
    $templates->syncRegistry();
    $this->info('Template registry synced: ' . implode(', ', array_keys(config('portfolio.templates'))));
})->purpose('Sync the template registry (config/portfolio.php) into the database');
