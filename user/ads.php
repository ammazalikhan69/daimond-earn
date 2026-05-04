<?php
require_once __DIR__ . '/../includes/config.php';
requireLogin();

$user = currentUser();
$ads  = readJson('ads');
$logs = readJson('logs');

$watchedToday = [];
foreach ($logs as $l) {
    if (($l['action'] ?? '') === 'ad_watch'
        && ($l['user_id'] ?? '') === $user['id']
        && substr($l['timestamp'] ?? '', 0, 10) === date('Y-m-d')) {
        $watchedToday[$l['ad_id'] ?? ''] = true;
    }
}

$activeAds = array_filter($ads, fn($a) => ($a['status'] ?? '') === 'active');
$csrf = generateCsrfToken();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Watch Ads – <?= SITE_NAME ?></title>
<link rel="stylesheet" href="/assets/css/style.css">
<meta name="csrf-token" content="<?= sanitize($csrf) ?>">
<style>
/* ── Ad media area ── */
.ad-media-wrap {
  width:100%; border-radius:12px; overflow:hidden;
  background:rgba(0,0,0,.3); margin-bottom:12px;
  border:1px solid rgba(255,255,255,.07);
  max-height:200px; display:flex; align-items:center; justify-content:center;
}
.ad-media-wrap img { width:100%; max-height:200px; object-fit:cover; display:block; }
.ad-media-wrap video { width:100%; max-height:200px; display:block; }
/* ── Challenge overlay ── */
.ad-challenge {
  margin-top:12px; padding:16px 14px;
  background:rgba(37,99,235,.1); border:1.5px solid rgba(37,99,235,.3);
  border-radius:16px; text-align:center; animation:fadeUp .3s ease;
}
@keyframes fadeUp { from{opacity:0;transform:translateY(6px)} to{opacity:1;transform:translateY(0)} }
.ad-challenge-title  { font-size:.83rem; font-weight:700; color:#c7d2fe; margin-bottom:6px; }
.ad-challenge-prompt { font-size:.78rem; color:rgba(255,255,255,.7); margin-bottom:14px; line-height:1.5; }
.ad-challenge-btns   { display:flex; gap:8px; justify-content:center; flex-wrap:wrap; }
.ch-btn {
  padding:10px 18px; border-radius:11px; border:2px solid;
  background:rgba(0,0,0,.25); color:#fff; font-size:.95rem;
  cursor:pointer; transition:all .2s; font-weight:700; letter-spacing:.2px;
}
.ch-btn:hover { filter:brightness(1.2); transform:scale(1.04); }
.ch-btn.red-btn   { border-color:#f43f5e; }
.ch-btn.green-btn { border-color:#10b981; }
.ch-btn.blue-btn  { border-color:#3b82f6; }
/* ── Tab-paused banner ── */
.tab-paused-banner {
  display:none; background:rgba(245,158,11,.15);
  border:1px solid rgba(245,158,11,.35); border-radius:10px;
  padding:10px 14px; font-size:.8rem; color:#fbbf24;
  margin-top:8px; text-align:center;
}
.tab-paused-banner.show { display:block; }
</style>
</head>
<body data-page="ads">
<div class="page-wrapper">

    <div class="page-header">
        <a href="/dashboard.php" class="back-btn">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" width="18" height="18"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5"/></svg>
        </a>
        <h1>📢 Watch Ads</h1>
    </div>

    <div style="padding:12px 16px;">
        <div class="alert alert-info" style="font-size:.8rem;">
            Click <strong>Open Ad</strong>, stay on this tab while the timer runs, then answer the quick check to claim your reward. Each ad can be claimed once per day.
        </div>
    </div>

    <div style="padding:0 16px 80px;">
        <?php if (empty($activeAds)): ?>
        <div class="empty-state">
            <div class="empty-icon">📭</div>
            <p>No ads available right now. Check back later!</p>
        </div>
        <?php else: foreach ($activeAds as $ad):
            $adId    = sanitize($ad['id']);
            $adUrl   = sanitize($ad['url'] ?? '');
            $timer   = (int)$ad['timer'];
            $reward  = (float)$ad['reward'];
            $watched = isset($watchedToday[$ad['id']]);
            $hasMedia= !empty($ad['media_path']) && file_exists(UPLOADS_PATH . '/' . $ad['media_path']);
            $hasUrl  = !empty($ad['url']);
        ?>
        <div class="task-card" id="ad-card-<?= $adId ?>">

            <!-- Ad header -->
            <div class="task-header">
                <div style="display:flex;align-items:center;gap:10px;">
                    <div class="ad-icon"><?= $hasMedia ? '🎬' : '📺' ?></div>
                    <div>
                        <div class="task-title"><?= sanitize($ad['title']) ?></div>
                        <div style="font-size:.75rem;color:var(--text-muted);">⏱ <?= $timer ?>s watch time</div>
                    </div>
                </div>
                <div class="ad-reward"><?= formatCurrency($reward) ?></div>
            </div>

            <?php if ($watched): ?>
                <div class="alert alert-success" style="margin-top:8px;margin-bottom:0;">✓ Already claimed today — come back tomorrow!</div>
            <?php else: ?>

                <!-- In-page media (hidden until ad started for no-URL ads) -->
                <?php if ($hasMedia): ?>
                <div class="ad-media-wrap" id="ad-media-<?= $adId ?>"
                     style="<?= $hasUrl ? '' : 'display:none;' ?>">
                    <?php if (($ad['media_type'] ?? '') === 'video'): ?>
                    <video id="ad-vid-<?= $adId ?>"
                           src="/uploads/<?= sanitize($ad['media_path']) ?>"
                           muted <?= $hasUrl ? 'loop autoplay' : '' ?> playsinline
                           style="width:100%;max-height:220px;display:block;"></video>
                    <?php else: ?>
                    <img src="/uploads/<?= sanitize($ad['media_path']) ?>" alt="<?= sanitize($ad['title']) ?>"
                         style="width:100%;max-height:220px;object-fit:cover;display:block;">
                    <?php endif; ?>
                </div>
                <?php endif; ?>

                <!-- Progress bar -->
                <div class="timer-bar" id="timer-fill-wrap-<?= $adId ?>" style="display:none;">
                    <div class="timer-fill" id="timer-fill-<?= $adId ?>" style="width:0%"></div>
                </div>
                <div class="timer-text" id="timer-txt-<?= $adId ?>"></div>

                <!-- Tab-paused warning (only relevant for URL ads where user navigates away) -->
                <?php if ($hasUrl): ?>
                <div class="tab-paused-banner" id="tab-paused-<?= $adId ?>">
                    ⏸ Timer paused — stay on this tab while watching the ad.
                </div>
                <?php endif; ?>

                <div style="display:flex;gap:8px;margin-top:10px;">
                    <button id="open-btn-<?= $adId ?>"
                            onclick="openAd('<?= $adId ?>','<?= $adUrl ?>',<?= $timer ?>,<?= $reward ?>,<?= $hasUrl ? 'true' : 'false' ?>,<?= ($hasMedia && ($ad['media_type']??'')==='video') ? 'true' : 'false' ?>)"
                            class="btn btn-outline" style="flex:1;font-size:.82rem;">
                        <?= $hasUrl ? '🔗 Open Ad' : '▶️ Watch Ad' ?>
                    </button>
                    <button id="claim-btn-<?= $adId ?>"
                            class="btn btn-primary" style="flex:1;font-size:.82rem;" disabled>
                        <?= $hasUrl ? 'Open ad first' : 'Watch ad first' ?>
                    </button>
                </div>

                <!-- Challenge overlay (injected by JS after timer) -->
                <div id="challenge-wrap-<?= $adId ?>"></div>
            <?php endif; ?>
        </div>
        <?php endforeach; endif; ?>
    </div>

</div>

<?php include __DIR__ . '/partials/bottom_nav.php'; ?>
<script src="/assets/js/main.js"></script>
</body>
</html>
