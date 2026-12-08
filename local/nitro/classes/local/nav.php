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

use context_course;
use context_system;
use moodle_url;

/**
 * Data for the Nitro top bar (white brand header + horizontal pill menu).
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class nav {

    /**
     * Context for the navbar template.
     *
     * @param \moodle_page $page
     * @return array
     */
    public static function navbar(\moodle_page $page): array {
        global $SITE, $USER;

        $loggedin = isloggedin() && !isguestuser();
        $syscontext = context_system::instance();
        $isadmin = $loggedin && data::is_manager();
        $siteadmin = $loggedin && has_capability('moodle/site:config', $syscontext);

        // Each item: label, url, icon, local path prefixes that mark it active.
        $items = [];
        if ($isadmin) {
            $items[] = ['Ringkasan', '/local/nitro/admin/index.php', 'home', ['/local/nitro/admin/index.php', '/my/']];
            $items[] = ['Kelola Course', '/local/nitro/admin/courses.php', 'book',
                ['/local/nitro/admin/courses.php', '/course/', '/mod/', '/my/courses.php', '/backup/', '/question/']];
            $items[] = ['Peserta', '/local/nitro/admin/people.php', 'users',
                ['/local/nitro/admin/people.php', '/admin/user.php', '/user/', '/cohort/', '/enrol/', '/admin/tool/uploaduser/']];
            $items[] = ['Laporan', '/local/nitro/admin/reports.php', 'chart',
                ['/local/nitro/admin/reports.php', '/local/nitro/certificate.php', '/reportbuilder/', '/report/', '/grade/', '/completion/']];
            $items[] = ['Pengumuman', '/local/nitro/admin/announcements.php', 'bell', ['/local/nitro/admin/announcements.php']];
            if ($siteadmin) {
                $items[] = ['Administrasi situs', '/admin/search.php', 'settings', ['/admin/']];
            }
        } else if ($loggedin) {
            $items[] = ['Beranda', '/local/nitro/index.php', 'home', ['/local/nitro/index.php', '/my/']];
            $items[] = ['Course', '/local/nitro/courses.php', 'book',
                ['/local/nitro/courses.php', '/local/nitro/course.php', '/course/', '/mod/', '/my/courses.php']];
            $items[] = ['Grade', '/local/nitro/grades.php', 'chart', ['/local/nitro/grades.php', '/local/nitro/grade.php', '/grade/']];
            $items[] = ['Sertifikat', '/local/nitro/certificates.php', 'award',
                ['/local/nitro/certificates.php', '/local/nitro/certificate.php', '/badges/']];
        }

        // The item whose prefix matches the current URL most specifically is active.
        $current = '';
        try {
            $current = $page->url->out_as_local_url(false);
        } catch (\Throwable $e) {
            $current = '';
        }
        $bestidx = -1;
        $bestlen = 0;
        foreach ($items as $idx => $item) {
            foreach ($item[3] as $prefix) {
                if ($current !== '' && strpos($current, $prefix) === 0 && strlen($prefix) > $bestlen) {
                    $bestlen = strlen($prefix);
                    $bestidx = $idx;
                }
            }
        }

        $navitems = [];
        foreach ($items as $idx => $item) {
            $navitems[] = [
                'label' => $item[0],
                'url' => (new moodle_url($item[1]))->out(false),
                'icon' => ui::icon($item[2], 19),
                'active' => $idx === $bestidx,
            ];
        }

        $sitename = format_string($SITE->fullname, true, ['context' => context_course::instance(SITEID)]);

        return [
            'loggedin' => $loggedin,
            'isadmin' => $isadmin,
            'homeurl' => $navitems ? $navitems[0]['url'] : (new moodle_url('/'))->out(false),
            'logourl' => '',
            'brandtitle' => 'Learning Portal',
            'brandsub' => $sitename !== '' ? $sitename : 'Nitro LMS',
            'navitems' => $navitems,
            'hasnavitems' => !empty($navitems),
            'fullname' => $loggedin ? fullname($USER) : '',
            'initials' => $loggedin ? ui::initials($USER) : '',
            'profileurl' => (new moodle_url('/user/profile.php'))->out(false),
            'logouturl' => (new moodle_url('/login/logout.php', ['sesskey' => sesskey()]))->out(false),
            'logouticon' => ui::icon('logout', 19),
            'lighticon' => ui::icon('sun', 19),
            'darkicon' => ui::icon('moon', 19),
            'moreicon' => ui::icon('more', 19),
            'loginurl' => get_login_url(),
        ];
    }

    /**
     * Extra context for the login form: Email/Account is the primary default tab,
     * with optional WhatsApp OTP as the secondary tab.
     *
     * @param \stdClass $context login form context, modified in place
     */
    public static function login(\stdClass $context): void {
        $context->nitrologin = true;
        $otpctx = otp::login_context();
        $context->nitrootp = !empty($otpctx['enabled']) ? $otpctx : null;

        $mode = optional_param('mode', '', PARAM_ALPHA);
        $role = optional_param('role', '', PARAM_ALPHA);

        // Default to Email/Account tab; open WhatsApp tab only if requested or mid-OTP flow.
        $openwa = ($mode === 'wa' || $role === 'student' || !empty($otpctx['codestep']) || !empty($otpctx['haserror']));
        if ($mode === 'account' || $role === 'admin' || !empty($context->error) || empty($otpctx['enabled'])) {
            $openwa = false;
        }
        $context->nitrowatab = $openwa;
    }

    /**
     * Is the Nitro portal installed and active.
     *
     * @return bool
     */
    public static function active(): bool {
        return (bool)get_config('local_nitro', 'version');
    }
}
