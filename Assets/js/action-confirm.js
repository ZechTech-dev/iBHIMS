window.AppConfirm = (() => {
  const overlay = document.getElementById("action-confirm-overlay");
  const box = overlay.querySelector("[role='dialog']");
  const title = document.getElementById("action-confirm-title");
  const message = document.getElementById("action-confirm-message");
  const error = document.getElementById("action-confirm-error");
  const cancel = document.getElementById("action-confirm-cancel");
  const closeButton = document.getElementById("action-confirm-close");
  const submit = document.getElementById("action-confirm-submit");
  const buttons = [closeButton, cancel, submit];
  let pending = null;
  let busy = false;

  function finish(confirmed) {
    if (!pending || busy) return;
    const { resolve, returnFocus, background } = pending;
    pending = null;
    overlay.hidden = true;
    document.body.classList.remove("app-confirm-open");
    background.forEach(([element, inert]) => { element.inert = inert; });
    if (returnFocus?.isConnected) returnFocus.focus();
    resolve(confirmed);
  }

  function open(options) {
    if (pending) return Promise.resolve(false);
    return new Promise((resolve) => {
      const background = [...document.body.children]
        .filter((element) => element !== overlay && element.id !== "app-toast" && !element.contains(overlay))
        .map((element) => [element, element.inert]);
      pending = { ...options, resolve, background, returnFocus: document.activeElement };
      title.textContent = options.title;
      message.textContent = options.message;
      submit.textContent = options.confirmText || "Confirm";
      submit.classList.toggle("is-danger", !!options.danger);
      error.hidden = true;
      error.textContent = "";
      background.forEach(([element]) => { element.inert = true; });
      overlay.hidden = false;
      document.body.classList.add("app-confirm-open");
      cancel.focus();
    });
  }

  submit.addEventListener("click", async () => {
    if (!pending || busy) return;
    busy = true;
    buttons.forEach((button) => { button.disabled = true; });
    box.setAttribute("aria-busy", "true");
    submit.textContent = pending.workingText || "Saving...";
    error.hidden = true;
    let completed = false;
    try {
      await pending.onConfirm();
      completed = true;
    } catch (failure) {
      error.textContent = failure.message || "Unable to complete this action. Please try again.";
      error.hidden = false;
    } finally {
      busy = false;
      buttons.forEach((button) => { button.disabled = false; });
      box.removeAttribute("aria-busy");
      submit.textContent = pending.confirmText || "Confirm";
    }
    if (completed) finish(true);
    else cancel.focus();
  });

  cancel.addEventListener("click", () => finish(false));
  closeButton.addEventListener("click", () => finish(false));
  overlay.addEventListener("click", (event) => {
    if (event.target === overlay) finish(false);
  });
  document.addEventListener("keydown", (event) => {
    if (!pending) return;
    if (event.key === "Escape") {
      event.preventDefault();
      event.stopImmediatePropagation();
      finish(false);
    }
    if (event.key === "Tab") {
      const available = buttons.filter((button) => !button.disabled);
      const first = available[0], last = available[available.length - 1];
      if (!available.length) event.preventDefault();
      else if (event.shiftKey && document.activeElement === first) {
        event.preventDefault();
        last.focus();
      } else if (!event.shiftKey && document.activeElement === last) {
        event.preventDefault();
        first.focus();
      }
    }
  }, true);

  return { open, get isOpen() { return !!pending; } };
})();
