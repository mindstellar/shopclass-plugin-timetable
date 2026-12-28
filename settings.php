<?php

/*
 * This file is part of the Weekly Timetable plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use mindstellar\timetable\Plugin;

/*
 * The settings page declaration. Core renders the form, checks CSRF and the admin's
 * capability, validates the field and stores it under the "timetable" section.
 */

$fields = Plugin::fieldOptions();

return array(
    'title'  => __('Weekly Timetable', 'timetable'),
    'menu'   => 'plugins',
    'intro'  => __('Posters fill in a weekly timetable on the listing form, and the listing page shows it by day. The timetable is saved in a Text area custom field.', 'timetable'),
    'groups' => array(
        array(
            'title'  => __('Field', 'timetable'),
            'fields' => array_merge(array(
                $fields === array()
                    ? array(
                        'type'   => 'custom',
                        'name'   => 'field_missing',
                        'label'  => __('Timetable field', 'timetable'),
                        'render' => static function (): void {
                            echo '<p>' . osc_esc_html(__('There is no Text area field yet. Add one under Forms → Manage forms, in the categories that need a timetable, then come back here.', 'timetable')) . '</p>';
                        },
                    )
                    : array(
                        'type'        => 'select',
                        'name'        => 'field',
                        'label'       => __('Timetable field', 'timetable'),
                        'help'        => __('The Text area field that holds the timetable. It shows only in the categories its form is set for.', 'timetable'),
                        'placeholder' => __('None', 'timetable'),
                        'options'     => $fields,
                    ),
            ), $fields === array() ? array() : array(
                array(
                    'type'   => 'custom',
                    'name'   => 'field_places',
                    'label'  => __('Where it shows', 'timetable'),
                    'render' => array(Plugin::class, 'drawPlaces'),
                ),
            )),
        ),
        array(
            'title'  => __('Display', 'timetable'),
            'fields' => array(
                array(
                    'type'    => 'select',
                    'name'    => 'week_start',
                    'label'   => __('Week starts on', 'timetable'),
                    'default' => 'mon',
                    'options' => array('mon' => __('Monday', 'timetable'), 'sun' => __('Sunday', 'timetable')),
                ),
                array(
                    'type'    => 'select',
                    'name'    => 'layout',
                    'label'   => __('Show as', 'timetable'),
                    'help'    => __('How the listing page shows the timetable. The week grid turns into the list on small screens.', 'timetable'),
                    'default' => 'list',
                    'options' => array('list' => __('List', 'timetable'), 'week' => __('Week grid', 'timetable')),
                ),
            ),
        ),
        array(
            'title'  => __('How to use it', 'timetable'),
            'fields' => array(
                array(
                    'type'   => 'custom',
                    'name'   => 'help',
                    'label'  => '',
                    'render' => array(Plugin::class, 'drawHelp'),
                ),
            ),
        ),
    ),
);
