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
 * The wiring: the settings, the form editor and the listing view.
 */
final class Plugin
{
    /** Settings page id, and the preference section its values live in. */
    public const PAGE = 'timetable';

    /** The Identifier name of the Text area field that holds the timetable, or ''. */
    public static function field(): string
    {
        return (string) osc_get_preference('field', self::PAGE);
    }

    /**
     * Text area fields an owner can pick, Identifier name => field name.
     *
     * @return array<string,string>
     */
    public static function fieldOptions(): array
    {
        $options = array();
        foreach ((array) \Field::getInstance()->listAll() as $f) {
            if (($f['e_type'] ?? '') === 'TEXTAREA' && ($f['s_slug'] ?? '') !== '') {
                $options[(string) $f['s_slug']] = (string) $f['s_name'];
            }
        }

        return $options;
    }

    /**
     * Where the field shows: each form that holds it, and the categories set on that form.
     * A field from before forms is listed with the categories it is attached to directly.
     *
     * @return array<int,array{form:string,categories:array<int,string>}>
     */
    public static function places(string $slug): array
    {
        $places = array();
        $name   = static function ($id): string {
            return (string) \Category::getInstance()->findNameByPrimaryKey($id);
        };
        foreach ((array) \FieldGroup::getInstance()->listAll() as $group) {
            foreach ((array) \Field::getInstance()->findByGroup((int) $group['pk_i_id']) as $f) {
                if (($f['s_slug'] ?? '') === $slug) {
                    $places[] = array(
                        'form'       => (string) $group['s_name'],
                        'categories' => array_values(array_filter(array_map($name, \FieldGroup::getInstance()->categories((int) $group['pk_i_id'])))),
                    );
                }
            }
        }
        $field = \Field::getInstance()->findBySlug($slug);
        if (is_array($field) && isset($field['pk_i_id'])) {
            $direct = array_values(array_filter(array_map($name, \Field::getInstance()->categories((int) $field['pk_i_id']))));
            if ($direct !== array()) {
                $places[] = array('form' => '', 'categories' => $direct);
            }
        }

        return $places;
    }

    /** The settings page line under the field: where the saved field shows, with a link to the forms. */
    public static function drawPlaces(): void
    {
        $slug  = self::field();
        $forms = '<a href="' . osc_esc_html(osc_admin_base_url(true) . '?page=cfields') . '">' . osc_esc_html(__('Forms → Manage forms', 'timetable')) . '</a>';
        if ($slug === '') {
            echo '<p>' . osc_esc_html(__('Pick a field and save to see where the timetable shows.', 'timetable')) . '</p>';

            return;
        }
        $places = self::places($slug);
        $lines  = array();
        foreach ($places as $place) {
            if ($place['categories'] === array()) {
                continue;
            }
            $cats    = osc_esc_html(implode(', ', $place['categories']));
            $lines[] = $place['form'] === ''
                ? $cats
                : sprintf(osc_esc_html(__('%1$s (form: %2$s)', 'timetable')), $cats, osc_esc_html($place['form']));
        }
        if ($lines === array()) {
            echo '<p>' . sprintf(osc_esc_html(__('This field is in no category yet, so posters do not see it. Set its form\'s categories under %s.', 'timetable')), $forms) . '</p>';

            return;
        }
        echo '<p>' . osc_esc_html(__('Shows in these categories and their subcategories:', 'timetable')) . '</p><ul><li>' . implode('</li><li>', $lines) . '</li></ul>'
            . '<p>' . sprintf(osc_esc_html(__('Change them under %s.', 'timetable')), $forms) . '</p>';
    }

    /** The settings page help: how to set it up and how posters use it. */
    public static function drawHelp(): void
    {
        $steps = array(
            __('Open Forms → Manage forms and open the form for the categories that need a timetable, or make a new one.', 'timetable'),
            __('Use Add field to add a Text area field, for example "Weekly timetable".', 'timetable'),
            __('Pick that field above and save.', 'timetable'),
        );
        $use = array(
            __('On the listing form, posters see rows instead of a text box. Each row is one session: a day, a start and end time, a class and details.', 'timetable'),
            __('Add a session adds a row. Clear empties a row and Remove takes one away. A row with no time and no class is not saved.', 'timetable'),
            __('Times are picked as hour and minute, in 24-hour form.', 'timetable'),
            __('The listing page shows the sessions under each day, sorted by start time.', 'timetable'),
            __('The admin listing editor has the same rows. A text with other lines in it stays a plain text box on both forms.', 'timetable'),
        );
        echo '<p><strong>' . osc_esc_html(__('Set up', 'timetable')) . '</strong></p><ol><li>'
            . implode('</li><li>', array_map('osc_esc_html', $steps)) . '</li></ol>'
            . '<p><strong>' . osc_esc_html(__('How posters use it', 'timetable')) . '</strong></p><ul><li>'
            . implode('</li><li>', array_map('osc_esc_html', $use)) . '</li></ul>';
    }

    /**
     * Shown day names, by stored day key, from the day the week starts on.
     *
     * @return array<string,string>
     */
    public static function dayNames(): array
    {
        $names = array_combine(Timetable::DAYS, array(
            __('Monday', 'timetable'),
            __('Tuesday', 'timetable'),
            __('Wednesday', 'timetable'),
            __('Thursday', 'timetable'),
            __('Friday', 'timetable'),
            __('Saturday', 'timetable'),
            __('Sunday', 'timetable'),
        ));

        return osc_get_preference('week_start', self::PAGE) === 'sun' ? array('Sun' => $names['Sun']) + $names : $names;
    }

    /** The footer hook: on the publish and edit forms, load the editor for the chosen field. */
    public static function editor(): void
    {
        if (self::field() === '' || (!osc_is_publish_page() && !osc_is_edit_page())) {
            return;
        }
        self::loadEditor();
    }

    /** The admin_footer hook: the same editor on the admin's add and edit listing screens. */
    public static function adminEditor(): void
    {
        $actions = array('post', 'post_item', 'item_edit', 'item_edit_post');
        if (self::field() === '' || \Params::getParam('page') !== 'items' || !in_array(\Params::getParam('action'), $actions, true)) {
            return;
        }
        self::loadEditor(array(
            'admin'   => true,
            'classes' => array(
                'input'  => 'form-control form-control-sm',
                'select' => 'form-select form-select-sm',
                'button' => 'btn btn-dim btn-sm',
            ),
        ));
    }

    /** @param array<string,mixed> $extra settings for the script beyond the field and words */
    private static function loadEditor(array $extra = array()): void
    {
        $config = $extra + array(
            'field' => 'meta_' . self::field(),
            'days'  => self::dayNames(),
            'text'  => array(
                'day'    => __('Day', 'timetable'),
                'start'  => __('Start', 'timetable'),
                'end'    => __('End', 'timetable'),
                'title'  => __('Class', 'timetable'),
                'note'   => __('Details', 'timetable'),
                'add'    => __('Add a session', 'timetable'),
                'remove' => __('Remove', 'timetable'),
                'clear'  => __('Clear', 'timetable'),
                'hour'   => __('hour', 'timetable'),
                'minute' => __('minute', 'timetable'),
            ),
        );
        echo '<link rel="stylesheet" href="' . osc_esc_html(self::asset('assets/timetable.css')) . '">';
        echo '<script>window.oscTimetable = ' . json_encode($config, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) . ';</script>';
        echo '<script src="' . osc_esc_html(self::asset('assets/timetable.js')) . '"></script>';
    }

    /**
     * The Text area value filter: the chosen field shows as a timetable on the listing.
     *
     * @param string              $html what core would print
     * @param array<string,mixed> $meta the field row with its value
     */
    public static function view($html, $meta = array())
    {
        if (self::field() === '' || !is_array($meta) || ($meta['s_slug'] ?? '') !== self::field()) {
            return $html;
        }
        $text  = html_entity_decode((string) ($meta['s_value'] ?? ''), ENT_QUOTES, 'UTF-8');
        $byDay = Timetable::parse($text);
        if ($byDay === array()) {
            return $html;
        }
        static $styled = false;
        $link   = $styled ? '' : '<link rel="stylesheet" href="' . osc_esc_html(self::asset('assets/timetable.css')) . '">';
        $styled = true;

        list($before, $after) = array_map(static function (array $lines): string {
            return $lines === array() ? '' : '<p>' . implode('<br>', array_map('osc_esc_html', $lines)) . '</p>';
        }, Timetable::others($text));

        return $link . $before . Timetable::render($byDay, self::dayNames(), osc_get_preference('layout', self::PAGE) === 'week') . $after;
    }

    /**
     * The item_prepare_data filter: the posted timetable is saved with HH:MM times, and a
     * cleared day is dropped, so whatever a browser sends never stops the listing saving.
     *
     * @param array<string,mixed> $aItem
     *
     * @return array<string,mixed>
     */
    public static function clean($aItem)
    {
        if (self::field() === '' || !is_array($aItem) || !is_array($aItem['meta'] ?? null)) {
            return $aItem;
        }
        $field = \Field::getInstance()->findBySlug(self::field());
        $id    = is_array($field) ? ($field['pk_i_id'] ?? null) : null;
        if ($id !== null && is_string($aItem['meta'][$id] ?? null)) {
            $aItem['meta'][$id] = Timetable::clean($aItem['meta'][$id]);
        }

        return $aItem;
    }

    /** Nothing to set up: the settings page makes its own preference. */
    public static function install(): void
    {
    }

    /** Remove the stored settings. The field and its values stay with core. */
    public static function uninstall(): void
    {
        foreach (array('field', 'week_start', 'layout') as $key) {
            osc_delete_preference($key, self::PAGE);
        }
    }

    /** Versioned URL of a file in this plugin. */
    private static function asset(string $path): string
    {
        return osc_asset_url_versioned(osc_plugin_url(dirname(__DIR__) . '/index.php') . $path);
    }
}
