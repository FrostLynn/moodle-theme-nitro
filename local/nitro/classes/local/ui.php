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
use moodle_url;

/**
 * Shared page setup and small UI components (markup mirrors the Nitro design reference).
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class ui {

    /** @var array SVG paths, stroke style. */
    const ICONS = [
        'home' => '<path d="m3 10 9-7 9 7v10H3z"/><path d="M9 20v-7h6v7"/>',
        'book' => '<path d="M4 19.5A2.5 2.5 0 0 1 6.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 0 1 4 19.5v-15A2.5 2.5 0 0 1 6.5 2z"/>',
        'users' => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/>'
            . '<path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
        'chart' => '<path d="M3 3v18h18"/><path d="m7 15 4-4 4 3 5-7"/>',
        'bell' => '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        'upload' => '<path d="M12 16V3m-5 5 5-5 5 5"/><path d="M4 16v4h16v-4"/>',
        'download' => '<path d="M12 3v12m-5-5 5 5 5-5"/><path d="M4 17v4h16v-4"/>',
        'plus' => '<path d="M12 5v14M5 12h14"/>',
        'search' => '<circle cx="11" cy="11" r="7"/><path d="m16 16 5 5"/>',
        'check' => '<path d="m5 12 4 4L19 6"/>',
        'arrow' => '<path d="M5 12h14m-6-6 6 6-6 6"/>',
        'arrowLeft' => '<path d="M19 12H5m6-6-6 6 6 6"/>',
        'chevron' => '<path d="m9 18 6-6-6-6"/>',
        'shield' => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/><path d="m9 12 2 2 4-4"/>',
        'lock' => '<rect x="5" y="11" width="14" height="10" rx="2"/><path d="M8 11V7a4 4 0 0 1 8 0v4"/>',
        'award' => '<circle cx="12" cy="8" r="6"/><path d="m8 13-1 9 5-3 5 3-1-9"/>',
        'play' => '<path d="m8 5 11 7-11 7z"/>',
        'layers' => '<path d="m12 2 10 6-10 6L2 8z"/><path d="m2 12 10 6 10-6M2 16l10 6 10-6"/>',
        'clipboard' => '<path d="M9 3h6v4H9z"/><path d="M9 5H5v17h14V5h-4"/><path d="M8 12h8M8 16h8"/>',
        'clock' => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l4 2"/>',
        'file' => '<path d="M6 2h9l5 5v15H6z"/><path d="M15 2v5h5"/>',
        'edit' => '<path d="m4 17 12-12 3 3-12 12-4 1z"/>',
        'calendar' => '<rect x="3" y="5" width="18" height="16" rx="2"/><path d="M7 3v4M17 3v4M3 10h18"/>',
        'smartphone' => '<rect x="6" y="2" width="12" height="20" rx="2"/><path d="M11 18h2"/>',
        'reset' => '<path d="M3 11a9 9 0 1 1 2 7"/><path d="M3 3v8h8"/>',
        'eye' => '<path d="M2 12s4-7 10-7 10 7 10 7-4 7-10 7-10-7-10-7z"/><circle cx="12" cy="12" r="3"/>',
        'info' => '<circle cx="12" cy="12" r="10"/><path d="M12 10v7M12 6h.01"/>',
        'settings' => '<circle cx="12" cy="12" r="3"/><path d="M12 2v3M12 19v3M4.2 4.2l2.1 2.1M17.7 17.7l2.1 2.1M2 12h3M19 12h3'
            . 'M4.2 19.8l2.1-2.1M17.7 6.3l2.1-2.1"/>',
        'mail' => '<rect x="2" y="4" width="20" height="16" rx="2"/><path d="m2 7 10 7 10-7"/>',
        'logout' => '<path d="M9 21H4V3h5M16 17l5-5-5-5M21 12H9"/>',
        'trash' => '<path d="M3 6h18M8 6V4h8v2M19 6l-1 14H6L5 6"/>',
        'sun' => '<circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2'
            . 'M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/>',
        'moon' => '<path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/>',
        'more' => '<circle cx="12" cy="5" r="1.4" fill="currentColor"/><circle cx="12" cy="12" r="1.4" fill="currentColor"/>'
            . '<circle cx="12" cy="19" r="1.4" fill="currentColor"/>',
    ];

    /**
     * Inline SVG icon.
     *
     * @param string $name
     * @param int $size
     * @param string $class
     * @return string
     */
    public static function icon(string $name, int $size = 17, string $class = ''): string {
        $path = self::ICONS[$name] ?? self::ICONS['info'];
        $cls = $class !== '' ? ' class="' . s($class) . '"' : '';
        return '<svg' . $cls . ' width="' . $size . '" height="' . $size . '" viewBox="0 0 24 24" fill="none" stroke="currentColor"'
            . ' stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
    }

    /**
     * Configure $PAGE for a learner page.
     *
     * @param string $path
     * @param array $params
     * @param string $title
     */
    public static function learner_page(string $path, array $params, string $title): void {
        global $PAGE;
        require_login(null, false);
        if (isguestuser()) {
            redirect(get_login_url());
        }
        self::setup($path, $params, $title, 'nitro-learner');
    }

    /**
     * Configure $PAGE for an admin page (managers only).
     *
     * @param string $path
     * @param array $params
     * @param string $title
     */
    public static function admin_page(string $path, array $params, string $title): void {
        require_login(null, false);
        if (!data::is_manager()) {
            throw new \required_capability_exception(context_system::instance(), 'local/nitro:manage', 'nopermissions', '');
        }
        self::setup($path, $params, $title, 'nitro-admin');
    }

    /**
     * Common page setup.
     *
     * @param string $path
     * @param array $params
     * @param string $title
     * @param string $bodyclass
     */
    protected static function setup(string $path, array $params, string $title, string $bodyclass): void {
        global $PAGE, $SITE;
        $PAGE->set_context(context_system::instance());
        $PAGE->set_url(new moodle_url($path, $params));
        $PAGE->set_pagelayout('standard');
        $PAGE->set_title($title . ' | ' . format_string($SITE->shortname));
        $PAGE->set_heading($title);
        $PAGE->add_body_class('nitro-page ' . $bodyclass);
        $PAGE->requires->js(new moodle_url('/local/nitro/js/ui.js'));
    }

    /**
     * Admin page heading (eyebrow, title, description, actions).
     *
     * @param string $eyebrow
     * @param string $title
     * @param string $desc
     * @param string $actions raw HTML
     * @return string
     */
    public static function page_head(string $eyebrow, string $title, string $desc = '', string $actions = ''): string {
        return '<div class="page-head"><div><p class="eyebrow">' . s($eyebrow) . '</p><h1>' . s($title) . '</h1>'
            . ($desc !== '' ? '<p>' . s($desc) . '</p>' : '') . '</div>'
            . ($actions !== '' ? '<div class="action-row">' . $actions . '</div>' : '') . '</div>';
    }

    /**
     * Link styled as a button.
     *
     * @param string $labelhtml already-safe HTML (escape text with s())
     * @param moodle_url|string $url
     * @param string $kind primary|''|small...
     * @param array $attrs
     * @return string
     */
    public static function link_button(string $labelhtml, $url, string $kind = 'primary', array $attrs = []): string {
        $attrs['href'] = $url instanceof moodle_url ? $url->out(false) : $url;
        $attrs['class'] = trim('a-btn ' . $kind . ' ' . ($attrs['class'] ?? ''));
        return \html_writer::tag('a', $labelhtml, $attrs);
    }

    /**
     * Dashboard metric card.
     *
     * @param string $label
     * @param string $value
     * @param string $icon
     * @return string
     */
    public static function metric(string $label, string $value, string $icon): string {
        return '<div class="metric"><div class="metric-icon">' . self::icon($icon, 19) . '</div><div><span>' . s($label)
            . '</span><strong>' . s($value) . '</strong></div></div>';
    }

    /**
     * Status chip.
     *
     * @param string $label
     * @param string $kind good|warn|bad|gray|''
     * @return string
     */
    public static function chip(string $label, string $kind = ''): string {
        return '<span class="chip ' . s($kind) . '">' . s($label) . '</span>';
    }

    /**
     * Learner status pill (m-pill colours).
     *
     * @param string $label
     * @param string $kind good|warn|bad|gray|''
     * @return string
     */
    public static function pill(string $label, string $kind = ''): string {
        $map = ['good' => 'green', 'warn' => 'orange', 'bad' => 'orange', 'gray' => 'gray', '' => ''];
        return '<span class="m-pill ' . ($map[$kind] ?? '') . '">' . s($label) . '</span>';
    }

    /**
     * Thin progress bar with percentage.
     *
     * @param int $pct
     * @return string
     */
    public static function mini_progress(int $pct): string {
        $pct = max(0, min(100, $pct));
        return '<span class="mini-progress"><i style="width:' . $pct . '%"></i></span><b class="report-percent">' . $pct . '%</b>';
    }

    /**
     * Empty state box.
     *
     * @param string $title
     * @param string $text
     * @return string
     */
    public static function empty_state(string $title, string $text = ''): string {
        return '<div class="empty-state"><strong>' . s($title) . '</strong>' . s($text) . '</div>';
    }

    /**
     * Flash message stored in session (shown once on next page).
     *
     * @param string $message
     * @param string $kind good|bad
     */
    public static function flash(string $message, string $kind = 'good'): void {
        global $SESSION;
        $SESSION->local_nitro_flash = ['msg' => $message, 'kind' => $kind];
    }

    /**
     * Render and clear the flash message as a toast.
     *
     * @return string
     */
    public static function render_flash(): string {
        global $SESSION;
        if (empty($SESSION->local_nitro_flash)) {
            return '';
        }
        $f = $SESSION->local_nitro_flash;
        unset($SESSION->local_nitro_flash);
        $kind = $f['kind'] === 'bad' ? 'bad' : 'good';
        return '<div class="nitro-toast ' . $kind . '" role="status" data-nitro-toast>'
            . self::icon($kind === 'bad' ? 'info' : 'check', 17) . ' <span>' . s($f['msg']) . '</span></div>';
    }

    /**
     * Initials for a user.
     *
     * @param \stdClass $user
     * @return string
     */
    public static function initials(\stdClass $user): string {
        $out = '';
        foreach (preg_split('/\s+/', trim(fullname($user))) as $p) {
            if ($p !== '' && \core_text::strlen($out) < 2) {
                $out .= \core_text::strtoupper(\core_text::substr($p, 0, 1));
            }
        }
        return $out;
    }

    /**
     * Output a CSV download and stop.
     *
     * @param string $filename
     * @param array $rows
     */
    public static function send_csv(string $filename, array $rows): void {
        \core\session\manager::write_close();
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="' . $filename . '"');
        header('Cache-Control: private, max-age=0');
        $out = fopen('php://output', 'w');
        fwrite($out, "\xEF\xBB\xBF");
        foreach ($rows as $row) {
            fputcsv($out, $row, ',', '"', '\\');
        }
        fclose($out);
        die;
    }
}
