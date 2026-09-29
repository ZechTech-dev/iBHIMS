const MOCK_DASHBOARD_DATA = {
  stats: {
    patientsToday: 12,
    patientsThisWeek: 54,
  },

  consultations: [
    { patient: "Joseph Meman", date: "August 15, 2026", time: "12:59 PM", badge: "Today" },
    { patient: "Ana Reyes", date: "August 15, 2026", time: "1:30 PM", badge: "Today" },
    { patient: "Marco Santos", date: "August 20, 2026", time: "9:00 AM", badge: "In 5 days" },
    { patient: "Liza Cruz", date: "August 18, 2026", time: "3:15 PM", badge: "In 3 days" },
  ],

  services: [
    { label: "Prenatal Check-up", count: 62, color: "#2e8b57" },
    { label: "Child Immunization", count: 48, color: "#f2a83c" },
    { label: "Blood Sugar Check", count: 39, color: "#e05656" },
    { label: "General Consultation", count: 20, color: "#2e6fdb" },
  ],

  employees: [
    { name: "Ana Reyes", purok: "Purok Singuelas", status: "active" },
    { name: "Marco Santos", purok: "Maligaya East", status: "inactive" },
    { name: "Liza Cruz", purok: "Ramirez", status: "inactive" },
    { name: "Ramon Garcia", purok: "Maligaya East", status: "active" },
  ],
};

async function fetchDashboardData() {
  return MOCK_DASHBOARD_DATA;
}

let inventoryRequestId = 0;

async function fetchDashboardInventory(page) {
  const url = new URL("/iBHIMS/Api/dashboard-inventory.php", window.location.origin);
  url.searchParams.set("page", String(page));
  const response = await fetch(url.toString(), {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
    cache: "no-store",
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || "Unable to load inventory.");
  }
  return data;
}

async function fetchDashboardProfile() {
  const response = await fetch("/iBHIMS/Api/get-profile.php", {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
    cache: "no-store",
  });
  const profile = await response.json();
  if (!response.ok) throw new Error(profile.error || "Unable to load profile.");
  return profile;
}

function renderWelcome(profile) {
  const name =
    [profile.first_name, profile.last_name].filter(Boolean).join(" ") || profile.username || "User";
  document.getElementById("dashboard-user-name").textContent = name;
  document.getElementById("dashboard-user-role").textContent = profile.role_name || "Staff";

  if (profile.avatar_url) {
    const avatar = document.querySelector(".profile-circle");
    const image = new Image();
    image.alt = "";
    image.onload = () => avatar.replaceChildren(image);
    image.src = profile.avatar_url;
  }
}

function renderStats(stats) {
  document.getElementById("patients-today").textContent = stats.patientsToday;
  document.getElementById("patients-this-week").textContent = stats.patientsThisWeek;
}

function renderDateTime() {
  const now = new Date();
  const dateEl = document.getElementById("dashboard-date");
  const timeEl = document.getElementById("dashboard-time");

  dateEl.textContent = now
    .toLocaleDateString("en-US", {
      month: "long",
      day: "numeric",
      year: "numeric",
    })
    .toUpperCase();

  timeEl.textContent = now.toLocaleTimeString("en-US", { hour12: false });
}

function renderConsultations(consultations) {
  const list = document.getElementById("consultations-list");

  if (!consultations.length) {
    list.innerHTML = '<div class="empty-state compact">No upcoming consultations.</div>';
    return;
  }

  list.innerHTML = consultations
    .map(
      (c) => `
    <div class="consultation-row">
      <svg viewBox="0 0 24 24"width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
       <rect x="3"y="4" width="18" height="18" rx="2"></rect>
         <path d="M16 2v4M8 2v4M3 10h18"></path>
       </svg>
      <div class="consultation-info">
        <strong>${escapeHtml(c.patient)}</strong>
        <span>${escapeHtml(c.date)} &middot; ${escapeHtml(c.time)}</span>
      </div>
      <span class="today-badge">${escapeHtml(c.badge)}</span>
    </div>
  `,
    )
    .join("");
}

function renderInventory(items) {
  const body = document.getElementById("inventory-body");

  if (!items.length) {
    body.innerHTML = '<tr><td colspan="2" class="table-empty">No inventory records.</td></tr>';
    return;
  }

  const statusClass = {
    "In Stock": "in-stock",
    "Low Stock": "low-stock",
    "Out of Stock": "out-of-stock",
    Expired: "expired",
  };

  body.innerHTML = items
    .map(
      (item) => `
    <tr>
      <td>${escapeHtml(item.medicine_name)}</td>
      <td><span class="status-pill ${statusClass[item.status] || ""}">${escapeHtml(item.status)}</span></td>
    </tr>
  `,
    )
    .join("");
}

function renderInventoryPagination(pagination) {
  const controls = document.getElementById("inventory-pagination");
  const page = Number(pagination.page);
  const pages = Number(pagination.total_pages);
  controls.hidden = Number(pagination.total) === 0;
  controls.dataset.page = String(page);
  document.getElementById("inventory-page-info").textContent = `Page ${page} of ${pages}`;
  controls.querySelector('[data-direction="previous"]').disabled = page <= 1;
  controls.querySelector('[data-direction="next"]').disabled = page >= pages;
}

async function loadInventoryPage(page) {
  const requestId = ++inventoryRequestId;
  const card = document.querySelector(".inventory-card");
  const controls = document.getElementById("inventory-pagination");
  card.setAttribute("aria-busy", "true");
  controls.querySelectorAll("button").forEach((button) => {
    button.disabled = true;
  });

  try {
    const data = await fetchDashboardInventory(page);
    if (requestId !== inventoryRequestId) return;
    renderInventory(data.inventory);
    renderInventoryPagination(data.inventory_pagination);
  } catch (error) {
    if (requestId !== inventoryRequestId) return;
    console.error("Failed to load dashboard inventory.", error);
    document.getElementById("inventory-body").innerHTML =
      '<tr><td colspan="2" class="table-empty">Unable to load inventory. Please refresh the page.</td></tr>';
    controls.hidden = true;
  } finally {
    if (requestId === inventoryRequestId) card.setAttribute("aria-busy", "false");
  }
}

function renderServiceOverview(services) {
  const donut = document.getElementById("service-donut");
  const legend = document.getElementById("service-legend");

  if (!services.length) {
    donut.classList.add("is-empty");
    donut.style.background = "none";
    legend.innerHTML = '<li class="empty-state compact">No consultations recorded this month.</li>';
    return;
  }

  donut.classList.remove("is-empty");

  const total = services.reduce((sum, s) => sum + s.count, 0);

  // Build the conic-gradient stops for the donut ring
  let cursor = 0;
  const stops = services
    .map((s) => {
      const start = cursor;
      const pct = total ? (s.count / total) * 100 : 0;
      cursor += pct;
      return `${s.color} ${start}% ${cursor}%`;
    })
    .join(", ");
  donut.style.background = `conic-gradient(${stops})`;

  // Build the legend, plus a running total row
  const rows = services
    .map((s) => {
      const pct = total ? Math.round((s.count / total) * 100) : 0;
      return `
      <li class="legend-row">
        <span class="legend-dot" style="background:${s.color}"></span>
        <span class="legend-label">${escapeHtml(s.label)}</span>
        <span class="legend-value">${s.count} (${pct}%)</span>
      </li>
    `;
    })
    .join("");

  legend.innerHTML =
    rows +
    `
    <li class="legend-row legend-total">
      <span class="legend-label">Total Consultations</span>
      <span class="legend-value">${total}</span>
    </li>
  `;
}

function renderEmployees(employees) {
  const body = document.getElementById("employees-body");

  if (!employees.length) {
    body.innerHTML = '<tr><td colspan="3" class="table-empty">No employee records.</td></tr>';
    return;
  }

  const statusLabel = { active: "Active", inactive: "Inactive" };

  body.innerHTML = employees
    .map(
      (e) => `
    <tr>
      <td>${escapeHtml(e.name)}</td>
      <td>${escapeHtml(e.purok)}</td>
      <td><span class="status-pill ${e.status}">${statusLabel[e.status] || e.status}</span></td>
    </tr>
  `,
    )
    .join("");
}

function escapeHtml(str) {
  const div = document.createElement("div");
  div.textContent = str;
  return div.innerHTML;
}

function showDashboardMessage(text) {
  const box = document.getElementById("dashboard-message");
  document.getElementById("dashboard-message-text").textContent = text;
  box.hidden = false;
}

function setupLandingPhotoManager() {
  const byId = (id) => document.getElementById(id);
  const openButton = byId("manage-landing-photos-button");
  const overlay = byId("landing-photos-overlay");
  const form = byId("landing-photos-form");

  if (!openButton || !overlay || !form) return;

  const closeButton = byId("landing-photos-close");
  const cancelButton = byId("landing-photos-cancel");
  const saveButton = byId("landing-photos-save");
  const status = byId("landing-photo-status");
  const fixedGrid = byId("landing-fixed-photo-grid");
  const galleryList = byId("landing-gallery-list");
  const newGalleryInput = byId("new-gallery-photos");
  const newPreview = byId("landing-new-preview");
  const photoApi = "/iBHIMS/Api/landing-page-photos.php";
  const removedGallery = new Set();
  let currentGalleryCount = 0;

  const fixedPhotos = [
    { field: "hero_background", label: "Hero Background" },
    { field: "health_center_photo", label: "Health Center Photo" },
    { field: "projects_banner", label: "Projects Banner" },
  ];

  function showStatus(message, success = false) {
    status.textContent = message;
    status.classList.toggle("success", success);
    status.hidden = message === "";
  }

  function previewSelectedFile(input, image) {
    const file = input.files && input.files[0];
    if (!file) return;

    const reader = new FileReader();
    reader.addEventListener("load", () => {
      image.src = reader.result;
    });
    reader.readAsDataURL(file);
  }

  function createFileInput(name, image) {
    const input = document.createElement("input");
    input.type = "file";
    input.name = name;
    input.accept = "image/jpeg,image/png,image/webp";
    input.addEventListener("change", () => previewSelectedFile(input, image));
    return input;
  }

  function renderFixedPhotos(photos) {
    fixedGrid.replaceChildren();

    fixedPhotos.forEach((item) => {
      const card = document.createElement("div");
      card.className = "landing-photo-card";

      const image = document.createElement("img");
      image.className = "landing-photo-preview";
      image.src = photos[item.field];
      image.alt = `${item.label} preview`;

      const body = document.createElement("div");
      body.className = "landing-photo-card-body";

      const label = document.createElement("strong");
      label.textContent = item.label;
      body.append(label, createFileInput(item.field, image));
      card.append(image, body);
      fixedGrid.appendChild(card);
    });
  }

  function renderGallery(gallery) {
    galleryList.replaceChildren();
    removedGallery.clear();
    currentGalleryCount = gallery.length;

    gallery.forEach((photo, index) => {
      const item = document.createElement("div");
      item.className = "landing-gallery-item";
      item.dataset.photoId = photo.id;

      const image = document.createElement("img");
      image.className = "landing-photo-preview";
      image.src = photo.path;
      image.alt = `Project gallery photo ${index + 1}`;

      const details = document.createElement("div");
      details.className = "landing-gallery-details";

      const label = document.createElement("strong");
      label.textContent = `Gallery Photo ${index + 1}`;
      const input = createFileInput(`gallery_replace_${photo.id}`, image);
      details.append(label, input);

      const remove = document.createElement("button");
      remove.type = "button";
      remove.className = "landing-remove-photo";
      remove.textContent = "Remove";
      remove.addEventListener("click", () => {
        removedGallery.add(photo.id);
        currentGalleryCount = Math.max(0, currentGalleryCount - 1);
        item.remove();
        showStatus("");
      });

      item.append(image, details, remove);
      galleryList.appendChild(item);
    });
  }

  function renderNewPhotoPreviews() {
    newPreview.replaceChildren();
    const files = Array.from(newGalleryInput.files || []);

    if (currentGalleryCount + files.length > 12) {
      showStatus("The project gallery can contain up to 12 photos.");
    } else {
      showStatus("");
    }

    files.forEach((file, index) => {
      const reader = new FileReader();
      reader.addEventListener("load", () => {
        const image = document.createElement("img");
        image.src = reader.result;
        image.alt = `New gallery photo ${index + 1}`;
        newPreview.appendChild(image);
      });
      reader.readAsDataURL(file);
    });
  }

  async function loadPhotos() {
    showStatus("Loading landing page photos...");
    fixedGrid.replaceChildren();
    galleryList.replaceChildren();
    newPreview.replaceChildren();
    form.reset();

    try {
      const response = await fetch(photoApi, {
        credentials: "same-origin",
        cache: "no-store",
        headers: { Accept: "application/json" },
      });
      const data = await response.json();
      if (!response.ok || !data.success) {
        throw new Error(data.message || "Unable to load landing page photos.");
      }

      renderFixedPhotos(data.photos);
      renderGallery(data.photos.project_gallery || []);
      showStatus("");
    } catch (error) {
      showStatus(error.message || "Unable to load landing page photos.");
    }
  }

  function openModal() {
    overlay.classList.add("open");
    overlay.setAttribute("aria-hidden", "false");
    document.body.classList.add("modal-open");
    openButton.setAttribute("aria-expanded", "true");
    loadPhotos();
    closeButton.focus();
  }

  function closeModal() {
    overlay.classList.remove("open");
    overlay.setAttribute("aria-hidden", "true");
    document.body.classList.remove("modal-open");
    openButton.setAttribute("aria-expanded", "false");
    form.reset();
    removedGallery.clear();
    newPreview.replaceChildren();
    showStatus("");
    openButton.focus();
  }

  openButton.setAttribute("aria-haspopup", "dialog");
  openButton.setAttribute("aria-expanded", "false");
  openButton.addEventListener("click", openModal);
  closeButton.addEventListener("click", closeModal);
  cancelButton.addEventListener("click", closeModal);
  newGalleryInput.addEventListener("change", renderNewPhotoPreviews);

  overlay.addEventListener("click", (event) => {
    if (event.target === overlay) closeModal();
  });

  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && overlay.classList.contains("open")) {
      closeModal();
    }
  });

  form.addEventListener("submit", async (event) => {
    event.preventDefault();

    const newFiles = Array.from(newGalleryInput.files || []);
    if (currentGalleryCount + newFiles.length > 12) {
      showStatus("The project gallery can contain up to 12 photos.");
      return;
    }
    if (currentGalleryCount + newFiles.length < 1) {
      showStatus("Keep at least one photo in the project gallery.");
      return;
    }

    const tooLarge = Array.from(form.querySelectorAll('input[type="file"]'))
      .flatMap((input) => Array.from(input.files || []))
      .some((file) => file.size > 5 * 1024 * 1024);
    if (tooLarge) {
      showStatus("Each image must be 5 MB or smaller.");
      return;
    }

    const data = new FormData(form);
    data.set("remove_gallery", Array.from(removedGallery).join(","));
    saveButton.disabled = true;
    cancelButton.disabled = true;
    showStatus("Saving landing page photos...");

    try {
      const response = await fetch(photoApi, {
        method: "POST",
        body: data,
        credentials: "same-origin",
        headers: { Accept: "application/json" },
      });
      const result = await response.json();
      if (!response.ok || !result.success) {
        throw new Error(result.message || "Unable to save landing page photos.");
      }

      const dashboardMessage = byId("dashboard-message");
      const dashboardMessageText = byId("dashboard-message-text");
      dashboardMessageText.textContent = result.message || "Landing page photos updated.";
      dashboardMessage.replaceChildren(dashboardMessageText);
      dashboardMessage.hidden = false;
      closeModal();
    } catch (error) {
      showStatus(error.message || "Unable to save landing page photos.");
    } finally {
      saveButton.disabled = false;
      cancelButton.disabled = false;
    }
  });
}

async function initDashboard() {
  setupLandingPhotoManager();
  // Live clock ticks regardless of data-load success
  renderDateTime();
  setInterval(renderDateTime, 1000);

  const content = document.getElementById("dashboard-content");
  const inventoryControls = document.getElementById("inventory-pagination");
  inventoryControls.addEventListener("click", (event) => {
    const button = event.target.closest("button[data-direction]");
    if (!button || button.disabled) return;
    const nextPage =
      Number(inventoryControls.dataset.page) + (button.dataset.direction === "next" ? 1 : -1);
    loadInventoryPage(nextPage);
  });
  loadInventoryPage(1);

  const profilePromise = fetchDashboardProfile()
    .then(renderWelcome)
    .catch((err) => {
      console.error("Failed to load dashboard profile.", err);
      document.getElementById("dashboard-user-name").textContent = "User";
      document.getElementById("dashboard-user-role").textContent = "Profile unavailable";
      showDashboardMessage("Could not load your profile. Please refresh the page.");
    });

  try {
    const data = await fetchDashboardData();
    renderStats(data.stats);
    renderConsultations(data.consultations);
    renderServiceOverview(data.services);
    renderEmployees(data.employees);
  } catch (err) {
    console.error("Failed to load dashboard data.", err);
    showDashboardMessage("Could not load dashboard data. Please refresh the page.");
  } finally {
    await profilePromise;
    content.setAttribute("aria-busy", "false");
  }
}

initDashboard();
