# Changelog
All notable changes to this project are documented here. Format: [Keep a Changelog](https://keepachangelog.com/), versioning: [SemVer](https://semver.org/).

## [Unreleased]
### Changed
- Chart title "Days" (நாட்கள் in Tamil, key `chart.days`) is centred at the bottom of the chart
- The Moon chart no longer uses the maantje/charts library (`lib/` removed): `src/chart.php` draws the SVG directly (~190 lines instead of ~2000)
- Several events on one day are stacked in the chart (symbols above each other, names side by side) instead of overlapping
- Chart: the horizontal axis is now the true 0-degree line; event names are written below it and no longer run through the day numbers
- Red Pg/Ag labels and red avoid sign on all avoid days; apogee avoids every crop type (`CELL_APOGEE_AVOIDS_ALL_CROPS`)

## [1.3.0] - 2026-12-25
### Added
- Web form (`public/index.php`): place search, latitude/longitude/UTC offset, language, year; submit downloads the PDF
- CLI options `--lat`, `--lon`, `--tz`, `--place`; `CAL_PLACE` setting
- Per-location cache files; place name in the calendar's usage text (`usage.location`, `place.default`)
### Fixed
- Latitude/longitude/time zone of `0` are no longer treated as "not set"

## [1.2.0] - 2026-12-25
### Changed
- Code review pass: descriptive camelCase names, a docblock on every function, no global variables
  (`Ephemeris` object, explicit parameters); calculations split into one function per sweep
- `src/functions.php` split into `Ephemeris.php`, `functions.php`, `summary.php`, `chart.php`, `cell.php`
- Template variables renamed (`$translate`, `$calendarYear`, `$zodiacSigns` ...)

### Fixed
- `Undefined array key "Mo"` / `count(null)` when `data/cache/<year>.json` was written by a failed run:
  incomplete caches are now detected, ignored and recalculated; incomplete data is never cached
- A missing or mis-configured `swetest` now stops with a clear message instead of producing empty data
- A lunar node in the first minute of the refinement window was missed and filed under an empty month key
  (e.g. the ascending node of 26 Jan 2028); refinement failures now fall back to the hourly sample
- Tamil month name for October (was a copy of August)

### Added
- `--refresh` (CLI) / `CAL_REFRESH` to force recalculation

## [1.1.0] - 2026-12-23
### Added
- Multilingual output: English (`lang/en.php`) and Tamil (`lang/ta.php`); select with `--lang=xx`, `?lang=xx` or `CAL_LANG`
- `src/I18n.php` translator with English fallback, `bin/check-lang.php` completeness checker, GitHub Actions CI
- `docs/ADDING_A_LANGUAGE.md` - add a language by copying one file
- `php bin/generate.php --list-langs`; output file name now includes the language

### Changed
- All Tamil text moved out of code and templates into `lang/ta.php` (rendered output unchanged)
- mPDF mode, font and text direction come from the language file's `meta`

### Fixed
- CLI wrote the PDF under the wrong year (the generator reuses `$year` internally)
- Missing closing bracket in the "Moon at its highest (descending day begins)" cell label

## [1.0.0] - 2026-12-18
### Added
- Initial repository structure: `src/`, `templates/`, `config/`, `bin/`, `public/`, `data/cache/`
- Environment-based configuration (`.env`)
- Per-year JSON cache of ephemeris results (2027 included)
- CLI generator (`bin/generate.php`)

### Changed
- Split the former `heading.php` and `bio_dynamic_functions.php` into bootstrap, generator, functions and templates
- Fonts/images moved under `assets/`; chart library moved to `lib/maantje-charts/`

### Fixed
- Removed debug `echo` output that was written before the PDF stream
- `PATH` is now extended instead of overwritten when calling `swetest`
