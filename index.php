<?php
/**
 * index.php — Main form page (QuestForm)
 */
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

$pageTitle = 'Begin Your Quest';
$csrf      = csrfToken();
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="QuestForm — Complete the adventure and level up your profile!" />
  <meta name="csrf-token" content="<?= h($csrf) ?>" />
  <title><?= h($pageTitle) ?> · <?= APP_NAME ?></title>

  <!-- Fonts -->
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet" />

  <!-- Tailwind CDN -->
  <script src="https://cdn.tailwindcss.com"></script>
  <script>
    tailwind.config = {
      theme: {
        extend: {
          fontFamily: { sans: ['Inter','sans-serif'], display: ['Space Grotesk','sans-serif'] },
          colors: {
            brand: { 400:'#818cf8', 500:'#6366f1', 600:'#4f46e5' },
            accent: { 400:'#f472b6', 500:'#ec4899' }
          }
        }
      }
    }
  </script>

  <!-- Custom CSS -->
  <link rel="stylesheet" href="/gamified-form/assets/css/app.css" />
</head>
<body class="min-h-screen bg-gray-950 text-gray-100 font-sans antialiased">

  <!-- Decorative background orbs -->
  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>

  <!-- ── Header ─────────────────────────────────────────────── -->
  <header class="relative z-10 flex items-center justify-between px-6 py-5 max-w-2xl mx-auto">
    <div class="flex items-center gap-2">
      <span class="text-2xl">🎮</span>
      <span class="font-display font-bold text-xl tracking-tight text-white"><?= APP_NAME ?></span>
    </div>
    <div class="xp-badge" id="xp-display">⚡ 0 XP</div>
  </header>

  <!-- ── Main card ──────────────────────────────────────────── -->
  <main class="relative z-10 max-w-2xl mx-auto px-4 pb-16">
    <div class="glass-card p-8 mt-2">

      <!-- Step progress header -->
      <div class="mb-8">
        <div class="flex items-center justify-between mb-3">
          <p class="text-xs font-semibold text-gray-400 uppercase tracking-widest" id="step-label">Step 1 of <?= TOTAL_STEPS ?></p>
          <span class="text-xs text-gray-500" id="progress-pct">0%</span>
        </div>
        <div class="progress-track">
          <div class="progress-fill" id="progress-fill" style="width:0%"></div>
        </div>

        <!-- Step dots -->
        <div class="flex items-center justify-center mt-6 gap-1">
          <?php foreach (FORM_STEPS as $num => $info): ?>
            <div class="step-dot <?= $num === 1 ? 'active' : 'pending' ?>" id="step-dot-<?= $num ?>" title="<?= h($info['title']) ?>">
              <?php if ($num < 1): ?>✓<?php else: echo $num; endif; ?>
            </div>
            <?php if ($num < TOTAL_STEPS): ?>
              <div class="step-connector" id="step-conn-<?= $num ?>"></div>
            <?php endif; ?>
          <?php endforeach; ?>
        </div>
      </div>

      <!-- Error banner -->
      <p id="form-error" class="field-error mb-4 text-center hidden" style="display:none"></p>

      <!-- ════════════════════════════════════════════════════
           STEP 1 — Identity
           ════════════════════════════════════════════════════ -->
      <div class="step-panel active" id="step-1">
        <h1 class="font-display font-bold text-2xl text-white mb-1">Your Identity</h1>
        <p class="text-gray-400 text-sm mb-7">Let's start your adventure — every hero needs a name.</p>

        <div class="space-y-5">
          <!-- Username -->
          <div>
            <label class="form-label" for="username">Username <span class="text-accent-500">*</span></label>
            <input id="username" name="username" type="text" class="form-input"
                   placeholder="e.g. StarKnight_99" autocomplete="off"
                   maxlength="60" required />
            <p id="err-username" class="field-error" style="display:none"></p>
          </div>

          <!-- Email -->
          <div>
            <label class="form-label" for="email">Email Address <span class="text-accent-500">*</span></label>
            <input id="email" name="email" type="email" class="form-input"
                   placeholder="you@example.com" autocomplete="email"
                   maxlength="120" required />
            <p id="err-email" class="field-error" style="display:none"></p>
          </div>
        </div>

        <p class="text-xs text-gray-600 mt-5">🔒 Your info is stored securely. No spam — ever.</p>
      </div>

      <!-- ════════════════════════════════════════════════════
           STEP 2 — About You
           ════════════════════════════════════════════════════ -->
      <div class="step-panel" id="step-2">
        <h2 class="font-display font-bold text-2xl text-white mb-1">About You</h2>
        <p class="text-gray-400 text-sm mb-7">Tell us a little more so we can personalise your experience.</p>

        <div class="space-y-5">
          <!-- Age -->
          <div>
            <label class="form-label" for="age">Your Age <span class="text-accent-500">*</span></label>
            <input id="age" name="age" type="number" class="form-input"
                   placeholder="e.g. 25" min="1" max="120" />
            <p id="err-age" class="field-error" style="display:none"></p>
          </div>

          <!-- Location -->
          <div>
            <label class="form-label" for="location">Where are you from? <span class="text-gray-600">(optional)</span></label>
            <input id="location" name="location" type="text" class="form-input"
                   placeholder="City or Country" maxlength="100" />
          </div>

          <!-- Persona -->
          <div>
            <label class="form-label">Best describes you</label>
            <div class="grid grid-cols-2 gap-3 mt-1">
              <?php
              $personas = [
                'creator'    => ['🎨','Creator'],
                'explorer'   => ['🧭','Explorer'],
                'achiever'   => ['🏆','Achiever'],
                'socialiser' => ['🤝','Socialiser'],
              ];
              foreach ($personas as $val => [$icon, $label]):
              ?>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-white/10 cursor-pointer
                              bg-white/5 hover:bg-white/10 hover:border-brand-500/40 transition-all group"
                       style="transition:.2s">
                  <input type="radio" name="persona" value="<?= $val ?>" class="sr-only" />
                  <span class="text-xl"><?= $icon ?></span>
                  <span class="text-sm font-semibold text-gray-300 group-hover:text-white"><?= $label ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- ════════════════════════════════════════════════════
           STEP 3 — Interests
           ════════════════════════════════════════════════════ -->
      <div class="step-panel" id="step-3">
        <h2 class="font-display font-bold text-2xl text-white mb-1">Your Interests</h2>
        <p class="text-gray-400 text-sm mb-7">Pick everything that sparks joy. Select as many as you like.</p>

        <div class="flex flex-wrap gap-2" id="interests-container">
          <?php
          $interests = [
            'technology' => '💻 Technology',
            'gaming'     => '🎮 Gaming',
            'music'      => '🎵 Music',
            'art'        => '🎨 Art',
            'sports'     => '⚽ Sports',
            'cooking'    => '🍳 Cooking',
            'travel'     => '✈️ Travel',
            'reading'    => '📚 Reading',
            'science'    => '🔬 Science',
            'film'       => '🎬 Film',
          ];
          foreach ($interests as $val => $label):
          ?>
            <button type="button" class="chip interest-chip" data-value="<?= $val ?>">
              <?= $label ?>
            </button>
          <?php endforeach; ?>
        </div>
        <p id="err-interests" class="field-error mt-3" style="display:none"></p>
      </div>

      <!-- ════════════════════════════════════════════════════
           STEP 4 — Goals
           ════════════════════════════════════════════════════ -->
      <div class="step-panel" id="step-4">
        <h2 class="font-display font-bold text-2xl text-white mb-1">Your Goals</h2>
        <p class="text-gray-400 text-sm mb-7">Every quest needs a destination. What are you aiming for?</p>

        <div class="space-y-5">
          <!-- Goal textarea -->
          <div>
            <label class="form-label" for="goal">Describe your goal <span class="text-accent-500">*</span></label>
            <textarea id="goal" name="goal" class="form-input" rows="4"
                      placeholder="I want to learn new skills, build something meaningful…"
                      maxlength="1000"></textarea>
            <p id="err-goal" class="field-error" style="display:none"></p>
          </div>

          <!-- Motivation -->
          <div>
            <label class="form-label">What drives you most?</label>
            <div class="grid grid-cols-2 gap-3 mt-1">
              <?php
              $motivations = [
                'growth'   => ['🌱','Personal Growth'],
                'career'   => ['💼','Career Advancement'],
                'fun'      => ['🎉','Fun & Exploration'],
                'impact'   => ['🌍','Making an Impact'],
              ];
              foreach ($motivations as $val => [$icon, $label]):
              ?>
                <label class="flex items-center gap-3 p-3 rounded-xl border border-white/10 cursor-pointer
                              bg-white/5 hover:bg-white/10 hover:border-brand-500/40 transition-all group">
                  <input type="radio" name="motivation" value="<?= $val ?>" class="sr-only" />
                  <span class="text-xl"><?= $icon ?></span>
                  <span class="text-sm font-semibold text-gray-300 group-hover:text-white"><?= $label ?></span>
                </label>
              <?php endforeach; ?>
            </div>
          </div>
        </div>
      </div>

      <!-- ── Navigation buttons ─────────────────────────────── -->
      <div class="flex items-center gap-3 mt-10">
        <button id="btn-back" type="button" class="btn-secondary" style="display:none">← Back</button>
        <button id="btn-next" type="button" class="btn-primary flex-1">
          Continue →
        </button>
      </div>

    </div><!-- /glass-card -->
  </main>

  <!-- ── Achievement Toast ──────────────────────────────────── -->
  <div id="achievement-toast" class="hidden" role="alert" aria-live="polite">
    <div class="toast-card">
      <div id="toast-icon" class="text-3xl flex-shrink-0">🏆</div>
      <div class="min-w-0">
        <p class="text-xs font-bold text-brand-400 uppercase tracking-widest mb-0.5">Achievement Unlocked!</p>
        <p id="toast-name" class="font-bold text-white text-sm"></p>
        <p id="toast-desc" class="text-gray-400 text-xs mt-0.5 leading-relaxed"></p>
        <p id="toast-xp" class="text-yellow-400 font-bold text-xs mt-1"></p>
      </div>
    </div>
  </div>

  <!-- ── Level-up Overlay ───────────────────────────────────── -->
  <div id="levelup-overlay" role="dialog" aria-modal="true" aria-label="Level Up!">
    <div class="levelup-card">
      <div class="text-6xl mb-4">⬆️</div>
      <h2 class="font-display font-bold text-3xl text-yellow-400 mb-1">Level Up!</h2>
      <p class="text-gray-300 text-lg">You reached <span class="font-bold text-white">Level <span id="levelup-number">2</span></span></p>
      <p class="text-gray-500 text-sm mt-3">Click anywhere to continue</p>
    </div>
  </div>

  <!-- Scripts -->
  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
  <script src="/gamified-form/assets/js/api.js"></script>
  <script src="/gamified-form/assets/js/animations.js"></script>
  <script src="/gamified-form/assets/js/form.js"></script>

  <script>
    // Keep step label in sync
    document.getElementById('btn-next')?.addEventListener('click', () => {
      setTimeout(() => {
        const current = document.querySelector('.step-panel.active');
        const step    = current?.id?.replace('step-', '') ?? '1';
        const label   = document.getElementById('step-label');
        if (label) label.textContent = `Step ${step} of <?= TOTAL_STEPS ?>`;
        const back = document.getElementById('btn-back');
        if (back) back.style.display = parseInt(step) > 1 ? 'inline-flex' : 'none';
      }, 50);
    });
  </script>

</body>
</html>
