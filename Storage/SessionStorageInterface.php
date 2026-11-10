<?php

declare(strict_types=1);

namespace GalacticShrine\Ender\Session\Storage;

use GalacticShrine\Ender\Session\SessionRecord;

interface SessionStorageInterface
{
    public function Read(string $Id): ?SessionRecord;
    public function Write(SessionRecord $Record): void;
    public function Delete(string $Id): void;
}
