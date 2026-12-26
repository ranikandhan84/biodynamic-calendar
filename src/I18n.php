<?php
/**
 * Tiny translation helper.
 *
 * Language files live in lang/<code>.php and return:
 *   ['meta' => [...], 'messages' => ['dotted.key' => 'text with {placeholders}']]
 *
 * Lookup order: selected language -> English -> the key itself (logged).
 */
final class I18n
{
    public const FALLBACK = 'en';

    private static string $dir = '';
    private static string $code = self::FALLBACK;
    private static array $meta = [];
    private static array $messages = [];
    private static array $fallback = [];

    /** A language code is a file name, so keep it strict (no path traversal). */
    public static function isValidCode(string $code): bool
    {
        return (bool) preg_match('/^[a-z]{2,3}(-[A-Za-z0-9]{2,8})*$/', $code);
    }

    /** @return array<string,string> code => native language name */
    public static function available(string $dir): array
    {
        $list = [];
        foreach (glob(rtrim($dir, '/\\') . '/*.php') ?: [] as $file) {
            $code = basename($file, '.php');
            if (self::isValidCode($code)) {
                $data = require $file;
                $list[$code] = $data['meta']['name'] ?? $code;
            }
        }
        ksort($list);
        return $list;
    }

    public static function load(string $dir, string $code): array
    {
        $file = rtrim($dir, '/\\') . '/' . $code . '.php';
        if (!self::isValidCode($code) || !is_file($file)) {
            throw new InvalidArgumentException(
                "Unknown language '$code'. Available: " . implode(', ', array_keys(self::available($dir)))
            );
        }
        $data = require $file;
        return ['meta' => $data['meta'] ?? [], 'messages' => $data['messages'] ?? []];
    }

    public static function init(string $dir, string $code): void
    {
        self::$dir      = $dir;
        self::$fallback = self::load($dir, self::FALLBACK)['messages'];
        $lang           = self::load($dir, $code);
        self::$code     = $code;
        self::$meta     = $lang['meta'];
        self::$messages = $lang['messages'];
    }

    public static function code(): string
    {
        return self::$code;
    }

    public static function meta(string $key, $default = null)
    {
        return self::$meta[$key] ?? $default;
    }

    public static function get(string $key, array $params = []): string
    {
        $text = self::$messages[$key] ?? self::$fallback[$key] ?? null;
        if ($text === null) {
            error_log("[i18n] missing message key '$key'");
            return $key;
        }
        if ($params) {
            $map = [];
            foreach ($params as $name => $value) {
                $map['{' . $name . '}'] = (string) $value;
            }
            $text = strtr($text, $map);
        }
        return $text;
    }
}

/** Translate a message key. Placeholders: t('x', ['year' => 2027]) replaces {year}. */
function t(string $key, array $params = []): string
{
    return I18n::get($key, $params);
}
