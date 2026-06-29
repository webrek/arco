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

        Schema::create('consent_records', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->nullableMorphs('subject');
            $table->string('subject_email')->nullable();
            $table->string('purpose');
            $table->boolean('granted');
            $table->string('privacy_version')->nullable();
            $table->string('source')->nullable();
            $table->string('ip', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamp('occurred_at');
            $table->timestamps();
            $table->index(['subject_email', 'purpose']);
            $table->index('purpose');
        });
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
