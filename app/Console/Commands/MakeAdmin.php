<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class MakeAdmin extends Command
{
    protected $signature = 'loopcasts:make-admin {email : Email address of the staff member}';

    protected $description = 'Create a staff account (or upgrade an existing one) that may use /admin. The password is typed hidden and never stored in a file.';

    public function handle(): int
    {
        $email = strtolower(trim($this->argument('email')));

        $password = $this->secret('Password (min. 12 characters)');
        $confirm = $this->secret('Repeat password');

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'password_confirmation' => $confirm],
            ['email' => ['required', 'email'], 'password' => ['required', 'string', 'min:12', 'confirmed']],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['email' => $email]);
        $user->name ??= 'LoopCasts staff';
        $user->password = $password; // hashed by the model cast
        $user->is_admin = true;
        $user->save();

        $this->info("{$email} can now log in at /admin.");

        return self::SUCCESS;
    }
}
