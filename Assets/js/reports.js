// Manage reports.
// Reports page: simple tables, required-action medicines, and dashboard filters.

function getReportFilter() {
    const params = new URLSearchParams(window.location.search);

    return {
        filter: params.get('filter') || 'Week',
        start_date: params.get('start_date') || '',
        end_date: params.get('end_date') || ''
    };
}

// Get bhw report month.
function getBhwReportMonth() {
    const monthInput = document.getElementById('bhw-report-month');

    if (monthInput && monthInput.value) {
        return monthInput.value;
    }

    const currentDate = new Date();
    return `${currentDate.getFullYear()}-${String(currentDate.getMonth() + 1).padStart(2, '0')}`;
}

// Build url.
function buildUrl(path) {
    const filter = getReportFilter();
    const url = new URL(path, window.location.origin);

    url.searchParams.set('filter', filter.filter);

    if (filter.filter === 'Custom') {
        url.searchParams.set('start_date', filter.start_date);
        url.searchParams.set('end_date', filter.end_date);
    }

    return url.toString();
}

// Escape text before adding it to the page.
function escapeHtml(value) {
    return String(value ?? '')
        .replaceAll('&', '&amp;')
        .replaceAll('<', '&lt;')
        .replaceAll('>', '&gt;')
        .replaceAll('"', '&quot;')
        .replaceAll("'", '&#039;');
}

// Format number.
function formatNumber(value) {
    const number = Number(value);
    if (!Number.isFinite(number)) return '0';
    return number.toLocaleString('en-US');
}

// Format consultation date.
function formatConsultationDate(value) {
    if (!value) return '';

    const date = new Date(`${value}T00:00:00`);
    if (Number.isNaN(date.getTime())) return String(value);

    return date.toLocaleDateString('en-US', {
        month: 'long',
        day: 'numeric',
        year: 'numeric'
    });
}

// Format expiration date.
function formatExpirationDate(value) {
    if (!value) return '';

    const parts = String(value).split('-');

    if (parts.length >= 2) {
        const year = Number(parts[0]);
        const month = Number(parts[1]);

        if (Number.isInteger(year) && Number.isInteger(month) && month >= 1 && month <= 12) {
            return new Date(year, month - 1, 1).toLocaleDateString('en-US', {
                month: 'long',
                year: 'numeric'
            });
        }
    }

    return String(value);
}

// Required Action table

let reportMedicineData = [];
let reportMedicineCurrentPage = 1;
const reportMedicinePageSize = 10;

// Get status class.
function getStatusClass(status) {
    switch (String(status ?? '').trim()) {
        case 'In Stock':
            return 'status status-in-stock';
        case 'Low Stock':
            return 'status status-low-stock';
        case 'Expired':
            return 'status status-expired';
        case 'Out of Stock':
            return 'status status-out-stock';
        case 'Inactive':
            return 'status';
        default:
            return 'status';
    }
}

// Render report medicine table.
function renderReportMedicineTable() {
    const tableBody = document.getElementById('medicineTable');
    const pagination = document.getElementById('report-pagination');
    const showingText = document.getElementById('report-showing-text');

    if (!tableBody) return;

    const totalItems = reportMedicineData.length;
    const totalPages = Math.max(1, Math.ceil(totalItems / reportMedicinePageSize));

    if (reportMedicineCurrentPage > totalPages) {
        reportMedicineCurrentPage = totalPages;
    }

    tableBody.innerHTML = '';

    if (totalItems === 0) {
        tableBody.innerHTML = `
            <tr>
                <td colspan="6" style="text-align:center;">
                    No low-stock, out-of-stock, or expired medicines found.
                </td>
            </tr>
        `;

        if (showingText) {
            showingText.textContent = 'Showing 0 to 0 of 0 medicines';
        }

        if (pagination) pagination.innerHTML = '';
        return;
    }

    const startIndex = (reportMedicineCurrentPage - 1) * reportMedicinePageSize;
    const endIndex = Math.min(startIndex + reportMedicinePageSize, totalItems);
    const pageItems = reportMedicineData.slice(startIndex, endIndex);

    pageItems.forEach(medicine => {
        const status = String(medicine.status ?? '');
        const statusClass = getStatusClass(status);

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>${escapeHtml(medicine.medicine ?? '')}</td>
            <td>${escapeHtml(medicine.category ?? '')}</td>
            <td class="number-cell">${formatNumber(medicine.stock)}</td>
            <td class="number-cell">${formatNumber(medicine.reorder_level)}</td>
            <td>${escapeHtml(formatExpirationDate(medicine.expiration))}</td>
            <td>
                <span class="${statusClass}">${escapeHtml(status)}</span>
            </td>
        `;

        tableBody.appendChild(row);
    });

    if (showingText) {
        showingText.textContent = `Showing ${startIndex + 1} to ${endIndex} of ${totalItems} medicines`;
    }

    renderReportMedicinePagination(totalPages);
}

// Render report medicine pagination.
function renderReportMedicinePagination(totalPages) {
    const pagination = document.getElementById('report-pagination');

    if (!pagination) return;

    pagination.innerHTML = '';

    if (totalPages <= 1) return;

    // Create button.
    const createButton = (label, page, disabled = false, active = false) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'report-page-btn' + (active ? ' active' : '');
        button.textContent = label;
        button.disabled = disabled;

        if (!disabled && !active) {
            button.addEventListener('click', () => {
                reportMedicineCurrentPage = page;
                renderReportMedicineTable();
            });
        }

        return button;
    };

    pagination.appendChild(
        createButton('‹', reportMedicineCurrentPage - 1, reportMedicineCurrentPage === 1)
    );

    for (let page = 1; page <= totalPages; page++) {
        if (
            totalPages > 7 &&
            page !== 1 &&
            page !== totalPages &&
            Math.abs(page - reportMedicineCurrentPage) > 2
        ) {
            if (page === 2 || page === totalPages - 1) {
                const dots = document.createElement('span');
                dots.className = 'report-page-dots';
                dots.textContent = '…';
                pagination.appendChild(dots);
            }
            continue;
        }

        pagination.appendChild(
            createButton(
                String(page),
                page,
                false,
                page === reportMedicineCurrentPage
            )
        );
    }

    pagination.appendChild(
        createButton('›', reportMedicineCurrentPage + 1, reportMedicineCurrentPage === totalPages)
    );
}

// Load medicines.
async function loadMedicines() {
    const tableBody = document.getElementById('medicineTable');

    if (!tableBody) return;

    try {
        const response = await fetch('/iBHIMS/Api/reports-table.php', {
            cache: 'no-store'
        });

        if (!response.ok) {
            throw new Error(`HTTP Error: ${response.status}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to load medicine data.');
        }

        reportMedicineData = Array.isArray(result.data) ? result.data : [];
        reportMedicineCurrentPage = 1;

        renderReportMedicineTable();
    } catch (error) {
        console.error('Error loading medicines:', error);

        reportMedicineData = [];

        tableBody.innerHTML = `
            <tr>
                <td colspan="6" style="text-align:center;">
                    Unable to load medicine data.
                </td>
            </tr>
        `;

        const showingText = document.getElementById('report-showing-text');
        if (showingText) {
            showingText.textContent = 'Showing 0 to 0 of 0 medicines';
        }

        const pagination = document.getElementById('report-pagination');
        if (pagination) pagination.innerHTML = '';
    }
}

// Summary/report tables

// Load report tables.
async function loadReportTables() {
    try {
        const response = await fetch(buildUrl('/iBHIMS/Api/report-summary.php'), {
            cache: 'no-store'
        });

        if (!response.ok) throw new Error('Failed to load report data.');

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to load report data.');
        }

        const consultationBody = document.getElementById('consultationReportTable');
        if (consultationBody) {
            consultationBody.innerHTML = result.consultations.length
                ? result.consultations.map(row =>
                    `<tr><td>${escapeHtml(formatConsultationDate(row.period))}</td><td class="number-cell">${formatNumber(row.total)}</td></tr>`
                ).join('')
                : '<tr><td colspan="2">No consultation records found for this period.</td></tr>';
        }

        const diagnosisBody = document.getElementById('diagnosisReportTable');
        if (diagnosisBody) {
            diagnosisBody.innerHTML = result.diagnoses.length
                ? result.diagnoses.map(row =>
                    `<tr><td>${escapeHtml(row.diagnosis || 'Unspecified')}</td><td class="number-cell">${formatNumber(row.total)}</td></tr>`
                ).join('')
                : '<tr><td colspan="2">No diagnosis records found for this period.</td></tr>';
        }

        const categoryBody = document.getElementById('inventoryCategoryReportTable');
        if (categoryBody) {
            categoryBody.innerHTML = result.categories.length
                ? result.categories.map(row =>
                    `<tr><td>${escapeHtml(row.category)}</td><td class="number-cell">${formatNumber(row.medicine_count)}</td><td class="number-cell">${formatNumber(row.total_stock)}</td></tr>`
                ).join('')
                : '<tr><td colspan="3">No medicine records found.</td></tr>';
        }

        const statusBody = document.getElementById('stockStatusReportTable');
        if (statusBody) {
            statusBody.innerHTML = result.statuses.length
                ? result.statuses.map(row => {
                    const statusClass = getStatusClass(row.status);
                    return `<tr><td><span class="${statusClass}">${escapeHtml(row.status)}</span></td><td class="number-cell">${formatNumber(row.total)}</td></tr>`;
                }).join('')
                : '<tr><td colspan="2">No medicine records found.</td></tr>';
        }


    } catch (error) {
        ['consultationReportTable', 'diagnosisReportTable', 'inventoryCategoryReportTable', 'stockStatusReportTable']
            .forEach(id => {
                const body = document.getElementById(id);
                if (body) {
                    body.innerHTML = `<tr><td colspan="3">${escapeHtml(error.message)}</td></tr>`;
                }
            });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    const filter = document.getElementById('report-period');
    const customRange = document.getElementById('custom-date-range');

    // Toggle custom range.
    function toggleCustomRange() {
        if (!filter || !customRange) return;
        customRange.style.display = filter.value === 'Custom' ? 'flex' : 'none';
    }

    filter?.addEventListener('change', toggleCustomRange);
    toggleCustomRange();

    loadReportTables();
    loadMedicines();
});
