async function fetchDashboardData() {
  const response = await fetch("/iBHIMS/Api/dashboard.php", {
    headers: { Accept: "application/json" },
    credentials: "same-origin",
    cache: "no-store",
  });
  const data = await response.json();
  if (!response.ok || !data.success) {
    throw new Error(data.message || "Unable to load dashboard data.");
  }
  return data;
}

async function fetchDashboardInventory() {
  const response = await fetch("/iBHIMS/Api/dashboard-inventory.php", {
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
  document.getElementById("patients-today").textContent = stats.today;
  document.getElementById("patients-this-week").textContent = stats.this_week;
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
    list.innerHTML = '<div class="empty-state compact">No recent consultations.</div>';
    return;
  }

  list.innerHTML = consultations
    .map(
      (c) => {
        const date = new Date(`${c.consultation_date.replace(" ", "T")}+08:00`);
        const dateLabel = date.toLocaleDateString("en-US", { month: "long", day: "numeric", year: "numeric", timeZone: "Asia/Manila" });
        const timeLabel = date.toLocaleTimeString("en-US", { hour: "numeric", minute: "2-digit", timeZone: "Asia/Manila" });
        return `
    <div class="consultation-row">
      <svg viewBox="0 0 24 24"width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
       <rect x="3"y="4" width="18" height="18" rx="2"></rect>
         <path d="M16 2v4M8 2v4M3 10h18"></path>
       </svg>
      <div class="consultation-info">
        <strong>${escapeHtml(c.patient_name)}</strong>
        <span>${escapeHtml(dateLabel)} &middot; ${escapeHtml(timeLabel)}</span>
      </div>
      <span class="today-badge">${escapeHtml(c.service_name)}</span>
    </div>
  `;
      },
    )
    .join("");
}

function renderInventory(items) {
  const body = document.getElementById("inventory-body");

  if (!items.length) {
    body.innerHTML = '<tr><td colspan="4" class="table-empty">No medicines in inventory yet.</td></tr>';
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
      (item) => {
        const generic = item.generic_name && item.generic_name !== "Not Stated"
          ? `<span class="inventory-generic">${escapeHtml(item.generic_name)}</span>`
          : "";
        const addedDate = item.created_at?.slice(0, 10);
        const dateLabel = addedDate
          ? new Date(`${addedDate}T00:00:00`).toLocaleDateString("en-US", {
              month: "short", day: "numeric", year: "numeric",
            })
          : "Date unavailable";
        return `
    <tr>
      <td><span class="inventory-medicine-name">${escapeHtml(item.medicine_name)}</span>${generic}</td>
      <td><time datetime="${escapeHtml(addedDate || "")}">${escapeHtml(dateLabel)}</time></td>
      <td><span class="inventory-stock-quantity">${Number(item.stock_units).toLocaleString()}</span><span class="inventory-stock-unit">${escapeHtml(item.unit || "units")}</span></td>
      <td><span class="status-pill ${statusClass[item.status] || ""}">${escapeHtml(item.status)}</span></td>
    </tr>
  `;
      },
    )
    .join("");
}

async function loadRecentInventory() {
  const card = document.querySelector(".inventory-card");
  card.setAttribute("aria-busy", "true");

  try {
    const data = await fetchDashboardInventory();
    renderInventory(data.inventory);
  } catch (error) {
    console.error("Failed to load dashboard inventory.", error);
    document.getElementById("inventory-body").innerHTML =
      '<tr><td colspan="4" class="table-empty">Unable to load inventory. Please refresh the page.</td></tr>';
  } finally {
    card.setAttribute("aria-busy", "false");
  }
}

function renderServiceOverview(services) {
  const donut = document.getElementById("service-donut");
  const types = [
    { key: "blood sugar", id: "service-blood-sugar", color: "var(--service-blood)" },
    { key: "prescription", id: "service-prescription", color: "var(--service-prescription)" },
    { key: "pre natal", id: "service-prenatal", color: "var(--service-prenatal)" },
    { key: "family planning", id: "service-family-planning", color: "var(--service-family)" },
    { key: "child immunization", id: "service-child-immunization", color: "var(--service-immunization)" },
  ];
  const counts = new Map(types.map((type) => [type.key, 0]));

  services.forEach((service) => {
    const name = String(service.name).toLowerCase().replace(/[^a-z0-9]+/g, " ").trim();
    const key = name.startsWith("pre natal") ? "pre natal" : name;
    if (counts.has(key)) counts.set(key, counts.get(key) + Number(service.total));
  });

  const total = [...counts.values()].reduce((sum, count) => sum + count, 0);
  document.getElementById("service-total").textContent = total.toLocaleString();
  donut.setAttribute("aria-label", `${total} consultations by service this month`);

  let cursor = 0;
  const stops = [];
  types.forEach((type) => {
    const count = counts.get(type.key);
    const percent = total ? (count / total) * 100 : 0;
    document.getElementById(type.id).textContent = `${count.toLocaleString()} (${Math.round(percent)}%)`;
    if (count) {
      stops.push(`${type.color} ${cursor}% ${cursor + percent}%`);
      cursor += percent;
    }
  });
  donut.style.background = total ? `conic-gradient(${stops.join(", ")})` : "#eeeeee";
}

function renderEmployees(employees) {
  const body = document.getElementById("employees-body");
  if (!body) return;

  if (!employees.length) {
    body.innerHTML = '<tr><td colspan="3" class="table-empty">No employee records.</td></tr>';
    return;
  }

  body.innerHTML = employees
    .map(
      (e) => `
    <tr>
      <td>${escapeHtml(e.name)}</td>
      <td>${escapeHtml(e.position)}</td>
      <td><span class="status-pill ${e.status.toLowerCase()}">${escapeHtml(e.status)}</span></td>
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

      closeModal();
      AppToast.show(result.message || "Landing page photos updated.");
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
  loadRecentInventory();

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
    renderStats(data.patients);
    renderConsultations(data.recent_consultations);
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
