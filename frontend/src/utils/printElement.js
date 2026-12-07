/**
 * Cetak SATU elemen DOM lewat iframe tersembunyi.
 *
 * Mencetak dari halaman utama (mis. `body * { visibility: hidden }`) menyisakan tinggi
 * layout aplikasi sehingga hasil cetak/PDF berisi halaman kosong. Iframe hanya memuat
 * elemen target + stylesheet halaman, sehingga jumlah halaman mengikuti isi elemen.
 *
 * @param {HTMLElement} element        Elemen yang dicetak.
 * @param {object}      options
 * @param {string}      options.title          Judul dokumen (nama file default saat "Simpan ke PDF").
 * @param {number}      options.pageWidthMm    Lebar kertas (mm).
 * @param {number}      options.pageHeightMm   Tinggi kertas (mm).
 * @param {number}      options.contentWidthPx Lebar desain elemen (px) sebelum diskalakan ke kertas.
 * @returns {Promise<void>}
 */
export function printElement(element, { title = 'Cetak', pageWidthMm = 100, pageHeightMm = 150, contentWidthPx = 520 } = {}) {
  return new Promise((resolve, reject) => {
    if (!element) {
      reject(new Error('Elemen cetak tidak ditemukan.'));
      return;
    }

    const styles = Array.from(document.querySelectorAll('link[rel="stylesheet"], style'))
      .map((node) => node.outerHTML)
      .join('\n');

    // 1mm = 96/25.4 px. Skala memuat lebar desain ke lebar kertas dikurangi margin 3mm kiri-kanan.
    const marginMm = 3;
    const printableWidthPx = ((pageWidthMm - marginMm * 2) * 96) / 25.4;
    const zoom = Math.min(1, printableWidthPx / contentWidthPx);

    const html = `<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8" />
<title>${String(title).replace(/[<>&]/g, '')}</title>
${styles}
<style>
  @page { size: ${pageWidthMm}mm ${pageHeightMm}mm; margin: ${marginMm}mm; }
  html, body { margin: 0; padding: 0; background: #fff; }
  body { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
  #print-root { width: ${contentWidthPx}px; zoom: ${zoom}; page-break-inside: avoid; break-inside: avoid; }
  .print\\:hidden { display: none !important; }
</style>
</head>
<body><div id="print-root">${element.outerHTML}</div></body>
</html>`;

    const iframe = document.createElement('iframe');
    iframe.setAttribute('aria-hidden', 'true');
    iframe.style.cssText = 'position:fixed;right:0;bottom:0;width:0;height:0;border:0;visibility:hidden;';

    const cleanup = () => {
      setTimeout(() => iframe.remove(), 1000);
    };

    iframe.onload = async () => {
      try {
        const win = iframe.contentWindow;
        if (win.document.fonts?.ready) {
          await win.document.fonts.ready;
        }
        win.focus();
        win.onafterprint = cleanup;
        win.print();
        resolve();
      } catch (error) {
        cleanup();
        reject(error);
      }
    };

    iframe.srcdoc = html;
    document.body.appendChild(iframe);
  });
}
