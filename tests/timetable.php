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
final class Params
{
    public static function getParam($key)
    {
        return $GLOBALS['params'][$key] ?? '';
    }
}
final class Field
{
    public static function getInstance(): self
    {
        return new self();
    }

    public function findBySlug($slug)
    {
        return $slug === 'weekly-timetable' ? array('pk_i_id' => '7', 's_slug' => $slug) : array();
    }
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

harness_section('times as browsers send them');

$times = array();
foreach (array('18:00', '18:00:00', '18:00:00.000', '6:05', '06:05', '6:00 PM', '6:00pm', '6:00 p.m.', '12:30 AM', '12:30 PM', '', '  ', '24:00', '18:60', '13:00 PM', '9pm', 'abc') as $value) {
    $times[$value] = Timetable::time($value);
}
pin('each is read as HH:MM, or empty when it is not a time', array(
    '18:00' => '18:00', '18:00:00' => '18:00', '18:00:00.000' => '18:00', '6:05' => '06:05', '06:05' => '06:05',
    '6:00 PM' => '18:00', '6:00pm' => '18:00', '6:00 p.m.' => '18:00', '12:30 AM' => '00:30', '12:30 PM' => '12:30',
    '' => '', '  ' => '', '24:00' => '', '18:60' => '', '13:00 PM' => '', '9pm' => '', 'abc' => '',
), $times);
$safari = Timetable::parse('Tue | 6:30 PM | 19:45:00 | Spin |');
pin('a Safari-style session is shown in 24-hour form', array('18:30', '19:45'), array($safari['Tue'][0]['start'], $safari['Tue'][0]['end']));

harness_section('cleaning the posted text');

pin(
    'times are saved as HH:MM and a cleared day is dropped',
    "Mon | 18:00 | 19:30 | Yoga | Mat\nOpen on bank holidays",
    Timetable::clean("Mon | 6:00 PM | 19:30:00 | Yoga | Mat\nTue |  |  |  | \nWed | -- | -- |  | \nOpen on bank holidays")
);
pin('a timetable with every day cleared saves as empty', '', Timetable::clean("Mon |  |  |  | \r\nSun |  |  |  | "));
pin('a class with a bad time keeps the class, not the time', 'Fri |  |  | Open mat |', Timetable::clean('Fri | 25:99 | xx | Open mat | '));
$posted = array('title' => array('en_GB' => 'Gym'), 'meta' => array('7' => "Mon | 7:00 AM | 08:00:00 | Pilates | \nTue |  |  |  | ", '9' => 'Tue |  |  |  | '));
$saved  = Plugin::clean($posted);
pin('the save filter cleans the chosen field', 'Mon | 07:00 | 08:00 | Pilates |', $saved['meta']['7']);
pin('and leaves other fields and values alone', array('Tue |  |  |  | ', array('en_GB' => 'Gym')), array($saved['meta']['9'], $saved['title']));
pin('a post with only cleared days is not refused', array('7' => '', '9' => 'Tue |  |  |  | '), Plugin::clean(array('meta' => array('7' => "Mon |  |  |  | ", '9' => 'Tue |  |  |  | ')))['meta']);
pin('a post with no custom fields passes through', array('title' => 'x'), Plugin::clean(array('title' => 'x')));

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
$mixed = Plugin::view($core, array('s_slug' => 'weekly-timetable', 's_value' => "Open daily &lt;b&gt;\r\nMon | 18:00 | 19:00 | Yoga |\n\nClosed on holidays"));
$at    = static fn (string $s): int => (int) strpos($mixed, $s);
check(
    'other lines show, escaped, above and below the timetable as written',
    $at('<p>Open daily &lt;b&gt;</p>') < $at('class="timetable"') && $at('class="timetable"') < $at('<p>Closed on holidays</p>'),
    $mixed
);

harness_section('week start');

$two = array('s_slug' => 'weekly-timetable', 's_value' => "Mon | 18:00 | 19:00 | Yoga |\nSun | 09:00 | 10:00 | Swim |");
/** The day names in the order the listing prints them. */
$shown = static function (string $html): array {
    preg_match_all('/class="timetable__name">([^<]+)</', $html, $m);

    return $m[1];
};
pin('Monday is first until it is changed', array('Monday', 'Sunday'), $shown(Plugin::view($core, $two)));
$GLOBALS['prefs']['week_start'] = 'sun';
pin('a week from Sunday lists Sunday first', array('Sunday', 'Monday'), $shown(Plugin::view($core, $two)));
pin('the editor gets the days in that order, under the same keys', array('Sun', 'Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat'), array_keys(Plugin::dayNames()));
pin('each key keeps its own name', array('Sunday', 'Saturday'), array(Plugin::dayNames()['Sun'], Plugin::dayNames()['Sat']));

harness_section('the week grid');

$list = Plugin::view($core, $two);
check('the list has no empty days and no grid class', !str_contains($list, 'timetable--week') && substr_count($list, 'class="timetable__name"') === 2, $list);
$GLOBALS['prefs']['layout'] = 'week';
$week = Plugin::view($core, $two);
check('the grid keeps the list class and adds its own', str_contains($week, 'class="timetable timetable--week"'), $week);
pin('the grid has all seven days in week order', array('Sunday', 'Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'), $shown($week));
pin('days without a session are marked empty', 5, substr_count($week, 'timetable__day--empty'));
check('the sessions are printed in the grid', str_contains($week, '09:00–10:00') && str_contains($week, '<strong>Yoga</strong>'), $week);
unset($GLOBALS['prefs']['week_start'], $GLOBALS['prefs']['layout']);

harness_section('the admin listing editor');

/** What the admin footer prints for a request. */
$admin = static function (string $page, string $action): string {
    $GLOBALS['params'] = array('page' => $page, 'action' => $action);
    ob_start();
    Plugin::adminEditor();

    return (string) ob_get_clean();
};
foreach (array('post', 'post_item', 'item_edit', 'item_edit_post') as $action) {
    check("the editor loads on action $action", str_contains($admin('items', $action), 'timetable.js'));
}
$out = $admin('items', 'item_edit');
check('it names the chosen field and uses admin classes', str_contains($out, '"field":"meta_weekly-timetable"') && str_contains($out, 'form-select'), $out);
pin('not on the listing table', '', $admin('items', ''));
pin('not on another admin page', '', $admin('users', 'item_edit'));
$GLOBALS['prefs']['field'] = '';
pin('not with no field chosen', '', $admin('items', 'item_edit'));
pin('with no field chosen nothing changes', $core, Plugin::view($core, $meta));

exit(harness_result());
