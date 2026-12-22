--TEST--
BLAKE3 is registered with PHP's hash extension
--SKIPIF--
<?php if (!extension_loaded('blake3')) die('skip blake3 extension required'); ?>
--FILE--
<?php
var_dump(in_array('blake3', hash_algos(), true));
var_dump(in_array('blake3', hash_hmac_algos(), true));
var_dump(hash('blake3', 'Hello world') === blake3('Hello world'));

$fn = __DIR__ . '/tmp_hash_ext.txt';
file_put_contents($fn, 'Hello world');
var_dump(hash_file('blake3', $fn) === blake3_file($fn));

$ctx = hash_init('blake3');
hash_update($ctx, 'Hello ');
hash_update($ctx, 'world');
var_dump(hash_final($ctx) === blake3('Hello world'));

$ctx = hash_init('blake3');
hash_update_file($ctx, $fn);
var_dump(hash_final($ctx) === blake3_file($fn));

$ctx = hash_init('blake3');
$stream = fopen('php://memory', 'r+');
fwrite($stream, 'Hello world');
rewind($stream);
var_dump(hash_update_stream($ctx, $stream) === 11);
fclose($stream);
var_dump(hash_final($ctx) === blake3('Hello world'));

$data = str_repeat('BLAKE3 streaming data ', 300);
$ctx = hash_init('blake3');
foreach (str_split($data, 7) as $chunk) {
    hash_update($ctx, $chunk);
}
var_dump(hash_final($ctx) === blake3($data));

unlink($fn);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
bool(true)
