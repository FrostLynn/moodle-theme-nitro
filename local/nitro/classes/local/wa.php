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

/**
 * WhatsApp gateway used to deliver learner login codes.
 *
 * The plugin talks to the BMP (ada-asia) message API. Configuration lives in
 * local_nitro; when the bearer token there is empty the auth_waotp plugin
 * settings are reused so both screens share one credential.
 *
 * @package    local_nitro
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
class wa {

    /** Default gateway endpoint. */
    const DEFAULT_URL = 'https://indo.bmpapi.ada-asia.com/usermgt/message';

    /**
     * Read a gateway setting, falling back to auth_waotp for shared values.
     *
     * @param string $name local_nitro setting name
     * @return string
     */
    protected static function config(string $name): string {
        $value = trim((string)get_config('local_nitro', $name));
        if ($value !== '') {
            return $value;
        }
        $shared = [
            'wabearer' => 'bearer_token',
            'wasender' => 'sender_number',
        ];
        if (isset($shared[$name])) {
            return trim((string)get_config('auth_waotp', $shared[$name]));
        }
        return '';
    }

    /**
     * Is a bearer token available to call the gateway.
     *
     * @return bool
     */
    public static function configured(): bool {
        return self::config('wabearer') !== '';
    }

    /**
     * Convert a normalised 08xxxxxxxx number to the 628xxxxxxxx form.
     *
     * @param string $phone
     * @return string
     */
    public static function international(string $phone): string {
        $digits = preg_replace('/\D+/', '', $phone);
        if (strpos($digits, '0') === 0) {
            return '62' . substr($digits, 1);
        }
        if (strpos($digits, '8') === 0) {
            return '62' . $digits;
        }
        if (strpos($digits, '62') !== 0) {
            return '62' . $digits;
        }
        return $digits;
    }

    /**
     * Send one OTP through WhatsApp.
     *
     * @param string $phone normalised 08xxxxxxxx number
     * @param string $code six digit code
     * @return string|null null on success, an error message otherwise
     */
    public static function send(string $phone, string $code): ?string {
        $token = self::config('wabearer');
        if ($token === '') {
            return 'Gateway WhatsApp belum dikonfigurasi. Hubungi Admin.';
        }

        $url = self::config('wagatewayurl') ?: self::DEFAULT_URL;
        $payload = [
            'platform' => 'WA',
            'from' => self::config('wasender') ?: '6282315329758',
            'to' => self::international($phone),
            'type' => 'template',
            'templateName' => self::config('watemplate') ?: 'nitro_lms_otp',
            'templateLang' => self::config('watemplatelang') ?: 'en',
            'templateData' => [(string)$code],
            'templateButton' => [[(string)$code]],
        ];

        $curl = curl_init();
        curl_setopt_array($curl, [
            CURLOPT_URL => $url,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_POSTFIELDS => json_encode($payload),
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $token,
                'Content-Type: application/json',
            ],
            CURLOPT_CONNECTTIMEOUT => 5,
            CURLOPT_TIMEOUT => 15,
        ]);

        $body = curl_exec($curl);
        $errno = curl_errno($curl);
        $error = curl_error($curl);
        $status = (int)curl_getinfo($curl, CURLINFO_HTTP_CODE);
        curl_close($curl);

        if ($errno) {
            debugging('WA OTP: koneksi ke gateway gagal: ' . $error, DEBUG_NORMAL);
            return 'Gagal menghubungi gateway WhatsApp. Coba lagi beberapa saat.';
        }
        if ($status < 200 || $status >= 300) {
            debugging('WA OTP: gateway membalas HTTP ' . $status . ' ' . \core_text::substr((string)$body, 0, 300),
                DEBUG_NORMAL);
            return 'Gateway WhatsApp menolak permintaan. Hubungi Admin.';
        }

        // Some gateways answer 200 with an error payload; surface it in the log only.
        $decoded = json_decode((string)$body, true);
        if (is_array($decoded)) {
            $flag = strtolower((string)($decoded['status'] ?? $decoded['success'] ?? ''));
            if (in_array($flag, ['false', '0', 'error', 'failed'], true)) {
                debugging('WA OTP: gateway melaporkan kegagalan: ' . \core_text::substr((string)$body, 0, 300),
                    DEBUG_NORMAL);
                return 'Kode OTP gagal dikirim. Coba lagi beberapa saat.';
            }
        }

        return null;
    }
}
