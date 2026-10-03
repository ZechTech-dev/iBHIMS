// Manage notifications.
(() => {
  const notificationToggle = document.querySelector("#notification-toggle");
  const notificationPanel = document.querySelector("#notifs");
  const notificationList = document.querySelector("#notif-list");
  const notificationBadge = document.querySelector("#notification-badge");
  const refreshButton = document.querySelector("#notif-refresh");
  const closeButton = document.querySelector("#notif-close");
  const total = document.querySelector("#notif-total");
  const status = document.querySelector("#notif-status");
  const filters = [...document.querySelectorAll("[data-notif-filter]")];
  let selectedFilter = "all";
  let notifications = [];
  let loading = false;
  let loaded = false;
  const dismissedKey = `ibhims-dismissed-activity-${notificationPanel?.dataset.userId || "0"}`;
  const handledKey = `ibhims-handled-medicine-${notificationPanel?.dataset.userId || "0"}`;
  const readStoredIds = (key, pattern) => {
    try {
      const ids = JSON.parse(window.localStorage.getItem(key) || "[]");
      return new Set(Array.isArray(ids) ? ids.filter((id) => typeof id === "string" && pattern.test(id)) : []);
    } catch {
      return new Set();
    }
  };
  const readDismissed = () => readStoredIds(dismissedKey, /^activity-\d+$/);
  const readHandled = () => readStoredIds(handledKey, /^(?:activity|low-stock|expiring)-\d+$/);
  let dismissedNotifications = readDismissed();
  let handledMedicines = readHandled();
  const pendingMedicineIds = new Set();
  let medicineActionVersion = 0;

  const icons = {
    box: '<path d="m12 3 9 5-9 5-9-5 9-5Zm-9 5v9l9 5 9-5V8M12 13v9M7.5 5.5l9 5"/>',
    patient: '<circle cx="9" cy="7" r="3"/><path d="M3 20v-2a6 6 0 0 1 12 0v2m3-12v6m-3-3h6"/>',
    calendar: '<rect x="3" y="5" width="18" height="16" rx="3"/><path d="M7 3v4m10-4v4M3 11h18m-13 5 3 3 5-5"/>',
    clock: '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3 2"/>',
    alert: '<path d="m10.3 4-8 14A2 2 0 0 0 4 21h16a2 2 0 0 0 1.7-3l-8-14a2 2 0 0 0-3.4 0ZM12 9v4m0 4h.01"/>',
    bell: '<path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9M10 21h4"/>',
    arrow: '<path d="m9 5 7 7-7 7"/>',
  };
  const types = {
    "low-stock": { label: "Low stock", icon: "box" },
    expiring: { label: "Expiring soon", icon: "clock" },
    "inventory-activity": { label: "Inventory", icon: "box", activity: true },
    "patient-activity": { label: "Patients", icon: "patient", activity: true },
    "follow-up": { label: "Follow-up", icon: "calendar" },
    "follow-up-overdue": { label: "Overdue", icon: "alert" },
  };
  const isActivity = (notification) => !!types[notification.type]?.activity;
  const isMedicineNotification = (notification) =>
    notification.type === "inventory-activity" || notification.type === "low-stock" || notification.type === "expiring";
  const isMedicineAdded = (notification) => notification.type === "inventory-activity" && notification.action === "added";
  const isDismissible = (notification) => isActivity(notification) && (!isMedicineNotification(notification) || isMedicineAdded(notification));
  const updateBadge = () => {
    if (!notificationBadge) return;
    notificationBadge.textContent = notifications.length > 99 ? "99+" : String(notifications.length);
    notificationBadge.hidden = notifications.length === 0;
  };
  const dismissNotification = (notification) => {
    if (!isDismissible(notification) || !notification.id || dismissedNotifications.has(notification.id)) return;
    dismissedNotifications.add(notification.id);
    try {
      window.localStorage.setItem(dismissedKey, JSON.stringify([...dismissedNotifications]));
    } catch {
      // Keep the dismissed state for this page if browser storage is unavailable.
    }
    notifications = notifications.filter((item) => item.id !== notification.id);
    updateBadge();
  };
  const icon = (name, className = "notif-symbol") => {
    const element = document.createElement("span");
    element.className = className;
    element.setAttribute("aria-hidden", "true");
    element.innerHTML = `<svg viewBox="0 0 24 24">${icons[name] || icons.bell}</svg>`;
    return element;
  };
  const relativeTime = (date) => {
    const seconds = Math.max(0, (Date.now() - date.getTime()) / 1000);
    if (seconds < 60) return "Just now";
    if (seconds < 3600) return `${Math.floor(seconds / 60)} min ago`;
    if (seconds < 86400) return `${Math.floor(seconds / 3600)} hr ago`;
    if (seconds < 604800) return `${Math.floor(seconds / 86400)}d ago`;
    return date.toLocaleDateString("en-PH", { month: "short", day: "numeric", year: "numeric" });
  };

  function renderState(heading, detail, symbol = "bell") {
    const state = document.createElement("div");
    state.className = "notif-state";
    const title = document.createElement("strong");
    title.textContent = heading;
    const message = document.createElement("p");
    message.textContent = detail;
    state.append(icon(symbol), title, message);
    notificationList.replaceChildren(state);
  }

  // Root zoom is used by the shared text-size control. Keep the panel inside the screen.
  function fitPanel() {
    if (!notificationPanel) return;
    const scale = notificationPanel.offsetWidth
      ? notificationPanel.getBoundingClientRect().width / notificationPanel.offsetWidth : 1;
    const top = parseFloat(getComputedStyle(notificationPanel).top) * scale;
    const available = Math.max(0, (window.innerHeight - top - 12) / scale);
    notificationPanel.style.setProperty("--notif-height", `${available}px`);
  }

  // Close notifications.
  const closeNotifications = () => {
    notificationPanel?.classList.remove("is-open");
    notificationToggle?.setAttribute("aria-expanded", "false");
    notificationPanel?.setAttribute("aria-hidden", "true");
  };

  // Open notifications.
  const openNotifications = () => {
    notificationPanel?.classList.add("is-open");
    notificationToggle?.setAttribute("aria-expanded", "true");
    notificationPanel?.setAttribute("aria-hidden", "false");
    fitPanel();
    loadNotifications(!loaded);
  };

  // Render notifications.
  const renderNotifications = () => {
    if (!notificationList) return;
    const scrollTop = notificationList.scrollTop;
    const focusedKey = document.activeElement?.closest("[data-notif-key]")?.dataset.notifKey;
    notificationList.replaceChildren();
    const activity = notifications.filter(isActivity);
    const reminders = notifications.filter((notification) => !isActivity(notification));
    const counts = { all: notifications.length, activity: activity.length, reminders: reminders.length };
    document.querySelectorAll("[data-notif-count]").forEach((count) => {
      count.textContent = counts[count.dataset.notifCount];
    });
    filters.forEach((button) => button.setAttribute("aria-pressed", String(button.dataset.notifFilter === selectedFilter)));
    if (total) {
      total.textContent = notifications.length;
      total.hidden = !notifications.length;
    }
    if (!counts[selectedFilter]) {
      renderState(
        selectedFilter === "all" ? "You're all caught up" : `No ${selectedFilter} right now`,
        selectedFilter === "activity" ? "Changes to records will appear here." : "New updates will appear here automatically.",
      );
      return;
    }
    const groups = selectedFilter === "activity" ? [["Recent activity", activity]]
      : selectedFilter === "reminders" ? [["Reminders", reminders]]
      : [["Reminders", reminders], ["Recent activity", activity]];
    groups.forEach(([label, items]) => {
      if (!items.length) return;
      const section = document.createElement("div");
      section.className = "notif-section";
      const heading = document.createElement("h5");
      heading.className = "notif-section-title";
      heading.textContent = label;
      const count = document.createElement("span");
      count.textContent = items.length;
      heading.append(count);
      section.append(heading);
      items.forEach((notification) => {
        const style = types[notification.type] || { label: "Update", icon: "bell" };
        const item = document.createElement("a");
        item.className = `notif-item${types[notification.type] ? ` notif-${notification.type}` : ""}`;
        item.href = notification.href;
        item.dataset.notifKey = notification.id || `${notification.type}:${notification.title}`;
        if (isDismissible(notification)) {
          item.addEventListener("click", (event) => {
            const standardClick = event.button === 0 && !event.metaKey && !event.ctrlKey && !event.shiftKey && !event.altKey;
            if (standardClick) event.preventDefault();
            dismissNotification(notification);
            if (standardClick) {
              renderNotifications();
              window.location.assign(item.href);
            } else {
              window.setTimeout(renderNotifications, 0);
            }
          });
        }
        const copy = document.createElement("span");
        copy.className = "notif-copy";
        const title = document.createElement("strong");
        title.textContent = notification.title;
        const detail = document.createElement("span");
        detail.className = "notif-detail";
        detail.textContent = notification.message;
        const meta = document.createElement("span");
        meta.className = "notif-meta";
        const category = document.createElement("span");
        category.className = "notif-category";
        category.textContent = style.label;
        meta.append(category);
        if (notification.created_at) {
          const date = new Date(notification.created_at);
          if (!Number.isNaN(date.getTime())) {
            const time = document.createElement("time");
            time.dateTime = notification.created_at;
            time.title = date.toLocaleString("en-PH", {
              month: "short", day: "numeric", year: "numeric", hour: "numeric", minute: "2-digit",
            });
            time.textContent = relativeTime(date);
            time.setAttribute("aria-label", time.title);
            meta.append(time);
          }
        }
        copy.append(title, detail, meta);
        const arrow = icon("arrow", "notif-chevron");
        arrow.firstElementChild.classList.add("notif-arrow");
        item.append(icon(style.icon), copy, arrow);
        section.append(item);
      });
      notificationList.append(section);
    });
    notificationList.scrollTop = scrollTop;
    if (focusedKey) {
      [...notificationList.querySelectorAll("[data-notif-key]")]
        .find((item) => item.dataset.notifKey === focusedKey)?.focus({ preventScroll: true });
    }
  };

  // Load notifications.
  async function loadNotifications(showLoading = false) {
    if (!notificationList || loading) return;
    loading = true;
    const requestVersion = medicineActionVersion;
    notificationList.setAttribute("aria-busy", "true");
    if (refreshButton) refreshButton.disabled = true;
    if (status) status.textContent = "Updating…";
    if (showLoading && !loaded) renderState("Loading notifications", "Getting your latest activity and reminders.", "clock");
    try {
      const response = await fetch("/iBHIMS/Api/notifications.php", {
        headers: { Accept: "application/json" },
        credentials: "same-origin",
        cache: "no-store",
      });
      if (!response.ok) throw new Error("Unable to load notifications.");
      const data = await response.json();
      if (!data.success) throw new Error(data.message || "Unable to load notifications.");
      const latest = data.notifications || [];
      dismissedNotifications = new Set([...dismissedNotifications, ...readDismissed()]);
      const visibleIds = new Set(latest.filter(isDismissible).map((notification) => notification.id));
      dismissedNotifications = new Set([...dismissedNotifications].filter((id) => visibleIds.has(id)));
      handledMedicines = new Set([...handledMedicines, ...readHandled()]);
      const visibleMedicineIds = new Set(latest.filter(isMedicineNotification).map((notification) => notification.id));
      handledMedicines = new Set([...handledMedicines].filter((id) => visibleMedicineIds.has(id)));
      if (requestVersion === medicineActionVersion && pendingMedicineIds.size) {
        latest.filter((notification) => isMedicineNotification(notification) && pendingMedicineIds.has(String(notification.medicine_id)))
          .forEach((notification) => handledMedicines.add(notification.id));
        pendingMedicineIds.clear();
      }
      try {
        window.localStorage.setItem(dismissedKey, JSON.stringify([...dismissedNotifications]));
        window.localStorage.setItem(handledKey, JSON.stringify([...handledMedicines]));
      } catch {
        // The in-memory set still prevents duplicates during this page visit.
      }
      notifications = latest.filter((notification) =>
        !dismissedNotifications.has(notification.id)
        && (!isMedicineNotification(notification) || !handledMedicines.has(notification.id)));
      loaded = true;
      updateBadge();
      renderNotifications();
      if (status) status.textContent = "Updated just now";
    } catch (error) {
      if (!loaded) renderState("Couldn't load notifications", "Use the refresh button above to try again.", "alert");
      if (status) status.textContent = "Refresh failed. Try again.";
    } finally {
      loading = false;
      notificationList.setAttribute("aria-busy", "false");
      if (refreshButton) refreshButton.disabled = false;
      if (pendingMedicineIds.size && requestVersion !== medicineActionVersion) loadNotifications();
    }
  }

  notificationToggle?.addEventListener("click", () => {
    notificationToggle.getAttribute("aria-expanded") === "true"
      ? closeNotifications()
      : openNotifications();
  });
  refreshButton?.addEventListener("click", () => loadNotifications(true));
  closeButton?.addEventListener("click", () => {
    closeNotifications();
    notificationToggle?.focus();
  });
  filters.forEach((button) => button.addEventListener("click", () => {
    selectedFilter = button.dataset.notifFilter;
    if (loaded) renderNotifications();
    notificationList.scrollTop = 0;
  }));
  document.addEventListener("notifications:refresh", () => loadNotifications());
  document.addEventListener("notifications:medicine-handled", (event) => {
    const medicineId = String(event.detail?.medicineId ?? "");
    if (!/^[1-9]\d*$/.test(medicineId)) return;
    const matching = notifications.filter((notification) =>
      isMedicineNotification(notification) && String(notification.medicine_id) === medicineId);
    matching.forEach((notification) => handledMedicines.add(notification.id));
    if (matching.length) {
      try {
        window.localStorage.setItem(handledKey, JSON.stringify([...handledMedicines]));
      } catch {
        // Keep the handled state for this page if browser storage is unavailable.
      }
      notifications = notifications.filter((notification) => !matching.includes(notification));
      updateBadge();
      renderNotifications();
    }
    pendingMedicineIds.add(medicineId);
    medicineActionVersion++;
    loadNotifications();
  });
  document.addEventListener("visibilitychange", () => {
    if (!document.hidden) loadNotifications();
  });
  window.addEventListener("pageshow", (event) => {
    if (event.persisted) loadNotifications();
  });
  window.addEventListener("resize", fitPanel);
  new MutationObserver(fitPanel).observe(document.documentElement, { attributes: true, attributeFilter: ["style"] });
  window.setInterval(() => {
    if (!document.hidden) loadNotifications();
  }, 60000);
  document.addEventListener("click", (event) => {
    if (!notificationPanel?.contains(event.target) && !notificationToggle?.contains(event.target))
      closeNotifications();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape" && notificationPanel?.classList.contains("is-open")) {
      const restoreFocus = notificationPanel.contains(document.activeElement);
      closeNotifications();
      if (restoreFocus) notificationToggle?.focus();
    }
  });
  loadNotifications(true);
})();
