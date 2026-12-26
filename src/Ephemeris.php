<?php
/**
 * Thin wrapper around the Swiss Ephemeris command line tool `swetest`.
 *
 * Every call to swetest in the project goes through this class, so that
 *  - the command line is built in one place (paths, observer position),
 *  - a missing / mis-configured swetest is reported with a clear message
 *    instead of silently returning "no data",
 *  - UTC <-> local time conversion uses the same UTC offset everywhere.
 */
final class Ephemeris
{
    /** Matches the first column of a swetest data row, e.g. "15.12.2027 18:30:00 UT". */
    private const DATA_ROW_PATTERN = '/^\d{1,2}\.\d{1,2}\.\d{4}\s/';

    /**
     * @param string $swetestDir     Folder that contains the swetest executable.
     * @param string $epheDir        Folder that contains the ephemeris files (*.se1).
     * @param float  $latitude       Observer latitude in degrees (north positive).
     * @param float  $longitude      Observer longitude in degrees (east positive).
     * @param float  $utcOffsetHours Local time minus UTC in hours, e.g. 5.5 for India.
     */
    public function __construct(
        private string $swetestDir,
        private string $epheDir,
        private float $latitude,
        private float $longitude,
        private float $utcOffsetHours
    ) {
        $this->swetestDir = rtrim($swetestDir, '/\\');
    }

    /** Local time minus UTC, in hours. */
    public function getUtcOffsetHours(): float
    {
        return $this->utcOffsetHours;
    }

    /**
     * Runs swetest and returns its data rows.
     *
     * Common options (ephemeris folder, observer position, sidereal mode, field
     * separator ",") are added automatically; pass only what is specific to the query,
     * e.g. "-p1 -b15.12.2027 -fTl -d0 -ut18:30 -n65 -s1m".
     *
     * @return list<list<string>> One entry per output line, split at "," and trimmed.
     * @throws RuntimeException  If swetest cannot be started or returns no data rows.
     */
    public function query(string $options): array
    {
        $command = $this->buildCommand($options);
        $lines = [];
        $exitCode = 0;
        exec($command . ' 2>&1', $lines, $exitCode);

        $rows = [];
        $ignored = [];
        foreach ($lines as $line) {
            if (preg_match(self::DATA_ROW_PATTERN, $line) === 1) {
                $rows[] = array_map('trim', explode(',', $line));
            } elseif (trim($line) !== '') {
                $ignored[] = trim($line);          // swetest messages / errors
            }
        }

        if ($rows === []) {
            throw new RuntimeException(
                "swetest returned no data (exit code $exitCode).\n"
                . "Command: $command\n"
                . ($ignored ? 'Output: ' . implode(' | ', array_slice($ignored, 0, 5)) . "\n" : '')
                . 'Check SWETEST_DIR and SWEPH_EPHE_PATH in your .env file.'
            );
        }
        if ($ignored !== []) {
            error_log('[swetest] ' . implode(' | ', array_slice($ignored, 0, 3)));
        }
        return $rows;
    }

    /**
     * Converts a swetest UTC timestamp ("dd.mm.yyyy hh:mm:ss UT") to local time.
     *
     * @return string Local time formatted "dd.mm.yyyy hh:mm AM|PM" - the format stored in the cache.
     */
    public function utcToLocal(string $utcDateTime): string
    {
        $utc = new DateTime(str_replace('UT', '', $utcDateTime));
        $timestamp = strtotime($utc->format('d.m.Y H:i:s')) + $this->utcOffsetHours * 3600;
        return date('d.m.Y h:i A', (int) $timestamp);
    }

    /**
     * UTC clock time ("G:i") that corresponds to local midnight at the start of a date.
     * Used as the daily sampling time so that every sample falls on local 00:00.
     *
     * @param string $localDate Date as "dd.mm.yyyy".
     */
    public function utcClockOfLocalMidnight(string $localDate): string
    {
        $local = new DateTime($localDate . ' 00:00:00');
        $timestamp = strtotime($local->format('d.m.Y H:i:s')) - $this->utcOffsetHours * 3600;
        return date('G:i', (int) $timestamp);
    }

    /** Builds the full shell command for one swetest call. */
    private function buildCommand(string $options): string
    {
        return sprintf(
            '%s -edir%s %s -sid1 -eswe -geopos%s,%s,0 -g, -head',
            $this->quoteIfNeeded($this->swetestDir . DIRECTORY_SEPARATOR . 'swetest'),
            $this->quoteIfNeeded($this->epheDir),
            $options,
            $this->longitude,
            $this->latitude
        );
    }

    /** Wraps a path in double quotes only when it contains whitespace. */
    private function quoteIfNeeded(string $path): string
    {
        return preg_match('/\s/', $path) === 1 ? '"' . $path . '"' : $path;
    }
}
