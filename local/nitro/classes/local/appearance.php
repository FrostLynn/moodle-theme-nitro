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

namespace local_nitro\local;

/**
 * Light / dark appearance of the Nitro portal.
 *
 * Reuses Moodle Boost's native colour mode switcher (Light / Dark / System);
 * Nitro stylesheets repaint through --nitro-* tokens in dark mode.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class appearance {
    /**
     * Enable Boost's built-in user-selectable light/dark colour modes.
     */
    public static function enable_theme_switcher(): void {
        set_config('enablecolourmodes', 1, 'theme_boost');
        set_config('defaultcolourmode', 'light', 'theme_boost');
    }
}
