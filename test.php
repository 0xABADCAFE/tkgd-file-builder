<?php

declare(strict_types=1);

require 'src/bootstrap.php';

$oBitPacker = new TKG\Mod\File\Common\Chunkable\ZeroSpanBitArrayPacker(2);

$sTest =
    '001001001001001001001001001001001001001001001001001001001001001001001001001' .
    '001001001001001001001001001001001001001001001001001001001001001001001001001' .
    '000100010001000100010001000100010001000100010001000100010001000100010001';

$aTest = str_split($sTest,1);

echo $sTest, "\n";

$aResult = $oBitPacker->encode($aTest);

print_r($aResult);
