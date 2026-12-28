<?php
// php _tools/tile_test.php — проверка расчёта плиток из init_opt_tile.php (без Битрикса)
namespace Bitrix\Main {
    class EventManager
    {
        public static function getInstance()
        {
            return new self();
        }
        public function addEventHandler() {}
    }
}
namespace {
    function AddEventHandler() {}
    require __DIR__ . "/../bitrix/php_interface/init_opt_tile.php";
    $cases = [
        [10, 0.36, 28],
        [10.08, 0.36, 28],
        [1.08, 0.36, 3],
        [0.36, 0.36, 1],
        [0.1, 0.36, 1],
        [1, 0.72, 2],
        [11, 0.18, 62],
        [0.54, 0.27, 2],
        [1.28, 1.28, 1],
        [2, 1, 2],
        [2.01, 1, 3],
        [999.36, 0.36, 2776],
    ];
    foreach ($cases as [$m2, $ratio, $want]) {
        $got = atriumOptTilePieces($m2, $ratio);
        if ($got !== $want) {
            exit("FAIL $m2 м² по $ratio: $got вместо $want\n");
        }
    }
    foreach ([0.18, 0.24, 0.27, 0.36, 0.72, 1, 1.28] as $ratio) {
        for ($n = 1; $n <= 5000; $n++) {
            if (atriumOptTilePieces(round($n * $ratio, 4), $ratio) !== $n) {
                exit("FAIL кратное $n × $ratio\n");
            }
        }
    }
    echo "OK\n";
}
