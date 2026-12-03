<?php
declare(strict_types=1);
namespace GalacticShrine\Ender\Session\Flash;

use GalacticShrine\Ender\Session\Session;

/** Messages remain queued in the session until explicitly consumed. */
final readonly class FlashBag
{
    private const KEY = '__ender.flashes';
    public function __construct(private Session $Session) {}

    public function Add(string $Type, mixed $Message): void
    {
        self::AssertType($Type);
        $Messages = $this->Messages();
        $Messages[$Type][] = $Message;
        $this->Session->Set(self::KEY, $Messages);
    }

    /** With a type: list of messages. Without a type: map of type to messages. */
    public function Peek(?string $Type = null): array
    {
        if ($Type !== null) { self::AssertType($Type); }
        $Messages = $this->Messages();
        return $Type === null ? $Messages : ($Messages[$Type] ?? []);
    }

    public function Get(?string $Type = null): array
    {
        $Result = $this->Peek($Type);
        if ($Result === []) { return []; }
        $Messages = $this->Messages();
        if ($Type === null) { $Messages = []; } else { unset($Messages[$Type]); }
        if ($Messages === []) { $this->Session->Remove(self::KEY); }
        else { $this->Session->Set(self::KEY, $Messages); }
        return $Result;
    }

    private function Messages(): array
    {
        $Messages = $this->Session->Get(self::KEY, []);
        if (!is_array($Messages)) { throw new \UnexpectedValueException('Invalid flash session data.'); }
        foreach ($Messages as $Type => $Values) {
            self::AssertType((string)$Type);
            if (!is_array($Values) || !array_is_list($Values)) { throw new \UnexpectedValueException('Invalid flash message list.'); }
        }
        return $Messages;
    }

    private static function AssertType(string $Type): void
    {
        if ($Type === '' || strlen($Type) > 128) { throw new \InvalidArgumentException('Flash type must contain between 1 and 128 bytes.'); }
    }
}
