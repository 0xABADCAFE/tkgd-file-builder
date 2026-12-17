<?php

declare(strict_types=1);

namespace TKG\Mod\File\GameProperties\Chunkable;

use TKG\Mod\File\GameProperties\Types;
use TKG\Mod\Common;
use \stdClass;
use \RuntimeException;

class ObjectAnimAdjustments implements Common\IBinaryEncodable {

    public const string IDENT = 'OADJ';

    public function __construct(
        private readonly array    $aObjectTypes,
        private readonly stdClass $aObjectAnimAdjustments
    ) {

    }

    public function toBinary(): string {
        $sData = '';
        foreach ($this->aObjectAnimAdjustments as $sObjectName => $oObjectAnimAdjustmentDef) {
            $iObjectID = $this->aObjectTypes[$sObjectName] ??
                throw new RuntimeException('Invalid Object Name ' . $sObjectName);
            $oObjectAnimAdjustment = new Types\ObjectAnimAdjustment(
                $oObjectAnimAdjustmentDef,
                $iObjectID
            );
            $sData .= $oObjectAnimAdjustment->toBinary();
        }
        return $sData;
    }

}
