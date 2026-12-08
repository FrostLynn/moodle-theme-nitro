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
 * Admin course management ("Kelola Course").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

$q = optional_param('q', '', PARAM_TEXT);
ui::admin_page('/local/nitro/admin/courses.php', $q !== '' ? ['q' => $q] : [], 'Kelola Course');

$courses = data::courses();
core_php_time_limit::raise(300);
$stats = data::course_stats();
$self = new moodle_url('/local/nitro/admin/courses.php');
$newcourse = new moodle_url('/course/edit.php', ['category' => core_course_category::get_default()->id,
    'returnto' => 'url', 'returnurl' => $self->out(false), 'sesskey' => sesskey()]);

$needle = core_text::strtolower(trim($q));
$rows = array_filter($courses, function($c) use ($needle) {
    return $needle === '' || strpos(core_text::strtolower($c->fullname . ' ' . $c->shortname), $needle) !== false;
});

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-admin-ui">';
echo ui::page_head('Kelola Course', 'Kelola Course', 'Buat course dan lihat seluruh pembelajaran Organisasi / Unit.',
    ui::link_button(ui::icon('plus', 15) . ' Buat course baru', $newcourse));

echo '<div class="a-card"><div class="card-head"><div><h3>Semua course</h3><p>Daftar pembelajaran tersedia dalam platform.</p></div>'
    . ui::chip(count($courses) . ' course') . '</div>';
echo '<form class="toolbar" method="get" action="' . $self->out() . '"><div class="input-wrap">'
    . ui::icon('search', 16, 'search-ico') . '<input class="input" name="q" value="' . s($q) . '" placeholder="Cari course..."></div>'
    . '<button class="a-btn" type="submit">Cari</button></form>';
echo '<div class="table-wrap"><table class="data-table"><thead><tr><th>Nama course</th><th>Kategori</th><th>Peserta</th>'
    . '<th>Penyelesaian</th><th>Tenggat</th><th>Status</th><th>Aksi</th></tr></thead><tbody>';
if (!$rows) {
    echo '<tr><td colspan="7">' . ui::empty_state('Tidak ditemukan', 'Coba kata kunci lain.') . '</td></tr>';
}
foreach ($rows as $c) {
    $n = $stats[$c->id]->enrolled;
    $pc = $stats[$c->id]->pct;
    echo '<tr><td><strong>' . format_string($c->fullname) . '</strong><small>' . s(data::course_summary($c, 90)) . '</small></td>'
        . '<td>' . s(data::category_name($c)) . '</td><td>' . $n . '</td><td>' . ui::mini_progress($pc) . '</td>'
        . '<td>' . s(data::deadline($c)) . '</td><td>' . (!$c->visible ? ui::chip('Disembunyikan', 'gray')
            : (!empty($c->enddate) && $c->enddate < time() ? ui::chip('Nonaktif', 'gray') : ui::chip('Aktif', 'good')))
        . '</td><td><div class="row-actions">'
        . ui::link_button('Daftarkan peserta', new moodle_url('/local/nitro/admin/people.php', ['tab' => 'enroll', 'course' => $c->id]), 'small')
        . ui::link_button(ui::icon('edit', 13), new moodle_url('/course/edit.php', ['id' => $c->id]), 'small icon',
            ['title' => 'Edit pengaturan course', 'aria-label' => 'Edit pengaturan course'])
        . ui::link_button(ui::icon('eye', 13), new moodle_url('/course/view.php', ['id' => $c->id]), 'small icon',
            ['title' => 'Buka & kelola materi', 'aria-label' => 'Buka & kelola materi'])
        . '</div></td></tr>';
}
echo '</tbody></table></div></div>';

echo '<div class="banner-soft"><div><strong>' . ui::icon('info', 14) . ' Proses berikutnya: Tambah peserta</strong>'
    . '<p>Setelah course dibuat, daftarkan peserta secara individual atau massal per kelompok.</p></div>'
    . ui::link_button('Ke Peserta ' . ui::icon('arrow', 14), new moodle_url('/local/nitro/admin/people.php')) . '</div>';

echo '</div>';
echo ui::render_flash();
echo $OUTPUT->footer();
