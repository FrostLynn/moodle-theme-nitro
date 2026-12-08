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
 * Theme config for theme_nitro (standalone Boost child theme).
 *
 * Inherits all layouts from Boost so Moodle 5.x core features, Bootstrap 5,
 * drawers, modals, notifications, and FontAwesome icons work natively.
 *
 * @package   theme_nitro
 * @copyright 2026 Nitro Learning Portal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

require_once(__DIR__ . '/lib.php');

$THEME->name = 'nitro';
$THEME->parents = ['boost'];
$THEME->sheets = ['nitro-lms'];
$THEME->editor_sheets = [];
$THEME->editor_scss = ['editor'];
$THEME->usefallback = true;
$THEME->enable_dock = false;
$THEME->yuicssmodules = [];
$THEME->rendererfactory = 'theme_overridden_renderer_factory';
$THEME->requiredblocks = '';
$THEME->addblockposition = BLOCK_ADDBLOCK_POSITION_FLATNAV;
$THEME->iconsystem = \core\output\icon_system::FONTAWESOME;
$THEME->haseditswitch = true;
$THEME->usescourseindex = false;
$THEME->activityheaderconfig = [
    'notitle' => true,
];

$THEME->scss = function ($theme) {
    return theme_nitro_get_main_scss_content($theme);
};
$THEME->prescsscallback = 'theme_nitro_get_pre_scss';
$THEME->extrascsscallback = 'theme_nitro_get_extra_scss';
$THEME->precompiledcsscallback = 'theme_nitro_get_precompiled_css';
