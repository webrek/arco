<?php

namespace Webrek\Arco\Tests\Feature;

use Webrek\Arco\Laravel\Facades\Consent;
use Webrek\Arco\Tests\Support\User;
use Webrek\Arco\Tests\TestCase;

class EloquentConsentTest extends TestCase
{
    public function test_grant_then_revoke_through_eloquent(): void
    {
        $this->assertFalse(Consent::granted('a@example.com', 'marketing'));

        Consent::grant('a@example.com', 'marketing', ['occurred_at' => '2026-06-01', 'privacy_version' => 'v3']);
        $this->assertTrue(Consent::granted('a@example.com', 'marketing'));

        Consent::revoke('a@example.com', 'marketing', ['occurred_at' => '2026-06-02']);
        $this->assertFalse(Consent::granted('a@example.com', 'marketing'));

        $this->assertCount(2, Consent::history('a@example.com', 'marketing'));
        $this->assertDatabaseCount('consent_records', 2);
    }

    public function test_consent_scoped_to_an_eloquent_subject(): void
    {
        $user = User::create(['email' => 'u@example.com']);

        Consent::grant($user, 'marketing', ['privacy_version' => 'v3']);

        $this->assertTrue(Consent::granted($user, 'marketing'));
        $this->assertFalse(Consent::granted($user, 'analytics'));

        $this->assertDatabaseHas('consent_records', [
            'subject_id' => $user->getKey(),
            'purpose' => 'marketing',
            'privacy_version' => 'v3',
            'granted' => true,
        ]);
    }
}
