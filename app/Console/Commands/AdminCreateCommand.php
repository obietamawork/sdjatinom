<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Rules\StrongAdminPassword;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class AdminCreateCommand extends Command
{
    protected $signature = 'admin:create';

    protected $description = 'Buat atau perbarui akun admin';

    public function handle(): int
    {
        $activeAdmin = User::query()->first();

        if ($activeAdmin) {
            $label = $activeAdmin->is_active ? 'aktif' : 'tersimpan tetapi nonaktif';
            $question = "Akun admin {$label} sudah ada: {$activeAdmin->name} ({$activeAdmin->email}). Perbarui akun ini?";
            $update = $this->confirm($question, false);

            if (! $update) {
                $this->info('Dibatalkan. Hanya satu akun admin aktif yang diizinkan.');

                return Command::SUCCESS;
            }

            return $this->updateAdmin($activeAdmin);
        }

        return $this->createAdmin();
    }

    protected function createAdmin(): int
    {
        $name = $this->ask('Nama admin');
        $email = strtolower(trim($this->ask('Email admin')));
        $password = $this->secret('Kata sandi');
        $passwordConfirmation = $this->secret('Konfirmasi kata sandi');

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
            'password_confirmation' => $passwordConfirmation,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')],
            'password' => [
                'required',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
                new StrongAdminPassword($email),
            ],
        ], [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return Command::FAILURE;
        }

        $validated = $validator->validated();

        DB::transaction(function () use ($validated) {
            User::create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => Hash::make($validated['password']),
                'is_active' => true,
            ]);
        });

        $this->info('Akun admin berhasil dibuat.');

        return Command::SUCCESS;
    }

    protected function updateAdmin(User $admin): int
    {
        $name = $this->ask('Nama admin', $admin->name);
        $email = strtolower(trim($this->ask('Email admin', $admin->email)));
        $password = $this->secret('Kata sandi (kosongkan untuk tidak mengubah)');

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($admin->getKey())],
        ];

        $data = [
            'name' => $name,
            'email' => $email,
        ];

        if (! empty($password)) {
            $passwordConfirmation = $this->secret('Konfirmasi kata sandi');
            $data['password'] = $password;
            $data['password_confirmation'] = $passwordConfirmation;
            $rules['password'] = [
                'required',
                'confirmed',
                Password::min(12)->letters()->mixedCase()->numbers()->symbols(),
                new StrongAdminPassword($email),
            ];
        }

        $validator = Validator::make($data, $rules, [
            'name.required' => 'Nama wajib diisi.',
            'email.required' => 'Email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
        ]);

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return Command::FAILURE;
        }

        $validated = $validator->validated();

        DB::transaction(function () use ($admin, $validated, $password) {
            $admin->update([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'password' => ! empty($password)
                    ? Hash::make($password)
                    : $admin->password,
                'is_active' => true,
            ]);
        });

        $this->info('Akun admin berhasil diperbarui.');

        return Command::SUCCESS;
    }
}
