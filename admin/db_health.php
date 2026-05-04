<?php
require_once __DIR__ . '/../includes/config.php';
requireAdmin();

// ── Flush cache action ──────────────────────────────────────────
$flushMsg = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    checkCsrf();
    if (($_POST['action'] ?? '') === 'flush_cache') {
        $n = fileCache()->flush();
        $flushMsg = "Cache flushed — $n entries removed.";
    }
}

// ── Collect file stats ──────────────────────────────────────────
$collections = [
    'users','transactions','activity_logs','referrals',
    'submissions','withdrawals','deposits','ads','tasks',
    'chats','settings','admins','notices','payment_methods',
    'logs',
];

$fileStats = [];
foreach ($collections as $col) {
    $path  = DATA_PATH . '/' . $col . '.json';
    $exists = file_exists($path);
    $bytes  = $exists ? filesize($path) : 0;

    $count = 0;
    $readMs = null;
    if ($exists) {
        $t0 = microtime(true);
        $data = readJson($col);          // uses request cache after first call
        $readMs = round((microtime(true) - $t0) * 1000, 2);
        $count = count($data);
    }

    $fileStats[] = [
        'name'    => $col,
        'exists'  => $exists,
        'bytes'   => $bytes,
        'count'   => $count,
        'read_ms' => $readMs,
    ];
}

// Sort by file size desc
usort($fileStats, fn($a,$b) => $b['bytes'] <=> $a['bytes']);

// ── Index stats ─────────────────────────────────────────────────
$idxDir   = DATA_PATH . '/idx';
$idxFiles = file_exists($idxDir) ? (glob($idxDir . '/*.json') ?: []) : [];
$idxStats = [];
foreach ($idxFiles as $f) {
    $bytes   = filesize($f);
    $entries = 0;
    $d = json_decode(file_get_contents($f), true);
    if (is_array($d)) $entries = count($d);
    $idxStats[] = ['name' => basename($f, '.json'), 'bytes' => $bytes, 'entries' => $entries];
}

// ── Cache stats ─────────────────────────────────────────────────
$cacheStats = fileCache()->stats();

// ── Write speed test ────────────────────────────────────────────
$testPath = DATA_PATH . '/cache/_bench_write.json';
$t0 = microtime(true);
file_put_contents($testPath . '.tmp', json_encode(array_fill(0, 100, ['id' => 'x', 'val' => 'test'])));
rename($testPath . '.tmp', $testPath);
$writeMs = round((microtime(true) - $t0) * 1000, 2);
@unlink($testPath);

// ── Totals ──────────────────────────────────────────────────────
$totalBytes   = array_sum(array_column($fileStats, 'bytes'));
$totalRecords = array_sum(array_column($fileStats, 'count'));

function healthColor(float $ms): string {
    if ($ms < 5)  return 'var(--admin-success)';
    if ($ms < 20) return 'var(--admin-gold)';
    return 'var(--admin-danger)';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>DB Health – Admin</title>
<link rel="stylesheet" href="/assets/css/admin.css">
<meta name="csrf-token" content="<?= sanitize(generateCsrfToken()) ?>">
<style>
.health-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(200px,1fr)); gap:14px; margin-bottom:24px; }
.health-card { background:var(--admin-card); border:1px solid var(--admin-border); border-radius:12px; padding:16px; }
.health-card .hc-label { font-size:.72rem; color:var(--admin-muted); text-transform:uppercase; letter-spacing:.6px; margin-bottom:6px; }
.health-card .hc-val   { font-size:1.5rem; font-weight:800; }
.health-card .hc-sub   { font-size:.75rem; color:var(--admin-muted); margin-top:4px; }
.bar-wrap   { background:rgba(255,255,255,.06); border-radius:99px; height:6px; overflow:hidden; margin-top:8px; }
.bar-fill   { height:100%; border-radius:99px; background:linear-gradient(90deg,#2563eb,#00d4ff); transition:width .4s; }
.speed-dot  { display:inline-block; width:8px; height:8px; border-radius:50%; margin-right:6px; }
</style>
</head>
<body>
<div class="admin-layout">
<?php include __DIR__ . '/partials/sidebar.php'; ?>
<div class="admin-main">
  <div class="admin-topbar">
    <div style="display:flex;align-items:center;gap:10px;">
      <button class="sidebar-toggle" id="sidebar-toggle">☰</button>
      <h1>🗄️ Database Health</h1>
    </div>
    <div class="topbar-actions">
      <span style="font-size:.78rem;color:var(--admin-muted);">Live · <?= date('d M Y H:i:s') ?></span>
    </div>
  </div>
  <div class="admin-content">

    <?php if ($flushMsg): ?><div class="alert alert-success"><?= sanitize($flushMsg) ?></div><?php endif; ?>

    <!-- Top KPI strip -->
    <div class="health-grid">
      <div class="health-card">
        <div class="hc-label">Total Storage</div>
        <div class="hc-val" style="color:var(--admin-cyan);"><?= fmtBytes($totalBytes) ?></div>
        <div class="hc-sub"><?= count($fileStats) ?> data files</div>
      </div>
      <div class="health-card">
        <div class="hc-label">Total Records</div>
        <div class="hc-val" style="color:var(--admin-success);"><?= number_format($totalRecords) ?></div>
        <div class="hc-sub">across all collections</div>
      </div>
      <div class="health-card">
        <div class="hc-label">Atomic Write Speed</div>
        <div class="hc-val" style="color:<?= healthColor($writeMs) ?>;"><?= $writeMs ?> ms</div>
        <div class="hc-sub">100-record temp+rename test</div>
      </div>
      <div class="health-card">
        <div class="hc-label">Cache Entries</div>
        <div class="hc-val" style="color:var(--admin-gold);"><?= $cacheStats['entries'] ?></div>
        <div class="hc-sub"><?= $cacheStats['active'] ?> active · <?= $cacheStats['expired'] ?> expired · <?= fmtBytes($cacheStats['bytes']) ?></div>
      </div>
      <div class="health-card">
        <div class="hc-label">Field Indexes</div>
        <div class="hc-val" style="color:var(--admin-cyan);"><?= count($idxFiles) ?></div>
        <div class="hc-sub"><?= array_sum(array_column($idxStats,'entries')) > 0 ? number_format(array_sum(array_column($idxStats,'entries'))) . ' index entries' : 'No indexes yet' ?></div>
      </div>
      <div class="health-card">
        <div class="hc-label">PHP Memory Used</div>
        <div class="hc-val" style="color:var(--admin-text);"><?= fmtBytes(memory_get_usage(true)) ?></div>
        <div class="hc-sub">peak: <?= fmtBytes(memory_get_peak_usage(true)) ?></div>
      </div>
    </div>

    <!-- File sizes table -->
    <div class="admin-table-wrap" style="margin-bottom:24px;">
      <div class="admin-table-header"><h3>Collection Files</h3></div>
      <table>
        <thead>
          <tr>
            <th>Collection</th>
            <th>Records</th>
            <th>File Size</th>
            <th>Read Time</th>
            <th style="width:160px;">Size (relative)</th>
          </tr>
        </thead>
        <tbody>
        <?php foreach ($fileStats as $s): ?>
        <tr>
          <td>
            <strong style="font-family:monospace;font-size:.88rem;"><?= sanitize($s['name']) ?>.json</strong>
            <?php if (!$s['exists']): ?><span style="font-size:.72rem;color:var(--admin-danger);"> (missing)</span><?php endif; ?>
          </td>
          <td style="color:var(--admin-cyan);"><?= $s['exists'] ? number_format($s['count']) : '–' ?></td>
          <td style="color:var(--admin-gold);"><?= $s['exists'] ? fmtBytes($s['bytes']) : '–' ?></td>
          <td>
            <?php if ($s['read_ms'] !== null): ?>
            <span class="speed-dot" style="background:<?= healthColor($s['read_ms']) ?>;"></span>
            <span style="color:<?= healthColor($s['read_ms']) ?>;"><?= $s['read_ms'] ?> ms</span>
            <?php else: ?><span style="color:var(--admin-muted);">–</span><?php endif; ?>
          </td>
          <td>
            <?php if ($totalBytes > 0): ?>
            <div class="bar-wrap">
              <div class="bar-fill" style="width:<?= round($s['bytes'] / $totalBytes * 100, 1) ?>%;"></div>
            </div>
            <div style="font-size:.7rem;color:var(--admin-muted);margin-top:2px;"><?= round($s['bytes'] / $totalBytes * 100, 1) ?>%</div>
            <?php endif; ?>
          </td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>

    <!-- Index files -->
    <?php if (!empty($idxStats)): ?>
    <div class="admin-table-wrap" style="margin-bottom:24px;">
      <div class="admin-table-header"><h3>Field Indexes (O(1) Lookups)</h3></div>
      <table>
        <thead><tr><th>Index</th><th>Entries</th><th>File Size</th></tr></thead>
        <tbody>
        <?php foreach ($idxStats as $i): ?>
        <tr>
          <td><strong style="font-family:monospace;font-size:.88rem;"><?= sanitize($i['name']) ?></strong></td>
          <td style="color:var(--admin-cyan);"><?= number_format($i['entries']) ?></td>
          <td style="color:var(--admin-gold);"><?= fmtBytes($i['bytes']) ?></td>
        </tr>
        <?php endforeach; ?>
        </tbody>
      </table>
    </div>
    <?php else: ?>
    <div style="background:rgba(245,158,11,.08);border:1px solid rgba(245,158,11,.3);border-radius:10px;padding:14px 18px;margin-bottom:24px;font-size:.88rem;color:var(--admin-gold);">
      ⚠️ No field indexes found yet. They are built automatically when users are written (register, update).
      You can trigger a rebuild by saving any user record.
    </div>
    <?php endif; ?>

    <!-- Cache management -->
    <div class="admin-table-wrap" style="margin-bottom:24px;">
      <div class="admin-table-header">
        <h3>TTL Cache</h3>
        <form method="POST" style="display:inline;"><?= csrfField() ?>
          <input type="hidden" name="action" value="flush_cache">
          <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Flush all cache entries?')">🗑 Flush All</button>
        </form>
      </div>
      <div style="padding:16px;display:grid;grid-template-columns:repeat(auto-fill,minmax(200px,1fr));gap:12px;">
        <div>
          <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Total Entries</div>
          <div style="font-size:1.4rem;font-weight:800;color:var(--admin-text);"><?= $cacheStats['entries'] ?></div>
        </div>
        <div>
          <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Active (not expired)</div>
          <div style="font-size:1.4rem;font-weight:800;color:var(--admin-success);"><?= $cacheStats['active'] ?></div>
        </div>
        <div>
          <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Expired</div>
          <div style="font-size:1.4rem;font-weight:800;color:var(--admin-danger);"><?= $cacheStats['expired'] ?></div>
        </div>
        <div>
          <div style="font-size:.72rem;color:var(--admin-muted);text-transform:uppercase;letter-spacing:.5px;margin-bottom:4px;">Cache Size</div>
          <div style="font-size:1.4rem;font-weight:800;color:var(--admin-gold);"><?= fmtBytes($cacheStats['bytes']) ?></div>
        </div>
      </div>
      <div style="padding:0 16px 16px;font-size:.8rem;color:var(--admin-muted);">
        Cache is stored in <code>data/cache/</code>. TTL = 5 minutes per key. Keys include daily earnings per user,
        rate-limit windows, and expensive aggregate computations. Flushing forces a full recompute on next request.
      </div>
    </div>

    <!-- Performance legend -->
    <div style="background:var(--admin-card);border:1px solid var(--admin-border);border-radius:10px;padding:16px 20px;font-size:.82rem;">
      <div style="font-weight:700;margin-bottom:10px;color:var(--admin-text);">📊 Optimisation Stack Active</div>
      <div style="display:grid;grid-template-columns:repeat(auto-fill,minmax(280px,1fr));gap:10px;color:var(--admin-muted);">
        <div><span style="color:var(--admin-success);">✔</span> <strong>Request cache</strong> — each JSON file read at most once per request</div>
        <div><span style="color:var(--admin-success);">✔</span> <strong>Atomic writes</strong> — temp-file + rename(), no partial-write corruption</div>
        <div><span style="color:var(--admin-success);">✔</span> <strong>Field indexes</strong> — O(1) user lookups by id, username, email</div>
        <div><span style="color:var(--admin-success);">✔</span> <strong>TTL cache</strong> — daily earnings &amp; rate-limits cached 5 min</div>
        <div><span style="color:var(--admin-success);">✔</span> <strong>Server-side pagination</strong> — admin panels load 50 rows at a time</div>
        <div><span style="color:var(--admin-success);">✔</span> <strong>Page-scoped joins</strong> — user lookups only for current page IDs</div>
      </div>
    </div>

  </div>
</div>
</div>
<script src="/assets/js/admin.js"></script>
</body>
</html>
