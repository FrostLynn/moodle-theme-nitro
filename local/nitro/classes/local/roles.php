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

use context_system;

/**
 * The "Admin Nitro" role: full learning management (courses, categories, enrolment,
 * grades, reports, learners) without access to Site administration.
 *
 * Built on the Manager archetype, with Site administration closed in two layers:
 *  1. moodle/site:configview is prohibited, so the Site administration menu is never built.
 *  2. hook_callbacks::after_config sends role holders away from /admin/ URLs, because
 *     individual admin pages only check their own capability (e.g. /admin/user.php).
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class roles {

    /** Role short name. */
    const ADMIN = 'nitroadmin';

    /** Capabilities that open Site administration; prohibited for the role. */
    const PROHIBITED = [
        'moodle/site:configview',
        'moodle/site:config',
    ];

    /** /admin/ paths every user may need (privacy, policies, MFA, tours, learning plans). */
    const ADMIN_PATH_ALLOWLIST = [
        '/admin/tool/dataprivacy/',
        '/admin/tool/policy/',
        '/admin/tool/mfa/',
        '/admin/tool/usertours/',
        '/admin/tool/lp/',
    ];

    /**
     * Create (or repair) the Admin Nitro role. Safe to call repeatedly.
     *
     * @return int role id
     */
    public static function ensure_admin_role(): int {
        global $DB;

        $syscontext = context_system::instance();
        $role = $DB->get_record('role', ['shortname' => self::ADMIN]);
        if (!$role) {
            $roleid = create_role('Admin Nitro', self::ADMIN,
                'Admin pembelajaran Nitro: kelola course, kategori, peserta, pendaftaran, nilai, dan laporan. '
                . 'Tidak memiliki akses ke Site administration.', 'manager');
            // Start from the Manager defaults.
            reset_role_capabilities($roleid);
            set_role_contextlevels($roleid, [CONTEXT_SYSTEM]);
            self::copy_manager_allowances($roleid);
        } else {
            $roleid = (int)$role->id;
        }

        foreach (self::PROHIBITED as $capability) {
            assign_capability($capability, CAP_PROHIBIT, $roleid, $syscontext->id, true);
        }
        $syscontext->mark_dirty();
        return $roleid;
    }

    /**
     * Let the role assign/override/switch/view the same roles a Manager can,
     * so course enrolment screens offer Student, Teacher, etc.
     *
     * @param int $roleid
     */
    protected static function copy_manager_allowances(int $roleid): void {
        global $DB;

        $managerid = $DB->get_field('role', 'id', ['shortname' => 'manager']);
        if (!$managerid) {
            return;
        }
        $setters = [
            'role_allow_assign' => ['allowassign', 'core_role_set_assign_allowed'],
            'role_allow_override' => ['allowoverride', 'core_role_set_override_allowed'],
            'role_allow_switch' => ['allowswitch', 'core_role_set_switch_allowed'],
            'role_allow_view' => ['allowview', 'core_role_set_view_allowed'],
        ];
        foreach ($setters as $table => [$field, $setter]) {
            foreach ($DB->get_fieldset_select($table, $field, 'roleid = ?', [$managerid]) as $target) {
                // Never let the role hand out Manager or itself.
                if ((int)$target === (int)$managerid || (int)$target === $roleid) {
                    continue;
                }
                if (!$DB->record_exists($table, ['roleid' => $roleid, $field => $target])) {
                    $setter($roleid, $target);
                }
            }
        }
    }

    /**
     * Does the user hold the Admin Nitro role at system level.
     *
     * @param int $userid
     * @return bool
     */
    public static function is_nitro_admin(int $userid): bool {
        global $DB;
        $roleid = $DB->get_field('role', 'id', ['shortname' => self::ADMIN]);
        return $roleid && user_has_role_assignment($userid, $roleid, context_system::instance()->id);
    }

    /**
     * Should this /admin/ path be blocked for an Admin Nitro user.
     *
     * @param string $script path relative to wwwroot, e.g. /admin/user.php
     * @return bool
     */
    public static function blocks_admin_path(string $script): bool {
        global $CFG;
        $prefix = '/' . trim($CFG->admin ?? 'admin', '/') . '/';
        if (strpos($script, $prefix) !== 0) {
            return false;
        }
        foreach (self::ADMIN_PATH_ALLOWLIST as $allowed) {
            if (strpos($script, str_replace('/admin/', $prefix, $allowed)) === 0) {
                return false;
            }
        }
        return true;
    }
}
