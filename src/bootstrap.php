<?php
/**
 * Bootstraps configuration, language, the ephemeris wrapper, mPDF and the
 * variables shared with the HTML templates. Included by src/generate.php.
 */

use Mpdf\Mpdf;

$projectRoot   = dirname(__DIR__);
$config = require $projectRoot . '/config/config.php';

if ($config['debug']) {
    error_reporting(E_ALL);
    ini_set('display_errors', '1');
    ini_set('display_startup_errors', '1');
} else {
    error_reporting(E_ALL & ~E_DEPRECATED);
    ini_set('display_errors', '0');
    ini_set('log_errors', '1');
}
require $projectRoot . '/vendor/autoload.php';
require_once $projectRoot . '/src/I18n.php';
require_once $projectRoot . '/src/Ephemeris.php';
require_once $projectRoot . '/src/functions.php';

// ---- Language ----
I18n::init($projectRoot . '/lang', $config['lang']);
// Heredoc templates cannot call functions directly, so they use {$translate('key')}.
$translate = static fn(string $key, array $params = []): string => t($key, $params);

// Image paths in the HTML templates ("images/xx.png") are relative to assets/.
chdir($projectRoot . '/assets');

$mpdfDefaults  = (new \Mpdf\Config\ConfigVariables())->getDefaults();
$defaultFontDirs = $mpdfDefaults['fontDir'];
$defaultFontData = (new \Mpdf\Config\FontVariables())->getDefaults()['fontdata'];

$mpdf = new Mpdf([
    'mode' => I18n::meta('mpdf_mode', 'utf-8'),
    'directionality' => I18n::meta('direction', 'ltr'),
    'format' => 'A4-L',
    'orientation' => 'L',
    'margin_top' => 20,
    'margin_bottom' => 20,
    'margin_left' => 15,
    'margin_right' => 15,
    'tempDir' => $projectRoot . '/output/tmp',
    'fontDir' => array_merge($defaultFontDirs, [$projectRoot . '/assets/fonts']),
    'fontdata' => $defaultFontData + [ // lowercase letters only in font key
        'widget' => ['R' => 'Widget-Bold.ttf'],
    ],
    'default_font' => I18n::meta('font', 'freeserif'),
]);

// ---- Calendar parameters (see config/config.php / .env) ----
$calendarYear      = $config['year'];
$monthKeys         = buildMonthKeys($calendarYear);   // "mm.yyyy" keys of the year data
$observerLatitude  = formatCoordinate($config['latitude'], true);    // e.g. "11.01° N"
$observerLongitude = formatCoordinate($config['longitude'], false);  // e.g. "76.96° E"

// Place name for the usage text: configured / entered name, else the language's name for the
// default place, else only the coordinates are printed.
$isDefaultLocation = abs($config['latitude'] - $config['default_location']['latitude']) < 0.001
    && abs($config['longitude'] - $config['default_location']['longitude']) < 0.001;
$placeName = trim($config['place']);
if ($placeName === '' && $isDefaultLocation) {
    $placeName = t('place.default');
} else {
    $placeName = htmlspecialchars($placeName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}
$locationTextKey = $placeName !== '' ? 'usage.location' : 'usage.location_coordinates';

// ---- Swiss Ephemeris (swetest) ----
$ephemeris = new Ephemeris(
    $config['swetest_dir'],
    $config['ephe_path'],
    $config['latitude'],
    $config['longitude'],
    $config['timezone']
);
putenv('PATH=' . rtrim($config['swetest_dir'], '/\\') . PATH_SEPARATOR . getenv('PATH'));

// ---- Zodiac signs: sign number => [letter in the "widget" symbol font, translated name] ----
$zodiacSigns = [];
foreach (str_split('abcdefghijkl') as $index => $symbolLetter) {
    $signNumber = sprintf('%02d', $index + 1);
    $zodiacSigns[$signNumber] = [$symbolLetter, t('zodiac.' . $signNumber)];
}
