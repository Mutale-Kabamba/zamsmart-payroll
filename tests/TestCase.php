<?php

namespace Tests;

use App\Support\Tenant;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function tearDown(): void
    {
        // Never let an employer context leak from one test into the next.
        Tenant::forget();

        parent::tearDown();
    }
}
