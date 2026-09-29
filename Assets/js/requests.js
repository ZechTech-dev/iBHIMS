// Manage requests.

const personalRequests = [];
const familyRequests = [];

// Icons

const ICON_CHECK =
  '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="3.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 12l5 5L20 6"/></svg>';
const ICON_TRASH =
  '<svg viewBox="0 0 24 24" fill="currentColor" fill-rule="evenodd" aria-hidden="true"><path d="M9 3h6l1 1h4v2H4V4h4l1-1zM6 8h12l-1 12a2 2 0 0 1-2 2H9a2 2 0 0 1-2-2L6 8zm4 3v7h1.5v-7H10zm2.5 0v7H14v-7h-1.5z"/></svg>';

// Table configs

// Escape text before adding it to the page.
const escapeHtml = (str) =>
  String(str).replace(
    /[&<>"']/g,
    (c) => ({ "&": "&amp;", "<": "&lt;", ">": "&gt;", '"': "&quot;", "'": "&#39;" })[c],
  );

// Build the request action buttons.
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
    perPage: 10,
    total: 0,
    totalPages: 1,
    columns: 4,
    body: document.getElementById("personal-body"),
    info: document.getElementById("personal-info"),
    pager: document.getElementById("personal-pager"),
    count: document.getElementById("personal-count"),
    row: (r) => `
      <tr>
        <td class="name">${escapeHtml(r.requester)}</td>
        <td>${r.date}</td>
        <td><a class="file-link" href="../Api/request-file.php?id=${Number(r.id)}&amp;side=front" target="_blank" rel="noopener noreferrer">Front ID</a> · <a class="file-link" href="../Api/request-file.php?id=${Number(r.id)}&amp;side=back" target="_blank" rel="noopener noreferrer">Back ID</a></td>
        ${actionCell("personal", r.id, r.requester)}
      </tr>`,
  },
  family: {
    data: familyRequests,
    page: 1,
    perPage: 10,
    total: 0,
    totalPages: 1,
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
        <td><a class="file-link" href="../Api/request-file.php?id=${Number(r.id)}&amp;side=front" target="_blank" rel="noopener noreferrer">Front ID</a> · <a class="file-link" href="../Api/request-file.php?id=${Number(r.id)}&amp;side=back" target="_blank" rel="noopener noreferrer">Back ID</a></td>
        ${actionCell("family", r.id, r.requester)}
      </tr>`,
  },
};

// Rendering the requests

// Render one server-paginated request table.
function renderTable(key) {
  const t = TABLES[key];

  t.body.innerHTML = t.data.length
    ? t.data.map(t.row).join("")
    : `<tr><td class="empty" colspan="${t.columns}">No pending requests.</td></tr>`;

  if (window.Pagination) {
    Pagination.updateInfo(t.info, t.page, t.perPage, t.total, "items");
  }

  t.count.textContent = t.total;
  renderPager(key);
}

// Render pager with the shared pagination component.
function renderPager(key) {
  const t = TABLES[key];
  if (!window.Pagination) return;

  Pagination.render(t.pager, {
    page: t.page,
    totalPages: t.totalPages,
    onPageChange: (nextPage) => {
      t.page = nextPage;
      loadRequests();
    },
  });
}

// Render overview.
function renderOverview() {
  const personal = TABLES.personal.total;
  const family = TABLES.family.total;
  const total = personal + family;
  const personalPct = total ? Math.round((personal / total) * 100) : 0;
  const familyPct = total ? Math.round((family / total) * 100) : 0;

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

  // donut graph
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
      </div>`,
    )
    .join("");

  document.getElementById("legend").innerHTML =
    rows +
    `<div class="legend-total"><span class="label">Total Requests</span><span class="value">${total}</span></div>`;
}

// Events

let toastTimer;
// Show toast.
function showToast(message) {
  const el = document.getElementById("toast");
  if (!el) return;
  el.textContent = message;
  el.classList.add("show");
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => el.classList.remove("show"), 2200);
}

document.addEventListener("click", (e) => {
  // show confirm modal for approve nd reject
  const actionBtn = e.target.closest("[data-action]");
  if (actionBtn) {
    const { action, table, id } = actionBtn.dataset;
    openConfirm(action, table, Number(id), actionBtn);
    return;
  }
});

// confirmation boxes

const CONFIRM = {
  reject: {
    title: "Reject Request?",
    description:
      "You are about to decline the following request. The record will remain available for review.",
    noticeTitle: "Warning!",
    noticeText: "Request will be marked as declined and removed from the pending list.",
    confirmLabel: "Delete Permanently",
    toast: (name) => `Request from ${name} rejected`,
  },
  approve: {
    title: "Approve Request?",
    description:
      "You are about to approve the following request.\nPlease review the details before continuing.",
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

// Open confirm.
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

  confirmCancel.focus();
}

// Close confirm.
function closeConfirm(restoreFocus = true) {
  confirmModal.classList.remove("is-open");
  confirmModal.setAttribute("aria-hidden", "true");
  document.body.classList.remove("confirm-open");

  const trigger = pending && pending.trigger;
  pending = null;
  if (restoreFocus && trigger && document.contains(trigger)) trigger.focus();
}

// Submit confirm.
function submitConfirm() {
  if (!pending) return;

  const { action, table, id } = pending;
  const t = TABLES[table];
  const index = t.data.findIndex((r) => r.id === id);
  if (index === -1) {
    closeConfirm();
    return;
  }

  const item = t.data[index];
  confirmOk.disabled = true;

  fetch("../Api/request-api.php", {
    method: "POST",
    headers: { "Content-Type": "application/x-www-form-urlencoded" },
    body: new URLSearchParams({ id: String(id), action }),
  })
    .then((response) =>
      response.ok
        ? response.json()
        : response.json().then((data) => Promise.reject(new Error(data.error))),
    )
    .then(async () => {
      closeConfirm(false);
      await loadRequests();
      showToast(CONFIRM[action].toast(item.requester));
      const next = t.body.querySelector(".icon-btn");
      if (next) next.focus();
    })
    .catch((error) => showToast(error.message || "Unable to update request"))
    .finally(() => {
      confirmOk.disabled = false;
    });
}

confirmOk.addEventListener("click", submitConfirm);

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

// Apply pagination metadata returned by the centralized PHP Pagination class.
function applyPagination(key, meta) {
  const t = TABLES[key];
  const pagination = meta || {};

  t.page = Number(pagination.page) || 1;
  t.perPage = Number(pagination.per_page) || 10;
  t.total = Number(pagination.total_items) || 0;
  t.totalPages = Number(pagination.total_pages) || 1;
}

// Load the current page for both request tables.
async function loadRequests() {
  try {
    const params = new URLSearchParams({
      personal_page: String(TABLES.personal.page),
      family_page: String(TABLES.family.page),
    });

    const response = await fetch(`../Api/request-api.php?${params.toString()}`);
    const responseText = await response.text();
    let data;

    try {
      data = JSON.parse(responseText);
    } catch {
      throw new Error(`Request API returned an invalid response (HTTP ${response.status}).`);
    }

    if (!response.ok) {
      throw new Error(data.error || `Unable to load requests (HTTP ${response.status}).`);
    }

    personalRequests.splice(0, personalRequests.length, ...(data.personal || []));
    familyRequests.splice(0, familyRequests.length, ...(data.family || []));

    applyPagination("personal", data.personal_pagination);
    applyPagination("family", data.family_pagination);

    renderTable("personal");
    renderTable("family");
    renderOverview();
  } catch (error) {
    showToast(error.message);
  }
}

loadRequests();
