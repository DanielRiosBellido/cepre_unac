<style>
.carnet-stage {
    display: flex;
    justify-content: center;
    padding: 8px 0 24px;
}

.carnets-lote-grid {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 6mm;
    padding: 8px 0 24px;
}

.carnet-par {
    display: flex;
    flex-wrap: wrap;
    justify-content: center;
    gap: 5mm;
    break-inside: avoid;
    page-break-inside: avoid;
}

.carnet-par-lote {
    padding: 2.5mm;
    border: 1px dashed #94A3B8;
    border-radius: 3mm;
    background: rgba(255, 255, 255, 0.7);
}

/* Tarjeta CR80 Vertical exacta: 54mm x 85.6mm */
.cr80-card {
    width: 54mm;
    height: 85.6mm;
    background: #FFFFFF;
    border-radius: 3.18mm;
    border: 0.35mm solid rgba(15, 23, 42, 0.16);
    box-shadow: 0 2px 12px rgba(15, 23, 42, 0.08);
    overflow: hidden;
    display: flex;
    flex-direction: column;
    box-sizing: border-box;
    position: relative;
    color: #1D1D1F;
    font-family: -apple-system, BlinkMacSystemFont, "Inter", "Segoe UI", Roboto, Arial, sans-serif;
    -webkit-print-color-adjust: exact;
    print-color-adjust: exact;
}

.cr80-cutline {
    outline: 0.25mm dashed #9CA3AF;
    outline-offset: 0.8mm;
}

/* ANVERSO */
.cr80-header {
    background: linear-gradient(135deg, #0071E3 0%, #004C9E 100%);
    color: #FFFFFF;
    padding: 2.4mm 2.8mm;
    display: flex;
    align-items: center;
    gap: 2mm;
}

.cr80-logo {
    width: 7.5mm;
    height: 7.5mm;
    border-radius: 1.6mm;
    background: #FFFFFF;
    padding: 0.5mm;
    object-fit: contain;
    flex-shrink: 0;
}

.cr80-header-txt {
    min-width: 0;
    line-height: 1.1;
}

.cr80-uni {
    font-size: 4.5pt;
    font-weight: 600;
    letter-spacing: 0.04em;
    opacity: 0.92;
}

.cr80-brand {
    font-size: 9pt;
    font-weight: 800;
    letter-spacing: 0.02em;
}

.cr80-ciclo-bar {
    background: #EBF4FF;
    color: #004C9E;
    text-align: center;
    font-size: 5.8pt;
    font-weight: 700;
    padding: 1mm 2mm;
    border-bottom: 0.25mm solid rgba(0, 113, 227, 0.18);
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.cr80-body {
    flex: 1 1 auto;
    padding: 2.2mm 2.8mm 1.2mm;
    display: flex;
    flex-direction: column;
    align-items: center;
    gap: 1.4mm;
}

.cr80-foto-box {
    width: 21mm;
    height: 28mm;
    border-radius: 2mm;
    overflow: hidden;
    border: 0.35mm solid rgba(15, 23, 42, 0.18);
    background: #F2F2F7;
    display: flex;
    align-items: center;
    justify-content: center;
}

.cr80-foto-box img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.cr80-foto-vacia {
    border-style: dashed;
    color: #6E6E73;
    font-size: 5.6pt;
    font-weight: 700;
    text-align: center;
    line-height: 1.25;
}

.cr80-identidad {
    width: 100%;
    text-align: center;
    line-height: 1.15;
}

.cr80-apellidos {
    font-size: 6.8pt;
    font-weight: 800;
    color: #1D1D1F;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.cr80-nombres {
    font-size: 6.2pt;
    font-weight: 600;
    color: #3A3A3C;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
    margin-bottom: 0.9mm;
}

.cr80-codigo {
    display: inline-block;
    background: #1D1D1F;
    color: #FFFFFF;
    font-size: 7.4pt;
    font-weight: 800;
    letter-spacing: 0.06em;
    padding: 0.6mm 2.4mm;
    border-radius: 1.4mm;
    margin-bottom: 0.6mm;
}

.cr80-doc {
    font-size: 5.4pt;
    color: #6E6E73;
    font-weight: 600;
}

.cr80-meta-grid {
    width: 100%;
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 1mm 1.6mm;
    padding-top: 1.2mm;
    border-top: 0.25mm solid rgba(15, 23, 42, 0.10);
    font-size: 5pt;
    line-height: 1.15;
}

.cr80-meta-grid span {
    display: block;
    color: #6E6E73;
    text-transform: uppercase;
    font-size: 4.3pt;
    font-weight: 700;
}

.cr80-meta-grid strong {
    display: block;
    color: #1D1D1F;
    font-weight: 700;
    white-space: nowrap;
    overflow: hidden;
    text-overflow: ellipsis;
}

.cr80-barcode-wrap {
    padding: 1mm 2.6mm 2mm;
    background: #FFFFFF;
    text-align: center;
}

.cr80-barcode-svg {
    width: 100%;
    height: 8.5mm;
    display: flex;
    align-items: center;
    justify-content: center;
}

.cr80-barcode-svg svg {
    width: 100%;
    height: 100%;
    max-height: 8.5mm;
    display: block;
}

/* REVERSO */
.cr80-back-header {
    background: #1D1D1F;
    color: #FFFFFF;
    padding: 2mm 2.8mm;
    display: flex;
    align-items: center;
    gap: 1.8mm;
    font-size: 5.4pt;
    font-weight: 700;
    letter-spacing: 0.04em;
}

.cr80-logo-sm {
    width: 5mm;
    height: 5mm;
    border-radius: 1mm;
    background: #FFFFFF;
    padding: 0.3mm;
    object-fit: contain;
    flex-shrink: 0;
}

.cr80-back-body {
    flex: 1 1 auto;
    padding: 3mm 3.2mm 2.6mm;
    display: flex;
    flex-direction: column;
    justify-content: space-between;
}

.cr80-section-title {
    font-size: 5.2pt;
    font-weight: 800;
    color: #0071E3;
    letter-spacing: 0.04em;
    margin-bottom: 1mm;
}

.cr80-normas {
    margin: 0 0 2.4mm;
    padding-left: 3.2mm;
    font-size: 5.4pt;
    line-height: 1.35;
    color: #3A3A3C;
}

.cr80-normas li {
    margin-bottom: 1.2mm;
}

.cr80-emergencia {
    background: #F5F5F7;
    border: 0.25mm solid rgba(15, 23, 42, 0.10);
    border-radius: 1.8mm;
    padding: 2mm 2.4mm;
    margin-bottom: 2mm;
}

.cr80-em-nombre {
    font-size: 5.8pt;
    font-weight: 700;
    color: #1D1D1F;
    line-height: 1.2;
    margin-bottom: 0.6mm;
}

.cr80-em-tel {
    font-size: 5.4pt;
    color: #3A3A3C;
}

.cr80-back-footer {
    border-top: 0.25mm solid rgba(15, 23, 42, 0.12);
    padding-top: 1.8mm;
    text-align: center;
    line-height: 1.3;
}

.cr80-emision {
    font-size: 5.2pt;
    font-weight: 700;
    color: #1D1D1F;
}

.cr80-dir {
    font-size: 4.9pt;
    color: #6E6E73;
}

@media print {
    @page {
        size: A4 portrait;
        margin: 8mm;
    }
    html, body {
        background: #FFFFFF !important;
        margin: 0 !important;
        padding: 0 !important;
        -webkit-print-color-adjust: exact !important;
        print-color-adjust: exact !important;
    }
    .no-print {
        display: none !important;
    }
    .container {
        max-width: 100% !important;
        padding: 0 !important;
        margin: 0 !important;
    }
    .carnet-stage {
        padding: 0 !important;
        justify-content: flex-start !important;
    }
    .carnets-lote-grid {
        display: grid !important;
        grid-template-columns: repeat(auto-fill, minmax(116mm, 1fr)) !important;
        gap: 4mm !important;
        padding: 0 !important;
        justify-items: center;
    }
    .carnet-par {
        flex-wrap: nowrap !important;
        gap: 3mm !important;
        break-inside: avoid !important;
        page-break-inside: avoid !important;
    }
    .cr80-card {
        width: 54mm !important;
        height: 85.6mm !important;
        box-shadow: none !important;
    }
}
</style>
