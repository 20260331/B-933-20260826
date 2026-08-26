<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

abstract class TestCase extends BaseTestCase
{
    /**
     * 整个测试进程只重建一次测试库（migrate:fresh），
     * 不使用 RefreshDatabase（其 artisan 测试伪命令依赖 mockery）。
     */
    private static bool $databaseMigrated = false;

    protected function setUp(): void
    {
        parent::setUp();

        if (!self::$databaseMigrated) {
            Artisan::call('migrate:fresh', ['--force' => true, '--quiet' => true]);
            self::$databaseMigrated = true;
        }

        // 每个测试方法包裹在事务中，结束后回滚，保证用例间数据隔离
        DB::beginTransaction();
    }

    protected function tearDown(): void
    {
        DB::rollBack();

        parent::tearDown();
    }
}
