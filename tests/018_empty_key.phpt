--TEST--
blake3 with an empty key throws ValueError
--SKIPIF--
<?php
if (!extension_loaded('blake3')) die('skip blake3 extension required');
?>
--FILE--
<?php
foreach ([false, true] as $rawOutput) {
    try {
        blake3('abc', 32, '', $rawOutput);
    } catch (ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
ValueError: blake3(): Argument #3 ($key) must be exactly 32 bytes long
ValueError: blake3(): Argument #3 ($key) must be exactly 32 bytes long
