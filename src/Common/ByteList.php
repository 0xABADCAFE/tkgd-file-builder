<?php

/**
 * TKG Redux Mod Builder
 */
declare(strict_types=1);

namespace TKG\Mod\Common;

use TKG\Mod\File;

final class ByteList extends BlobCollector {

    public function __construct(int $iNextOffset)
    {
        parent::__construct($iNextOffset, self::SIZE_BYTE);
    }

    public function add(string $sBytes): int {
        // Strings need to be null terminated
        return $this->addBlob($sBytes);
    }
}

