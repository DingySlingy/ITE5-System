/**
 * api.js — Fetch wrappers for the QuestForm API
 */

const API = {
  /**
   * POST to an endpoint with FormData or plain object.
   * Always injects the CSRF token automatically.
   */
  async post(url, data = {}) {
    const form = new FormData();
    // Attach CSRF token from meta tag
    const csrf = document.querySelector('meta[name="csrf-token"]')?.content ?? '';
    form.append('csrf_token', csrf);

    for (const [key, value] of Object.entries(data)) {
      if (Array.isArray(value)) {
        value.forEach(v => form.append(`${key}[]`, v));
      } else {
        form.append(key, value);
      }
    }

    const res = await fetch(url, { method: 'POST', body: form });
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
  },

  /**
   * GET request with query parameters.
   */
  async get(url, params = {}) {
    const qs  = new URLSearchParams(params).toString();
    const res = await fetch(qs ? `${url}?${qs}` : url);
    if (!res.ok) throw new Error(`HTTP ${res.status}`);
    return res.json();
  },

  /** Check username availability (debounced externally). */
  checkUsername(username) {
    return API.get('/gamified-form/api/check-username.php', { username });
  },

  /** Submit a single form step. */
  submitStep(step, data) {
    return API.post('/gamified-form/api/submit-step.php', { step, ...data });
  },
};
