<?php

/**
 * TKG Mod Builder
 */
declare(strict_types=1);

namespace TKG\Mod\Common;
use \OutOfBoundsException;
use \LogicException;
use \TypeError;

abstract class BitfieldParameter {

    /**
     * Convert an array of bit positions into the corresponding bitfield representation.
     * The array of bits should be in the range 0-N where N can be provided. The default
     * assumes a 32-bit wide field.
     */
    public static function fromArray(
        array    $aBitIndexes,
        int      $iValidMask,
        int      $iMaxBit = 31
    ): int {
        if ($iMaxBit < 0) {
            throw new LogicException('Maximum bit must be zero or greater');
        }
        $iResult = 0;
        foreach ($aBitIndexes as $iBit) {
            if (!is_int($iBit)) {
                throw new TypeError('Bit position must be integer');
            }
            if ($iBit < 0 || $iBit > $iMaxBit) {
                throw new OutOfBoundsException('Bit ' . $iBit . ' out of range');
            }
            $iValue = 1 << $iBit;
            if (!($iValue & $iValidMask)) {
                throw new OutOfBoundsException('Bit ' . $iBit . ' is not in the mask');
            }
            $iResult |= $iValue;
        }
        return $iResult;
    }
}
