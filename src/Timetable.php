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
     * The timetable as HTML: a heading per day and a line per session. Every value is escaped.
     *
     * @param array<string,array<int,array{start:string,end:string,title:string,note:string}>> $byDay from parse()
     * @param array<string,string>                                                            $dayNames day key => shown name
     */
    public static function render(array $byDay, array $dayNames): string
    {
        $out = '<div class="timetable">';
        foreach ($byDay as $day => $sessions) {
            $out .= '<div class="timetable__day"><p class="timetable__name">' . self::esc($dayNames[$day] ?? $day) . '</p><ul>';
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

    /** "18:00" for a valid 24-hour time, else ''. */
    private static function time(string $value): string
    {
        return preg_match('/^([01]\d|2[0-3]):[0-5]\d$/', $value) ? $value : '';
    }

    private static function esc(string $value): string
    {
        return htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    }
}
