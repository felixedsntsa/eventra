<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

class CreatePlatformAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'eventra:create-admin
        {email : Email address of the platform administrator}
        {--name= : Display name when the account does not exist yet}
        {--password= : Password for a new account (prompted when omitted)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create a verified platform administrator or promote an existing user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $email = $this->argument('email');

        $validator = Validator::make(['email' => $email], [
            'email' => ['required', 'string', 'email', 'max:255'],
        ]);

        if ($validator->fails()) {
            $this->reportErrors($validator->errors()->all());

            return self::FAILURE;
        }

        $email = Str::lower($email);
        $user = User::query()->where('email', $email)->first();

        if ($user !== null) {
            return $this->promote($user);
        }

        return $this->create($email);
    }

    private function promote(User $user): int
    {
        if ($user->isPlatformAdmin()) {
            $this->info("{$user->email} is already a platform administrator.");

            return self::SUCCESS;
        }

        $attributes = ['is_platform_admin' => true];
        $wasUnverified = ! $user->hasVerifiedEmail();

        if ($wasUnverified) {
            $attributes['email_verified_at'] = now();
        }

        $user->forceFill($attributes)->save();

        $this->info("Promoted {$user->email} to platform administrator.");

        if ($wasUnverified) {
            $this->line('Marked the email address as verified.');
        }

        return self::SUCCESS;
    }

    private function create(string $email): int
    {
        $name = $this->option('name') ?: $this->ask('Display name', $this->defaultName($email));

        if (! is_string($name) || trim($name) === '') {
            $this->error('A display name is required.');

            return self::FAILURE;
        }

        $password = $this->option('password');

        if (! is_string($password) || $password === '') {
            $password = $this->secret('Password for the new administrator');
            $confirmation = $this->secret('Confirm password');

            if (! is_string($password) || $password !== $confirmation) {
                $this->error('Passwords do not match.');

                return self::FAILURE;
            }
        }

        $validator = Validator::make([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ], [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(User::class, 'email')],
            'password' => ['required', 'string', Password::defaults()],
        ]);

        if ($validator->fails()) {
            $this->reportErrors($validator->errors()->all());

            return self::FAILURE;
        }

        $user = new User([
            'name' => $name,
            'email' => $email,
            'password' => $password,
        ]);

        $user->forceFill([
            'is_platform_admin' => true,
            'email_verified_at' => now(),
        ])->save();

        $this->info("Created platform administrator {$user->email}.");

        return self::SUCCESS;
    }

    private function defaultName(string $email): string
    {
        return Str::headline(Str::before($email, '@'));
    }

    /**
     * @param  array<int, string>  $errors
     */
    private function reportErrors(array $errors): void
    {
        foreach ($errors as $error) {
            $this->error($error);
        }
    }
}
