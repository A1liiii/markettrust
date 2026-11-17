/**
 * MarketTrust Global Frontend Application Logic
 */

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
