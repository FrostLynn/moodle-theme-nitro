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
 * Admin settings.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */

defined('MOODLE_INTERNAL') || die();

if ($hassiteconfig) {
    $settings = new admin_settingpage('local_nitro', get_string('settings', 'local_nitro'));

    $settings->add(new admin_setting_configcheckbox('local_nitro/otpenabled',
        get_string('otpenabled', 'local_nitro'), get_string('otpenabled_desc', 'local_nitro'), 1));
    $settings->add(new admin_setting_configcheckbox('local_nitro/otpdevmode',
        get_string('otpdevmode', 'local_nitro'), get_string('otpdevmode_desc', 'local_nitro'), 0));
    $settings->add(new admin_setting_configtext('local_nitro/otplifetime',
        get_string('otplifetime', 'local_nitro'), '', 300, PARAM_INT, 6));
    $settings->add(new admin_setting_configtext('local_nitro/wagatewayurl',
        get_string('wagatewayurl', 'local_nitro'), get_string('wagatewayurl_desc', 'local_nitro'),
        \local_nitro\local\wa::DEFAULT_URL, PARAM_URL));
    $settings->add(new admin_setting_configpasswordunmask('local_nitro/wabearer',
        get_string('wabearer', 'local_nitro'), get_string('wabearer_desc', 'local_nitro'), ''));
    $settings->add(new admin_setting_configtext('local_nitro/wasender',
        get_string('wasender', 'local_nitro'), get_string('wasender_desc', 'local_nitro'), '6282315329758', PARAM_TEXT));
    $settings->add(new admin_setting_configtext('local_nitro/watemplate',
        get_string('watemplate', 'local_nitro'), get_string('watemplate_desc', 'local_nitro'), 'nitro_lms_otp', PARAM_ALPHANUMEXT));
    $settings->add(new admin_setting_configtext('local_nitro/watemplatelang',
        get_string('watemplatelang', 'local_nitro'), get_string('watemplatelang_desc', 'local_nitro'), 'en', PARAM_ALPHANUMEXT));
    $settings->add(new admin_setting_configtext('local_nitro/passscore',
        get_string('passscore', 'local_nitro'), get_string('passscore_desc', 'local_nitro'), 80, PARAM_INT, 4));

    $ADMIN->add('localplugins', $settings);
}
