<?php
/**
 * HTML of the download form. Expects: $form (default values), $languages (code => name).
 * Rendered by public/index.php; behaviour in public/assets/form.js.
 */
$e = static fn($value): string => htmlspecialchars((string) $value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Biodynamic calendar</title>
    <link rel="stylesheet" href="assets/form.css">
</head>
<body>
<main class="card">
    <h1>Biodynamic calendar</h1>
    <p class="lead">Choose a place, language and year, then download the calendar as a PDF.</p>

    <form id="calendar-form" method="post" action="index.php">
        <fieldset>
            <legend>Place</legend>
            <label for="place-query">Search for a place</label>
            <div class="row">
                <input id="place-query" type="search" placeholder="City or town, e.g. Coimbatore" autocomplete="off">
                <button type="button" id="search-button" class="secondary">Search</button>
                <button type="button" id="locate-button" class="secondary" title="Use the location of this device">My location</button>
            </div>
            <ul id="search-results" class="results" role="listbox" aria-label="Search results" hidden></ul>
            <p id="search-message" class="hint" role="status"></p>

            <label for="place">Place name shown in the calendar</label>
            <input id="place" name="place" type="text" maxlength="80" value="<?= $e($form['place']) ?>">

            <div class="grid3">
                <div>
                    <label for="latitude">Latitude</label>
                    <input id="latitude" name="latitude" type="number" step="0.01" min="-90" max="90" required value="<?= $e($form['latitude']) ?>">
                </div>
                <div>
                    <label for="longitude">Longitude</label>
                    <input id="longitude" name="longitude" type="number" step="0.01" min="-180" max="180" required value="<?= $e($form['longitude']) ?>">
                </div>
                <div>
                    <label for="timezone">UTC offset (hours)</label>
                    <input id="timezone" name="timezone" type="number" step="0.25" min="-12" max="14" required value="<?= $e($form['timezone']) ?>">
                </div>
            </div>
            <p class="hint">North and east are positive (south and west negative). The UTC offset is used for the whole year; daylight-saving changes are not applied.</p>
        </fieldset>

        <fieldset>
            <legend>Calendar</legend>
            <div class="grid2">
                <div>
                    <label for="lang">Language</label>
                    <select id="lang" name="lang" required>
                        <?php foreach ($languages as $code => $name): ?>
                            <option value="<?= $e($code) ?>"<?= $code === $form['lang'] ? ' selected' : '' ?>><?= $e($name) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div>
                    <label for="year">Year</label>
                    <input id="year" name="year" type="number" step="1" min="<?= $e($form['minYear']) ?>" max="<?= $e($form['maxYear']) ?>" required value="<?= $e($form['year']) ?>">
                </div>
            </div>
        </fieldset>

        <button type="submit" id="submit-button" class="primary">Download PDF</button>
        <p id="status" class="status" role="status" aria-live="polite"></p>
    </form>
</main>
<script src="assets/form.js"></script>
</body>
</html>
