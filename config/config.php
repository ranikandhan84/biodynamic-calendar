<?php
/**
 * Runtime configuration.
 *
 * Every value can be set (highest priority first) by
 *   1. the caller through $_ENV  - bin/generate.php options and the web form do this,
 *   2. a real environment variable,
 *   3. the .env file in the project root (KEY=VALUE per line, '#' starts a comment),
 *   4. the default below.
 *
 * @return array{
 *   year:int, timezone:float, latitude:float, longitude:float, place:string,
 *   swetest_dir:string, ephe_path:string, lang:string, refresh:bool, debug:bool,
 *   default_location:array{latitude:float,longitude:float,timezone:float}
 * }
 */
return (static function (): array {
    $projectRoot = dirname(__DIR__);

    // Parse .env (kept separate from $_ENV so that callers' overrides stay distinguishable).
    $fileValues = [];
    $envFile = $projectRoot . '/.env';
    if (is_file($envFile)) {
        foreach (file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES) as $line) {
            $line = trim($line);
            if ($line === '' || $line[0] === '#' || !str_contains($line, '=')) {
                continue;
            }
            [$name, $value] = array_map('trim', explode('=', $line, 2));
            $fileValues[$name] = trim($value, "\"'");
        }
    }

    // Value from the real environment or .env; an empty value counts as "not set".
    $configured = static function (string $name, $default) use ($fileValues) {
        foreach ([getenv($name), $fileValues[$name] ?? null] as $value) {
            if ($value !== false && $value !== null && $value !== '') {
                return $value;
            }
        }
        return $default;
    };
    // Same, but a caller's override in $_ENV wins (even when empty or "0").
    $setting = static fn(string $name, $default) => array_key_exists($name, $_ENV)
        ? $_ENV[$name]
        : $configured($name, $default);

    return [
        'year'        => (int) $setting('CAL_YEAR', 2027),
        'timezone'    => (float) $setting('CAL_TIMEZONE', 5.5),     // hours from UTC (fixed all year)
        'latitude'    => (float) $setting('CAL_LATITUDE', 11.01),   // degrees, north positive
        'longitude'   => (float) $setting('CAL_LONGITUDE', 76.96),  // degrees, east positive
        'place'       => (string) $setting('CAL_PLACE', ''),        // name printed in the calendar
        'swetest_dir' => (string) $setting('SWETEST_DIR', $projectRoot . '/vendor-bin/swisseph'), // folder with the swetest binary
        'ephe_path'   => (string) $setting('SWEPH_EPHE_PATH', $projectRoot . '/vendor-bin/swisseph/ephe'), // *.se1 files
        'lang'        => (string) $setting('CAL_LANG', 'ta'),       // file name in lang/ (ta, en, ...)
        'refresh'     => filter_var($setting('CAL_REFRESH', 'false'), FILTER_VALIDATE_BOOLEAN), // ignore the cache
        'debug'       => filter_var($setting('APP_DEBUG', 'false'), FILTER_VALIDATE_BOOLEAN),
        // Location of the cache file "<year>.json" (see getYearCacheFile()); ignores caller overrides.
        'default_location' => [
            'latitude'  => (float) $configured('CAL_LATITUDE', 11.01),
            'longitude' => (float) $configured('CAL_LONGITUDE', 76.96),
            'timezone'  => (float) $configured('CAL_TIMEZONE', 5.5),
        ],
    ];
})();
