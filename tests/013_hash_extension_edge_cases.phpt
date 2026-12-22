--TEST--
BLAKE3 hash extension edge cases
--SKIPIF--
<?php if (!extension_loaded('blake3')) die('skip blake3 extension required'); ?>
--FILE--
<?php
function check($label, $ok) {
    echo $label, ': ', $ok ? 'ok' : 'FAIL', "\n";
}

function manual_hmac_blake3($data, $key) {
    $block = 64;
    if (strlen($key) > $block) {
        $key = blake3($key, 32, null, true);
    }
    $key = str_pad($key, $block, "\0");
    $ipad = $key ^ str_repeat("\x36", $block);
    $opad = $key ^ str_repeat("\x5c", $block);
    return blake3($opad . blake3($ipad . $data, 32, null, true), 32);
}

check('empty vector', hash('blake3', '') === 'af1349b9f5f9a1a6a0404dea36dcc9499bcb25c9adc112b7cc9a93cae41f3262');
check('raw output', hash('blake3', 'Hello world', true) === blake3('Hello world', 32, null, true));
check('raw length', strlen(hash('blake3', 'Hello world', true)) === 32);

foreach ([32, 64, 100] as $keyLength) {
    $key = str_repeat("\x42", $keyLength);
    check("hmac one-shot $keyLength", hash_hmac('blake3', 'message', $key) === manual_hmac_blake3('message', $key));

    $ctx = hash_init('blake3', HASH_HMAC, $key);
    hash_update($ctx, 'mes');
    hash_update($ctx, 'sage');
    check("hmac stream $keyLength", hash_final($ctx) === manual_hmac_blake3('message', $key));
}

$first = hash_init('blake3');
$second = hash_init('blake3');
hash_update($first, 'Hello ');
hash_update($second, 'Other ');
$copy = clone $first;

hash_update($first, 'world');
hash_update($second, 'data');
hash_update($copy, 'clone');

check('interleaved contexts', hash_final($first) === blake3('Hello world') && hash_final($second) === blake3('Other data'));
check('cloned context', hash_final($copy) === blake3('Hello clone'));

try {
    serialize(hash_init('blake3'));
    echo "serialize: no exception\n";
} catch (Throwable $e) {
    echo 'serialize: ', get_class($e), "\n";
}

$finalized = hash_init('blake3');
hash_update($finalized, 'done');
hash_final($finalized);

try {
    hash_update($finalized, 'again');
    echo "finalized update: no exception\n";
} catch (Throwable $e) {
    echo 'finalized update: ', get_class($e), "\n";
}
?>
--EXPECT--
empty vector: ok
raw output: ok
raw length: ok
hmac one-shot 32: ok
hmac stream 32: ok
hmac one-shot 64: ok
hmac stream 64: ok
hmac one-shot 100: ok
hmac stream 100: ok
interleaved contexts: ok
cloned context: ok
serialize: Exception
finalized update: TypeError
