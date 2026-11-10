<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Storage;

use GalacticShrine\Ender\Session\SessionRecord;
use JsonException;
use RuntimeException;

/**
 * Local file storage using JSON and atomic file replacement; no unserialize().
 * Not a distributed store and does not serialize concurrent read/modify/write transactions.
 */
final class FileSessionStorage implements SessionStorageInterface
{
    public function __construct(private readonly string $Directory)
    {
        if (!is_dir($Directory) && !@mkdir($Directory, 0700, true) && !is_dir($Directory)) {
            throw new RuntimeException('Cannot initialize session storage directory.');
        }
        if (!is_writable($Directory)) { throw new RuntimeException('Session storage must be writable.'); }
    }

    public function Read(string $Id): ?SessionRecord
    {
        $File = $this->Path($Id);
        if (!is_file($File)) { return null; }
        $Json = @file_get_contents($File);
        if ($Json === false) { throw new RuntimeException('Unable to read session.'); }
        try { $Record = json_decode($Json, true, 32, JSON_THROW_ON_ERROR); }
        catch (JsonException $Error) { throw new RuntimeException('Invalid persisted session.', 0, $Error); }
        if (!is_array($Record) || ($Record['id'] ?? null) !== $Id
            || !isset($Record['expires'], $Record['values'])
            || !is_int($Record['expires']) || !is_array($Record['values'])
            || array_is_list($Record['values']) && $Record['values'] !== []) {
            throw new RuntimeException('Invalid persisted session format.');
        }
        return new SessionRecord($Id, $Record['values'], $Record['expires']);
    }

    public function Write(SessionRecord $Record): void
    {
        try {
            $Encoded = json_encode(['id' => $Record->Id, 'values' => $Record->Values, 'expires' => $Record->ExpiresAt],
                JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE);
        } catch (JsonException $Error) {
            throw new RuntimeException('Session data must be JSON serializable.', 0, $Error);
        }
        $Temp = @tempnam($this->Directory, '.ender-session-');
        if ($Temp === false) { throw new RuntimeException('Unable to allocate temporary session file.'); }
        try {
            if (@file_put_contents($Temp, $Encoded, LOCK_EX) !== strlen($Encoded)) {
                throw new RuntimeException('Unable to write session.');
            }
            @chmod($Temp, 0600);
            if (!@rename($Temp, $this->Path($Record->Id))) {
                throw new RuntimeException('Unable to commit session.');
            }
        } finally {
            if (is_file($Temp)) { @unlink($Temp); }
        }
    }

    public function Delete(string $Id): void
    {
        $File = $this->Path($Id);
        if (is_file($File) && !@unlink($File)) { throw new RuntimeException('Unable to delete session.'); }
    }

    private function Path(string $Id): string
    {
        return rtrim($this->Directory, '/\\') . DIRECTORY_SEPARATOR . hash('sha256', $Id) . '.json';
    }
}
