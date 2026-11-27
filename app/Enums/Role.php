<?php

namespace App\Enums;

use App\Enums\Concerns\HasOptions;

enum Role: string
{
    use HasOptions;

    case Owner = 'owner';
    case Manager = 'manager';
    case Server = 'server';
    case Kitchen = 'kitchen';

    public function label(): string
    {
        return match ($this) {
            self::Owner => 'Owner',
            self::Manager => 'Manager',
            self::Server => 'Server',
            self::Kitchen => 'Kitchen',
        };
    }

    /**
     * Default permission set per role, mirroring the prototype's rules:
     * Owner/Manager can do everything; Server takes orders and payments; Kitchen moves tickets and toggles sold-out.
     * Tighten Manager here (e.g. remove TeamManage or SettingsManage) and re-run RolePermissionSeeder.
     *
     * @return array<int, Permission>
     */
    public function permissions(): array
    {
        return match ($this) {
            self::Owner, self::Manager => Permission::cases(),
            self::Server => [
                Permission::OrdersCreate,
                Permission::OrdersEdit,
                Permission::PaymentsTake,
            ],
            self::Kitchen => [
                Permission::KitchenProgress,
                Permission::MenuToggleAvailability,
            ],
        };
    }
}
