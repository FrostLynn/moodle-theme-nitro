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
 * Admin announcements (site news forum) ("Pengumuman").
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

require(__DIR__ . '/../../../config.php');
require_once($CFG->dirroot . '/mod/forum/lib.php');

use local_nitro\local\ui;

ui::admin_page('/local/nitro/admin/announcements.php', [], 'Pengumuman');

$forum = forum_get_course_forum(SITEID, 'news');
$posts = [];
if ($forum) {
    $posts = $DB->get_records_sql("SELECT d.id, d.name, d.timemodified, p.message, p.messageformat, p.created
                                     FROM {forum_discussions} d
                                     JOIN {forum_posts} p ON p.id = d.firstpost
                                    WHERE d.forum = :f
                                 ORDER BY d.timemodified DESC", ['f' => $forum->id], 0, 30);
}
$newurl = $forum ? new moodle_url('/mod/forum/post.php', ['forum' => $forum->id]) : null;

echo $OUTPUT->header();
echo '<div class="nitro-ui nitro-admin-ui">';
echo ui::page_head('Pengumuman', 'Pengumuman', 'Sampaikan informasi terkait pembelajaran kepada Organisasi / Unit.',
    $newurl ? ui::link_button(ui::icon('plus', 13) . ' Buat pengumuman', $newurl) : '');

echo '<section class="a-card"><div class="card-head"><div><h3>Pengumuman terbaru</h3><p>Pengumuman tampil di halaman depan '
    . 'dan dikirim ke peserta sesuai pengaturan forum berita situs.</p></div></div><div class="card-inner">';
if (!$posts) {
    echo ui::empty_state('Belum ada pengumuman', 'Klik "Buat pengumuman" untuk menerbitkan informasi pertama.');
}
foreach ($posts as $p) {
    $text = shorten_text(trim(html_to_text(format_text($p->message, $p->messageformat), 0, false)), 220);
    echo '<div class="a-activity"><div class="dot">' . ui::icon('bell') . '</div><div><strong><a href="'
        . (new moodle_url('/mod/forum/discuss.php', ['d' => $p->id]))->out() . '">' . format_string($p->name) . '</a></strong>'
        . '<span>' . s($text) . ' · ' . userdate($p->created, '%d %b %Y') . '</span></div></div>';
}
echo '</div></section>';

echo '</div>';
echo $OUTPUT->footer();
