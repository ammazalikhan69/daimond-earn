<?php
function sanitize(string $input): string {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function sanitizeInput(string $input): string {
    return trim(strip_tags($input));
}

function redirect(string $url): void {
    header('Location: ' . $url);
    exit;
}

function generateCode(int $length = 8): string {
    return strtolower(substr(bin2hex(random_bytes($length)), 0, $length));
}

function generateId(): string {
    return uniqid('', true);
}

function formatCurrency(float $amount): string {
    return 'Rs ' . number_format($amount, 0);
}

function formatDate(string $timestamp): string {
    return date('d M Y, h:i A', strtotime($timestamp));
}

function getUserIp(): string {
    if (!empty($_SERVER['HTTP_CLIENT_IP']))       return $_SERVER['HTTP_CLIENT_IP'];
    if (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) return explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'])[0];
    return $_SERVER['REMOTE_ADDR'] ?? '0.0.0.0';
}

/**
 * Rate-limit check — only scans the last 500 log entries (fast even with huge logs).
 */
function isRateLimited(string $userId, string $action, int $seconds = 60): bool {
    $logs = readJson('activity_logs');
    $recent = array_slice($logs, -500);           // only last 500 entries
    $cutoff = time() - $seconds;
    foreach ($recent as $log) {
        if ($log['user_id'] === $userId && $log['action'] === $action
            && strtotime($log['timestamp']) >= $cutoff) {
            return true;
        }
    }
    return false;
}

function logActivity(string $userId, string $action, string $detail = ''): void {
    $logs   = readJson('activity_logs');
    $logs[] = [
        'id'        => generateId(),
        'user_id'   => $userId,
        'action'    => $action,
        'detail'    => $detail,
        'ip'        => getUserIp(),
        'timestamp' => date('Y-m-d H:i:s'),
    ];
    if (count($logs) > 5000) $logs = array_slice($logs, -5000);
    writeJson('activity_logs', $logs);
}

/**
 * Daily earnings — cached for 5 minutes per user per day.
 * Avoids scanning all transactions on every dashboard load.
 */
function getDailyEarnings(string $userId): float {
    $today    = date('Y_m_d');
    $cacheKey = 'de_' . $userId . '_' . $today;

    return (float) fileCache()->remember($cacheKey, function () use ($userId, $today) {
        $transactions = readJson('transactions');
        $dateStr      = str_replace('_', '-', $today);
        $total        = 0.0;
        foreach ($transactions as $tx) {
            if ($tx['user_id'] === $userId && $tx['type'] === 'credit'
                && substr($tx['created_at'], 0, 10) === $dateStr) {
                $total += (float)$tx['amount'];
            }
        }
        return $total;
    }, 300);
}

function validateImageUpload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) return ['ok' => false, 'msg' => 'Upload failed.'];
    if ($file['size'] > MAX_UPLOAD_SIZE)  return ['ok' => false, 'msg' => 'File too large (max 2MB).'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ALLOWED_IMAGE_TYPES, true)) return ['ok' => false, 'msg' => 'Only JPEG, PNG, GIF, or WebP images allowed.'];
    return ['ok' => true];
}

function jsonResponse(array $data): void {
    header('Content-Type: application/json');
    echo json_encode($data);
    exit;
}

function isAjax(): bool {
    return !empty($_SERVER['HTTP_X_REQUESTED_WITH'])
        && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) === 'xmlhttprequest';
}

/**
 * Settings — cached in static var (one disk read max per request).
 */
function getSetting(string $key, $default = '') {
    static $settings = null;
    if ($settings === null) $settings = readJson('settings');
    return $settings[$key] ?? $default;
}

function saveSetting(string $key, $value): void {
    $settings = readJson('settings');
    $settings[$key] = $value;
    writeJson('settings', $settings);
}

function saveSettings(array $data): void {
    $settings = readJson('settings');
    foreach ($data as $k => $v) $settings[$k] = $v;
    writeJson('settings', $settings);
}

function getUserAvatar(array $user): string {
    $gender = strtolower($user['extra']['gender'] ?? '');
    $seed   = urlencode($user['username']);
    $seed  .= ($gender === 'female') ? '_f' : '_m';
    return 'https://api.dicebear.com/7.x/avataaars/svg?seed=' . $seed
         . '&backgroundColor=b6e3f4,c0aede,d1d4f9,ffd5dc,ffdfbf&radius=50';
}

/** Human-readable file size */
function fmtBytes(int $bytes): string {
    if ($bytes >= 1048576) return round($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024)    return round($bytes / 1024, 1)   . ' KB';
    return $bytes . ' B';
}

/**
 * Returns all active offers (those with active=true).
 */
function getActiveOffers(): array {
    $offers = readJson('offers');
    return array_values(array_filter($offers, fn($o) => !empty($o['active'])));
}

/**
 * Default plan definitions (used as fallback if plans.json is missing).
 */
function defaultPlans(): array {
    return [
        ['id'=>'basic',  'name'=>'Basic',  'emoji'=>'🆓', 'price'=>0,    'color'=>'#64748b', 'daily_limit'=>1000,  'ad_reward_mult'=>1.0, 'features'=>['5 ads/day','Basic tasks','Referral system','Standard support'],          'offer_active'=>false,'offer_text'=>'','offer_timer'=>'','offer_image'=>'','actual_price'=>0,'discount_percent'=>0],
        ['id'=>'silver', 'name'=>'Silver', 'emoji'=>'🥈', 'price'=>500,  'color'=>'#94a3b8', 'daily_limit'=>2000,  'ad_reward_mult'=>1.5, 'features'=>['15 ads/day','All tasks','1.5× ad rewards','Priority support','Silver badge'], 'offer_active'=>false,'offer_text'=>'','offer_timer'=>'','offer_image'=>'','actual_price'=>0,'discount_percent'=>0],
        ['id'=>'gold',   'name'=>'Gold',   'emoji'=>'🥇', 'price'=>1500, 'color'=>'#f59e0b', 'daily_limit'=>5000,  'ad_reward_mult'=>2.0, 'features'=>['Unlimited ads','All tasks','2× ad rewards','Gold badge','VIP support'],        'offer_active'=>false,'offer_text'=>'','offer_timer'=>'','offer_image'=>'','actual_price'=>0,'discount_percent'=>0],
        ['id'=>'prime',  'name'=>'Prime',  'emoji'=>'💎', 'price'=>3000, 'color'=>'#8b5cf6', 'daily_limit'=>10000, 'ad_reward_mult'=>3.0, 'features'=>['Unlimited ads','All tasks','3× ad rewards','Prime badge','Dedicated support','Bonus tasks'], 'offer_active'=>false,'offer_text'=>'','offer_timer'=>'','offer_image'=>'','actual_price'=>0,'discount_percent'=>0],
    ];
}

/**
 * Load plans from plans.json (falling back to defaults).
 */
function getPlans(): array {
    $plans = readJson('plans');
    return !empty($plans) ? $plans : defaultPlans();
}

/**
 * Save plans array to plans.json.
 */
function savePlans(array $plans): void {
    writeJson('plans', $plans);
}

/**
 * Find a single plan by name.
 */
function getPlanByName(string $name): ?array {
    foreach (getPlans() as $p) {
        if (strtolower($p['name']) === strtolower($name)) return $p;
    }
    return null;
}
