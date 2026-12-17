<?php

use App\Models\User;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Validator;

Artisan::command('admin:create', function (): int {
    $validator = Validator::make([
        'name' => trim((string) $this->ask('Name')),
        'email' => strtolower(trim((string) $this->ask('Email'))),
        'password' => $this->secret('Password (12 or more characters)'),
    ], [
        'name' => ['required', 'string', 'max:255'],
        'email' => ['required', 'email', 'max:254', 'unique:users'],
        'password' => ['required', 'string', 'min:12', 'max:72'],
    ]);

    if ($validator->fails()) {
        foreach ($validator->errors()->all() as $message) {
            $this->error($message);
        }

        return 1;
    }

    $user = new User($validator->validated());
    $user->is_admin = true;
    $user->save();

    $this->info('Administrator created.');

    return 0;
})->purpose('Create an administrative account');
