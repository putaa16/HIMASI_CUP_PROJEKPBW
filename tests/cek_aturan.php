<?php
require __DIR__.'/../app/Support/Aturan.php';
use App\Support\Aturan;
$t = [
 Aturan::tolak(true, null, '2026-12-14', null, 99) === null, Aturan::tolak(true, '2026-12-14', '2026-12-14', 8, 7) === null,
 Aturan::tolak(false, null, '2026-12-14', null, 0) !== null, Aturan::tolak(true, '2026-12-13', '2026-12-14', null, 0) !== null,
 Aturan::tolak(true, null, '2026-12-14', 8, 8) !== null,
];
echo count(array_filter($t)).'/'.count($t)." lulus\n";
exit(in_array(false, $t, true) ? 1 : 0);
