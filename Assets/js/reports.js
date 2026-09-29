(() => {
    const get = id => document.getElementById(id);
    const dialog = get('report-dialog');
    const form = get('report-form');
    if (!dialog || !form) return;
    const puroks = ['Centro', 'Sineguelas', 'Ramirez', 'Maligaya West', 'Maligaya East', 'Hilltop'];
    const sections = {
        BHW: [
            ['immunization', 'Immunization', 'Assist in the Expanded Program on Immunization', ['Name of Infant', 'Type of Immunization', 'Remarks']],
            ['pressure', 'Bantay Presyon', 'Bantay Presyon', ['Name of Client', 'Blood Pressure', 'Remarks']],
            ['family', 'Family Planning', 'Family Planning', ['Name of Client', 'Method Used', 'Remarks']],
            ['maternal', 'Maternal Health Care', 'Maternal Health Care', ['Name of Pregnant/Lactating Mother', 'Service Offered', 'Remarks']],
            ['child', 'Child Health Care', 'Child Health Care', ['Name of Client', 'Date Visited', 'Services Offered', 'Remarks']],
            ['referral', 'Referrals', 'Referrals to RHU or Hospital', ['Name of Patient', 'Case', 'Referred To', 'Remarks']]
        ],
        BNS: [
            ['pregnancy', 'Pregnancy records', 'Pregnancy records', ['Name of Client', 'Date of Visit', 'Service / Activity', 'Remarks']],
            ['nutrition', 'Child nutrition / e-OPT', 'Child nutrition', ['Name of Child', 'Age at Measurement', 'Weight', 'Height / Length', 'Nutrition Status']],
            ['annual', 'Annual nutrition summary', 'Annual nutrition summary', ['Month', 'Normal', 'SEV', 'UW', 'OW', 'Total', 'New Case', 'Transfer', 'Over Age', 'Not Available', 'Died']]
        ]
    };
    let applied = null;
    let opener = null;
    const group = () => form.querySelector('input[name="group"]:checked')?.value;
    function node(tag, text, className) {
        const el = document.createElement(tag);
        if (text !== undefined) el.textContent = text;
        if (className) el.className = className;
        return el;
    }
    function updateDestination() {
        const municipal = get('report-destination').value === 'Muñoz';
        get('category-section').hidden = municipal;
        get('destination-help').textContent = municipal
            ? 'Muñoz shows the front-page summary only. A single purok is a partial preview.'
            : 'Barangay shows the summary first, followed by your selected detail tables.';
    }
    function revealGroup(selectedIds) {
        const chosen = group();
        get('report-options').hidden = !chosen;
        get('report-options').disabled = !chosen;
        get('group-prompt').hidden = !!chosen;
        get('display-reports').disabled = !chosen;
        get('category-options').replaceChildren();
        if (!chosen) return;
        sections[chosen].forEach(([id, label]) => {
            const row = node('label');
            const input = node('input');
            input.type = 'checkbox'; input.name = 'sections'; input.value = id;
            input.checked = selectedIds ? selectedIds.includes(id) : true;
            row.append(input, node('span', label));
            get('category-options').append(row);
        });
        updateDestination();
    }
    function openDialog(event) {
        opener = event.currentTarget;
        form.reset();
        if (applied) {
            form.querySelector(`input[name="group"][value="${applied.group}"]`).checked = true;
            get('report-month').value = applied.month;
            get('report-destination').value = applied.destination;
            get('report-purok').value = applied.purok;
        } else {
            const now = new Date();
            get('report-month').value = `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, '0')}`;
        }
        revealGroup(applied?.sections);
        dialog.showModal();
    }
    ['show-reports', 'start-reports', 'change-selection'].forEach(id => get(id).addEventListener('click', openDialog));
    ['close-report-dialog', 'cancel-report-dialog'].forEach(id => get(id).addEventListener('click', () => dialog.close()));
    dialog.addEventListener('close', () => opener?.focus());
    dialog.addEventListener('click', event => {
        if (event.target !== dialog) return;
        const bounds = dialog.getBoundingClientRect();
        if (event.clientX < bounds.left || event.clientX > bounds.right || event.clientY < bounds.top || event.clientY > bounds.bottom) dialog.close();
    });
    form.querySelectorAll('input[name="group"]').forEach(input => input.addEventListener('change', () => revealGroup()));
    get('report-destination').addEventListener('change', updateDestination);
    get('select-all-sections').addEventListener('click', () => {
        get('category-options').querySelectorAll('input').forEach(input => { input.checked = true; });
    });
    function table(headers, rows) {
        const wrap = node('div', undefined, 'report-table-scroll');
        wrap.tabIndex = 0; wrap.setAttribute('aria-label', 'Report table; scroll horizontally if needed');
        const el = node('table', undefined, 'report-table');
        const head = el.createTHead().insertRow();
        headers.forEach(label => { const cell = node('th', label); cell.scope = 'col'; head.append(cell); });
        const body = el.createTBody();
        rows.forEach(values => {
            const row = body.insertRow();
            values.forEach(value => { const cell = row.insertCell(); cell.textContent = value || ''; if (!value) cell.className = 'blank'; });
        });
        wrap.append(el); return wrap;
    }
    function addSheet(id, title, sub, headers, rows, note) {
        const section = node('section', undefined, 'report-sheet'); section.id = id;
        section.setAttribute('aria-label', title);
        section.append(node('p', sub.toUpperCase(), 'sheet-index'));
        const heading = node('div', undefined, 'sheet-heading');
        heading.append(node('p', 'BARANGAY MAGTANGGOL · SCIENCE CITY OF MUÑOZ'), node('h3', title), node('p', `For the Month of ${applied.monthLabel}`), node('p', sub));
        section.append(heading, node('p', note || 'Design preview, no database records loaded. Blank cells are not zero totals.', 'sheet-note'), table(headers, rows));
        get('report-tables').append(section);
        const link = node('a', sub.includes('Summary') ? 'Summary' : sub); link.href = `#${id}`;
        get('report-nav').append(link);
    }
    function formatDate(value) {
        if (!value) return '';
        return new Date(`${value}T00:00:00`).toLocaleDateString('en-PH', {month: 'long', day: 'numeric', year: 'numeric'});
    }
    function sectionRows(id, records) {
        return records.map(record => {
            if (id === 'immunization') return [record.client_name, record.service_name, record.remarks];
            if (id === 'pressure') return [record.client_name, record.result_value, record.remarks];
            if (id === 'family') return [record.client_name, record.result_value || record.service_name, record.remarks];
            if (id === 'maternal') return [record.client_name, record.result_value || record.service_name, record.remarks];
            if (id === 'child') return [record.client_name, formatDate(record.service_date), record.result_value || record.service_name, record.remarks];
            if (id === 'referral') return [record.client_name, record.service_name, record.result_value, record.remarks];
            if (id === 'pregnancy') return [record.client_name, formatDate(record.service_date), record.result_value || record.service_name, record.remarks];
            if (id === 'nutrition') return [record.client_name, '', record.result_value, record.secondary_value, record.status_value];
            return [];
        });
    }
    async function render() {
        get('reports-start').hidden = true;
        get('reports-results').hidden = false;
        get('selected-report-title').textContent = `${applied.group} · ${applied.destination} report`;
        get('selected-report-description').textContent = `${applied.monthLabel} · ${applied.purok}`;
        get('report-guidance').textContent = 'Loading report records from the database...';
        get('report-tables').replaceChildren();
        get('report-nav').replaceChildren(node('p', 'JUMP TO SECTION'));

        try {
            const params = new URLSearchParams({group: applied.group, month: applied.month, purok: applied.purok});
            const response = await fetch(`/iBHIMS/Api/reports.php?${params.toString()}`, {headers: {'Accept': 'application/json'}});
            const data = await response.json();
            if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load reports.');

            if (applied.group === 'BHW') {
                addSheet('report-summary', 'BHW ACCOMPLISHMENT REPORT', `Summary · ${applied.purok}`,
                    ['PROGRAM / ACTIVITIES', 'TARGET', 'ACCOMPLISHMENT / NUMBER'],
                    data.summary.map(row => [row.activity, row.target ?? '', String(row.accomplishment ?? 0)]),
                    'Automatically populated from health service records for the selected month and purok.');
            } else {
                addSheet('report-summary', 'BUWANANG NG MGA NAISAGAWA', `Summary · ${applied.purok}`,
                    ['Activity', 'Target', 'Accomplishment'],
                    data.summary.map(row => [row.activity, row.target ?? '', String(row.accomplishment ?? 0)]),
                    'Automatically populated from BNS health service records for the selected month and purok.');
            }

            if (applied.destination === 'Barangay') {
                sections[applied.group].filter(section => applied.sections.includes(section[0])).forEach(([id, label, title, headers]) => {
                    let rows;
                    if (id === 'annual') {
                        rows = data.annual.map(row => [row.month, row.normal, row.sev, row.uw, row.ow, row.total, row.new_case, row.transfer, row.over_age, row.not_available, row.died]);
                    } else {
                        rows = sectionRows(id, data.sections[id] || []);
                    }
                    if (!rows.length) rows = [Array(headers.length).fill('')];
                    const heading = applied.group === 'BHW' ? `MONTHLY ACCOMPLISH REPORT; ${title}` : title;
                    addSheet(`report-${id}`, heading, `${applied.purok} · ${label}`, headers, rows,
                        rows.length === 1 && rows[0].every(value => value === '')
                            ? 'No matching record for this selection. The blank row is left ready for reference.'
                            : 'Automatically populated from database records.');
                });
            }

            const count = get('report-tables').children.length;
            get('report-guidance').textContent = `${data.record_count} matching service record${data.record_count === 1 ? '' : 's'} found. Blank detail tables mean no matching record was recorded for that section.`;
            get('report-live').textContent = `${count} report tables displayed from database records.`;
        } catch (error) {
            get('report-guidance').textContent = error.message;
            const message = node('div', undefined, 'report-sheet');
            message.append(node('h3', 'Unable to load report data'), node('p', error.message));
            get('report-tables').append(message);
        }
        get('reports-results').scrollIntoView({behavior: 'smooth', block: 'start'});
    }
    form.addEventListener('submit', event => {
        event.preventDefault();
        if (!form.reportValidity() || !group()) return;
        const month = get('report-month').value;
        const [year, number] = month.split('-').map(Number);
        applied = {group: group(), destination: get('report-destination').value, month,
            monthLabel: new Date(year, number-1, 1).toLocaleString('en-PH', {month:'long', year:'numeric'}),
            purok: get('report-purok').value,
            sections: [...get('category-options').querySelectorAll('input:checked')].map(input => input.value)};
        render(); dialog.close();
    });
})();
