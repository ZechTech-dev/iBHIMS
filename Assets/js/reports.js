// Reports

// Charts

let weekly_consultations_chart = null;
let diagnosis_chart = null;
let inventory_category_chart = null;
let medicine_stock_status_chart = null;

// Report filter

// get report filter
function getReportFilter() {

    const params = new URLSearchParams(
        window.location.search
    );

    return {
        filter: params.get('filter') || 'Week',
        start_date: params.get('start_date') || '',
        end_date: params.get('end_date') || '',
        category_id: params.get('category_id') || ''
    };
}


// build report api url
function buildReportApiUrl(api_file) {

    const report = getReportFilter();

    const url = new URL(
        '/iBHIMS/Api/' + api_file,
        window.location.origin
    );

    url.searchParams.set(
        'filter',
        report.filter
    );

    if (report.filter === 'Custom') {

        url.searchParams.set(
            'start_date',
            report.start_date
        );

        url.searchParams.set(
            'end_date',
            report.end_date
        );

    }

    if (report.category_id !== '') {
        url.searchParams.set(
            'category_id',
            report.category_id
        );
    }

    return url.toString();
}

// show chart empty state
function showChartEmptyState(container, message) {
    if (!container) return;

    container.innerHTML = '';

    const empty = document.createElement('div');
    empty.className = 'chart-empty';
    empty.textContent = message;

    container.appendChild(empty);
}

// restore chart canvas
function restoreChartCanvas(container, canvas_id) {
    if (!container) return null;

    container.innerHTML = '';

    const canvas = document.createElement('canvas');
    canvas.id = canvas_id;

    container.appendChild(canvas);

    return canvas;
}

const non_interactive_legend = {

    display: true,


    onClick: function () {
    },

    
    onHover: function () {
    },

    
    onLeave: function () {
    }

};


// load weekly consultations chart
async function loadWeeklyConsultationsChart() {

    try {

        const api_url = buildReportApiUrl(
            'charts/consultation-chart.php'
        );

        const response = await fetch(api_url);

        if (!response.ok) {

            throw new Error(
                `HTTP Error: ${response.status}`
            );

        }

        const result = await response.json();

        if (!result.success) {

            throw new Error(
                result.message ||
                'Failed to load consultation data.'
            );

        }

        const filter = result.filter;

        let labels = [];

        let totals = [];

        if (filter === 'Week') {

            const weekdays = [

                'Monday',
                'Tuesday',
                'Wednesday',
                'Thursday',
                'Friday'

            ];

            const daily_totals = {

                Monday: 0,

                Tuesday: 0,

                Wednesday: 0,

                Thursday: 0,

                Friday: 0

            };

            
            result.data.forEach(item => {

                const date = new Date(
                    item.consultation_period +
                    'T00:00:00'
                );

                const day =
                    date.toLocaleDateString(
                        'en-US',
                        {
                            weekday: 'long'
                        }
                    );

                if (
                    Object.prototype.hasOwnProperty.call(
                        daily_totals,
                        day
                    )
                ) {

                    daily_totals[day] =
                        Number(item.total);

                }

            });

            labels = weekdays;

            totals = weekdays.map(
                
                day => daily_totals[day]
            );

        }

        else if (filter === 'Month') {

            
            result.data.forEach(item => {

                const date = new Date(
                    item.consultation_period +
                    'T00:00:00'
                );

                labels.push(
                    date.toLocaleDateString(
                        'en-US',
                        {
                            month: 'short',
                            day: 'numeric'
                        }
                    )
                );

                totals.push(
                    Number(item.total)
                );

            });

        }

       else if (filter === 'Year') {

    const month_names = [
        'January',
        'February',
        'March',
        'April',
        'May',
        'June',
        'July',
        'August',
        'September',
        'October',
        'November',
        'December'
    ];

    
    result.data.forEach(item => {

        let month_number = Number(
            item.consultation_month
        );

        if (
            !Number.isInteger(month_number) ||
            month_number < 1 ||
            month_number > 12
        ) {

            const month_value =
                String(
                    item.consultation_month ?? ''
                ).trim();

            const match =
                month_value.match(
                    /(?:^|-)(\d{1,2})(?:-|$)/
                );

            if (match) {

                month_number =
                    Number(match[1]);

            }

        }

        if (
            !Number.isInteger(month_number) ||
            month_number < 1 ||
            month_number > 12
        ) {

            const period =
                String(
                    item.consultation_period ?? ''
                ).trim();

            const period_date =
                new Date(period);

            if (!isNaN(period_date.getTime())) {

                month_number =
                    period_date.getMonth() + 1;

            }

        }

        if (
            Number.isInteger(month_number) &&
            month_number >= 1 &&
            month_number <= 12
        ) {

            labels.push(
                month_names[month_number - 1]
            );

            totals.push(
                Number(item.total) || 0
            );

        }

    });

}

        else if (filter === 'All Time') {

            
            result.data.forEach(item => {

                const value = String(
                    item.consultation_period ?? ''
                );

                const date = new Date(value + '-01T00:00:00');

                if (!isNaN(date.getTime())) {

                    labels.push(
                        date.toLocaleDateString(
                            'en-US',
                            {
                                month: 'short',
                                year: 'numeric'
                            }
                        )
                    );

                    totals.push(
                        Number(item.total) || 0
                    );

                }

            });

        }

        else if (filter === 'Custom') {

            
            result.data.forEach(item => {

                const date = new Date(
                    item.consultation_period +
                    'T00:00:00'
                );

                labels.push(
                    date.toLocaleDateString(
                        'en-US',
                        {
                            month: 'short',
                            day: 'numeric'
                        }
                    )
                );

                totals.push(
                    Number(item.total)
                );

            });

        }

        const canvas =
            document.getElementById(
                'weekly_consultations_chart'
            );

        if (!canvas) return;

        const ctx =
            canvas.getContext('2d');

        if (weekly_consultations_chart) {

            weekly_consultations_chart.destroy();

        }

        weekly_consultations_chart =
            new Chart(ctx, {

                type: 'line',

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label: 'Consultations',

                            data: totals,

                            borderWidth: 2,

                            tension: 0.3,

                            fill: false

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {

                                precision: 0

                            }

                        }

                    },

                    plugins: {

                        legend: non_interactive_legend

                    }

                }

            });

    }

    catch (error) {

        console.error(
            'Error loading consultation chart:',
            error
        );

    }

}


// load diagnosis chart
async function loadDiagnosisChart() {

    try {

        const api_url = buildReportApiUrl(
            '/charts/diagnosis-chart.php'
        );

        const response =
            await fetch(api_url);

        if (!response.ok) {

            throw new Error(
                `HTTP Error: ${response.status}`
            );

        }

        const result =
            await response.json();

        if (!result.success) {

            throw new Error(
                result.message ||
                'Failed to load diagnosis data.'
            );

        }

        const labels =
            result.data.map(
                
                item => item.diagnosis
            );

        const totals =
            result.data.map(
                
                item => Number(item.total)
            );

        const canvas =
            document.getElementById(
                'diagnosis_chart'
            );

        if (!canvas) return;

        const ctx =
            canvas.getContext('2d');

        if (diagnosis_chart) {

            diagnosis_chart.destroy();

        }

        diagnosis_chart =
            new Chart(ctx, {

                type: 'bar',

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label:
                                'Number of Consultations',

                            data: totals,

                            borderWidth: 1

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    scales: {

                        y: {

                            beginAtZero: true,

                            ticks: {

                                precision: 0

                            }

                        }

                    },

                    plugins: {

                        legend:
                            non_interactive_legend

                    }

                }

            });

    }

    catch (error) {

        console.error(
            'Error loading diagnosis chart:',
            error
        );

    }

}


// load inventory category chart
async function loadInventoryCategoryChart() {

    try {

        const api_url = buildReportApiUrl(
            'charts/inventory-category-chart.php'
        );

        const response = await fetch(api_url);

        if (!response.ok) {

            throw new Error(
                `HTTP Error: ${response.status}`
            );

        }

        const result = await response.json();

        if (!result.success) {

            throw new Error(
                result.message ||
                'Failed to load inventory category data.'
            );

        }

        const container =
            document.querySelector(
                '.inventory-category-card .chart-container'
            );

        if (!container) {
            return;
        }

        const records =
            Array.isArray(result.data)
                ? result.data
                : [];

        if (records.length === 0) {

            if (inventory_category_chart) {
                inventory_category_chart.destroy();
                inventory_category_chart = null;
            }

            showChartEmptyState(
                container,
                'No inventory categories found.'
            );

            return;
        }

        let canvas =
            document.getElementById(
                'inventory_category_chart'
            );

        if (!canvas) {

            canvas = restoreChartCanvas(
                container,
                'inventory_category_chart'
            );

        }

        if (!canvas) {
            return;
        }

        const labels =
            records.map(
                
                item => item.category
            );

        const totals =
            records.map(
                
                item => Number(item.total) || 0
            );

        const ctx =
            canvas.getContext('2d');

        if (inventory_category_chart) {

            inventory_category_chart.destroy();

        }

        inventory_category_chart =
            new Chart(ctx, {

                type: 'bar',

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label:
                                'Current Stock Units',

                            data: totals,

                            borderWidth: 1,

                            backgroundColor:
                                'rgba(76, 166, 220, 0.55)',

                            borderColor:
                                '#4ca6dc'

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    scales: {

                        x: {

                            ticks: {

                                autoSkip: false,

                                maxRotation: 25,

                                minRotation: 0

                            }

                        },

                        y: {

                            beginAtZero: true,

                            ticks: {

                                precision: 0

                            }

                        }

                    },

                    plugins: {

                        legend:
                            non_interactive_legend

                    }

                }

            });

    }

    catch (error) {

        console.error(
            'Error loading inventory category chart:',
            error
        );

    }

}


// load medicine stock status chart
async function loadMedicineStockStatusChart() {

    try {

        const api_url = buildReportApiUrl(
            'charts/medicine-stock-status-chart.php'
        );

        const response = await fetch(api_url);

        if (!response.ok) {

            throw new Error(
                `HTTP Error: ${response.status}`
            );

        }

        const result = await response.json();

        if (!result.success) {

            throw new Error(
                result.message ||
                'Failed to load medicine stock status data.'
            );

        }

        const container =
            document.querySelector(
                '.stock-status-card .stock-status-chart-container'
            ) ||
            document.querySelector(
                '.stock-status-card .chart-container'
            );

        if (!container) {
            return;
        }

        const data =
            result.data &&
            typeof result.data === 'object'
                ? result.data
                : {};

        const labels = [
            'In Stock',
            'Low Stock',
            'Out of Stock',
            'Expired'
        ];

        const totals = [
            Number(data['In Stock']) || 0,
            Number(data['Low Stock']) || 0,
            Number(data['Out of Stock']) || 0,
            Number(data['Expired']) || 0
        ];

        const colors = [
            '#2f9e5f',
            '#f2b134',
            '#b32626',
            '#8a1f1f'
        ];

        const total =
            totals.reduce(
                
                (sum, value) => sum + value,
                0
            );

        if (total === 0) {

            if (medicine_stock_status_chart) {

                medicine_stock_status_chart.destroy();

                medicine_stock_status_chart = null;

            }

            showChartEmptyState(
                container,
                'No medicine stock data for the selected category.'
            );

            return;
        }

        let canvas =
            document.getElementById(
                'medicine_stock_status_chart'
            );

        if (!canvas) {

            canvas = restoreChartCanvas(
                container,
                'medicine_stock_status_chart'
            );

        }

        if (!canvas) {
            return;
        }

        const ctx =
            canvas.getContext('2d');

        if (medicine_stock_status_chart) {

            medicine_stock_status_chart.destroy();

        }

        medicine_stock_status_chart =
            new Chart(ctx, {

                type: 'doughnut',

                data: {

                    labels: labels,

                    datasets: [

                        {

                            label:
                                'Medicine Stock Status',

                            data: totals,

                            backgroundColor: colors,

                            borderColor: '#ffffff',

                            borderWidth: 1,

                            hoverOffset: 0

                        }

                    ]

                },

                options: {

                    responsive: true,

                    maintainAspectRatio: false,

                    cutout: '58%',

                    animation: {

                        animateRotate: true,

                        animateScale: false

                    },

                    plugins: {

                        legend: {

                            display: true,

                            position: 'bottom',

                            
                            onClick: function () {
                            }

                        }

                    }

                }

            });

    }

    catch (error) {

        console.error(
            'Error loading medicine stock status chart:',
            error
        );

    }

}

// Medicine tables

let report_medicine_data = [];
let report_medicine_current_page = 1;
const report_medicine_page_size = 10;

// render report medicine table
function renderReportMedicineTable() {

    const table_body = document.getElementById('medicineTable');
    const pagination = document.getElementById('report-pagination');
    const showing_text = document.getElementById('report-showing-text');

    if (!table_body) return;

    const total_items = report_medicine_data.length;
    const total_pages = Math.max(1, Math.ceil(total_items / report_medicine_page_size));

    if (report_medicine_current_page > total_pages) {
        report_medicine_current_page = total_pages;
    }

    table_body.innerHTML = '';

    if (total_items === 0) {
        table_body.innerHTML = `
            <tr>
                <td colspan="6" style="text-align:center;">
                    No low-stock or expired medicines found.
                </td>
            </tr>
        `;

        if (showing_text) {
            showing_text.textContent = 'Showing 0 to 0 of 0 medicines';
        }

        if (pagination) pagination.innerHTML = '';
        return;
    }

    const start_index = (report_medicine_current_page - 1) * report_medicine_page_size;
    const end_index = Math.min(start_index + report_medicine_page_size, total_items);
    const page_items = report_medicine_data.slice(start_index, end_index);

    
    page_items.forEach(medicine => {

        let status_class = 'status';

        if (medicine.status === 'Low Stock') {
            status_class = 'status status-low-stock';
        } else if (medicine.status === 'Expired') {
            status_class = 'status status-expired';
        }

        const row = document.createElement('tr');

        row.innerHTML = `
            <td>${escapeReportHTML(medicine.medicine ?? '')}</td>
            <td>${escapeReportHTML(medicine.category ?? '')}</td>
            <td>${escapeReportHTML(medicine.stock ?? '')}</td>
            <td>${escapeReportHTML(medicine.reorder_level ?? '')}</td>
            <td>${escapeReportHTML(medicine.expiration ?? '')}</td>
            <td><span class="${status_class}">${escapeReportHTML(medicine.status ?? '')}</span></td>
        `;

        table_body.appendChild(row);
    });

    if (showing_text) {
        showing_text.textContent = `Showing ${start_index + 1} to ${end_index} of ${total_items} medicines`;
    }

    renderReportMedicinePagination(total_pages);
}

// render report medicine pagination
function renderReportMedicinePagination(total_pages) {

    const pagination = document.getElementById('report-pagination');
    if (!pagination) return;

    pagination.innerHTML = '';

    if (total_pages <= 1) return;

    
    const create_button = (label, page, disabled = false, active = false) => {
        const button = document.createElement('button');
        button.type = 'button';
        button.className = 'report-page-btn' + (active ? ' active' : '');
        button.textContent = label;
        button.disabled = disabled;

        if (!disabled && !active) {
            
            button.addEventListener('click', () => {
                report_medicine_current_page = page;
                renderReportMedicineTable();
            });
        }

        return button;
    };

    pagination.appendChild(
        create_button('‹', report_medicine_current_page - 1, report_medicine_current_page === 1)
    );

    for (let page = 1; page <= total_pages; page++) {
        if (total_pages > 7 && page !== 1 && page !== total_pages && Math.abs(page - report_medicine_current_page) > 2) {
            if (page === 2 || page === total_pages - 1) {
                const dots = document.createElement('span');
                dots.className = 'report-page-dots';
                dots.textContent = '…';
                pagination.appendChild(dots);
            }
            continue;
        }

        pagination.appendChild(
            create_button(String(page), page, false, page === report_medicine_current_page)
        );
    }

    pagination.appendChild(
        create_button('›', report_medicine_current_page + 1, report_medicine_current_page === total_pages)
    );
}

// escape report html
function escapeReportHTML(value) {
    return String(value)
        .replace(/&/g, '&amp;')
        .replace(/</g, '&lt;')
        .replace(/>/g, '&gt;')
        .replace(/"/g, '&quot;')
        .replace(/'/g, '&#039;');
}

// load medicines
async function loadMedicines() {

    try {

        const response = await fetch('/iBHIMS/Api/reports-table.php');

        if (!response.ok) {
            throw new Error(`HTTP Error: ${response.status}`);
        }

        const result = await response.json();

        if (!result.success) {
            throw new Error(result.message || 'Failed to load medicine data.');
        }

        report_medicine_data = Array.isArray(result.data) ? result.data : [];
        report_medicine_current_page = 1;

        renderReportMedicineTable();

    } catch (error) {

        console.error('Error loading medicines:', error);

        report_medicine_data = [];

        const table_body = document.getElementById('medicineTable');

        if (table_body) {
            table_body.innerHTML = `
                <tr>
                    <td colspan="6" style="text-align:center;">
                        Unable to load medicine data.
                    </td>
                </tr>
            `;
        }

        const showing_text = document.getElementById('report-showing-text');
        if (showing_text) {
            showing_text.textContent = 'Showing 0 to 0 of 0 medicines';
        }

        const pagination = document.getElementById('report-pagination');
        if (pagination) pagination.innerHTML = '';
    }

}


// toggle custom date range
function toggleCustomDateRange() {
    const report_period = document.getElementById('report-period');
    const custom_date_range = document.getElementById('custom-date-range');

    if (!report_period || !custom_date_range) {
        return;
    }

    if (report_period.value === 'Custom') {
        custom_date_range.style.display = 'flex';
    } else {
        custom_date_range.style.display = 'none';
    }
}



document.addEventListener('DOMContentLoaded', function () {

    const report_period =
        document.getElementById('report-period');

    const filter_form =
        document.querySelector('form[name="filter"]');

    toggleCustomDateRange();

    if (!report_period || !filter_form) {
        return;
    }

    
    report_period.addEventListener('change', function () {

        toggleCustomDateRange();

        if (
            this.value === 'Week' ||
            this.value === 'Month' ||
            this.value === 'Year' ||
            this.value === 'All Time'
        ) {
            filter_form.submit();
        }

    });

});

// Load reports

document.addEventListener(
    'DOMContentLoaded',
    
    function () {

        loadWeeklyConsultationsChart();

        loadDiagnosisChart();

        loadInventoryCategoryChart();

        loadMedicineStockStatusChart();

        loadMedicines();

    }
);