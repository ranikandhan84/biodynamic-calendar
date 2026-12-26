<?php
/**
 * Yearly summary table: one row per month listing the key days and the days to avoid.
 */

/**
 * Groups the entries of a month by event tag and removes the tag from the text.
 *
 * @param list<string> $entries Event strings "<local time>_<Tag>".
 * @param list<string> $tags    Tags to collect, e.g. ['Amavasai', 'Powernami'].
 * @return array<string,string> Tag => times joined with "<br />" (empty string if none).
 */
function groupEventTimesByTag(array $entries, array $tags): array
{
    $grouped = array_fill_keys($tags, []);
    foreach ($entries as $entry) {
        foreach ($tags as $tag) {
            if (str_contains($entry, $tag)) {
                $grouped[$tag][] = str_replace('_' . $tag, '', $entry);
                break;
            }
        }
    }
    return array_map(static fn(array $times): string => implode('<br />', $times), $grouped);
}

/**
 * Builds the complete summary table.
 *
 * @param array        $yearData   Year data (see src/functions.php).
 * @param list<string> $monthKeys  Result of buildMonthKeys().
 * @param string       $headerHtml Opening <table>, header rows and <thead> (templates/summary_header.php).
 * @return string HTML of the table.
 */
function renderSummaryTable(array $yearData, array $monthKeys, string $headerHtml): string
{
    $html = $headerHtml;
    foreach (displayedMonthKeys($monthKeys) as $rowIndex => $monthKey) {
        $monthData = $yearData[$monthKey];
        [$monthNumber, $monthYear] = explode('.', $monthKey);
        $good = groupEventTimesByTag($monthData['Good'], ['Amavasai', 'Powernami', 'UpDay', 'DnDay']);
        $bad  = groupEventTimesByTag($monthData['Bad'], ['UpNode', 'DnNode', 'Apogee', 'Perigee']);

        $html .= ' <tr  style="background-color:#' . ($rowIndex % 2 === 0 ? 'ccfcb3' : 'ffffff') . ';" nobr="true">';
        $html .= '  <td width="100">' . t('month.' . (int) $monthNumber) . ' ' . $monthYear . '</td>';
        $columns = [
            implode('<br />', $monthData['SaturnOppMoon']),
            $good['UpDay'], $good['DnDay'], $good['Amavasai'], $good['Powernami'],
            $bad['UpNode'], $bad['DnNode'], $bad['Apogee'], $bad['Perigee'],
        ];
        $html .= '<td width="90">' . implode('</td><td width="90">', $columns) . '</td>' . "\n" . '</tr>';
    }
    return $html . '</table>';
}
