<?php

declare(strict_types=1);

namespace TKG\Mod\File\GameProperties\Chunkable;

use TKG\Mod\File\GameProperties\Types;
use TKG\Mod\Common;
use \stdClass;
use \RuntimeException;

class AlienAnimAdjustments implements Common\IBinaryEncodable {

    public const string IDENT = 'AADJ';

    public function __construct(
        private readonly array    $aAlienTypes,
        private readonly stdClass $oAlienAnimAdjustments
    ) {

    }

    public function toBinary(): string {
        $sData = '';
        foreach ($this->oAlienAnimAdjustments as $sAlienName => $oAlienAnimAdjustmentDef) {
            $iAlienID = $this->aAlienTypes[$sAlienName] ??
                throw new RuntimeException('Invalid Alien Name ' . $sAlienName);
            $oAlienAnimAdjustment = new Types\AlienAnimAdjustment(
                $oAlienAnimAdjustmentDef,
                $iAlienID
            );
            $sData .= $oAlienAnimAdjustment->toBinary();
        }
        return $sData;
    }

}
