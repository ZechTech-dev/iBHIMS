(() => {
  const get = (id) => document.getElementById(id);
  const dialog = get("report-dialog");
  const form = get("report-form");
  if (!dialog || !form) return;
  const sections = {
    BHW: [
      [
        "immunization",
        "Assist in the Expanded Program on Immunization",
        "Assist in the Expanded Program on Immunization",
        ["Name of Infant", "Type of Immunization", "Remarks"],
      ],
      [
        "pressure",
        "Bantay Presyon",
        "Bantay Presyon",
        ["Name of Client", "Blood Pressure", "Remarks"],
      ],
      [
        "family",
        "Family Planning Report",
        "Family Planning Report",
        ["Name of Client", "Method Used", "Remarks", "Client Signature"],
      ],
      [
        "maternal",
        "Maternal Healthcare Report",
        "Maternal Healthcare Report",
        ["Name", "Service Offered", "Remarks"],
      ],
      [
        "child",
        "Child Healthcare Report",
        "Child Healthcare Report",
        ["Name", "Date Visited", "Service Offered", "Remarks"],
      ],
      ["summary", "BHW Accomplishment Report"],
    ],
  };
  let requestVersion = 0;
  let nurseOptionsPromise = null;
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
    const municipal = get("report-destination").value === "Muñoz";
    get("category-section").hidden = municipal;
    get("destination-help").textContent = municipal
      ? "Muñoz shows the front-page summary only. A single purok is a partial preview."
      : "Barangay shows the accomplishment report first, followed by your selected detail tables.";
  }
  async function nurseOptions() {
    if (!nurseOptionsPromise) {
      nurseOptionsPromise = readReport("/iBHIMS/Api/nurse-reports.php?action=options")
        .then((data) => data.options)
        .catch((error) => {
          nurseOptionsPromise = null;
          throw error;
        });
    }
    return nurseOptionsPromise;
  }
  function nurseFields(prefix, options, values) {
    const [year, month] = values.month.split("-").map(Number);
    const monthSelect = get(`${prefix}-month`);
    const yearSelect = get(`${prefix}-year`);
    const purokSelect = get(`${prefix}-purok`);
    const categorySelect = get(`${prefix}-category`);
    monthSelect.replaceChildren();
    for (let number = 1; number <= 12; number++) {
      const option = node(
        "option",
        new Date(2026, number - 1, 1).toLocaleString("en-PH", { month: "long" }),
      );
      option.value = String(number);
      monthSelect.append(option);
    }
    yearSelect.replaceChildren(
      ...options.years.map((value) => {
        const option = node("option", String(value));
        option.value = String(value);
        return option;
      }),
    );
    purokSelect.replaceChildren(
      ...["All puroks", ...options.puroks].map((value) => {
        const option = node("option", value);
        option.value = value;
        return option;
      }),
    );
    categorySelect.replaceChildren(
      ...["All categories", ...options.categories].map((value) => {
        const option = node("option", value);
        option.value = value;
        return option;
      }),
    );
    monthSelect.value = String(month);
    yearSelect.value = String(year);
    purokSelect.value = values.purok;
    categorySelect.value = values.category || "All categories";
  }
  function currentMonth() {
    const now = new Date();
    return `${now.getFullYear()}-${String(now.getMonth() + 1).padStart(2, "0")}`;
  }
  async function readReport(url, settings = {}) {
    const response = await fetch(url, {
      ...settings,
      headers: { Accept: "application/json", ...settings.headers },
    });
    let data;
    try {
      data = JSON.parse(await response.text());
    } catch {
      throw new Error(
        "The reports server returned an invalid response. Check the database connection and try again.",
      );
    }
    if (!data || typeof data !== "object") throw new Error("Invalid report response.");
    if (!response.ok || !data.success) throw new Error(data.message || "Unable to load reports.");
    return data;
  }
  async function revealGroup(selectedIds) {
    const chosen = group();
    get("report-options").hidden = !chosen;
    get("report-options").disabled = !chosen;
    get("display-reports").disabled = !chosen;
    get("category-options").replaceChildren();
    get("bhw-options").hidden = chosen !== "BHW";
    get("nurse-options").hidden = chosen !== "NURSE";
    get("bhw-options")
      .querySelectorAll("input, select, button")
      .forEach((input) => {
        input.disabled = chosen !== "BHW";
      });
    get("nurse-options")
      .querySelectorAll("select")
      .forEach((input) => {
        input.disabled = true;
      });
    get("report-options-error").hidden = true;
    if (!chosen) return;
    if (chosen === "NURSE") {
      get("display-reports").disabled = true;
      try {
        const options = await nurseOptions();
        if (group() !== "NURSE") return;
        nurseFields(
          "nurse-modal",
          options,
          applied?.group === "NURSE" ? applied : { month: currentMonth(), purok: "All puroks", category: "All categories" },
        );
        get("nurse-options")
          .querySelectorAll("select")
          .forEach((input) => {
            input.disabled = false;
          });
        get("display-reports").disabled = false;
      } catch (error) {
        if (group() !== "NURSE") return;
        get("report-options-error").textContent = error.message;
        get("report-options-error").hidden = false;
      }
      return;
    }
    sections[chosen].forEach(([id, label]) => {
      const row = node("label");
      const input = node("input");
      input.type = "checkbox";
      input.name = "sections";
      input.value = id;
      input.checked = id === "summary" || (selectedIds ? selectedIds.includes(id) : true);
      input.disabled = id === "summary";
      row.append(input, node("span", label));
      get("category-options").append(row);
    });
    updateDestination();
  }
  function openDialog(event) {
    opener = event.currentTarget;
    form.reset();
    if (applied && form.querySelector(`input[name="group"][value="${applied.group}"]`)) {
      form.querySelector(`input[name="group"][value="${applied.group}"]`).checked = true;
      get("report-month").value = applied.month;
      get("report-destination").value = applied.destination;
      get("report-purok").value = applied.purok;
    } else {
      get("report-month").value = currentMonth();
    }
    revealGroup(applied?.sections);
    dialog.showModal();
  }
  ["show-reports", "start-reports", "change-selection"].forEach((id) =>
    get(id).addEventListener("click", openDialog),
  );
  ["close-report-dialog", "cancel-report-dialog"].forEach((id) =>
    get(id).addEventListener("click", () => dialog.close()),
  );
  dialog.addEventListener("close", () => opener?.focus());
  dialog.addEventListener("click", (event) => {
    if (event.target !== dialog) return;
    const bounds = dialog.getBoundingClientRect();
    if (
      event.clientX < bounds.left ||
      event.clientX > bounds.right ||
      event.clientY < bounds.top ||
      event.clientY > bounds.bottom
    )
      dialog.close();
  });
  form
    .querySelectorAll('input[name="group"]')
    .forEach((input) => input.addEventListener("change", () => revealGroup()));
  get("report-destination").addEventListener("change", updateDestination);
  get("select-all-sections").addEventListener("click", () => {
    get("category-options")
      .querySelectorAll("input")
      .forEach((input) => {
        input.checked = true;
      });
  });
  function table(headers, rows) {
    const wrap = node("div", undefined, "report-table-scroll");
    wrap.tabIndex = 0;
    wrap.setAttribute("aria-label", "Report table; scroll horizontally if needed");
    const el = node("table", undefined, "report-table");
    const head = el.createTHead().insertRow();
    headers.forEach((label) => {
      const cell = node("th", label);
      cell.scope = "col";
      head.append(cell);
    });
    const body = el.createTBody();
    rows.forEach((values) => {
      const row = body.insertRow();
      values.forEach((value) => {
        const cell = row.insertCell();
        cell.textContent = value ?? "";
        if (value === "" || value == null) cell.className = "blank";
      });
    });
    wrap.append(el);
    return wrap;
  }
  function addSheet(id, title, sub, headers, rows, note) {
    const section = node("section", undefined, "report-sheet");
    section.id = id;
    section.setAttribute("aria-label", title);
    section.append(node("p", sub.toUpperCase(), "sheet-index"));
    const heading = node("div", undefined, "sheet-heading");
    heading.append(
      node("p", "BARANGAY MAGTANGGOL · SCIENCE CITY OF MUÑOZ"),
      node("h3", title),
      node("p", `For the Month of ${applied.monthLabel}`),
      node("p", sub),
    );
    section.append(
      heading,
      node("p", note || "Blank cells are left open for review.", "sheet-note"),
      table(headers, rows),
    );
    get("report-tables").append(section);
    const link = node("a", sub.includes("Summary") ? "Summary" : sub);
    link.href = `#${id}`;
    get("report-nav").append(link);
  }
  function addStats(data) {
    const stats = get("report-stats");
    const filledSections = Object.values(data.sections || {}).filter(
      (records) => records.length > 0,
    ).length;
    const items = [
      ["Entries in this view", String(data.record_count || 0)],
      ["Forms with entries", String(filledSections)],
      ["Purok", applied.purok],
    ];
    stats.replaceChildren();
    items.forEach(([label, value], index) => {
      const card = node(
        "div",
        undefined,
        `report-stat${index === 0 ? " report-stat-primary" : ""}`,
      );
      card.append(node("span", label), node("strong", value));
      stats.append(card);
    });
    stats.hidden = false;
  }
  function formatDate(value) {
    if (!value) return "";
    return new Date(`${value}T00:00:00`).toLocaleDateString("en-PH", {
      month: "long",
      day: "numeric",
      year: "numeric",
    });
  }
  function measurements(record, maternal = false) {
    const entries = maternal
      ? [
          ["BMI", record.bmi, ""],
          ["Height", record.height_cm, " cm"],
          ["Weight", record.weight_kg, " kg"],
        ]
      : [
          ["Height", record.height_cm, " cm"],
          ["Weight", record.weight_kg, " kg"],
        ];
    return entries
      .map(
        ([label, value, unit]) => `${label}: ${value == null || value === "" ? "—" : value + unit}`,
      )
      .join(" · ");
  }
  function sectionRows(id, records) {
    return records.map((record) => {
      if (id === "immunization")
        return [
          record.client_name,
          record.vaccine_name + (record.dose_number == null ? "" : ` · Dose ${record.dose_number}`),
          record.remarks,
        ];
      if (id === "pressure") return [record.client_name, record.blood_pressure, record.remarks];
      if (id === "family")
        return [record.client_name, record.method_used, record.remarks, record.client_signature];
      if (id === "maternal")
        return [record.client_name, measurements(record, true), record.remarks];
      if (id === "child")
        return [
          record.client_name,
          formatDate(record.service_date),
          measurements(record),
          record.remarks,
        ];
      return [];
    });
  }
  function accomplishment(data) {
    addSheet(
      "report-summary",
      "BHW ACCOMPLISHMENT REPORT",
      `Accomplishment · ${applied.purok}`,
      ["Indicator", "Target", "Accomplishment"],
      [],
      "Counts are distinct patients per indicator for the selected month and purok. Age is measured at the service date. A dash means the required service is not recorded by this system; zero means no matching recorded patient.",
    );
    const sheet = get("report-summary");
    sheet.querySelector(".report-table-scroll").remove();
    data.summary.forEach((section) => {
      sheet.append(
        node("h4", section.title),
        table(
          ["Indicator", "Target", "Accomplishment"],
          section.rows.map((row) => [row.indicator, row.target, row.accomplishment ?? "—"]),
        ),
      );
    });
  }
  async function render() {
    const version = ++requestVersion;
    const nurse = applied.group === "NURSE";
    if (get("nurse-controls")) get("nurse-controls").hidden = !nurse;
    if (get("nurse-export")) get("nurse-export").disabled = true;
    if (get("nurse-export-status")) get("nurse-export-status").textContent = "";
    get("reports-start").hidden = true;
    get("reports-results").hidden = false;
    get("selected-report-title").textContent = nurse
      ? "Nurse Masterlist Report"
      : `${applied.group} · ${applied.destination} report`;
    get("selected-report-description").textContent = `${applied.monthLabel} · ${applied.purok}`;
    get("report-guidance").textContent = "Gathering the entries for this month…";
    get("report-stats").hidden = true;
    get("report-stats").replaceChildren();
    get("report-tables").replaceChildren();
    get("report-nav").replaceChildren(node("p", "JUMP TO SECTION"));

    try {
      if (nurse) {
        await renderNurse(version);
        return;
      }
      const params = new URLSearchParams({
        group: applied.group,
        month: applied.month,
        purok: applied.purok,
      });
      const data = await readReport(`/iBHIMS/Api/reports.php?${params.toString()}`);
      if (version !== requestVersion) return;

      addStats(data);

      accomplishment(data);
      if (applied.destination === "Barangay") {
        sections.BHW.filter(
          (section) => section[0] !== "summary" && applied.sections.includes(section[0]),
        ).forEach(([id, label, title, headers]) => {
          let rows = sectionRows(id, data.sections[id] || []);
          const empty = rows.length === 0;
          if (empty) rows = [Array(headers.length).fill("")];
          const notes = {
            immunization:
              "Vaccine and dose come from the corresponding immunization record. Remarks contain the Advice from that child immunization visit.",
            pressure:
              "Blood pressure and Remarks come from the same prenatal visit. Remarks contain its Health Teaching. This view includes only the blood pressure checks recorded in prenatal consultations.",
            family: data.family_advice_available
              ? "Method, advice and client signature come from the same Family Planning record. Missing values are left blank."
              : "Method and client signature come from the same Family Planning record. Remarks are blank because this system does not store Family Planning advice; signatures and general notes are not used as advice.",
            maternal:
              "BMI, height, weight and Health Teaching come from the corresponding prenatal visit.",
            child:
              "Visit date, height, weight and Advice come from the corresponding child immunization visit.",
          };
          addSheet(
            `report-${id}`,
            title,
            `${applied.purok} · ${label}`,
            headers,
            rows,
            (empty ? "No matching records. " : "") + notes[id],
          );
        });
      }

      const count = get("report-tables").children.length;
      get("report-guidance").textContent =
        data.record_count === 0
          ? "No entries were recorded for this selection. Available indicators show zero; unavailable indicators show a dash."
          : `${data.record_count} recorded ${data.record_count === 1 ? "entry" : "entries"} for this selection. Please check the names and dates before copying them to your forms.`;
      get("report-live").textContent = `${count} report tables displayed from database records.`;
    } catch (error) {
      if (version !== requestVersion) return;
      get("report-stats").hidden = true;
      get("report-guidance").textContent =
        "We could not gather this report. Your existing records have not been changed.";
      const message = node("div", undefined, "report-sheet");
      message.append(node("h3", "This report could not be opened"), node("p", error.message));
      get("report-tables").append(message);
    }
    get("reports-results").scrollIntoView({ behavior: "smooth", block: "start" });
  }
  function nurseParams(selection) {
    const [year, month] = selection.month.split("-");
    return { year, month, purok: selection.purok, category: selection.category };
  }
  function addNurseSummary(data) {
    const summary = node("section", undefined, "report-sheet nurse-summary");
    summary.id = "nurse-summary";
    summary.setAttribute("aria-label", "Nurse report summary");
    summary.append(node("p", "REPORT SUMMARY", "sheet-index"));
    const heading = node("div", undefined, "sheet-heading");
    heading.append(
      node("p", "BARANGAY MAGTANGGOL · SCIENCE CITY OF MUÑOZ"),
      node("h3", "NURSE REPORT SUMMARY"),
      node("p", applied.monthLabel),
      node("p", `Purok: ${applied.purok} · Consultation Category: ${applied.category}`),
    );
    const stats = node("div", undefined, "nurse-summary-stats");
    [
      ["Total Patients", data.summary.total_patients],
      ["Total Consultations", data.summary.total_consultations],
    ].forEach(([label, value]) => {
      const card = node("div", undefined, "report-stat");
      card.append(node("span", label), node("strong", String(value)));
      stats.append(card);
    });
    summary.append(heading, stats, node("h4", "CONSULTATION SUMMARY"));
    const categoryRows = data.summary.categories.map((item) => [item.category, item.total]);
    categoryRows.push(["TOTAL", data.summary.total_consultations]);
    summary.append(table(["Consultation Category", "Total"], categoryRows));
    get("report-tables").append(summary);
    const link = node("a", "Summary");
    link.href = "#nurse-summary";
    get("report-nav").append(link);
  }
  async function renderNurse(version) {
    const selection = { ...applied };
    const options = await nurseOptions();
    if (version !== requestVersion) return;
    nurseFields("nurse", options, selection);
    const data = await readReport(
      `/iBHIMS/Api/nurse-reports.php?${new URLSearchParams(nurseParams(selection))}`,
    );
    if (version !== requestVersion) return;
    const records = data.records;
    addNurseSummary(data);
    addSheet(
      "nurse-masterlist",
      "NURSE MASTERLIST",
      selection.purok,
      ["Patient Name", "Purok", "Consultation Category", "Consultation", "Date"],
      records.length
        ? records.map((record) => [
            record.patient_name,
            record.purok,
            record.consultation_category,
            record.consultation,
            formatDate(record.consultation_date),
          ])
        : [["", "", "", "", ""]],
      records.length
        ? "Each row is a recorded consultation. Repeated visits are included. Rows for the same patient keep the same alternating group color."
        : "No consultations match these filters.",
    );
    const sheet = get("nurse-masterlist");
    sheet.classList.add("nurse-masterlist");
    const colors = new Map();
    sheet.querySelectorAll("tbody tr").forEach((row, index) => {
      const patient = records[index]?.patient_id;
      if (patient == null) return;
      if (!colors.has(patient))
        colors.set(patient, colors.size % 2 === 0 ? "patient-white" : "patient-green");
      row.classList.add(colors.get(patient));
    });
    get("report-guidance").textContent =
      `${records.length} consultation ${records.length === 1 ? "record" : "records"} for ${selection.monthLabel} · ${selection.purok}.`;
    get("report-live").textContent = `${records.length} consultation records displayed.`;
    const visible = nurseParams(selection);
    get("nurse-export").disabled =
      visible.year !== get("nurse-year").value ||
      Number(visible.month) !== Number(get("nurse-month").value) ||
      visible.purok !== get("nurse-purok").value ||
      visible.category !== get("nurse-category").value;
    get("reports-results").scrollIntoView({ behavior: "smooth", block: "start" });
  }
  get("nurse-filter-form")?.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!event.currentTarget.reportValidity() || applied?.group !== "NURSE") return;
    const year = get("nurse-year").value;
    const month = get("nurse-month").value;
    applied = {
      ...applied,
      month: `${year}-${month.padStart(2, "0")}`,
      monthLabel: new Date(Number(year), Number(month) - 1, 1).toLocaleString("en-PH", {
        month: "long",
        year: "numeric",
      }),
      purok: get("nurse-purok").value,
      category: get("nurse-category").value,
    };
    render();
  });
  get("nurse-filter-form")?.addEventListener("change", () => {
    get("nurse-export").disabled = true;
    get("nurse-export-status").textContent =
      "Click Apply Filter to view these settings before exporting.";
  });
  get("nurse-export")?.addEventListener("click", async () => {
    if (applied?.group !== "NURSE" || get("nurse-export").disabled) return;
    const version = requestVersion;
    const button = get("nurse-export");
    button.disabled = true;
    get("nurse-export-status").textContent = "Generating the formatted XLSX report…";
    try {
      const data = await readReport("/iBHIMS/Api/nurse-reports.php", {
        method: "POST",
        headers: { "Content-Type": "application/json" },
        body: JSON.stringify({
          action: "export",
          year: nurseParams(applied).year,
          month: nurseParams(applied).month,
          csrf_token: document.querySelector('meta[name="report-csrf-token"]').content,
        }),
      });
      const binary = atob(data.export.content_base64);
      const bytes = new Uint8Array(binary.length);
      for (let i = 0; i < binary.length; i++) bytes[i] = binary.charCodeAt(i);
      const blob = new Blob([bytes], {
        type: "application/vnd.openxmlformats-officedocument.spreadsheetml.sheet",
      });
      const url = URL.createObjectURL(blob);
      const link = document.createElement("a");
      link.href = url;
      link.download = data.export.filename;
      document.body.append(link);
      link.click();
      link.remove();
      URL.revokeObjectURL(url);
      if (version === requestVersion)
        get("nurse-export-status").textContent =
          `${data.message} ${data.export.record_count} records included across all puroks and consultation categories. Downloaded as ${data.export.filename}.`;
    } catch (error) {
      if (version === requestVersion) get("nurse-export-status").textContent = error.message;
    } finally {
      if (version === requestVersion && applied?.group === "NURSE") {
        const current = nurseParams(applied);
        button.disabled =
          current.year !== get("nurse-year").value ||
          Number(current.month) !== Number(get("nurse-month").value) ||
          current.purok !== get("nurse-purok").value ||
          current.category !== get("nurse-category").value;
      }
    }
  });
  form.addEventListener("submit", (event) => {
    event.preventDefault();
    if (!form.reportValidity() || !group()) return;
    const month =
      group() === "NURSE"
        ? `${get("nurse-modal-year").value}-${get("nurse-modal-month").value.padStart(2, "0")}`
        : get("report-month").value;
    const [year, number] = month.split("-").map(Number);
    applied = {
      group: group(),
      destination: get("report-destination").value,
      month,
      monthLabel: new Date(year, number - 1, 1).toLocaleString("en-PH", {
        month: "long",
        year: "numeric",
      }),
      purok: group() === "NURSE" ? get("nurse-modal-purok").value : get("report-purok").value,
      category: group() === "NURSE" ? get("nurse-modal-category").value : "All categories",
      sections: [...get("category-options").querySelectorAll("input:checked")].map(
        (input) => input.value,
      ),
    };
    render();
    dialog.close();
  });
})();
