<?php

declare(strict_types=1);

namespace TKG\Mod\File\Common\Chunkable;

use TKG\Mod\Common;
use \stdClass;
use \RuntimeException;

class BackdropAdjustment implements Common\IBinaryEncodable {

    public const string IDENT     = 'BDAJ';

    // Display dimensions
    public const int FS_WIDTH     = 320;
    public const int FS_HEIGHT    = 240;
    public const int SS_WIDTH     = 192;
    public const inT SS_HEIGHT    = 160;

    // Image dimensions
    public const int DEF_HEIGHT   = 240;
    public const int MIN_WIDTH    = 320;
    public const int MAX_WIDTH    = 1280;
    public const int WIDTH_STEP   = 8;

    // Projection limits
    public const int MIN_PARABOLA = 0;
    public const int MAX_PARABOLA = 30;
    public const int DEF_PARABOLA = 15;
    public const int MIN_FOV      = 70;
    public const int MAX_FOV      = 100;
    public const int DEF_FOV      = 80;

    public const int FULL_CIRCLE_STEPS = 4096;

    public const float RAD_TO_STEPS = self::FULL_CIRCLE_STEPS / (2.0 * M_PI);

    public const float RAD_TO_PROP  = 1.0/(2.0 * M_PI);

    private int $iWidth;
    private int $iFieldOfView;
    private int $iRepeat;
    private int $iParabola;

    public function __construct(
        private readonly stdClass $oBackdrop
    ) {
        // Width must be between min, max and a multiple of 8
        $iWidth = (int)($oBackdrop->Width ?? throw new RuntimeException('Missing required Width parameter'));
        if (
            $iWidth < self::MIN_WIDTH ||
            $iWidth > self::MAX_WIDTH ||
            ($iWidth & (self::WIDTH_STEP - 1))
        ) {
            throw new RuntimeException('Invalid Width ' . $iWidth);
        }
        $this->iWidth = $iWidth;
        $this->iRepeat   = (int)round(self::MAX_WIDTH / $iWidth);

        $iFieldOfView = (int)($oBackdrop->HorizFOV ?? self::DEF_FOV);
        if (
            $iFieldOfView < self::MIN_FOV ||
            $iFieldOfView > self::MAX_FOV
        ) {
            throw new RuntimeException('Invalid FOV ' . $iFieldOfView);
        }
        $this->iFieldOfView = $iFieldOfView;

        $iParabola = (int)($oBackdrop->Parabola ?? self::DEF_PARABOLA);
        if (
            $iParabola < self::MIN_PARABOLA ||
            $iParabola > self::MAX_PARABOLA
        ) {
            throw new RuntimeException('Invalid Parabola ' . $iParabola);
        }
        $this->iParabola = $iParabola;

    }

    private static function quantiseAngle(float $fValue): int {
        return 2 * (int)round($fValue * 0.5);
    }

    /**
     * Builds a half-screen lookup (columns 0 - N/2)
     *
     * @return array<int> - N/2 column projection offsets for the left side
     */
    private function buildColumnDisplacementLookup(int $iScreenW): array {

        $iLogicalWidth = $this->iWidth * $this->iRepeat; // Source image * repeat
        $fCentreX      = $iScreenW * 0.5;
        $iCentreX      = (int)$fCentreX;
        $fHalfFOV      = deg2rad($this->iFieldOfView * 0.5);
        $fDistToPlane  = $fCentreX / tan($fHalfFOV);
        $aTable = [];
        for ($iX = 0; $iX <= $iScreenW/2; ++$iX) {
            $fDX = (float)$iX - $fCentreX;
            $fTheta = atan($fDX / $fDistToPlane);
            $iFlatOffset = $iX - $iCentreX;
            $iCylOffset  = (int)($fTheta * self::RAD_TO_PROP * $iLogicalWidth);
            $aTable[$iX] = $iCylOffset - $iFlatOffset;
        }
        //print_r($aTable);
        return $aTable;
    }

    /**
     * Builds a half-screen lookup (columns 0 - N/2)
     */
    private function buildColumnScaleLookup(int $iScreenW): array {
        $fCentreX = $iScreenW * 0.5;
        $aTable = [];
        $fParabola = 0.01 * $this->iParabola;
        for ($iX = 0; $iX <= $iScreenW/2; ++$iX) {
            $fDX = (float)$iX - $fCentreX;
            $fNormX  = ($fCentreX > 0.0) ? ($fDX / $fCentreX) : 0.0;
            $fScale  = 1.0 + $fParabola * $fNormX * $fNormX;
            $aTable[$iX] = 1.0 / $fScale;
        }

        return $aTable;
    }

    /**
     * Assumes even screen width and height divisible by 4. Generates
     *
     */
    private function buildProjectionData(
        int   $iScreenW,
        int   $iScreenH
    ): array {
        $aOffsetTable = [];
        $aHorizTable = $this->buildColumnDisplacementLookup($iScreenW);


        $oByteList = new Common\ByteList(0);
        foreach ($this->buildColumnScaleLookup($iScreenW) as $iColumn => $fDelta) {
            $fDelta *= self::DEF_HEIGHT/$iScreenH;
            $fVert = self::DEF_HEIGHT - round($fDelta * $iScreenH);
            $aColumn = [];
            for ($iRow = 0; $iRow < $iScreenH; ++$iRow, $fVert += $fDelta) {
                $iOffset = (int)round($fVert) - $iRow;
                $aColumn[] = $iOffset;
            }
            $sData = $this->encodeColumn($aColumn);
            $aOffsetTable[] = (null === $sData) ? -1 : $oByteList->add($sData);
        }
        return $aOffsetTable;
    }

    private function deltaEncodeColumn(array $aData): array {
        $aDelta = [];
        $iLast = 0;
        foreach ($aData as $iValue) {
            $iDelta = $iValue - $iLast;
            $iLast = $iValue;
            $aDelta[] = $iDelta;
        }
        return $aDelta;
    }

    private function encodeColumn(array $aData): ?string {
        if (empty(array_filter($aData))) {
            return null;
        }
        $aDelta  = $this->deltaEncodeColumn($aData);
        $iBegin  = array_shift($aDelta);
        $iSetBit = $this->isBitmapEncodable($aDelta);
        if (null !== $iSetBit) {
            $iSetBit <<= 4;
            $iSetBit &= ~0xF;

            $sData   = // chained
            $sBitmap = $this->encodeBitmap($aDelta);
            $sRLE    = $this->encodeRLEString($sBitmap);
            $sSparse = $this->encodeSparseBitString($sBitmap);
            if (strlen($sRLE) < strlen($sBitmap)) {
                $iSetBit |= 1;
                $sData = $sRLE;
            }
            if (strlen($sSparse) < strlen($sData)) {
                $iSetBit &= ~0xF;
                $iSetBit |= 2;
                $sData = $sSparse;
            }
            $sEncoded = chr($iBegin) . chr($iSetBit & 0xFF) . $sData;
            //echo bin2hex($sBitmap), " => ", bin2hex($sEncoded), "\n";
            return $sEncoded;
        } else {
            throw new Exception();
        }
    }

    private function isBitmapEncodable($aData): ?int {
        $aUnique = array_filter(array_keys(array_flip($aData)));
        return (1 === count($aUnique)) ? reset($aUnique) : null;
    }

    private function encodeRLEString($sData): string {
        $iLen = strlen($sData);
        $iRun = 1;
        $sLast = $sData[0];
        $sOutput = '';
        $sCurrent = '';
        for ($i = 1; $i < $iLen; ++$i) {
            $sCurrent = $sData[$i];
            if ($sCurrent !== $sLast) {
                $sOutput .= $sLast . chr($iRun);
                $sLast = $sCurrent;
                $iRun = 0;
            }
            ++$iRun;

        }
        if ($iRun > 0) {
            $sOutput .= $sCurrent . chr($iRun);
        }
        return $sOutput;
    }

    private function encodeSparseBitString($sData): string {
        $iLen    = strlen($sData);
        $iBitPos = 0;
        $sOutput = '';
        for ($i = 0; $i < $iLen; ++$i) {
            $iByte = ord($sData[$i]);
            if ($iByte) {
                for ($iByteBit = 128; $iByteBit > 0; $iByteBit >>= 1) {
                    if ($iByte & $iByteBit) {
                        $sOutput .= chr($iBitPos);
                    }
                    ++$iBitPos;
                }
            } else {
                $iBitPos += 8;
            }
        }
        return $sOutput . chr(0xFF);
    }


    private function encodeBitmap($aData): string {
        $sString = '';
        $iBitIndex = 128;
        $iByte     = 0;
        $iZeroRun  = 0;
        $aZeroRuns = [];
        foreach ($aData as $iBit) {
            if (0 !== $iBit) {
                $aZeroRuns[$iZeroRun] = 1 + ($aZeroRuns[$iZeroRun] ?? 0);
                $iZeroRun = 0;
                $iByte |= $iBitIndex;
            } else {
                ++$iZeroRun;
            }
            $iBitIndex >>= 1;
            if (0 === $iBitIndex) {
                $sString .= chr($iByte);
                $iByte = 0;
                $iBitIndex = 128;
            }
        }

        if (128 !== $iBitIndex) {
            $sString .= chr($iByte);
        }

        echo bin2hex($sString), " => ";
        print_r($aZeroRuns);

        return $sString;
    }

    /**
     *
     *
     *
     */
    public function toBinary(): string {
        $aTable = $this->buildProjectionData(self::FS_WIDTH, self::FS_HEIGHT);
        //print_r($aTable);

        exit;
        return "ABADCAFE";
    }
}
