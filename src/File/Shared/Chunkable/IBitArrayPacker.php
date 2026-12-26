<?php

declare(strict_types=1);

namespace TKG\Mod\File\Common\Chunkable;

interface IBitArrayPacker {

    const BYTE_MSB = 128;

    /**
     * @return array{0: mixed, 1: mixed, data: string}
     */
    public function encode(array $aBits): array;
}

