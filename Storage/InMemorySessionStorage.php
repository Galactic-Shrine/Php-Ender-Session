<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Storage;

use GalacticShrine\Ender\Session\Exception\SessionConflictException;
use GalacticShrine\Ender\Session\SessionRecord;

/** Test/development storage with CAS semantics; not shared between PHP processes. */
final class InMemorySessionStorage implements VersionedSessionStorageInterface
{
    /** @var array<string, SessionRecord> */
    private array $Records = [];

    public function Read(string $Id): ?SessionRecord { return $this->Records[$Id] ?? null; }

    public function Write(SessionRecord $Record): void
    {
        $Current = $this->Records[$Record->Id] ?? null;
        $this->Records[$Record->Id] = new SessionRecord($Record->Id, $Record->Values,
            $Record->ExpiresAt, ($Current?->Revision ?? 0) + 1);
    }

    public function WriteIfUnchanged(SessionRecord $Record, ?int $ExpectedRevision): int
    {
        $Current = $this->Records[$Record->Id] ?? null;
        if ($ExpectedRevision === null ? $Current !== null : $Current?->Revision !== $ExpectedRevision) {
            throw new SessionConflictException();
        }
        $Revision = ($ExpectedRevision ?? 0) + 1;
        $this->Records[$Record->Id] = new SessionRecord($Record->Id, $Record->Values, $Record->ExpiresAt, $Revision);
        return $Revision;
    }

    public function Delete(string $Id): void { unset($this->Records[$Id]); }
}
