<?php
require __DIR__.'/../app/Support/Phone.php';
require __DIR__.'/../app/Support/Otp.php';
use App\Support\{Phone, Otp};
$h = password_hash('012345', PASSWORD_DEFAULT);
$t = [
 Phone::normalize('0812-3456-7890') === '6281234567890', Phone::normalize('+62 812 3456 7890') === '6281234567890',
 Phone::normalize('81234567890') === '6281234567890', Phone::normalize('12345') === null, Phone::normalize(null) === null,
 strlen(Otp::make()) === 6, Otp::canSend(null, 100), !Otp::canSend(100, 159), Otp::canSend(100, 160),
 Otp::valid('012345', $h, 500, 0, 400), !Otp::valid('999999', $h, 500, 0, 400),
 !Otp::valid('012345', $h, 500, 0, 501), !Otp::valid('012345', $h, 500, 5, 400),
];
echo count(array_filter($t)).'/'.count($t)." lulus\n";
exit(in_array(false, $t, true) ? 1 : 0);
