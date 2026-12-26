<?php
/**
 * Builds the Biodynamic calendar PDF and returns the mPDF instance.
 * Called by public/index.php (browser) and bin/generate.php (CLI).
 *
 * Page order: cover and usage pages, yearly summary table, then for every month
 * a Moon declination chart followed by the day-by-day calendar grid.
 */

require __DIR__ . '/bootstrap.php';
require __DIR__ . '/chart.php';
require __DIR__ . '/summary.php';
require __DIR__ . '/cell.php';

// ---- Astronomical data: from the cache, or calculated with swetest ----
$yearData = getYearData(
    $ephemeris,
    $calendarYear,
    getYearCacheFile(
        $projectRoot . '/data/cache',
        $calendarYear,
        $config['latitude'],
        $config['longitude'],
        $config['timezone'],
        $config['default_location']
    ),
    $config['refresh']
);

// ---- Cover and usage pages ----
$html = require $projectRoot . '/templates/intro.php';       // uses $translate() for all text

// ---- Yearly summary table ----
$summaryHeader = require $projectRoot . '/templates/summary_header.php';
$html .= renderSummaryTable($yearData, $monthKeys, $summaryHeader);

// ---- One chart + calendar grid per month ----
$signChanges = buildSignChangeList($yearData);               // Moon sign changes, used by the day cells

foreach (displayedMonthKeys($monthKeys) as $monthKey) {
    $html .= '<tocpagebreak page-selector="toc" toc-page-selector="toc" />';

    $monthNumber = (int) substr($monthKey, 0, 2);
    $monthYear   = (int) substr($monthKey, 3, 4);
    $dayIndex    = buildMonthDayIndex($yearData[$monthKey]);
    $chartMarkers = [];

    $monthTitle = '<span  style="font-family:freeserif;font-size:130%;">'
        . t('calendar.month_title', ['month' => t("month.$monthNumber"), 'year' => $monthYear]) . '</span>';
    $monthGrid  = renderMonthGrid($monthNumber, $monthYear, $dayIndex, $chartMarkers, $signChanges, $zodiacSigns);

    $html .= renderMoonDegreeChart($dayIndex, $chartMarkers);
    $html .= $monthTitle . $monthGrid;
}

$html .= '</body>';
$html .= '</html>';

$mpdf->WriteHTML($html);

return $mpdf;
