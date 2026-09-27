// Keep the photographed forms and their metric codes in one place.
(() => {
    'use strict';
    const puroks = ['Centro', 'Sineguelas', 'Ramirez', 'Maligaya West', 'Maligaya East', 'Hilltop'];
    const details = [
        ['immunization', 'ASSIST IN THE EXPANDED PROGRAM ON IMMUNIZATION', ['NAME OF INFANT', 'TYPE OF IMMUNIZATION', 'REMARKS'], ['client_name', 'service', 'remarks']],
        ['blood_pressure', 'BANTAY PRESYON', ['NAME OF CLIENT', 'BLOOD PRESSURE', 'REMARKS'], ['client_name', 'service', 'remarks']],
        ['family_planning', 'FAMILY PLANNING', ['NAME OF CLIENT', 'METHOD USED', 'REMARKS'], ['client_name', 'service', 'remarks']],
        ['maternal', 'MATERNAL HEALTH CARE', ['NAME OF PREGNANT/LACTATING MOTHER', 'SERVICE OFFERED', 'REMARKS'], ['client_name', 'service', 'remarks']],
        ['child', 'CHILD HEALTH CARE', ['NAME OF CLIENT', 'DATE VISITED', 'SERVICES OFFERED', 'REMARKS'], ['client_name', 'visit_date', 'service', 'remarks']],
        ['referrals', 'REFERRALS TO RHU OR HOSPITAL', ['NAME OF PATIENT', 'CASE', 'REFERRED TO', 'REMARKS'], ['client_name', 'service', 'referred_to', 'remarks']]
    ];
    const activities = [
        ['a', 'A.Pagdadala at paghahanap ng target sa:'],
        ['opt', '1.Lahatang timbang 0-59 mos'],
        ['monthly', '2.Buwanang pagtitimbang'],
        ['monthly_sev', 'SEV'], ['monthly_uw', 'UW'], ['monthly_0_24', '0-24 mos'],
        ['quarterly', '3.Pagtitimbang tuwing ikatlong buwan'], ['quarterly_ow', 'OW'],
        ['referral', 'B.Pagrerefer sa:'], ['feeding', '1. Feeding in Center'],
        ['feeding_sev', '--SEV'], ['feeding_uw', '--UW'], ['feeding_pregnant', '--Buntis'],
        ['feeding_lactating', '--Nagpapasuso'], ['feeding_unvaccinated', '--Batang di pa nababakunahan'],
        ['health', '2. Health Center'], ['health_sev', '--SEV'], ['health_uw', '--UW'],
        ['health_pregnant', '--Buntis'], ['health_lactating', '--Nagpapasuso'],
        ['mad', '3.MAD/para sa buto'], ['mad_sev', '*pamilyang may SEV PS'], ['mad_uw', '--UW'], ['mad_ow', '--OW'],
        ['education', '4.Pagdalo sa Nutrition Education Mothers Class'], ['education_mothers', 'Ina na may SEV,ps at UW'],
        ['education_pregnant', '--Buntis'], ['education_lactating', '--Nagpapasuso'],
        ['other', '5.Iba pang Gawain'], ['bnc', 'a.pagtatag ng BNC kasama ang reactivation'],
        ['meeting', 'b.Pagdalo ng BNS Meeting'], ['livelihood', 'C.Gawaing pagkakakitaan Ng pamilya/grupo'],
        ['information', 'd.Pagkakalat ng impormasyon'], ['vaccination', '--Pagbabakuna'], ['sanitation', '--Kalinisan ng Kapaligiran'],
        ['vitamins', 'E.Pagbibigay ng Multi-vitamins/Vit. A'], ['salt', 'f. Salt Testing in Utilization Survey'],
        ['households', '--Bilang ng Household'], ['iodized', '--Iodized Salt Utilization'],
        ['sangkap', '--Sangkap Pinoy Seal Products'], ['utilization', '--Utilization Survey']
    ];
    const results = [
        ['weighed', 'Kabuuang bilang ng natimbang'], ['normal', 'Bilang ng normal'],
        ['uw', 'Bilang ng underweight'], ['sev', 'Bilang ng SEV'], ['ow', 'Bilang ng Over Weight'],
        ['pregnant', 'Bilang ng Buntis'], ['lactating', 'Bilang ng Nagpapasuso'],
        ['normal_followup', 'Bilang Normal'], ['weighed_followup', 'Kabuuang bilang mga natimbang'],
        ['over_age', 'Bilang ng sobra sa edad'], ['transfer', 'Bilang ng lumipat ng tahanan'], ['died', 'Bilang ng namatay']
    ];

    // Escape all source values before placing them in report markup.
    function escape(value) {
        return String(value ?? '').replace(/[&<>"']/g, char => ({'&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'}[char]));
    }

    // Keep incomplete consolidated values blank and preserve recorded zeroes.
    function sum(reports, code) {
        if (!reports.length || reports.some(r => r.values?.[code] == null)) return null;
        return reports.reduce((total, r) => total + Number(r.values[code]), 0);
    }

    // Format the selected reporting period without timezone date shifts.
    function period(month) {
        return new Date(`${month}-01T12:00:00`).toLocaleDateString('en-PH', {month: 'long', year: 'numeric'});
    }

    // Render blank ruled rows so empty forms keep their structure.
    function table(headers, rows, minimum = 0, extra = '') {
        const cells = rows.map(row => `<tr>${row.map(cell => `<td>${escape(cell)}</td>`).join('')}</tr>`);
        for (let i = rows.length; i < minimum; i++) cells.push(`<tr>${headers.map(() => '<td>&nbsp;</td>').join('')}</tr>`);
        return `<table class="official-table ${extra}"><thead><tr>${headers.map(h => `<th scope="col">${escape(h)}</th>`).join('')}</tr></thead><tbody>${cells.join('')}</tbody></table>`;
    }

    // Leave signature names blank until an actual preparer or reviewer is recorded.
    function signatures(bns = false, detail = false) {
        const roles = detail ? [['Prepared by:', 'BHW']] : bns ? [['Prepared by:', 'BNS'], ['Validated by:', 'NURSE'], ['Noted by:', 'PUNONG BARANGAY'], ['Submitted to:', 'City Nutrition Action Officer III'], ['Approved by:', 'OIC-CHO/Rural Health Physician']] : [['Prepared by:', 'BHW'], ['Checked by:', 'Nurse'], ['Approved by:', 'RHP/OIC-City Health Officer']];
        return `<div class="official-signatures ${bns ? 'bns-signatures' : ''}">${roles.map(([label, role]) => `<div>${label}<span class="signature-line"></span>${role}</div>`).join('')}</div>`;
    }

    // Reproduce the BHW front page with six named purok rows.
    function bhwSummary(reports, month) {
        const value = code => sum(reports, code);
        const pair = (a, b) => value(a) == null && value(b) == null ? '' : `${value(a) ?? ''} / ${value(b) ?? ''}`;
        const rows = [
            ['1). OPT', '0-23 months', value('opt_0_23')], ['', '24-59 months', value('opt_24_59')],
            ['Vit. A Supplementation', '1year old and above', value('vitamin_a')], ['Deworming', '1year old and above', value('deworming')],
            ['2. IMMUNIZATION', '0-11 months', value('immunization_total')],
            ['A.1 BCG at Birth', '', value('bcg')], ['A.2BCG', '', value('bcg_other')],
            ['B.1 Hepa at Birth', '', value('hepa_b')], ['B.2 PCV', '', value('pcv')],
            ['C.Penta 1,2,3 (5 in 1 vaccine)', '', value('penta')], ['D.OPV/ IPV', '', pair('opv', 'ipv')],
            ['E.Measles', '', value('measles')], ['F.MMR', '12-59 Months', value('mmr')], ['G.Others', '', value('immunization_other')],
            ['3.NON-COM. DISEASES', '', value('noncom_total')], ['No. of Risk Asses', '20-59 yrs old', value('risk_20_59')],
            ['', '60 yrs old and above', value('risk_60')], ['No. of VIA Referral/Done', '30-65 years old female', value('via')],
            ['4.FAMILY PLANNING', 'Women 10 to 49 years old', value('family_planning')],
            ['5.MATERNAL HEALTH CARE', 'AP/PP', value('maternal_total') ?? pair('maternal_ap', 'maternal_pp')],
            ['6.TB PROGRAM', 'No. of Patient referred for XRAY', value('tb_xray')], ['', 'No. of Patient referred for xpert/sputum', value('tb_sputum')],
            ['7.REFERRALS', '', value('referrals')], ['8.SANITATION AND ENVIRONMENT', '', ''],
            ['A.Total Population of All Purok Handled', '', value('population')]
        ];
        [['households', 'B.Household Number'], ['toilets', 'Household with Water Sealed Toilet'], ['water', 'Household with Potable Water Supply']].forEach(([code, label]) => {
            rows.push([label, '', value(code)]);
            puroks.forEach((name, i) => rows.push([`Purok ${i + 1}. ${name}`, '', reports.find(r => r.name === name)?.values?.[code] ?? '']));
        });
        rows.push(['9.OTHERS', '', value('others')]);
        return `<h2>BHW ACCOMPLISHMENT REPORT</h2><p class="paper-center">For the Month of ${escape(period(month))}<br><strong>Barangay MAGTANGGOL</strong></p>${table(['PROGRAM/ACTIVITIES', 'TARGET', 'ACCOMPLISHMENT/ NUMBER'], rows, 0, 'bhw-summary')}${signatures()}`;
    }

    // Reproduce the complete BNS monthly activity and result sections.
    function bnsSummary(reports, month) {
        const headers = ['GAWAIN', 'TARGET SA PLANONG BNS', 'BILANG NG NASERBISYUHAN NG NAKARAANG BUWAN NA MULING NASERBISYUHAN', 'BILANG NG MGA BAGONG NASERBISYUHAN SA BUWAN NA ITO', 'KABUUANG BILANG NG NASERBISYUHAN NG NAKARAANG BUWAN (ISULAT ANG SAGOT SA KOLOM NG NAKARAANG BUWAN)', 'KABUUANG BILANG NG NASERBISYUHAN SA BUWANG ITO (ANG SAGOT SA KOLUM 3 AT 4 AY PAGSAMAHIN)'];
        const rows = activities.map(([code, label]) => {
            const values = ['target', 'returning', 'new', 'previous'].map(column => sum(reports, `bns_${code}_${column}`));
            return [label, ...values, values[1] == null || values[2] == null ? null : values[1] + values[2]];
        });
        const lower = results.map(([code, label]) => `<tr><td colspan="2">${escape(label)}</td><td colspan="2">${escape(sum(reports, `bns_result_${code}_0_23`))}</td><td colspan="2">${escape(sum(reports, `bns_result_${code}_24_59`))}</td></tr>`).join('');
        const main = table(headers, rows, 0, 'bns-summary').replace('</tbody>', `<tr><td colspan="6">6.Kinalabasan ng mga sumusunod:</td></tr><tr><th colspan="2">Pagtitimbang follow-up</th><th colspan="2">0-23 mos.</th><th colspan="2">24-59 mos.</th></tr>${lower}</tbody>`);
        return `<h2>BUWANANG NG MGA NAISAGAWA</h2><p class="paper-center">Para sa Buwan ng ${escape(period(month))}</p><div class="paper-meta"><span>Lalawigan: NUEVA ECIJA<br>Barangay: MAGTANGGOL</span><span>Lungsod: SCIENCE CITY OF MUÑOZ<br>BNS: ____________________</span></div>${main}${signatures(true)}`;
    }

    // Render each BHW category separately, including its blank ruled lines.
    function bhwDetail(report, month, definition) {
        const [code, title, headers, fields] = definition;
        const rows = (report.details || []).filter(r => r.program === code).map(r => fields.map(f => r[f]));
        return `<h2>MONTHLY ACCOMPLISH REPORT</h2><p class="paper-center">For the Month of ${escape(period(month))}</p><h3>${escape(title)}</h3>${table(headers, rows, 28, 'detail-table')}${signatures(false, true)}`;
    }

    // Render the annual BNS nutrition table without summing population snapshots.
    function annual(report, month) {
        const fields = ['normal', 'sev', 'uw', 'ow', 'total', 'new_case', 'transfer', 'over_age', 'not_available', 'died'];
        const rows = Array.from({length: 12}, (_, i) => [new Date(2020, i, 1).toLocaleString('en', {month: 'long'}), ...fields.map(field => (report.annual || []).find(r => Number(r.month) === i + 1 && r.metric_code === `annual_${field}`)?.total ?? '')]);
        return `<h2>REGION III</h2><div class="paper-meta"><span>BNS: ____________________<br>AREA: ${escape(report.name)}</span><span>DATE: ${escape(month.slice(0, 4))}<br>TOTAL WEIGHED: __________<br>TOTAL POP’N: __________</span></div>${table(['MONTH', 'NORMAL', 'SEV', 'UW', 'OW', 'TOTAL', 'NEW CASE', 'TRANSFER', 'OVER AGE', 'NOT AVAILABLE', 'DIED'], rows)}`;
    }

    // Calculate completed age at the observation date, leaving invalid dates blank.
    function age(birth, observed) {
        if (!/^\d{4}-\d{2}-\d{2}$/.test(birth || '') || !/^\d{4}-\d{2}-\d{2}$/.test(observed || '') || birth > observed) return {years: '', months: '', days: ''};
        const b = new Date(`${birth}T00:00:00Z`), d = new Date(`${observed}T00:00:00Z`);
        if (!Number.isFinite(b.getTime()) || !Number.isFinite(d.getTime()) || b.toISOString().slice(0, 10) !== birth || d.toISOString().slice(0, 10) !== observed) return {years: '', months: '', days: ''};
        let months = (d.getUTCFullYear() - b.getUTCFullYear()) * 12 + d.getUTCMonth() - b.getUTCMonth();
        if (d.getUTCDate() < b.getUTCDate()) months--;
        return {years: Math.floor(months / 12), months, days: Math.round((d - b) / 86400000)};
    }

    // Show recorded classifications without inventing clinical calculations.
    function statusClass(value) {
        if (['N', 'Normal'].includes(value)) return 'nutrition-normal';
        if (['MUW', 'MSt', 'OW'].includes(value)) return 'nutrition-warning';
        if (['SUW', 'SSt', 'SW', 'SAM'].includes(value)) return 'nutrition-severe';
        if (value === 'T') return 'nutrition-tall';
        return '';
    }

    // Preserve the e-OPT grouped columns and measurement fields.
    function nutrition(report, month) {
        const fixed = ['CHILD SEQ.', 'ADDRESS OR LOCATION OF CHILD’S RESIDENCE (Purok, Block, Area or Location in the Barangay)', 'NAME OF MOTHER OR CAREGIVER (Surname, First Name Suffix)', 'FULL NAME OF CHILD (Surname, First Name Suffix)', 'Belongs to IP Group? YES/NO', 'SEX M/F', 'DATE OF BIRTH', 'DATE MEASURED', 'WEIGHT (kg)', 'HEIGHT (cm)'];
        const calculated = ['Age in Months', 'Age in Days', 'Weight for Age Status', 'Length/Height for Age Status', 'Weight for Length/Height Status'];
        const after = ['Bilateral Pitting Edema NONE,+1,+2,+3', 'Disability YES/NO', 'MUAC (cm)'];
        const rows = (report.nutrition || []).map((r, i) => {
            const a = age(r.birth_date, r.measured_on);
            return [i + 1, r.residence, r.caregiver_name, r.child_name, r.ip_group, r.sex, r.birth_date, r.measured_on, r.weight_kg, r.height_cm, a.months, a.days, r.weight_age_status, r.height_age_status, r.weight_height_status, r.edema, r.disability, r.muac_cm, r.muac_status];
        });
        while (rows.length < 20) rows.push(Array(19).fill(''));
        return `<h2>Community Level e-OPT PLUS Tool</h2><h3>WEIGHT FOR AGE, HEIGHT FOR AGE, WEIGHT FOR LENGTH/HEIGHT OR MUAC STATUS</h3><p>Year: ${escape(month.slice(0, 4))} &nbsp; Region: III &nbsp; Province: NUEVA ECIJA &nbsp; City: SCIENCE CITY OF MUÑOZ &nbsp; Barangay: MAGTANGGOL</p><p>Nutritional assessment method: Weight + Length/Height &nbsp; July 2024 Version</p><p>This tool is to be used for a: Barangay</p><p>For a maximum of 500 children in a small or medium sized barangay. For larger barangays, use this file for a purok, section, or part of the barangay.</p><table class="official-table eopt-table"><thead><tr>${fixed.map(h => `<th rowspan="2">${escape(h)}</th>`).join('')}<th colspan="5">NO DATA ENTRY REQUIRED<br>RESULTS WILL BE AUTO-FILLED</th>${after.map(h => `<th rowspan="2">${escape(h)}</th>`).join('')}<th>NO DATA ENTRY REQUIRED<br>RESULTS WILL BE AUTO-FILLED</th></tr><tr>${calculated.map(h => `<th>${escape(h)}</th>`).join('')}<th>MUAC Status</th></tr></thead><tbody>${rows.map(r => `<tr>${r.map((v, i) => `<td class="${[12, 13, 14, 18].includes(i) ? statusClass(v) : ''}">${escape(v) || '&nbsp;'}</td>`).join('')}</tr>`).join('')}</tbody></table>`;
    }

    // Label the pregnancy list as a source register rather than an official monthly form.
    function pregnancy(report, month) {
        const rows = (report.pregnancy || []).map(r => [r.client_name, r.birth_date, age(r.birth_date, r.observed_on).years, r.remarks]);
        return `<h2>Pregnant ${escape(month.slice(0, 4))}</h2>${table(['Name', 'B-DAY', 'AGE', 'Remark'], rows, 25)}`;
    }

    // Build summary-first pages and keep Muñoz free of patient lists.
    function pages(group, destination, month, reports) {
        const pages = [{title: `${group} — Summary`, content: group === 'BHW' ? bhwSummary(reports, month) : bnsSummary(reports, month), wide: false}];
        if (destination === 'munoz') return pages;
        reports.forEach(report => {
            if (group === 'BHW') details.forEach(def => pages.push({title: `${report.name} — ${def[1]}`, content: bhwDetail(report, month, def), wide: false}));
            else {
                pages.push({title: `${report.name} — Annual nutrition`, content: annual(report, month), wide: true});
                pages.push({title: `${report.name} — e-OPT PLUS`, content: nutrition(report, month), wide: true});
                pages.push({title: `${report.name} — Pregnancy register`, note: 'BNS source register adapted from the handwritten reference, filtered by observation month. This is not an official printed monthly form. Age is calculated at the observation date.', content: pregnancy(report, month), wide: false});
            }
        });
        return pages;
    }
    window.ReportTemplates = {puroks, details, activities, results, escape, sum, age, pages};
})();
