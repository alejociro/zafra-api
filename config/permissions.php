<?php

declare(strict_types=1);

/*
|--------------------------------------------------------------------------
| Catálogo de permisos
|--------------------------------------------------------------------------
|
| El catálogo vive en código porque cada permiso corresponde a una validación
| programada (MODELO-DATOS.md §8.1). El comercio no puede crear permisos: solo
| agruparlos en roles. Las etiquetas visibles salen de `lang/<locale>/permissions.php`.
|
| Al agregar un permiso aquí hay que agregar su etiqueta en todos los idiomas.
|
*/

return [

    'sales' => [
        'sales.view',
        'sales.create',
        'sales.void',
    ],

    'purchases' => [
        'purchases.view',
        'purchases.create',
        'purchases.void',
    ],

    'inventory' => [
        'inventory.view',
        'inventory.adjust',
    ],

    'costs' => [
        'costs.view',
        'profit.view',
    ],

    'products' => [
        'products.view',
        'products.manage',
    ],

    'customers' => [
        'customers.view',
        'customers.manage',
    ],

    'suppliers' => [
        'suppliers.view',
        'suppliers.manage',
    ],

    'receivables' => [
        'receivables.view',
        'receivables.settle',
    ],

    'payables' => [
        'payables.view',
        'payables.settle',
    ],

    'expenses' => [
        'expenses.view',
        'expenses.manage',
    ],

    'reports' => [
        'reports.view',
        'reports.export',
    ],

    'users' => [
        'users.view',
        'users.manage',
        'roles.manage',
    ],

    'settings' => [
        'settings.manage',
    ],

];
