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
 * Language strings.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

$string['pluginname'] = 'Nitro Learning Portal';
$string['nitro:manage'] = 'Use the Nitro admin portal (courses, learners, enrolment, reports)';
$string['privacy:metadata'] = 'The Nitro Learning Portal plugin only displays data stored by Moodle core; it stores no personal data itself.';
$string['settings'] = 'Nitro Learning Portal';
$string['otpenabled'] = 'Enable learner WhatsApp/OTP login';
$string['otpenabled_desc'] = 'Lets learners sign in with their WhatsApp number (user profile "Mobile phone") and a one-time code. Site administrators and managers can never use this login.';
$string['otpdevmode'] = 'Show the OTP on screen (development only)';
$string['otpdevmode_desc'] = 'Development mode: the code is shown on the login page and no WhatsApp message is sent. Leave this off on any site real learners use.';
$string['otplifetime'] = 'OTP lifetime (seconds)';
$string['wagatewayurl'] = 'WhatsApp gateway URL';
$string['wagatewayurl_desc'] = 'Endpoint that accepts the OTP message. Defaults to the BMP (ada-asia) message API.';
$string['wabearer'] = 'WhatsApp bearer token';
$string['wabearer_desc'] = 'Bearer token for the gateway. Leave empty to reuse the token saved in the auth_waotp plugin settings.';
$string['wasender'] = 'WhatsApp sender number';
$string['wasender_desc'] = 'Number registered with the gateway, in 62xxxxxxxxxx form.';
$string['watemplate'] = 'WhatsApp template name';
$string['watemplate_desc'] = 'Approved template used to deliver the code.';
$string['watemplatelang'] = 'WhatsApp template language';
$string['watemplatelang_desc'] = 'Language code of the approved template.';
$string['passscore'] = 'Default pass score (%)';
$string['passscore_desc'] = 'Used when a post-test has no "Grade to pass" set.';
