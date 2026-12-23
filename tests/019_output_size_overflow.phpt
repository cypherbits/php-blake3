--TEST--
blake3 rejects outputSize values that would overflow string allocation
--SKIPIF--
<?php
if (!extension_loaded('blake3')) die('skip blake3 extension required');
?>
--FILE--
<?php
foreach ([false, true] as $rawOutput) {
    try {
        blake3('abc', PHP_INT_MAX, null, $rawOutput);
    } catch (ValueError $e) {
        echo get_class($e), ': ', $e->getMessage(), "\n";
    }
}
?>
--EXPECT--
ValueError: blake3(): Argument #2 ($outputSize) is too large
ValueError: blake3(): Argument #2 ($outputSize) is too large
