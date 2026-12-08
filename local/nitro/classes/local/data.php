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

namespace local_nitro\local;

use context_course;
use context_system;
use moodle_url;
use stdClass;

defined('MOODLE_INTERNAL') || die();

global $CFG;
require_once($CFG->libdir . '/completionlib.php');
require_once($CFG->libdir . '/enrollib.php');
require_once($CFG->dirroot . '/course/lib.php');

/**
 * Read models for the learner and admin pages, built from Moodle core data.
 *
 * Mapping used by Nitro:
 *  - Organisasi / Unit  -> user "institution"
 *  - Jabatan      -> user "department"
 *  - WhatsApp     -> user "phone2" (mobile phone)
 *  - Pre-test     -> quiz whose name contains "pre test" (else the first quiz)
 *  - Post-test    -> quiz whose name contains "post test" (else the last quiz)
 *  - Modul        -> every other activity with completion tracking
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class data {

    /** @var array per-request cache */
    protected static $cache = [];

    /**
     * Can the current user use the admin pages.
     *
     * @return bool
     */
    public static function is_manager(): bool {
        $ctx = context_system::instance();
        return isloggedin() && !isguestuser()
            && (has_capability('moodle/site:config', $ctx) || has_capability('local/nitro:manage', $ctx));
    }

    /**
     * Default pass score in percent.
     *
     * @return int
     */
    public static function pass_score(): int {
        $v = (int)get_config('local_nitro', 'passscore');
        return $v > 0 ? $v : 80;
    }

    /**
     * Course cover image URL (course overview image, else Nitro illustration).
     *
     * @param stdClass $course
     * @return string
     */
    public static function course_image(stdClass $course): string {
        global $CFG;
        try {
            $element = new \core_course_list_element($course);
            foreach ($element->get_course_overviewfiles() as $file) {
                if ($file->is_valid_image()) {
                    return moodle_url::make_pluginfile_url($file->get_contextid(), $file->get_component(),
                        $file->get_filearea(), null, $file->get_filepath(), $file->get_filename())->out(false);
                }
            }
        } catch (\Throwable $e) {
            // Fall through to the illustration.
            unset($e);
        }
        $name = ($course->id % 2) ? 'course-secure.webp' : 'course-learning.webp';
        return $CFG->wwwroot . '/local/nitro/pix/' . $name;
    }

    /**
     * Category name of a course.
     *
     * @param stdClass $course
     * @return string
     */
    public static function category_name(stdClass $course): string {
        $key = 'cat' . $course->category;
        if (!isset(self::$cache[$key])) {
            $cat = \core_course_category::get($course->category, IGNORE_MISSING, true);
            self::$cache[$key] = $cat ? $cat->get_formatted_name() : 'Umum';
        }
        return self::$cache[$key];
    }

    /**
     * Plain-text course description.
     *
     * @param stdClass $course
     * @param int $len
     * @return string
     */
    public static function course_summary(stdClass $course, int $len = 160): string {
        $text = format_text($course->summary ?? '', $course->summaryformat ?? FORMAT_HTML,
            ['context' => context_course::instance($course->id)]);
        $text = trim(preg_replace('/\s+/', ' ', html_to_text($text, 0, false)));
        return shorten_text($text, $len);
    }

    /**
     * Course deadline label.
     *
     * @param stdClass $course
     * @return string
     */
    public static function deadline(stdClass $course): string {
        return !empty($course->enddate) ? userdate($course->enddate, '%d %b %Y') : '—';
    }

    /**
     * Courses the user is actively enrolled in.
     *
     * @param int $userid
     * @return stdClass[]
     */
    public static function user_courses(int $userid): array {
        $courses = enrol_get_users_courses($userid, true,
            'id, fullname, shortname, summary, summaryformat, category, format, startdate, enddate, visible, enablecompletion, sortorder, cacherev');
        return array_values(array_filter($courses, function($c) {
            return $c->id != SITEID && ($c->visible || has_capability('moodle/course:viewhiddencourses', context_course::instance($c->id)));
        }));
    }

    /**
     * The quizzes of a course, classified as pre/post test.
     *
     * @param stdClass $course
     * @return array ['pre' => cm_info|null, 'post' => cm_info|null, 'all' => cm_info[]]
     */
    public static function tests(stdClass $course): array {
        $key = 'tests' . $course->id;
        if (isset(self::$cache[$key])) {
            return self::$cache[$key];
        }
        // Course order (section by section) is what learners follow.
        $quizzes = [];
        foreach (get_fast_modinfo($course)->get_cms() as $cm) {
            if ($cm->modname === 'quiz' && $cm->visible && !$cm->deletioninprogress) {
                $quizzes[] = $cm;
            }
        }
        $pre = $post = null;
        foreach ($quizzes as $cm) {
            $name = \core_text::strtolower($cm->name);
            if (!$pre && preg_match('/pre[\s\-_]*test/', $name)) {
                $pre = $cm;
            } else if (!$post && preg_match('/post[\s\-_]*test/', $name)) {
                $post = $cm;
            }
        }
        if (!$pre && !$post && count($quizzes) >= 2) {
            $pre = reset($quizzes);
            $post = end($quizzes);
        } else if (!$post && count($quizzes) === 1 && !$pre) {
            $post = reset($quizzes);
        }
        return self::$cache[$key] = ['pre' => $pre, 'post' => $post, 'all' => $quizzes];
    }

    /**
     * Result of one quiz for one user.
     *
     * @param \cm_info|null $cm
     * @param int $userid
     * @return stdClass|null score (int|null percent), attempts, maxattempts, pass (percent), url
     */
    public static function quiz_result($cm, int $userid): ?stdClass {
        global $DB;
        if (!$cm) {
            return null;
        }
        $qkey = 'quiz' . $cm->instance;
        if (!isset(self::$cache[$qkey])) {
            $quiz = $DB->get_record('quiz', ['id' => $cm->instance], 'id, grade, attempts');
            $item = $DB->get_record('grade_items', ['itemtype' => 'mod', 'itemmodule' => 'quiz',
                'iteminstance' => $cm->instance, 'itemnumber' => 0], 'id, gradepass, grademax', IGNORE_MULTIPLE);
            $pass = ($item && $item->gradepass > 0 && $item->grademax > 0)
                ? (int)round($item->gradepass / $item->grademax * 100) : self::pass_score();
            self::$cache[$qkey] = (object)['quiz' => $quiz, 'pass' => $pass];
        }
        $meta = self::$cache[$qkey];
        $best = $DB->get_field('quiz_grades', 'grade', ['quiz' => $cm->instance, 'userid' => $userid]);
        $attempts = $DB->count_records('quiz_attempts', ['quiz' => $cm->instance, 'userid' => $userid,
            'state' => 'finished', 'preview' => 0]);
        $score = null;
        if ($best !== false && $meta->quiz && $meta->quiz->grade > 0) {
            $score = (int)round($best / $meta->quiz->grade * 100);
        }
        return (object)[
            'name' => $cm->name,
            'score' => $score,
            'attempts' => $attempts,
            'maxattempts' => $meta->quiz ? (int)$meta->quiz->attempts : 0,
            'pass' => $meta->pass,
            'url' => $cm->url ? $cm->url->out(false) : '',
        ];
    }

    /**
     * Learning steps of a course for a user (activities in course order).
     *
     * @param stdClass $course
     * @param int $userid
     * @param bool $asuser compute visibility/locks as that user (learner view)
     * @return stdClass[]
     */
    public static function steps(stdClass $course, int $userid, bool $asuser = true): array {
        $modinfo = $asuser ? get_fast_modinfo($course, $userid) : get_fast_modinfo($course);
        $completion = new \completion_info($course);
        $steps = [];
        $nextfound = false;
        foreach ($modinfo->get_cms() as $cm) {
            if (in_array($cm->modname, ['label', 'subsection', 'qbank']) || !$cm->has_view() || $cm->deletioninprogress) {
                continue;
            }
            if ($asuser && !$cm->uservisible && !$cm->is_visible_on_course_page()) {
                continue;
            }
            if (!$asuser && !$cm->visible) {
                continue;
            }
            $tracked = $completion->is_enabled($cm) != COMPLETION_TRACKING_NONE;
            $done = false;
            if ($tracked) {
                $state = $completion->get_data($cm, false, $userid)->completionstate;
                $done = in_array($state, [COMPLETION_COMPLETE, COMPLETION_COMPLETE_PASS]);
            }
            $locked = $asuser && !$cm->uservisible;
            $step = (object)[
                'id' => $cm->id,
                'name' => $cm->get_formatted_name(),
                'modname' => $cm->modname,
                'type' => get_string('modulename', $cm->modname),
                'section' => get_section_name($course, $cm->sectionnum),
                'url' => $cm->url ? $cm->url->out(false) : '',
                'tracked' => $tracked,
                'done' => $done,
                'locked' => $locked,
                'next' => false,
                'availability' => $locked && $cm->availableinfo
                    ? trim(html_to_text(\core_availability\info::format_info($cm->availableinfo, $course), 0, false)) : '',
            ];
            if (!$nextfound && !$done && !$locked) {
                $step->next = true;
                $nextfound = true;
            }
            $steps[] = $step;
        }
        return $steps;
    }

    /**
     * Has the user completed the course.
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function course_completed(int $courseid, int $userid): bool {
        global $DB;
        return (bool)$DB->get_field_select('course_completions', 'id',
            'course = :c AND userid = :u AND timecompleted IS NOT NULL', ['c' => $courseid, 'u' => $userid]);
    }

    /**
     * Full learning summary for a user in a course.
     *
     * @param stdClass $course
     * @param int $userid
     * @param bool $asuser
     * @return stdClass
     */
    public static function summary(stdClass $course, int $userid, bool $asuser = true): stdClass {
        $steps = self::steps($course, $userid, $asuser);
        $tests = self::tests($course);
        $pre = self::quiz_result($tests['pre'], $userid);
        $post = self::quiz_result($tests['post'], $userid);

        $tracked = array_filter($steps, function($s) {
            return $s->tracked;
        });
        $done = count(array_filter($tracked, function($s) {
            return $s->done;
        }));
        $testids = array_filter([$tests['pre'] ? $tests['pre']->id : 0, $tests['post'] ? $tests['post']->id : 0]);
        $modules = array_filter($tracked, function($s) use ($testids) {
            return !in_array($s->id, $testids);
        });
        $modulesdone = count(array_filter($modules, function($s) {
            return $s->done;
        }));

        $completed = self::course_completed($course->id, $userid);
        $postpassed = $post && $post->score !== null && $post->score >= $post->pass;
        $passed = $completed || $postpassed;
        $progress = count($tracked) ? (int)round($done / count($tracked) * 100) : 0;
        if ($passed && $completed) {
            $progress = 100;
        }
        $started = $done > 0 || ($pre && $pre->attempts) || ($post && $post->attempts);

        if ($passed) {
            [$status, $kind] = ['Lulus', 'good'];
        } else if ($post && $post->maxattempts > 0 && $post->attempts >= $post->maxattempts) {
            [$status, $kind] = ['Kesempatan habis', 'bad'];
        } else if ($post && $post->attempts > 0) {
            [$status, $kind] = ['Perlu mengulang', 'warn'];
        } else if (!$started) {
            [$status, $kind] = ['Belum mulai', 'gray'];
        } else {
            [$status, $kind] = ['Sedang belajar', ''];
        }

        $next = null;
        foreach ($steps as $s) {
            if ($s->next) {
                $next = $s;
                break;
            }
        }

        return (object)[
            'course' => $course,
            'steps' => $steps,
            'next' => $next,
            'trackedcount' => count($tracked),
            'donecount' => $done,
            'modulestotal' => count($modules),
            'modulesdone' => $modulesdone,
            'pre' => $pre,
            'post' => $post,
            'progress' => $progress,
            'passed' => $passed,
            'completed' => $completed,
            'started' => (bool)$started,
            'status' => $status,
            'statuskind' => $kind,
        ];
    }

    // ---------------------------------------------------------------------------------------------
    // Admin side.
    // ---------------------------------------------------------------------------------------------

    /**
     * All learner accounts (excludes guest, deleted users and site admins).
     *
     * @return stdClass[] keyed by id
     */
    public static function learners(): array {
        global $DB, $CFG;
        if (isset(self::$cache['learners'])) {
            return self::$cache['learners'];
        }
        $admins = array_filter(array_map('intval', explode(',', $CFG->siteadmins)));
        $users = $DB->get_records_select('user', 'deleted = 0 AND id <> :guest AND mnethostid = :host',
            ['guest' => $CFG->siteguest, 'host' => $CFG->mnet_localhost_id], 'firstname, lastname',
            'id, username, auth, firstname, lastname, firstnamephonetic, lastnamephonetic, middlename, alternatename, ' .
            'email, phone1, phone2, institution, department, suspended, lastaccess, timecreated');
        foreach ($admins as $id) {
            unset($users[$id]);
        }
        // People who run the portal (Admin Nitro, managers) are not learners.
        foreach (get_users_by_capability(context_system::instance(), 'local/nitro:manage', 'u.id') as $u) {
            unset($users[$u->id]);
        }
        // Anyone holding a site-wide role (Admin Nitro, Manager, ...) is staff, whatever its capabilities.
        $staff = $DB->get_fieldset_select('role_assignments', 'DISTINCT userid', 'contextid = :ctx',
            ['ctx' => context_system::instance()->id]);
        foreach ($staff as $id) {
            unset($users[$id]);
        }
        return self::$cache['learners'] = $users;
    }

    /**
     * Distinct non-empty values of a user field among learners.
     *
     * @param string $field institution|department
     * @return string[]
     */
    public static function learner_values(string $field): array {
        $values = [];
        foreach (self::learners() as $u) {
            $v = trim((string)$u->$field);
            if ($v !== '') {
                $values[$v] = $v;
            }
        }
        natcasesort($values);
        return array_values($values);
    }

    /**
     * All courses except the site course.
     *
     * @return stdClass[] keyed by id
     */
    public static function courses(): array {
        global $DB;
        if (!isset(self::$cache['courses'])) {
            self::$cache['courses'] = $DB->get_records_select('course', 'id <> :site', ['site' => SITEID], 'sortorder',
                'id, fullname, shortname, summary, summaryformat, category, format, startdate, enddate, visible, enablecompletion, sortorder, cacherev');
        }
        return self::$cache['courses'];
    }

    /**
     * Active enrolments of learners: [courseid => [userid => true]].
     *
     * @return array
     */
    public static function enrolment_map(): array {
        global $DB;
        if (isset(self::$cache['enrolmap'])) {
            return self::$cache['enrolmap'];
        }
        $learners = self::learners();
        $rs = $DB->get_recordset_sql("SELECT DISTINCT e.courseid, ue.userid
                                        FROM {user_enrolments} ue
                                        JOIN {enrol} e ON e.id = ue.enrolid
                                       WHERE ue.status = :active AND e.status = :enabled AND e.courseid <> :site",
            ['active' => ENROL_USER_ACTIVE, 'enabled' => ENROL_INSTANCE_ENABLED, 'site' => SITEID]);
        $map = [];
        foreach ($rs as $r) {
            if (isset($learners[$r->userid])) {
                $map[$r->courseid][$r->userid] = true;
            }
        }
        $rs->close();
        return self::$cache['enrolmap'] = $map;
    }

    /**
     * Per-course learner statistics, using the same pass rule as the report.
     *
     * @return array [courseid => (object)['enrolled', 'passed', 'notstarted', 'pct']]
     */
    public static function course_stats(): array {
        if (isset(self::$cache['coursestats'])) {
            return self::$cache['coursestats'];
        }
        $stats = [];
        foreach (self::courses() as $c) {
            $stats[$c->id] = (object)['enrolled' => 0, 'passed' => 0, 'notstarted' => 0, 'pct' => 0];
        }
        foreach (self::report_rows() as $row) {
            $st = $stats[$row->course->id];
            $st->enrolled++;
            if ($row->summary->passed) {
                $st->passed++;
            }
            if (!$row->summary->started) {
                $st->notstarted++;
            }
        }
        foreach ($stats as $st) {
            $st->pct = $st->enrolled ? (int)round($st->passed / $st->enrolled * 100) : 0;
        }
        return self::$cache['coursestats'] = $stats;
    }

    /**
     * Rows for the admin report (one per learner per course).
     *
     * @param int $courseid 0 = all
     * @param string $dealer '' = all
     * @param string $query free text
     * @return stdClass[]
     */
    public static function report_rows(int $courseid = 0, string $dealer = '', string $query = ''): array {
        $learners = self::learners();
        $courses = self::courses();
        $query = \core_text::strtolower(trim($query));
        $rows = [];
        foreach (self::enrolment_map() as $cid => $users) {
            if (($courseid && $cid != $courseid) || empty($courses[$cid])) {
                continue;
            }
            $course = $courses[$cid];
            foreach ($users as $uid => $unused) {
                $u = $learners[$uid];
                if ($dealer !== '' && trim((string)$u->institution) !== $dealer) {
                    continue;
                }
                if ($query !== '') {
                    $hay = \core_text::strtolower(fullname($u) . ' ' . $u->email . ' ' . $u->institution . ' ' . $course->fullname);
                    if (strpos($hay, $query) === false) {
                        continue;
                    }
                }
                $rows[] = (object)['user' => $u, 'course' => $course, 'summary' => self::summary($course, $uid, false)];
                if (count($rows) >= 2000) {
                    break 2;
                }
            }
        }
        usort($rows, function($a, $b) {
            return [$a->course->sortorder, fullname($a->user)] <=> [$b->course->sortorder, fullname($b->user)];
        });
        return $rows;
    }

    /**
     * Enrol learners into a course with the student role (manual enrolment).
     *
     * @param int $courseid
     * @param int[] $userids
     * @return int number of new enrolments
     */
    public static function enrol(int $courseid, array $userids): int {
        global $DB;
        $course = get_course($courseid);
        $plugin = enrol_get_plugin('manual');
        if (!$plugin) {
            throw new \moodle_exception('manualpluginnotinstalled', 'enrol_manual');
        }
        $instance = $DB->get_record('enrol', ['courseid' => $course->id, 'enrol' => 'manual'], '*', IGNORE_MULTIPLE);
        if (!$instance) {
            $id = $plugin->add_default_instance($course);
            $instance = $DB->get_record('enrol', ['id' => $id], '*', MUST_EXIST);
        }
        $roleid = $instance->roleid ?: ($DB->get_field('role', 'id', ['shortname' => 'student']) ?: 0);
        $map = self::enrolment_map();
        $learners = self::learners();
        $n = 0;
        foreach (array_unique(array_map('intval', $userids)) as $uid) {
            if (!isset($learners[$uid]) || !empty($map[$courseid][$uid])) {
                continue;
            }
            $plugin->enrol_user($instance, $uid, $roleid);
            $n++;
        }
        unset(self::$cache['enrolmap']);
        return $n;
    }

    /**
     * Remove a learner from one course only (all enrolment instances in that course).
     *
     * @param int $courseid
     * @param int $userid
     * @return bool
     */
    public static function unenrol(int $courseid, int $userid): bool {
        global $DB;
        $records = $DB->get_records_sql("SELECT ue.*, e.enrol AS enrolname
                                           FROM {user_enrolments} ue
                                           JOIN {enrol} e ON e.id = ue.enrolid
                                          WHERE e.courseid = :c AND ue.userid = :u", ['c' => $courseid, 'u' => $userid]);
        $removed = false;
        foreach ($records as $ue) {
            $instance = $DB->get_record('enrol', ['id' => $ue->enrolid]);
            $plugin = enrol_get_plugin($ue->enrolname);
            if ($instance && $plugin && $plugin->allow_unenrol_user($instance, $ue)) {
                $plugin->unenrol_user($instance, $userid);
                $removed = true;
            }
        }
        unset(self::$cache['enrolmap']);
        return $removed;
    }

    /**
     * Validate and create a learner account.
     *
     * @param array $d name, email, phone, dealer, role, supervisor (optional supervisor email)
     * @return array [int|null userid, string|null error]
     */
    public static function create_learner(array $d): array {
        global $CFG, $DB;
        require_once($CFG->dirroot . '/user/lib.php');
        require_once($CFG->dirroot . '/user/profile/lib.php');

        $name = trim(preg_replace('/\s+/', ' ', $d['name'] ?? ''));
        $email = \core_text::strtolower(trim($d['email'] ?? ''));
        $phone = otp::normalise($d['phone'] ?? '');
        $dealer = trim($d['dealer'] ?? '');
        $role = trim($d['role'] ?? '');
        $supervisor = \core_text::strtolower(trim($d['supervisor'] ?? ''));

        if ($name === '' || $dealer === '' || $role === '') {
            return [null, 'Nama, Organisasi / Unit, dan Jabatan/Fungsi wajib diisi.'];
        }
        if (!validate_email($email)) {
            return [null, 'Email tidak valid.'];
        }
        if ($supervisor !== '' && !validate_email($supervisor)) {
            return [null, 'Email atasan tidak valid.'];
        }
        if (!otp::valid($phone)) {
            return [null, 'Nomor WhatsApp harus valid (08...).'];
        }
        if ($DB->record_exists_select('user', 'deleted = 0 AND LOWER(email) = :e', ['e' => $email])) {
            return [null, 'Email sudah terdaftar.'];
        }
        if (otp::find_user($phone) || $DB->record_exists('user', ['username' => $phone, 'mnethostid' => $CFG->mnet_localhost_id])) {
            return [null, 'Nomor WhatsApp sudah terdaftar.'];
        }

        $parts = explode(' ', $name, 2);
        $user = (object)[
            'auth' => 'manual',
            'confirmed' => 1,
            'mnethostid' => $CFG->mnet_localhost_id,
            'username' => $phone,
            'password' => generate_password(16),
            'firstname' => \core_text::substr($parts[0], 0, 100),
            'lastname' => \core_text::substr($parts[1] ?? '', 0, 100),
            'email' => $email,
            'phone2' => $phone,
            'institution' => \core_text::substr($dealer, 0, 255),
            'department' => \core_text::substr($role, 0, 255),
            'lang' => $CFG->lang,
            'timezone' => '99',
        ];
        $id = method_exists(\core\user::class, 'create_user')
            ? \core\user::create_user($user, true, true)
            : user_create_user($user, true, true);
        if ($supervisor !== '') {
            // Custom profile field "Email Atasan" (shortname supervisor_email).
            profile_save_custom_fields((int)$id, ['supervisor_email' => $supervisor]);
        }
        unset(self::$cache['learners']);
        return [(int)$id, null];
    }
}
