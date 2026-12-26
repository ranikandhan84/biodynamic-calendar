<?php
/**
 * Astronomical calculations and data helpers for the Biodynamic calendar.
 *
 * ---------------------------------------------------------------------------
 * Year data (what is calculated, cached in data/cache/ and read back)
 * ---------------------------------------------------------------------------
 * An associative array indexed by month key "mm.yyyy" (December of the previous
 * year up to February of the next year). Each month holds:
 *
 *   SaturnOppMoon list<string>  Moon opposite Saturn           "<local time>"
 *   Good          list<string>  Full/New Moon, up/down days    "<local time>_<Tag>"
 *   Bad           list<string>  Perigee, apogee, nodes         "<local time>_<Tag>"
 *   plantType     list<string>  Moon enters a zodiac sign      "<local time>_<Crop>_<NN>"
 *   Moon_Degree   array<int,float>   day => Moon declination at local midnight
 *   Mo            array<int,string>  day => 'U' ascending | 'D' descending | 'E' direction changes
 *   Moo           array<int,string>  day => local time of the ascending/descending change
 *
 * "<local time>" is "dd.mm.yyyy hh:mm AM|PM". Tags (kept as stored in the cache):
 *   Powernami (full Moon), Amavasai (new Moon), UpDay / DnDay (ascending / descending
 *   day starts), Perigee, Apogee, UpNode, DnNode.  Crop = Fruit | Root | Flower | Leaf,
 *   NN = zodiac sign number 01..12.
 */


/** Colours shared by the chart and its markers. */
const CHART_COLOR_RED   = '#E74C3C';
const CHART_COLOR_GREEN = '#27AE60';
const CHART_COLOR_BLUE  = '#2980B9';
const CHART_COLOR_AMBER = '#F39C12';

/** Kinds of Moon extremum searched by findExtremumTime(). */
const EXTREMUM_DISTANCE    = 'distance';      // apogee / perigee
const EXTREMUM_NODE        = 'node';          // ascending / descending lunar node
const EXTREMUM_DECLINATION = 'declination';   // highest / lowest Moon (ascending / descending day)

/** Column numbers in the swetest output of the "-fTwbd" format. */
const COLUMN_DISTANCE    = 1;
const COLUMN_LATITUDE    = 2;
const COLUMN_DECLINATION = 3;

/** Crop type of the Moon's zodiac sign, indexed by (sign number - 1) modulo 4. */
const CROP_TYPES = ['Fruit', 'Root', 'Flower', 'Leaf'];

/** Planet numbers used by swetest. */
const PLANET_SUN    = 0;
const PLANET_MOON   = 1;
const PLANET_SATURN = 6;

// ===========================================================================
// Small helpers
// ===========================================================================

/**
 * Month key "mm.yyyy" of a local time string ("dd.mm.yyyy hh:mm AM").
 */
function monthKeyOf(string $localDateTime): string
{
    return substr($localDateTime, 3, 7);
}

/**
 * Day of the month (1-31) of a local time string ("dd.mm.yyyy hh:mm AM").
 */
function dayOfMonthOf(string $localDateTime): int
{
    return (int) substr($localDateTime, 0, 2);
}

/**
 * Month keys covered by the data of a calendar year: December of the previous year,
 * January-December of the year, January and February of the next year.
 * The first and last key only provide context (sign / direction at the year edges);
 * the calendar pages show the keys in between.
 *
 * @return list<string> e.g. ["12.2026", "01.2027", ..., "02.2028"]
 */
function buildMonthKeys(int $year): array
{
    $keys = ['12.' . ($year - 1)];
    for ($month = 1; $month <= 12; $month++) {
        $keys[] = sprintf('%02d.%d', $month, $year);
    }
    $keys[] = '01.' . ($year + 1);
    $keys[] = '02.' . ($year + 1);
    return $keys;
}

/**
 * Month keys that get a page in the calendar (all keys except the two edge months).
 *
 * @param list<string> $monthKeys Result of buildMonthKeys().
 * @return list<string>
 */
function displayedMonthKeys(array $monthKeys): array
{
    return array_slice($monthKeys, 1, -1);
}

/**
 * Empty container for one month of year data (see the schema at the top of this file).
 */
function createEmptyMonthData(): array
{
    return [
        'SaturnOppMoon' => [],
        'Good'          => [],
        'plantType'     => [],
        'Bad'           => [],
        'Moon_Degree'   => [],
        'Mo'            => [],
        'Moo'           => [],
    ];
}

/**
 * Appends an event to the month it happens in.
 *
 * @param array  $yearData     Year data, modified in place.
 * @param string $category     'Good', 'Bad', 'plantType' or 'SaturnOppMoon'.
 * @param string $localTime    Local time "dd.mm.yyyy hh:mm AM|PM" of the event.
 * @param string $tag          Event tag stored after the time (e.g. "Perigee"); '' for none.
 */
function addEvent(array &$yearData, string $category, string $localTime, string $tag = ''): void
{
    $yearData[monthKeyOf($localTime)][$category][] = $tag === '' ? $localTime : $localTime . '_' . $tag;
}

/**
 * Splits a swetest timestamp "dd.mm.yyyy hh:mm:ss UT" into the date and clock parts
 * that the "-b" and "-ut" options of swetest expect.
 *
 * @return array{0:string,1:string} [date, clock]
 */
function splitSwetestTime(string $swetestTime): array
{
    $parts = explode(' ', trim($swetestTime));
    return [$parts[0], $parts[1] ?? '00:00:00'];
}

/**
 * Local time of a coarse sample, used when the one-minute refinement finds nothing,
 * so that an event is never lost or filed under a wrong month.
 */
function fallbackLocalTime(Ephemeris $ephemeris, string $coarseUtc, string $what): string
{
    error_log("[ephemeris] could not refine $what near $coarseUtc, using the hourly sample");
    return $ephemeris->utcToLocal($coarseUtc);
}

// ===========================================================================
// One-minute refinement of events found on the coarse (hourly) grid
// ===========================================================================

/**
 * Finds the minute at which the Moon's angular distance to another planet crosses
 * 180 degrees (full Moon, Moon opposite Saturn) or optionally 0 degrees (new Moon).
 *
 * Searches 65 minutes starting at the coarse sample.
 *
 * @param int    $referencePlanet     PLANET_SUN or PLANET_SATURN.
 * @param string $coarseUtc           Hourly sample "dd.mm.yyyy hh:mm:ss UT" just before the event.
 * @param bool   $acceptRisingCrossing When true a crossing from negative to positive is accepted too
 *                                    (new Moon); otherwise only positive to negative (full / opposition).
 * @return string|null Local time "dd.mm.yyyy hh:mm AM|PM", or null if no crossing was found.
 */
function findExactAspectTime(
    Ephemeris $ephemeris,
    int $referencePlanet,
    string $coarseUtc,
    bool $acceptRisingCrossing = false
): ?string {
    [$date, $clock] = splitSwetestTime($coarseUtc);
    $rows = $ephemeris->query(sprintf(
        '-p%d -b%s -fTl -d%d -ut%s -n65 -s1m',
        PLANET_MOON,
        $date,
        $referencePlanet,
        $clock
    ));

    for ($i = 0; $i < count($rows) - 1; $i++) {
        $current = (float) $rows[$i][1];
        $next    = (float) $rows[$i + 1][1];
        if ($current >= 0 && $next < 0) {
            return $ephemeris->utcToLocal($rows[$i][0]);
        }
        if ($acceptRisingCrossing && $current <= 0 && $next > 0) {
            return $ephemeris->utcToLocal($rows[$i][0]);
        }
    }
    return null;
}

/**
 * True when the middle value is a local minimum of three consecutive samples.
 */
function isLocalMinimum(float $before, float $value, float $after): bool
{
    return $before >= $value && $value < $after;
}

/**
 * True when the middle value is a local maximum of three consecutive samples.
 */
function isLocalMaximum(float $before, float $value, float $after): bool
{
    return $before <= $value && $value > $after;
}

/**
 * Finds the exact minute of a Moon extremum: perigee / apogee (distance), a lunar
 * node (ecliptic latitude crosses zero) or the highest / lowest declination.
 *
 * Searches 125 minutes starting at the coarse sample, one-minute resolution.
 *
 * @param string $coarseUtc Hourly sample "dd.mm.yyyy hh:mm:ss UT" at or just before the event.
 * @param string $kind      EXTREMUM_DISTANCE, EXTREMUM_NODE or EXTREMUM_DECLINATION.
 * @return string|null Local time "dd.mm.yyyy hh:mm AM|PM", or null if nothing was found.
 */
function findExtremumTime(Ephemeris $ephemeris, string $coarseUtc, string $kind): ?string
{
    [$date, $clock] = splitSwetestTime($coarseUtc);
    $rows = $ephemeris->query(sprintf('-p%d -b%s -fTwbd -ut%s -n125 -s1m', PLANET_MOON, $date, $clock));
    $count = count($rows);

    if ($kind === EXTREMUM_NODE) {
        // A node is where the latitude changes sign; report the first sample after the change.
        for ($i = 0; $i < $count - 1; $i++) {
            $current = (float) $rows[$i][COLUMN_LATITUDE];
            $next    = (float) $rows[$i + 1][COLUMN_LATITUDE];
            if (($current >= 0 && $next < 0) || ($current <= 0 && $next > 0)) {
                return $ephemeris->utcToLocal($rows[$i + 1][0]);
            }
        }
        return null;
    }

    $column = $kind === EXTREMUM_DISTANCE ? COLUMN_DISTANCE : COLUMN_DECLINATION;
    for ($i = 1; $i < $count - 1; $i++) {
        $before = (float) $rows[$i - 1][$column];
        $value  = (float) $rows[$i][$column];
        $after  = (float) $rows[$i + 1][$column];
        if (isLocalMinimum($before, $value, $after) || isLocalMaximum($before, $value, $after)) {
            return $ephemeris->utcToLocal($rows[$i][0]);
        }
    }
    return null;
}

/**
 * Zodiac sign (1-12) that the Moon enters between two longitude samples, or null
 * when it stays in the same sign. Sign n starts at (n - 1) * 30 degrees.
 *
 * @param float $fromLongitude Sidereal longitude of the earlier sample (0-360).
 * @param float $toLongitude   Sidereal longitude of the later sample (0-360).
 */
function signEnteredBetween(float $fromLongitude, float $toLongitude): ?int
{
    for ($boundary = 30; $boundary <= 330; $boundary += 30) {
        if ($fromLongitude <= $boundary && $toLongitude > $boundary) {
            return intdiv($boundary, 30) + 1;
        }
    }
    // Crossing 360 -> 0 (Pisces to Aries): the longitude jumps back by almost 360 degrees.
    if ($fromLongitude <= 360 && $toLongitude > 0 && ($fromLongitude - $toLongitude) > 350) {
        return 1;
    }
    return null;
}

/**
 * Finds the minute at which the Moon enters the next zodiac sign.
 * Searches 65 minutes starting at the coarse sample.
 *
 * @param string $coarseUtc Hourly sample "dd.mm.yyyy hh:mm:ss UT" just before the sign change.
 * @return string|null Local time of the last minute before the change, or null if none found.
 */
function findSignIngressTime(Ephemeris $ephemeris, string $coarseUtc): ?string
{
    [$date, $clock] = splitSwetestTime($coarseUtc);
    $rows = $ephemeris->query(sprintf('-p%d -b%s -fTl -ut%s -n65 -s1m', PLANET_MOON, $date, $clock));

    for ($i = 0; $i < count($rows) - 1; $i++) {
        if (signEnteredBetween((float) $rows[$i][1], (float) $rows[$i + 1][1]) !== null) {
            return $ephemeris->utcToLocal($rows[$i][0]);
        }
    }
    return null;
}

// ===========================================================================
// Year calculation (hourly sweeps over ~14 months, refined to the minute)
// ===========================================================================

/**
 * Sweep 1: full Moon and new Moon (Moon-Sun angle crosses 180 / 0 degrees).
 */
function collectMoonPhases(Ephemeris $ephemeris, array &$yearData, string $startDate, string $sampleClock): void
{
    $rows = $ephemeris->query(sprintf(
        '-p%d -b%s -fTl -d%d -ut%s -n10224 -s60m',
        PLANET_MOON,
        $startDate,
        PLANET_SUN,
        $sampleClock
    ));

    for ($i = 0; $i < count($rows) - 1; $i++) {
        $current = (float) $rows[$i][1];
        $next    = (float) $rows[$i + 1][1];
        if ($current >= 0 && $next < 0) {
            $time = findExactAspectTime($ephemeris, PLANET_SUN, $rows[$i][0])
                ?? fallbackLocalTime($ephemeris, $rows[$i][0], 'full Moon');
            addEvent($yearData, 'Good', $time, 'Powernami');
        } elseif ($current <= 0 && $next > 0) {
            $time = findExactAspectTime($ephemeris, PLANET_SUN, $rows[$i][0], true)
                ?? fallbackLocalTime($ephemeris, $rows[$i][0], 'new Moon');
            addEvent($yearData, 'Good', $time, 'Amavasai');
        }
    }
}

/**
 * Sweep 2: Moon opposite Saturn (Moon-Saturn angle crosses 180 degrees).
 */
function collectSaturnOppositions(Ephemeris $ephemeris, array &$yearData, string $startDate, string $sampleClock): void
{
    $rows = $ephemeris->query(sprintf(
        '-p%d -b%s -fTl -d%d -ut%s -n10224 -s60m',
        PLANET_MOON,
        $startDate,
        PLANET_SATURN,
        $sampleClock
    ));

    for ($i = 0; $i < count($rows) - 1; $i++) {
        if ((float) $rows[$i][1] >= 0 && (float) $rows[$i + 1][1] < 0) {
            $time = findExactAspectTime($ephemeris, PLANET_SATURN, $rows[$i][0])
                ?? fallbackLocalTime($ephemeris, $rows[$i][0], 'Moon opposite Saturn');
            addEvent($yearData, 'SaturnOppMoon', $time);
        }
    }
}

/**
 * Sweep 3: the Moon entering each zodiac sign, tagged with the crop type of the new sign.
 */
function collectSignIngresses(Ephemeris $ephemeris, array &$yearData, string $startDate, string $sampleClock): void
{
    $rows = $ephemeris->query(sprintf('-p%d -b%s -fTl -ut%s -n10224 -s60m', PLANET_MOON, $startDate, $sampleClock));

    for ($i = 0; $i < count($rows) - 1; $i++) {
        $sign = signEnteredBetween((float) $rows[$i][1], (float) $rows[$i + 1][1]);
        if ($sign === null) {
            continue;
        }
        $time = findSignIngressTime($ephemeris, $rows[$i][0])
            ?? fallbackLocalTime($ephemeris, $rows[$i][0], 'zodiac sign change');
        addEvent($yearData, 'plantType', $time, CROP_TYPES[($sign - 1) % 4] . '_' . sprintf('%02d', $sign));
    }
}

/**
 * Sweep 4: perigee / apogee, lunar nodes, and the start of ascending / descending days.
 * Each is detected on the hourly grid and then refined to the minute.
 */
function collectLunarExtrema(Ephemeris $ephemeris, array &$yearData, string $startDate, string $sampleClock): void
{
    $rows = $ephemeris->query(sprintf('-p%d -b%s -fTwbd -ut%s -n10224 -s60m', PLANET_MOON, $startDate, $sampleClock));

    for ($i = 1; $i < count($rows) - 1; $i++) {
        [$before, $current, $after] = [$rows[$i - 1], $rows[$i], $rows[$i + 1]];

        // Distance: nearest (perigee) and farthest (apogee) point.
        $d = [(float) $before[COLUMN_DISTANCE], (float) $current[COLUMN_DISTANCE], (float) $after[COLUMN_DISTANCE]];
        if (isLocalMinimum(...$d) || isLocalMaximum(...$d)) {
            $time = findExtremumTime($ephemeris, $before[0], EXTREMUM_DISTANCE)
                ?? fallbackLocalTime($ephemeris, $before[0], 'perigee/apogee');
            addEvent($yearData, 'Bad', $time, isLocalMinimum(...$d) ? 'Perigee' : 'Apogee');
        }

        // Lunar nodes: ecliptic latitude changes sign.
        $latitudeNow  = (float) $current[COLUMN_LATITUDE];
        $latitudeNext = (float) $after[COLUMN_LATITUDE];
        if (($latitudeNow >= 0 && $latitudeNext < 0) || ($latitudeNow <= 0 && $latitudeNext > 0)) {
            $time = findExtremumTime($ephemeris, $current[0], EXTREMUM_NODE)
                ?? fallbackLocalTime($ephemeris, $current[0], 'lunar node');
            addEvent($yearData, 'Bad', $time, $latitudeNext < 0 ? 'DnNode' : 'UpNode');
        }

        // Declination: lowest point starts an ascending day, highest point a descending day.
        $g = [(float) $before[COLUMN_DECLINATION], (float) $current[COLUMN_DECLINATION], (float) $after[COLUMN_DECLINATION]];
        if (isLocalMinimum(...$g) || isLocalMaximum(...$g)) {
            $time = findExtremumTime($ephemeris, $before[0], EXTREMUM_DECLINATION)
                ?? fallbackLocalTime($ephemeris, $before[0], 'highest/lowest Moon');
            addEvent($yearData, 'Good', $time, isLocalMinimum(...$g) ? 'UpDay' : 'DnDay');

            $changeTime = $ephemeris->utcToLocal($before[0]);
            $yearData[monthKeyOf($changeTime)]['Moo'][dayOfMonthOf($changeTime)] = $changeTime;
        }
    }
}

/**
 * Sweep 5: daily Moon declination at local midnight and whether it is falling ('D') or rising ('U').
 */
function collectDailyDeclination(Ephemeris $ephemeris, array &$yearData, string $startDate, string $sampleClock): void
{
    $rows = $ephemeris->query(sprintf('-p%d -b%s -fTwbd -ut%s -n426 -s1440m', PLANET_MOON, $startDate, $sampleClock));

    for ($i = 1; $i < count($rows) - 1; $i++) {
        $previous = $rows[$i - 1];
        $current  = $rows[$i];

        $currentLocal = $ephemeris->utcToLocal($current[0]);
        $yearData[monthKeyOf($currentLocal)]['Moon_Degree'][dayOfMonthOf($currentLocal)]
            = round((float) $current[COLUMN_DECLINATION], 2);

        $previousLocal = $ephemeris->utcToLocal($previous[0]);
        $falling = round((float) $previous[COLUMN_DECLINATION], 2) > round((float) $current[COLUMN_DECLINATION], 2);
        $yearData[monthKeyOf($previousLocal)]['Mo'][dayOfMonthOf($previousLocal)] = $falling ? 'D' : 'U';
    }
}

/**
 * Marks the days on which the Moon changes between ascending and descending ('E').
 *
 * @param list<string> $monthKeys Result of buildMonthKeys().
 */
function markDirectionChangeDays(array &$yearData, array $monthKeys): void
{
    foreach (array_slice($monthKeys, 1) as $monthKey) {      // every month except the first
        foreach (array_keys($yearData[$monthKey]['Moo'] ?? []) as $day) {
            $yearData[$monthKey]['Mo'][(int) $day] = 'E';
        }
    }
}

/**
 * Calculates all astronomical data for a calendar year with swetest. Slow (many
 * swetest calls) - the result is cached by getYearData().
 *
 * @return array Year data, see the schema at the top of this file.
 * @throws RuntimeException If swetest is missing or misconfigured.
 */
function calculateYearData(Ephemeris $ephemeris, int $year): array
{
    $monthKeys   = buildMonthKeys($year);
    $yearData    = array_fill_keys($monthKeys, createEmptyMonthData());
    $startDate   = '15.12.' . ($year - 1);
    $sampleClock = $ephemeris->utcClockOfLocalMidnight($startDate);

    collectMoonPhases($ephemeris, $yearData, $startDate, $sampleClock);
    collectSaturnOppositions($ephemeris, $yearData, $startDate, $sampleClock);
    collectSignIngresses($ephemeris, $yearData, $startDate, $sampleClock);
    collectLunarExtrema($ephemeris, $yearData, $startDate, $sampleClock);
    collectDailyDeclination($ephemeris, $yearData, $startDate, $sampleClock);
    markDirectionChangeDays($yearData, $monthKeys);

    return $yearData;
}

// ===========================================================================
// Cache
// ===========================================================================

/**
 * Cache file for the year data of one place.
 * The default location from the configuration keeps the short name "<year>.json"
 * (so existing cache files stay valid); any other place gets its own file, because
 * the times depend on latitude, longitude and UTC offset.
 *
 * @param array{latitude:float,longitude:float,timezone:float} $defaultLocation Configured default place.
 */
function getYearCacheFile(
    string $cacheDirectory,
    int $year,
    float $latitude,
    float $longitude,
    float $utcOffsetHours,
    array $defaultLocation
): string {
    $isDefault = abs($latitude - $defaultLocation['latitude']) < 0.001
        && abs($longitude - $defaultLocation['longitude']) < 0.001
        && abs($utcOffsetHours - $defaultLocation['timezone']) < 0.001;

    $name = $isDefault
        ? $year . '.json'
        : sprintf('%d_%.2f_%.2f_%.2f.json', $year, $latitude, $longitude, $utcOffsetHours);
    return rtrim($cacheDirectory, '/\\') . '/' . $name;
}

/**
 * Coordinate as shown in the calendar text, e.g. "11.01° N" or "33.87° S".
 *
 * @param float $degrees    Signed degrees (north / east positive).
 * @param bool  $isLatitude True for latitude (N/S), false for longitude (E/W).
 */
function formatCoordinate(float $degrees, bool $isLatitude): string
{
    $hemisphere = $isLatitude ? ($degrees >= 0 ? 'N' : 'S') : ($degrees >= 0 ? 'E' : 'W');
    return round(abs($degrees), 2) . '° ' . $hemisphere;
}

/**
 * Lists what is missing or incomplete in year data, so that a cache written by a
 * failed run (for example when swetest was not found) is never trusted.
 *
 * @param list<string> $monthKeys Result of buildMonthKeys().
 * @return list<string> Human readable problems; empty when the data is complete.
 */
function findYearDataProblems(array $yearData, array $monthKeys): array
{
    $problems = [];
    foreach (displayedMonthKeys($monthKeys) as $monthKey) {
        if (!isset($yearData[$monthKey]) || !is_array($yearData[$monthKey])) {
            $problems[] = "month $monthKey is missing";
            continue;
        }
        [$month, $year] = array_map('intval', explode('.', $monthKey));
        $daysInMonth = (int) date('t', mktime(0, 0, 0, $month, 1, $year));
        $monthData = $yearData[$monthKey];

        foreach (['plantType', 'Good'] as $category) {
            if (empty($monthData[$category])) {
                $problems[] = "$monthKey has no '$category' events";
            }
        }
        foreach (['Moon_Degree', 'Mo'] as $category) {
            if (count($monthData[$category] ?? []) < $daysInMonth) {
                $problems[] = "$monthKey has " . count($monthData[$category] ?? []) . " of $daysInMonth days in '$category'";
            }
        }
    }
    return $problems;
}

/**
 * Reads year data from a cache file.
 *
 * @return array|null Year data, or null if the file does not exist or is not valid JSON.
 */
function loadYearDataFromCache(string $cacheFile): ?array
{
    if (!is_file($cacheFile)) {
        return null;
    }
    $decoded = json_decode((string) file_get_contents($cacheFile), true);
    return is_array($decoded) ? $decoded : null;
}

/**
 * Writes year data to a cache file (via a temporary file, so a crash never leaves half a file).
 */
function saveYearDataToCache(string $cacheFile, array $yearData): void
{
    if (!is_dir(dirname($cacheFile))) {
        mkdir(dirname($cacheFile), 0775, true);
    }
    $temporary = $cacheFile . '.tmp';
    file_put_contents($temporary, json_encode($yearData, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));
    rename($temporary, $cacheFile);
}

/**
 * Returns the year data, from the cache when it is complete, otherwise freshly calculated
 * (and then cached). Incomplete data is never written to the cache.
 *
 * @param bool $forceRecalculate Ignore an existing cache file.
 * @throws RuntimeException If the calculation fails or the result is incomplete.
 */
function getYearData(Ephemeris $ephemeris, int $year, string $cacheFile, bool $forceRecalculate = false): array
{
    $monthKeys = buildMonthKeys($year);

    if (!$forceRecalculate) {
        $cached = loadYearDataFromCache($cacheFile);
        if ($cached !== null) {
            $problems = findYearDataProblems($cached, $monthKeys);
            if ($problems === []) {
                return $cached;
            }
            error_log("[cache] ignoring incomplete $cacheFile: " . $problems[0]);
        }
    }

    $yearData = calculateYearData($ephemeris, $year);
    $problems = findYearDataProblems($yearData, $monthKeys);
    if ($problems !== []) {
        throw new RuntimeException(
            "The calculation for $year is incomplete (" . implode('; ', array_slice($problems, 0, 3)) . ').'
        );
    }
    saveYearDataToCache($cacheFile, $yearData);
    return $yearData;
}

// ===========================================================================
// Preparing one month for display
// ===========================================================================

/**
 * Regroups the data of one month by day for the calendar page.
 *
 * Returned structure:
 *   events            array<int, list<string>>  day => event strings, in the order
 *                     crop changes, Moon opposite Saturn, good events, bad events
 *   moonDegrees       list<array{0:int,1:float}> [day, declination] for the chart line
 *   descendingDegrees array<int,float>           day => declination, only falling / changing days
 *   moonDirection     array<int,string>          day => 'U' | 'D' | 'E'
 *
 * @param array $monthData One month of year data (see the schema at the top of this file).
 */
function buildMonthDayIndex(array $monthData): array
{
    $events = [];
    foreach ($monthData['plantType'] ?? [] as $entry) {
        $events[dayOfMonthOf($entry)][] = $entry;
    }
    foreach ($monthData['SaturnOppMoon'] ?? [] as $entry) {
        $events[dayOfMonthOf($entry)][] = $entry . '_SaturnOppMoon';
    }
    foreach ($monthData['Good'] ?? [] as $entry) {
        $events[dayOfMonthOf($entry)][] = $entry;
    }
    foreach ($monthData['Bad'] ?? [] as $entry) {
        $events[dayOfMonthOf($entry)][] = $entry;
    }

    $degrees = $monthData['Moon_Degree'] ?? [];
    ksort($degrees);
    $moonDegrees = [];
    foreach ($degrees as $day => $degree) {
        $moonDegrees[] = [(int) $day, $degree];
    }

    $moonDirection = $monthData['Mo'] ?? [];
    $descendingDegrees = [];
    foreach ($moonDirection as $day => $direction) {
        if (($direction === 'D' || $direction === 'E') && isset($degrees[$day])) {
            $descendingDegrees[(int) $day] = $degrees[$day];
        }
    }

    return [
        'events'            => $events,
        'moonDegrees'       => $moonDegrees,
        'descendingDegrees' => $descendingDegrees,
        'moonDirection'     => $moonDirection,
    ];
}

/**
 * Splits a day => value series into runs of consecutive days, so that each run can be
 * drawn as its own line (a gap of more than one day starts a new run).
 *
 * @param array<int,float> $series day => value, in ascending day order.
 * @return list<array<int,float>>
 */
function splitByKeyGaps(array $series): array
{
    $runs = [];
    $run = [];
    $previousKey = null;
    foreach ($series as $key => $value) {
        if ($previousKey !== null && $key - $previousKey > 1.0) {
            $runs[] = $run;
            $run = [];
        }
        $run[$key] = $value;
        $previousKey = $key;
    }
    if ($run !== []) {
        $runs[] = $run;
    }
    return $runs;
}

/**
 * Arrow glyph for the Moon's direction on a day.
 *
 * @param string $direction 'D' descending, 'E' direction changes during the day, anything else ascending.
 * @return string HTML span with the glyph.
 */
function moonDirectionGlyph(string $direction): string
{
    $glyph = match ($direction) {
        'D'     => '⇘',
        'E'     => '⇕',
        default => '⇗',
    };
    return '<span style="font-family:freeserif;">' . $glyph . '</span>';
}

/**
 * Describes the chart markers (symbol above the axis, rotated name below it) of one day's events.
 * Crop changes have no marker. The chart draws several markers of the same day stacked, so
 * they never overlap (see renderMoonDegreeChart()).
 *
 * @param list<string> $dayEvents Event strings of the day, "<local time>_<Tag>".
 * @param int          $day       Day of the month (x position on the chart).
 * @return list<array{day:int,symbol:string,font:string,symbolColor:string,label:string,labelColor:string,symbolSize:float,labelSize:int}>
 */
function buildChartMarkers(array $dayEvents, int $day): array
{
    // tag => [symbol, symbol font, symbol colour, label colour, label translation key, label font size]
    // (red = days to avoid, green = good / informative)
    $styles = [
        'SaturnOppMoon' => ['B"G', 'widget',    CHART_COLOR_GREEN, CHART_COLOR_GREEN, 'term.moon_opp_saturn', 20],
        'DnDay'         => ['u',   'widget',    CHART_COLOR_GREEN, CHART_COLOR_GREEN, 'term.descending_day',  20],
        'UpDay'         => ['v',   'widget',    CHART_COLOR_GREEN, CHART_COLOR_GREEN, 'term.ascending_day',   20],
        'DnNode'        => ['M',   'widget',    CHART_COLOR_RED,   CHART_COLOR_RED,   'term.descending_node', 14],
        'UpNode'        => ['L',   'widget',    CHART_COLOR_RED,   CHART_COLOR_RED,   'term.ascending_node',  14],
        'Apogee'        => ['Ag',  'freeserif', CHART_COLOR_RED,   CHART_COLOR_RED,   'term.apogee_long',     14],
        'Perigee'       => ['Pg',  'freeserif', CHART_COLOR_RED,   CHART_COLOR_RED,   'term.perigee_long',    14],
        'Powernami'     => ['○',   'freeserif', CHART_COLOR_GREEN, CHART_COLOR_GREEN, 'term.full_moon',       14],
        'Amavasai'      => ['●',   'freeserif', CHART_COLOR_GREEN, CHART_COLOR_GREEN, 'term.new_moon',        14],
    ];

    $markers = [];
    foreach ($dayEvents as $event) {
        $tag = substr(strrchr($event, '_') ?: '', 1);
        if (!isset($styles[$tag])) {
            continue;                                   // crop change (tag is the sign number)
        }
        [$symbol, $font, $symbolColor, $labelColor, $labelKey, $labelSize] = $styles[$tag];
        $markers[] = [
            'day'         => $day,
            'symbol'      => $symbol,
            'font'        => $font,
            'symbolColor' => $symbolColor,
            'label'       => t($labelKey),
            'labelColor'  => $labelColor,
            'symbolSize'  => $labelSize * 2.2,
            'labelSize'   => $labelSize,
        ];
    }
    return $markers;
}
