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
 * Runs the editor script in headless Chrome on a small page, for the public and the admin form.
 * Skipped when no Chrome is found; set CHROME to its path.
 *
 * Usage: php tests/editor.php
 */

require __DIR__ . '/lib/harness.php';

$chrome = (string) getenv('CHROME');
foreach (array('google-chrome', 'chromium', 'chromium-browser') as $name) {
    $chrome = $chrome !== '' ? $chrome : trim((string) shell_exec('command -v ' . $name));
}
if ($chrome === '') {
    echo "SKIP  no Chrome found, the editor script was not tested\n";
    exit(0);
}

$scenario = <<<'JS'
var out = {};
var saved = 'Mon | 18:00 | 19:00 | Yoga | Mat\nWed | 07:05 | 08:00 | Pilates |';
var mixed = 'Call us for times\nMon | 18:00 | 19:00 | Yoga |';
function field(text) {
    document.getElementById('hook').innerHTML = '<textarea id="meta_tt"></textarea>';
    document.getElementById('meta_tt').value = text;
}
function loaded() {
    document.getElementById('hook').dispatchEvent(new CustomEvent('osc:item-fields-loaded', {bubbles: true}));
}
function editors() { return document.querySelectorAll('.timetable-edit').length; }
function value() { return document.getElementById('meta_tt').value; }
function rows() {
    return Array.from(document.querySelectorAll('.timetable-edit__row'), function (row) {
        return Array.from(row.querySelectorAll('select, input'), function (c) { return c.value; }).join(',');
    });
}
function type(row, index, text) {
    var input = document.querySelectorAll('.timetable-edit__row')[row].querySelectorAll('input')[index];
    input.value = text;
    input.dispatchEvent(new Event('input', {bubbles: true}));
}

// The field is not there when the script runs, then arrives after a category is picked.
out.before = editors();
field(saved);
loaded();
loaded();
out.once = editors();
out.rows = rows();
type(0, 0, 'Spin | fast');
out.written = value();
field(saved);
loaded();
loaded();
out.again = editors();
field(mixed);
loaded();
out.mixedEditors = editors();
out.mixedHidden = document.getElementById('meta_tt').hidden;
out.mixedValue = value();
document.getElementById('out').textContent = encodeURIComponent(JSON.stringify(out));
JS;

$script = (string) file_get_contents(__DIR__ . '/../assets/timetable.js');
$days   = array('Mon' => 'Monday', 'Tue' => 'Tuesday', 'Wed' => 'Wednesday');
$words  = array_fill_keys(array('day', 'start', 'end', 'title', 'note', 'add', 'remove', 'clear', 'hour', 'minute'), 'x');

foreach (array('public' => false, 'admin' => true) as $form => $admin) {
    harness_section("the $form form");
    $config = array('field' => 'meta_tt', 'days' => $days, 'text' => $words) + ($admin ? array('admin' => true) : array());
    $page   = tempnam(sys_get_temp_dir(), 'tt') . '.html';
    file_put_contents($page, '<!doctype html><meta charset="utf-8"><form><div id="hook"></div></form><pre id="out"></pre>'
        . '<script>window.oscTimetable = ' . json_encode($config) . ';</script>'
        . '<script>' . $script . '</script><script>' . $scenario . '</script>');
    $dom = (string) shell_exec(escapeshellarg($chrome) . ' --headless=new --disable-gpu --no-sandbox --dump-dom ' . escapeshellarg('file://' . $page) . ' 2>/dev/null');
    unlink($page);
    unlink(substr($page, 0, -5));
    preg_match('/<pre id="out">([^<]+)</', $dom, $m);
    $out = json_decode(rawurldecode($m[1] ?? ''), true);
    if (!is_array($out)) {
        check('the script ran', false, 'no result from the page');
        continue;
    }
    pin('a field that arrives later gets one editor', array(0, 1, 1), array($out['before'], $out['once'], $out['again']));
    pin('the saved lines load as rows', array('Mon,18,00,19,00,Yoga,Mat', 'Wed,07,05,08,00,Pilates,'), $out['rows']);
    pin('a change is written back as lines', "Mon | 18:00 | 19:00 | Spin fast | Mat\nWed | 07:05 | 08:00 | Pilates | ", $out['written']);
    pin('a text with other lines keeps the plain box', array(0, false), array($out['mixedEditors'], $out['mixedHidden']));
    pin('and is not rewritten', "Call us for times\nMon | 18:00 | 19:00 | Yoga |", $out['mixedValue']);
}

exit(harness_result());
