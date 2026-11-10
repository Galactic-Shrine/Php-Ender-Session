<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session;

use InvalidArgumentException;

/** Mutable request-scoped session; persistence is managed by SessionManager. */
final class Session
{
    /** @param array<string,mixed> $Values */
    private bool $Dirty;

    public function __construct(private string $Id, private array $Values = [], private bool $New = true, private ?int $Revision = null)
    {
        $this->Dirty = $New;
    }

    public function Id(): string { return $this->Id; }
    public function IsNew(): bool { return $this->New; }
    public function IsDirty(): bool { return $this->Dirty; }
    public function Revision(): ?int { return $this->Revision; }
    public function Get(string $Name, mixed $Default = null): mixed { return $this->Values[$Name] ?? $Default; }
    public function Has(string $Name): bool { return array_key_exists($Name, $this->Values); }

    public function Set(string $Name, mixed $Value): void
    {
        if ($Name === '') { throw new InvalidArgumentException('Session attribute name cannot be empty.'); }
        self::AssertJsonValue($Value);
        if (!array_key_exists($Name, $this->Values) || $this->Values[$Name] !== $Value) {
            $this->Values[$Name] = $Value;
            $this->Dirty = true;
        }
    }

    public function Remove(string $Name): void
    {
        if ($this->Has($Name)) { unset($this->Values[$Name]); $this->Dirty = true; }
    }

    public function Clear(): void
    {
        if ($this->Values !== []) { $this->Values = []; $this->Dirty = true; }
    }
    /** @return array<string,mixed> */
    public function Values(): array { return $this->Values; }

    private static function AssertJsonValue(mixed $Value, int $Depth = 0): void
    {
        if ($Depth > 32) { throw new InvalidArgumentException('Session data nesting too deep.'); }
        if (is_array($Value)) {
            foreach ($Value as $Item) { self::AssertJsonValue($Item, $Depth + 1); }
            return;
        }
        if ($Value === null || is_string($Value) || is_int($Value) || is_bool($Value)
            || (is_float($Value) && is_finite($Value))) { return; }
        throw new InvalidArgumentException('Session values must be JSON-safe scalars and arrays, not objects or resources.');
    }

    /** @internal Never rotate directly; use SessionManager::Regenerate(). */
    public function ReplaceId(string $Id): void { $this->Id = $Id; $this->New = true; $this->Revision = null; $this->Dirty = true; }
    /** @internal */
    public function MarkPersisted(?int $Revision = null): void { $this->New = false; $this->Revision = $Revision; $this->Dirty = false; }
}
