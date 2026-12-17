<?php

declare(strict_types=1);

namespace TKG\Mod\File\GameProperties\Types;

use TKG\Mod\Common;
use \RuntimeException;
use \stdClass;

use function \is_array, \pack;

/**
 * AlienAnimAdjustment
 */
class AlienAnimAdjustment implements Common\IBinaryEncodable {

    private const MIN_SCALE    = 1;
    private const MAX_SCALE    = 200;
    private const SCALE_FACTOR = 2.56; // Percentage to 8.8 fixed
    private const MIN_OFFSET   = -128;
    private const MAX_OFFSET   = 127;
    private string $sPayload   = '';

    private const array SAS_PARAMS = [
        'Width',
        'Height',
        'VertOffset',
        'AuxXOffset',
        'AuxYOffset',
        'BulletXOffset',
        'BulletYOffset',
    ];

    public function __construct(
        stdClass $oSource,
        int $iAlienID
    ) {
        if (empty($oSource)) {
            throw new RuntimeException('AlienAnimAdjustment cannot be empty');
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

        $this->sPayload = pack(
            self::PACK_WORD . self::PACK_MANY,
            $iAlienID,
            $aParams['Width'],
            $aParams['Height'],
            $aParams['VertOffset'],
            $aParams['AuxXOffset'],
            $aParams['AuxYOffset'],
            $aParams['BulletXOffset'],
            $aParams['BulletYOffset']
        );
    }

    public function toBinary(): string {
        return $this->sPayload;
    }

    private function assertScale(int $iValue, string $sProperty): void {
        if ($iValue < self::MIN_SCALE || $iValue > self::MAX_SCALE) {
            throw new RuntimeException(
                sprintf(
                    'AlienAnimAdjustment.%s must be between %d and %d',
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
                    'AlienAnimAdjustment.%s must be between %d and %d',
                    $sProperty,
                    self::MIN_OFFSET,
                    self::MAX_OFFSET
                )
            );
        }
    }
}
