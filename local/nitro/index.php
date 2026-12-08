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
 * Learner home ("Beranda").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

ui::learner_page('/local/nitro/index.php', [], 'Beranda');

// Admins/managers have their own overview.
if (data::is_manager()) {
    redirect(new moodle_url('/local/nitro/admin/index.php'));
}

$courses = data::user_courses($USER->id);
$summaries = [];
foreach ($courses as $c) {
    $summaries[] = data::summary($c, $USER->id);
}
$continue = null;
foreach ($summaries as $s) {
    if (!$s->passed) {
        $continue = $s;
        break;
    }
}

$dealer = trim((string)$USER->institution) !== '' ? $USER->institution : 'Nitro Learning Portal';

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<p class="m-eyebrow">' . s($dealer) . '</p>';
echo '<h1 class="m-title">Halo, ' . s($USER->firstname) . '! 👋</h1>';
echo '<p class="m-intro">Yuk, lanjutkan pembelajaranmu hari ini.</p>';

if ($continue) {
    $c = $continue->course;
    echo '<div class="m-personal"><span class="m-personal-label">LANJUT BELAJAR</span>'
        . '<h2>' . format_string($c->fullname) . '</h2>'
        . '<p>' . $continue->progress . '% selesai · ' . $continue->donecount . ' dari ' . $continue->trackedcount . ' aktivitas</p>'
        . '<a class="m-btn" href="' . (new moodle_url('/local/nitro/course.php', ['id' => $c->id]))->out() . '">Lanjutkan '
        . ui::icon('arrow', 15) . '</a></div>';
}

echo '<div class="m-row m-section-head"><h2 class="m-label">Course Saya</h2><span class="m-muted">'
    . count($courses) . ' course</span></div>';

if (!$summaries) {
    echo '<div class="m-none">Belum ada course. Hubungi Admin untuk didaftarkan.</div>';
}
foreach ($summaries as $s) {
    $c = $s->course;
    $url = $s->passed ? new moodle_url('/local/nitro/certificate.php', ['id' => $c->id])
        : new moodle_url('/local/nitro/course.php', ['id' => $c->id]);
    echo '<article class="m-card m-course">'
        . '<div class="m-course-thumb"><img class="m-course-image" src="' . s(data::course_image($c)) . '" alt="" loading="lazy">'
        . '<span class="m-pill">' . s(data::category_name($c)) . '</span></div>'
        . '<div class="m-pad"><h3>' . format_string($c->fullname) . '</h3>'
        . '<p>' . s(data::course_summary($c)) . '</p>'
        . '<div class="m-row m-progress-row"><span class="m-muted">Progress pembelajaran</span><b>' . $s->progress . '%</b></div>'
        . '<div class="m-track"><i style="width:' . $s->progress . '%"></i></div>'
        . '<div class="m-row m-course-foot">' . ui::pill($s->status, $s->statuskind)
        . '<a class="m-btn m-btn--inline" href="' . $url->out() . '">' . ($s->passed ? 'Lihat hasil' : 'Buka course') . ' '
        . ui::icon('arrow', 14) . '</a></div></div></article>';
}

echo '</div>';
echo ui::render_flash();
echo $OUTPUT->footer();
