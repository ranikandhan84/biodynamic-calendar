#!/usr/bin/env php
<?php
/**
 * Verifies every lang/*.php file against the reference lang/en.php:
 *   - missing keys, unknown (extra) keys
 *   - {placeholders} that differ from the reference
 *   - required meta fields
 * Exit code 1 if any problem is found (used in CI).
 */
require dirname(__DIR__) . '/src/I18n.php';

$dir = dirname(__DIR__) . '/lang';
$ref = I18n::load($dir, 'en')['messages'];
$placeholders = static function (string $s): array {
    preg_match_all('/\{(\w+)\}/', $s, $m);
    sort($m[1]);
    return $m[1];
};

$problems = 0;
foreach (array_keys(I18n::available($dir)) as $code) {
    $lang = I18n::load($dir, $code);
    $msgs = $lang['messages'];
    $report = [];
    foreach (['name', 'mpdf_mode', 'font', 'direction'] as $f) {
        if (empty($lang['meta'][$f])) {
            $report[] = "meta.$f is missing";
        }
    }
    foreach (array_diff_key($ref, $msgs) as $k => $_) {
        $report[] = "missing key: $k";
    }
    foreach (array_diff_key($msgs, $ref) as $k => $_) {
        $report[] = "unknown key (not in en.php): $k";
    }
    foreach ($msgs as $k => $v) {
        if (isset($ref[$k])) {
            // {daypart} / {ampm} are offered to every translation but may be left out.
            $optional = ['daypart', 'ampm'];
            $missing  = array_diff($placeholders($ref[$k]), $placeholders($v), $optional);
            $unknown  = array_diff($placeholders($v), $placeholders($ref[$k]), $optional);
            if ($missing || $unknown) {
                $report[] = "placeholder mismatch in $k (expected {" . implode('}, {', $placeholders($ref[$k])) . '})';
            }
        }
        if (trim((string) $v) === '') {
            $report[] = "empty value: $k";
        }
    }
    echo $code . ': ' . ($report ? count($report) . " problem(s)\n  - " . implode("\n  - ", $report) : 'OK') . "\n";
    $problems += count($report);
}
exit($problems ? 1 : 0);
