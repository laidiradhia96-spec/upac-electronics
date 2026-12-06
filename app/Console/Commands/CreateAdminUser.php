<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateAdminUser extends Command
{
    protected $signature = 'app:create-admin
                            {--email= : Adresse e-mail de l administrateur}
                            {--name= : Nom complet de l administrateur}
                            {--generate : Generer un mot de passe temporaire interne (jamais affiche)}';

    protected $description = 'Créer un compte administrateur (saisie masquée du mot de passe)';

    public function handle(): int
    {
        $email = $this->option('email') ?: $this->ask('Adresse e-mail');
        $name = $this->option('name') ?: $this->ask('Nom complet');

        $validated = Validator::make(
            ['email' => $email, 'name' => $name],
            [
                'email' => ['required', 'email', 'max:255'],
                'name' => ['required', 'string', 'max:255'],
            ],
            [
                'email.required' => 'L\'adresse e-mail est obligatoire.',
                'email.email' => 'L\'adresse e-mail est invalide.',
                'name.required' => 'Le nom est obligatoire.',
            ]
        )->validate();

        if (User::query()->where('email', $validated['email'])->exists()) {
            $this->error("Un compte existe déjà avec l'adresse {$validated['email']}. Aucune modification effectuée.");

            return self::FAILURE;
        }

        if ((bool) $this->option('generate')) {
            $this->createUser($validated, \Illuminate\Support\Str::password(32));

            $this->info('Mot de passe temporaire fort genere en memoire (jamais affiche).');
            $this->line('Definissez votre propre mot de passe via : php artisan app:set-admin-password');

            return self::SUCCESS;
        }

        $this->line('Le mot de passe saisi ne sera pas affiché.');

        $password = $this->promptHidden('Mot de passe (8 caracteres minimum)');
        $confirmation = $this->promptHidden('Confirmation du mot de passe');

        $passwordValidated = Validator::make(
            ['password' => $password, 'password_confirmation' => $confirmation],
            [
                'password' => ['required', 'string', 'min:8'],
                'password_confirmation' => ['required', 'same:password'],
            ],
            [
                'password.required' => 'Le mot de passe est obligatoire.',
                'password.min' => 'Le mot de passe doit contenir au moins 8 caractères.',
                'password_confirmation.same' => 'La confirmation ne correspond pas.',
            ]
        );

        if ($passwordValidated->fails()) {
            $this->error($passwordValidated->errors()->first());

            return self::FAILURE;
        }

        if (! $this->confirm("Créer l'administrateur {$validated['email']} avec le rôle admin ?", true)) {
            $this->line('Abandon : aucun compte créé.');

            return self::FAILURE;
        }

        $this->createUser($validated, $password);

        return self::SUCCESS;
    }

    private function createUser(array $validated, string $password): User
    {
        $user = User::query()->create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $password,
            'role' => 'admin',
        ]);

        $hash = (string) $user->fresh()->password;

        $this->info('Compte créé avec succès.');
        $this->table(
            ['Champ', 'Valeur'],
            [
                ['ID', $user->id],
                ['Nom', $user->name],
                ['E-mail', $user->email],
                ['Rôle', $user->role],
                ['Hachage', str_starts_with($hash, '$2y$') ? 'OK (bcrypt)' : 'inattendu'],
                ['Longueur hachage', strlen($hash)],
            ]
        );

        return $user;
    }

    private function promptHidden(string $prompt): string
    {
        try {
            return (string) $this->secret($prompt);
        } catch (\RuntimeException) {
            $safe = str_replace("'", '', $prompt);

            $cmd = 'powershell -NoProfile -Command "$p = Read-Host -AsSecureString -Prompt \''.$safe.'\'; '
                .'[Console]::Write([Runtime.InteropServices.Marshal]::PtrToStringAuto([Runtime.InteropServices.Marshal]::SecureStringToBSTR($p)))"';

            $value = shell_exec($cmd);

            if (! is_string($value)) {
                throw new \RuntimeException('Lecture masquee impossible sur ce terminal.');
            }

            return rtrim($value, "\r\n");
        }
    }
}
