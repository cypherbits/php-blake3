--TEST--
BLAKE3 large file and stream hashing
--SKIPIF--
<?php if (!extension_loaded('blake3')) die('skip blake3 extension required'); ?>
--FILE--
<?php
function check($label, $ok) {
    echo $label, ': ', $ok ? 'ok' : 'FAIL', "\n";
}

$fn = __DIR__ . '/tmp_blake3_large.bin';
$pattern = str_repeat('0123456789abcdef', 16);

foreach ([8191, 8192, 8193, 20000] as $size) {
    $data = substr(str_repeat($pattern, (int) ceil($size / strlen($pattern))), 0, $size);
    file_put_contents($fn, $data);
    $expected = blake3($data);

    check("blake3_file $size", blake3_file($fn) === $expected);
    check("hash_file $size", hash_file('blake3', $fn) === $expected);

    $ctx = hash_init('blake3');
    $ok = hash_update_file($ctx, $fn);
    check("hash_update_file $size", $ok === true && hash_final($ctx) === $expected);
}

$data = substr(str_repeat($pattern, 400), 0, 40000);
file_put_contents($fn, $data);
$expected = blake3($data);

$stream = fopen($fn, 'rb');
$ctx = hash_init('blake3');
$read = hash_update_stream($ctx, $stream);
fclose($stream);
check('hash_update_stream large', $read === strlen($data) && hash_final($ctx) === $expected);

unlink($fn);
?>
--EXPECT--
blake3_file 8191: ok
hash_file 8191: ok
hash_update_file 8191: ok
blake3_file 8192: ok
hash_file 8192: ok
hash_update_file 8192: ok
blake3_file 8193: ok
hash_file 8193: ok
hash_update_file 8193: ok
blake3_file 20000: ok
hash_file 20000: ok
hash_update_file 20000: ok
hash_update_stream large: ok
