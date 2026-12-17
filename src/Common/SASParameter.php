<?php

/**
 * TKG Mod Builder
 */
declare(strict_types=1);

namespace TKG\Mod\Common;
use \stdClass;
use \RangeException;
use \LogicException;

abstract class SASParameter {

    public const int MODE_SCALE = 0;
    public const int MODE_ADD   = 1;
    public const int MODE_SET   = 2;

    private const array CHECK = [
        self::MODE_SET   => 'Set',
        self::MODE_ADD   => 'Add',
        self::MODE_SCALE => 'Scale',
    ];

    public static function get(
        stdClass $oSource,
        string   $sSASParameter,
        ?int     $iDefault = null,
        ?int     $iMin     = null,
        ?int     $iMax     = null
    ): ?stdClass {

        if (null !== $iMin && null !== $iMax && $iMin >= $iMax) {
            throw new LogicException(
                sprintf(
                    'Invalid range %d...%d',
                    $iMin,
                    $iMax
                )
            );
        }
        if (null !== $iDefault) {
            if (null !== $iMin && $iDefault < $iMin) {
                throw new LogicException(
                    sprintf(
                        'Default value %d is set lower than the minimum of %d',
                        $iDefault,
                        $iMin
                    )
                );
            }
            if (null !== $iMax && $iDefault > $iMax) {
                throw new LogicException(
                    sprintf(
                        'Default value %d is set higher than the maximum of %d',
                        $iDefault,
                        $iMax
                    )
                );
            }
        }

        foreach (self::CHECK as $iMode => $sPrefix) {
            $sParameterKey = $sPrefix . $sSASParameter;
            if (isset($oSource->{$sParameterKey})) {
                $iValue = $oSource->{$sParameterKey};
                if (null !== $iMin && $iValue < $iMin) {
                    throw new RangeException(
                        sprintf(
                            'Illegal value %d for property %d, must be greater than %d',
                            $iValue,
                            $sParameterKey,
                            $iMin
                        )
                    );
                }
                if (null !== $iMax&& $iValue > $iMax) {
                    throw new RangeException(
                        sprintf(
                            'Illegal value %d for property %d, must be less than %d',
                            $iValue,
                            $sParameterKey,
                            $iMax
                        )
                    );
                }

                return (object)[
                    'iMode'  => $iMode,
                    'iValue' => $iValue
                ];
            }
        }

        if (null !== $iDefault) {
            return (object)[
                'iMode'  => self::MODE_SET,
                'iValue' => $iDefault
            ];
        }
        return null;
    }
}
