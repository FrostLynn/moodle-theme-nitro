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
 * Admin report: scores, modules and status per learner per course ("Laporan").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

$courseid = optional_param('course', 0, PARAM_INT);
$dealer = optional_param('dealer', '', PARAM_TEXT);
$q = optional_param('q', '', PARAM_TEXT);
$download = optional_param('download', 0, PARAM_BOOL);

$filters = array_filter(['course' => $courseid, 'dealer' => $dealer, 'q' => $q]);
ui::admin_page('/local/nitro/admin/reports.php', $filters, 'Laporan');
$self = new moodle_url('/local/nitro/admin/reports.php');

core_php_time_limit::raise(300);
$rows = data::report_rows($courseid, $dealer, $q);

$score = function($r) {
    return $r && $r->score !== null ? (string)$r->score : '—';
};

if ($download) {
    $out = [['Nama Peserta', 'Email', 'WhatsApp', 'Organisasi / Unit', 'Jabatan/Fungsi', 'Nama Course', 'Nilai Pre-test', 'Nilai Post-test', 'Progress (%)',
        'Status']];
    foreach ($rows as $r) {
        $s = $r->summary;
        $out[] = [fullname($r->user), $r->user->email, $r->user->phone2, $r->user->institution, $r->user->department,
            format_string($r->course->fullname), $score($s->pre), $score($s->post),
            $s->progress, $s->status];
    }
    ui::send_csv('Nitro-LMS_Laporan_' . date('Y-m-d') . '.csv', $out);
}

$courses = data::courses();
$graded = array_filter($rows, function($r) {
    return $r->summary->post && $r->summary->post->score !== null;
});
$mean = $graded ? (int)round(array_sum(array_map(function($r) {
    return $r->summary->post->score;
}, $graded)) / count($graded)) : null;

$courseoptions = '<option value="0">Semua course</option>';
foreach ($courses as $c) {
    $courseoptions .= '<option value="' . $c->id . '"' . ($c->id == $courseid ? ' selected' : '') . '>' . format_string($c->fullname) . '</option>';
}
$dealeroptions = '<option value="">Semua Organisasi</option>';
foreach (data::learner_values('institution') as $d) {
    $dealeroptions .= '<option value="' . s($d) . '"' . ($d === $dealer ? ' selected' : '') . '>' . s($d) . '</option>';
}
$exporturl = new moodle_url($self, $filters + ['download' => 1]);

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-admin-ui">';
echo ui::page_head('Monitoring & Reporting', 'Laporan nilai & penyelesaian',
    'Lihat nilai, modul, dan status belajar peserta dalam satu laporan.',
    ui::link_button(ui::icon('download', 14) . ' Export CSV', $exporturl, ''));

$title = $courseid && isset($courses[$courseid]) ? format_string($courses[$courseid]->fullname) : 'Semua course';
echo '<div class="a-card report-unified"><div class="card-head"><div><h3>' . $title . '</h3><p>Setiap baris mewakili 1 peserta dalam '
    . '1 course. Tanda — berarti belum ada nilai.</p></div>' . ui::chip(count($rows) . ' pendaftaran') . '</div>';
echo '<form class="toolbar" method="get" action="' . $self->out() . '"><select class="select" name="course" aria-label="Filter course">'
    . $courseoptions . '</select><select class="select" name="dealer" aria-label="Filter Organisasi / Unit">' . $dealeroptions . '</select>'
    . '<div class="input-wrap">' . ui::icon('search', 16, 'search-ico') . '<input class="input" name="q" value="' . s($q)
    . '" placeholder="Cari nama peserta..." aria-label="Cari peserta"></div><button class="a-btn" type="submit">Terapkan filter</button></form>';

echo '<div class="table-wrap"><table class="data-table report-table"><thead><tr><th>Nama peserta</th><th>Organisasi / Unit</th>'
    . '<th>Nama course</th><th>Nilai pre-test</th><th>Nilai post-test</th>'
    . '<th>Progres</th><th>Status</th></tr></thead><tbody>';
if (!$rows) {
    echo '<tr><td colspan="7">' . ui::empty_state('Tidak ada hasil untuk filter ini.') . '</td></tr>';
}
$cell = function($r) {
    return $r && $r->score !== null ? '<strong class="report-score">' . $r->score . '</strong>' : '<span class="report-dash">—</span>';
};
foreach ($rows as $r) {
    $s = $r->summary;
    $status = ui::chip($s->status, $s->statuskind);
    if ($s->passed) {
        $status = '<a href="' . (new moodle_url('/local/nitro/certificate.php', ['id' => $r->course->id, 'userid' => $r->user->id]))->out()
            . '" title="Lihat sertifikat">' . $status . '</a>';
    }
    echo '<tr><td><strong>' . s(fullname($r->user)) . '</strong><small>' . s($r->user->email) . '</small></td><td>'
        . s($r->user->institution) . '</td><td><strong>' . format_string($r->course->fullname) . '</strong></td><td>' . $cell($s->pre)
        . '</td><td>' . $cell($s->post) . '</td><td>' . ui::mini_progress($s->progress) . '</td><td>'
        . $status . '</td></tr>';
}
echo '</tbody></table></div>';
echo '<div class="report-summary"><span>' . count($rows) . ' data ditampilkan · Nilai kosong = belum dikerjakan</span>'
    . '<div class="report-summary-actions">' . ($mean !== null ? '<strong>Rata-rata post-test: ' . $mean . '/100</strong>' : '')
    . ui::link_button(ui::icon('download', 14) . ' Export laporan', $exporturl, 'small') . '</div></div></div>';
echo '<p class="admin-note">File CSV mengikuti filter yang aktif. Pre-test/post-test dikenali dari nama quiz yang mengandung '
    . '"Pre-test" / "Post-test".</p>';

echo '</div>';
echo $OUTPUT->footer();
