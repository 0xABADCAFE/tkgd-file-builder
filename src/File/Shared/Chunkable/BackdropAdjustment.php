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

    private int $iImageWidth;
    private int $iFieldOfView;
    private int $iRepeat;
    private int $iParabola;

    public function __construct(
        private readonly stdClass $oBackdrop
    ) {
        // Width must be between min, max and a multiple of 8
        $iImageWidth = (int)($oBackdrop->Width ?? throw new RuntimeException('Missing required Width parameter'));
        if (
            $iImageWidth < self::MIN_WIDTH ||
            $iImageWidth > self::MAX_WIDTH ||
            ($iImageWidth & (self::WIDTH_STEP - 1))
        ) {
            throw new RuntimeException('Invalid Width ' . $iImageWidth);
        }
        $this->iImageWidth = $iImageWidth;
        $this->iRepeat   = (int)round(self::MAX_WIDTH / $iImageWidth);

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

    /**
     * Builds the 8-bit per-pixel displacement (relative to the raster grid) for the left half
     * of the render array. Trailing zeroes are truncated and the first element contains the
     * count.
     *
     * return array<int<0,255>>
     */
    private function buildColumnDisplacementLookup(int $iScreenW): array {

        $iLogicalWidth = $this->iImageWidth * $this->iRepeat; // Source image * repeat
        $fCentreX      = $iScreenW * 0.5;
        $iCentreX      = (int)$fCentreX;
        $fHalfFOV      = deg2rad($this->iFieldOfView * 0.5);
        $fDistToPlane  = $fCentreX / tan($fHalfFOV);
        $aTable = [0];
        for ($iX = 0; $iX <= $iScreenW/2; ++$iX) {
            $fDX = (float)$iX - $fCentreX;
            $fTheta = atan($fDX / $fDistToPlane);
            $iFlatOffset = $iX - $iCentreX;
            $iCylOffset  = (int)($fTheta * self::RAD_TO_PROP * $iLogicalWidth);
            $iDelta      = $iCylOffset - $iFlatOffset;
            $aTable[] = $iDelta & 0xFF;
        }

        // Don't encode the trailing zeroes
        while (0 === end($aTable)) {
            array_pop($aTable);
        }
        $aTable[0] = count($aTable);
        return $aTable;
    }

    /**
     * Builds the 16-bit fixed-point column scale lookup for the left half of the render area.
     * Where the scale is 1.0 or the overall scale is too small to move any pixels in the column
     * the resulting factor is zero and omitted. Since the curve approaches zero at the centre
     * column, only the trailing values can be zero and therefore omitted.
     *
     * The first element in the array contains the count of nonzero values.
     *
     * @return array<int<0,65535>>
     */
    private function buildColumnScaleLookup(int $iScreenW, int $iScreenH): array {
        $fCentreX = $iScreenW * 0.5;
        $aTable = [0];
        $fParabola = 0.01 * $this->iParabola;
        $sPrevious = '';
        for ($iX = 0; $iX <= $iScreenW/2; ++$iX) {
            $fDX = (float)$iX - $fCentreX;
            $fNormX  = ($fCentreX > 0.0) ? ($fDX / $fCentreX) : 0.0;
            $fScale  = 1.0 + $fParabola * $fNormX * $fNormX;
            $iFixed  = (int)round(65536.0 / $fScale);

            $sReconstructed = $this->testGenerateColumn($iFixed, $iScreenH);
            if (null === $sReconstructed) {
                // We are done if the generation is all zero as we have reached 1:1 scale
                break;
            } else if ($sReconstructed === $sPrevious) {
                // Signals deduplicaton. None detected.
                $aTable[] = 1;
            } else {
                $aTable[] = $iFixed;
                $sPrevious = $sReconstructed;
            }
        }
        $aTable[0] = count($aTable) - 1;
        return $aTable;
    }

    /**
     * Generates a binary string for column deduplicaton purposes
     */
    private function testGenerateColumn(int $iFixed, int $iScreenH): ?string {
        $sReconstructed = '';
        $iRun = 0;
        $iCheckZero = 0;
        for ($i = $iScreenH; $i >= 0; --$i) {
            $iReconstructed = ($iScreenH - (($iRun + 32768) >> 16)) - $i;
            $iCheckZero |= $iReconstructed;
            $sReconstructed .= chr($iReconstructed & 0xFF);
            $iRun += $iFixed;
        }
        return 0 === $iCheckZero ? null : $sReconstructed;
    }

    /**
     *
     */
    private function buildProjectionData(
        int   $iScreenW,
        int   $iScreenH
    ): string {
        $aHorizTable = $this->buildColumnDisplacementLookup($iScreenW);
        $aVertTable  = $this->buildColumnScaleLookup($iScreenW, $iScreenH);
        $sData =
            pack('nn', $iScreenW, $iScreenH) .
            pack('n*', ...$aVertTable) .
            pack('C*', ...$aHorizTable);

        // Pad to even
        if (strlen($sData) & 1) {
            $sData .= "\0";
        }

        return $sData;
    }

    /**
     *
     *
     */
    public function toBinary(): string {
        $sFullScreen  = $this->buildProjectionData(self::SS_WIDTH, self::SS_HEIGHT);
        $sSmallScreen = $this->buildProjectionData(self::SS_WIDTH, self::SS_HEIGHT);

        $sPrologue = pack(
            'n*',
            $this->iImageWidth,
            self::DEF_HEIGHT,
            $this->iRepeat,
            $this->iFieldOfView,
            strlen($sFullScreen)
        );

        $sData = $sPrologue . $sFullScreen . $sSmallScreen;

        //echo bin2hex($sData), "\n";

        return $sData;
    }
}
