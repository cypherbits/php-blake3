--TEST--
blake3() extended output matches reference values across block boundaries and large sizes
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

$key = hex2bin('000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f');

$expected64 = '6437b3ac38465133ffb63b75273a8db548c558465d79db03fd359c6cd5bd9d851fb250ae7393f5d02813b65d521a0d492d9ba09cf7ce7f4cffd900f23374bf0b';
$expectedKeyed64 = '6da54495d8152f2bcba87bd7282df70901cdb66b4448ed5f4c7bd2852b8b5532262aadc939980b41d88f3a131cbe697a43c524cecf91529743ed3eaf5a74ae5b';

expect(blake3('abc', 64) === $expected64, 'reference 64-byte hex output');
expect(bin2hex(blake3('abc', 64, null, true)) === $expected64, 'reference 64-byte raw output');
expect(hash('sha256', blake3('abc', 1024, null, true)) === 'c2b04bb59bc05ed22ea5acd26f1ba6beeee024dc06e86e574309ed0da6829f3c', 'reference 1024-byte output');
expect(hash('sha256', blake3('abc', 65536, null, true)) === 'e123d27595cc02addc6100ad43bfbfe5c4fa63ab6c1d1b8192273a18504a9bc3', 'reference 65536-byte output');

expect(blake3('abc', 64, $key) === $expectedKeyed64, 'reference keyed 64-byte hex output');
expect(bin2hex(blake3('abc', 64, $key, true)) === $expectedKeyed64, 'reference keyed 64-byte raw output');
expect(hash('sha256', blake3('abc', 1024, $key, true)) === 'ec91963653914a1d44bb7ecbb580dfce674ba09b60406be38f94bf35fac8f359', 'reference keyed 1024-byte output');
expect(hash('sha256', blake3('abc', 65536, $key, true)) === 'bfad526f06a68499e6e68037e0ed2c0022ee61695ad930cd7d5638ff4393a8a8', 'reference keyed 65536-byte output');

expect(bin2hex(blake3('', 64, null, true)) === 'af1349b9f5f9a1a6a0404dea36dcc9499bcb25c9adc112b7cc9a93cae41f3262e00f03e7b69af26b7faaf09fcd333050338ddfe085b8cc869ca98b206c08243a', 'reference empty-input 64-byte output');
expect(hash('sha256', blake3('', 65536, null, true)) === '529ec39fd47d36132cd1f9e3f3424987667326760d1dbe79a30ddcd2950085d0', 'reference empty-input 65536-byte output');

$lengths = [1, 2, 31, 32, 33, 63, 64, 65, 127, 128, 129, 131, 255, 256, 257, 1023, 1024, 1025, 4096, 65536];

foreach ([['abc', false], ['abc', true], ['', false], ['', true]] as [$data, $useKey]) {
    $label = ($data === '' ? 'empty' : 'abc') . ($useKey ? ' keyed' : ' unkeyed');
    $keyArg = $useKey ? $key : null;
    $base32 = blake3($data, 32, $keyArg, true);
    $previous = null;

    foreach ($lengths as $length) {
        $raw = blake3($data, $length, $keyArg, true);
        $hex = blake3($data, $length, $keyArg);

        expect(strlen($raw) === $length, "$label length $length raw length");
        expect(strlen($hex) === $length * 2, "$label length $length hex length");
        expect($hex === bin2hex($raw), "$label length $length hex matches raw");

        if ($length >= 32) {
            expect(substr($raw, 0, 32) === $base32, "$label length $length matches 32-byte prefix");
        }
        if ($previous !== null) {
            expect(strncmp($raw, $previous, strlen($previous)) === 0, "$label length $length preserves previous XOF prefix");
        }
        $previous = $raw;
    }
}

if ($failures) {
    echo "FAILURES:\n", implode("\n", $failures), "\n";
} else {
    echo "All XOF boundary checks passed\n";
}
?>
--EXPECT--
All XOF boundary checks passed
