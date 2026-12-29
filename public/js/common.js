(function (window, $) {
    'use strict';

    const config = window.STORE_CONFIG || {};
    const currency = config.currencySymbol || '₹';

    $.ajaxSetup({
        headers: {
            'Accept': 'application/json',
            'X-CSRF-TOKEN': $('meta[name="csrf-token"]').attr('content') || ''
        }
    });

    function escapeHtml(value) {
        return String(value ?? '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;')
            .replace(/'/g, '&#39;');
    }

    function formatMoney(value) {
        const num = Number(value || 0);
        return currency + num.toLocaleString('en-IN', {
            minimumFractionDigits: 2,
            maximumFractionDigits: 2
        });
    }

    function formatDate(iso) {
        if (!iso) return '—';
        const d = new Date(iso);
        if (Number.isNaN(d.getTime())) return iso;
        return d.toLocaleString('en-IN', {
            day: '2-digit',
            month: 'short',
            year: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    function debounce(fn, delay) {
        let timer = null;
        return function (...args) {
            clearTimeout(timer);
            timer = setTimeout(() => fn.apply(this, args), delay);
        };
    }

    function uuid() {
        if (window.crypto && typeof window.crypto.randomUUID === 'function') {
            return window.crypto.randomUUID();
        }
        return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, function (c) {
            const r = Math.random() * 16 | 0;
            const v = c === 'x' ? r : (r & 0x3 | 0x8);
            return v.toString(16);
        });
    }

    function toast(message, type) {
        const $container = $('#toast-container');
        if (!$container.length) return;
        const $toast = $('<div>')
            .addClass('toast ' + (type || ''))
            .append($('<span>').text(message))
            .append($('<button type="button" aria-label="Close">').css({
                background: 'transparent',
                border: 'none',
                color: '#fff',
                cursor: 'pointer',
                fontSize: '1.1rem',
                lineHeight: 1
            }).text('×').on('click', function () {
                $toast.remove();
            }));

        $container.append($toast);
        setTimeout(() => $toast.fadeOut(250, () => $toast.remove()), 4200);
    }

    function extractErrorMessages(xhr) {
        const res = xhr && xhr.responseJSON;
        if (!res) {
            return ['Network or server error occurred. Please try again.'];
        }
        const messages = [];
        if (res.errors && typeof res.errors === 'object') {
            Object.keys(res.errors).forEach(function (key) {
                const val = res.errors[key];
                if (Array.isArray(val)) {
                    val.forEach(m => messages.push(m));
                }
            });
        }
        if (messages.length === 0 && res.message) {
            messages.push(res.message);
        }
        return messages.length ? messages : ['Request failed. Please check your input.'];
    }

    function openModal(selector) {
        $(selector).addClass('open').attr('aria-hidden', 'false');
    }

    function closeModal(selector) {
        $(selector).removeClass('open').attr('aria-hidden', 'true');
    }

    function renderPagination($el, meta, onPageChange) {
        $el.empty();
        if (!meta || meta.total === 0) {
            return;
        }
        const current = meta.current_page;
        const last = meta.last_page;
        const from = ((current - 1) * meta.per_page) + 1;
        const to = Math.min(current * meta.per_page, meta.total);

        const $info = $('<div>').text(`Showing ${from}–${to} of ${meta.total}`);
        const $btns = $('<div>').addClass('pagination-buttons');

        if (last > 1) {
            const addBtn = (label, page, disabled, active) => {
                const $b = $('<button type="button" class="btn btn-sm">')
                    .addClass(active ? 'btn-primary' : 'btn-outline')
                    .prop('disabled', disabled)
                    .text(label)
                    .on('click', () => onPageChange(page));
                $btns.append($b);
            };

            addBtn('Prev', current - 1, current <= 1, false);
            const start = Math.max(1, current - 2);
            const end = Math.min(last, current + 2);
            for (let p = start; p <= end; p++) {
                addBtn(String(p), p, false, p === current);
            }
            addBtn('Next', current + 1, current >= last, false);
        }

        $el.append($info, $btns);
    }

    function roundMoney(num) {
        return Math.round((Number(num) + Number.EPSILON) * 100) / 100;
    }

    function denominationBreakdown(amount, denominations) {
        const exact = roundMoney(Math.max(0, Number(amount || 0)));
        const roundedCash = Math.round(exact);
        const list = (denominations || config.denominations || [2000, 500, 200, 100, 50, 20, 10, 5, 2, 1]).slice().sort((a, b) => b - a);
        let remaining = roundedCash;
        const parts = [];
        list.forEach(d => {
            if (remaining >= d) {
                const count = Math.floor(remaining / d);
                remaining -= count * d;
                parts.push(`${count}×${d}`);
            }
        });
        return {
            exact,
            roundedCash,
            formatted: parts.length ? parts.join(' + ') : '0'
        };
    }

    $(function () {
        $('#nav-toggle').on('click', function () {
            $('#nav-links').toggleClass('open');
        });

        $(document).on('click', '[data-close-modal]', function () {
            closeModal($(this).closest('.modal-backdrop'));
        });

        $(document).on('click', '.modal-backdrop', function (e) {
            if (e.target === this) {
                closeModal(this);
            }
        });
    });

    window.StoreApp = {
        currency,
        escapeHtml,
        formatMoney,
        formatDate,
        debounce,
        uuid,
        toast,
        extractErrorMessages,
        openModal,
        closeModal,
        renderPagination,
        roundMoney,
        denominationBreakdown
    };
})(window, jQuery);
