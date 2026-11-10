<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Exception;

use GalacticShrine\Translation\Contracts\TranslatableExceptionInterface;
use GalacticShrine\Translation\Contracts\TranslatableMessage;
use RuntimeException;

/** A stale request may not overwrite a newer or invalidated session. */
final class SessionConflictException extends RuntimeException implements TranslatableExceptionInterface
{
    public function __construct()
    {
        parent::__construct('Session was modified or invalidated by another request.');
    }

    public function GetTranslatableMessage(): TranslatableMessage
    {
        return new TranslatableMessage('ender.session.conflict', [], $this->getMessage(), 'security');
    }
}
