<?php

/*
 * This file is part of the Weekly Timetable plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

/**
 * Pins how a stored timetable is read and printed, and that only the chosen field is
 * changed on the listing page. No database: the few core helpers are stubbed.
 *
 * Usage: php tests/timetable.php
 */

require __DIR__ . '/lib/harness.php';
require __DIR__ . '/../src/Timetable.php';
require __DIR__ . '/../src/Plugin.php';

use mindstellar\timetable\Plugin;
use mindstellar\timetable\Timetable;

$GLOBALS['prefs'] = array('field' => 'weekly-timetable');

function __($s, $d = '')
{
    return $s;
}
function osc_get_preference($key, $section = 'osclass')
{
    return $section === 'timetable' ? ($GLOBALS['prefs'][$key] ?? '') : '';
}
function osc_esc_html($s)
{
    return htmlspecialchars((string) $s, ENT_QUOTES, 'UTF-8');
}
function osc_plugin_url($file)
{
    return 'https://example.test/oc-content/plugins/timetable/';
}
function osc_asset_url_versioned($url)
{
    return $url . '?v=1';
}

harness_section('reading the stored text');

$text = "Wed | 18:00 | 19:00 | Yoga | Beginners\nMon | 19:30 | 20:30 | Boxing |\nMon | 07:00 | 08:00 | Pilates | Mat\r\nnot a session\nFun | 10:00 | 11:00 | Bad day |\nSun | 25:00 | 9pm | Late |";
$byDay = Timetable::parse($text);
pin('days come in week order, unknown days left out', array('Mon', 'Wed', 'Sun'), array_keys($byDay));
pin('sessions in a day are sorted by start time', array('Pilates', 'Boxing'), array_column($byDay['Mon'], 'title'));
pin('a session keeps its times, class and details', array('start' => '18:00', 'end' => '19:00', 'title' => 'Yoga', 'note' => 'Beginners'), $byDay['Wed'][0]);
pin('a time that is not HH:MM is dropped', array('', ''), array($byDay['Sun'][0]['start'], $byDay['Sun'][0]['end']));
pin('empty text has no sessions', array(), Timetable::parse(''));
pin('a line with only a day is not a session', array(), Timetable::parse("Mon |  |  |  | \nTue | | | | just a note"));

harness_section('printing it');

$html = Timetable::render(Timetable::parse("Tue | 09:00 | 10:00 | <b>Spin</b> | \"fast\" & fun"), array('Tue' => 'Tuesday'));
check('the day name is shown', str_contains($html, '>Tuesday<'), $html);
check('the time range is shown', str_contains($html, '09:00–10:00'), $html);
check('the class is escaped', str_contains($html, '&lt;b&gt;Spin&lt;/b&gt;') && !str_contains($html, '<b>Spin'), $html);
check('the details are escaped', str_contains($html, '&quot;fast&quot; &amp; fun'), $html);
$noTime = Timetable::render(Timetable::parse('Fri |  |  | Open mat |'), array('Fri' => 'Friday'));
check('a session with no time prints no empty time', !str_contains($noTime, 'timetable__time'), $noTime);

harness_section('the listing page filter');

$core = 'Mon | 18:00 | 19:00 | Yoga |';
$meta = array('s_slug' => 'weekly-timetable', 's_value' => 'Mon | 18:00 | 19:00 | Yoga &amp; Stretch |');
$out  = Plugin::view($core, $meta);
check('the chosen field shows as a timetable', str_contains($out, 'class="timetable"'), $out);
check('a stored entity is not escaped twice', str_contains($out, 'Yoga &amp; Stretch') && !str_contains($out, '&amp;amp;'), $out);
check('the stylesheet is linked once', substr_count($out . Plugin::view($core, $meta), 'timetable.css') === 1);
pin('another field is left as core printed it', $core, Plugin::view($core, array('s_slug' => 'other', 's_value' => 'Mon | 1 | 2 | x |')));
pin('a value with no sessions is left as core printed it', 'plain', Plugin::view('plain', array('s_slug' => 'weekly-timetable', 's_value' => 'just text')));
$GLOBALS['prefs']['field'] = '';
pin('with no field chosen nothing changes', $core, Plugin::view($core, $meta));

exit(harness_result());
