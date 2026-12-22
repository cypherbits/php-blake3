--TEST--
blake3 accepts null for the optional key argument
--SKIPIF--
<?php
if (!extension_loaded('blake3')) die('skip blake3 extension required');
?>
--FILE--
<?php
var_dump(blake3('Hello world') === blake3('Hello world', 32, null));
?>
--EXPECT--
bool(true)
