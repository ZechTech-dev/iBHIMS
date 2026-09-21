/* =========================================================
   Requests page – mock data + rendering
   Swap the generators below with a fetch() to your backend
   when you're ready; the render functions won't need to change.
   ========================================================= */

const PAGE_SIZE = 10;
const TOTAL_ITEMS = 37;

/* ---------- Mock data ---------- */

// The first ten names match the design; the rest are generated.
const FIXED_NAMES = [
  "Joseph Meman", "Arthur Pendelton", "Maya Lin", "Julian Vance", "Chloe Bennett",
  "Charley Dukee", "Gracelyn Sherman", "Adan Chandler", "Viviana Sparks", "Drake Lindsey",
];
const EXTRA_FIRST = ["Lorna", "Miguel", "Ana", "Paolo", "Rica", "Jomar", "Bea", "Carlo", "Liza", "Nathan"];
const EXTRA_LAST = ["Santos", "Reyes", "Cruz", "Bautista", "Ocampo", "Garcia", "Mendoza", "Aquino", "Flores", "Ramos"];

const pad = (n, size = 2) => String(n).padStart(size, "0");

function mockName(i) {
  if (i < FIXED_NAMES.length) return FIXED_NAMES[i];
  return `${EXTRA_FIRST[i % EXTRA_FIRST.length]} ${EXTRA_LAST[(i * 3) % EXTRA_LAST.length]}`;
}

function mockDate(i) {
  const day = 2 + Math.floor(i / 3); // spreads requests across September
  return `09-${pad(day)}-2026`;      // MM-DD-YYYY
}

const personalRequests = Array.from({ length: TOTAL_ITEMS }, (_, i) => ({
  id: i + 1,
  requester: mockName(i),
  date: mockDate(i),
  file: `IMG_${pad(i + 1, 5)}.png`,
}));

const familyRequests = Array.from({ length: TOTAL_ITEMS }, (_, i) => ({
  id: i + 1,
  proxy: mockName(i),
  requester: mockName(i),
  date: mockDate(i),
  file: `IMG${pad(i + 9, 6)}.png`,
}));

// Numbers for the "Request Overview" donut
// Mock values copied from the design (the percentages are shown as written there)
const OVERVIEW = { personal: 79, personalPct: 50, family: 40, familyPct: 25, total: 160 };

/* ---------- Icons ---------- */

const ICON_CHECK =
  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>';
const ICON_TRASH =
  '<svg viewBox="0 0 24 24" fill="currentColor" fill-rule="evenodd" aria-hidden="true"><path d="M9 3h6l1 1h4v2H4V4h4l1-1zM6 8h12l-1 12a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L6 8zm4 3v7h1.5v-7H10zm2.5 0v7H14v-7h-1.5z"/></svg>';

/* ---------- Table configs ---------- */

const escapeHtml = (str) =>
  String(str).replace(/[&<>"']/g, (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" }[c]));

function actionCell(table, id, who) {
  return `
    <td>
      <div class="actions">
        <button class="icon-btn approve" type="button" data-action="approve" data-table="${table}" data-id="${id}" aria-label="Approve request from ${escapeHtml(who)}">${ICON_CHECK}</button>
        <button class="icon-btn reject" type="button" data-action="reject" data-table="${table}" data-id="${id}" aria-label="Reject request from ${escapeHtml(who)}">${ICON_TRASH}</button>
      </div>
    </td>`;
}

const TABLES = {
  personal: {
    data: personalRequests,
    page: 1,
    columns: 4,
    body: document.getElementById("personal-body"),
    info: document.getElementById("personal-info"),
    pager: document.getElementById("personal-pager"),
    count: document.getElementById("personal-count"),
    row: (r) => `
      <tr>
        <td class="name">${escapeHtml(r.requester)}</td>
        <td>${r.date}</td>
        <td><a class="file-link" href="#" data-file="${escapeHtml(r.file)}">${escapeHtml(r.file)}</a></td>
        ${actionCell("personal", r.id, r.requester)}
      </tr>`,
  },
  family: {
    data: familyRequests,
    page: 1,
    columns: 5,
    body: document.getElementById("family-body"),
    info: document.getElementById("family-info"),
    pager: document.getElementById("family-pager"),
    count: document.getElementById("family-count"),
    row: (r) => `
      <tr>
        <td class="name">${escapeHtml(r.proxy)}</td>
        <td class="name">${escapeHtml(r.requester)}</td>
        <td>${r.date}</td>
        <td><a class="file-link" href="#" data-file="${escapeHtml(r.file)}">${escapeHtml(r.file)}</a></td>
        ${actionCell("family", r.id, r.requester)}
      </tr>`,
  },
};

/* ---------- Rendering ---------- */

function renderTable(key) {
  const t = TABLES[key];
  const total = t.data.length;
  const pages = Math.max(1, Math.ceil(total / PAGE_SIZE));
  t.page = Math.min(t.page, pages);

  const start = (t.page - 1) * PAGE_SIZE;
  const slice = t.data.slice(start, start + PAGE_SIZE);

  t.body.innerHTML = slice.length
    ? slice.map(t.row).join("")
    : `<tr><td class="empty" colspan="${t.columns}">No pending requests.</td></tr>`;

  t.info.textContent = total
    ? `Showing ${start + 1} to ${start + slice.length} of ${total} items`
    : "Showing 0 items";

  t.count.textContent = total;
  renderPager(key, pages);
}

function renderPager(key, pages) {
  const t = TABLES[key];
  let html = `<button class="page-btn" type="button" data-page="${t.page - 1}" aria-label="Previous page" ${t.page === 1 ? "disabled" : ""}>&lsaquo;</button>`;

  for (let p = 1; p <= pages; p++) {
    html += `<button class="page-btn ${p === t.page ? "active" : ""}" type="button" data-page="${p}" ${p === t.page ? 'aria-current="page"' : ""}>${p}</button>`;
  }

  html += `<button class="page-btn" type="button" data-page="${t.page + 1}" aria-label="Next page" ${t.page === pages ? "disabled" : ""}>&rsaquo;</button>`;
  t.pager.innerHTML = html;
}

function renderOverview() {
  const { personal, personalPct, family, familyPct, total } = OVERVIEW;


  const slices = [
    { share: 0.5, color: "#ffb042" },
    { share: 0.5, color: "#2e8b57" },
  ];
  const r = 38;
  const circumference = 2 * Math.PI * r;

  let svg = "";
  let offset = 0;
  slices.forEach((s) => {
    const len = s.share * circumference;
    svg += `<circle cx="50" cy="50" r="${r}" fill="none" stroke="${s.color}" stroke-width="24"
      stroke-dasharray="${len} ${circumference - len}" stroke-dashoffset="${-offset}"
      transform="rotate(180 50 50)"/>`; // start at 9 o'clock, run clockwise
    offset += len;
  });
  document.getElementById("donut").innerHTML = svg;

  const rows = [
    { label: "Personal Request", value: personal, pct: personalPct, color: "#2e8b57" },
    { label: "Immediate Family Request", value: family, pct: familyPct, color: "#ffb042" },
  ]
    .map(
      (r) => `
      <div class="legend-row">
        <span class="dot" style="background:${r.color}"></span>
        <span class="label">${r.label}</span>
        <span class="value">${r.value} (${r.pct}%)</span>
      </div>`
    )
    .join("");

  document.getElementById("legend").innerHTML =
    rows +
    `<div class="legend-total"><span class="label">Total Requests</span><span class="value">${total}</span></div>`;
}

/* ---------- Events ---------- */

let toastTimer;
function showToast(message) {
  const el = document.getElementById("toast");
  el.textContent = message;
  el.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove("show"), 2200);
}

document.addEventListener("click", (e) => {
  // Pagination
  const pageBtn = e.target.closest(".page-btn");
  if (pageBtn && !pageBtn.disabled) {
    const key = pageBtn.closest(".pagination").id.replace("-pager", "");
    TABLES[key].page = Number(pageBtn.dataset.page);
    renderTable(key);
    return;
  }

  // show confirm modal for approve/reject
  const actionBtn = e.target.closest("[data-action]");
  if (actionBtn) {
    const { action, table, id } = actionBtn.dataset;
    openConfirm(action, table, Number(id), actionBtn);
    return;
  }

  // Verification file links (hook up a preview modal or file URL here)
  const fileLink = e.target.closest(".file-link");
  if (fileLink) {
    e.preventDefault();
    showToast(`Opening ${fileLink.dataset.file}`);
  }
});

/*  Approve / reject confirmation */

const CONFIRM = {
  reject: {
    title: "Reject Request?",
    description: "You are about to permanently delete the following request.\nThis action cannot be undone.",
    noticeTitle: "Warning!",
    noticeText: "Request will be rejected and will be permanently removed from the system.",
    confirmLabel: "Delete Permanently",
    toast: (name) => `Request from ${name} rejected`,
  },
  approve: {
    title: "Approve Request?",
    description: "You are about to approve the following request.\nPlease review the details before continuing.",
    noticeTitle: "Note",
    noticeText: "Request will be approved and removed from the pending list.",
    confirmLabel: "Approve",
    toast: (name) => `Request from ${name} approved`,
  },
};

const confirmModal = document.getElementById("confirm-modal");
const confirmDialog = confirmModal.querySelector(".confirm-dialog");
const confirmOk = document.getElementById("confirm-ok");
const confirmCancel = document.getElementById("confirm-cancel");

let pending = null; // { action, table, id, trigger }

function openConfirm(action, table, id, trigger) {
  const item = TABLES[table].data.find((r) => r.id === id);
  const cfg = CONFIRM[action];
  if (!item || !cfg) return;

  pending = { action, table, id, trigger };

  confirmModal.classList.toggle("is-approve", action === "approve");
  confirmModal.classList.toggle("is-reject", action === "reject");

  document.getElementById("confirm-title").textContent = cfg.title;
  document.getElementById("confirm-desc").textContent = cfg.description;
  document.getElementById("confirm-notice-title").textContent = cfg.noticeTitle;
  document.getElementById("confirm-notice-text").textContent = cfg.noticeText;
  confirmOk.textContent = cfg.confirmLabel;

  document.getElementById("confirm-name").textContent = item.requester;
  document.getElementById("confirm-date").textContent = `Request Date - ${item.date}`;

  // Immediate family requests also have a proxy
  const proxyEl = document.getElementById("confirm-proxy");
  proxyEl.hidden = item.proxy === undefined;
  proxyEl.textContent = item.proxy === undefined ? "" : `Proxy - ${item.proxy}`;

  confirmModal.classList.add("is-open");
  confirmModal.setAttribute("aria-hidden", "false");
  document.body.classList.add("confirm-open");

  // Start on Cancel so a stray Enter key never deletes anything
  confirmCancel.focus();
}

function closeConfirm(restoreFocus = true) {
  confirmModal.classList.remove("is-open");
  confirmModal.setAttribute("aria-hidden", "true");
  document.body.classList.remove("confirm-open");

  const trigger = pending && pending.trigger;
  pending = null;
  if (restoreFocus && trigger && document.contains(trigger)) trigger.focus();
}

function submitConfirm() {
  if (!pending) return;

  const { action, table, id } = pending;
  const t = TABLES[table];
  const index = t.data.findIndex((r) => r.id === id);
  if (index === -1) {
    closeConfirm();
    return;
  }

  // TODO: when you have a backend, send the request here first, e.g.
  // await fetch("/iBHIMS/...", { method: "POST", body: JSON.stringify({ id, action }) });
  // and only remove the row below once it succeeds.
  const [item] = t.data.splice(index, 1);

  closeConfirm(false);
  renderTable(table);
  showToast(CONFIRM[action].toast(item.requester));

  const next = t.body.querySelector(".icon-btn");
  if (next) next.focus();
}

confirmOk.addEventListener("click", submitConfirm);

// Backdrop, X button and Cancel all carry data-confirm-close
confirmModal.addEventListener("click", (e) => {
  if (e.target.closest("[data-confirm-close]")) closeConfirm();
});

document.addEventListener("keydown", (e) => {
  if (!confirmModal.classList.contains("is-open")) return;

  if (e.key === "Escape") {
    e.preventDefault();
    closeConfirm();
    return;
  }

  // Keep Tab inside the dialog
  if (e.key === "Tab") {
    const focusable = [...confirmDialog.querySelectorAll("button")];
    const first = focusable[0];
    const last = focusable[focusable.length - 1];
    if (e.shiftKey && document.activeElement === first) {
      e.preventDefault();
      last.focus();
    } else if (!e.shiftKey && document.activeElement === last) {
      e.preventDefault();
      first.focus();
    }
  }
});


renderTable("personal");
renderTable("family");
renderOverview();