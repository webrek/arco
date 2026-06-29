<?php

namespace Webrek\Arco\Tests\Unit;

use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;
use Webrek\Arco\ConsentService;
use Webrek\Arco\Events\ConsentGranted;
use Webrek\Arco\Events\ConsentRevoked;
use Webrek\Arco\Subject;
use Webrek\Arco\Tests\Support\ArrayConsentRepository;
use Webrek\Arco\Tests\Support\CollectingDispatcher;
use Webrek\Arco\Tests\Support\FixedClock;

class CoreConsentServiceTest extends TestCase
{
    private function service(): array
    {
        $events = new CollectingDispatcher;
        $service = new ConsentService(new ArrayConsentRepository, new FixedClock(CarbonImmutable::parse('2026-06-01')), $events);

        return [$service, $events];
    }

    public function test_grant_then_revoke_changes_state_and_dispatches(): void
    {
        [$service, $events] = $this->service();
        $subject = Subject::email('a@example.com');

        $this->assertFalse($service->granted($subject, 'marketing'));

        $service->grant($subject, 'marketing', ['occurred_at' => '2026-06-01', 'privacy_version' => 'v3']);
        $this->assertTrue($service->granted($subject, 'marketing'));

        $service->revoke($subject, 'marketing', ['occurred_at' => '2026-06-02']);
        $this->assertFalse($service->granted($subject, 'marketing'));

        $this->assertTrue($events->has(ConsentGranted::class));
        $this->assertTrue($events->has(ConsentRevoked::class));
    }

    public function test_history_is_append_only_newest_first(): void
    {
        [$service] = $this->service();
        $subject = Subject::email('a@example.com');

        $service->grant($subject, 'marketing', ['occurred_at' => '2026-06-01']);
        $service->revoke($subject, 'marketing', ['occurred_at' => '2026-06-02']);
        $service->grant($subject, 'marketing', ['occurred_at' => '2026-06-03']);

        $history = $service->history($subject, 'marketing');

        $this->assertCount(3, $history);
        $this->assertTrue($history[0]->granted);
        $this->assertSame('2026-06-03', $history[0]->occurredAt->toDateString());
    }

    public function test_consent_is_scoped_by_subject_and_purpose(): void
    {
        [$service] = $this->service();

        $service->grant(Subject::email('a@example.com'), 'marketing');

        $this->assertTrue($service->granted(Subject::email('a@example.com'), 'marketing'));
        $this->assertFalse($service->granted(Subject::email('a@example.com'), 'analytics'));
        $this->assertFalse($service->granted(Subject::email('b@example.com'), 'marketing'));
    }

    public function test_it_keeps_proof_metadata(): void
    {
        [$service] = $this->service();

        $record = $service->grant(Subject::model('User', 7), 'marketing', [
            'source' => 'signup',
            'ip' => '189.0.0.1',
            'user_agent' => 'UA',
            'privacy_version' => 'v3',
        ]);

        $this->assertSame('signup', $record->source);
        $this->assertSame('189.0.0.1', $record->ip);
        $this->assertSame('v3', $record->privacyVersion);
        $this->assertSame('User', $record->subject->type);
        $this->assertSame('7', $record->subject->id);
    }
}
