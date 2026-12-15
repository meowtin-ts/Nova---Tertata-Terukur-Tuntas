<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (app()->environment() !== 'testing' || config('database.default') !== 'sqlite') {
            $this->fail('Tests must run only in testing environment on isolated SQLite DB.');
        }
    }
}
