<?php

namespace Webrek\Arco\Tests\Feature;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Webrek\Arco\Laravel\Facades\Consent;
use Webrek\Arco\Tests\TestCase;

class ConsentSequenceMigrationTest extends TestCase
{
    public function test_upgrade_backfills_old_records_and_initializes_the_next_sequence(): void
    {
        Schema::drop('consent_record_sequence');
        Schema::table('consent_records', function (Blueprint $table): void {
            $table->dropUnique(['sequence']);
            $table->dropColumn('sequence');
        });

        // More than one backfill chunk, deliberately not in occurrence order.
        for ($number = 1; $number <= 501; $number++) {
            DB::table('consent_records')->insert([
                'id' => sprintf('00000000-0000-4000-8000-%012d', $number),
                'subject_email' => 'fixture@example.test',
                'purpose' => 'marketing',
                'granted' => $number !== 501,
                'occurred_at' => $number === 1 ? '2026-06-02' : '2026-06-01',
                'created_at' => '2026-06-03',
                'updated_at' => '2026-06-03',
            ]);
        }

        $migration = require __DIR__ . '/../../database/migrations/add_sequence_to_consent_records_table.php.stub';
        $migration->up();
        $migration->up(); // Safe if publishing/retrying an already completed backfill.

        $this->assertSame(501, DB::table('consent_records')->distinct()->count('sequence'));
        $this->assertSame(0, DB::table('consent_records')->whereNull('sequence')->count());
        $this->assertTrue(Consent::granted('fixture@example.test', 'marketing'));

        Consent::revoke('fixture@example.test', 'marketing', ['occurred_at' => '2026-06-04']);
        $this->assertFalse(Consent::granted('fixture@example.test', 'marketing'));
        $this->assertSame(502, (int) DB::table('consent_record_sequence')->value('value'));
    }
}
