// Show report templates immediately and replace them only with matching authorized data.
(() => {
    'use strict';
    const templates = window.ReportTemplates;
    const openButton = document.getElementById('show-reports');
    const overlay = document.getElementById('report-preview-overlay');
    const dialog = overlay.querySelector('[role="dialog"]');
    const closeButton = document.getElementById('report-preview-close');
    const group = document.getElementById('preview-group');
    const destination = document.getElementById('preview-destination');
    const month = document.getElementById('preview-month');
    const purok = document.getElementById('preview-purok');
    const options = document.getElementById('preview-options');
    const status = document.getElementById('preview-status');
    const pages = document.getElementById('preview-pages');
    const navigation = document.getElementById('preview-navigation');
    const section = document.getElementById('preview-section');
    const scopeNote = document.getElementById('preview-scope-note');
    const endpoint = '/iBHIMS/Api/report-preview.php';
    let allowed = [];
    let canAll = false;
    let templateOnly = true;
    let generation = 0;
    let optionsRequest;
    let previewRequest;
    let previousFocus;
    let wasModalOpen = false;
    let backgroundState = [];
    month.value = new Intl.DateTimeFormat('sv-SE', {timeZone: 'Asia/Manila', year: 'numeric', month: '2-digit'}).format(new Date());

    // Use the same selected scope for the summary and all detail pages.
    function selectedReports() {
        const records = templateOnly ? templates.puroks.map((name, i) => ({id: `template-${i}`, name})) : allowed;
        return records.filter(r => purok.value === 'all' || String(r.id) === purok.value).map(r => ({...r, values: {}, details: [], nutrition: [], pregnancy: [], annual: []}));
    }

    // Fill the scope list without granting record access from a template selection.
    function setPuroks() {
        const records = templateOnly ? templates.puroks.map((name, i) => ({id: `template-${i}`, name})) : allowed;
        purok.replaceChildren();
        if (canAll) purok.add(new Option('All puroks', 'all'));
        records.forEach(r => purok.add(new Option(r.name, String(r.id))));
    }

    // Rebuild every page so a new filter never displays old records.
    function render(reports) {
        const rendered = templates.pages(group.value, destination.value, month.value, reports);
        pages.innerHTML = rendered.map((page, i) => `<section class="preview-page" id="report-sheet-${i}"><h4>${templates.escape(page.title)}</h4>${page.note ? `<p>${templates.escape(page.note)}</p>` : ''}<div class="paper-scroll" tabindex="0" aria-label="${templates.escape(page.title)}"><article class="report-paper ${page.wide ? 'landscape' : ''}">${page.content}</article></div></section>`).join('');
        section.replaceChildren(...rendered.map((page, i) => new Option(`${i + 1}. ${page.title}`, `report-sheet-${i}`)));
        navigation.hidden = false;
        document.getElementById('preview-page-count').textContent = `${rendered.length} section${rendered.length === 1 ? '' : 's'}`;
        scopeNote.hidden = false;
        const scope = reports.map(r => r.name).join(', ');
        scopeNote.textContent = `${destination.value === 'munoz' && purok.value !== 'all' ? 'Partial preview — selected purok only. ' : ''}${group.value} • ${destination.options[destination.selectedIndex].text} • ${month.value} • ${scope}. ${group.value === 'BHW' ? 'Maternal summary reports verified BHW counts; BNS maintains pregnancy observations. OPV/IPV and AP/PP pairs preserve their separate counts.' : 'Pregnancy and nutrition records belong to BNS. Classifications are displayed as recorded, not calculated.'}`;
    }

    // Read JSON safely and show a useful message for unavailable data.
    async function request(parameters, signal) {
        const response = await fetch(`${endpoint}?${new URLSearchParams(parameters)}`, {signal, credentials: 'same-origin', headers: {Accept: 'application/json'}});
        let data;
        try { data = await response.json(); } catch (_) { throw new Error('Report data could not be loaded. Blank templates remain available; check the database connection.'); }
        if (!response.ok || !data.success) throw new Error(data.message || 'Unable to load report data.');
        return data;
    }

    // Cancel superseded requests and display the chosen blank forms before loading data.
    async function preview() {
        const ticket = ++generation;
        previewRequest?.abort();
        previewRequest = new AbortController();
        pages.removeAttribute('aria-busy');
        if (!group.value || !month.validity.valid || !/^\d{4}-(0[1-9]|1[0-2])$/.test(month.value) || !purok.value) {
            pages.replaceChildren();
            navigation.hidden = true;
            scopeNote.hidden = true;
            status.textContent = 'Choose a report group, valid reporting month, and purok.';
            return;
        }
        render(selectedReports());
        if (templateOnly) {
            status.textContent = 'Blank template preview. No report records are loaded. Blank cells mean unavailable, not zero. All required sections are retained.';
            return;
        }
        status.textContent = 'Loading records… The selected forms are ready below.';
        pages.setAttribute('aria-busy', 'true');
        try {
            const data = await request({action: 'preview', group: group.value, destination: destination.value, month: month.value, purok: purok.value}, previewRequest.signal);
            if (ticket !== generation || overlay.hidden) return;
            render(data.reports);
            status.textContent = data.message;
        } catch (error) {
            if (ticket === generation && error.name !== 'AbortError') status.textContent = `${error.message} Showing blank forms only.`;
        } finally {
            if (ticket === generation) pages.removeAttribute('aria-busy');
        }
    }

    // Refresh group permissions while allowing immediate access to empty forms.
    async function changeGroup() {
        optionsRequest?.abort();
        previewRequest?.abort();
        ++generation;
        options.hidden = !group.value;
        navigation.hidden = true;
        scopeNote.hidden = true;
        pages.replaceChildren();
        if (!group.value) { status.textContent = 'Select BHW or BNS to begin.'; return; }
        destination.value = 'barangay';
        templateOnly = true;
        canAll = openButton.dataset.canAll === '1';
        setPuroks();
        preview();
        const selectedGroup = group.value;
        const controller = new AbortController();
        optionsRequest = controller;
        try {
            const data = await request({action: 'options', group: selectedGroup}, controller.signal);
            if (controller !== optionsRequest || controller.signal.aborted || group.value !== selectedGroup || overlay.hidden) return;
            allowed = data.puroks;
            templateOnly = allowed.length === 0;
            canAll = data.can_all;
            setPuroks();
            await preview();
            if (templateOnly) status.textContent = `${data.message} Choose a purok to inspect its empty forms.`;
        } catch (error) {
            if (controller === optionsRequest && error.name !== 'AbortError') status.textContent = `${error.message} You can still change the filters to inspect blank forms.`;
        }
    }

    // Open the modal with focus contained and background controls inactive.
    function open() {
        previousFocus = document.activeElement;
        wasModalOpen = document.body.classList.contains('modal-open');
        backgroundState = [...document.body.children].filter(el => el !== overlay && !['SCRIPT', 'LINK'].includes(el.tagName)).map(el => [el, el.inert]);
        backgroundState.forEach(([el]) => { el.inert = true; });
        overlay.hidden = false;
        overlay.classList.add('open');
        document.body.classList.add('modal-open');
        group.focus();
        if (group.value) changeGroup();
    }

    // Close without changing records and restore the original keyboard focus.
    function close() {
        ++generation;
        optionsRequest?.abort();
        previewRequest?.abort();
        pages.removeAttribute('aria-busy');
        overlay.hidden = true;
        overlay.classList.remove('open');
        if (!wasModalOpen) document.body.classList.remove('modal-open');
        backgroundState.forEach(([el, inert]) => { el.inert = inert; });
        previousFocus?.focus();
    }

    // Keep Tab and Escape within the open dialog.
    overlay.addEventListener('keydown', event => {
        if (event.key === 'Escape') { event.preventDefault(); close(); return; }
        if (event.key !== 'Tab') return;
        const focusable = [...dialog.querySelectorAll('button, select, input, [tabindex="0"]')].filter(el => !el.disabled && el.getClientRects().length > 0);
        const first = focusable[0], last = focusable[focusable.length - 1];
        if (event.shiftKey && document.activeElement === first) { event.preventDefault(); last.focus(); }
        else if (!event.shiftKey && document.activeElement === last) { event.preventDefault(); first.focus(); }
    });
    openButton.addEventListener('click', open);
    closeButton.addEventListener('click', close);
    overlay.addEventListener('click', event => { if (event.target === overlay) close(); });
    group.addEventListener('change', changeGroup);
    destination.addEventListener('change', () => { if (destination.value === 'munoz' && canAll) purok.value = 'all'; preview(); });
    month.addEventListener('input', preview);
    purok.addEventListener('change', preview);
    document.getElementById('report-preview-filters').addEventListener('submit', event => { event.preventDefault(); preview(); });
    section.addEventListener('change', () => document.getElementById(section.value)?.scrollIntoView({block: 'start'}));

    // Populate only the retained Required Action table from its existing endpoint.
    async function loadRequiredAction() {
        const body = document.getElementById('required-action-body');
        const count = document.querySelector('.report-showing-text');
        try {
            const response = await fetch('/iBHIMS/Api/reports-table.php', {credentials: 'same-origin'});
            const result = await response.json();
            if (!response.ok || !result.success || !Array.isArray(result.data)) throw new Error('Unavailable');
            body.innerHTML = result.data.length ? result.data.map(r => `<tr>${['medicine', 'category', 'stock', 'reorder_level', 'expiration', 'status'].map(key => `<td>${templates.escape(r[key])}</td>`).join('')}</tr>`).join('') : '<tr><td colspan="6" class="table-message">No medicines require action.</td></tr>';
            count.textContent = `Showing ${result.data.length} medicines`;
        } catch (_) {
            body.innerHTML = '<tr><td colspan="6" class="table-message">Unable to load medicines. Refresh the page to try again.</td></tr>';
            count.textContent = 'Medicine data unavailable';
        }
    }
    loadRequiredAction();
})();
