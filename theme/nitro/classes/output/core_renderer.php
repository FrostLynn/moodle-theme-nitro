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

namespace theme_nitro\output;

use moodle_url;

/**
 * Core renderer for theme_nitro (extends Boost's core_renderer).
 *
 * @package   theme_nitro
 * @copyright 2026 Nitro Learning Portal
 * @license   http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class core_renderer extends \theme_boost\output\core_renderer {

    /**
     * Is the local_nitro portal plugin installed and active.
     *
     * @return bool
     */
    public static function nitro_active(): bool {
        return class_exists(\local_nitro\local\nav::class) && \local_nitro\local\nav::active();
    }

    /**
     * Resolve topbar logo URL: Nitro theme setting -> Moodle compact logo -> default nitro-mark.svg.
     *
     * @return string
     */
    protected function nitro_logo_url(): string {
        $custom = $this->page->theme->setting_file_url('logo', 'logo');
        if (!empty($custom)) {
            return (string)$custom;
        }
        $compact = $this->get_compact_logo_url(null, 44);
        if ($compact) {
            return $compact->out(false);
        }
        return $this->image_url('nitro-mark', 'theme_nitro')->out(false);
    }

    /**
     * Resolve custom brand title and subtitle from Nitro settings with site fallbacks.
     *
     * @return array [title, subtitle]
     */
    protected function nitro_brand_labels(): array {
        global $SITE;

        $settings = $this->page->theme->settings;
        $title = trim((string)($settings->brandtitle ?? ''));
        if ($title === '') {
            $title = 'Learning Portal';
        }

        $sub = trim((string)($settings->brandsub ?? ''));
        if ($sub === '') {
            $sitecontext = \context_course::instance(SITEID);
            $sitename = format_string($SITE->fullname, true, ['context' => $sitecontext]);
            $sub = $sitename !== '' ? $sitename : 'Nitro LMS';
        }

        return [$title, $sub];
    }

    /**
     * Context for the Nitro top bar (white brand header + horizontal pill menu).
     * Uses local_nitro when installed, and gracefully falls back to Moodle primary
     * navigation so the theme always renders cleanly even standalone.
     *
     * @return array
     */
    public function nitro_navbar(): array {
        global $USER;

        $this->nitro_inline_quiz_navigation();

        $logourl = $this->nitro_logo_url();
        [$brandtitle, $brandsub] = $this->nitro_brand_labels();

        if (self::nitro_active()) {
            $ctx = \local_nitro\local\nav::navbar($this->page);
            $ctx['logourl'] = $logourl;
            $ctx['brandtitle'] = $brandtitle;
            $ctx['brandsub'] = $brandsub;
            return $ctx;
        }

        // Standalone fallback when local_nitro is not installed yet.
        $loggedin = isloggedin() && !isguestuser();

        $navitems = [];
        $current = '';
        try {
            $current = $this->page->url->out_as_local_url(false);
        } catch (\Throwable $e) {
            $current = '';
        }

        if ($loggedin) {
            $items = [
                ['Dashboard', '/my/', '<path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-7h6v7"/>', ['/my/index.php', '/my/']],
                ['My courses', '/my/courses.php', '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>', ['/my/courses.php', '/course/', '/mod/']],
            ];
            if (has_capability('moodle/site:config', \context_system::instance())) {
                $items[] = [
                    'Site administration',
                    '/admin/search.php',
                    '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
                    ['/admin/'],
                ];
            }
            foreach ($items as $item) {
                $active = false;
                foreach ($item[3] as $prefix) {
                    if ($current !== '' && strpos($current, $prefix) === 0) {
                        $active = true;
                        break;
                    }
                }
                $navitems[] = [
                    'label' => $item[0],
                    'url' => (new moodle_url($item[1]))->out(false),
                    'icon' => '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $item[2] . '</svg>',
                    'active' => $active,
                ];
            }
        }

        return [
            'loggedin' => $loggedin,
            'homeurl' => (new moodle_url('/my/'))->out(false),
            'logourl' => $logourl,
            'brandtitle' => $brandtitle,
            'brandsub' => $brandsub,
            'navitems' => $navitems,
            'hasnavitems' => !empty($navitems),
            'fullname' => $loggedin ? fullname($USER) : '',
            'logouturl' => (new moodle_url('/login/logout.php', ['sesskey' => sesskey()]))->out(false),
            'logouticon' => '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/></svg>',
            'moreicon' => '<svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="5" r="1.4" fill="currentColor"/><circle cx="12" cy="12" r="1.4" fill="currentColor"/><circle cx="12" cy="19" r="1.4" fill="currentColor"/></svg>',
            'loginurl' => get_login_url(),
        ];
    }

    /**
     * Render the Nitro split-screen login form (username/email + password default,
     * with optional WhatsApp OTP tab when local_nitro OTP is enabled).
     *
     * @param \core_auth\output\login $form
     * @return string
     */
    public function render_login(\core_auth\output\login $form) {
        $context = $form->export_for_template($this);
        [$brandtitle, $brandsub] = $this->nitro_brand_labels();

        $customart = $this->page->theme->setting_file_url('loginart', 'loginart');
        $arturl = !empty($customart)
            ? (string)$customart
            : (new moodle_url('/theme/nitro/pix/login-art.webp'))->out(false);

        $context->nitrologin = true;
        $context->nitroarturl = $arturl;
        $context->nitrosubbrand = $brandsub . ' · ' . $brandtitle;
        $context->nitrowatab = false;
        $context->nitrootp = null;

        if (self::nitro_active()) {
            \local_nitro\local\nav::login($context);
        }

        return $this->render_from_template('core/loginform', $context);
    }

    /**
     * On phones and tablets (below 992px) move quiz navigation inline above the questions.
     */
    private function nitro_inline_quiz_navigation(): void {
        static $done = false;
        if ($done || !in_array($this->page->pagetype, ['mod-quiz-attempt', 'mod-quiz-review'], true)) {
            return;
        }
        $done = true;
        $this->page->requires->js_amd_inline(<<<'JS'
(function() {
    if (!window.matchMedia('(max-width: 991.98px)').matches) {
        return;
    }
    var nav = document.getElementById('mod_quiz_navblock');
    var main = document.querySelector('#region-main [role="main"]') || document.getElementById('region-main');
    if (!nav || !main) {
        return;
    }
    nav.classList.add('nitro-quiznav-inline');
    main.insertBefore(nav, main.firstChild);
})();
JS);
    }
}
