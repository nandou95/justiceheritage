(() => {
  if (window.__jhSessionGuard) {
    return;
  }
  window.__jhSessionGuard = true;

  const IDLE_MS = 10 * 60 * 1000;
  const originalFetch = window.fetch.bind(window);

  window.fetch = async function sessionGuardFetch(...args) {
    const response = await originalFetch(...args);
    if (response.status !== 401) {
      return response;
    }

    try {
      const data = await response.clone().json();
      if (data && data.code === "session_idle_timeout" && data.redirect) {
        window.location.assign(data.redirect);
      }
    } catch (_err) {
      // Non-JSON 401 responses are left to the caller.
    }

    return response;
  };

  let idleTimer = null;
  const armIdleReload = () => {
    window.clearTimeout(idleTimer);
    idleTimer = window.setTimeout(() => {
      window.location.reload();
    }, IDLE_MS);
  };

  ["click", "keydown", "pointerdown", "submit"].forEach((eventName) => {
    document.addEventListener(eventName, armIdleReload, true);
  });
  armIdleReload();
})();
