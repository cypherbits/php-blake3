<?php
/**
 * Compare two tests/benchmark.php --json outputs.
 *
 * Usage:
 *   php tests/benchmark_compare.php baseline.json candidate.json [max-regression-percent]
 *
 * Exits non-zero when any metric's median throughput drops by more than the
 * allowed percentage (default: 10%).
 */

if ($argc < 3) {
    fwrite(STDERR, "Usage: php tests/benchmark_compare.php <baseline.json> <candidate.json> [max-regression-percent]\n");
    exit(2);
}

$maxRegression = $argc >= 4 ? (float) $argv[3] : 10.0;
$baselineJson = @file_get_contents($argv[1]);
$candidateJson = @file_get_contents($argv[2]);

if ($baselineJson === false || $candidateJson === false) {
    fwrite(STDERR, "Unable to read benchmark files.\n");
    exit(2);
}

$baseline = json_decode($baselineJson, true);
$candidate = json_decode($candidateJson, true);

if (!isset($baseline['metrics'], $candidate['metrics']) || !is_array($baseline['metrics']) || !is_array($candidate['metrics'])) {
    fwrite(STDERR, "Invalid benchmark JSON.\n");
    exit(2);
}

$failed = false;
foreach ($baseline['metrics'] as $name => $baseMetric) {
    if (!isset($candidate['metrics'][$name])) {
        printf("%-28s MISSING in candidate\n", $name);
        $failed = true;
        continue;
    }

    $candidateMetric = $candidate['metrics'][$name];
    $baseRate = (float) $baseMetric['median_mib_per_s'];
    $candidateRate = (float) $candidateMetric['median_mib_per_s'];
    $changePercent = $baseRate > 0 ? (($candidateRate - $baseRate) / $baseRate) * 100 : 0.0;

    $status = $changePercent < -$maxRegression ? 'REGRESSION' : 'ok';
    if ($status === 'REGRESSION') {
        $failed = true;
    }

    printf(
        "%-28s baseline=%9.1f MiB/s candidate=%9.1f MiB/s change=%+7.1f%% %s\n",
        $name,
        $baseRate,
        $candidateRate,
        $changePercent,
        $status
    );
}

exit($failed ? 1 : 0);
