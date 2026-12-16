<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/** Membuat akun Owner panel admin:  php artisan admin:owner */
class CreateOwner extends Command
{
    protected $signature = 'admin:owner {--name=} {--email=} {--password=}';

    protected $description = 'Buat (atau perbarui) akun Owner untuk panel admin /admin';

    public function handle(): int
    {
        $name = $this->option('name') ?: text('Nama', required: true);
        $email = $this->option('email') ?: text('Email (untuk login)', required: true);
        $pass = $this->option('password') ?: password('Password (min. 10 karakter, huruf & angka)', required: true);

        $v = Validator::make(compact('name', 'email', 'pass'), [
            'name' => ['required', 'max:100'],
            'email' => ['required', 'email'],
            'pass' => ['required', Password::min(10)->letters()->numbers()],
        ]);
        if ($v->fails()) {
            foreach ($v->errors()->all() as $e) {
                $this->error($e);
            }

            return self::FAILURE;
        }

        User::updateOrCreate(['email' => $email], ['name' => $name, 'password' => $pass, 'role' => 'owner', 'is_active' => true]);
        $this->info("Akun Owner {$email} siap. Login di " . url('/admin'));

        return self::SUCCESS;
    }
}
