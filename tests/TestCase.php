<?php

namespace Webrek\Arco\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Webrek\Arco\Laravel\ArcoServiceProvider;

/**
 * Base for the Laravel-bridge tests. The pure-core tests under tests/Unit do
 * not use this — they extend PHPUnit's TestCase directly.
 */
abstract class TestCase extends Orchestra
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table): void {
            $table->id();
            $table->string('email');
        });

        Schema::create('arco_requests', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->nullableMorphs('subject');
            $table->string('subject_name')->nullable();
            $table->string('subject_email')->nullable();
            $table->string('right');
            $table->string('status')->default('pending');
            $table->text('details')->nullable();
            $table->timestamp('received_at');
            $table->timestamp('due_at');
            $table->timestamp('responded_at')->nullable();
            $table->text('resolution')->nullable();
            $table->timestamps();
            $table->index(['status', 'due_at']);
        });

        (require __DIR__ . '/../database/migrations/create_consent_records_table.php.stub')->up();
    }

    protected function getPackageProviders($app): array
    {
        return [ArcoServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('database.default', 'testing');
        $app['config']->set('database.connections.testing', [
            'driver' => 'sqlite',
            'database' => ':memory:',
            'prefix' => '',
        ]);
    }
}
