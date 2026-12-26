<?php
/**
 * Moon declination chart shown above each month.
 *
 * The chart is plain SVG built by the small functions below (no chart library):
 *   - a green curve for the Moon's declination over the month, redrawn in red for descending days,
 *   - the day numbers on a horizontal axis, with the title ("Days") at the bottom centre,
 *   - one marker per astronomical event: a symbol above the axis and its name written upwards below it.
 *     When a day has two or more events, their symbols are stacked above each other and their names
 *     are written side by side, so nothing overlaps.
 *
 * Needs (loaded before): src/functions.php (CHART_COLOR_*, splitByKeyGaps).
 */

/** Size of the SVG in pixels (it is scaled to the page width by CSS). */
const CHART_WIDTH  = 1470;
const CHART_HEIGHT = 350;

/** Free space around the plot area, in pixels. */
const CHART_MARGIN_LEFT   = 55;
const CHART_MARGIN_RIGHT  = 30;
const CHART_MARGIN_TOP    = 25;
const CHART_MARGIN_BOTTOM = 50;

/** The vertical scale shows -CHART_MAX_DEGREE .. +CHART_MAX_DEGREE degrees. */
const CHART_MAX_DEGREE = 35;

/** Rotated event names: font size, baseline of their first letter, and the length (px) available above it. */
const CHART_LABEL_SIZE       = 13;
const CHART_LABEL_START_Y    = 328;
const CHART_LABEL_MAX_LENGTH = 135;

/** Height (px) taken by one stacked symbol, and width (px) taken by one rotated name. */
const CHART_SYMBOL_STACK_STEP = 40;
const CHART_LABEL_STACK_STEP  = 20;

/**
 * Escapes text for use inside SVG markup.
 */
function svgText(string $text): string
{
    return htmlspecialchars($text, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

/**
 * SVG <text> element.
 *
 * @param string $extra Extra attributes, e.g. a transform.
 */
function svgTextElement(string $text, float $x, float $y, int|float $size, string $color, string $font, string $anchor, string $extra = ''): string
{
    return sprintf(
        '<text x="%.2f" y="%.2f" font-family="%s" font-size="%s" fill="%s" text-anchor="%s" %s>%s</text>',
        $x, $y, $font, $size, $color, $anchor, $extra, svgText($text)
    );
}

/**
 * SVG path of a smooth curve through the given points (cubic Bezier segments;
 * the control points follow the direction of the neighbouring points).
 *
 * @param list<array{0:float,1:float}> $points Pixel positions, left to right.
 */
function buildSmoothPath(array $points): string
{
    $smoothing = 10;                                  // higher = closer to straight segments
    $path = sprintf('M %.2f,%.2f', $points[0][0], $points[0][1]);
    for ($i = 0; $i < count($points) - 1; $i++) {
        $before = $points[$i - 1] ?? $points[$i];
        $from   = $points[$i];
        $to     = $points[$i + 1];
        $after  = $points[$i + 2] ?? $to;
        $path  .= sprintf(
            ' C %.2f,%.2f %.2f,%.2f %.2f,%.2f',
            $from[0] + ($to[0] - $before[0]) / $smoothing, $from[1] + ($to[1] - $before[1]) / $smoothing,
            $to[0] - ($after[0] - $from[0]) / $smoothing,  $to[1] - ($after[1] - $from[1]) / $smoothing,
            $to[0], $to[1]
        );
    }
    return $path;
}

/**
 * HTML of the Moon declination chart of one month.
 *
 * @param array $dayIndex Result of buildMonthDayIndex() for the month
 *                        (uses 'moonDegrees' = list of [day, degree] and 'descendingDegrees' = day => degree).
 * @param list<array{day:int,symbol:string,font:string,symbolColor:string,label:string,labelColor:string,symbolSize:float,labelSize:int}> $markers
 *                        Result of buildChartMarkers() for all days of the month.
 * @return string HTML (inline SVG inside a div).
 */
function renderMoonDegreeChart(array $dayIndex, array $markers): string
{
    $degrees = [];                                       // day => degree
    foreach ($dayIndex['moonDegrees'] as [$day, $degree]) {
        $degrees[$day] = $degree;
    }
    $firstDay = $degrees ? min(array_keys($degrees)) : 1;
    $lastDay  = $degrees ? max(array_keys($degrees)) : 1;

    $plotLeft   = CHART_MARGIN_LEFT;
    $plotRight  = CHART_WIDTH - CHART_MARGIN_RIGHT;
    $plotTop    = CHART_MARGIN_TOP;
    $plotBottom = CHART_HEIGHT - CHART_MARGIN_BOTTOM;
    $axisY      = ($plotTop + $plotBottom) / 2;          // the 0 degree line

    // day / degree -> pixel position
    $xOf = static fn(float $day): float => $lastDay === $firstDay
        ? $plotLeft
        : $plotLeft + ($day - $firstDay) / ($lastDay - $firstDay) * ($plotRight - $plotLeft);
    $yOf = static fn(float $degree): float => $axisY - $degree / CHART_MAX_DEGREE * ($plotBottom - $plotTop) / 2;

    $svg = '';

    // ---- vertical scale: limits and title ----
    $svg .= svgTextElement((string) CHART_MAX_DEGREE, 45, $plotTop + 5, 14, 'black', 'freeserif', 'end');
    $svg .= svgTextElement((string) -CHART_MAX_DEGREE, 45, $plotBottom + 5, 14, 'black', 'freeserif', 'end');
    $svg .= svgTextElement(t('chart.moon_degree'), 20, $axisY, 14, 'black', 'freeserif', 'middle',
        sprintf('transform="rotate(270, 20, %.2f)"', $axisY));

    // ---- horizontal axis with the day numbers ----
    $svg .= sprintf('<line x1="%d" y1="%.2f" x2="%d" y2="%.2f" stroke="black"/>', $plotLeft, $axisY, $plotRight, $axisY);
    for ($day = $firstDay; $day <= $lastDay; $day++) {
        $x = $xOf($day);
        $svg .= sprintf('<line x1="%.2f" y1="%.2f" x2="%.2f" y2="%.2f" stroke="black"/>', $x, $axisY, $x, $axisY - 5);
        $svg .= svgTextElement((string) $day, $x, $axisY + 25, 14, 'black', 'freeserif', 'middle');
    }
    $svg .= svgTextElement(t('chart.days'), ($plotLeft + $plotRight) / 2, CHART_HEIGHT - 4, 14, 'black', 'freeserif', 'middle');

    // ---- curve: green for the whole month, red on top for the descending days ----
    $toPixels = static function (array $series) use ($xOf, $yOf): array {
        $points = [];
        foreach ($series as $day => $degree) {
            $points[] = [$xOf($day), $yOf($degree)];
        }
        return $points;
    };
    if (count($degrees) > 1) {
        $svg .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-width="5"/>',
            buildSmoothPath($toPixels($degrees)), CHART_COLOR_GREEN);
    }
    foreach (splitByKeyGaps($dayIndex['descendingDegrees']) as $run) {
        if (count($run) > 1) {
            $svg .= sprintf('<path d="%s" fill="none" stroke="%s" stroke-width="5"/>',
                buildSmoothPath($toPixels($run)), CHART_COLOR_RED);
        }
    }

    // ---- event markers; the n-th marker of a day goes one step up (symbol) / right (name) ----
    $markersOfDay = [];
    foreach ($markers as $marker) {
        $markersOfDay[$marker['day']][] = $marker;
    }
    foreach ($markersOfDay as $day => $dayMarkers) {
        $x = $xOf($day);
        foreach ($dayMarkers as $position => $marker) {
            $symbolY = $axisY - 22 - $position * CHART_SYMBOL_STACK_STEP;
            $svg .= svgTextElement($marker['symbol'], $x, $symbolY, $marker['symbolSize'],
                $marker['symbolColor'], $marker['font'], 'middle');

            // the name is written upwards, starting at the bottom of the chart; the font is
            // reduced when the name would run up into the day numbers
            $labelX    = $x + 6 + $position * CHART_LABEL_STACK_STEP;
            $labelSize = min(CHART_LABEL_SIZE, CHART_LABEL_MAX_LENGTH / max(1, mb_strlen($marker['label']) * 0.55));
            $svg .= svgTextElement($marker['label'], $labelX, CHART_LABEL_START_Y, max(9, round($labelSize, 1)),
                $marker['labelColor'], 'freeserif', 'start',
                sprintf('transform="rotate(-90, %.2f, %.2f)"', $labelX, CHART_LABEL_START_Y));
        }
    }

    $svg = sprintf('<svg xmlns="http://www.w3.org/2000/svg" width="%d" height="%d" viewBox="0 0 %d %d">'
        . '<rect width="%d" height="%d" fill="white"/>%s</svg>',
        CHART_WIDTH, CHART_HEIGHT, CHART_WIDTH, CHART_HEIGHT, CHART_WIDTH, CHART_HEIGHT, $svg);

    return <<<HTML
<div class="section">
    <div class="chart">{$svg}</div>
</div>
HTML;
}
