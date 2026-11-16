<?php

namespace App\Importer;

use App\Models\User;

final class ImportTypePermissions
{
    /** @var array<string, string> */
    public const PERMISSIONS = [
        'accessory' => 'imports.accessories',
        'asset' => 'imports.assets',
        'assetHistory' => 'imports.asset_history',
        'assetModel' => 'imports.asset_models',
        'component' => 'imports.components',
        'consumable' => 'imports.consumables',
        'license' => 'imports.licenses',
        'location' => 'imports.locations',
        'user' => 'imports.users',
        'supplier' => 'imports.suppliers',
        'manufacturer' => 'imports.manufacturers',
        'category' => 'imports.categories',
        'department' => 'imports.departments',
        'customField' => 'imports.custom_fields',
        'fieldset' => 'imports.fieldsets',
    ];

    public static function gateFor(string $type): ?string
    {
        return isset(self::PERMISSIONS[$type]) ? 'import.'.str_replace('imports.', '', self::PERMISSIONS[$type]) : null;
    }

    /** @return list<string> */
    public static function allowedTypes(User $user): array
    {
        return collect(self::PERMISSIONS)
            ->keys()
            ->filter(fn (string $type): bool => $user->can(self::gateFor($type)))
            ->values()
            ->all();
    }
}
