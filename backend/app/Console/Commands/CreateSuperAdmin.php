<?php

namespace App\Console\Commands;

use App\Models\ActivityLog;
use App\Models\Role;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

class CreateSuperAdmin extends Command
{
    protected $signature = 'admin:create
        {--name= : Full name}
        {--mobile= : 10-digit mobile number (used to log in)}
        {--email= : Email address (can also be used to log in)}
        {--password= : Password (asked for securely when left out)}';

    protected $description = 'Create a Super Admin account, or promote an existing account with that mobile number';

    public function handle(): int
    {
        if (! Role::where('slug', Role::SUPER_ADMIN)->exists()) {
            $this->callSilent('db:seed', ['--class' => RolesAndPermissionsSeeder::class, '--force' => true]);
        }

        $data = [
            'name' => $this->option('name') ?? $this->ask('Full name'),
            'mobile' => substr(preg_replace('/\D/', '', (string) ($this->option('mobile') ?? $this->ask('Mobile number'))), -10),
            'email' => $this->option('email') ?? $this->ask('Email address'),
            'password' => $this->option('password') ?? $this->secret('Password (at least 10 characters)'),
        ];

        $validator = Validator::make($data, [
            'name' => ['required', 'string', 'max:120'],
            'mobile' => ['required', 'regex:/^[6-9]\d{9}$/'],
            'email' => ['required', 'email', 'max:190'],
            'password' => ['required', 'string', 'min:10'],
        ]);
        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        $user = User::firstOrNew(['mobile' => $data['mobile']]);
        $existed = $user->exists;
        $user->fill($data);
        $user->forceFill(['role_id' => Role::where('slug', Role::SUPER_ADMIN)->value('id'), 'is_active' => true])->save();

        ActivityLog::record('admin.created', "Super Admin {$user->name} created from the command line", $user, [], $user);
        $this->info(($existed ? 'Promoted ' : 'Created ') . "{$user->name} as Super Admin. Sign in at " . url('/admin'));

        return self::SUCCESS;
    }
}
