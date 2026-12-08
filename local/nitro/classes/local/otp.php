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

use moodle_url;

/**
 * Learner sign-in with WhatsApp number + one-time code.
 *
 * A random six digit code is generated per request, stored only as a salted
 * hash in the session, and delivered through the WhatsApp gateway. Site
 * administrators and managers can never use this path; they keep the normal
 * username/password login.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class otp {

    /** Max wrong codes per requested OTP. */
    const MAX_ATTEMPTS = 5;

    /** Seconds a learner must wait before asking for another code. */
    const RESEND_COOLDOWN = 60;

    /** Max codes that may be requested within the send window. */
    const MAX_SENDS = 5;

    /** Send window in seconds. */
    const SEND_WINDOW = 900;

    /**
     * Is learner OTP login switched on.
     *
     * @return bool
     */
    public static function enabled(): bool {
        $enabled = get_config('local_nitro', 'otpenabled');
        return $enabled === false || (bool)$enabled;
    }

    /**
     * Is the screen-only development mode switched on.
     *
     * Development mode shows the code on the login page and skips the gateway.
     * It exists so the flow can be tested without spending WhatsApp messages.
     *
     * @return bool
     */
    public static function devmode(): bool {
        return (bool)get_config('local_nitro', 'otpdevmode');
    }

    /**
     * Normalise an Indonesian phone number to the 08xxxxxxxx form.
     *
     * @param string $phone
     * @return string
     */
    public static function normalise(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($digits, '62') === 0) {
            $digits = '0' . substr($digits, 2);
        } else if (strpos($digits, '8') === 0) {
            $digits = '0' . $digits;
        }
        return $digits;
    }

    /**
     * Is the phone number plausibly valid.
     *
     * @param string $phone
     * @return bool
     */
    public static function valid(string $phone): bool {
        return (bool)preg_match('/^08\d{8,12}$/', self::normalise($phone));
    }

    /**
     * Find the learner account for a WhatsApp number.
     *
     * @param string $phone
     * @return \stdClass|null
     */
    public static function find_user(string $phone): ?\stdClass {
        global $DB, $CFG;

        $phone = self::normalise($phone);
        if ($phone === '') {
            return null;
        }
        // Cheap pre-filter on the last 8 digits, exact match after normalising.
        $tail = substr($phone, -8);
        $like1 = $DB->sql_like('phone1', ':p1');
        $like2 = $DB->sql_like('phone2', ':p2');
        $candidates = $DB->get_records_select('user',
            "deleted = 0 AND suspended = 0 AND confirmed = 1 AND id <> :guest AND mnethostid = :host AND ($like1 OR $like2)",
            ['guest' => $CFG->siteguest, 'host' => $CFG->mnet_localhost_id, 'p1' => '%' . $tail, 'p2' => '%' . $tail]);

        foreach ($candidates as $user) {
            if (self::normalise((string)$user->phone2) !== $phone && self::normalise((string)$user->phone1) !== $phone) {
                continue;
            }
            if ($user->auth === 'nologin' || is_siteadmin($user)) {
                continue;
            }
            if (has_capability('moodle/site:config', \context_system::instance(), $user)) {
                continue;
            }
            return $user;
        }
        return null;
    }

    /**
     * Step 1: learner submits the WhatsApp number.
     *
     * Generates a fresh code when needed and asks the gateway to deliver it.
     *
     * @param string $phone
     * @return string|null error message, null on success
     */
    public static function request(string $phone): ?string {
        global $SESSION;

        if (!self::enabled()) {
            return 'Login peserta dengan WhatsApp sedang dinonaktifkan. Hubungi Admin.';
        }
        if (!self::valid($phone)) {
            return 'Masukkan nomor WhatsApp yang valid (contoh: 081234567890).';
        }
        $phone = self::normalise($phone);
        $user = self::find_user($phone);
        if (!$user) {
            return 'Nomor belum terdaftar. Hubungi Admin untuk didaftarkan sebagai peserta.';
        }

        $now = time();
        $pending = $SESSION->local_nitro_otp ?? null;
        if ($pending && $pending->phone === $phone && $now < (int)$pending->resendat) {
            $wait = (int)$pending->resendat - $now;
            return "Kode OTP baru bisa dikirim lagi dalam {$wait} detik.";
        }
        if (!self::under_send_limit($now)) {
            return 'Terlalu banyak permintaan kode OTP. Coba lagi beberapa menit.';
        }

        $issued = self::issue($phone, (int)$user->id, $pending && $pending->phone === $phone ? $pending : null);
        if (!empty($issued['error'])) {
            unset($SESSION->local_nitro_otp);
            return $issued['error'];
        }
        $SESSION->local_nitro_otp = $issued['pending'];
        return null;
    }

    /**
     * Step 1b: send another code to the number already in the session.
     *
     * @return string|null error message, null on success
     */
    public static function resend(): ?string {
        global $SESSION;

        $pending = $SESSION->local_nitro_otp ?? null;
        if (!$pending) {
            return 'Masukkan nomor WhatsApp terlebih dahulu.';
        }
        return self::request($pending->phone);
    }

    /**
     * Create the code, hash it, deliver it and build the session record.
     *
     * @param string $phone normalised number
     * @param int $userid
     * @param \stdClass|null $previous record being replaced, for the send counter
     * @return array{pending?: \stdClass, error?: string}
     */
    protected static function issue(string $phone, int $userid, ?\stdClass $previous = null): array {
        global $SESSION;

        $lifetime = (int)get_config('local_nitro', 'otplifetime') ?: 300;
        $now = time();
        $code = (string)random_int(100000, 999999);
        $salt = bin2hex(random_bytes(16));
        $sends = [];

        if (!empty($SESSION->local_nitro_otp_sends) && is_array($SESSION->local_nitro_otp_sends)) {
            $sends = array_values(array_filter($SESSION->local_nitro_otp_sends,
                static fn($ts) => (int)$ts > $now - self::SEND_WINDOW));
        }

        $devmode = self::devmode();
        if (!$devmode) {
            $error = wa::send($phone, $code);
            if ($error !== null) {
                return ['error' => $error];
            }
        }

        $sends[] = $now;
        $SESSION->local_nitro_otp_sends = $sends;

        return ['pending' => (object)[
            'userid' => $userid,
            'phone' => $phone,
            'expires' => $now + $lifetime,
            'attempts' => 0,
            'hash' => hash('sha256', $code . $salt),
            'salt' => $salt,
            'resendat' => $now + self::RESEND_COOLDOWN,
            'sends' => ($previous->sends ?? 0) + 1,
            'devcode' => $devmode ? $code : null,
        ]];
    }

    /**
     * Has this session asked for too many codes lately.
     *
     * @param int $now
     * @param \stdClass|null $pending
     * @return bool
     */
    protected static function under_send_limit(int $now): bool {
        global $SESSION;

        $sends = $SESSION->local_nitro_otp_sends ?? [];
        if (!is_array($sends)) {
            $sends = [];
        }
        $sends = array_filter($sends, static fn($ts) => (int)$ts > $now - self::SEND_WINDOW);
        return count($sends) < self::MAX_SENDS;
    }

    /**
     * Step 2: learner submits the code. Logs the user in on success.
     *
     * @param string $code
     * @return string|null error message, null when logged in
     */
    public static function verify(string $code): ?string {
        global $SESSION, $DB;

        $pending = $SESSION->local_nitro_otp ?? null;
        if (!$pending || !self::enabled()) {
            return 'Sesi OTP tidak ditemukan. Masukkan nomor WhatsApp lagi.';
        }
        if ($pending->expires < time()) {
            unset($SESSION->local_nitro_otp);
            return 'Kode OTP sudah kedaluwarsa. Kirim ulang kode OTP.';
        }
        if ($pending->attempts >= self::MAX_ATTEMPTS) {
            unset($SESSION->local_nitro_otp);
            return 'Terlalu banyak percobaan. Masukkan nomor WhatsApp lagi.';
        }

        $submitted = preg_replace('/\D+/', '', trim($code));
        $expected = hash('sha256', $submitted . $pending->salt);
        if (!hash_equals((string)$pending->hash, $expected)) {
            $pending->attempts++;
            $SESSION->local_nitro_otp = $pending;
            $left = self::MAX_ATTEMPTS - $pending->attempts;
            return "Kode OTP salah. Sisa percobaan: {$left}.";
        }

        $user = $DB->get_record('user', ['id' => $pending->userid, 'deleted' => 0, 'suspended' => 0]);
        unset($SESSION->local_nitro_otp);
        unset($SESSION->local_nitro_otp_sends);
        // Re-check at login time: the account may have changed since step 1.
        $current = self::find_user($pending->phone);
        if (!$user || !$current || (int)$current->id !== (int)$user->id) {
            return 'Akun tidak dapat digunakan untuk login peserta. Hubungi Admin.';
        }

        complete_user_login($user);
        \core\session\manager::apply_concurrent_login_limit($user->id, session_id());
        return null;
    }

    /**
     * Context for the learner tab of the login template.
     *
     * @return array
     */
    public static function login_context(): array {
        global $SESSION;

        $pending = $SESSION->local_nitro_otp ?? null;
        $error = $SESSION->local_nitro_otp_error ?? '';
        $phone = $SESSION->local_nitro_otp_phone ?? '';
        unset($SESSION->local_nitro_otp_error);

        $now = time();
        $codestep = $pending && $pending->expires >= $now;
        $wait = $codestep ? max(0, (int)$pending->resendat - $now) : 0;
        $lifetime = (int)get_config('local_nitro', 'otplifetime') ?: 300;

        return [
            'enabled' => self::enabled(),
            'actionurl' => (new moodle_url('/local/nitro/otp.php'))->out(false),
            'sesskey' => sesskey(),
            'codestep' => $codestep,
            'phone' => $codestep ? $pending->phone : $phone,
            'error' => $error,
            'haserror' => $error !== '',
            'devhint' => (bool)($codestep && self::devmode() && !empty($pending->devcode)),
            'codehint' => $codestep && self::devmode() ? (string)($pending->devcode ?? '') : '',
            'canresend' => (bool)($codestep && $wait === 0),
            'resendwait' => $wait,
            'lifeminutes' => (int)ceil($lifetime / 60),
        ];
    }

    /**
     * Where learners land after logging in.
     *
     * @return moodle_url
     */
    public static function landing_url(): moodle_url {
        global $SESSION;

        if (!empty($SESSION->wantsurl)) {
            $url = new moodle_url($SESSION->wantsurl);
            unset($SESSION->wantsurl);
            // Do not bounce back to the login page itself.
            if (strpos($url->get_path(), '/login/') === false) {
                return $url;
            }
        }
        return new moodle_url('/local/nitro/index.php');
    }
}
