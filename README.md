PHP BLAKE3 Extension
============================

BLAKE3 is an improved and faster version of BLAKE2.

This extension uses the official BLAKE3 C implementation. It is single-threaded,
but still faster than SHA256 or SHA512 in the historical benchmarks below.

The vendored BLAKE3 C sources are from upstream BLAKE3 1.8.9 plus commit
`5598db5`.

Supported PHP versions: 8.3, 8.4, 8.5 and 8.6 (latest stable patch release of each minor).

Installation (manual)
---------------------
Clone the repository and compile it:
```sh
$ git clone https://github.com/cypherbits/php-blake3.git
$ cd php-blake3
$ phpize
$ ./configure --enable-blake3
$ make && sudo make install
```

Enable the extension by adding the following line to your php.ini file:

```sh
extension=blake3.so
```

You may need to restart your web server to load the extension.

On Windows, build the extension with the PHP SDK (`phpize`, `configure --enable-blake3`, `nmake`). Windows x64 builds use the BLAKE3 SIMD assembly paths (SSE2, SSE4.1, AVX2 and AVX-512 with runtime CPU dispatch). Other Windows architectures, or builds where `ML64` is unavailable, fall back to the portable C implementation.

Prebuilt Windows DLLs for PHP 8.3-8.6 (x64, NTS) are published on the GitHub Releases page as `blake3-windows-php<version>-nts-x64.zip`. Extract `php_blake3.dll` into PHP's `ext` directory and add `extension=blake3` to `php.ini`.


### PHP hash extension integration

The extension registers `blake3` with PHP's `hash` extension, so the standard incremental API works with unknown input sizes and streams:

```php
$ctx = hash_init('blake3');
while (($chunk = fread($fp, 8192)) !== false && $chunk !== '') {
    hash_update($ctx, $chunk);
}
echo hash_final($ctx);
```

`hash('blake3', $data)`, `hash_file('blake3', $path)`, `hash_copy($ctx)`, `hash_update_stream($ctx, $stream)` and `hash_update_file($ctx, $path)` are also available.

Limitations of the `hash` extension integration:

- The digest size is fixed at 32 bytes. Use `blake3($data, $outputSize)` for extended output (XOF).
- `hash_hmac('blake3', ...)` and the `HASH_HMAC` flag compute HMAC-BLAKE3, not BLAKE3's native keyed mode. Use `blake3($data, 32, $key)` for keyed BLAKE3.
- `HashContext` serialization is not supported for BLAKE3.

Usage
----

**Global constants:**

`BLAKE3_OUT_LEN: 32`

**Functions:**

```php
string blake3 ( string $str [, int $outputSize = 32, ?string $key = null, bool $rawOutput = false ] )
```

* `$str`: The string to hash
* `$outputSize`: The length of the output hash in bytes (must be >= 1). BLAKE3 supports extendable output so larger values are allowed; the default is 32 bytes. Throws `ValueError` if it is less than 1 or too large to fit in a PHP string. The whole output is allocated in memory (twice the output size for hex output).
* `$key`: Optional raw key. When provided, it turns the output into a keyed hash using the specified key. It MUST be exactly 32 bytes long; otherwise a `ValueError` is thrown. Passing `null` or omitting it produces an unkeyed hash; an empty string is not a valid key.
* `$rawOutput`: If set to true, then the hash is returned in raw binary format
* Return value: A hex string (or raw binary string when `$rawOutput` is true) containing the BLAKE3 hash of the input string. Default output size: 32 bytes.

```php
string|false blake3_file ( string $filename [, bool $rawOutput = false ] )
```

* `$filename`: The filename of the file to hash
* `$rawOutput`: If set to true, then the hash is returned in raw binary format
* Return value: A hex string (or raw binary string when `$rawOutput` is true) containing the BLAKE3 hash of the input file, or `false` if the file cannot be opened or read.

Examples
--------
```php
echo blake3('');
```

af1349b9f5f9a1a6a0404dea36dcc9499bcb25c9adc112b7cc9a93cae41f3262

```php
echo blake3('Hello world', 20);
```

e7e6fb7d2869d109b62cdb1227208d4016cdaa0a

```php
echo blake3('Hello world', 32, 'cae8954e7b3415ea18303db548e15207');
```

75672fafd13480d2325914f0665795eceecad4e668d9ea2a87c40e71232a7d3a

```php
try {
    blake3('Hello world', 0);
} catch (ValueError $e) {
    echo $e->getMessage(), "\n";
}
```

blake3(): Argument #2 ($outputSize) must be greater than 0

Benchmarks
--------
The benchmark scripts and results below are historical (PHP 7.4 and PHP 8.0).
```php
<?php

$start = microtime(true);

for ($i=0; $i<1000; $i++){
    $str = md5("hello");
}

$end = microtime(true);

printf("Function call %s took %.5f seconds\n", "md5", $end - $start);

$start = microtime(true);

for ($i=0; $i<1000; $i++){
    $str = sha1("hello");
}

$end = microtime(true);

printf("Function call %s took %.5f seconds\n", "sha1", $end - $start);

$start = microtime(true);

for ($i=0; $i<1000; $i++){
    $str = hash("sha256", "hello");
}

$end = microtime(true);

printf("Function call %s took %.5f seconds\n", "sha256", $end - $start);


$start = microtime(true);

for ($i=0; $i<1000; $i++){
    $str = hash("sha512", "hello");
}

$end = microtime(true);

printf("Function call %s took %.5f seconds\n", "sha512", $end - $start);


$start = microtime(true);

for ($i=0; $i<1000; $i++){
    $str = blake3("hello");
}

$end = microtime(true);

printf("Function call %s took %.5f seconds\n", "blake3", $end - $start);
```

**Results PHP 7.4**

As fast as SHA1 but safer.

```php
Function call md5 took 0.00022 seconds
Function call sha1 took 0.00030 seconds
Function call sha256 took 0.00070 seconds
Function call sha512 took 0.00093 seconds
Function call blake3 took 0.00030 seconds
```

**Results PHP 8.0**

As fast as SHA1 but safer.

```php
Function call md5 took 0.00018 seconds
Function call sha1 took 0.00028 seconds
Function call sha256 took 0.00059 seconds
Function call sha512 took 0.00076 seconds
Function call blake3 took 0.00028 seconds
```

**Results PHP 8.0 for a random 4MB file (loop of 100 iterations)**

On file hashing Blake3 wins even over SHA1!

```php
Function call sha512 took 1.69619 seconds
Function call sha256 took 2.51510 seconds
Function call blake3 took 0.60553 seconds
Function call sha1 took 1.03434 seconds
```

More Info
---------
https://github.com/BLAKE3-team/BLAKE3

Licensing
---------
The PHP extension glue is licensed under the MIT License (see `LICENSE`).
The vendored BLAKE3 C sources retain their upstream licensing: CC0 1.0
Universal (`LICENSE_CC0`), Apache License 2.0 (`LICENSE_A2`), and Apache
License 2.0 with LLVM exceptions (`LICENSE_A2LLVM`).

Donate
------

Bitcoin: `bc1q9s3rzpva228m8lux2mkmter67u9gm5j0jxjezj`

Monero: `4BCveGZaPM7FejGkhFyHgtjVXZw52RrYxKs7znZdmnWLfB3xDKAW6SkYZPpNhqBvJA8crE8Tug8y7hx8U9KAmq83PwLtVLe`

Packagist & PIE Installation
----------------------------

This extension ships with a `composer.json` compatible with PIE. Once the repository is published on Packagist (for example as `cypherbits/php-blake3` and tagged, e.g. `v2026.12.23.1`), you can install it with PIE:

```sh
pie install cypherbits/php-blake3 --enable-blake3
```

PIE will perform the usual non-Windows extension build steps:

1. `phpize`
2. `./configure --enable-blake3`
3. `make`
4. `make install`
5. Enable the extension via an INI file (for example `extension=blake3`).

You can still install it manually without PIE using the steps in the "Installation (manual)" section above.

Publishing to Packagist
-----------------------
1. Create a tag, for example: `git tag v2026.12.23.1 && git push --tags`.
2. Go to https://packagist.org/packages/submit and submit `https://github.com/cypherbits/php-blake3`.
3. Optionally configure auto-updates for GitHub so new tags are picked up automatically.
4. Test in a clean project using PIE: `pie install cypherbits/php-blake3 --enable-blake3`.