# Biodynamic Calendar (உயிராற்றல் வேளாண்மை நாட்காட்டி)

Creates a printable **biodynamic agriculture calendar** as a PDF for any year, place and language
(Tamil and English included). It shows, day by day, the Moon's ascending / descending days,
apogee and perigee, lunar nodes, new and full Moon, Moon opposite Saturn, and the Root / Leaf /
Flower / Fruit days, with the days to avoid marked in red. The method follows the work of Maria Thun.

Calendar design and calculations by **Ir. Dhanavel Gokulraj**, for the Biodynamic Association of India (BDAI).
Astronomical positions come from the [Swiss Ephemeris](https://www.astro.com/swisseph/);
the PDF is made with [mPDF](https://mpdf.github.io/).

## What you get

- A yearly summary table, then for each month a Moon declination chart and a day-by-day calendar grid.
- Times calculated for **your location**: choose a place by name, or enter latitude, longitude and UTC offset.
- **Languages:** Tamil (`ta`) and English (`en`). A new language is a single translation file
  ([how to add one](docs/ADDING_A_LANGUAGE.md)).
- Fast repeat runs: results are cached per year and place.

## Videos

- [How to use the calendar](https://youtu.be/Uvffk0q9rHg)
- [Ascending and descending days (UpDay / DnDay) explained](https://youtu.be/BXLYM8_PDPo)

## Quick start

You need PHP 8.0+ (with `mbstring`, `gd` and `exec()` enabled), [Composer](https://getcomposer.org/),
and the Swiss Ephemeris `swetest` program with its ephemeris files (`*.se1`).

```bash
git clone https://github.com/ranikandhan84/biodynamic-calendar.git
cd biodynamic-calendar
composer install
cp .env.example .env     # set SWETEST_DIR and SWEPH_EPHE_PATH, and optionally your default place
```

The image files (`assets/images/`) and the symbol font (`assets/fonts/Widget-Bold.ttf`) are part of the
calendar design and are not generated; keep them in place.

### Use it in the browser

```bash
composer serve           # open http://localhost:8000/
```

Search for a place (or use "My location", or type the coordinates), pick the language and year, and press
**Download PDF**. For a real website, point your web server at the `public/` folder.

### Use it from the command line

```bash
php bin/generate.php                      # year and language from .env
php bin/generate.php 2028 --lang=en       # -> output/biodynamic-calendar-2028-en.pdf
php bin/generate.php 2028 --lang=en --lat=13.08 --lon=80.27 --tz=5.5 --place=Chennai
php bin/generate.php 2028 --refresh       # ignore cached data and recalculate
php bin/generate.php --list-langs
```

## Settings (`.env`)

| Variable | Default | Meaning |
|---|---|---|
| `CAL_YEAR` | 2027 | Calendar year |
| `CAL_LANG` | ta | Language code (a file name in `lang/`) |
| `CAL_LATITUDE` / `CAL_LONGITUDE` | 11.01 / 76.96 | Default location (Coimbatore); north and east are positive |
| `CAL_TIMEZONE` | 5.5 | Hours from UTC |
| `CAL_PLACE` | (empty) | Place name printed in the calendar |
| `SWETEST_DIR` | `vendor-bin/swisseph` | Folder containing the `swetest` program |
| `SWEPH_EPHE_PATH` | `vendor-bin/swisseph/ephe` | Folder containing the ephemeris files |
| `CAL_REFRESH` | false | Always recalculate instead of using the cache |
| `APP_DEBUG` | false | Show detailed errors |

## Good to know

- **First run for a new place or year** runs `swetest` for the whole year and can take up to a minute.
  It is then cached in `data/cache/` (`<year>.json` for the default place, `<year>_<lat>_<lon>_<tz>.json`
  for others), so later runs take seconds. Delete old cache files if the folder grows.
- **Daylight saving is not applied:** one fixed UTC offset is used for the whole year.
- **Folders the program writes to:** `data/cache`, `output`, `assets/images/_grey`.
- Incomplete cache files (for example from a run where `swetest` was not found) are detected and recalculated automatically.

## Troubleshooting

| Message | Fix |
|---|---|
| `swetest returned no data … Check SWETEST_DIR and SWEPH_EPHE_PATH` | The `swetest` program or ephemeris files were not found. Set both paths in `.env` (Windows example: `SWETEST_DIR=E:\swiss\sweph`). |
| `Unknown language` | The code must match a file in `lang/` (see `--list-langs`). |
| Blank or failed download in the browser | Check that `output/tmp` and `data/cache` are writable, and set `APP_DEBUG=true` to see the reason. |

## Project layout

```
bin/          generate.php (command line), check-lang.php (checks translations)
public/       index.php (web form and download), assets/ (form styles and script)
config/       config.php (settings from .env)
lang/         translations: en.php (reference), ta.php
src/          calendar code: Ephemeris, functions, cell, chart, summary, generate, web, I18n
templates/    HTML of the cover pages, summary header and web form
assets/       images and fonts used in the PDF
data/cache/   cached calculations
output/       generated PDFs
docs/         guide for adding a language
```

`composer check-lang` verifies that every language file has all keys of `en.php`.

## Contributing

See [CONTRIBUTING.md](CONTRIBUTING.md). Notable changes are listed in [CHANGELOG.md](CHANGELOG.md).

## Licences of what this project uses

- **Swiss Ephemeris** is dual-licensed (AGPL or a paid professional licence). Check the terms on
  [astro.com/swisseph](https://www.astro.com/swisseph/) before publishing a website built on it.
- **mPDF** is GPL-2.0 and is installed by Composer, not bundled here.
- This project's own code is public domain; see [LICENSE.md](LICENSE.md).
