--TEST--
BLAKE3 hash contexts support copying and HMAC
--SKIPIF--
<?php if (!extension_loaded('blake3')) die('skip blake3 extension required'); ?>
--FILE--
<?php
$ctx = hash_init('blake3');
hash_update($ctx, 'Hello ');
$copy = hash_copy($ctx);

hash_update($ctx, 'world');
hash_update($copy, 'BLAKE3');

var_dump(hash_final($ctx) === blake3('Hello world'));
var_dump(hash_final($copy) === blake3('Hello BLAKE3'));

$key = str_repeat("\x42", 32);
$data = 'message';
$expected = hash_hmac('blake3', $data, $key);

$hmac = hash_init('blake3', HASH_HMAC, $key);
hash_update($hmac, 'mes');
hash_update($hmac, 'sage');
var_dump(hash_final($hmac) === $expected);
var_dump(strlen($expected) === 64);
?>
--EXPECT--
bool(true)
bool(true)
bool(true)
bool(true)
