# Adding a new language

All text shown in the PDF lives in `lang/<code>.php`. No PHP code changes are needed to add a language.

## Steps

1. **Copy the reference file** (English is always complete):
   ```bash
   cp lang/en.php lang/hi.php        # use an ISO 639-1 code: hi, fr, pt-BR, ...
   ```
2. **Edit `meta`** in the new file:

   | Key | Meaning |
   |---|---|
   | `name` | Language name written in that language (shown by `--list-langs`) |
   | `name_en` | Language name in English |
   | `mpdf_mode` | mPDF language-COUNTRY code, e.g. `hi-IN`, `fr-FR` (`utf-8` also works) |
   | `font` | Default font; it must contain the language's glyphs. `freeserif` (bundled with mPDF) covers Latin, Tamil, Devanagari, Bengali, Malayalam and more |
   | `direction` | `ltr` or `rtl` |
3. **Translate the values** in `messages` - never the keys.
   - Keep `{placeholders}` (`{year}`, `{lat}`, `{lon}`, `{month}`) exactly as they are; you may move them within the sentence.
   - Values may contain simple HTML such as `<br/>`. Use `&amp;` for `&`.
   - Escape a single quote inside a value as `\'`.
   - `term.*` keys are shared by the summary table, the day cells and the chart labels.
   - Names of people, `BD500`/`BD501`/`CPP`, and the Ag / Pg symbols are normally kept as they are.
   - `usage.location` names the place the times are calculated for (Coimbatore by default). Change it if you change `CAL_LATITUDE` / `CAL_LONGITUDE`.
4. **Check completeness**:
   ```bash
   php bin/check-lang.php        # reports missing/unknown keys and placeholder mismatches
   ```
5. **Generate and look at the PDF**:
   ```bash
   php bin/generate.php 2027 --lang=hi
   ```
6. Add a line to `CHANGELOG.md` and open a pull request. CI runs the same completeness check.

## How it works

- `src/I18n.php` loads the chosen file plus English as fallback; a missing key falls back to English, then to the key itself (and is written to the PHP error log).
- PHP code calls `t('term.new_moon')`; heredoc templates call `{$t('term.new_moon')}`.
- Choose the language with `--lang=xx` (CLI), `?lang=xx` (web) or `CAL_LANG=xx` (`.env`).
- Zodiac symbols, moon glyphs and the `widget` font are language independent.

## Adding a new message

Add the key to `lang/en.php` first, then to every other language file (the checker lists what is missing; until translated, other languages show the English text).
