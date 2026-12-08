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

namespace local_nitro;

use context_system;
use core\hook\after_config;
use core\hook\navigation\secondary_extend;
use core\output\notification;
use local_nitro\local\data;
use local_nitro\local\roles;
use moodle_url;

/**
 * Hook callbacks.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class hook_callbacks {

    /**
     * Runs early on every web request (after config, session and user are loaded).
     *
     * @param after_config $hook
     */
    public static function after_config(after_config $hook): void {
        global $SCRIPT;

        if ((defined('CLI_SCRIPT') && CLI_SCRIPT) || (defined('AJAX_SCRIPT') && AJAX_SCRIPT) || during_initial_install()) {
            return;
        }
        if (!isloggedin() || isguestuser() || !get_config('local_nitro', 'version') || empty($SCRIPT)) {
            return;
        }
        self::guard_site_administration($SCRIPT);
        self::redirect_dashboard($SCRIPT);
    }

    /**
     * Admin Nitro users manage learning only: keep them out of Site administration pages.
     * Real site administrators (moodle/site:config) are never affected.
     *
     * @param string $script path relative to wwwroot
     */
    protected static function guard_site_administration(string $script): void {
        global $USER;

        if (!roles::blocks_admin_path($script)) {
            return;
        }
        if (is_siteadmin() || has_capability('moodle/site:config', context_system::instance())) {
            return;
        }
        if (!roles::is_nitro_admin((int)$USER->id)) {
            return;
        }
        redirect(new moodle_url('/local/nitro/admin/index.php'),
            'Role Admin Nitro tidak memiliki akses ke Site administration.', null, notification::NOTIFY_WARNING);
    }

    /**
     * Send the plain Moodle dashboard (/my/) to the Nitro home for the user's role.
     *
     * Only a bare GET of /my/ is redirected, so editing the dashboard (?edit=..)
     * and links that carry parameters keep working.
     *
     * @param string $script path relative to wwwroot
     */
    protected static function redirect_dashboard(string $script): void {
        if (!in_array($script, ['/my/index.php', '/my/'], true) || ($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
            return;
        }
        if (!empty($_GET)) {
            return;
        }
        $target = data::is_manager() ? '/local/nitro/admin/index.php' : '/local/nitro/index.php';
        redirect(new moodle_url($target));
    }

    /**
     * Keep only Course, Settings, Participants, and Grades outside the "More Settings"
     * dropdown in course secondary navigation.
     *
     * @param secondary_extend $hook
     */
    public static function secondary_extend(secondary_extend $hook): void {
        global $PAGE, $SITE;

        $context = $PAGE->context;
        if (!$context || (int)$context->contextlevel !== CONTEXT_COURSE) {
            return;
        }
        $course = $PAGE->course;
        if (!$course || empty($course->id) || (int)$course->id === (int)$SITE->id) {
            return;
        }
        if ($course->format === 'singleactivity') {
            return;
        }

        $visiblekeys = ['coursehome', 'editsettings', 'participants', 'grades'];
        $secondaryview = $hook->get_secondaryview();
        foreach ($secondaryview->children as $child) {
            if (!in_array($child->key, $visiblekeys, true)) {
                $child->set_force_into_more_menu(true);
            }
        }
    }
}
