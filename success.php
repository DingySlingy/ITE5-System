<?php
/**
 * success.php — Quest Complete! Page
 * Displays XP, level, and all unlocked achievements.
 */
if (session_status() === PHP_SESSION_NONE) session_start();

require_once __DIR__ . '/config/constants.php';
require_once __DIR__ . '/includes/functions.php';

// Require a valid session
$userId = (int)($_SESSION['user_id'] ?? 0);
if (!$userId) {
    header('Location: /gamified-form/index.php');
    exit;
}

$user         = getUser($userId);
$achievements = getUserAchievements($userId);

// Clear session after reading
unset($_SESSION['user_id'], $_SESSION['username'], $_SESSION['csrf_token']);

if (!$user) {
    header('Location: /gamified-form/index.php');
    exit;
}

$xp       = (int)$user['xp_points'];
$level    = (int)$user['level'];
$username = $user['username'];
$nextXp   = xpToNextLevel($xp);

// XP progress within current level
$levelMin = LEVELS[$level] ?? 0;
$levelMax = LEVELS[$level + 1] ?? $xp;
$pct      = $levelMax > $levelMin ? round(($xp - $levelMin) / ($levelMax - $levelMin) * 100) : 100;

$pageTitle = 'Quest Complete!';
?>
<!DOCTYPE html>
<html lang="en" class="h-full">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <meta name="description" content="You completed the QuestForm! See your XP and achievements." />
  <title><?= h($pageTitle) ?> · <?= APP_NAME ?></title>

  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700;800&family=Space+Grotesk:wght@500;700&display=swap" rel="stylesheet" />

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

  <link rel="stylesheet" href="/gamified-form/assets/css/app.css" />

  <style>
    .stat-card {
      background: rgba(255,255,255,.04);
      border: 1px solid rgba(255,255,255,.08);
      border-radius: 1rem;
      padding: 1.25rem 1.5rem;
      text-align: center;
      transition: transform .2s ease;
    }
    .stat-card:hover { transform: translateY(-3px); }

    .achievement-badge {
      display: flex; align-items: center; gap: .9rem;
      padding: .9rem 1.2rem;
      background: rgba(99,102,241,.08);
      border: 1px solid rgba(99,102,241,.2);
      border-radius: .9rem;
      transition: transform .2s ease, box-shadow .2s ease;
      animation: bounceIn .5s cubic-bezier(.36,.07,.19,.97) both;
    }
    .achievement-badge:hover {
      transform: translateY(-2px);
      box-shadow: 0 6px 20px rgba(99,102,241,.2);
    }

    @keyframes bounceIn {
      0%   { transform: scale(.3); opacity: 0; }
      50%  { transform: scale(1.06); }
      70%  { transform: scale(.96); }
      100% { transform: scale(1); opacity: 1; }
    }

    .hero-glow {
      background: radial-gradient(ellipse at center, rgba(99,102,241,.25) 0%, transparent 65%);
      position: absolute; inset: -40px; z-index: 0; pointer-events: none;
    }

    /* XP counter animation */
    .count-up { transition: content 1s linear; }
  </style>
</head>
<body class="min-h-screen bg-gray-950 text-gray-100 font-sans antialiased">

  <div class="orb orb-1"></div>
  <div class="orb orb-2"></div>

  <!-- ── Header ─────────────────────────────────────────────── -->
  <header class="relative z-10 flex items-center justify-between px-6 py-5 max-w-2xl mx-auto">
    <div class="flex items-center gap-2">
      <span class="text-2xl">🎮</span>
      <span class="font-display font-bold text-xl tracking-tight text-white"><?= APP_NAME ?></span>
    </div>
    <div class="xp-badge">⚡ <?= $xp ?> XP</div>
  </header>

  <main class="relative z-10 max-w-2xl mx-auto px-4 pb-20">

    <!-- ── Hero section ───────────────────────────────────────── -->
    <div class="glass-card p-8 text-center mb-6 relative overflow-hidden">
      <div class="hero-glow"></div>
      <div class="relative z-10">
        <div class="text-7xl mb-4" role="img" aria-label="Trophy">🏆</div>
        <h1 class="font-display font-bold text-3xl text-white mb-2">Quest Complete!</h1>
        <p class="text-gray-400 text-lg">
          Well played, <span class="font-bold text-white"><?= h($username) ?></span>! You leveled up your profile.
        </p>

        <!-- Level badge -->
        <div class="inline-flex items-center gap-2 mt-5 px-5 py-2 rounded-full bg-yellow-500/10 border border-yellow-500/30">
          <span class="text-yellow-400 font-bold text-lg">⭐ Level <?= $level ?></span>
        </div>
      </div>
    </div>

    <!-- ── Stats row ──────────────────────────────────────────── -->
    <div class="grid grid-cols-3 gap-4 mb-6">
      <div class="stat-card">
        <div class="text-3xl font-display font-bold text-brand-400" id="xp-counter" data-target="<?= $xp ?>">0</div>
        <div class="text-xs text-gray-500 mt-1 uppercase tracking-widest font-semibold">XP Earned</div>
      </div>
      <div class="stat-card">
        <div class="text-3xl font-display font-bold text-accent-400"><?= count($achievements) ?></div>
        <div class="text-xs text-gray-500 mt-1 uppercase tracking-widest font-semibold">Badges</div>
      </div>
      <div class="stat-card">
        <div class="text-3xl font-display font-bold text-emerald-400">4</div>
        <div class="text-xs text-gray-500 mt-1 uppercase tracking-widest font-semibold">Steps Done</div>
      </div>
    </div>

    <!-- ── XP progress bar ────────────────────────────────────── -->
    <div class="glass-card p-6 mb-6">
      <div class="flex justify-between items-center mb-2">
        <span class="text-sm font-semibold text-gray-300">Level <?= $level ?> Progress</span>
        <?php if ($nextXp > 0): ?>
          <span class="text-xs text-gray-500"><?= $nextXp ?> XP to Level <?= $level + 1 ?></span>
        <?php else: ?>
          <span class="text-xs text-yellow-400 font-bold">MAX LEVEL</span>
        <?php endif; ?>
      </div>
      <div class="progress-track">
        <div class="progress-fill" id="level-bar" style="width:0%"></div>
      </div>
      <p class="text-right text-xs text-gray-600 mt-1"><?= $pct ?>%</p>
    </div>

    <!-- ── Achievements ───────────────────────────────────────── -->
    <?php if (!empty($achievements)): ?>
    <div class="glass-card p-6 mb-6">
      <h2 class="font-display font-bold text-lg text-white mb-4">🎖️ Achievements Unlocked</h2>
      <div class="space-y-3">
        <?php foreach ($achievements as $i => $a): ?>
          <div class="achievement-badge" style="animation-delay:<?= $i * 0.12 ?>s">
            <span class="text-3xl flex-shrink-0"><?= h($a['icon_emoji']) ?></span>
            <div class="min-w-0">
              <p class="font-bold text-white text-sm"><?= h($a['name']) ?></p>
              <p class="text-gray-400 text-xs mt-0.5"><?= h($a['description']) ?></p>
            </div>
            <div class="ml-auto flex-shrink-0">
              <span class="text-xs font-bold text-yellow-400">+<?= (int)$a['xp_reward'] ?> XP</span>
            </div>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
    <?php endif; ?>

    <!-- ── CTA ───────────────────────────────────────────────── -->
    <div class="text-center">
      <a href="/gamified-form/index.php" id="btn-restart"
         class="btn-primary inline-block text-center no-underline px-10 py-3">
        🚀 Start a New Quest
      </a>
      <p class="text-gray-600 text-xs mt-4">Share your adventure with others!</p>
    </div>

  </main>

  <script src="https://cdn.jsdelivr.net/npm/canvas-confetti@1.9.2/dist/confetti.browser.min.js"></script>
  <script src="/gamified-form/assets/js/animations.js"></script>
  <script>
    // ── Confetti on load ──────────────────────────────────────
    window.addEventListener('load', () => {
      Animations.confettiBurst();

      // ── Animate XP counter ────────────────────────────────
      const counter    = document.getElementById('xp-counter');
      const target     = parseInt(counter?.dataset.target ?? '0', 10);
      const duration   = 1800;
      const start      = performance.now();

      function tick(now) {
        const elapsed = now - start;
        const progress = Math.min(elapsed / duration, 1);
        // Ease-out quart
        const ease = 1 - Math.pow(1 - progress, 4);
        if (counter) counter.textContent = Math.round(ease * target);
        if (progress < 1) requestAnimationFrame(tick);
      }
      requestAnimationFrame(tick);

      // ── Animate level bar ─────────────────────────────────
      setTimeout(() => {
        const bar = document.getElementById('level-bar');
        if (bar) bar.style.width = '<?= $pct ?>%';
      }, 300);
    });
  </script>

</body>
</html>
