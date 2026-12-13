/**
 * MarketTrust Global Frontend Application Logic
 */

const MARKETTRUST_AVATAR_PALETTE = [
    { name: 'indigo', from: '#4f46e5', to: '#6366f1' },
    { name: 'rose', from: '#e11d48', to: '#f43f5e' },
    { name: 'emerald', from: '#047857', to: '#10b981' },
    { name: 'orange', from: '#c2410c', to: '#ea580c' },
    { name: 'sky', from: '#0369a1', to: '#0ea5e9' },
    { name: 'violet', from: '#6d28d9', to: '#8b5cf6' },
    { name: 'teal', from: '#0f766e', to: '#14b8a6' },
    { name: 'fuchsia', from: '#a21caf', to: '#d946ef' },
    { name: 'blue', from: '#1d4ed8', to: '#3b82f6' },
    { name: 'red', from: '#b91c1c', to: '#ef4444' },
    { name: 'cyan', from: '#0e7490', to: '#06b6d4' },
    { name: 'pink', from: '#be185d', to: '#ec4899' },
    { name: 'amber', from: '#b45309', to: '#d97706' },
];

function escapeAvatarAttr(value) {
    return String(value ?? '')
        .replace(/&/g, '&amp;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#39;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;');
}

function getAvatarInitial(username, fallback = 'U') {
    const cleaned = String(username ?? '').trim().replace(/^@+/, '');
    if (!cleaned) {
        const fb = String(fallback ?? 'U').trim();
        return (fb || 'U').charAt(0).toUpperCase();
    }
    return cleaned.charAt(0).toUpperCase();
}

function getAvatarColor(username, fallback = 'U') {
    const initial = getAvatarInitial(username, fallback);
    const count = MARKETTRUST_AVATAR_PALETTE.length;
    const code = initial.charCodeAt(0);
    let index;

    if (code >= 65 && code <= 90) {
        index = (code - 65) % count;
    } else if (code >= 48 && code <= 57) {
        index = ((code - 48) + 26) % count;
    } else {
        index = code % count;
    }

    const palette = MARKETTRUST_AVATAR_PALETTE[index];

    return {
        ...palette,
        style: `background: linear-gradient(135deg, ${palette.from}, ${palette.to});`,
    };
}

function renderAvatarHtml(username, avatarUrl, options = {}) {
    const {
        size = 'w-8 h-8',
        shape = 'rounded-full',
        textSize = 'text-xs',
        fontWeight = 'font-bold',
        extraClass = '',
        fallback = 'U',
    } = options;

    const initial = getAvatarInitial(username, fallback);
    const color = getAvatarColor(username, fallback);
    const safeAlt = escapeAvatarAttr(username || 'Pengguna');
    const safeInitial = escapeAvatarAttr(initial);
    const baseClasses = `${size} ${shape} shrink-0 ${extraClass}`.trim();

    if (avatarUrl) {
        const safeUrl = escapeAvatarAttr(avatarUrl);
        return `
            <img src="${safeUrl}" alt="${safeAlt}" class="${baseClasses} object-cover" onerror="this.classList.add('hidden'); if (this.nextElementSibling) { this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }">
            <div class="hidden ${baseClasses} text-white items-center justify-center select-none ${textSize} ${fontWeight}" style="${color.style}" data-avatar-default="true" data-avatar-initial="${safeInitial}" data-avatar-color="${color.name}" role="img" aria-label="Avatar ${safeAlt}">${safeInitial}</div>
        `.trim();
    }

    return `<div class="flex ${baseClasses} text-white items-center justify-center select-none ${textSize} ${fontWeight}" style="${color.style}" data-avatar-default="true" data-avatar-initial="${safeInitial}" data-avatar-color="${color.name}" role="img" aria-label="Avatar ${safeAlt}">${safeInitial}</div>`;
}

function applyAvatarToElement(el, username, avatarUrl, options = {}) {
    if (!el) {
        return;
    }

    const fallback = options.fallback || 'U';
    const initial = getAvatarInitial(username, fallback);
    const color = getAvatarColor(username, fallback);

    el.setAttribute('data-avatar-initial', initial);
    el.setAttribute('data-avatar-color', color.name);

    if (avatarUrl) {
        el.style.background = '';
        el.innerHTML = `<img src="${escapeAvatarAttr(avatarUrl)}" alt="${escapeAvatarAttr(username || 'Pengguna')}" class="w-full h-full object-cover rounded-full" onerror="this.remove(); this.parentElement.style.background='linear-gradient(135deg, ${color.from}, ${color.to})'; this.parentElement.textContent='${escapeAvatarAttr(initial)}';">`;
        el.removeAttribute('data-avatar-default');
    } else {
        el.style.background = `linear-gradient(135deg, ${color.from}, ${color.to})`;
        el.textContent = initial;
        el.setAttribute('data-avatar-default', 'true');
    }
}

window.MarketTrustAvatar = {
    palette: MARKETTRUST_AVATAR_PALETTE,
    getInitial: getAvatarInitial,
    getColor: getAvatarColor,
    getStyle: (username, fallback = 'U') => getAvatarColor(username, fallback).style,
    renderHtml: renderAvatarHtml,
    applyToElement: applyAvatarToElement,
};

document.addEventListener('DOMContentLoaded', () => {
    initGlobalFormIdempotency();
});

/**
 * Mencegah submit berulang (double/spam click) pada semua form di aplikasi.
 */
function initGlobalFormIdempotency() {
    // Tangani submit form di seluruh dokumen
    document.addEventListener('submit', (e) => {
        const form = e.target;

        // Hanya proses elemen form HTML standar
        if (!(form instanceof HTMLFormElement)) {
            return;
        }

        // Jangan blokir jika form sengaja dikecualikan (misal form pencarian realtime)
        if (form.hasAttribute('data-allow-double-submit')) {
            return;
        }

        // Jangan kunci form jika validasi bawaan browser (HTML5 constraint validation) gagal
        if (typeof form.checkValidity === 'function' && !form.checkValidity()) {
            return;
        }

        // Jika form sudah dalam status 'submitting', batalkan submit kedua dan seterusnya
        if (form.dataset.submitting === 'true') {
            e.preventDefault();
            e.stopImmediatePropagation();
            return false;
        }

        // Tandai form sedang memproses pengiriman
        form.dataset.submitting = 'true';

        // Temukan seluruh tombol submit di dalam form
        const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

        submitButtons.forEach((btn) => {
            btn.dataset.originalHtml = btn.innerHTML;
            btn.disabled = true;
            btn.classList.add('opacity-60', 'cursor-not-allowed', 'pointer-events-none');

            // Tambahkan spinner mini jika berupa elemen button
            if (btn.tagName.toLowerCase() === 'button') {
                const spinnerSvg = `
                    <svg class="animate-spin -ml-1 mr-2 h-4 w-4 inline-block text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                    </svg>
                `;
                btn.innerHTML = spinnerSvg + '<span>Memproses...</span>';
            }
        });

        // Safety timeout (10 detik): jika request gagal di client atau tidak navigasi, pulihkan tombol
        setTimeout(() => {
            resetFormSubmitting(form);
        }, 10000);
    }, true);

    // Pulihkan status tombol jika user kembali via tombol Back browser (BFCache pageshow)
    window.addEventListener('pageshow', (event) => {
        document.querySelectorAll('form[data-submitting="true"]').forEach((form) => {
            resetFormSubmitting(form);
        });
    });
}

/**
 * Pulihkan status tombol dan atribut form ke kondisi semula.
 */
function resetFormSubmitting(form) {
    if (!form || form.dataset.submitting !== 'true') {
        return;
    }

    form.dataset.submitting = 'false';
    const submitButtons = form.querySelectorAll('button[type="submit"], input[type="submit"]');

    submitButtons.forEach((btn) => {
        btn.disabled = false;
        btn.classList.remove('opacity-60', 'cursor-not-allowed', 'pointer-events-none');
        if (btn.dataset.originalHtml) {
            btn.innerHTML = btn.dataset.originalHtml;
        }
    });
}
