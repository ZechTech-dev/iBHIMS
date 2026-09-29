// Manage notifications.
(() => {
  const notificationToggle = document.querySelector("#notification-toggle");
  const notificationPanel = document.querySelector("#notifs");
  const notificationList = document.querySelector("#notif-list");
  const notificationBadge = document.querySelector("#notification-badge");
  const refreshButton = document.querySelector("#notif-refresh");
  let notifications = [];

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
    loadNotifications();
  };

  // Render notifications.
  const renderNotifications = () => {
    if (!notificationList) return;
    notificationList.replaceChildren();
    if (!notifications.length) {
      const empty = document.createElement("p");
      empty.className = "notif-empty";
      empty.textContent = "No new notifications.";
      notificationList.append(empty);
      return;
    }
    notifications.forEach((notification) => {
      const item = document.createElement("a");
      item.className = `notif-item notif-${notification.type}`;
      item.href = notification.href;
      const title = document.createElement("strong");
      title.textContent = notification.title;
      const detail = document.createElement("span");
      detail.textContent = notification.message;
      item.append(title, detail);
      notificationList.append(item);
    });
  };

  // Load notifications.
  async function loadNotifications() {
    if (!notificationList) return;
    notificationList.innerHTML = '<p class="notif-loading">Loading notifications…</p>';
    try {
      const response = await fetch("/iBHIMS/Api/notifications.php", {
        headers: { Accept: "application/json" },
      });
      if (!response.ok) throw new Error("Unable to load notifications.");
      const data = await response.json();
      if (!data.success) throw new Error(data.message || "Unable to load notifications.");
      notifications = data.notifications || [];
      if (notificationBadge) {
        notificationBadge.textContent =
          notifications.length > 99 ? "99+" : String(notifications.length);
        notificationBadge.hidden = notifications.length === 0;
      }
      renderNotifications();
    } catch (error) {
      notificationList.innerHTML =
        '<p class="notif-error">Notifications could not be loaded. Try again.</p>';
    }
  }

  notificationToggle?.addEventListener("click", () => {
    notificationToggle.getAttribute("aria-expanded") === "true"
      ? closeNotifications()
      : openNotifications();
  });
  refreshButton?.addEventListener("click", loadNotifications);
  document.addEventListener("click", (event) => {
    if (!notificationPanel?.contains(event.target) && !notificationToggle?.contains(event.target))
      closeNotifications();
  });
  document.addEventListener("keydown", (event) => {
    if (event.key === "Escape") closeNotifications();
  });
  loadNotifications();
})();
