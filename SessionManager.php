<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session;

use Closure;
use GalacticShrine\Ender\Session\Storage\SessionStorageInterface;
use GalacticShrine\Ender\Session\Storage\VersionedSessionStorageInterface;
use InvalidArgumentException;
use RuntimeException;

/**
 * 256-bit opaque session IDs (64 hex digits) by default, compatible with GsId N.
 * Session IDs are bearer secrets: their cryptographic unpredictability matters.
 * An ID generator/validator can be replaced together for other schemes.
 */
final class SessionManager
{
    /** @param ?Closure():string $GenerateId @param ?Closure(string):bool $ValidateId @param ?Closure():int $Clock */
    public function __construct(
        private readonly SessionStorageInterface $Storage,
        private readonly int $Lifetime = 1800,
        private readonly ?Closure $GenerateId = null,
        private readonly ?Closure $ValidateId = null,
        private readonly ?Closure $Clock = null,
    ) {
        if ($Lifetime < 1) { throw new InvalidArgumentException('Session lifetime must be positive.'); }
    }

    public function Start(?string $Id = null): Session
    {
        if ($Id !== null && $this->IsValidId($Id)) {
            $Stored = $this->Storage->Read($Id);
            if ($Stored !== null && $Stored->ExpiresAt > $this->Now()) {
                return new Session($Stored->Id, $Stored->Values, false, $Stored->Revision);
            }
            if ($Stored !== null) { $this->Storage->Delete($Id); }
        }
        return new Session($this->NewId());
    }

    public function Save(Session $Session): void
    {
        // Read-only requests must not cause spurious optimistic-concurrency conflicts.
        // Lifetime is renewed on writes, not on read-only requests.
        if (!$Session->IsNew() && !$Session->IsDirty()) { return; }
        $Record = new SessionRecord($Session->Id(), $Session->Values(), $this->Now() + $this->Lifetime, $Session->Revision());
        if ($this->Storage instanceof VersionedSessionStorageInterface) {
            $Revision = $this->Storage->WriteIfUnchanged($Record, $Session->Revision());
            $Session->MarkPersisted($Revision);
            return;
        }
        $this->Storage->Write($Record);
        $Session->MarkPersisted();
    }

    /** Prevent session fixation by invalidating the previous session ID. */
    public function Regenerate(Session $Session): void
    {
        $Previous = $Session->Id();
        $Next = $this->NewId();
        if (hash_equals($Previous, $Next)) { throw new RuntimeException('Session generator repeated an identifier.'); }
        $this->Storage->Delete($Previous);
        $Session->ReplaceId($Next);
    }

    public function Invalidate(Session $Session): void
    {
        $Session->Clear();
        $this->Regenerate($Session);
    }

    private function NewId(): string
    {
        for ($Attempt = 0; $Attempt < 3; $Attempt++) {
            $Id = $this->GenerateId === null ? bin2hex(random_bytes(32)) : ($this->GenerateId)();
            if (!is_string($Id) || !$this->IsValidId($Id)) {
                throw new RuntimeException('Session ID generator must produce a valid identifier.');
            }
            if ($this->Storage->Read($Id) === null) { return $Id; }
        }
        throw new RuntimeException('Session ID generator produced repeated identifiers.');
    }

    private function IsValidId(string $Id): bool
    {
        return $this->ValidateId === null
            ? (bool) preg_match('/\A[a-fA-F0-9]{64}\z/D', $Id)
            : ($this->ValidateId)($Id) === true;
    }

    private function Now(): int { return $this->Clock === null ? time() : ($this->Clock)(); }
}
