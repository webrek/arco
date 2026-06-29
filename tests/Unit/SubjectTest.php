<?php

namespace Webrek\Arco\Tests\Unit;

use PHPUnit\Framework\TestCase;
use Webrek\Arco\Subject;

class SubjectTest extends TestCase
{
    public function test_a_stored_subject(): void
    {
        $subject = Subject::model('App\\Models\\User', 7);

        $this->assertTrue($subject->isStored());
        $this->assertFalse($subject->isAnonymous());
        $this->assertSame('App\\Models\\User', $subject->type);
        $this->assertSame('7', $subject->id);
        $this->assertNull($subject->email);
    }

    public function test_an_email_subject(): void
    {
        $subject = Subject::email('a@example.com');

        $this->assertFalse($subject->isStored());
        $this->assertFalse($subject->isAnonymous());
        $this->assertSame('a@example.com', $subject->email);
    }

    public function test_an_anonymous_subject(): void
    {
        $subject = Subject::anonymous();

        $this->assertTrue($subject->isAnonymous());
        $this->assertFalse($subject->isStored());
    }
}
