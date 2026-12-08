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
 * Admin overview ("Ringkasan").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

ui::admin_page('/local/nitro/admin/index.php', [], 'Ringkasan');

$learners = data::learners();
$courses = data::courses();
core_php_time_limit::raise(300);
$stats = data::course_stats();

$totalenrol = $totaldone = $notstarted = 0;
foreach ($stats as $st) {
    $totalenrol += $st->enrolled;
    $totaldone += $st->passed;
    $notstarted += $st->notstarted;
}
$avg = $totalenrol ? (int)round($totaldone / $totalenrol * 100) : 0;
$active = array_filter($courses, function($c) {
    return $c->visible;
});

$newcourse = new moodle_url('/course/edit.php', ['category' => core_course_category::get_default()->id,
    'returnto' => 'url', 'returnurl' => (new moodle_url('/local/nitro/admin/courses.php'))->out(false), 'sesskey' => sesskey()]);

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-admin-ui">';
echo ui::page_head('Ringkasan', 'Ringkasan pembelajaran', 'Kelola course, peserta, dan progres pembelajaran.',
    ui::link_button(ui::icon('plus', 13) . ' Buat course', $newcourse)
    . ui::link_button(ui::icon('users', 13) . ' Tambah peserta', new moodle_url('/local/nitro/admin/people.php', ['tab' => 'single']), '')
    . ui::link_button(ui::icon('download', 13) . ' Unduh laporan', new moodle_url('/local/nitro/admin/reports.php', ['download' => 1]), ''));

echo '<div class="metric-grid">'
    . ui::metric('Peserta terdaftar', (string)count($learners), 'users')
    . ui::metric('Course aktif', (string)count($active), 'file')
    . ui::metric('Rata-rata penyelesaian', $avg . '%', 'chart')
    . ui::metric('Belum mulai', (string)$notstarted, 'clock')
    . '</div>';

echo '<section class="a-card"><div class="card-head"><div><h3>Course aktif</h3><p>Pantau progres dan tenggat setiap course.</p></div>'
    . ui::link_button('Kelola semua ' . ui::icon('arrow', 12), new moodle_url('/local/nitro/admin/courses.php'), 'small') . '</div>';
echo '<div class="table-wrap"><table class="data-table"><thead><tr><th>Course</th><th>Peserta</th><th>Penyelesaian</th>'
    . '<th>Tenggat</th><th>Status</th><th></th></tr></thead><tbody>';
if (!$active) {
    echo '<tr><td colspan="6">' . ui::empty_state('Belum ada course aktif', 'Buat course pertama untuk mulai.') . '</td></tr>';
}
foreach ($active as $c) {
    $st = $stats[$c->id];
    $n = $st->enrolled;
    $pc = $st->pct;
    if (!$n) {
        $status = ui::chip('Belum ada peserta', 'gray');
    } else if ($pc === 100) {
        $status = ui::chip('Selesai', 'good');
    } else if ($st->notstarted < $n) {
        $status = ui::chip('Berjalan');
    } else {
        $status = ui::chip('Belum mulai', 'warn');
    }
    echo '<tr><td><strong>' . format_string($c->fullname) . '</strong><small>' . s(data::category_name($c)) . '</small></td>'
        . '<td>' . $n . '</td><td>' . ui::mini_progress($pc) . '</td><td>' . s(data::deadline($c)) . '</td><td>' . $status . '</td>'
        . '<td>' . ui::link_button('Lihat', new moodle_url('/local/nitro/admin/reports.php', ['course' => $c->id]), 'small') . '</td></tr>';
}
echo '</tbody></table></div></section>';

echo '</div>';
echo ui::render_flash();
echo $OUTPUT->footer();
