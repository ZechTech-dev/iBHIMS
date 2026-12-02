(() => {
  let lastSent = 0, checking = false, trailingActivity;
  async function check(activity = false) {
    if (checking) return;
    checking = true;
    try {
      const response = await fetch('/iBHIMS/Api/session.php', {
        method: activity ? 'POST' : 'GET', credentials: 'same-origin', cache: 'no-store'
      });
      if (response.status === 401) {
        window.location.replace('/iBHIMS/auth/login.php?expired=1');
        return;
      }
      if (response.ok && activity) lastSent = Date.now();
    } catch (error) {
      // A temporary network failure does not extend the server's inactivity deadline.
    } finally { checking = false; }
  }
  function activity(event) {
    if (!event.isTrusted || document.hidden) return;
    clearTimeout(trailingActivity);
    if (Date.now() - lastSent >= 15000) check(true);
    // Capture the final interaction instead of losing it inside the throttle window.
    trailingActivity = setTimeout(() => check(true), 1000);
  }
  ['pointerdown', 'pointermove', 'keydown', 'scroll', 'touchstart'].forEach(name =>
    document.addEventListener(name, activity, {passive: true}));
  setInterval(() => check(), 10000);
  window.addEventListener('pageshow', () => check());
  document.addEventListener('visibilitychange', () => { if (!document.hidden) check(); });
  check();
})();
