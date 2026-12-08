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
 * Validate a hex color setting value, returning the fallback if empty or invalid.
 *
 * @param mixed $value
 * @param string $fallback
 * @return string
 */
function theme_nitro_clean_hex($value, string $fallback): string {
    $v = trim((string)$value);
    return preg_match('/^#(?:[0-9a-fA-F]{3}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $v) ? $v : $fallback;
}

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
 * Pre-SCSS variables so Boost's compiled Bootstrap palette matches Nitro settings.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nitro_get_pre_scss($theme) {
    $primary = theme_nitro_clean_hex($theme->settings->primarycolor ?? '', '#1765ed');
    return "\$primary: {$primary};\n";
}

/**
 * Extra SCSS injecting Nitro custom color tokens, footer text, and raw SCSS.
 * Uses html:root specificity so admin color picks override static :root defaults
 * across both theme_nitro and local_nitro.
 *
 * @param theme_config $theme
 * @return string
 */
function theme_nitro_get_extra_scss($theme) {
    $s = $theme->settings;

    $primary = theme_nitro_clean_hex($s->primarycolor ?? '', '#1765ed');
    $cta = theme_nitro_clean_hex($s->ctacolor ?? '', '#f47a00');
    $ctahover = theme_nitro_clean_hex($s->ctahovercolor ?? '', '#db6700');
    $navy = theme_nitro_clean_hex($s->navycolor ?? '', '#101e42');
    $canvas = theme_nitro_clean_hex($s->canvascolor ?? '', '#f5f7fb');
    $topbar = theme_nitro_clean_hex($s->topbarcolor ?? '', '#ffffff');
    $darkprimary = theme_nitro_clean_hex($s->darkprimarycolor ?? '', '#82b1ff');
    $darkcanvas = theme_nitro_clean_hex($s->darkcanvascolor ?? '', '#0d1322');

    $css = "html:root {\n"
        . "    --nitro-blue: {$primary};\n"
        . "    --nitro-cta: {$cta};\n"
        . "    --nitro-cta-dark: {$ctahover};\n"
        . "    --nitro-navy: {$navy};\n"
        . "    --nitro-title: {$navy};\n"
        . "    --nitro-canvas: {$canvas};\n"
        . "    --nitro-topbar-bg: {$topbar};\n"
        . "    --nitro-primary-tint: color-mix(in srgb, {$primary} 11%, #ffffff);\n"
        . "}\n"
        . "html[data-bs-theme=\"dark\"]:root {\n"
        . "    --nitro-accent-fg: {$darkprimary};\n"
        . "    --nitro-canvas: {$darkcanvas};\n"
        . "    --nitro-topbar-bg: var(--nitro-surface, #151d2f);\n"
        . "    --nitro-primary-tint: color-mix(in srgb, {$darkprimary} 18%, #151d2f);\n"
        . "}\n";

    $footertext = trim((string)($s->footertext ?? ''));
    if ($footertext !== '') {
        $escaped = addcslashes(preg_replace('/[\r\n]+/', ' ', $footertext), "'\\");
        $css .= "footer#page-footer::after {\n    content: '{$escaped}';\n}\n";
    }

    if (!empty($s->rawscss)) {
        $css .= "\n" . $s->rawscss . "\n";
    }

    return $css;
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

/**
 * Serve theme_nitro uploaded files (logo and login illustration).
 *
 * @param stdClass $course
 * @param stdClass $cm
 * @param context $context
 * @param string $filearea
 * @param array $args
 * @param bool $forcedownload
 * @param array $options
 * @return bool
 */
function theme_nitro_pluginfile($course, $cm, $context, $filearea, $args, $forcedownload, array $options = []) {
    if ($context->contextlevel == CONTEXT_SYSTEM && in_array($filearea, ['logo', 'loginart'], true)) {
        $theme = theme_config::load('nitro');
        if (!array_key_exists('cacheability', $options)) {
            $options['cacheability'] = 'public';
        }
        return $theme->setting_file_serve($filearea, $args, $forcedownload, $options);
    }
    send_file_not_found();
}
