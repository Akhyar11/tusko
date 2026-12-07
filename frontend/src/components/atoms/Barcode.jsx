import React, { useEffect, useRef } from 'react';
import JsBarcode from 'jsbarcode';

/**
 * Barcode Code128 asli (dapat dipindai) dari sebuah nilai, dirender sebagai SVG.
 * SVG diisi langsung ke DOM sehingga ikut tercetak saat elemen induknya dicetak.
 */
export default function Barcode({ value = '', height = 56, className = '' }) {
  const svgRef = useRef(null);

  useEffect(() => {
    const svg = svgRef.current;
    if (!svg) return;

    if (!value) {
      svg.innerHTML = '';
      return;
    }

    try {
      JsBarcode(svg, String(value), {
        format: 'CODE128',
        displayValue: false,
        margin: 0,
        height,
        width: 2,
        lineColor: '#000000',
        background: 'transparent',
      });
      // Skalakan ke lebar wadah tanpa mengubah rasio modul (tetap terbaca scanner).
      svg.setAttribute('preserveAspectRatio', 'none');
      svg.style.width = '100%';
      svg.style.height = `${height}px`;
    } catch {
      svg.innerHTML = '';
    }
  }, [value, height]);

  return <svg ref={svgRef} className={className} role="img" aria-label={`Barcode ${value}`} />;
}
