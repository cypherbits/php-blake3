--TEST--
BLAKE3 performance smoke check (throughput vs SHA-256 and large XOF output)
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

function median_seconds(callable $fn, $runs = 5) {
    $fn(); // warmup
    $times = [];
    for ($i = 0; $i < $runs; $i++) {
        $start = hrtime(true);
        $fn();
        $times[] = (hrtime(true) - $start) / 1e9;
    }
    sort($times);
    return $times[intdiv(count($times), 2)];
}

// Keep each timed sample long enough to reduce scheduler noise while remaining fast.
$data = str_repeat('0123456789abcdef', 262144); // 4 MiB
$repeat = 8;

$blake3Median = median_seconds(function () use ($data, $repeat) {
    for ($i = 0; $i < $repeat; $i++) {
        blake3($data);
    }
});
$sha256Median = median_seconds(function () use ($data, $repeat) {
    for ($i = 0; $i < $repeat; $i++) {
        hash('sha256', $data);
    }
});

// BLAKE3 should not collapse to a fraction of PHP's SHA-256 throughput.
$ratio = $sha256Median / max($blake3Median, 1e-12);
expect($ratio >= 0.25, sprintf('BLAKE3 throughput ratio vs SHA-256 is %.2f (< 0.25)', $ratio));

$start = hrtime(true);
$raw = blake3('abc', 1024 * 1024, null, true);
$elapsed = (hrtime(true) - $start) / 1e9;
expect(strlen($raw) === 1048576, '1 MiB XOF size');
expect(hash('sha256', $raw) === '25dc8a171cd106cd96fc9ff1821a76d3f4e937fac596ba6bcb4657e92e9aaa38', '1 MiB XOF reference digest');
expect($elapsed <= 5.0, sprintf('1 MiB XOF took %.3fs (> 5s)', $elapsed));

if ($failures) {
    echo "FAILURES:\n", implode("\n", $failures), "\n";
} else {
    echo "Performance smoke checks passed\n";
}
?>
--EXPECT--
Performance smoke checks passed
