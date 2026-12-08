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
 * Learner course overview: progress + ordered learning steps.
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
$context = context_course::instance($course->id);

ui::learner_page('/local/nitro/course.php', ['id' => $id], format_string($course->fullname, true, ['context' => $context]));

$back = new moodle_url('/local/nitro/courses.php');

if (!is_enrolled($context, $USER, '', true) && !has_capability('moodle/course:view', $context)) {
    echo $OUTPUT->header();
    echo '<div class="nitro-ui nitro-learner-ui"><a class="m-back" href="' . $back->out() . '">' . ui::icon('arrowLeft', 15)
        . ' Kembali</a><div class="m-none">Course belum didaftarkan. Hubungi Admin.</div></div>';
    echo $OUTPUT->footer();
    exit;
}

$s = data::summary($course, $USER->id);
$post = $s->post;

if ($s->passed) {
    $cta = ['Lihat Hasil & Sertifikat', new moodle_url('/local/nitro/certificate.php', ['id' => $id])];
} else if ($s->next && $s->next->url) {
    $cta = [$s->started ? 'Lanjutkan Belajar' : 'Mulai Belajar', new moodle_url($s->next->url)];
} else if ($post && $post->attempts) {
    $cta = ['Lihat Grade', new moodle_url('/local/nitro/grade.php', ['id' => $id])];
} else {
    $cta = ['Buka Course', new moodle_url('/course/view.php', ['id' => $id])];
}

/**
 * Icon for an activity type.
 *
 * @param stdClass $step
 * @return string
 */
function local_nitro_step_icon(stdClass $step): string {
    if ($step->modname === 'quiz') {
        return 'clipboard';
    }
    if (in_array($step->modname, ['h5pactivity', 'scorm', 'hvp', 'lesson'])) {
        return 'play';
    }
    if (in_array($step->modname, ['forum', 'chat'])) {
        return 'users';
    }
    if (in_array($step->modname, ['assign', 'feedback', 'survey', 'questionnaire'])) {
        return 'edit';
    }
    return 'file';
}

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<a class="m-back" href="' . $back->out() . '">' . ui::icon('arrowLeft', 15) . ' Kembali ke Course Saya</a>';
echo '<span class="m-pill">' . s(data::category_name($course)) . '</span>';
echo '<h1 class="m-title m-title--course">' . format_string($course->fullname) . '</h1>';
$intro = data::course_summary($course, 400);
if ($intro !== '') {
    echo '<p class="m-intro">' . s($intro) . '</p>';
}

echo '<div class="m-card m-pad"><div class="m-progress"><div class="m-ring" style="--p:' . $s->progress . '"><div>'
    . $s->progress . '%</div></div><div><strong class="m-progress-title">Progress Belajar</strong><p class="m-muted">'
    . $s->donecount . ' dari ' . $s->trackedcount . ' tahap selesai</p></div></div>'
    . '<a class="m-btn" href="' . $cta[1]->out() . '">' . s($cta[0]) . ' ' . ui::icon('arrow', 19) . '</a></div>';

$facts = [];
$facts[] = count($s->steps) . ' tahap pembelajaran';
if ($post) {
    $facts[] = 'Nilai lulus post-test ' . $post->pass . '/100';
    if ($post->maxattempts) {
        $facts[] = 'Maks. ' . $post->maxattempts . ' kali post-test';
    }
}
$facts[] = 'Tenggat: ' . data::deadline($course);
echo '<div class="m-card m-pad m-info-card"><strong>Informasi course</strong><p class="m-muted">'
    . s(implode(' · ', $facts)) . '</p></div>';

echo '<h2 class="m-label m-section-title">Urutan Pembelajaran</h2>';
echo '<p class="m-muted m-section-desc">Selesaikan tahap satu per satu. Tahap berikutnya terbuka otomatis.</p>';

if (!$s->steps) {
    echo '<div class="m-none">Materi course belum tersedia.</div>';
}
$i = 0;
foreach ($s->steps as $step) {
    $i++;
    if ($step->done) {
        [$status, $cls, $icon] = ['Selesai', 'done', 'check'];
    } else if ($step->locked) {
        [$status, $cls, $icon] = ['Terkunci', 'locked', 'lock'];
    } else if ($step->next) {
        [$status, $cls, $icon] = ['Berikutnya', 'active', local_nitro_step_icon($step)];
    } else {
        [$status, $cls, $icon] = [$step->tracked ? 'Belum selesai' : 'Buka', '', local_nitro_step_icon($step)];
    }
    $sub = $step->locked && $step->availability !== '' ? $step->availability : $step->section . ' · ' . $step->type;
    $inner = '<span class="m-step-icon">' . ui::icon($icon, 19) . '</span><span class="m-step-main"><strong>' . $i . '. '
        . s($step->name) . '</strong><small>' . s($sub) . '</small></span><span class="m-step-status">' . s($status)
        . ($step->locked ? '' : ' ' . ui::icon('chevron', 15)) . '</span>';
    if ($step->locked || !$step->url) {
        echo '<div class="m-step ' . $cls . '" aria-disabled="true">' . $inner . '</div>';
    } else {
        echo '<a class="m-step ' . $cls . '" href="' . s($step->url) . '">' . $inner . '</a>';
    }
}

echo '</div>';
echo $OUTPUT->footer();
