<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;

// php artisan admin:user someone@ragroup.ae   (adds a login, or resets its password)
Artisan::command('admin:user {email} {--name=}', function (string $email) {
    $password = $this->secret('Password (min 10 characters)');
    if (strlen((string) $password) < 10) {
        $this->error('Password must be at least 10 characters.');

        return 1;
    }
    $user = User::updateOrCreate(['email' => $email], [
        'name' => $this->option('name') ?: (User::where('email', $email)->value('name') ?? 'Admin'),
        'password' => $password,
    ]);
    $this->info(($user->wasRecentlyCreated ? 'Created' : 'Updated')." admin login for {$email}.");
})->purpose('Create an admin login or reset its password');
