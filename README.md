# Nitro LMS (Moodle Theme & Portal Plugin)

Standalone Moodle 4.5+ / 5.x **Boost** child theme (`theme_nitro`) paired with a clean learning portal plugin (`local_nitro`). Licensed under GNU GPL v3.

## Components

- **`theme/nitro` (`theme_nitro`)**
  - Clean child theme of Moodle core `theme_boost` (no third-party commercial theme dependencies).
  - Sticky white brand topbar with horizontal pill navigation.
  - Native Boost 5.x light/dark colour mode switcher, edit switch, notifications, and user menu.
  - Full-bleed split-screen login page with **Email / Account** default login and optional **WhatsApp OTP** tab.
- **`local/nitro` (`local_nitro`)**
  - Admin portal: **Ringkasan**, **Kelola Course**, **Peserta** (CSV bulk upload, individual add, enrollment, learner list), **Laporan** (with CSV export), and **Pengumuman**.
  - Learner portal: **Beranda**, **Course**, **Grade**, and printable **Sertifikat**.
  - Optional WhatsApp OTP configuration under **Site administration > Plugins > Local plugins > Nitro Learning Portal**.

## Releases & Installation

Download the latest `local_nitro.zip` and `theme_nitro.zip` directly from the [GitHub Releases](https://github.com/FrostLynn/moodle-theme-nitro/releases) page.

To publish a new release automatically via GitHub Actions:

```bash
git tag v2.1.0
git push origin v2.1.0
```

You can also trigger a release manually from **Actions > Release Nitro Packages > Run workflow**.

To install in Moodle (**Site administration > Plugins > Install plugins**):

1. Upload and install `local_nitro.zip` (`local_nitro`).
2. Upload and install `theme_nitro.zip` (`theme_nitro`).
3. Activate **Nitro** under **Site administration > Appearance > Themes > Theme selector**.
4. Customize colors, logo, and login artwork under **Site administration > Appearance > Themes > Nitro Settings**.

## License

GNU General Public License v3.0 or later.
