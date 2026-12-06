<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class SetAdminPassword extends Command
{
    protected $signature = 'app:set-admin-password
                            {--email=admin@upac-electronics.dz : Adresse e-mail du compte admin cible}';

    protected $description = 'Definir le mot de passe d un compte admin (une seule ligne sur STDIN, jamais affichee)';

    public function handle(): int
    {
        $stream = fopen('php://stdin', 'rb');

        if ($stream === false) {
            $this->error('STDIN indisponible.');

            return self::FAILURE;
        }

        $password = rtrim((string) fgets($stream), "\r\n");
        fclose($stream);

        $validated = Validator::make(
            ['password' => $password],
            ['password' => ['required', 'string', 'min:8']],
            [
                'password.required' => 'Le mot de passe est obligatoire.',
                'password.min' => 'Le mot de passe doit contenir au moins 8 caracteres.',
            ]
        );

        if ($validated->fails()) {
            $this->error($validated->errors()->first());

            return self::FAILURE;
        }

        $email = (string) $this->option('email');

        $user = User::query()->where('email', $email)->first();

        if (! $user) {
            $this->error("Aucun compte pour {$email}.");

            return self::FAILURE;
        }

        if ($user->role !== 'admin') {
            $this->error("Le compte {$email} n'est pas admin. Aucune modification.");

            return self::FAILURE;
        }

        $oldHash = (string) $user->password;
        $user->password = $password;
        $user->save();

        $hash = (string) $user->fresh()->password;

        $this->table(
            ['Champ', 'Valeur'],
            [
                ['E-mail', $user->email],
                ['Rôle', $user->role],
                ['Hachage', str_starts_with($hash, '$2y$') ? 'OK (bcrypt)' : 'inattendu'],
                ['Longueur hachage', strlen($hash)],
                ['Mot de passe changé', $hash !== $oldHash ? 'oui' : 'non'],
            ]
        );

        return self::SUCCESS;
    }
}
