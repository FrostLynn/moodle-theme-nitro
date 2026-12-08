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
 * Learner WhatsApp/OTP login handler (POST from the login page).
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

// phpcs:ignore moodle.Files.RequireLogin.Missing -- this is the login endpoint.
require(__DIR__ . '/../../config.php');

use local_nitro\local\otp;

$PAGE->set_context(context_system::instance());
$PAGE->set_url(new moodle_url('/local/nitro/otp.php'));

$loginurl = new moodle_url('/login/index.php');

if (isloggedin() && !isguestuser()) {
    redirect(new moodle_url('/local/nitro/index.php'));
}

$action = optional_param('action', '', PARAM_ALPHA);

if ($action === 'reset') {
    unset($SESSION->local_nitro_otp);
    redirect($loginurl);
}

if (!confirm_sesskey()) {
    $SESSION->local_nitro_otp_error = 'Sesi login kedaluwarsa. Silakan coba lagi.';
    redirect($loginurl);
}

if ($action === 'send') {
    $phone = trim(optional_param('phone', '', PARAM_RAW_TRIMMED));
    $SESSION->local_nitro_otp_phone = core_text::substr(otp::normalise($phone), 0, 20);
    $error = otp::request($phone);
    if ($error) {
        $SESSION->local_nitro_otp_error = $error;
    }
    redirect($loginurl);
}

if ($action === 'resend') {
    $error = otp::resend();
    if ($error) {
        $SESSION->local_nitro_otp_error = $error;
    }
    redirect($loginurl);
}

if ($action === 'verify') {
    $code = optional_param('code', '', PARAM_ALPHANUM);
    $error = otp::verify($code);
    if ($error) {
        $SESSION->local_nitro_otp_error = $error;
        redirect($loginurl);
    }
    unset($SESSION->local_nitro_otp_phone);
    redirect(otp::landing_url());
}

redirect($loginurl);
