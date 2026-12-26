<?php
/**
 * Web entry point.
 *   GET   shows the form (place search, coordinates, language, year)
 *   POST  validates the form, generates the calendar and sends the PDF as a download
 */
$projectRoot = dirname(__DIR__);
require_once $projectRoot . '/src/I18n.php';
require_once $projectRoot . '/src/web.php';

$config    = require $projectRoot . '/config/config.php';
$languages = I18n::available($projectRoot . '/lang');            // code => language name

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    [$values, $errors] = validateDownloadRequest($_POST, array_keys($languages));
    if ($errors !== []) {
        respondWithError(422, $errors);
    }

    // The generator reads its settings from $_ENV (see config/config.php).
    $_ENV['CAL_YEAR']      = (string) $values['year'];
    $_ENV['CAL_LANG']      = $values['lang'];
    $_ENV['CAL_LATITUDE']  = (string) $values['latitude'];
    $_ENV['CAL_LONGITUDE'] = (string) $values['longitude'];
    $_ENV['CAL_TIMEZONE']  = (string) $values['timezone'];
    $_ENV['CAL_PLACE']     = $values['place'];
    $_ENV['CAL_REFRESH']   = 'false';

    @set_time_limit(300);                                         // a new place needs ~100 swetest calls
    if ((int) ini_get('memory_limit') !== -1 && (int) ini_get('memory_limit') < 512) {
        ini_set('memory_limit', '512M');
    }

    try {
        $mpdf = require $projectRoot . '/src/generate.php';
    } catch (Throwable $error) {
        error_log('[calendar] ' . $error->getMessage());
        respondWithError(500, [
            $config['debug']
                ? $error->getMessage()
                : 'The calendar could not be calculated. Please check the server log (swetest paths in .env?).',
        ]);
    }

    $mpdf->Output(
        sprintf('biodynamic-calendar-%d-%s.pdf', $values['year'], $values['lang']),
        \Mpdf\Output\Destination::DOWNLOAD
    );
    exit;
}

// ---- GET: the form ----
$defaultPlace = $config['place'];
if ($defaultPlace === '') {
    $defaultPlace = I18n::load($projectRoot . '/lang', 'en')['messages']['place.default'] ?? '';
}
$form = [
    'year'      => $config['year'],
    'lang'      => isset($languages[$config['lang']]) ? $config['lang'] : array_key_first($languages),
    'latitude'  => $config['latitude'],
    'longitude' => $config['longitude'],
    'timezone'  => $config['timezone'],
    'place'     => $defaultPlace,
    'minYear'   => WEB_MIN_YEAR,
    'maxYear'   => WEB_MAX_YEAR,
];
require $projectRoot . '/templates/form.php';
