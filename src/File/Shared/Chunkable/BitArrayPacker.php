<?php

declare(strict_types=1);

namespace TKG\Mod\File\Common\Chunkable;

abstract class BitArrayPacker implements IBitArrayPacker {

    /**
     * If the input data contains only two distinct values, it can be represented as a bitmap.
     * In this case an array of the two differnet values and their occurrence count is returned.
     * Otherwise null is returned.
     *
     * @return array<int|string, int>|null
     */
    public function isBitmapEncodable(array $aData): ?array {
        $aStates = [];
        foreach ($aData as $mValue) {
            if (isset($aStates[$mValue])) {
                ++$aStates[$mValue];
            } else if (count($aStates) < 2) {
                $aStates[$mValue] = 1;
            } else {
                return null;
            }
        }
        return $aStates;
    }
}

