<?php

namespace Database\Seeders;

use App\Enums\Role;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            $this->seedProductionOwner();

            return;
        }

        // Local/staging demo accounts. Passwords and PINs are hashed by the User model casts.
        $demo = [
            [Role::Owner, 'Owner', 'owner@zero7.test', '1111'],
            [Role::Manager, 'Demo manager', 'manager@zero7.test', '2222'],
            [Role::Server, 'Demo server', 'server@zero7.test', '3333'],
            [Role::Kitchen, 'Demo kitchen', 'kitchen@zero7.test', '4444'],
        ];

        foreach ($demo as [$role, $name, $email, $pin]) {
            $user = User::updateOrCreate(
                ['email' => $email],
                ['name' => $name, 'password' => 'password', 'pin' => $pin, 'is_active' => true],
            );

            $user->syncRoles([$role->value]);
        }
    }

    /** In production only the owner is created, from environment variables. No demo accounts, no default password. */
    private function seedProductionOwner(): void
    {
        $email = env('POS_OWNER_EMAIL');
        $password = env('POS_OWNER_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->warn('Production: set POS_OWNER_EMAIL and POS_OWNER_PASSWORD to create the owner account. Skipping users.');

            return;
        }

        $user = User::firstOrCreate(
            ['email' => $email],
            ['name' => env('POS_OWNER_NAME', 'Owner'), 'password' => $password, 'is_active' => true],
        );

        $user->syncRoles([Role::Owner->value]);
    }
}
