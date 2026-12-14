/**
 * MarketTrust Global Frontend Application Entry
 *
 * Proteksi idempotensi dan pencegahan submit duplikat ditangani sepenuhnya di backend.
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
