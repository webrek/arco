<?php

namespace Webrek\Arco;

/**
 * Identifies a data subject without coupling to any ORM: either a stored entity
 * (a type and id, e.g. an Eloquent model's morph class and key) or just an
 * email — so consent can be recorded before a person has an account.
 */
final class Subject
{
    private function __construct(
        public readonly ?string $type,
        public readonly ?string $id,
        public readonly ?string $email,
    ) {}

    public static function model(string $type, string|int $id): self
    {
        return new self($type, (string) $id, null);
    }

    public static function email(string $email): self
    {
        return new self(null, null, $email);
    }

    public static function anonymous(): self
    {
        return new self(null, null, null);
    }

    public function isStored(): bool
    {
        return $this->type !== null && $this->id !== null;
    }

    public function isAnonymous(): bool
    {
        return $this->type === null && $this->email === null;
    }
}
