<?php
// This file is part of Moodle - http://moodle.org/
//
// Moodle is free software: you can redistribute it and/or modify
// it under the terms of the GNU General Public License as published by
// the Free Software Foundation, either version 3 of the License, or
// (at your option) any later version.
//
// Moodle is distributed in the hope that it will be useful,
// but WITHOUT ANY WARRANTY; without even the implied warranty of
// MERCHANTABILITY or FITNESS FOR A PARTICULAR PURPOSE.  See the
// GNU General Public License for more details.
//
// You should have received a copy of the GNU General Public License
// along with Moodle.  If not, see <http://www.gnu.org/licenses/>.

/**
 * Theme settings for theme_nitro.
 *
 * @package   theme_nitro
 * @copyright 2026 Nitro Learning Portal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($ADMIN->fulltree) {
    $settings = new theme_boost_admin_settingspage_tabs('themesettingnitro', get_string('configtitle', 'theme_nitro'));

    // =========================================================================
    // Tab 1: Colors.
    // =========================================================================
    $page = new admin_settingpage('theme_nitro_colors', get_string('colorsettings', 'theme_nitro'));

    $colorfields = [
        ['primarycolor', '#1765ed'],
        ['ctacolor', '#f47a00'],
        ['ctahovercolor', '#db6700'],
        ['navycolor', '#101e42'],
        ['canvascolor', '#f5f7fb'],
        ['topbarcolor', '#ffffff'],
        ['darkprimarycolor', '#82b1ff'],
        ['darkcanvascolor', '#0d1322'],
    ];

    foreach ($colorfields as [$key, $default]) {
        $setting = new admin_setting_configcolourpicker(
            'theme_nitro/' . $key,
            get_string($key, 'theme_nitro'),
            get_string($key . '_desc', 'theme_nitro'),
            $default
        );
        $setting->set_updatedcallback('theme_reset_all_caches');
        $page->add($setting);
    }

    $settings->add($page);

    // =========================================================================
    // Tab 2: Branding & Advanced.
    // =========================================================================
    $page = new admin_settingpage('theme_nitro_branding', get_string('brandingsettings', 'theme_nitro'));

    $setting = new admin_setting_configtext(
        'theme_nitro/brandtitle',
        get_string('brandtitle', 'theme_nitro'),
        get_string('brandtitle_desc', 'theme_nitro'),
        'Learning Portal',
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_nitro/brandsub',
        get_string('brandsub', 'theme_nitro'),
        get_string('brandsub_desc', 'theme_nitro'),
        '',
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configstoredfile(
        'theme_nitro/logo',
        get_string('logo', 'theme_nitro'),
        get_string('logo_desc', 'theme_nitro'),
        'logo',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.svg', '.webp']]
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configstoredfile(
        'theme_nitro/loginart',
        get_string('loginart', 'theme_nitro'),
        get_string('loginart_desc', 'theme_nitro'),
        'loginart',
        0,
        ['maxfiles' => 1, 'accepted_types' => ['.png', '.jpg', '.jpeg', '.svg', '.webp']]
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_configtext(
        'theme_nitro/footertext',
        get_string('footertext', 'theme_nitro'),
        get_string('footertext_desc', 'theme_nitro'),
        '© 2026 Nitro · Learning Portal',
        PARAM_TEXT
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $setting = new admin_setting_scsscode(
        'theme_nitro/rawscss',
        get_string('rawscss', 'theme_nitro'),
        get_string('rawscss_desc', 'theme_nitro'),
        '',
        PARAM_RAW
    );
    $setting->set_updatedcallback('theme_reset_all_caches');
    $page->add($setting);

    $settings->add($page);
}
