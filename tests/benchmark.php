<?php
/**
 * Microbenchmark for php-blake3.
 *
 * Usage:
 *   php -d extension=blake3 tests/benchmark.php [--json] [--iterations=N]
 *
 * Use --json to capture baseline and candidate results, then compare them with:
 *   php tests/benchmark_compare.php baseline.json candidate.json [max-regression-percent]
 */

$options = getopt('', ['json', 'iterations::']);
$emitJson = isset($options['json']);
$iterations = isset($options['iterations']) ? max(1, (int) $options['iterations']) : 5;

if (!extension_loaded('blake3')) {
    fwrite(STDERR, "The blake3 extension is not loaded.\n");
    exit(1);
}

function measure_metric($name, callable $fn, $bytes, $iterations) {
    $fn(); // warmup
    $times = [];
    for ($i = 0; $i < $iterations; $i++) {
        $start = hrtime(true);
        $fn();
        $times[] = (hrtime(true) - $start) / 1e9;
    }
    sort($times);
    $median = $times[intdiv(count($times), 2)];
    $min = $times[0];
    $mib = $bytes / 1048576;

    return [
        'bytes' => $bytes,
        'iterations' => $iterations,
        'median_seconds' => $median,
        'min_seconds' => $min,
        'median_mib_per_s' => $mib / max($median, 1e-12),
        'min_mib_per_s' => $mib / max($min, 1e-12),
    ];
}

$data = str_repeat('0123456789abcdef', 1024 * 1024); // 16 MiB
$key = hex2bin('000102030405060708090a0b0c0d0e0f101112131415161718191a1b1c1d1e1f');
$chunk = substr($data, 0, 8192);
$chunks = intdiv(strlen($data), strlen($chunk));
$tempFile = tempnam(sys_get_temp_dir(), 'blake3_bench_');
file_put_contents($tempFile, $data);

$metrics = [];
try {
    $metrics['blake3_16mib'] = measure_metric('blake3_16mib', function () use ($data) {
        blake3($data);
    }, strlen($data), $iterations);

    $metrics['blake3_keyed_16mib'] = measure_metric('blake3_keyed_16mib', function () use ($data, $key) {
        blake3($data, 32, $key);
    }, strlen($data), $iterations);

    $metrics['blake3_stream_16mib_8kib'] = measure_metric('blake3_stream_16mib_8kib', function () use ($chunk, $chunks) {
        $ctx = hash_init('blake3');
        for ($i = 0; $i < $chunks; $i++) {
            hash_update($ctx, $chunk);
        }
        hash_final($ctx);
    }, strlen($data), $iterations);

    $metrics['blake3_file_16mib'] = measure_metric('blake3_file_16mib', function () use ($tempFile) {
        blake3_file($tempFile);
    }, strlen($data), $iterations);

    $xofSize = 4 * 1024 * 1024;
    $metrics['blake3_xof_4mib'] = measure_metric('blake3_xof_4mib', function () use ($xofSize) {
        blake3('abc', $xofSize, null, true);
    }, $xofSize, $iterations);
} finally {
    @unlink($tempFile);
}

$result = [
    'php_version' => PHP_VERSION,
    'php_sapi' => PHP_SAPI,
    'zts' => (bool) PHP_ZTS,
    'metrics' => $metrics,
];

if ($emitJson) {
    echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES), "\n";
    exit(0);
}

printf("PHP %s (%s%s)\n", PHP_VERSION, PHP_SAPI, PHP_ZTS ? ', ZTS' : ', NTS');
printf("%-28s %12s %12s %14s\n", 'metric', 'median (ms)', 'min (ms)', 'median MiB/s');
foreach ($metrics as $name => $metric) {
    printf(
        "%-28s %12.3f %12.3f %14.1f\n",
        $name,
        $metric['median_seconds'] * 1000,
        $metric['min_seconds'] * 1000,
        $metric['median_mib_per_s']
    );
}
