(() => {
  const password = document.getElementById("password");
  const toggle = document.getElementById("password-toggle");
  if (!password || !toggle) return;

  toggle.addEventListener("click", () => {
    const visible = password.type === "password";
    password.type = visible ? "text" : "password";
    toggle.classList.toggle("is-visible", visible);
    const label = visible ? "Hide password" : "Show password";
    toggle.setAttribute("aria-label", label);
    toggle.title = label;
  });
})();
