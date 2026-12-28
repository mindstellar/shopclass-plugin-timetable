<?php
/*
Plugin Name: Weekly Timetable
Plugin URI: https://github.com/mindstellar/shopclass-plugin-timetable
Description: Lets posters add a weekly timetable of classes or sessions to a listing, and shows it on the listing page. It uses a Text area custom field you pick.
Version: 0.2.0
Author: Navjot Tomer (Mindstellar)
Author URI: https://mindstellar.com
Short Name: timetable
Requires Shopclass: 7.0.0
Tested up to: 7.2
Requires PHP: 8.0
Support URI: https://github.com/mindstellar/shopclass-plugin-timetable/issues
Modes: classifieds, shop
*/

/*
 * This file is part of the Weekly Timetable plugin for Shopclass.
 * Copyright (c) 2026 Navjot Tomer (Mindstellar) and contributors
 *
 * Distributed under the GNU General Public License v3.0 or later. See LICENSE.
 *
 * SPDX-License-Identifier: GPL-3.0-or-later
 */

use mindstellar\timetable\Plugin;

if (!defined('ABS_PATH')) {
    exit('Direct access is not allowed.');
}

spl_autoload_register(static function (string $class): void {
    $prefix = 'mindstellar\\timetable\\';
    if (strncmp($class, $prefix, strlen($prefix)) !== 0) {
        return;
    }
    $file = __DIR__ . '/src/' . str_replace('\\', '/', substr($class, strlen($prefix))) . '.php';
    if (is_file($file)) {
        require $file;
    }
});

osc_register_plugin(osc_plugin_path(__FILE__), array(Plugin::class, 'install'));
osc_add_hook(osc_plugin_path(__FILE__) . '_uninstall', array(Plugin::class, 'uninstall'));

// The settings page lists the Text area fields, so it is built only in the admin.
if (defined('OC_ADMIN') && OC_ADMIN) {
    osc_register_settings_page(Plugin::PAGE, require __DIR__ . '/settings.php');
    osc_add_hook('admin_footer', array(Plugin::class, 'adminEditor'));
    osc_add_hook(osc_plugin_path(__FILE__) . '_configure', static function () {
        osc_redirect_to(osc_settings_page_url(Plugin::PAGE));
    });
}

osc_add_hook('footer', array(Plugin::class, 'editor'));
osc_add_filter('osc_item_meta_textarea_value_filter', array(Plugin::class, 'view'));
osc_add_filter('item_prepare_data', array(Plugin::class, 'clean'));
