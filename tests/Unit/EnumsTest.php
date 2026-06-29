<?php

namespace Webrek\Arco\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Arco\ArcoRight;
use Webrek\Arco\RequestStatus;

class EnumsTest extends TestCase
{
    public function test_arco_right_labels(): void
    {
        $this->assertSame('Acceso', ArcoRight::Acceso->label());
        $this->assertSame('Rectificación', ArcoRight::Rectificacion->label());
        $this->assertSame('Cancelación', ArcoRight::Cancelacion->label());
        $this->assertSame('Oposición', ArcoRight::Oposicion->label());
    }

    public function test_request_status_labels_and_openness(): void
    {
        $this->assertSame('Recibida', RequestStatus::Pending->label());
        $this->assertSame('En trámite', RequestStatus::InProgress->label());
        $this->assertSame('Atendida', RequestStatus::Completed->label());
        $this->assertSame('Improcedente', RequestStatus::Rejected->label());

        $this->assertTrue(RequestStatus::Pending->isOpen());
        $this->assertTrue(RequestStatus::InProgress->isOpen());
        $this->assertFalse(RequestStatus::Completed->isOpen());
        $this->assertFalse(RequestStatus::Rejected->isOpen());
    }
}
