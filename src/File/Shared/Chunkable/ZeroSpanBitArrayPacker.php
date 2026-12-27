<?php

declare(strict_types=1);

namespace TKG\Mod\File\Common\Chunkable;

use \LogicException;
use \RangeException;
use \stdClass;

class ZeroSpanBitArrayPacker extends BitArrayPacker {

    private int $iMaxPattern;
    private int $iPatternShift;
    private int $iMaxRepeats;

    public function __construct(int $iMaxPatternBits = 2) {
        if ($iMaxPatternBits < 1 || $iMaxPatternBits > 4) {
            throw new RangeException();
        }
        $this->iPatternShift = 8 - $iMaxPatternBits;
        $this->iMaxPattern = (1 << $iMaxPatternBits) - 1;
        $this->iMaxRepeats = (1 << $this->iPatternShift) - 1;
    }

    public function encode(array $aData): array {
        $aStates = $this->isBitmapEncodable($aData);
        if (null === $aStates) {
            throw new LogicException('Data are not two-state');
        }
        // The most popular state will be assigned zero
        arsort($aStates);
        $aStates = array_keys($aStates);
        $oInitial = $this->initialEncode($aStates, $aData);
        $sData = '';
        foreach ($oInitial->aSpanTable as $iIndex => $sKey) {
            $sByte = chr(strlen((string)$sKey) - 1);
            $sData .= $sByte;
        }
        foreach ($oInitial->aRunLengths as $aPair) {
            $sData .= chr(($aPair[0] << $this->iPatternShift) | $aPair[1]);
        }
        $aStates['table'] = $oInitial->aSpanTable;
        $aStates['data'] = bin2hex($sData);
        return $aStates;
    }

    private function initialEncode(array $aStates, array $aData): stdClass
    {
        $sBitmap = str_repeat('0', count($aData));
        $mOne    = $aStates[1];
        foreach ($aData as $i => $mBit) {
            if ((string)$mOne === (string)$mBit) {
                $sBitmap[$i] = '1';
            }
        }
        // Now isolate all the individual 1 terminated bit strings
        preg_match_all('/0{0,}1/', $sBitmap, $aMatches);
        $aMatches    = $aMatches[0];
        $iSpans      = count($aMatches);
        $aLookup     = array_flip(array_keys(array_flip($aMatches)));
        if (count($aLookup) > $this->iMaxPattern) {
            throw new RangeException('Too Many Patterns');
        }
        $iLastIndex  = $aLookup[$aMatches[0]];
        $iRun        = 1;
        $aRunLengths = [];
        for ($i = 1; $i < $iSpans; ++$i) {
            $iIndex = $aLookup[$aMatches[$i]];
            if ($iLastIndex !== $iIndex) {
                echo "Run of ", $iRun, "\n";
                $aRunLengths[] = [$iLastIndex, $iRun];
                $iRun = 0;
                $iLastIndex = $iIndex;
            }
            ++$iRun;
            if ($iRun > $this->iMaxRepeats) {
                // TODO - don't fail, just start a new run of the same index!
                throw new RangeException('Repetition size too long ' . $iRun);
            }
        }
        if ($iRun > 0) {
            $aRunLengths[] = [$iLastIndex, $iRun];
        }
        return (object)[
            'aSpanTable'  => array_flip($aLookup),
            'aRunLengths' => $aRunLengths
        ];
    }
}

