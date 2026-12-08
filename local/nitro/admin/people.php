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
 * Admin learners: bulk CSV upload, single add, course enrolment, learner list.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');

use local_nitro\local\data;
use local_nitro\local\otp;
use local_nitro\local\ui;

$tab = optional_param('tab', 'upload', PARAM_ALPHA);
if (!in_array($tab, ['upload', 'single', 'enroll', 'list'])) {
    $tab = 'upload';
}
$courseid = optional_param('course', 0, PARAM_INT);
$method = optional_param('method', 'individual', PARAM_ALPHA) === 'cohort' ? 'cohort' : 'individual';
$dealer = optional_param('dealer', '', PARAM_TEXT);
$jobrole = optional_param('role', '', PARAM_TEXT);
$q = optional_param('q', '', PARAM_TEXT);
$action = optional_param('action', '', PARAM_ALPHA);

$params = ['tab' => $tab];
if ($tab === 'enroll') {
    $params += array_filter(['course' => $courseid, 'method' => $method, 'dealer' => $dealer, 'role' => $jobrole]);
}
if ($tab === 'list' && $q !== '') {
    $params['q'] = $q;
}
ui::admin_page('/local/nitro/admin/people.php', $params, 'Peserta');
$self = new moodle_url('/local/nitro/admin/people.php');

/**
 * Parse an uploaded CSV into preview rows.
 *
 * @param string $content
 * @return array [rows, error]
 */
function local_nitro_parse_csv(string $content): array {
    $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
    $lines = preg_split('/\r\n|\r|\n/', $content);
    $lines = array_values(array_filter($lines, function($l) {
        return trim($l) !== '';
    }));
    if (!$lines) {
        return [[], 'File CSV kosong.'];
    }
    $delim = substr_count($lines[0], ';') > substr_count($lines[0], ',') ? ';' : ',';
    $norm = function($h) {
        return preg_replace('/[\s_\-\/()]+/', '', core_text::strtolower(trim($h)));
    };
    $headers = array_map($norm, str_getcsv($lines[0], $delim, '"', '\\'));
    $find = function(array $alts) use ($headers) {
        foreach ($headers as $i => $h) {
            if (in_array($h, $alts, true)) {
                return $i;
            }
        }
        return -1;
    };
    $ix = [
        'name' => $find(['nama', 'namalengkap', 'name', 'fullname']),
        'email' => $find(['email', 'alamatemail']),
        'phone' => $find(['whatsapp', 'nomorwa', 'nowa', 'nohp', 'phone', 'nomorwhatsapp', 'nomorhp', 'telepon']),
        'dealer' => $find(['organisasi', 'unit', 'institusi', 'maindealer', 'dealer']),
        'role' => $find(['jabatan', 'fungsi', 'jabatanfungsi', 'role', 'posisi']),
    ];
    if (in_array(-1, $ix, true)) {
        return [[], 'Kolom CSV tidak sesuai. Unduh template CSV terlebih dahulu.'];
    }
    $rows = [];
    $seenphone = [];
    $seenemail = [];
    foreach (array_slice($lines, 1, 2000) as $line) {
        $cells = str_getcsv($line, $delim, '"', '\\');
        $r = [];
        foreach ($ix as $k => $i) {
            $r[$k] = trim((string)($cells[$i] ?? ''));
        }
        $r['phone'] = otp::normalise($r['phone']);
        $r['email'] = core_text::strtolower($r['email']);
        $error = '';
        if ($r['name'] === '' || $r['dealer'] === '' || $r['role'] === '') {
            $error = 'Data wajib belum lengkap';
        } else if (!validate_email($r['email'])) {
            $error = 'Email tidak valid';
        } else if (!otp::valid($r['phone'])) {
            $error = 'Nomor WA tidak valid';
        } else if (isset($seenphone[$r['phone']]) || isset($seenemail[$r['email']])) {
            $error = 'Duplikat di file';
        } else if (otp::find_user($r['phone'])) {
            $error = 'Nomor WA sudah terdaftar';
        }
        $seenphone[$r['phone']] = true;
        $seenemail[$r['email']] = true;
        $r['error'] = $error;
        $rows[] = $r;
    }
    return [$rows, null];
}

// ---------------------------------------------------------------------------------------------
// Actions.
// ---------------------------------------------------------------------------------------------
if ($action === 'template') {
    ui::send_csv('Nitro-LMS_Template_Peserta.csv', [
        ['Nama', 'Email', 'WhatsApp', 'Organisasi / Unit', 'Jabatan/Fungsi'],
        ['Lene Nathania', 'lene.nathania@example.com', '081234567890', 'Organisasi / Unit A', 'Analis'],
    ]);
}

if ($action !== '' && data_submitted()) {
    require_sesskey();

    if ($action === 'csvupload') {
        $file = $_FILES['csvfile'] ?? null;
        if (!$file || $file['error'] !== UPLOAD_ERR_OK || !is_uploaded_file($file['tmp_name'])) {
            ui::flash('Pilih file CSV terlebih dahulu.', 'bad');
        } else if ($file['size'] > 5 * 1024 * 1024) {
            ui::flash('Ukuran CSV lebih dari 5 MB.', 'bad');
        } else {
            [$rows, $err] = local_nitro_parse_csv((string)file_get_contents($file['tmp_name']));
            if ($err) {
                ui::flash($err, 'bad');
            } else {
                $SESSION->local_nitro_csv = $rows;
                ui::flash(count($rows) . ' baris CSV berhasil dibaca.');
            }
        }
        redirect(new moodle_url($self, ['tab' => 'upload']));
    }

    if ($action === 'csvclear') {
        unset($SESSION->local_nitro_csv);
        redirect(new moodle_url($self, ['tab' => 'upload']));
    }

    if ($action === 'csvimport') {
        require_capability('moodle/user:create', context_system::instance());
        $rows = $SESSION->local_nitro_csv ?? [];
        $added = 0;
        $failed = 0;
        foreach ($rows as $r) {
            if ($r['error'] !== '') {
                continue;
            }
            [$id, $err] = data::create_learner($r);
            $id ? $added++ : $failed++;
        }
        unset($SESSION->local_nitro_csv);
        ui::flash("{$added} peserta ditambahkan" . ($failed ? ", {$failed} gagal (data sudah ada)" : '') . '.', $added ? 'good' : 'bad');
        redirect(new moodle_url($self, ['tab' => 'list']));
    }

    if ($action === 'adduser') {
        require_capability('moodle/user:create', context_system::instance());
        $input = [
            'name' => required_param('name', PARAM_TEXT),
            'email' => required_param('email', PARAM_RAW_TRIMMED),
            'phone' => required_param('phone', PARAM_RAW_TRIMMED),
            'dealer' => required_param('dealer', PARAM_TEXT),
            'role' => required_param('jobrole', PARAM_TEXT),
            'supervisor' => optional_param('supervisor', '', PARAM_RAW_TRIMMED),
        ];
        [$id, $err] = data::create_learner($input);
        if ($err) {
            $SESSION->local_nitro_form = $input;
            ui::flash($err, 'bad');
            redirect(new moodle_url($self, ['tab' => 'single']));
        }
        ui::flash('Peserta baru berhasil ditambahkan.');
        redirect(new moodle_url($self, ['tab' => 'list']));
    }

    if ($action === 'enrol') {
        $cid = required_param('course', PARAM_INT);
        $course = get_course($cid);
        require_capability('enrol/manual:enrol', context_course::instance($cid));
        if (optional_param('method', '', PARAM_ALPHA) === 'cohort') {
            $d = optional_param('dealer', '', PARAM_TEXT);
            $r = optional_param('role', '', PARAM_TEXT);
            if ($d === '' && $r === '') {
                ui::flash('Pilih Organisasi / Unit atau Jabatan/Fungsi untuk menentukan kelompok.', 'bad');
                redirect(new moodle_url($self, ['tab' => 'enroll', 'course' => $cid, 'method' => 'cohort']));
            }
            $ids = [];
            foreach (data::learners() as $u) {
                if (($d === '' || trim($u->institution) === $d) && ($r === '' || trim($u->department) === $r) && !$u->suspended) {
                    $ids[] = $u->id;
                }
            }
        } else {
            $ids = optional_param_array('userids', [], PARAM_INT);
        }
        $n = data::enrol($cid, $ids);
        ui::flash($n ? "{$n} peserta berhasil didaftarkan ke " . format_string($course->fullname) . '.'
            : 'Belum ada peserta baru yang dipilih untuk didaftarkan.', $n ? 'good' : 'bad');
        redirect(new moodle_url($self, ['tab' => 'enroll', 'course' => $cid,
            'method' => optional_param('method', 'individual', PARAM_ALPHA)]));
    }

    if ($action === 'unenrol') {
        $cid = required_param('course', PARAM_INT);
        $uid = required_param('userid', PARAM_INT);
        require_capability('enrol/manual:unenrol', context_course::instance($cid));
        $ok = data::unenrol($cid, $uid);
        ui::flash($ok ? 'Pendaftaran di course dibatalkan. Peserta tetap ada di LMS.' : 'Pendaftaran tidak dapat dibatalkan.',
            $ok ? 'good' : 'bad');
        redirect(new moodle_url($self, ['tab' => 'enroll', 'course' => $cid]));
    }
}

// ---------------------------------------------------------------------------------------------
// Render.
// ---------------------------------------------------------------------------------------------
$learners = data::learners();
$map = data::enrolment_map();
$dealers = data::learner_values('institution');
$jobroles = data::learner_values('department');

/**
 * Options for a <select>.
 *
 * @param array $values
 * @param string $selected
 * @param string|null $alltext
 * @return string
 */
function local_nitro_options(array $values, string $selected, ?string $alltext = null): string {
    $html = $alltext !== null ? '<option value="">' . s($alltext) . '</option>' : '';
    foreach ($values as $k => $v) {
        $value = is_int($k) ? $v : $k;
        $html .= '<option value="' . s($value) . '"' . ((string)$value === $selected ? ' selected' : '') . '>' . s($v) . '</option>';
    }
    return $html;
}

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-admin-ui">';
echo ui::page_head('Peserta', 'Tambah peserta', 'Tambahkan peserta satu per satu atau unggah data sekaligus.',
    ui::link_button(ui::icon('users', 14) . ' Daftarkan ke course', new moodle_url($self, ['tab' => 'enroll'])));

$tabs = ['upload' => 'Upload massal', 'single' => 'Tambah satu peserta', 'enroll' => 'Daftarkan ke course', 'list' => 'Daftar peserta'];
echo '<nav class="tab-line" aria-label="Menu peserta">';
foreach ($tabs as $key => $label) {
    echo '<a class="' . ($tab === $key ? 'active' : '') . '" href="' . (new moodle_url($self, ['tab' => $key]))->out() . '"'
        . ($tab === $key ? ' aria-current="page"' : '') . '>' . s($label) . '</a>';
}
echo '</nav>';

$sesskey = '<input type="hidden" name="sesskey" value="' . sesskey() . '">';

if ($tab === 'upload') {
    $rows = $SESSION->local_nitro_csv ?? null;
    $valid = $rows ? count(array_filter($rows, function($r) {
        return $r['error'] === '';
    })) : 0;
    echo '<div class="admin-upload-wide"><div class="a-card"><div class="card-head"><div><h3>Upload data peserta</h3>'
        . '<p>Gunakan template CSV agar format data sesuai.</p></div>'
        . ui::link_button(ui::icon('download', 13) . ' Unduh template CSV', new moodle_url($self, ['action' => 'template']), 'small')
        . '</div><div class="card-inner">';
    echo '<form class="dropzone" method="post" enctype="multipart/form-data" action="' . $self->out() . '" data-nitro-dropzone>'
        . $sesskey . '<input type="hidden" name="action" value="csvupload">'
        . ui::icon('upload', 35, 'upload-icon') . '<strong>Tarik file CSV ke sini</strong><p>atau pilih file dari perangkat Anda</p>'
        . '<div class="upload-controls"><label class="a-btn primary small" for="csv-file">Pilih file CSV</label>'
        . '<input id="csv-file" name="csvfile" type="file" accept=".csv,text/csv" hidden data-nitro-autosubmit></div>'
        . '<p>Format CSV · maks. 5 MB</p></form>';
    echo '<div class="preview-row"><span>' . ui::icon('file', 15) . ' '
        . ($rows ? count($rows) . ' baris terbaca' : 'Belum ada file yang diunggah') . '</span>'
        . ($rows ? ui::chip($valid . ' valid', $valid === count($rows) ? 'good' : 'warn') : '') . '</div>';
    if ($rows) {
        echo '<h3 class="section-title">Pratinjau data</h3><div class="table-wrap"><table class="data-table"><thead><tr>'
            . '<th>Nama</th><th>Email</th><th>WhatsApp</th><th>Organisasi / Unit</th><th>Jabatan/Fungsi</th><th>Status</th></tr></thead><tbody>';
        foreach (array_slice($rows, 0, 50) as $r) {
            echo '<tr><td><strong>' . s($r['name']) . '</strong></td><td>' . s($r['email']) . '</td><td>' . s($r['phone'])
                . '</td><td>' . s($r['dealer']) . '</td><td>' . s($r['role']) . '</td><td>'
                . ($r['error'] === '' ? ui::chip('Valid', 'good') : ui::chip($r['error'], 'bad')) . '</td></tr>';
        }
        echo '</tbody></table></div>';
        if (count($rows) > 50) {
            echo '<p class="field-hint mt8">Menampilkan 50 dari ' . count($rows) . ' baris.</p>';
        }
    }
    echo '<div class="between mt14"><span class="field-hint">Kolom wajib: Nama, Email, WhatsApp, Organisasi / Unit, Jabatan/Fungsi. '
        . 'Baris yang tidak valid akan dilewati.</span><div class="action-row">'
        . '<form method="post" action="' . $self->out() . '">' . $sesskey . '<input type="hidden" name="action" value="csvclear">'
        . '<button class="a-btn" type="submit"' . ($rows ? '' : ' disabled') . '>Batal</button></form>'
        . '<form method="post" action="' . $self->out() . '">' . $sesskey . '<input type="hidden" name="action" value="csvimport">'
        . '<button class="a-btn primary" type="submit"' . ($valid ? '' : ' disabled') . '>Proses ' . $valid . ' data '
        . ui::icon('arrow', 13) . '</button></form></div></div>';
    echo '</div></div></div>';
}

if ($tab === 'single') {
    $f = $SESSION->local_nitro_form ?? [];
    unset($SESSION->local_nitro_form);
    $v = function($k) use ($f) {
        return s($f[$k] ?? '');
    };
    echo '<div class="split-content"><div class="a-card"><form class="form-body" method="post" action="' . $self->out() . '">'
        . $sesskey . '<input type="hidden" name="action" value="adduser"><h3 class="section-title">Informasi peserta</h3>'
        . '<div class="fields-two">'
        . '<div class="field"><label for="f-name">Nama lengkap *</label><input id="f-name" required class="input" name="name" value="'
            . $v('name') . '" placeholder="Nama peserta"></div>'
        . '<div class="field"><label for="f-email">Email *</label><input id="f-email" required type="email" class="input" name="email" value="'
            . $v('email') . '" placeholder="nama@perusahaan.co.id"></div>'
        . '<div class="field"><label for="f-phone">Nomor WhatsApp *</label><input id="f-phone" required class="input" name="phone" type="tel" value="'
            . $v('phone') . '" placeholder="0812xxxxxxxx"></div>'
        . '<div class="field"><label for="f-dealer">Organisasi / Unit *</label><input id="f-dealer" required class="input" name="dealer" list="dealer-list" value="'
            . $v('dealer') . '" placeholder="Pilih atau isi Organisasi / Unit"><datalist id="dealer-list">'
            . implode('', array_map(function($d) {
                return '<option value="' . s($d) . '"></option>';
            }, $dealers)) . '</datalist></div>'
        . '<div class="field"><label for="f-role">Jabatan / Fungsi *</label><input id="f-role" required class="input" name="jobrole" list="role-list" value="'
            . $v('role') . '" placeholder="Mis. Analis"><datalist id="role-list">'
            . implode('', array_map(function($d) {
                return '<option value="' . s($d) . '"></option>';
            }, $jobroles)) . '</datalist></div>'
        . '<div class="field"><label for="f-supervisor">Email Atasan</label><input id="f-supervisor" type="email" class="input" '
            . 'name="supervisor" value="' . $v('supervisor') . '" placeholder="atasan@perusahaan.co.id"></div>'
        . '</div><div class="between mt20"><span class="field-hint">* Wajib diisi dan nomor WhatsApp divalidasi otomatis.</span>'
        . '<button type="submit" class="a-btn primary">' . ui::icon('plus', 14) . ' Tambahkan peserta</button></div></form></div>'
        . '<aside class="a-card aside-help"><h3>Registrasi individual</h3><p class="field-hint">Nomor WhatsApp digunakan saat peserta '
        . 'memilih Login dengan OTP. Peserta tidak membutuhkan password.</p><div class="notice">Akun dibuat dengan username = nomor '
        . 'WhatsApp, Organisasi / Unit disimpan di field Institusi, dan Jabatan di field Departemen pada profil Moodle.</div></aside></div>';
}

if ($tab === 'enroll') {
    $courses = data::courses();
    if (!$courses) {
        echo ui::empty_state('Belum ada course', 'Buat course terlebih dahulu di Kelola Course.');
    } else {
        if (!$courseid || empty($courses[$courseid])) {
            $courseid = (int)array_key_first($courses);
        }
        $course = $courses[$courseid];
        $enrolled = $map[$courseid] ?? [];
        $manual = $method === 'individual';
        $groupset = $dealer !== '' || $jobrole !== '';

        $filtered = array_filter($learners, function($u) use ($dealer, $jobrole, $manual) {
            if ($u->suspended) {
                return false;
            }
            if ($manual) {
                return true; // Individual mode filters client-side so selections survive filter changes.
            }
            return ($dealer === '' || trim($u->institution) === $dealer) && ($jobrole === '' || trim($u->department) === $jobrole);
        });
        $available = array_filter($filtered, function($u) use ($enrolled) {
            return empty($enrolled[$u->id]);
        });
        $ready = $manual ? 0 : ($groupset ? count($available) : 0);
        $dealertext = $dealer !== '' ? $dealer : 'Semua Organisasi';
        $roletext = $jobrole !== '' ? $jobrole : 'Semua jabatan';
        $base = ['tab' => 'enroll', 'course' => $courseid];

        echo '<div class="admin-enroll-grid"><section class="a-card admin-enroll-form"><div class="form-body">';
        echo '<div class="admin-simple-section"><span class="admin-section-no">1</span><div><h3>Course yang akan diikuti</h3>'
            . '<p>Pilih pembelajaran untuk peserta.</p></div></div>';
        echo '<form method="get" action="' . $self->out() . '"><input type="hidden" name="tab" value="enroll">'
            . '<input type="hidden" name="method" value="' . s($method) . '"><select class="select" name="course" aria-label="Pilih course" data-nitro-autosubmit>';
        foreach ($courses as $c) {
            echo '<option value="' . $c->id . '"' . ($c->id == $courseid ? ' selected' : '') . '>' . format_string($c->fullname) . '</option>';
        }
        echo '</select></form>';

        echo '<div class="admin-simple-section mt27"><span class="admin-section-no">2</span><div><h3>Bagaimana memilih peserta?</h3>'
            . '<p>Pilih salah satu cara berikut.</p></div></div><div class="admin-method-grid">';
        foreach (['individual' => ['users', 'Pilih nama satu per satu', 'Centang peserta yang ingin didaftarkan secara manual.'],
                  'cohort' => ['layers', 'Daftarkan per kelompok', 'Otomatis memilih semua peserta dari Organisasi / Unit atau jabatan tertentu.']]
                 as $m => [$ic, $t, $d]) {
            $on = $method === $m;
            echo '<a class="admin-method ' . ($on ? 'active' : '') . '" href="' . (new moodle_url($self, $base + ['method' => $m]))->out()
                . '" aria-pressed="' . ($on ? 'true' : 'false') . '"><span class="admin-method-icon">' . ui::icon($ic, 20)
                . '</span><strong>' . s($t) . '</strong><small>' . s($d) . '</small><span class="admin-method-choice">'
                . ($on ? '✓ Dipilih' : 'Pilih cara ini') . '</span></a>';
        }
        echo '</div>';
        echo $manual
            ? '<div class="admin-method-detail"><h4>Centang peserta yang akan didaftarkan</h4><p>Filter hanya membantu mencari nama. '
                . 'Peserta <strong>tidak akan dipilih otomatis</strong>.</p></div>'
            : '<div class="admin-method-detail"><h4>Pilih kriteria kelompok</h4><p>Semua peserta yang sesuai kriteria di bawah akan '
                . 'dipilih otomatis. Tidak perlu mencentang nama satu per satu.</p></div>';

        // Filters: client-side in individual mode, GET in cohort mode.
        $filterattr = $manual ? ' data-nitro-filter' : ' data-nitro-autosubmit';
        echo '<form method="get" action="' . $self->out() . '" class="fields-two admin-enroll-filters">'
            . '<input type="hidden" name="tab" value="enroll"><input type="hidden" name="course" value="' . $courseid . '">'
            . '<input type="hidden" name="method" value="' . s($method) . '">'
            . '<div class="field"><label for="enroll-dealer">Organisasi / Unit</label><select class="select" id="enroll-dealer" name="dealer"'
            . $filterattr . ' data-filter-key="dealer">' . local_nitro_options($dealers, $dealer, 'Semua Organisasi') . '</select></div>'
            . '<div class="field"><label for="enroll-role">Jabatan / Fungsi</label><select class="select" id="enroll-role" name="role"'
            . $filterattr . ' data-filter-key="role">' . local_nitro_options($jobroles, $jobrole, 'Semua jabatan/fungsi') . '</select></div>'
            . '</form>';

        echo '<form method="post" action="' . $self->out() . '" id="enrol-form" data-nitro-enrol="' . ($manual ? 'individual' : 'cohort') . '">'
            . $sesskey . '<input type="hidden" name="action" value="enrol"><input type="hidden" name="course" value="' . $courseid . '">'
            . '<input type="hidden" name="method" value="' . s($method) . '">';

        if ($manual) {
            echo '<div class="admin-selection-heading"><div><strong>Daftar peserta</strong><span><b data-nitro-shown>'
                . count($filtered) . '</b> orang ditampilkan · <b data-nitro-selected>0</b> dipilih</span></div>'
                . '<button type="button" class="a-btn small" data-nitro-selectall>Pilih semua yang tampil</button></div>';
            echo '<div class="table-wrap"><table class="data-table admin-select-table"><thead><tr><th>Pilih</th><th>Nama peserta</th>'
                . '<th>Organisasi / Unit</th><th>Jabatan / Fungsi</th><th>Status</th></tr></thead><tbody>';
            if (!$filtered) {
                echo '<tr><td colspan="5" class="admin-unenroll-empty">Belum ada peserta. Tambahkan peserta terlebih dahulu.</td></tr>';
            }
            foreach ($filtered as $u) {
                $reg = !empty($enrolled[$u->id]);
                echo '<tr class="' . ($reg ? 'admin-row-registered' : '') . '" data-dealer="' . s(trim($u->institution)) . '" data-role="'
                    . s(trim($u->department)) . '"><td><input type="checkbox" class="enroll-check" name="userids[]" value="' . $u->id
                    . '" aria-label="Pilih ' . s(fullname($u)) . '"' . ($reg ? ' disabled' : '') . '></td><td><strong>' . s(fullname($u))
                    . '</strong><small>' . s($u->email) . '</small></td><td>' . s($u->institution) . '</td><td>' . s($u->department)
                    . '</td><td>' . ($reg ? ui::chip('Sudah terdaftar', 'good') : ui::chip('Belum terdaftar', 'gray')) . '</td></tr>';
            }
            echo '</tbody></table></div><p class="admin-enroll-hint">Centang nama di tabel. Kamu bisa mengganti filter untuk mencari '
                . 'peserta dari organisasi lain tanpa kehilangan pilihan sebelumnya.</p>';
        } else {
            echo '<input type="hidden" name="dealer" value="' . s($dealer) . '"><input type="hidden" name="role" value="' . s($jobrole) . '">';
            $already = count($filtered) - count($available);
            echo '<div class="admin-cohort-preview"><div><strong>' . ($groupset ? s($dealertext . ' · ' . $roletext)
                : 'Pilih minimal satu kriteria kelompok') . '</strong><p>' . ($groupset ? count($filtered) . ' peserta sesuai kriteria · '
                . $already . ' sudah terdaftar · ' . count($available) . ' akan ditambahkan.'
                : 'Pilih Organisasi / Unit atau Jabatan/Fungsi terlebih dahulu, agar tidak semua peserta terdaftar tanpa sengaja.')
                . '</p></div><span class="admin-cohort-num">' . $ready . '</span></div>';
            if ($groupset) {
                echo '<div class="admin-group-list"><strong>Pratinjau peserta kelompok</strong><div class="admin-group-names">';
                if (!$filtered) {
                    echo '<p class="field-hint">Belum ada peserta yang memenuhi kriteria ini.</p>';
                }
                foreach ($filtered as $u) {
                    echo '<div class="admin-group-person"><span>' . s(fullname($u)) . ' <small>· ' . s($u->institution) . ' · '
                        . s($u->department) . '</small></span>' . (!empty($enrolled[$u->id]) ? ui::chip('Sudah terdaftar', 'good')
                        : ui::chip('Akan didaftarkan', 'gray')) . '</div>';
                }
                echo '</div></div>';
            }
        }

        $hint = $manual ? 'Centang nama peserta untuk melanjutkan.'
            : ($ready ? $ready . ' peserta baru akan mendapat akses ke course ini.'
                : (!$groupset ? 'Tentukan kelompok terlebih dahulu.' : 'Seluruh peserta kelompok ini sudah terdaftar atau belum ada peserta.'));
        echo '<div class="admin-final-action"><div><strong>3. Konfirmasi pendaftaran</strong><p data-nitro-hint>' . s($hint) . '</p></div>'
            . '<button class="a-btn primary" type="submit" data-nitro-submit' . (($manual || !$ready) ? ' disabled' : '') . '>'
            . ui::icon('check', 17) . ' Daftarkan <span data-nitro-count>' . $ready . '</span> peserta</button></div></form>';
        echo '</div></section>';

        echo '<aside class="a-card admin-enroll-summary"><h3>Ringkasan pendaftaran</h3>'
            . '<div class="admin-summary-row"><small>Course</small><strong>' . format_string($course->fullname) . '</strong></div>'
            . '<div class="admin-summary-row"><small>Metode</small><strong>' . ($manual ? 'Pilih nama satu per satu' : 'Daftarkan per kelompok')
            . '</strong></div><div class="admin-summary-row"><small>' . ($manual ? 'Peserta dipilih' : 'Kriteria kelompok') . '</small><strong>'
            . ($manual ? '<span data-nitro-selected>0</span> orang' : ($groupset ? s($dealertext . ' · ' . $roletext) : 'Belum dipilih'))
            . '</strong></div><div class="admin-summary-total"><span>Siap didaftarkan</span><strong><span data-nitro-count>' . $ready
            . '</span> peserta</strong></div><p class="admin-summary-foot">Peserta yang sudah terdaftar tidak akan didaftarkan dua kali.</p>'
            . '</aside></div>';

        // Learners already in this course.
        echo '<section class="a-card admin-course-members"><div class="card-head"><div><h3>Peserta yang sudah terdaftar di course ini</h3>'
            . '<p>Jika salah mendaftarkan peserta, batalkan <strong>hanya dari course ini</strong>. Data peserta di LMS dan course lain '
            . 'tidak terhapus.</p></div>' . ui::chip(count($enrolled) . ' orang') . '</div>';
        echo '<div class="table-wrap"><table class="data-table admin-unenroll-table"><thead><tr><th>Nama peserta</th><th>Organisasi / Unit</th>'
            . '<th>Progress di course</th><th>Aksi</th></tr></thead><tbody>';
        if (!$enrolled) {
            echo '<tr><td colspan="4" class="admin-unenroll-empty">Belum ada peserta terdaftar di course ini.</td></tr>';
        }
        foreach (array_keys($enrolled) as $uid) {
            $u = $learners[$uid];
            $sm = data::summary($course, $uid, false);
            echo '<tr><td><strong>' . s(fullname($u)) . '</strong><small>' . s($u->email) . '</small></td><td>' . s($u->institution)
                . '</td><td>' . $sm->progress . '% · ' . s($sm->status) . '</td><td><form method="post" action="' . $self->out() . '">'
                . $sesskey . '<input type="hidden" name="action" value="unenrol"><input type="hidden" name="course" value="' . $courseid
                . '"><input type="hidden" name="userid" value="' . $uid . '"><button type="submit" class="a-btn small btn-course-remove" '
                . 'data-nitro-confirm="' . s(fullname($u) . ' akan dikeluarkan dari course ' . format_string($course->fullname)
                . '. Progress dan nilai di course ini ikut terhapus dari pendaftaran aktif. Lanjutkan?') . '" data-nitro-confirm-title="'
                . 'Batalkan pendaftaran course?" data-nitro-confirm-ok="Ya, batalkan dari course">Batalkan dari course</button></form></td></tr>';
        }
        echo '</tbody></table></div></section>';
    }
}

if ($tab === 'list') {
    $needle = core_text::strtolower(trim($q));
    $rows = array_filter($learners, function($u) use ($needle) {
        return $needle === '' || strpos(core_text::strtolower(fullname($u) . ' ' . $u->email . ' ' . $u->institution . ' '
            . $u->department . ' ' . $u->phone2), $needle) !== false;
    });
    $counts = [];
    foreach ($map as $users) {
        foreach ($users as $uid => $unused) {
            $counts[$uid] = ($counts[$uid] ?? 0) + 1;
        }
    }
    echo '<div class="a-card"><div class="card-head"><div><h3>Daftar seluruh peserta LMS</h3><p>Data peserta tetap tersimpan walaupun '
        . 'pendaftarannya di suatu course dibatalkan.</p></div><div class="action-row">' . ui::chip(count($learners) . ' peserta')
        . ui::link_button('Kelola pendaftaran course ' . ui::icon('arrow', 13), new moodle_url($self, ['tab' => 'enroll']), 'small')
        . '</div></div>';
    echo '<form class="toolbar" method="get" action="' . $self->out() . '"><input type="hidden" name="tab" value="list">'
        . '<div class="input-wrap">' . ui::icon('search', 16, 'search-ico') . '<input class="input" name="q" value="' . s($q)
        . '" placeholder="Cari nama / Organisasi / Unit / WhatsApp"></div><button class="a-btn" type="submit">Cari</button></form>';
    echo '<div class="table-wrap"><table class="data-table"><thead><tr><th>Nama</th><th>Email</th><th>WhatsApp</th><th>Organisasi / Unit</th>'
        . '<th>Jabatan/Fungsi</th><th>Course diikuti</th><th></th></tr></thead><tbody>';
    if (!$rows) {
        echo '<tr><td colspan="7">' . ui::empty_state('Tidak ada peserta yang cocok.') . '</td></tr>';
    }
    foreach ($rows as $u) {
        echo '<tr><td><strong>' . s(fullname($u)) . '</strong>' . ($u->suspended ? '<small>Ditangguhkan</small>' : '') . '</td><td>'
            . s($u->email) . '</td><td>' . s($u->phone2 ?: $u->phone1) . '</td><td>' . s($u->institution) . '</td><td>'
            . s($u->department) . '</td><td>' . ui::chip(($counts[$u->id] ?? 0) . ' course', 'gray') . '</td><td>'
            . ui::link_button(ui::icon('edit', 13), new moodle_url('/user/editadvanced.php', ['id' => $u->id, 'course' => SITEID]),
                'small icon', ['title' => 'Edit profil', 'aria-label' => 'Edit profil ' . fullname($u)]) . '</td></tr>';
    }
    echo '</tbody></table></div></div>';
}

echo '</div>';
echo ui::render_flash();
echo $OUTPUT->footer();
