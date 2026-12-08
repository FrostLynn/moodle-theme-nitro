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
 * Learner course catalog ("Course").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

ui::learner_page('/local/nitro/courses.php', [], 'Katalog Course');

$mine = [];
foreach (data::user_courses($USER->id) as $c) {
    $mine[$c->id] = $c;
}
$others = [];
foreach (data::courses() as $c) {
    if (!isset($mine[$c->id]) && $c->visible) {
        $others[$c->id] = $c;
    }
}

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<p class="m-eyebrow">Pembelajaran</p><h1 class="m-title">Katalog Course</h1>';
echo '<p class="m-intro">Pilih materi yang telah didaftarkan oleh Admin.</p>';

if (!$mine && !$others) {
    echo '<div class="m-none">Belum ada course yang tersedia.</div>';
}
foreach ($mine + $others as $c) {
    $enrolled = isset($mine[$c->id]);
    echo '<div class="m-card m-pad m-catalog">'
        . '<div class="ai-catalog-top"><img class="ai-catalog-image" src="' . s(data::course_image($c)) . '" alt="" loading="lazy">'
        . '<span class="m-pill">' . s(data::category_name($c)) . '</span></div>'
        . '<h3>' . format_string($c->fullname) . '</h3><p class="m-muted">' . s(data::course_summary($c)) . '</p>'
        . '<div class="m-row m-catalog-foot">'
        . ($enrolled ? '<span class="m-pill green">Terdaftar</span><a class="m-btn m-btn--inline" href="'
            . (new moodle_url('/local/nitro/course.php', ['id' => $c->id]))->out() . '">Buka ' . ui::icon('arrow', 13) . '</a>'
            : '<span class="m-pill gray">Belum terdaftar</span><span class="m-muted">Hubungi Admin</span>')
        . '</div></div>';
}

echo '</div>';
echo $OUTPUT->footer();
