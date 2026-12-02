window.AppToast = (() => {
  const toast = document.getElementById("app-toast");
  let timer;

  function show(message, type = "success") {
    if (!toast || !message) return;
    toast.textContent = String(message);
    toast.classList.toggle("is-error", type === "error");
    toast.classList.add("show");
    clearTimeout(timer);
    timer = setTimeout(() => toast.classList.remove("show"), 3500);
  }

  if (toast?.dataset.message) {
    show(toast.dataset.message, toast.dataset.type);
  }

  return { show };
})();
