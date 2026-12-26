#!/usr/bin/env php
<?php
/**
 * Command line generator.
 *
 *   php bin/generate.php [year] [--lang=xx] [--lat=N --lon=N --tz=N [--place="Name"]] [--refresh]
 *   php bin/generate.php --list-langs
 *
 *   year        calendar year (default: CAL_YEAR from .env)
 *   --lang=xx   language file in lang/ (default: CAL_LANG from .env)
 *   --lat/--lon observer latitude / longitude in degrees (north and east positive)
 *   --tz=N      UTC offset in hours, e.g. 5.5 (fixed for the whole year)
 *   --place=... place name printed in the calendar
 *   --refresh   ignore data/cache/<year>.json and recalculate with swetest
 *
 * Writes output/biodynamic-calendar-<year>-<lang>.pdf
 */
$projectRoot = dirname(__DIR__);

foreach (array_slice($argv, 1) as $argument) {
    if ($argument === '--list-langs') {
        require $projectRoot . '/src/I18n.php';
        foreach (I18n::available($projectRoot . '/lang') as $code => $name) {
            fwrite(STDOUT, str_pad($code, 8) . $name . "\n");
        }
        exit(0);
    } elseif ($argument === '--refresh') {
        $_ENV['CAL_REFRESH'] = 'true';
    } elseif (str_starts_with($argument, '--lang=')) {
        $_ENV['CAL_LANG'] = substr($argument, 7);
    } elseif (preg_match('/^--(lat|lon|tz|place)=(.*)$/s', $argument, $match)) {
        $keys = ['lat' => 'CAL_LATITUDE', 'lon' => 'CAL_LONGITUDE', 'tz' => 'CAL_TIMEZONE', 'place' => 'CAL_PLACE'];
        $_ENV[$keys[$match[1]]] = $match[2];
    } elseif (ctype_digit($argument)) {
        $_ENV['CAL_YEAR'] = $argument;
    } else {
        fwrite(STDERR, "Unknown argument '$argument'.\nUsage: php bin/generate.php [year] [--lang=xx] [--lat=N --lon=N --tz=N] [--place=NAME] [--refresh] | --list-langs\n");
        exit(2);
    }
}

try {
    $mpdf = require $projectRoot . '/src/generate.php';
} catch (InvalidArgumentException | RuntimeException $error) {
    fwrite(STDERR, 'ERROR: ' . $error->getMessage() . "\n");
    exit(1);
}

$outputFile = sprintf('%s/output/biodynamic-calendar-%d-%s.pdf', $projectRoot, $config['year'], $config['lang']);
$mpdf->Output($outputFile, \Mpdf\Output\Destination::FILE);
fwrite(STDOUT, "Saved $outputFile\n");
