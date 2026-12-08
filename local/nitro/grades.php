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
 * Learner grades overview ("Grade").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

ui::learner_page('/local/nitro/grades.php', [], 'Grade Saya');

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<p class="m-eyebrow">Hasil Belajar</p><h1 class="m-title">Grade Saya</h1>';
echo '<p class="m-intro">Lihat nilai pre-test, post-test, dan sisa kesempatan ujian untuk setiap course.</p>';

$courses = data::user_courses($USER->id);
if (!$courses) {
    echo '<div class="m-none">Kamu belum terdaftar di course apa pun.</div>';
}
foreach ($courses as $c) {
    $s = data::summary($c, $USER->id);
    $pre = $s->pre;
    $post = $s->post;
    $tries = $post ? $post->attempts : 0;
    $max = $post && $post->maxattempts ? $post->maxattempts : null;
    if ($s->passed) {
        [$label, $kind] = ['Lulus', 'good'];
    } else if ($post && $max && $tries >= $max) {
        [$label, $kind] = ['Kesempatan habis', 'warn'];
    } else if ($tries > 0) {
        [$label, $kind] = ['Perlu mengulang', 'warn'];
    } else {
        [$label, $kind] = ['Belum ada nilai', 'gray'];
    }
    $prescore = $pre && $pre->score !== null ? $pre->score . '/100' : '—';
    $postscore = $post && $post->score !== null ? $post->score . '/100' : '—';

    echo '<article class="m-card m-grade-card"><div class="m-pad">' . ui::pill($label, $kind)
        . '<h2 class="m-grade-course">' . format_string($c->fullname) . '</h2>'
        . '<div class="m-grade-metrics"><div><span>Pre-test</span><strong>' . $prescore . '</strong></div>'
        . '<div><span>Post-test</span><strong>' . $postscore . '</strong></div></div>'
        . '<div class="m-row m-grade-foot"><span>Percobaan post-test</span><b>' . $tries
        . ($max ? ' dari ' . $max : '') . '</b></div>';
    if ($tries > 0) {
        echo '<a class="m-btn" href="' . (new moodle_url('/local/nitro/grade.php', ['id' => $c->id]))->out()
            . '">Lihat Detail Grade ' . ui::icon('arrow', 17) . '</a>';
    } else {
        echo '<a class="m-btn secondary" href="' . (new moodle_url('/local/nitro/course.php', ['id' => $c->id]))->out() . '">'
            . ($s->started ? 'Lanjutkan Course' : 'Buka Course') . ' ' . ui::icon('arrow', 17) . '</a>';
    }
    echo '</div></article>';
}

echo '</div>';
echo $OUTPUT->footer();
