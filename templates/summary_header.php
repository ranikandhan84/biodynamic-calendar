<?php
/** Header of the yearly summary table. Expects $translate (translator). Returns an HTML string. */
return <<<EOD

<table style='font-family:"freeserif", Courier, monospace; font-size:150%' border="1" cellpadding="2" cellspacing="2">
<thead>
 <tr style="background-color:#FFFF00;">
  <td style="background-color:#48d1e8;" width="100" align="center" rowspan=3>{$translate('header.month')}</td>
  <td style="background-color:#55ec40;" width="90" align="center" rowspan=2>{$translate('header.special_day')}<br/>{$translate('term.moon_opp_saturn')}</td>
  <td width="366" align="center" colspan=4>{$translate('header.key_days')}</td>
  <td  style="background-color:#FF0000;" width="366" align="center" colspan=4>{$translate('header.avoid_days')}</td>
 </tr>
 <tr style="background-color:#FFFF00;">
  <td width="90" align="center">{$translate('header.up_day_start')}</td>
  <td width="90" align="center">{$translate('header.dn_day_start')}</td>
  <td width="90" align="center">{$translate('term.new_moon')}</td>
  <td width="90" align="center">{$translate('term.full_moon')}</td>
  <td style="background-color:#FF0000;" width="90" align="center">{$translate('term.ascending_node')}</td>
  <td style="background-color:#FF0000;" width="90" align="center">{$translate('term.descending_node')}</td>
  <td style="background-color:#FF0000;" width="90" align="center">{$translate('term.apogee_long')}</td>
  <td style="background-color:#FF0000;" width="90" align="center">{$translate('term.perigee_long')}</td>
 </tr>
 <tr>
  <td width="90" align="center"><span style="font-family:widget;font-size:200%;">B"G</span><br/></td>
  <td width="90" align="center"><img src="images/UpDay.png" /></td>
  <td width="90" align="center"><img src="images/DnDay.png" /></td>
  <td width="90" align="center"><span style="font-family:freeserif;font-size:200%;">●</span></td>
  <td width="90" align="center"><span style="font-family:freeserif;font-size:200%;">○</span></td>
  <td width="90" align="center"><span style="font-family:widget;font-size:200%;">L</span></td>
  <td width="90" align="center"><span style="font-family:widget;font-size:200%;">M</span></td>
  <td width="90" align="center"><span STYLE="font-size:200%;">Ag</span></td>
  <td width="90" align="center"><span STYLE="font-size:200%;">Pg</span></td>
 </tr>
</thead>
EOD;
