<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session;

/** Serializable state only: no PHP object deserialization is used. */
final readonly class SessionRecord
{
    /** @param array<string,mixed> $Values */
    public function __construct(
        public string $Id,
        public array $Values,
        public int $ExpiresAt,
        public ?int $Revision = null,
    ) {}
}
