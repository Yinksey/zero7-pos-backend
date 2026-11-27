<?php

namespace App\Enums;

/**
 * Spatie permission names. The value is the permission string stored in the database,
 * so use ->value with can()/authorize(): $user->can(Permission::OrdersVoid->value)
 */
enum Permission: string
{
    case OrdersCreate = 'orders.create';
    case OrdersEdit = 'orders.edit';
    case OrdersVoid = 'orders.void';
    case TablesMove = 'tables.move';
    case DiscountsApply = 'discounts.apply';
    case PaymentsTake = 'payments.take';
    case RefundsCreate = 'refunds.create';
    case MenuManage = 'menu.manage';
    case MenuToggleAvailability = 'menu.toggle-availability';
    case KitchenProgress = 'kitchen.progress';
    case StockManage = 'stock.manage';
    case CateringManage = 'catering.manage';
    case CustomersManage = 'customers.manage';
    case TeamManage = 'team.manage';
    case ReportsView = 'reports.view';
    case ReportsExport = 'reports.export';
    case CashManage = 'cash.manage';
    case SettingsManage = 'settings.manage';
    case AuditView = 'audit.view';
}
