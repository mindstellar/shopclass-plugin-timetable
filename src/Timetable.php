<?php

/*
 * This file is part of the Weekly Timetable plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

declare(strict_types=1);

namespace mindstellar\timetable;

/**
 * Reads and prints a timetable stored in a Text area field: one session per line,
 * "Mon | 18:00 | 19:00 | Yoga | Beginners".
 */
final class Timetable
{
    /** Day keys in week order, as they are stored. */
    public const DAYS = array('Mon', 'Tue', 'Wed', 'Thu', 'Fri', 'Sat', 'Sun');

    /**
     * The sessions in $text, grouped by day key in week order and sorted by start time.
     * A line that does not start with a day key, or has neither a start time nor a class, is left out.
     *
     * @return array<string,array<int,array{start:string,end:string,title:string,note:string}>>
     */
    public static function parse(string $text): array
    {
        $byDay = array();
        foreach (preg_split('/\R/', $text) ?: array() as $line) {
            $p = array_pad(array_map('trim', explode('|', $line)), 5, '');
            $session = array(
                'start' => self::time($p[1]),
                'end'   => self::time($p[2]),
                'title' => $p[3],
                'note'  => $p[4],
            );
            if (!in_array($p[0], self::DAYS, true) || ($session['start'] === '' && $session['title'] === '')) {
                continue;
            }
            $byDay[$p[0]][] = $session;
        }
        $out = array();
        foreach (self::DAYS as $day) {
            if (isset($byDay[$day])) {
                usort($byDay[$day], static fn ($a, $b) => strcmp($a['start'], $b['start']));
                $out[$day] = $byDay[$day];
            }
        }

        return $out;
    }

    /**
     * The lines of $text that are not session lines: those above the first session line, and the rest.
     *
     * @return array{0:array<int,string>,1:array<int,string>}
     */
    public static function others(string $text): array
    {
        $out  = array(array(), array());
        $part = 0;
        foreach (preg_split('/\R/', $text) ?: array() as $line) {
            $line = trim($line);
            if (in_array(trim(explode('|', $line)[0]), self::DAYS, true)) {
                $part = 1;
            } elseif ($line !== '') {
                $out[$part][] = $line;
            }
        }

        return $out;
    }

    /**
     * The timetable as HTML: a heading per day and a line per session. Every value is escaped.
     * As a week grid, days with no session are printed too, for their empty columns.
     *
     * @param array<string,array<int,array{start:string,end:string,title:string,note:string}>> $byDay from parse()
     * @param array<string,string>                                                            $dayNames day key => shown name, in shown order
     */
    public static function render(array $byDay, array $dayNames, bool $week = false): string
    {
        $out = $week ? '<div class="timetable timetable--week">' : '<div class="timetable">';
        foreach ($dayNames as $day => $name) {
            $sessions = $byDay[$day] ?? array();
            if ($sessions === array()) {
                if ($week) {
                    $out .= '<div class="timetable__day timetable__day--empty"><p class="timetable__name">' . self::esc($name) . '</p></div>';
                }
                continue;
            }
            $out .= '<div class="timetable__day"><p class="timetable__name">' . self::esc($name) . '</p><ul>';
            foreach ($sessions as $s) {
                $time = $s['start'] . ($s['end'] !== '' ? '–' . $s['end'] : '');
                $out .= '<li>'
                    . ($time !== '' ? '<span class="timetable__time">' . self::esc($time) . '</span> ' : '')
                    . '<strong>' . self::esc($s['title']) . '</strong>'
                    . ($s['note'] !== '' ? ' <span class="timetable__note">' . self::esc($s['note']) . '</span>' : '')
                    . '</li>';
            }
            $out .= '</ul></div>';
        }

        return $out . '</div>';
    }

    /**
     * $text with each session line's times written as HH:MM, and session lines with no time
     * and no class (a cleared day) taken out. Other lines are kept as they are.
     */
    public static function clean(string $text): string
    {
        $lines = array();
        foreach (preg_split('/\R/', $text) ?: array() as $line) {
            $p = array_pad(array_map('trim', explode('|', $line)), 5, '');
            if (!in_array($p[0], self::DAYS, true)) {
                $lines[] = $line;
                continue;
            }
            $p[1] = self::time($p[1]);
            $p[2] = self::time($p[2]);
            if ($p[1] !== '' || $p[3] !== '') {
                $lines[] = rtrim(implode(' | ', $p));
            }
        }

        return trim(implode("\n", $lines));
    }

    /**
     * A time as HH:MM, or '' when it is empty or not a time. Takes what browsers send:
     * "18:00", "18:00:00", "18:00:00.000", "6:00", "6:00 PM", "6:00pm" and "6:00 p.m.".
     */
    public static function time(string $value): string
    {
        if (!preg_match('/^(\d{1,2}):(\d{2})(?::\d{2}(?:\.\d+)?)?\s*(?:([ap])\.?\s*m\.?)?$/i', trim($value), $m)) {
            return '';
        }
        $hour = (int) $m[1];
        $half = strtolower($m[3] ?? '');
        if ($half !== '') {
            if ($hour < 1 || $hour > 12) {
                return '';
            }
            $hour = $hour % 12 + ($half === 'p' ? 12 : 0);
        }
        if ($hour > 23 || (int) $m[2] > 59) {
            return '';
        }

        return sprintf('%02d:%s', $hour, $m[2]);
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
