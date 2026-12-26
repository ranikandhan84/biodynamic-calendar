<?php
/**
 * Monthly calendar grid - renders one table cell per day.
 *
 * Layout of a day cell (top to bottom):
 *   1. day number | up/down box | picture of the zodiac sign
 *   2. zodiac symbol | zodiac name | time the Moon enters that sign
 *   3. crop-type picture(s) (Fruit / Root / Flower / Leaf); when the sign changes
 *      during the day: previous type "until" + new type "from", each with a caption
 *   4. events of the day: new/full Moon, nodes, apogee, perigee, Moon opposite Saturn ...
 *
 * Needs (loaded before): src/functions.php (buildChartMarkers, moonDirectionGlyph)
 * and src/I18n.php (t()).
 */

// ---- Look & feel: change sizes / colours here ----------------------------------
const CELL_ZODIAC_PX    = 42;          // zodiac picture, top right
const CELL_PLANT_PX     = 42;          // Fruit / Root / Flower / Leaf pictures
const CELL_BORDER       = '#b5b5b5';
const CELL_NUMBER_COLOR = '#2F5496';
const CELL_HEAD_BG      = '#385723';   // weekday header row
const CELL_DOWN_BG      = '#FFE699';   // descending-day box
const CELL_UP_BG        = '#B4C7E7';   // ascending-day box
/** true: apogee is an avoid day for every crop type; false: only for Root / Leaf days. */
const CELL_APOGEE_AVOIDS_ALL_CROPS = true;
const CELL_AVOID_COLOR  = '#E74C3C';
const CELL_NODE_COLOR   = '#E67E22';
const CELL_GOOD_COLOR   = '#27AE60';

/** Inline style that removes the global table borders / padding for nested layout tables. */
const CELL_RESET = 'border:0;padding:0;';

/**
 * Part of the day used in the "until 6:27 / from 6:28" captions.
 *
 * @param int $hour Hour of the day, 0-23.
 * @return string Last part of the language key "daypart.<name>".
 */
function getDayPartKey(int $hour): string
{
    return match (true) {
        $hour < 4  => 'night',
        $hour < 6  => 'dawn',
        $hour < 12 => 'morning',
        $hour < 16 => 'noon',
        $hour < 18 => 'afternoon',
        $hour < 21 => 'evening',
        default    => 'night',
    };
}

/**
 * Caption under a crop picture on a day when the Moon changes sign.
 *
 * @param string $signChangeTime Date and time of the sign change, "Y-m-d H:i".
 * @param string $direction      'until' (previous sign, ends one minute before the change)
 *                               or 'from' (new sign, starts at the change).
 * @return string Translated text, e.g. "until 6:27 PM" / "மாலை 6:28 முதல்".
 */
function buildSignChangeCaption(string $signChangeTime, string $direction): string
{
    $moment = new DateTime($signChangeTime);
    if ($direction === 'until') {
        $moment->modify('-1 minute');
    }
    return t($direction === 'until' ? 'cell.until' : 'cell.from', [
        'daypart' => t('daypart.' . getDayPartKey((int) $moment->format('G'))),
        'time'    => $moment->format('g:i'),
        'ampm'    => $moment->format('A'),
    ]);
}

/**
 * Path (relative to assets/) of a crop picture.
 * With $greyscale a grey copy is returned; it is generated once with GD into
 * assets/images/_grey/ (git-ignored). Falls back to the coloured picture if GD or
 * the source file is not available.
 *
 * @param string $imageName 'Fruit', 'Root', 'Flower' or 'Leaf'.
 */
function resolveCropImage(string $imageName, bool $greyscale = false): string
{
    $relativePath = "images/$imageName.png";
    if (!$greyscale || !function_exists('imagecreatefrompng')) {
        return $relativePath;
    }
    $projectRoot = dirname(__DIR__);
    $source      = "$projectRoot/assets/$relativePath";
    $target      = "$projectRoot/assets/images/_grey/$imageName.png";
    if (!is_file($source)) {
        return $relativePath;
    }
    if (!is_file($target) || filemtime($target) < filemtime($source)) {
        if (!is_dir(dirname($target)) && !@mkdir(dirname($target), 0775, true)) {
            return $relativePath;
        }
        $image = @imagecreatefrompng($source);
        if (!$image) {
            return $relativePath;
        }
        imagealphablending($image, false);
        imagesavealpha($image, true);
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        imagepng($image, $target);
    }
    return "images/_grey/$imageName.png";
}

/**
 * Collects every moment the Moon enters a zodiac sign, oldest first.
 *
 * @param array $yearData Year data (see src/functions.php).
 * @return list<array{dt:string,type:string,sign:string}> dt = "Y-m-d H:i" (local time),
 *         type = crop type ('Fruit'...), sign = sign number "01".."12".
 */
function buildSignChangeList(array $yearData): array
{
    $changes = [];
    foreach ($yearData as $monthData) {
        foreach ($monthData['plantType'] ?? [] as $entry) {
            $parts = explode('_', (string) $entry);                // "20.12.2026 07:13 AM_Root_02"
            if (count($parts) !== 3) {
                continue;
            }
            $moment = DateTime::createFromFormat('d.m.Y h:i A', trim($parts[0]));
            if ($moment) {
                $changes[] = ['dt' => $moment->format('Y-m-d H:i'), 'type' => $parts[1], 'sign' => $parts[2]];
            }
        }
    }
    usort($changes, static fn(array $a, array $b): int => strcmp($a['dt'], $b['dt']));
    return $changes;
}

/**
 * Moon sign at the start of a day and the sign change during that day (if any).
 *
 * @param list<array{dt:string,type:string,sign:string}> $signChanges Result of buildSignChangeList().
 * @param string $date Day as "Y-m-d".
 * @return array{0:?array,1:?array} [sign at 00:00, sign change during the day or null].
 */
function getSignStateForDay(array $signChanges, string $date): array
{
    $signAtStart = $changeToday = null;
    foreach ($signChanges as $change) {
        if (strcmp($change['dt'], "$date 00:00") < 0) {
            $signAtStart = $change;
        } elseif (substr($change['dt'], 0, 10) === $date) {
            $changeToday = $change;
        }
    }
    return [$signAtStart, $changeToday];
}

/**
 * Extracts the events of one day (everything except the sign changes), sorted by time.
 *
 * @param list<string> $dayEvents Event strings of the day, "<local time>_<Tag>".
 * @return list<array{type:string,time:string}> type = event tag, time = "H:i" (24 hour).
 */
function extractDayEvents(array $dayEvents): array
{
    $knownTags = ['SaturnOppMoon', 'Powernami', 'Amavasai', 'DnDay', 'UpDay', 'DnNode', 'UpNode', 'Apogee', 'Perigee'];
    $events = [];
    foreach ($dayEvents as $entry) {
        $parts = explode('_', (string) $entry);                    // "20.12.2026 07:13 AM_Apogee"
        if (count($parts) !== 2 || !in_array($parts[1], $knownTags, true)) {
            continue;
        }
        $moment = DateTime::createFromFormat('d.m.Y h:i A', trim($parts[0]));
        if ($moment) {
            $events[] = ['type' => $parts[1], 'time' => $moment->format('H:i')];
        }
    }
    usort($events, static fn(array $a, array $b): int => strcmp($a['time'], $b['time']));
    return $events;
}

/**
 * Is a crop picture shown greyed out ("avoid farm work") on this day?
 * Rules from the legend of the calendar:
 *   - lunar nodes and perigee: avoid work, every picture is grey;
 *   - apogee: avoid for every crop type (or only Root / Leaf if CELL_APOGEE_AVOIDS_ALL_CROPS is false).
 *
 * @param string $cropType 'Fruit', 'Root', 'Flower' or 'Leaf'.
 * @param list<array{type:string,time:string}> $events Result of extractDayEvents().
 */
function isCropAvoided(string $cropType, array $events): bool
{
    foreach ($events as $event) {
        if (in_array($event['type'], ['DnNode', 'UpNode', 'Perigee'], true)) {
            return true;
        }
        if ($event['type'] === 'Apogee' && (CELL_APOGEE_AVOIDS_ALL_CROPS || in_array($cropType, ['Root', 'Leaf'], true))) {
            return true;
        }
    }
    return false;
}

/**
 * HTML of the event block at the bottom of a day cell: label on the left,
 * symbol and time on the right, one row per event.
 *
 * @param list<array{type:string,time:string}> $events    Result of extractDayEvents().
 * @param list<string>                         $cropTypes Crop types shown that day (decides whether
 *                                                        the apogee label carries "(avoid)").
 */
function renderDayEvents(array $events, array $cropTypes): string
{
    $apogeeIsAvoided = CELL_APOGEE_AVOIDS_ALL_CROPS || (bool) array_intersect($cropTypes, ['Root', 'Leaf']);
    $avoidNote = '<br/>' . t('cell.avoid');
    $html = '';
    foreach ($events as $event) {
        switch ($event['type']) {
            case 'SaturnOppMoon':
                $label  = t('term.moon_opp_saturn');
                $symbol = '<span style="font-family:widget;font-size:20pt;color:' . CELL_GOOD_COLOR . ';">B"G</span>';
                break;
            case 'Powernami':
                $label  = t('term.full_moon');
                $symbol = '<span style="font-family:freeserif;font-size:20pt;">○</span>';
                break;
            case 'Amavasai':
                $label  = t('term.new_moon');
                $symbol = '<span style="font-family:freeserif;font-size:20pt;">●</span>';
                break;
            case 'DnDay':
                $label  = t('cell.dn_day_start');
                $symbol = '<img src="images/DnDay.png" style="width:30px;"/>';
                break;
            case 'UpDay':
                $label  = t('cell.up_day_start');
                $symbol = '<img src="images/UpDay.png" style="width:30px;"/>';
                break;
            case 'DnNode':
                $label  = t('term.descending_node') . $avoidNote;
                $symbol = '<span style="font-family:widget;font-size:20pt;color:' . CELL_NODE_COLOR . ';">M</span>';
                break;
            case 'UpNode':
                $label  = t('term.ascending_node') . $avoidNote;
                $symbol = '<span style="font-family:widget;font-size:20pt;color:' . CELL_NODE_COLOR . ';">L</span>';
                break;
            case 'Apogee':
                $label  = t('term.apogee') . ($apogeeIsAvoided ? $avoidNote : '');
                $symbol = '<b style="font-size:15pt;' . ($apogeeIsAvoided ? 'color:' . CELL_AVOID_COLOR . ';' : '') . '">Ag</b>';
                break;
            case 'Perigee':
                $label  = t('term.perigee') . $avoidNote;
                $symbol = '<b style="font-size:15pt;color:' . CELL_AVOID_COLOR . ';">Pg</b>';
                break;
            default:
                continue 2;
        }
        $html .= '<table style="width:100%;border:0;margin-top:3px;" cellpadding="0" cellspacing="0"><tr>'
            . '<td style="width:62%;text-align:center;font-size:8pt;' . CELL_RESET . '">' . $label . '</td>'
            . '<td style="text-align:right;' . CELL_RESET . '">' . $symbol
            . '<br/><span style="font-size:9pt;">' . $event['time'] . '</span></td>'
            . '</tr></table>';
    }
    return $html;
}

/**
 * HTML of one day cell (a table <td>).
 *
 * @param int    $day           Day of the month.
 * @param string $date          The day as "Y-m-d".
 * @param list<string> $dayEvents Event strings of the day (see buildMonthDayIndex()).
 * @param string $moonDirection 'U' ascending, 'D' descending, 'E' changes during the day.
 * @param list<array{dt:string,type:string,sign:string}> $signChanges Result of buildSignChangeList().
 * @param array<string,array{0:string,1:string}> $zodiacSigns Sign number "01".."12" => [symbol letter, name].
 */
function renderDayCell(
    int $day,
    string $date,
    array $dayEvents,
    string $moonDirection,
    array $signChanges,
    array $zodiacSigns
): string {
    [$signAtStart, $changeToday] = getSignStateForDay($signChanges, $date);
    $signAtEnd = $changeToday ?? $signAtStart;             // sign the Moon is in at the end of the day
    $events    = extractDayEvents($dayEvents);

    // ---- 1. number | arrow box | zodiac picture ----
    $boxStyle = match ($moonDirection) {
        'D'     => 'background-color:' . CELL_DOWN_BG . ';',
        'E'     => 'background-color:#D9D2BF;background-gradient:linear ' . CELL_DOWN_BG . ' ' . CELL_UP_BG . ' 0 0.5 1 0.5;',
        default => 'background-color:' . CELL_UP_BG . ';',
    };
    $zodiacImage = $signAtEnd
        ? '<img src="images/' . $signAtEnd['sign'] . '.png" style="width:' . CELL_ZODIAC_PX . 'px;height:' . CELL_ZODIAC_PX . 'px;"/>'
        : '';
    $html = '<table style="width:100%;border:0;" cellpadding="0" cellspacing="0"><tr>'
        . '<td style="width:34%;' . CELL_RESET . '"><span style="font-size:22pt;font-weight:bold;color:' . CELL_NUMBER_COLOR . ';">' . $day . '</span></td>'
        . '<td style="width:34%;text-align:center;' . CELL_RESET . '"><div style="' . $boxStyle . 'text-align:center;padding:2px;">'
        . '<span style="font-size:15pt;">' . moonDirectionGlyph($moonDirection) . '</span></div></td>'
        . '<td style="text-align:right;' . CELL_RESET . '">' . $zodiacImage . '</td>'
        . '</tr></table>';

    $cropTypes = [];
    if ($signAtEnd) {
        // ---- 2. symbol | name | time of entering the sign ----
        $changeClock = $changeToday ? substr($changeToday['dt'], 11) : '';
        $sign = $zodiacSigns[$signAtEnd['sign']];
        $html .= '<table style="width:100%;border:0;" cellpadding="0" cellspacing="0"><tr>'
            . '<td style="width:18%;' . CELL_RESET . '"><span style="font-family:widget;font-size:11pt;">' . $sign[0] . '</span></td>'
            . '<td style="text-align:center;font-size:10pt;' . CELL_RESET . '">' . $sign[1] . '</td>'
            . '<td style="width:22%;text-align:right;font-size:9pt;' . CELL_RESET . '">' . $changeClock . '</td>'
            . '</tr></table>';

        // ---- 3. crop-type picture(s) ----
        $cropImage = static fn(string $type, bool $greyscale): string =>
            '<img src="' . resolveCropImage($type, $greyscale) . '" style="width:' . CELL_PLANT_PX . 'px;height:' . CELL_PLANT_PX . 'px;"/>';
        $captionStyle = 'font-size:6.5pt;';
        $avoidMark    = '';
        $cropTypes    = [$signAtEnd['type']];
        if ($changeToday && $signAtStart) {
            $cropTypes = [$signAtStart['type'], $changeToday['type']];
            $imageCells = '<td style="width:50%;text-align:center;' . CELL_RESET . '">'
                . $cropImage($signAtStart['type'], isCropAvoided($signAtStart['type'], $events))
                . '<br/><span style="' . $captionStyle . '">' . buildSignChangeCaption($changeToday['dt'], 'until') . '</span></td>'
                . '<td style="width:50%;text-align:center;' . CELL_RESET . '">'
                . $cropImage($changeToday['type'], isCropAvoided($changeToday['type'], $events))
                . '<br/><span style="' . $captionStyle . '">' . buildSignChangeCaption($changeToday['dt'], 'from') . '</span></td>';
        } else {
            $imageCells = '<td style="text-align:center;' . CELL_RESET . '">'
                . $cropImage($signAtEnd['type'], isCropAvoided($signAtEnd['type'], $events)) . '</td>';
        }
        // Red "no" sign whenever a crop picture of the day is greyed out (nodes, perigee, apogee on Root / Leaf).
        foreach ($cropTypes as $cropType) {
            if (isCropAvoided($cropType, $events)) {
                $avoidMark = '<td style="width:14px;text-align:right;vertical-align:top;' . CELL_RESET . '">'
                    . '<span style="font-family:freeserif;font-size:14pt;color:' . CELL_AVOID_COLOR . ';">⊘</span></td>';
                break;
            }
        }
        $html .= '<table style="width:100%;border:0;margin-top:3px;" cellpadding="0" cellspacing="0"><tr>'
            . $imageCells . $avoidMark . '</tr></table>';
    }

    // ---- 4. events ----
    $html .= renderDayEvents($events, $cropTypes);

    return '<td style="width:14.28%;vertical-align:top;padding:4px;border:1px solid ' . CELL_BORDER . ';">' . $html . '</td>';
}

/**
 * HTML of the whole month table (weekday header + one cell per day).
 * Also collects the chart markers of every day.
 *
 * @param int   $month       Month number 1-12.
 * @param int   $year        Four digit year.
 * @param array $dayIndex    Result of buildMonthDayIndex() for this month.
 * @param array $chartMarkers Chart markers (see buildChartMarkers()); receives the markers of all days (by reference).
 * @param list<array{dt:string,type:string,sign:string}> $signChanges Result of buildSignChangeList().
 * @param array<string,array{0:string,1:string}> $zodiacSigns Sign number "01".."12" => [symbol letter, name].
 */
function renderMonthGrid(
    int $month,
    int $year,
    array $dayIndex,
    array &$chartMarkers,
    array $signChanges,
    array $zodiacSigns
): string {
    $firstOfMonth = mktime(0, 0, 0, $month, 1, $year);
    $daysInMonth  = (int) date('t', $firstOfMonth);
    $firstWeekday = (int) date('N', $firstOfMonth);            // 1 = Monday ... 7 = Sunday
    $border       = 'border:1px solid ' . CELL_BORDER . ';';

    $html = '<table style="width:100%;border-collapse:collapse;font-family:freeserif;" cellpadding="0" cellspacing="0">';
    $html .= '<thead><tr>';
    for ($weekday = 1; $weekday <= 7; $weekday++) {
        $html .= '<td style="font-family:freeserif;width:14.28%;background-color:' . CELL_HEAD_BG . ';color:#ffffff;text-align:center;font-size:12pt;padding:4px;' . $border . '">'
            . t("weekday.$weekday") . '</td>';
    }
    $html .= '</tr></thead><tr>';

    if ($firstWeekday > 1) {
        $html .= '<td colspan="' . ($firstWeekday - 1) . '" style="' . $border . '"><img src="images/calender.png" style="width:200px;height:200px;"/></td>';
    }
    for ($day = 1; $day <= $daysInMonth; $day++) {
        $column    = ($firstWeekday - 1 + $day - 1) % 7;       // 0 = Monday column
        $dayEvents = $dayIndex['events'][$day] ?? [];
        foreach (buildChartMarkers($dayEvents, $day) as $marker) {
            $chartMarkers[] = $marker;
        }
        $date = sprintf('%04d-%02d-%02d', $year, $month, $day);
        $html .= renderDayCell($day, $date, $dayEvents, $dayIndex['moonDirection'][$day] ?? 'U', $signChanges, $zodiacSigns);
        if ($column === 6) {
            $html .= '</tr>' . ($day < $daysInMonth ? '<tr>' : '');
        } elseif ($day === $daysInMonth) {
            $html .= '<td colspan="' . (6 - $column) . '" style="' . $border . '"></td></tr>';
        }
    }
    return $html . '</table>';
}
