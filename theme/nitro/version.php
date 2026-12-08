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
 * Version details for theme_nitro.
 *
 * @package   theme_nitro
 * @copyright 2026 Nitro Learning Portal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$plugin->version   = 2026120805;
$plugin->requires  = 2024100700; // Moodle 4.5+ / 5.x compatible.
$plugin->component = 'theme_nitro';
$plugin->maturity  = MATURITY_STABLE;
$plugin->release   = '2.0.2';
$plugin->dependencies = [
    'theme_boost' => ANY_VERSION,
];
