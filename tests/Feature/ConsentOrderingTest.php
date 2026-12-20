<?php

namespace Webrek\Arco\Tests\Feature;

use Carbon\CarbonImmutable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Webrek\Arco\Laravel\Facades\Consent;
use Webrek\Arco\Laravel\Models\ConsentRecordModel;
use Webrek\Arco\Tests\TestCase;

class ConsentOrderingTest extends TestCase
{
    public function test_same_second_events_follow_their_persisted_append_order(): void
    {
        Carbon::setTestNow('2026-06-01 12:00:00');
        CarbonImmutable::setTestNow('2026-06-01 12:00:00');

        try {
            Consent::grant('fixture@example.test', 'marketing');
            $revoke = Consent::revoke('fixture@example.test', 'marketing');
            $this->assertFalse(Consent::granted('fixture@example.test', 'marketing'));
            $this->assertSame($revoke->id, Consent::history('fixture@example.test', 'marketing')[0]->id);

            $grant = Consent::grant('fixture@example.test', 'marketing');
            $this->assertTrue(Consent::granted('fixture@example.test', 'marketing'));
            $this->assertSame($grant->id, Consent::history('fixture@example.test', 'marketing')[0]->id);
            $this->assertSame([1, 2, 3], ConsentRecordModel::query()->orderBy('sequence')->pluck('sequence')->all());
        } finally {
            Carbon::setTestNow();
            CarbonImmutable::setTestNow();
        }
    }

    public function test_a_later_insert_with_an_older_occurrence_does_not_replace_current_state(): void
    {
        Consent::grant('fixture@example.test', 'marketing', ['occurred_at' => '2026-06-02']);
        Consent::revoke('fixture@example.test', 'marketing', ['occurred_at' => '2026-06-01']);

        $this->assertTrue(Consent::granted('fixture@example.test', 'marketing'));
    }

    public function test_a_cancelled_insert_rolls_back_the_sequence_and_does_not_report_success(): void
    {
        ConsentRecordModel::creating(fn () => false);

        try {
            Consent::grant('fixture@example.test', 'marketing');
            $this->fail('A cancelled ledger write must fail.');
        } catch (\RuntimeException $exception) {
            $this->assertSame('The consent event was not saved.', $exception->getMessage());
        }

        $this->assertSame(0, ConsentRecordModel::query()->count());
        $this->assertSame(0, (int) DB::table('consent_record_sequence')->value('value'));
    }
}
