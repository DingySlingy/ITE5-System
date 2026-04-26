/**
 * form.js — Multi-step wizard logic for QuestForm
 * Handles validation, AJAX submission, and animation triggers.
 */

const Form = (() => {
  // ── State ─────────────────────────────────────────────────────
  let currentStep  = 1;
  const totalSteps = 4;
  let userId       = null;
  let currentXp    = 0;

  // ── DOM helpers ───────────────────────────────────────────────
  const el    = id  => document.getElementById(id);
  const show  = id  => { const e = el(id); if(e) e.classList.add('active'); };
  const hide  = id  => { const e = el(id); if(e) e.classList.remove('active'); };
  const err   = (id, msg) => {
    const e = el(id);
    if (e) { e.textContent = msg; e.style.display = msg ? 'block' : 'none'; }
  };

  // ── Input field error helpers ─────────────────────────────────
  function setFieldError(inputId, errorId, message) {
    const input = el(inputId);
    if (input) {
      input.classList.toggle('input-error',   !!message);
      input.classList.toggle('input-success', !message && input.value.trim() !== '');
    }
    err(errorId, message);
  }

  // ── Step validators ───────────────────────────────────────────
  async function validateStep1() {
    let valid = true;

    const username = el('username').value.trim();
    if (username.length < 3 || !/^[a-zA-Z0-9_]+$/.test(username)) {
      setFieldError('username', 'err-username', 'Must be 3+ chars (letters, numbers, underscores).');
      valid = false;
    } else {
      setFieldError('username', 'err-username', '');
    }

    const email = el('email').value.trim();
    if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(email)) {
      setFieldError('email', 'err-email', 'Please enter a valid email.');
      valid = false;
    } else {
      setFieldError('email', 'err-email', '');
    }

    return valid;
  }

  function validateStep2() {
    const age = parseInt(el('age').value, 10);
    if (!age || age < 1 || age > 120) {
      setFieldError('age', 'err-age', 'Please enter a valid age (1–120).');
      return false;
    }
    setFieldError('age', 'err-age', '');
    return true;
  }

  function validateStep3() {
    const checked = document.querySelectorAll('.interest-chip.selected');
    const errEl   = el('err-interests');
    if (checked.length === 0) {
      if (errEl) errEl.textContent = 'Please select at least one interest.';
      return false;
    }
    if (errEl) errEl.textContent = '';
    return true;
  }

  function validateStep4() {
    const goal = el('goal').value.trim();
    if (goal.length < 10) {
      setFieldError('goal', 'err-goal', 'Please describe your goal (at least 10 characters).');
      return false;
    }
    setFieldError('goal', 'err-goal', '');
    return true;
  }

  // ── Collect step data ─────────────────────────────────────────
  function getStepData(step) {
    if (step === 1) return {
      username : el('username').value.trim(),
      email    : el('email').value.trim(),
    };
    if (step === 2) return {
      age      : el('age').value.trim(),
      location : el('location').value.trim(),
      persona  : document.querySelector('input[name="persona"]:checked')?.value ?? '',
    };
    if (step === 3) {
      const interests = [...document.querySelectorAll('.interest-chip.selected')]
        .map(c => c.dataset.value);
      return { interests };
    }
    if (step === 4) return {
      goal       : el('goal').value.trim(),
      motivation : document.querySelector('input[name="motivation"]:checked')?.value ?? '',
    };
    return {};
  }

  // ── Handle API response ───────────────────────────────────────
  function handleStepResponse(res) {
    if (!res.success) {
      el('form-error').textContent = res.message;
      return;
    }
    el('form-error').textContent = '';

    // Track user ID from step 1
    if (res.user_id) userId = res.user_id;

    // XP animation
    const gained = res.xp_gained ?? 0;
    if (gained > 0) {
      Animations.spawnXpPop(gained);
    }

    // Update XP badge
    currentXp = res.xp ?? currentXp;
    Animations.updateXpBadge(currentXp);

    // Achievement toast
    if (res.achievement) Animations.showAchievement(res.achievement);
    if (res.speed_badge) setTimeout(() => Animations.showAchievement(res.speed_badge), 1500);

    // Level-up overlay
    if (res.leveled_up) Animations.showLevelUp(res.level);

    // Redirect on completion
    if (res.complete) {
      Animations.confettiBurst();
      setTimeout(() => { window.location.href = res.redirect; }, 1800);
      return;
    }

    // Advance to next step
    goToStep(res.next_step ?? currentStep + 1);
  }

  // ── Navigate to step ──────────────────────────────────────────
  function goToStep(step) {
    hide(`step-${currentStep}`);
    currentStep = step;
    show(`step-${currentStep}`);

    Animations.updateProgress(currentStep, totalSteps);
    Animations.updateStepDots(currentStep, totalSteps);

    el(`step-${currentStep}`)?.querySelector('input, textarea')?.focus();
  }

  // ── Submit current step ───────────────────────────────────────
  async function submitCurrentStep() {
    const btn = el('btn-next');

    // Client-side validation
    let valid = false;
    if (currentStep === 1) valid = await validateStep1();
    if (currentStep === 2) valid = validateStep2();
    if (currentStep === 3) valid = validateStep3();
    if (currentStep === 4) valid = validateStep4();
    if (!valid) return;

    Animations.setButtonLoading(btn, true);

    try {
      const data = getStepData(currentStep);
      const res  = await API.submitStep(currentStep, data);
      handleStepResponse(res);
    } catch (e) {
      el('form-error').textContent = 'Network error. Please try again.';
    } finally {
      Animations.setButtonLoading(btn, false);
    }
  }

  // ── Interest chip toggle ──────────────────────────────────────
  function initChips() {
    document.querySelectorAll('.interest-chip').forEach(chip => {
      chip.addEventListener('click', () => {
        chip.classList.toggle('selected');
      });
    });
  }

  // ── Live username check (debounced) ───────────────────────────
  function initUsernameCheck() {
    let timer;
    const input = el('username');
    if (!input) return;

    input.addEventListener('input', () => {
      clearTimeout(timer);
      const val = input.value.trim();
      if (val.length < 3) return;

      timer = setTimeout(async () => {
        try {
          const res = await API.checkUsername(val);
          if (!res.available) {
            setFieldError('username', 'err-username', 'Username already taken.');
          } else {
            setFieldError('username', 'err-username', '');
          }
        } catch (_) { /* silent */ }
      }, 500);
    });
  }

  // ── Back button ───────────────────────────────────────────────
  function initBack() {
    const btn = el('btn-back');
    if (!btn) return;
    btn.addEventListener('click', () => {
      if (currentStep > 1) goToStep(currentStep - 1);
    });
  }

  // ── Init ──────────────────────────────────────────────────────
  function init() {
    // Show first step, init animations
    Animations.updateProgress(1, totalSteps);
    Animations.updateStepDots(1, totalSteps);

    el('btn-next')?.addEventListener('click', submitCurrentStep);
    initChips();
    initUsernameCheck();
    initBack();

    // Update Back button visibility
    document.addEventListener('click', () => {
      const back = el('btn-back');
      if (back) back.style.display = currentStep > 1 ? 'inline-flex' : 'none';
    });
  }

  return { init };
})();

document.addEventListener('DOMContentLoaded', () => Form.init());
