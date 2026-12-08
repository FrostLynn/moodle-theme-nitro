/**
 * Nitro Learning Portal page behaviour (no dependencies).
 *
 * @copyright  2026 Nitro Learning Portal
 * @license    http://www.gnu.org/copyleft/gpl.html GNU GPL v3 or later
 */
(function() {
    'use strict';

    var ready = function(fn) {
        if (document.readyState !== 'loading') {
            fn();
        } else {
            document.addEventListener('DOMContentLoaded', fn);
        }
    };

    ready(function() {
        // Toast: auto-hide.
        document.querySelectorAll('[data-nitro-toast]').forEach(function(t) {
            setTimeout(function() {
                t.classList.add('is-hiding');
                setTimeout(function() {
                    t.remove();
                }, 300);
            }, 4200);
        });

        // Auto-submit selects / file inputs.
        document.addEventListener('change', function(e) {
            var el = e.target.closest('[data-nitro-autosubmit]');
            if (el && el.form) {
                el.form.submit();
            }
        });

        // CSV dropzone drag & drop.
        document.querySelectorAll('[data-nitro-dropzone]').forEach(function(zone) {
            var input = zone.querySelector('input[type=file]');
            ['dragenter', 'dragover'].forEach(function(ev) {
                zone.addEventListener(ev, function(e) {
                    e.preventDefault();
                    zone.classList.add('is-over');
                });
            });
            ['dragleave', 'drop'].forEach(function(ev) {
                zone.addEventListener(ev, function() {
                    zone.classList.remove('is-over');
                });
            });
            zone.addEventListener('drop', function(e) {
                e.preventDefault();
                var files = e.dataTransfer && e.dataTransfer.files;
                if (!files || !files.length || !input) {
                    return;
                }
                if (!/\.csv$/i.test(files[0].name)) {
                    window.alert('Pilih file berformat CSV.');
                    return;
                }
                input.files = files;
                zone.submit();
            });
        });

        // Print.
        document.querySelectorAll('[data-nitro-print]').forEach(function(b) {
            b.addEventListener('click', function() {
                window.print();
            });
        });

        // Confirmation modal for destructive actions.
        var openConfirm = function(btn) {
            var overlay = document.createElement('div');
            overlay.className = 'a-modal-overlay';
            overlay.innerHTML = '<div class="a-modal" role="dialog" aria-modal="true" aria-labelledby="nitro-modal-title">' +
                '<div class="modal-head"><h2 id="nitro-modal-title"></h2><button type="button" class="modal-close" ' +
                'aria-label="Tutup">×</button></div><div class="modal-body"><p></p></div><div class="modal-footer">' +
                '<button type="button" class="a-btn" data-act="cancel">Tidak, kembali</button>' +
                '<button type="button" class="a-btn btn-danger" data-act="ok"></button></div></div>';
            overlay.querySelector('h2').textContent = btn.getAttribute('data-nitro-confirm-title') || 'Konfirmasi';
            overlay.querySelector('.modal-body p').textContent = btn.getAttribute('data-nitro-confirm');
            overlay.querySelector('[data-act=ok]').textContent = btn.getAttribute('data-nitro-confirm-ok') || 'Ya, lanjutkan';
            var close = function() {
                overlay.remove();
                btn.focus();
            };
            overlay.addEventListener('click', function(e) {
                if (e.target === overlay || e.target.closest('.modal-close') || e.target.closest('[data-act=cancel]')) {
                    close();
                } else if (e.target.closest('[data-act=ok]')) {
                    btn.setAttribute('data-nitro-confirmed', '1');
                    overlay.remove();
                    btn.form.submit();
                }
            });
            overlay.addEventListener('keydown', function(e) {
                if (e.key === 'Escape') {
                    close();
                }
            });
            document.body.appendChild(overlay);
            overlay.querySelector('[data-act=cancel]').focus();
        };
        document.addEventListener('click', function(e) {
            var btn = e.target.closest('[data-nitro-confirm]');
            if (btn && !btn.getAttribute('data-nitro-confirmed')) {
                e.preventDefault();
                openConfirm(btn);
            }
        });

        // Individual enrolment: client-side filter, counters, select all.
        var form = document.querySelector('[data-nitro-enrol=individual]');
        if (form) {
            var rows = Array.prototype.slice.call(form.querySelectorAll('tbody tr[data-dealer]'));
            var filters = document.querySelectorAll('[data-nitro-filter]');
            var submit = form.querySelector('[data-nitro-submit]');
            var hint = form.querySelector('[data-nitro-hint]');
            var update = function() {
                var shown = 0;
                var selected = form.querySelectorAll('.enroll-check:checked').length;
                rows.forEach(function(r) {
                    if (r.style.display !== 'none') {
                        shown++;
                    }
                });
                document.querySelectorAll('[data-nitro-shown]').forEach(function(n) {
                    n.textContent = shown;
                });
                document.querySelectorAll('[data-nitro-selected],[data-nitro-count]').forEach(function(n) {
                    n.textContent = selected;
                });
                if (submit) {
                    submit.disabled = selected === 0;
                }
                if (hint) {
                    hint.textContent = selected ? selected + ' peserta baru akan mendapat akses ke course ini.'
                        : 'Centang nama peserta untuk melanjutkan.';
                }
            };
            var applyFilter = function() {
                var want = {};
                filters.forEach(function(f) {
                    want[f.getAttribute('data-filter-key')] = f.value;
                });
                rows.forEach(function(r) {
                    var ok = (!want.dealer || r.getAttribute('data-dealer') === want.dealer) &&
                        (!want.role || r.getAttribute('data-role') === want.role);
                    r.style.display = ok ? '' : 'none';
                });
                update();
            };
            filters.forEach(function(f) {
                f.addEventListener('change', applyFilter);
                if (f.form) {
                    f.form.addEventListener('submit', function(e) {
                        e.preventDefault();
                    });
                }
            });
            form.addEventListener('change', function(e) {
                if (e.target.classList.contains('enroll-check')) {
                    update();
                }
            });
            var all = document.querySelector('[data-nitro-selectall]');
            if (all) {
                all.addEventListener('click', function() {
                    rows.forEach(function(r) {
                        var cb = r.querySelector('.enroll-check');
                        if (r.style.display !== 'none' && cb && !cb.disabled) {
                            cb.checked = true;
                        }
                    });
                    update();
                });
            }
            applyFilter();
        }
    });
})();
