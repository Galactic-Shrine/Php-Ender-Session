<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Storage;

use GalacticShrine\Ender\Session\SessionRecord;

/** Optional compare-and-swap persistence. Null means the session must not exist yet. */
interface VersionedSessionStorageInterface extends SessionStorageInterface
{
    /** Returns the new revision, or throws SessionConflictException on stale writes. */
    public function WriteIfUnchanged(SessionRecord $Record, ?int $ExpectedRevision): int;
}
