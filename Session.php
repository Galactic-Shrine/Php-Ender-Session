<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session;

use InvalidArgumentException;

/** Mutable request-scoped session; persistence is managed by SessionManager. */
final class Session
{
    /** @param array<string,mixed> $Values */
    public function __construct(private string $Id, private array $Values = [], private bool $New = true) {}

    public function Id(): string { return $this->Id; }
    public function IsNew(): bool { return $this->New; }
    public function Get(string $Name, mixed $Default = null): mixed { return $this->Values[$Name] ?? $Default; }
    public function Has(string $Name): bool { return array_key_exists($Name, $this->Values); }

    public function Set(string $Name, mixed $Value): void
    {
        if ($Name === '') { throw new InvalidArgumentException('Session attribute name cannot be empty.'); }
        self::AssertJsonValue($Value);
        $this->Values[$Name] = $Value;
    }

    public function Remove(string $Name): void { unset($this->Values[$Name]); }
    public function Clear(): void { $this->Values = []; }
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
    public function ReplaceId(string $Id): void { $this->Id = $Id; $this->New = true; }
    /** @internal */
    public function MarkPersisted(): void { $this->New = false; }
}
