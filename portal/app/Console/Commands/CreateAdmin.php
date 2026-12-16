<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    protected $signature = 'portal:beheerder';

    protected $description = 'Maak een beheerder-account aan (bijvoorbeeld de eerste beheerder na installatie)';

    public function handle(): int
    {
        $name = text('Naam', required: true);
        $email = text('E-mailadres', required: true, validate: fn (string $value) => Validator::make(
            ['email' => $value],
            ['email' => ['email', 'unique:users,email']],
        )->errors()->first('email') ?: null);
        $password = password('Wachtwoord', required: true, validate: fn (string $value) => strlen($value) < 8
            ? 'Het wachtwoord moet minstens 8 tekens lang zijn.'
            : null);

        User::create([
            'name' => $name,
            'email' => strtolower($email),
            'password' => $password,
            'role' => User::ROLE_ADMIN,
        ])->forceFill(['email_verified_at' => now()])->save();

        $this->info("Beheerder {$email} is aangemaakt.");

        return self::SUCCESS;
    }
}
