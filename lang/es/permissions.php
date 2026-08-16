<?php

declare(strict_types=1);

return [

    'modules' => [
        'sales' => 'Ventas',
        'purchases' => 'Compras',
        'inventory' => 'Inventario',
        'costs' => 'Costos y utilidad',
        'products' => 'Productos',
        'customers' => 'Clientes',
        'suppliers' => 'Proveedores',
        'receivables' => 'Cuentas por cobrar',
        'payables' => 'Cuentas por pagar',
        'expenses' => 'Gastos',
        'reports' => 'Reportes',
        'users' => 'Usuarios y roles',
        'settings' => 'Configuración',
    ],

    'sales.view' => 'Ver ventas',
    'sales.create' => 'Registrar ventas',
    'sales.void' => 'Anular ventas',

    'purchases.view' => 'Ver compras',
    'purchases.create' => 'Registrar compras',
    'purchases.void' => 'Anular compras',

    'inventory.view' => 'Ver existencias',
    'inventory.adjust' => 'Ajustar existencias',

    'costs.view' => 'Ver costos de compra',
    'profit.view' => 'Ver utilidad y márgenes',

    'products.view' => 'Ver productos',
    'products.manage' => 'Crear y editar productos',

    'customers.view' => 'Ver clientes',
    'customers.manage' => 'Crear y editar clientes',

    'suppliers.view' => 'Ver proveedores',
    'suppliers.manage' => 'Crear y editar proveedores',

    'receivables.view' => 'Ver cartera de clientes',
    'receivables.settle' => 'Registrar abonos de clientes',

    'payables.view' => 'Ver cuentas por pagar',
    'payables.settle' => 'Registrar abonos a proveedores',

    'expenses.view' => 'Ver gastos',
    'expenses.manage' => 'Registrar gastos y categorías',

    'reports.view' => 'Ver reportes',
    'reports.export' => 'Exportar reportes',

    'users.view' => 'Ver usuarios',
    'users.manage' => 'Crear y editar usuarios',
    'roles.manage' => 'Administrar roles y permisos',

    'settings.manage' => 'Configurar el comercio',

];
