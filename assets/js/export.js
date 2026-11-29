/* Export Excel (.xlsx via SheetJS) dan PDF (jsPDF + AutoTable) dari endpoint export.php */
(function () {
  async function load(src) {
    const res = await fetch(src + (src.includes('?') ? '&' : '?') + 'format=json', { credentials: 'same-origin' });
    if (!res.ok) throw new Error('Gagal mengambil data (' + res.status + ')');
    return res.json();
  }

  function toExcel(d) {
    if (!window.XLSX) throw new Error('Library Excel belum termuat. Periksa koneksi internet.');
    const aoa = [[d.title], [d.subtitle + ' — ' + d.scope], [d.company], [], d.columns, ...d.rows, [], ['Dicetak: ' + d.generated]];
    const ws = XLSX.utils.aoa_to_sheet(aoa);
    ws['!cols'] = d.columns.map((c, i) => ({ wch: Math.max(c.length + 2, ...d.rows.map(r => String(r[i] ?? '').length + 2).slice(0, 500), 6) }));
    ws['!merges'] = [0, 1, 2].map(r => ({ s: { r, c: 0 }, e: { r, c: d.columns.length - 1 } }));
    const wb = XLSX.utils.book_new();
    XLSX.utils.book_append_sheet(wb, ws, 'Data');
    XLSX.writeFile(wb, d.filename + '.xlsx');
  }

  function toPdf(d) {
    if (!window.jspdf) throw new Error('Library PDF belum termuat. Periksa koneksi internet.');
    const { jsPDF } = window.jspdf;
    const doc = new jsPDF({ orientation: 'landscape', unit: 'pt', format: 'a4' });
    const w = doc.internal.pageSize.getWidth();
    doc.setFillColor(16, 42, 58);
    doc.rect(0, 0, w, 64, 'F');
    doc.setTextColor(255); doc.setFont('helvetica', 'bold'); doc.setFontSize(15);
    doc.text(d.title, 32, 30);
    doc.setFont('helvetica', 'normal'); doc.setFontSize(9.5);
    doc.text(d.company + '  ·  ' + d.subtitle + '  ·  ' + d.scope, 32, 48);
    doc.autoTable({
      head: [d.columns], body: d.rows, startY: 80, margin: { left: 32, right: 32 },
      styles: { font: 'helvetica', fontSize: 8, cellPadding: 4, lineColor: [227, 232, 239], lineWidth: 0.5 },
      headStyles: { fillColor: [14, 124, 102], textColor: 255, fontStyle: 'bold' },
      alternateRowStyles: { fillColor: [247, 249, 251] },
      didParseCell: data => {
        if (data.section !== 'body') return;
        const colors = { Hadir: [18, 146, 95], Terlambat: [183, 121, 31], Izin: [37, 99, 168], Sakit: [124, 77, 190], Alpha: [194, 65, 58] };
        if (colors[data.cell.raw]) { data.cell.styles.textColor = colors[data.cell.raw]; data.cell.styles.fontStyle = 'bold'; }
      },
      didDrawPage: () => {
        const h = doc.internal.pageSize.getHeight();
        doc.setFontSize(8); doc.setTextColor(120);
        doc.text('Dicetak ' + d.generated, 32, h - 18);
        doc.text('Halaman ' + doc.internal.getNumberOfPages(), w - 32, h - 18, { align: 'right' });
      }
    });
    doc.save(d.filename + '.pdf');
  }

  document.addEventListener('click', async ev => {
    const btn = ev.target.closest('[data-export]');
    if (!btn) return;
    const original = btn.innerHTML;
    btn.disabled = true;
    btn.innerHTML = '<span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan…';
    try {
      const d = await load(btn.dataset.src);
      if (!d.rows.length) {
        Swal.fire({ icon: 'info', title: 'Tidak ada data', text: 'Tidak ada data untuk diekspor dengan filter ini.' });
      } else if (btn.dataset.export === 'excel') {
        toExcel(d);
      } else {
        toPdf(d);
      }
    } catch (e) {
      Swal.fire({ icon: 'error', title: 'Export gagal', text: e.message + ' Anda dapat memakai unduhan CSV sebagai alternatif.' });
    } finally {
      btn.disabled = false;
      btn.innerHTML = original;
    }
  });
})();
