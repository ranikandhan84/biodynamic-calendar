<?php
/**
 * Cover + usage pages. Expects: $translate (translator), $calendarYear, $observerLatitude, $observerLongitude,
 * $placeName, $locationTextKey, $zodiacSigns
 * Returns an HTML string for mPDF.
 */
return <<<HTML
<!DOCTYPE html>
<html>
<head>
    <style>
        header {
            position: fixed;
            top: -30px;
            left: 0;
            right: 0;
            height: 30px;
            background-color: #f4f4f4;
            text-align: center;
            line-height: 30px;
            font-weight: bold;
            font-size: 14px;
        }

        footer {
            position: fixed;
            bottom: 100px;
            left: 0;
            right: 0;
            height: 20px;
            background-color: #f4f4f4;
            text-align: center;
            line-height: 20px;
            font-size: 18px;
        }

        .chart {
            width: 100%;
            height: 300px;
            border: 1px dashed black;
            text-align: center;
            line-height: 300px;
            font-size: 16px;
            color: #999;
            margin-bottom: 15px;
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 15px;
        }

        table, th, td {
            border: 1px solid #000000;
        }

        table.noborder, th.noborder, td.noborder {
            border: 0px solid #000000;
        }

        th, td {
            padding: 8px;
            text-align: left;
        }

        th {
            background-color: #f4f4f4;
        }
.centre-align {
    padding: 10px;
    border: 1px dashed gray;
    display: table-cell;
    text-align: left;
    vertical-align: top;
}
    .table td, .table th {
        font-size: 14px;
    }

.content {
    background-color: #ffffff;
    display: inline-block;
    vertical-align: top; /* Removes the extra white space below the baseline */
}
/*        table {
            border-collapse: collapse;
        }

        th, td {
            border: 1px solid black;
            padding: 8px;
        }

        th {
            background-color: #FFFF00;
        }*/
p.small {
  line-height: 1.1;
  font-family:freeserif;text-align:justify;font-size:100%;padding:2;margin:0;
}
p.nopading {
  line-height: 1;
  font-family:freeserif;text-align:justify;font-size:100%;padding:0;margin:0;
}
p.indent {
  text-indent: 50px;
}

p.bigheading{
line-height: 1.1;padding:2;margin:0;font-family:freeserif;text-align:center;font-size:250%;
}
p.smallheading{
line-height: 1.1;padding:2;margin:0;font-family:freeserif;text-align:center;font-size:125%;
}
img.rasi{
width:60px;height:60px;
}
img.table_rasi{
width:60px;height:60px;
}

@page { sheet-size: A4;
    margin-top: 2.54cm;
    margin-bottom: 2.54cm;
    margin-left: 2.54cm;
    margin-right: 2.54cm;}

@page bigger { sheet-size: 420mm 370mm; }

@page toc { sheet-size: A2;
    margin-top: 2.54cm;
    margin-bottom: 2.54cm;
    margin-left: 2.54cm;
    margin-right: 2.54cm;
}

@page aa { sheet-size: A4-L;
    margin-top: 2.54cm;
    margin-bottom: 2.54cm;
    margin-left: 2.54cm;
    margin-right: 2.54cm;
}

h1.bigsection {
        page-break-before: always;
        page: bigger;
}
    </style>
</head>
<body>

<p class="bigheading">{$translate('intro.title', ['year' => $calendarYear])}</p>

<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td class='noborder' ><img src="images/stainer.png" style="width:90px;height:90px;"/></td>
    <td class='noborder' ><p style="font-family:freeserif;text-align:center;font-size:120%;">{$translate('intro.steiner_role')}<br/>{$translate('person.steiner')}<br/>(1861 - 1925)</p></td>
  </tr>
  <tr>
    <td class='noborder' ><img src="images/mariya.png" style="width:90px;height:90px;"/></td>
    <td class='noborder' ><p style="font-family:freeserif;text-align:center;font-size:120%;">{$translate('intro.thun_role')}<br/>{$translate('person.thun')}<br/>(1912 - 2012)</p></td>
  </tr>
  <tr>
    <td class='noborder' ><img src="images/piractor.png" style="width:90px;height:90px;"/></td>
    <td class='noborder' ><p style="font-family:freeserif;text-align:center;font-size:100%;">{$translate('intro.proctor_role')}</p><p style="font-family:freeserif;text-align:center;font-size:120%;">{$translate('person.proctor')}<br/>(1928 - 2018)</p></td>
  </tr>
</table>

<p  class="small indent">{$translate('intro.foreword_1')}</p>

<p class="small indent">{$translate('intro.foreword_2')}</p>

<p class="small indent">{$translate('intro.foreword_3')}</p>

<p class="small indent">{$translate('intro.foreword_4')}</p>

<p class="small indent">{$translate('intro.foreword_5')}</p>

<p class="small indent">{$translate('intro.foreword_6')}</p>

   <pageheader name="myHeader1" content-center="My document1" header-style="font-weight: bold;" line="on" />

    <htmlpageheader name="myHeader2">

    <div style="text-align: center; font-weight: bold;">
        My document2
    </div>

    </htmlpageheader>

<pagebreak  />

<p class="smallheading">{$translate('usage.title', ['year' => $calendarYear])}</p>
<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td class='noborder'><img width="100px" height="100px" src="images/url.png"></img></td>
    <td class='noborder'><p class="small">{$translate($locationTextKey, ['place' => $placeName, 'lat' => $observerLatitude, 'lon' => $observerLongitude])}</p>
<p class="small">{$translate('usage.basis')}</p>
<p class="small">{$translate('usage.video_qr')}</p>
</td>
  </tr>
</table>

<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td class='noborder'><img src="images/dhanavel.png" style="width:100px;height:100px;"/></td>
    <td class='noborder'><p class="small">{$translate('usage.designed_by')}</p>
<p class="small">{$translate('usage.designer_name')}</p>
<p class="small">{$translate('usage.designer_country')}</p>
<p class="small">{$translate('usage.designer_member')}</p>
</td>
<td class='noborder'><p class="small">{$translate('usage.dedication')}</p>
<p class="small">{$translate('usage.dedication_line')}</p>
<p class="small">{$translate('usage.dedication_name')}</p>
</td>
  </tr>
</table>




<p class="smallheading">{$translate('zodiac.heading')}</p>
<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td style="width:15%;"><img class="rasi" src="images/01.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['01'][0]}</span> <span >{$zodiacSigns['01'][1]}</span>
    </td>
    <td style="width:15%;"><img class="rasi" src="images/05.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['05'][0]}</span> <span >{$zodiacSigns['05'][1]}</span>
    </td>
    <td style="width:15%;"><img class="rasi" src="images/09.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['09'][0]}</span> <span >{$zodiacSigns['09'][1]}</span>
    </td>

    <td style="width:15%;"><img class="rasi" src="images/Fruit.png"/><br/><span>{$translate('crop.fruit')}</span></td>

    <td><p class="small">{$translate('crop.fruit_examples')}</p></td>
  </tr>
  <tr>
    <td><img class="rasi" src="images/02.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['02'][0]}</span> <span >{$zodiacSigns['02'][1]}</span>
    </td>
    <td><img class="rasi" src="images/06.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['06'][0]}</span> <span >{$zodiacSigns['06'][1]}</span>
    </td>
    <td><img class="rasi" src="images/10.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['10'][0]}</span> <span >{$zodiacSigns['10'][1]}</span>
    </td>

    <td><img class="rasi" src="images/Root.png"/><br/><span>{$translate('crop.root')}</span></td>

    <td><p class="small">{$translate('crop.root_examples')}</p>
</td>
  </tr>
  <tr>
    <td><img class="rasi" src="images/03.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['03'][0]}</span> <span >{$zodiacSigns['03'][1]}</span>
    </td>
    <td><img class="rasi" src="images/07.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['07'][0]}</span> <span >{$zodiacSigns['07'][1]}</span>
    </td>
    <td><img class="rasi" src="images/11.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['11'][0]}</span> <span >{$zodiacSigns['11'][1]}</span>
    </td>

    <td><img class="rasi" src="images/Flower.png"/><br/><span>{$translate('crop.flower')}</span></td>

    <td><p class="small">{$translate('crop.flower_examples')}</p></td>
  </tr>
  <tr>
    <td><img class="rasi" src="images/04.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['04'][0]}</span> <span >{$zodiacSigns['04'][1]}</span>
    </td>
    <td><img class="rasi" src="images/08.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['08'][0]}</span> <span style="font-size:80%;">{$zodiacSigns['08'][1]}</span>
    </td>
    <td><img class="rasi" src="images/12.png"/><br/>
    <span style="font-family:widget;">{$zodiacSigns['12'][0]}</span> <span >{$zodiacSigns['12'][1]}</span>
    </td>

    <td><img class="rasi" src="images/Leaf.png"/><br/><span>{$translate('crop.leaf')}</span></td>

    <td><p class="small">{$translate('crop.leaf_examples')}</p></td>
  </tr>
</table>
<pagebreak  />

<p class="smallheading">{$translate('notable.heading')}</p>
<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
	<td style="width:15%;"><span style="font-family:widget;font-size:200%;">B"G</span></td>
    <td style="width:22%;"><p class="nopading">{$translate('term.moon_opp_saturn')}</p></td>
    <td><p class="nopading">{$translate('notable.moon_opp_saturn_text')}</p></td>
  </tr>
  <tr>
	<td><span style="font-family:freeserif;font-size:300%;">○</span></td>
    <td><p class="nopading">{$translate('term.full_moon')}</p></td>
    <td><p class="nopading">{$translate('notable.full_moon_text')}</p></td>
  </tr>
  <tr>
	<td><span style="font-family:freeserif;font-size:300%;">●</span></td>
    <td><p class="nopading">{$translate('term.new_moon')}</p></td>
    <td><p class="nopading">{$translate('notable.new_moon_text')}</p></td>
  </tr>
</table>

<p class="smallheading">{$translate('legend.heading')}</p>

<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td style="width:25%;"><p class="small">{$translate('legend.moon_highest')}</p></td>
    <td><p class="small">{$translate('legend.moon_highest_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('term.descending_day')}</p></td>
    <td><p class="small">{$translate('legend.descending_day_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('legend.day_change')}</p></td>
    <td><p class="small">{$translate('legend.day_change_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('legend.moon_lowest')}</p></td>
    <td><p class="small">{$translate('legend.moon_lowest_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('term.ascending_day')}</p></td>
    <td><p class="small">{$translate('legend.ascending_day_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('term.sun')}</p></td>
    <td><p class="small">{$translate('legend.sun_text')}</p></td>
  </tr>
</table>

{$translate('header.avoid_days')}
<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td style="width:25%;"><p class="small">{$translate('legend.nodes')}
</p></td>
    <td><p class="small">{$translate('legend.nodes_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('legend.apogee')}</p></td>
    <td><p class="small">{$translate('legend.apogee_text')}</p></td>
  </tr>
  <tr>
    <td><p class="small">{$translate('legend.perigee')}</p></td>
    <td><p class="small">{$translate('legend.perigee_text')}</p></td>
  </tr>
</table>

<table style="width:100%;  border: 0px white;border-collapse: collapse;" >
  <tr>
    <td style="width:25%;"><p class="small">{$translate('legend.apogee_note')}</p>
<p class="small">References:</p>
<p class="small">Maria Thun: ".....around apogee the Moon stimulates flowering and fruiting"</p>
<p class="small">Biodynamics New Zealand: "Apogee is a good time to sow potatoes but for other root and lead crops like carrot and spinach risk growing too quickly and going to seed"</p>
<p class="small">Sherry, American Biodynamic calendar maker: "Apogee is the time when in its elliptical orbit the Moon is farthest from the earth. The pull of the lunar forces away from the Earth can cause plants sown at this time to send up a flower stalk earlier than usual. This is not a problem when sowing flowering or fruiting crops..."</p><p class="small">
Château Monty, France: "The Moon's furthest point from Earth or apogee is said to bring a 'summer' mood because the Moon's 'watery' effect is weakest (tides are weaker). Some Biodynamic gardeners believe Apogee Moon is the best time to sow potatoes (better storage potential), but other root or leaf crops like carrots or lettuce sown then are said to risk shooting up and running to seed (bolting) too quickly (inner dryness). The apogee moon's "summer" influences are said to make it a good time to harvest fruit crops like tomatoes, aubergines or apples for more concentrated, less 'watery' flavours, and to cut mature pumpkins ready for drying outside."</p></td>
  </tr>
</table>

<tocpagebreak page-selector="aa" toc-page-selector="aa" />




<p class="smallheading">{$translate('diagram.caption_1')}</p>
<p class="smallheading">{$translate('diagram.caption_2')}</p>
<img src='images/details.jpg' style='width:700px;height:500px;'/>
<tocpagebreak page-selector="aa" toc-page-selector="aa" />

HTML;
