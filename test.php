<?php

declare(strict_types=1);

require 'src/bootstrap.php';

$oBitPacker = new TKG\Mod\File\Common\Chunkable\ZeroSpanBitArrayPacker(2);

$aTest = str_split(
    '001001001001001001001001001001001001001001001000100010001000100010001000010000',1
);

print_r($aTest);

$aResult = $oBitPacker->encode($aTest);

print_r($aResult);
