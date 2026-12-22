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
        print_r($aTable);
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
            $sColumn = '';
            $aColumn = [];
            for ($iRow = 0; $iRow < $iScreenH; ++$iRow, $fVert += $fDelta) {
                $iOffset = (int)round($fVert) - $iRow;
                $aColumn[] = $iOffset;
                $sColumn .= chr($iOffset);
            }
            printf("%d => ", $iColumn); print_r($aColumn);
            $aOffsetTable[] = $oByteList->add($sColumn) >> 2;
        }
        return $aOffsetTable;
    }


    /**
     *
     *
     *
     */
    public function toBinary(): string {
        $aTable = $this->buildProjectionData(self::SS_WIDTH, self::SS_HEIGHT);
        print_r($aTable);

        exit;
        return "ABADCAFE";
    }
}
