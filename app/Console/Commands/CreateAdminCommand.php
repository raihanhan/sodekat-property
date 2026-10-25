<?php

namespace App\Console\Commands;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

#[Signature('app:create-admin')]
#[Description('Interactively create an administrator account for the admin panel')]
class CreateAdminCommand extends Command
{
    public function handle(): int
    {
        // Credentials are only ever read from an interactive prompt, never from
        // arguments or options, so they cannot leak into shell history.
        if (! $this->input->isInteractive()) {
            $this->components->error('This command must be run interactively.');

            return self::FAILURE;
        }

        $name = text(
            label: 'Nama',
            required: true,
            validate: ['name' => ['required', 'string', 'max:255']],
        );

        $email = $this->normalizeEmail(text(
            label: 'Email',
            required: true,
            validate: fn (string $value): ?string => Validator::make(
                ['email' => $this->normalizeEmail($value)],
                ['email' => ['required', 'string', 'email', 'max:255', 'unique:users,email']],
            )->errors()->first('email') ?: null,
        ));

        $password = password(
            label: 'Password',
            required: true,
            validate: ['password' => ['required', 'string', Password::min(12)->letters()->mixedCase()->numbers()]],
            hint: 'Minimal 12 karakter, dengan huruf besar, huruf kecil, dan angka.',
        );

        $confirmation = password(label: 'Ulangi password', required: true);

        if (! hash_equals($password, $confirmation)) {
            $this->components->error('Password tidak cocok. Tidak ada akun yang dibuat.');

            return self::FAILURE;
        }

        $user = new User;
        $user->name = $name;
        $user->email = $email;
        $user->password = $password;
        $user->role = UserRole::Admin;
        $user->email_verified_at = now();
        $user->save();

        $this->components->info("Administrator [{$user->email}] berhasil dibuat.");

        return self::SUCCESS;
    }

    private function normalizeEmail(string $email): string
    {
        return Str::lower(trim($email));
    }
}
