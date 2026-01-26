<?php

namespace App\Console\Commands;

use App\Models\User;
use Exception;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\error;
use function Laravel\Prompts\info;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

class CreateAdmin extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'haxor:create-admin';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Create Admin user';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $name = text(
            label: 'Username',
            required: true
        );

        $email = text(
            label: 'Email',
            required: true,
            validate: fn (string $value) => match (true) {
                ! filter_var($value, FILTER_VALIDATE_EMAIL) => 'Please enter a valid email address.',
                User::where('email', $value)->exists() => 'This email is already in use.',
                default => null
            }
        );

        $pass = password(
            label: 'Password',
            required: true
        );

        $privilege = 2; // Admin privilege. Can add users via GUI.

        if (confirm('Create this admin user?')) {
            try {
                $user = new User;
                $user->name = $name;
                $user->email = $email;
                $user->password = Hash::make($pass);
                $user->privilege_id = $privilege;
                $user->save();

                info('Admin user created successfully!');

                return Command::SUCCESS;
            } catch (Exception $e) {
                error('Something went wrong!');
                error($e->getMessage());

                return Command::FAILURE;
            }
        }

        info('User creation cancelled.');

        return Command::SUCCESS;
    }
}
