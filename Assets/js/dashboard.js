(function () {
    const api = '/iBHIMS/Api/dashboard.php';
    const byId = id => document.getElementById(id);
    let inventoryPage = 1;
    let lastRequest = 0;
    let lastInventoryRequest = 0;
    let inventoryLoading = false;

    function emptyRow(body, columns, message) {
        body.replaceChildren();
        const row = body.insertRow();
        const cell = row.insertCell();
        cell.colSpan = columns;
        cell.className = 'table-empty';
        cell.textContent = message;
    }

    function renderInventory(rows, pagination) {
        const body = byId('inventory-body');
        body.replaceChildren();
        if (!rows.length) emptyRow(body, 2, 'No medicines recorded yet.');
        rows.forEach(medicine => {
            const row = body.insertRow();
            row.insertCell().textContent = medicine.medicine_name;
            const badge = document.createElement('span');
            badge.className = 'status-pill ' + medicine.status.toLowerCase().replace(/\s+/g, '-');
            badge.textContent = medicine.status;
            row.insertCell().appendChild(badge);
        });

        const nav = byId('inventory-pagination');
        nav.replaceChildren();
        nav.dataset.page = String(pagination.page);
        nav.dataset.totalPages = String(pagination.total_pages);
        nav.dataset.total = String(pagination.total);
        if (pagination.total_pages <= 1) return;

        function button(label, target, disabled) {
            const control = document.createElement('button');
            control.type = 'button';
            control.textContent = label;
            control.disabled = disabled;
            control.addEventListener('click', () => loadInventory(target));
            nav.appendChild(control);
        }
        button('Previous', pagination.page - 1, pagination.page === 1);
        const label = document.createElement('span');
        label.textContent = `Page ${pagination.page} of ${pagination.total_pages}`;
        nav.appendChild(label);
        button('Next', pagination.page + 1, pagination.page === pagination.total_pages);
    }

    async function loadInventory(page = inventoryPage, background = false) {
        if (background && inventoryLoading) return;
        inventoryLoading = true;
        const request = ++lastInventoryRequest;
        const card = document.querySelector('.inventory-card');
        const message = byId('inventory-message');
        card.setAttribute('aria-busy', 'true');
        const controller = new AbortController();
        const timeout = setTimeout(() => controller.abort(), 12000);
        try {
            const response = await fetch(`/iBHIMS/Api/dashboard-inventory.php?page=${encodeURIComponent(page)}`, {
                credentials: 'same-origin', cache: 'no-store', signal: controller.signal,
                headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error(response.status === 401 ? 'Please log in again.' : 'Inventory could not load.');
            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'Inventory could not load.');
            if (request !== lastInventoryRequest) return;
            inventoryPage = data.inventory_pagination.page;
            renderInventory(data.inventory, data.inventory_pagination);
            message.hidden = true;
        } catch (error) {
            if (request !== lastInventoryRequest) return;
            emptyRow(byId('inventory-body'), 2, 'Inventory unavailable.');
            byId('inventory-pagination').replaceChildren();
            message.textContent = 'Unable to refresh inventory. ';
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => loadInventory(page));
            message.appendChild(retry);
            message.hidden = false;
        } finally {
            clearTimeout(timeout);
            if (request === lastInventoryRequest) {
                inventoryLoading = false;
                card.setAttribute('aria-busy', 'false');
            }
        }
    }

    function renderOther(data) {
        byId('dashboard-user-name').textContent = [data.user.first_name, data.user.last_name].filter(Boolean).join(' ');
        byId('dashboard-user-role').textContent = data.user.role_name;
        byId('patients-today').textContent = data.patients.today;
        byId('patients-this-week').textContent = data.patients.this_week;
        byId('dashboard-date').textContent = data.today;

        const consultations = byId('consultations-list');
        consultations.replaceChildren();
        if (!data.upcoming_consultations.length) consultations.textContent = 'No upcoming consultations.';
        data.upcoming_consultations.forEach(item => {
            const line = document.createElement('div');
            line.className = 'consultation-row';
            const when = new Date(item.consultation_date.replace(' ', 'T'));
            const icon = document.createElement('span');
            icon.className = 'calendar-mini';
            icon.textContent = '▣';
            const info = document.createElement('div');
            info.className = 'consultation-info';
            const name = document.createElement('strong');
            name.textContent = item.patient_name;
            const service = document.createElement('span');
            service.textContent = item.service_name;
            info.append(name, service);
            const date = document.createElement('span');
            date.textContent = when.toLocaleString('en-PH', { dateStyle: 'medium', timeStyle: 'short' });
            line.append(icon, info, date);
            consultations.appendChild(line);
        });

        const employeeBody = byId('employees-body');
        employeeBody.replaceChildren();
        if (!data.employees.length) emptyRow(employeeBody, 3, 'No employee information available.');
        data.employees.forEach(item => {
            const row = employeeBody.insertRow();
            [item.name, item.purok, item.status].forEach(value => { row.insertCell().textContent = value; });
        });

        const legend = byId('service-legend');
        const donut = byId('service-donut');
        legend.replaceChildren();
        const total = data.services.reduce((sum, item) => sum + Number(item.total), 0);
        if (!total) {
            legend.textContent = 'No consultations this month.';
            donut.style.background = '#e6eee9';
            donut.setAttribute('aria-label', 'No consultations this month');
            return;
        }
        const colors = ['#27885a', '#86c9a4', '#e4ad59', '#6ba5a9', '#a8b68a', '#c494a5'];
        let start = 0;
        const slices = data.services.map((item, index) => {
            const end = start + Number(item.total) / total * 100;
            const slice = `${colors[index]} ${start}% ${end}%`;
            start = end;
            const entry = document.createElement('li');
            entry.textContent = `${item.name}: ${item.total}`;
            legend.appendChild(entry);
            return slice;
        });
        donut.style.background = `conic-gradient(${slices.join(', ')})`;
        donut.setAttribute('aria-label', `${total} consultations this month`);
    }

    async function loadDashboard(page = 1) {
        const request = ++lastRequest;
        const message = byId('dashboard-message');
        message.hidden = true;
        byId('dashboard-content').setAttribute('aria-busy', 'true');
        try {
            const response = await fetch(`${api}?inventory_page=${encodeURIComponent(page)}`, {
                credentials: 'same-origin', cache: 'no-store', headers: { Accept: 'application/json' }
            });
            if (!response.ok) throw new Error(response.status === 401 ? 'Please log in again.' : 'Dashboard could not load.');
            const data = await response.json();
            if (!data.success) throw new Error(data.message || 'Dashboard could not load.');
            if (request !== lastRequest) return;
            renderOther(data);
        } catch (error) {
            if (request !== lastRequest) return;
            byId('dashboard-message-text').textContent = `${error.message} `;
            const retry = document.createElement('button');
            retry.type = 'button';
            retry.textContent = 'Retry';
            retry.addEventListener('click', () => loadDashboard(inventoryPage));
            message.replaceChildren(byId('dashboard-message-text'), retry);
            message.hidden = false;
        } finally {
            if (request === lastRequest) byId('dashboard-content').setAttribute('aria-busy', 'false');
        }
    }

    function clock() {
        byId('dashboard-time').textContent = new Date().toLocaleTimeString('en-PH', {
            timeZone: 'Asia/Manila', hour12: false
        });
    }
    clock();
    setInterval(clock, 1000);
    loadDashboard();
    loadInventory();
    // Refresh current inventory page so database changes appear without a manual reload.
    setInterval(() => {
        if (!document.hidden) loadInventory(inventoryPage, true);
    }, 10000);
    document.addEventListener('visibilitychange', () => {
        if (!document.hidden) loadInventory(inventoryPage, true);
    });
})();
