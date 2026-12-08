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
 * Learner post-test grading detail.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

$id = required_param('id', PARAM_INT);
$course = get_course($id);

ui::learner_page('/local/nitro/grade.php', ['id' => $id], 'Hasil Post-test');

$back = new moodle_url('/local/nitro/grades.php');
if (!is_enrolled(context_course::instance($id), $USER, '', true)) {
    redirect($back);
}

$s = data::summary($course, $USER->id);
$post = $s->post;

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<a class="m-back" href="' . $back->out() . '">' . ui::icon('arrowLeft', 15) . ' Kembali ke Grade</a>';
echo '<p class="m-eyebrow">Grading</p><h1 class="m-title">Hasil Post-test</h1><p class="m-intro">'
    . format_string($course->fullname) . '</p>';

if (!$post || !$post->attempts) {
    echo '<div class="m-none">Belum ada hasil post-test untuk course ini.</div></div>';
    echo $OUTPUT->footer();
    exit;
}

$pass = $s->passed;
$score = (int)$post->score;
$max = $post->maxattempts;
$remain = $max ? max(0, $max - $post->attempts) : null;
if ($pass) {
    $msg = 'Nilai kamu sudah memenuhi batas lulus. Kamu bisa lanjut melihat sertifikat.';
} else if ($remain === null) {
    $msg = 'Kamu dapat mengerjakan ulang post-test untuk memperbaiki nilai.';
} else if ($remain > 0) {
    $msg = "Kamu masih punya {$remain} kesempatan lagi untuk mengerjakan ulang post-test.";
} else {
    $msg = 'Kesempatan mengerjakan post-test sudah habis. Hubungi Admin bila perlu bantuan.';
}

echo '<div class="m-card m-pad m-score-card"><div class="m-score-attempt">Percobaan ' . $post->attempts
    . ($max ? ' dari ' . $max : '') . '</div><div class="m-score ' . ($pass ? 'pass' : 'fail') . '">' . $score
    . '</div><div class="m-score-of">dari 100</div><div class="m-score-pill">' . ui::pill($pass ? 'Lulus' : 'Belum Lulus',
    $pass ? 'good' : 'gray') . '</div><p class="m-muted">' . s($msg) . '</p></div>';

echo '<div class="m-card m-pad m-summary-card"><h3>Ringkasan Penilaian</h3>'
    . '<div class="m-row"><span>Nilai minimum lulus</span><b>' . $post->pass . '</b></div>'
    . '<div class="m-row"><span>Percobaan terpakai</span><b>' . $post->attempts . ($max ? ' / ' . $max : '') . '</b></div>'
    . ($s->pre && $s->pre->score !== null ? '<div class="m-row"><span>Nilai pre-test</span><b>' . $s->pre->score . '</b></div>' : '')
    . '<div class="m-row"><span>Status</span><b class="' . ($pass ? 'text-pass' : 'text-fail') . '">'
    . ($pass ? 'Lulus' : 'Belum lulus') . '</b></div></div>';

echo '<div class="m-actions">';
if ($pass) {
    echo '<a class="m-btn" href="' . (new moodle_url('/local/nitro/certificate.php', ['id' => $id]))->out() . '">Lihat Sertifikat '
        . ui::icon('arrow', 16) . '</a>';
} else if (($remain === null || $remain > 0) && $post->url) {
    echo '<a class="m-btn" href="' . s($post->url) . '">Coba Lagi Post-test ' . ui::icon('arrow', 16) . '</a>';
}
echo '<a class="m-btn secondary" href="' . (new moodle_url('/local/nitro/course.php', ['id' => $id]))->out()
    . '">Kembali ke Course</a></div>';

echo '</div>';
echo $OUTPUT->footer();
