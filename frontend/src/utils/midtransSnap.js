/**
 * Midtrans Snap murni: muat snap.js lalu buka popup pembayaran dengan token.
 * Kanal pembayaran dipilih pembeli di popup Midtrans (tidak ada UI kanal buatan sendiri).
 */

const SCRIPT_ID = 'midtrans-snap-js';

export function loadSnapScript(snapJsUrl, clientKey) {
  return new Promise((resolve, reject) => {
    if (!snapJsUrl || !clientKey) {
      reject(new Error('Konfigurasi Midtrans Snap belum lengkap.'));
      return;
    }

    if (typeof window !== 'undefined' && window.snap) {
      resolve(window.snap);
      return;
    }

    const existing = document.getElementById(SCRIPT_ID);
    if (existing) existing.remove();

    const script = document.createElement('script');
    script.id = SCRIPT_ID;
    script.src = snapJsUrl;
    script.async = true;
    script.setAttribute('data-client-key', clientKey);
    script.onload = () => (window.snap ? resolve(window.snap) : reject(new Error('Snap.js gagal dimuat.')));
    script.onerror = () => reject(new Error('Gagal memuat Midtrans Snap. Periksa koneksi internet.'));
    document.body.appendChild(script);
  });
}

/**
 * Buka popup Snap. Callback: onSuccess, onPending, onError, onClose (popup ditutup tanpa selesai).
 */
export async function payWithSnap({ token, snapJsUrl, clientKey, onSuccess, onPending, onError, onClose }) {
  const snap = await loadSnapScript(snapJsUrl, clientKey);
  snap.pay(token, {
    onSuccess: (result) => onSuccess?.(result),
    onPending: (result) => onPending?.(result),
    onError: (result) => onError?.(result),
    onClose: () => onClose?.(),
  });
}
