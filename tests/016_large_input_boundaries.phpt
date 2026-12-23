--TEST--
BLAKE3 large inputs, chunk boundaries, streaming and files match reference values
--SKIPIF--
<?php if (!extension_loaded('blake3')) die('skip blake3 extension required'); ?>
--FILE--
<?php
$failures = [];

function expect($condition, $label) {
    global $failures;
    if (!$condition) {
        $failures[] = $label;
    }
}

$pattern = '0123456789abcdef';
$data = str_repeat($pattern, 65537); // 1 MiB + 16 bytes
$expected = '8d8e3eb567c4de9e9f3d8e8aab7cea22ed49096f5c5a6fd159116b7abca4cdcc';
$key = hex2bin('000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f');
$expectedKeyed = 'cf6b870e248c2ef2e21bb88e1563e134f73d8735e489322b707ff1548396ecd5';

expect(blake3($data) === $expected, 'large one-shot hash');
expect(blake3($data, 32, $key) === $expectedKeyed, 'large keyed one-shot hash');
expect(hash('blake3', $data) === $expected, 'large hash() integration');

$sizes = [1, 2, 3, 7, 8, 15, 16, 31, 32, 63, 64, 65, 127, 128, 129, 1023, 1024, 1025, 2047, 2048, 2049, 4096, 8191, 8192, 8193];
$ctx = hash_init('blake3');
$offset = 0;
$index = 0;
$length = strlen($data);
while ($offset < $length) {
    $piece = substr($data, $offset, $sizes[$index % count($sizes)]);
    hash_update($ctx, $piece);
    $offset += strlen($piece);
    $index++;
}
expect(hash_final($ctx) === $expected, 'incremental hash across irregular chunk boundaries');

$prefixData = substr($data, 0, 1024);
$suffixData = substr($data, 1024);
$ctx = hash_init('blake3');
hash_update($ctx, $prefixData);
$copy = hash_copy($ctx);
hash_update($ctx, $suffixData);
hash_update($copy, $suffixData . 'x');
expect(hash_final($ctx) === $expected, 'context updated after copy');
expect(hash_final($copy) === blake3($data . 'x'), 'copied context at chunk boundary');

$fn = __DIR__ . '/tmp_blake3_boundaries.bin';
foreach ([1023, 1024, 1025, 2049] as $size) {
    $chunk = substr($data, 0, $size);
    file_put_contents($fn, $chunk);
    expect(blake3_file($fn) === blake3($chunk), "blake3_file boundary size $size");
    expect(hash_file('blake3', $fn) === blake3($chunk), "hash_file boundary size $size");
}

file_put_contents($fn, $data);
expect(blake3_file($fn) === $expected, 'blake3_file large reference');
expect(hash_file('blake3', $fn) === $expected, 'hash_file large reference');
unlink($fn);

if ($failures) {
    echo "FAILURES:\n", implode("\n", $failures), "\n";
} else {
    echo "All large-input boundary checks passed\n";
}
?>
--EXPECT--
All large-input boundary checks passed
