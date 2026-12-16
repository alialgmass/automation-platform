<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class ExampleTest extends TestCase
{
    public function test_pdo_pgsql_extension_is_available(): void
    {
        $this->assertTrue(extension_loaded('pdo_pgsql'));
    }
}
