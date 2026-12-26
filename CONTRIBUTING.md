# Contributing

1. Fork and create a branch: `git checkout -b feature/short-description`
2. Keep commits small, with imperative messages (`Add English template`, `Fix apogee detection`)
3. Run `php bin/check-lang.php` if you touched text; run `php -l` on changed PHP files; follow `.editorconfig`
4. Update `CHANGELOG.md` under *Unreleased*
5. Open a pull request describing what changed and how you verified the output PDF

Never commit `.env`, generated PDFs, or ephemeris/binary files.
Version tags follow SemVer (`v1.0.0`); regenerate and commit `data/cache/<year>.json` only when calculations change.
