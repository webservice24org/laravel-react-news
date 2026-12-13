<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\DB;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        $this->afterApplicationCreated(function (): void {
            $expected = 'laravel_react_news_testing';
            $connection = config('database.default');
            $database = config("database.connections.{$connection}.database");

            if (
                ! app()->environment('testing')
                || $connection !== 'mysql'
                || $database !== $expected
            ) {
                throw new RuntimeException('Unsafe PHPUnit database configuration.');
            }

            $actual = DB::connection('mysql')
                ->selectOne('SELECT DATABASE() AS database_name');

            if ($actual === null || $actual->database_name !== $expected) {
                throw new RuntimeException('Unsafe PHPUnit MySQL connection.');
            }
        });

        parent::setUp();
    }
}
