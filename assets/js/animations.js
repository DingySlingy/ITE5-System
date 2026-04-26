/**
 * animations.js — Confetti, XP floats, achievement toasts, level-up overlay
 * Requires canvas-confetti (loaded via CDN in footer).
 */

const Animations = {

  // ── XP floating number ──────────────────────────────────────
  spawnXpPop(amount) {
    const el = document.createElement('div');
    el.className = 'xp-pop';
    el.textContent = `+${amount} XP`;

    // Random horizontal position near center
    const x = window.innerWidth / 2 + (Math.random() - 0.5) * 200;
    const y = window.innerHeight / 2;
    el.style.cssText = `left:${x}px; top:${y}px;`;

    document.body.appendChild(el);
    el.addEventListener('animationend', () => el.remove());
  },

  // ── XP badge shake & update ─────────────────────────────────
  updateXpBadge(newXp) {
    const badge = document.getElementById('xp-display');
    if (!badge) return;

    badge.classList.remove('xp-gained');
    void badge.offsetWidth; // reflow
    badge.classList.add('xp-gained');
    badge.textContent = `⚡ ${newXp} XP`;

    setTimeout(() => badge.classList.remove('xp-gained'), 700);
  },

  // ── Progress bar update ──────────────────────────────────────
  updateProgress(step, totalSteps) {
    const pct  = Math.round(((step - 1) / totalSteps) * 100);
    const fill = document.getElementById('progress-fill');
    const pctEl = document.getElementById('progress-pct');
    if (fill)  fill.style.width = `${pct}%`;
    if (pctEl) pctEl.textContent = `${pct}%`;
  },

  // ── Step dot / connector states ──────────────────────────────
  updateStepDots(currentStep, totalSteps) {
    for (let i = 1; i <= totalSteps; i++) {
      const dot  = document.getElementById(`step-dot-${i}`);
      const conn = document.getElementById(`step-conn-${i}`);
      if (!dot) continue;

      dot.classList.remove('active', 'completed', 'pending');
      if (i < currentStep)      dot.classList.add('completed');
      else if (i === currentStep) dot.classList.add('active');
      else                        dot.classList.add('pending');

      if (conn) {
        conn.classList.toggle('done', i < currentStep);
      }
    }
  },

  // ── Achievement toast ─────────────────────────────────────────
  showAchievement(achievement) {
    const toast = document.getElementById('achievement-toast');
    const icon  = document.getElementById('toast-icon');
    const name  = document.getElementById('toast-name');
    const desc  = document.getElementById('toast-desc');
    const xpEl  = document.getElementById('toast-xp');
    if (!toast) return;

    icon.textContent  = achievement.icon_emoji;
    name.textContent  = achievement.name;
    desc.textContent  = achievement.description;
    xpEl.textContent  = `+${achievement.xp_reward} XP`;

    toast.classList.remove('hidden');
    toast.classList.add('show');

    clearTimeout(toast._timer);
    toast._timer = setTimeout(() => {
      toast.classList.remove('show');
      setTimeout(() => toast.classList.add('hidden'), 350);
    }, 4000);
  },

  // ── Level-up overlay ─────────────────────────────────────────
  showLevelUp(level) {
    const overlay = document.getElementById('levelup-overlay');
    const lvlEl   = document.getElementById('levelup-number');
    if (!overlay) return;

    if (lvlEl) lvlEl.textContent = level;
    overlay.classList.add('show');

    // Auto-dismiss after 3 s
    setTimeout(() => {
      overlay.classList.remove('show');
    }, 3000);

    // Click to dismiss early
    overlay.addEventListener('click', () => overlay.classList.remove('show'), { once: true });
  },

  // ── Confetti burst ────────────────────────────────────────────
  confettiBurst() {
    if (typeof confetti === 'undefined') return;

    const colors = ['#6366f1', '#ec4899', '#fbbf24', '#10b981', '#f9fafb'];

    confetti({
      particleCount : 120,
      spread        : 90,
      origin        : { y: 0.55 },
      colors,
    });

    // Second wave
    setTimeout(() => {
      confetti({ particleCount: 60, angle: 60,  spread: 60, origin: { x: 0, y: 0.6 }, colors });
      confetti({ particleCount: 60, angle: 120, spread: 60, origin: { x: 1, y: 0.6 }, colors });
    }, 350);
  },

  // ── Button loading state ─────────────────────────────────────
  setButtonLoading(btn, loading) {
    if (!btn) return;
    btn.disabled = loading;
    if (loading) {
      btn._label = btn.innerHTML;
      btn.innerHTML = `
        <svg class="animate-spin inline w-5 h-5 mr-2" fill="none" viewBox="0 0 24 24">
          <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
          <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v8z"></path>
        </svg>Saving…`;
    } else {
      btn.innerHTML = btn._label ?? 'Continue';
    }
  },

};
