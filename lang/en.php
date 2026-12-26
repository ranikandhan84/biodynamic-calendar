<?php
/**
 * English - the REFERENCE language file.
 * Every other file in lang/ must define exactly the same message keys
 * (run `php bin/check-lang.php` to verify).
 *
 * - Values may contain simple HTML (<br/>, <b>) because they are placed into the PDF markup.
 * - {placeholders} are replaced at runtime: keep them unchanged in translations.
 * - Terms shared by several places live under term.*
 */
return [
    'meta' => [
        'name'       => 'English',   // language name written in that language
        'name_en'    => 'English',
        'mpdf_mode'  => 'en-GB',   // mPDF "mode" (language-COUNTRY)
        'font'       => 'freeserif',   // default PDF font; must contain the glyphs of this language
        'direction'  => 'ltr',         // 'rtl' for Arabic, Hebrew, Urdu ...
    ],

    'messages' => [

        // ---- intro ----
        'intro.title' => 'Biodynamic Agriculture Calendar {year}',
        'intro.steiner_role' => 'Originator of the philosophy of Biodynamic agriculture',

        // ---- person ----
        'person.steiner' => 'Mr. Rudolf Steiner',

        // ---- intro ----
        'intro.thun_role' => 'Designer of the Biodynamic farming calendar',

        // ---- person ----
        'person.thun' => 'Mrs. Maria Thun',

        // ---- intro ----
        'intro.proctor_role' => 'Who spread Biodynamic agriculture across the length and breadth of India',

        // ---- person ----
        'person.proctor' => 'Mr. Peter Proctor',

        // ---- intro ----
        'intro.foreword_1' => 'In present-day farming the Biodynamic calendar is indispensable. The calendars used since ancient times ordered the way people lived.',
        'intro.foreword_2' => 'In organic farming today, the Biodynamic calendar is a great support for planning key operations according to well-defined rules. It helps to schedule everything systematically, including planting, sowing, disease control and crop improvement.',
        'intro.foreword_3' => 'Climate change caused by global warming is greatly affecting crop seasons. The traditional planting windows and seasons have changed completely.',
        'intro.foreword_4' => 'We are compelled to farm against a background of commercially driven agricultural diversification, population growth, farm mechanisation and unpredictable seasonal change. The resulting crop damage, the use of chemicals for higher yields, and the pest and disease control methods that follow all take humanity far away from nature, and have many adverse side effects on production, on the food that comes from it, and on human health.',
        'intro.foreword_5' => 'At this time, using this Biodynamic calendar helps farmers to reconnect with nature, to change farming practices with concern for society, and to produce living, nutrient-rich food for humankind. The calendar is useful not only in agriculture but also in related industries, particularly in the processing of farm produce.',
        'intro.foreword_6' => 'It is highly commendable that Ir. Mr. Dhanavel Gokulrajan, amid his many commitments, prepares this Biodynamic calendar in a simplified form that farmers can understand. On behalf of the Biodynamic Association of India (BDAI), I am glad to offer him congratulations and thanks for his dedicated work.',

        // ---- usage ----
        'usage.title' => 'Instructions for using the Biodynamic Calendar {year}',
        'usage.location' => 'The times given in this calendar are calculated for {place} ({lat}, {lon}).',
        'usage.location_coordinates' => 'The times given in this calendar are calculated for the location {lat}, {lon}.',
        'usage.basis' => 'This calendar has been calculated and designed on the basis of the concepts established by Mrs. Maria Thun of Germany, the originator of the Biodynamic calendar.',
        'usage.video_qr' => 'Scan this QR code to watch a video on how to use this Biodynamic calendar.',
        'usage.designed_by' => 'Calculated and designed by',
        'usage.designer_name' => 'Ir. Mr. Dhanavel Gokulrajan B.Tech, MS (Netherlands), MBA (Germany)',
        'usage.designer_country' => '(Switzerland)',
        'usage.designer_member' => 'Member - Biodynamic Association of India',
        'usage.dedication' => 'Dedication',
        'usage.dedication_line' => 'To the one who gave me life and knowledge',
        'usage.dedication_name' => 'Mr. Gokulrajan (1958-2020)',

        // ---- zodiac ----
        'zodiac.heading' => 'Zodiac signs and example crops for each',

        // ---- crop ----
        'crop.fruit' => 'Fruit/Seed',
        'crop.fruit_examples' => 'Paddy, sesame, guava, banana, groundnut, cereals, etc.',
        'crop.root' => 'Root',
        'crop.root_examples' => 'Crops that grow below the soil, such as tapioca, elephant-foot yam, taro, carrot, beetroot, turmeric and ginger',
        'crop.flower' => 'Flower',
        'crop.flower_examples' => 'Rose, jasmine, tuberose, cauliflower, etc.',
        'crop.leaf' => 'Leaf/Stem',
        'crop.leaf_examples' => 'Leafy greens, sugarcane, shade trees, etc.',

        // ---- notable ----
        'notable.heading' => 'Notable days',

        // ---- term ----
        'term.moon_opp_saturn' => 'Moon opposite Saturn',

        // ---- notable ----
        'notable.moon_opp_saturn_text' => 'All farm work can be done from 48 to 24 hours before the stated time. BD501 (horn silica) can be sprayed early in the morning.',

        // ---- term ----
        'term.full_moon' => 'Full Moon',

        // ---- notable ----
        'notable.full_moon_text' => 'Liquid manure and Panchagavya can be sprayed. BD501 (horn silica) and CPP (cow pat pit) can also be sprayed.',

        // ---- term ----
        'term.new_moon' => 'New Moon',

        // ---- notable ----
        'notable.new_moon_text' => 'Seed collection. Only tree felling and soil-applied manure may be done.',

        // ---- legend ----
        'legend.heading' => 'Symbols and their meanings',
        'legend.moon_highest' => 'Moon at its highest',
        'legend.moon_highest_text' => 'The ascending day ends and the descending day begins.',

        // ---- term ----
        'term.descending_day' => 'Descending day',

        // ---- legend ----
        'legend.descending_day_text' => 'Mostly work done below the soil: layering, transplanting seedlings, weeding, applying manure to the soil, ploughing, harvesting tubers. Spray BD500 (horn manure).',
        'legend.day_change' => 'Change of days',
        'legend.day_change_text' => 'The descending day ends and an ascending day begins, or the ascending day ends and a descending day begins.',
        'legend.moon_lowest' => 'Moon at its lowest',
        'legend.moon_lowest_text' => 'The descending day ends and the ascending day begins.',

        // ---- term ----
        'term.ascending_day' => 'Ascending day',

        // ---- legend ----
        'legend.ascending_day_text' => 'Mostly work done above the soil: sowing seeds for nurseries, direct sowing, foliar manure spraying, harvesting fruit, spraying Panchagavya, spraying BD501 (horn silica).',

        // ---- term ----
        'term.sun' => 'Sun',

        // ---- legend ----
        'legend.sun_text' => 'The time when the Sun enters a zodiac sign. The solstices and equinoxes are also given.',

        // ---- header ----
        'header.avoid_days' => 'Days to avoid',

        // ---- legend ----
        'legend.nodes' => 'Ascending node / Descending node',
        'legend.nodes_text' => 'Avoid all farm work for 6 hours before and 6 hours after the stated time, 12 hours in total.',
        'legend.apogee' => '*Ag Apogee',
        'legend.apogee_text' => '*Avoid all farm work for 12 hours before and 12 hours after the stated time, 24 hours in total. Potatoes may be planted. If the day is a flower or fruit day, those crops may be planted and fruit harvested. If it is a leaf or root day, avoid planting.',
        'legend.perigee' => 'Perigee Pg',
        'legend.perigee_text' => 'Avoid all farm work for 12 hours before and 12 hours after the stated time, 24 hours in total.',
        'legend.apogee_note' => '*Around apogee the Moon stimulates flowering and fruiting. If an apogee day is a flower or fruit day, those crops may be grown and fruit harvested. If it is a leaf or root day, avoid. Potatoes may be planted.',

        // ---- diagram ----
        'diagram.caption_1' => '- A diagram showing how many degrees the Moon rises and falls along its orbit.',
        'diagram.caption_2' => '- Descending days begin after the Moon\'s highest point. Ascending days begin after its lowest point.',

        // ---- header ----
        'header.month' => 'Month',
        'header.special_day' => 'Special day',
        'header.key_days' => 'Key days',
        'header.up_day_start' => 'Ascending day begins',
        'header.dn_day_start' => 'Descending day begins',

        // ---- term ----
        'term.ascending_node' => 'Ascending node',
        'term.descending_node' => 'Descending node',
        'term.apogee_long' => 'Apogee (Moon farthest away)',
        'term.perigee_long' => 'Perigee (Moon nearest)',

        // ---- cell ----
        'cell.dn_day_start' => 'Moon at its highest (descending day begins)',
        'cell.up_day_start' => 'Moon at its lowest (ascending day begins)',
        'cell.until' => 'until {time} {ampm}',
        'cell.from' => 'from {time} {ampm}',
        'cell.avoid' => '(avoid)',

        // ---- term ----
        'term.apogee' => 'Apogee',
        'term.perigee' => 'Perigee',

        // ---- weekday ----
        'weekday.1' => 'Monday',
        'weekday.2' => 'Tuesday',
        'weekday.3' => 'Wednesday',
        'weekday.4' => 'Thursday',
        'weekday.5' => 'Friday',
        'weekday.6' => 'Saturday',
        'weekday.7' => 'Sunday',

        // ---- month ----
        'month.1' => 'January',
        'month.2' => 'February',
        'month.3' => 'March',
        'month.4' => 'April',
        'month.5' => 'May',
        'month.6' => 'June',
        'month.7' => 'July',
        'month.8' => 'August',
        'month.9' => 'September',
        'month.10' => 'October',
        'month.11' => 'November',
        'month.12' => 'December',

        // ---- calendar ----
        'calendar.month_title' => 'Calendar for {month} {year}',

        // ---- chart ----
        'chart.moon_degree' => 'Degree of Moon',
        'chart.days' => 'Days',

        // ---- zodiac ----
        'zodiac.01' => 'Aries',
        'zodiac.02' => 'Taurus',
        'zodiac.03' => 'Gemini',
        'zodiac.04' => 'Cancer',
        'zodiac.05' => 'Leo',
        'zodiac.06' => 'Virgo',
        'zodiac.07' => 'Libra',
        'zodiac.08' => 'Scorpio',
        'zodiac.09' => 'Sagittarius',
        'zodiac.10' => 'Capricorn',
        'zodiac.11' => 'Aquarius',
        'zodiac.12' => 'Pisces',

        // ---- daypart ----
        'daypart.night' => 'night',
        'daypart.dawn' => 'dawn',
        'daypart.morning' => 'morning',
        'daypart.noon' => 'noon',
        'daypart.afternoon' => 'afternoon',
        'daypart.evening' => 'evening',

        // ---- place ----
        'place.default' => 'Coimbatore',   // name of the default place (Coimbatore) in this language
    ],
];
