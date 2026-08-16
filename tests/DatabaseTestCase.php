<?php

declare(strict_types=1);

namespace Tests;

use Illuminate\Foundation\Testing\RefreshDatabase;

/**
 * Base para las pruebas que tocan la base de datos.
 *
 * Corre contra MySQL real (ver phpunit.xml): el modelo depende de CHECK constraints,
 * columnas generadas STORED y del comportamiento de DECIMAL en MySQL.
 */
abstract class DatabaseTestCase extends TestCase
{
    use RefreshDatabase;
}
