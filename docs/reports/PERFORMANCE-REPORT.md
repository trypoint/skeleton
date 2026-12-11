# Lightweight verification

Measured on Windows PHP 8.5.10 with production vendor. Point Skeleton has five direct PHP packages and 31 runtime packages in its Composer lock. Vendor occupies 3,589,670 bytes. The two Slim reference manifests each resolved 16 runtime packages. Official Slim vendor occupied 1,487,130 bytes and Odan's occupied 1,426,686 bytes.

| Harness | Autoload ms | Bootstrap ms | Peak PHP bytes | HTML median ms | JSON median ms | SQLite health median ms |
|---|---:|---:|---:|---:|---:|---:|
| Skeleton | 476.90 | 533.68 | 2,304,304 | 10.160 | 0.733 | 1.030 |
| Bare Point 0.1.0 | 41.37 | 74.65 | 2,248,272 | 8.534 | 0.087 | 0.135 |
| Official Slim dependency set | 57.53 | 58.33 | 2,059,912 | 6.434 | 0.059 | 0.074 |
| Odan Slim dependency set | 39.32 | 60.84 | 2,055,072 | 5.228 | 0.041 | 0.037 |

The harness dispatches 200 measured requests per route in-process. All modes render the same PHP View template, serialize the same JSON response and run the same SQLite health query. Bare Point and Slim use matched synthetic handlers. Skeleton additionally runs its real security middleware and rate-limit writes. The Slim runs use the resolved reference dependency sets with the common workload, so these numbers do not characterize the reference apps or their middleware. The older PHP-DI in the official reference emits PHP 8.5 deprecations. Cold start samples are sensitive to disk and concurrent workload and do not support a stable startup ranking.

A separate loopback HTTP run of the extracted hosting archive made 20 requests per route. Median and observed p95 were 26.67 and 48.54 ms for HTML, 32.01 and 59.62 ms for JSON, and 35.80 and 76.36 ms for SQLite health. HTTP measurements include client connection, dispatch and rate limiting.

Reproduce with php tools/benchmark.php and tools/verify-hosting.py --benchmark. Normal application requests do not construct installer services.
