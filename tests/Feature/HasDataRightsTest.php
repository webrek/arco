<?php

namespace Webrek\Arco\Tests\Feature;

use Webrek\Arco\ArcoRight;
use Webrek\Arco\Laravel\Facades\Arco;
use Webrek\Arco\Tests\Support\User;
use Webrek\Arco\Tests\TestCase;

class HasDataRightsTest extends TestCase
{
    public function test_a_subject_grants_and_revokes_consent(): void
    {
        $user = User::create(['email' => 'u@example.com']);

        $user->grantConsent('marketing', ['occurred_at' => '2026-06-01']);
        $this->assertTrue($user->hasConsentedTo('marketing'));

        $user->revokeConsent('marketing', ['occurred_at' => '2026-06-02']);
        $this->assertFalse($user->hasConsentedTo('marketing'));

        $this->assertCount(2, $user->consentRecords);
    }

    public function test_a_subjects_arco_requests_are_related(): void
    {
        $user = User::create(['email' => 'u@example.com']);

        Arco::receive(ArcoRight::Acceso, $user);
        Arco::receive(ArcoRight::Cancelacion, $user);

        $this->assertCount(2, $user->arcoRequests);
    }
}
