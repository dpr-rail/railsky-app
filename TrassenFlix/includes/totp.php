<?php
// Minimal TOTP Implementation
// Benötigt: PHP 7+
// Für den Admin, um den TOTP-Secret zu generieren und zu überprüfen.

function base32_decode($b32) {
    $alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567';
    $b32 = strtoupper($b32);
    $l = strlen($b32);
    $n = 0;
    $j = 0;
    $binary = '';

    for ($i = 0; $i < $l; $i++) {
        $n = $n << 5; // Shift buffer left by 5 to make room for new character
        $n = $n + strpos($alphabet, $b32[$i]);
        $j += 5;
        if ($j >= 8) {
            $j -= 8;
            $binary .= chr(($n & (0xFF << $j)) >> $j);
        }
    }
    return $binary;
}

function get_totp_token($secret, $timeSlice = null) {
    if ($timeSlice === null) {
        $timeSlice = floor(time() / 30);
    }
    $secretkey = base32_decode($secret);

    $time = pack('N*', 0) . pack('N*', $timeSlice); // 64-bit int

    $hash = hash_hmac('sha1', $time, $secretkey, true);

    $offset = ord(substr($hash, -1)) & 0x0F;

    $truncatedHash = substr($hash, $offset, 4);

    $value = unpack('N', $truncatedHash)[1];

    $value = $value & 0x7FFFFFFF;

    $modulo = 10 ** 6;

    return str_pad($value % $modulo, 6, '0', STR_PAD_LEFT);
}

function verify_totp($secret, $code, $discrepancy = 1, $currentTimeSlice = null) {
    if ($currentTimeSlice === null) {
        $currentTimeSlice = floor(time() / 30);
    }

    for ($i = -$discrepancy; $i <= $discrepancy; $i++) {
        $calculatedCode = get_totp_token($secret, $currentTimeSlice + $i);
        if (hash_equals($calculatedCode, $code)) {
            return true;
        }
    }
    return false;
}

function generate_totp_secret($length = 16) {
    $validChars = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'; // Base32 chars
    $secret = '';
    for ($i = 0; $i < $length; $i++) {
        $secret .= $validChars[random_int(0, strlen($validChars) - 1)];
    }
    return $secret;
}

