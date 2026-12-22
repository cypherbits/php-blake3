--TEST--
blake3 with output length 0 throws ValueError
--SKIPIF--
<?php
if (!extension_loaded('blake3')) die('skip blake3 extension required');
?>
--FILE--
<?php
try {
    blake3('abc', 0);
} catch (ValueError $e) {
    echo get_class($e), ': ', $e->getMessage(), "\n";
}
?>
--EXPECT--
ValueError: blake3(): Argument #2 ($outputSize) must be greater than 0
