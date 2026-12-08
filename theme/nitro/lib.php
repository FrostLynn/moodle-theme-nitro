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
 * Theme functions for theme_nitro.
 *
 * @package   theme_nitro
 * @copyright 2026 Nitro Learning Portal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

/**
 * Returns the main SCSS content inherited from Boost.
 *
 * @param theme_config $theme The theme config object.
 * @return string
 */
function theme_nitro_get_main_scss_content($theme) {
    global $CFG;

    $scss = '';
    $filename = !empty($theme->settings->preset) ? $theme->settings->preset : null;
    $fs = get_file_storage();
    $context = context_system::instance();

    if ($filename == 'default.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    } else if ($filename == 'plain.scss') {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/plain.scss');
    } else if ($filename && ($presetfile = $fs->get_file($context->id, 'theme_boost', 'preset', 0, '/', $filename))) {
        $scss .= $presetfile->get_content();
    } else {
        $scss .= file_get_contents($CFG->dirroot . '/theme/boost/scss/preset/default.scss');
    }

    return $scss;
}

/**
 * Pre-SCSS variables so Boost's compiled palette matches Nitro.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nitro_get_pre_scss($theme) {
    return "\$primary: #1765ed;\n";
}

/**
 * Extra SCSS appended after Boost's SCSS.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nitro_get_extra_scss($theme) {
    return '';
}

/**
 * Precompiled CSS fallback from Boost.
 *
 * @return string
 */
function theme_nitro_get_precompiled_css() {
    global $CFG;
    $path = $CFG->dirroot . '/theme/boost/style/moodle.css';
    return file_exists($path) ? file_get_contents($path) : '';
}
