<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Storage;

use GalacticShrine\Ender\Session\SessionRecord;

/** Development/test storage. Not suitable for multi-request persistence. */
final class InMemorySessionStorage implements SessionStorageInterface
{
    /** @var array<string, SessionRecord> */
    private array $Records = [];

    public function Read(string $Id): ?SessionRecord { return $this->Records[$Id] ?? null; }
    public function Write(SessionRecord $Record): void { $this->Records[$Record->Id] = $Record; }
    public function Delete(string $Id): void { unset($this->Records[$Id]); }
}
