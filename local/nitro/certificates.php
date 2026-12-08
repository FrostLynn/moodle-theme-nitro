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
 * Learner certificates ("Sertifikat").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../config.php');

use local_nitro\local\data;
use local_nitro\local\ui;

ui::learner_page('/local/nitro/certificates.php', [], 'Sertifikat Saya');

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-learner-ui">';
echo '<p class="m-eyebrow">Pencapaian</p><h1 class="m-title">Sertifikat Saya</h1>';
echo '<p class="m-intro">Sertifikat tersedia setelah kamu menyelesaikan course dan lulus.</p>';

$count = 0;
foreach (data::user_courses($USER->id) as $c) {
    $s = data::summary($c, $USER->id);
    if (!$s->passed) {
        continue;
    }
    $count++;
    $score = $s->post && $s->post->score !== null ? ' · ' . $s->post->score . '/100' : '';
    echo '<div class="m-card m-pad m-cert-item"><div class="m-cert-icon">' . ui::icon('award', 32) . '</div>'
        . '<h3>' . format_string($c->fullname) . '</h3>' . ui::pill('Lulus' . $score, 'good')
        . '<a class="m-btn" href="' . (new moodle_url('/local/nitro/certificate.php', ['id' => $c->id]))->out()
        . '">Lihat Sertifikat ' . ui::icon('arrow', 15) . '</a></div>';
}
if (!$count) {
    echo '<div class="m-none">Belum ada sertifikat.<br>Selesaikan course terlebih dahulu, ya.</div>';
}

echo '</div>';
echo $OUTPUT->footer();
