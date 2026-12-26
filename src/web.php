<?php
/**
 * Helpers for the web form (public/index.php): input validation and error responses.
 */

/** Allowed range of the calendar year (the bundled ephemeris files cover far more). */
const WEB_MIN_YEAR = 1900;
const WEB_MAX_YEAR = 2100;

/** Longest place name accepted from the form, in characters. */
const WEB_MAX_PLACE_LENGTH = 80;

/**
 * Cleans a user-entered place name: no HTML, no control characters, single spaces, limited length.
 * (It is HTML-escaped later, when it is placed into the PDF markup.)
 */
function sanitizePlaceName(string $place): string
{
    $place = strip_tags($place);
    $place = preg_replace('/[\p{Cc}\p{Cf}]+/u', ' ', $place) ?? '';
    $place = trim(preg_replace('/\s+/u', ' ', $place) ?? '');
    return mb_substr($place, 0, WEB_MAX_PLACE_LENGTH);
}

/**
 * Reads a decimal number from form input.
 *
 * @return float|null Null if the value is missing or not a number.
 */
function parseDecimal(mixed $value): ?float
{
    if (!is_string($value) && !is_int($value) && !is_float($value)) {
        return null;
    }
    $number = filter_var(trim((string) $value), FILTER_VALIDATE_FLOAT);
    return $number === false ? null : (float) $number;
}

/**
 * Validates the submitted form.
 *
 * @param array<string,mixed>  $input         Usually $_POST.
 * @param list<string>         $languageCodes Codes of the available language files.
 * @return array{0:array{year:int,lang:string,latitude:float,longitude:float,timezone:float,place:string},1:list<string>}
 *         [validated values, error messages]; the values are only complete when there are no errors.
 */
function validateDownloadRequest(array $input, array $languageCodes): array
{
    $errors = [];
    $values = ['year' => 0, 'lang' => '', 'latitude' => 0.0, 'longitude' => 0.0, 'timezone' => 0.0, 'place' => ''];

    $year = parseDecimal($input['year'] ?? null);
    if ($year === null || $year != (int) $year || $year < WEB_MIN_YEAR || $year > WEB_MAX_YEAR) {
        $errors[] = 'Year must be a whole number between ' . WEB_MIN_YEAR . ' and ' . WEB_MAX_YEAR . '.';
    } else {
        $values['year'] = (int) $year;
    }

    $lang = $input['lang'] ?? null;
    if (!is_string($lang) || !in_array($lang, $languageCodes, true)) {
        $errors[] = 'Please choose one of the available languages.';
    } else {
        $values['lang'] = $lang;
    }

    // Coordinates are rounded to 2 decimals (about 1 km): enough for the calendar, and it keeps
    // the number of cache files small.
    $ranges = [
        'latitude'  => ['Latitude', -90.0, 90.0],
        'longitude' => ['Longitude', -180.0, 180.0],
        'timezone'  => ['Time zone (UTC offset in hours)', -12.0, 14.0],
    ];
    foreach ($ranges as $field => [$label, $min, $max]) {
        $number = parseDecimal($input[$field] ?? null);
        if ($number === null || $number < $min || $number > $max) {
            $errors[] = "$label must be a number between $min and $max.";
        } else {
            $values[$field] = round($number, 2);
        }
    }

    $values['place'] = sanitizePlaceName(is_string($input['place'] ?? null) ? $input['place'] : '');
    return [$values, $errors];
}

/**
 * Sends an error response and stops. Scripts (fetch) get JSON, plain form posts get a small page.
 *
 * @param list<string> $messages Messages for the user.
 */
function respondWithError(int $statusCode, array $messages): never
{
    http_response_code($statusCode);
    $wantsJson = str_contains($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json');
    if ($wantsJson) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['errors' => $messages], JSON_UNESCAPED_UNICODE);
    } else {
        header('Content-Type: text/html; charset=utf-8');
        echo '<!doctype html><meta charset="utf-8"><title>Error</title><h1>Could not create the calendar</h1><ul>';
        foreach ($messages as $message) {
            echo '<li>' . htmlspecialchars($message, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8') . '</li>';
        }
        echo '</ul><p><a href="javascript:history.back()">Back</a></p>';
    }
    exit;
}
