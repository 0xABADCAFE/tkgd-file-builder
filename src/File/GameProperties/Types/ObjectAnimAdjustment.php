<?php

declare(strict_types=1);

namespace TKG\Mod\File\GameProperties\Types;

use TKG\Mod\Common;
use \RuntimeException;
use \RangeException;
use \stdClass;

use function \is_array, \pack;

/**
 * ObjectAnimAdjustment
 */
class ObjectAnimAdjustment implements Common\IBinaryEncodable {

    private const int   MIN_FRAME = 0;
    private const int   MAX_FRAME = 19;

    private const int   CYCLE_DEFAULT = 0;
    private const int   CYCLE_ACTIVE  = (1 << 31);

    private const int   MIN_SCALE    = 1;
    private const int   MAX_SCALE    = 200;
    private const float SCALE_FACTOR = 2.56; // Percentage to 8.8 fixed
    private const int   MIN_OFFSET   = -128;
    private const int   MAX_OFFSET   = 127;
    private string $sPayload   = '';

    private const array SAS_PARAMS = [
        'Width',
        'Height',
        'VertOffset',
    ];

    private const array CYCLE_VALUES = [
        'Default' => self::CYCLE_DEFAULT,
        'Active'  => self::CYCLE_ACTIVE,
    ];

    public function __construct(
        array $aSource,
        int $iObjectID
    ) {
        if (empty($aSource)) {
            throw new RuntimeException('ObjectAnimAdjustment cannot be empty');
        }
        $this->sPayload = '';
        foreach ($aSource as $oSource) {


            if (empty($oSource->Frames)) {
                throw new RuntimeException('ObjectAnimAdjustment.Frames cannot be empty');
            }

            $iFrameMask = 0;
            if (!empty($oSource->Cycle)) {
                $sCycle = (string)$oSource->Cycle;
                $iFrameMask = self::CYCLE_VALUES[$sCycle] ?? throw new RuntimeException('Invalid Cycle ' . $sCycle);
            }

            // TODO make an array to mask a common utility
            foreach ($oSource->Frames as $iFrame) {
                if ($iFrame < self::MIN_FRAME || $iFrame > self::MAX_FRAME) {
                    throw new RangeException('Frame index ' . $iFrame . ' out of range');
                }
                $iFrameMask |= (1 << $iFrame);
            }

            $aParams = [];
            foreach (self::SAS_PARAMS as $sParamBase) {
                $oParam =  Common\SASParameter::get($oSource, $sParamBase, 0);
                if ($oParam->iMode === Common\SASParameter::MODE_SCALE) {
                    $this->assertScale($oParam->iValue, $sParamBase);
                    $oParam->iValue = (int)(self::SCALE_FACTOR * $oParam->iValue);
                } else {
                    $this->assertOffset($oParam->iValue, $sParamBase);
                    $oParam->iValue &= 0xFF;
                }
                $aParams[$sParamBase] = ($oParam->iMode << 14)|$oParam->iValue;
            }

            $this->sPayload .= pack(
                self::PACK_WORD . '4' . self::PACK_LONG,
                $iObjectID,
                $aParams['Width'],
                $aParams['Height'],
                $aParams['VertOffset'],
                $iFrameMask
            );
        }
    }

    public function toBinary(): string {
        return $this->sPayload;
    }

    private function assertScale(int $iValue, string $sProperty): void {
        if ($iValue < self::MIN_SCALE || $iValue > self::MAX_SCALE) {
            throw new RuntimeException(
                sprintf(
                    'ObjectAnimAdjustment.%s must be between %d and %d',
                    $sProperty,
                    self::MIN_SCALE,
                    self::MAX_SCALE
                )
            );
        }
    }

    private function assertOffset(int $iValue, string $sProperty): void {
        if ($iValue < self::MIN_OFFSET || $iValue > self::MAX_OFFSET) {
            throw new RuntimeException(
                sprintf(
                    'ObjectAnimAdjustment.%s must be between %d and %d',
                    $sProperty,
                    self::MIN_OFFSET,
                    self::MAX_OFFSET
                )
            );
        }
    }
}
