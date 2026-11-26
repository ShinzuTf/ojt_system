/**
 * Global PDF Export Utility for PHILCST CCS OJT System
 * Converts specified DOM container or table into a downloadable PDF file.
 */
window.downloadPDF = function(elementOrSelector, filename = 'document.pdf', title = 'OJT System Document', orientation = 'portrait') {
    const target = typeof elementOrSelector === 'string'
        ? (document.querySelector(elementOrSelector) || document.getElementById(elementOrSelector))
        : elementOrSelector;

    if (!target) {
        alert('Table or content to export was not found.');
        return;
    }

    const doExport = () => {
        // Clone element so original view is untouched
        const clone = target.cloneNode(true);

        // Remove buttons, modals, pagination, search forms, and no-print elements
        clone.querySelectorAll('.no-print, button, .btn, .modal, form, input, select, .pagination, .table-action-btn, [data-bs-toggle]').forEach(el => el.remove());

        // Create wrapper for styled PDF rendering
        const wrapper = document.createElement('div');
        wrapper.style.padding = '20px';
        wrapper.style.fontFamily = 'Arial, sans-serif';
        wrapper.style.color = '#1f2937';
        wrapper.style.backgroundColor = '#ffffff';

        const cleanTitle = title || filename.replace(/\.pdf$/i, '').replace(/_/g, ' ');

        // Add Official PHILCST Letterhead Header (from PrintFormat/Ojt-System.docx)
        const header = document.createElement('div');
        header.style.textAlign = 'center';
        header.style.marginBottom = '14px';
        header.style.borderBottom = '1.5px solid #4c1d95';
        header.style.paddingBottom = '8px';

        const headerImgHtml = window.PHILCST_PRINT_HEADER_IMG
            ? `<img src="${window.PHILCST_PRINT_HEADER_IMG}" style="width:100%; height:auto; object-fit:contain; display:block; margin-bottom:8px;" alt="PHILCST Header">`
            : `<h2 style="margin:0; color:#4c1d95; font-size:20px; font-weight:bold;">PHILIPPINE COLLEGE OF SCIENCE AND TECHNOLOGY</h2>`;

        header.innerHTML = `
            ${headerImgHtml}
            <h4 style="margin:4px 0 0; color:#1e293b; font-size:14px; font-weight:800; text-transform:uppercase; letter-spacing:0.4px;">${cleanTitle}</h4>
            <p style="margin:2px 0 0; color:#64748b; font-size:10.5px;">Generated on: ${new Date().toLocaleString()}</p>
        `;
        wrapper.appendChild(header);

        // Make table styles look pristine for PDF
        clone.querySelectorAll('table').forEach(tbl => {
            tbl.style.width = '100%';
            tbl.style.borderCollapse = 'collapse';
            tbl.style.marginTop = '10px';
            tbl.style.fontSize = '11px';
        });
        clone.querySelectorAll('th').forEach(th => {
            th.style.backgroundColor = '#4c1d95';
            th.style.color = '#ffffff';
            th.style.padding = '7px 9px';
            th.style.textAlign = 'left';
        });
        clone.querySelectorAll('td').forEach(td => {
            td.style.padding = '7px 9px';
            td.style.borderBottom = '1px solid #e5e7eb';
        });

        wrapper.appendChild(clone);

        // Add Official PHILCST Letterhead Footer (from PrintFormat/Ojt-System.docx)
        const footer = document.createElement('div');
        footer.style.textAlign = 'center';
        footer.style.marginTop = '20px';
        footer.style.paddingTop = '8px';
        if (window.PHILCST_PRINT_FOOTER_IMG) {
            footer.innerHTML = `<img src="${window.PHILCST_PRINT_FOOTER_IMG}" style="width:100%; height:auto; object-fit:contain; display:block;" alt="PHILCST Footer">`;
        } else {
            footer.style.borderTop = '1px solid #e5e7eb';
            footer.style.color = '#9ca3af';
            footer.style.fontSize = '11px';
            footer.innerHTML = `PHILCST CCS OJT Management System — A Tradition of Excellence Continues`;
        }
        wrapper.appendChild(footer);

        const safeFilename = filename.endsWith('.pdf') ? filename : filename + '.pdf';

        const options = {
            margin:       [0.4, 0.4, 0.4, 0.4],
            filename:     safeFilename,
            image:        { type: 'jpeg', quality: 0.98 },
            html2canvas:  { scale: 2, useCORS: true, logging: false },
            jsPDF:        { unit: 'in', format: 'letter', orientation: orientation }
        };

        html2pdf().set(options).from(wrapper).save();
    };

    if (typeof html2pdf === 'undefined') {
        const script = document.createElement('script');
        script.src = 'https://cdnjs.cloudflare.com/ajax/libs/html2pdf.js/0.10.1/html2pdf.bundle.min.js';
        script.onload = doExport;
        script.onerror = () => {
            alert('Unable to load PDF generator library. Falling back to browser print.');
            window.print();
        };
        document.head.appendChild(script);
    } else {
        doExport();
    }
};
