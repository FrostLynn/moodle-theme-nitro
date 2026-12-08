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
 * Course result + printable certificate.
 *
 * Managers may view a learner's certificate with &userid=.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

$id = required_param('id', PARAM_INT);
$userid = optional_param('userid', 0, PARAM_INT);
$course = get_course($id);

ui::learner_page('/local/nitro/certificate.php', ['id' => $id] + ($userid ? ['userid' => $userid] : []), 'Hasil Pembelajaran');

if ($userid && $userid != $USER->id) {
    if (!data::is_manager()) {
        throw new required_capability_exception(context_system::instance(), 'local/nitro:manage', 'nopermissions', '');
    }
    $learner = core_user::get_user($userid, '*', MUST_EXIST);
} else {
    $learner = $USER;
}

$s = data::summary($course, $learner->id, $learner->id == $USER->id);
$back = $learner->id == $USER->id ? new moodle_url('/local/nitro/course.php', ['id' => $id])
    : new moodle_url('/local/nitro/admin/reports.php', ['course' => $id]);

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<a class="m-back d-print-none" href="' . $back->out() . '">' . ui::icon('arrowLeft', 15) . ' Kembali</a>';
echo '<div class="d-print-none"><p class="m-eyebrow">Hasil Pembelajaran</p><h1 class="m-title">'
    . ($s->passed ? 'Selamat, kamu lulus! 🎉' : 'Pembelajaran belum selesai') . '</h1><p class="m-intro">'
    . format_string($course->fullname) . '</p></div>';

if ($s->passed) {
    $score = $s->post && $s->post->score !== null ? $s->post->score . ' / 100' : '100%';
    $date = $s->completed ? $DB->get_field_select('course_completions', 'timecompleted',
        'course = :c AND userid = :u AND timecompleted IS NOT NULL', ['c' => $id, 'u' => $learner->id]) : time();
    echo '<div class="m-card m-pad m-result-card d-print-none"><span class="m-result-icon">' . ui::icon('award', 42)
        . '</span><h2>' . s($score) . '</h2>' . ui::pill('LULUS · Sertifikat tersedia', 'good') . '</div>';
    echo '<div class="m-cert" id="certificate"><strong class="m-cert-brand">NITRO LMS</strong><h2>SERTIFIKAT</h2>'
        . '<small>Diberikan kepada</small><div class="name">' . s(fullname($learner)) . '</div>'
        . '<small>atas penyelesaian pembelajaran</small><h3>' . format_string($course->fullname) . '</h3>'
        . '<hr><small>Nitro · Learning Portal</small><small class="m-cert-date">'
        . userdate($date, '%d %B %Y') . '</small></div>';
    echo '<button type="button" class="m-btn m-print d-print-none" data-nitro-print>' . ui::icon('download', 16)
        . ' Simpan / Cetak Sertifikat</button>';
} else {
    echo '<div class="m-card m-pad"><p class="m-muted">Selesaikan semua materi dan post-test untuk membuka sertifikat.</p>'
        . '<div class="m-row"><span>Progress</span><b>' . $s->progress . '%</b></div><div class="m-track m-track--spaced"><i style="width:'
        . $s->progress . '%"></i></div><a class="m-btn" href="' . (new moodle_url('/local/nitro/course.php', ['id' => $id]))->out()
        . '">Lanjutkan Belajar ' . ui::icon('arrow', 15) . '</a></div>';
}

echo '</div>';
echo $OUTPUT->footer();
