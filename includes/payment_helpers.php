<?php
/**
 * Payment method logo/visual helpers — shared by admin and user pages
 */

/** Returns an array of logo preset configs keyed by logo_type */
function pmPresets(): array {
    return [
        'jazzcash'  => ['label'=>'JazzCash',      'symbol'=>'Jc', 'bg'=>'linear-gradient(135deg,#be1823,#e53935)', 'text_color'=>'#fff', 'logo_img'=>'jazzcash.svg'],
        'easypaisa' => ['label'=>'EasyPaisa',     'symbol'=>'eP', 'bg'=>'linear-gradient(135deg,#00873e,#00a550)', 'text_color'=>'#fff', 'logo_img'=>'easypaisa.png'],
        'bank'      => ['label'=>'Bank Transfer', 'symbol'=>'🏦', 'bg'=>'linear-gradient(135deg,#1e40af,#3b82f6)', 'text_color'=>'#fff', 'logo_img'=>'bank.svg'],
        'usdt'      => ['label'=>'USDT / Tether', 'symbol'=>'₮',  'bg'=>'linear-gradient(135deg,#0f766e,#14b8a6)', 'text_color'=>'#fff', 'logo_img'=>'usdt.png'],
        'binance'   => ['label'=>'Binance',       'symbol'=>'B',  'bg'=>'linear-gradient(135deg,#92400e,#f59e0b)', 'text_color'=>'#fff', 'logo_img'=>'binance.png'],
        'btc'       => ['label'=>'Bitcoin',       'symbol'=>'₿',  'bg'=>'linear-gradient(135deg,#b45309,#f97316)', 'text_color'=>'#fff', 'logo_img'=>'btc.png'],
        'eth'       => ['label'=>'Ethereum',      'symbol'=>'Ξ',  'bg'=>'linear-gradient(135deg,#5b21b6,#8b5cf6)', 'text_color'=>'#fff', 'logo_img'=>'eth.png'],
        'paypal'    => ['label'=>'PayPal',        'symbol'=>'PP', 'bg'=>'linear-gradient(135deg,#003087,#009cde)', 'text_color'=>'#fff', 'logo_img'=>'paypal.png'],
        'sadapay'   => ['label'=>'SadaPay',       'symbol'=>'SP', 'bg'=>'linear-gradient(135deg,#9f1239,#f43f5e)', 'text_color'=>'#fff', 'logo_img'=>'sadapay.png'],
        'nayapay'   => ['label'=>'NayaPay',       'symbol'=>'NP', 'bg'=>'linear-gradient(135deg,#0f766e,#14b8a6)', 'text_color'=>'#fff', 'logo_img'=>'nayapay.png'],
        'bkash'     => ['label'=>'bKash',         'symbol'=>'bK', 'bg'=>'linear-gradient(135deg,#9d174d,#e2136e)', 'text_color'=>'#fff', 'logo_img'=>'bkash.png'],
        'nagad'     => ['label'=>'Nagad',         'symbol'=>'NG', 'bg'=>'linear-gradient(135deg,#c2410c,#f15a29)', 'text_color'=>'#fff', 'logo_img'=>'nagad.png'],
        'custom'    => ['label'=>'Custom',        'symbol'=>'★',  'bg'=>'linear-gradient(135deg,#374151,#6b7280)', 'text_color'=>'#fff'],
    ];
}

/** Base web path for bundled payment method logos */
define('PM_LOGO_WEB_PATH',  '/assets/img/pm-logos/');
define('PM_LOGO_DISK_PATH', __DIR__ . '/../assets/img/pm-logos/');

/**
 * Returns inline HTML for a payment method logo badge.
 * Priority:  1) admin-uploaded image  2) bundled preset logo  3) gradient badge
 */
function pmLogoHtml(string $logoType, string $name, string $color, int $size = 44, string $logoImage = ''): string {
    $br  = round($size * 0.27) . 'px';
    $alt = htmlspecialchars($name, ENT_QUOTES);
    $imgStyle = "width:{$size}px;height:{$size}px;border-radius:{$br};object-fit:contain;"
              . "flex-shrink:0;display:block;background:#fff;padding:2px;box-sizing:border-box;";

    /* 1. Admin-uploaded custom image */
    if ($logoImage && file_exists(UPLOADS_PATH . '/' . $logoImage)) {
        $src = '/uploads/' . htmlspecialchars($logoImage, ENT_QUOTES);
        return "<img src=\"{$src}\" alt=\"{$alt}\" style=\"{$imgStyle}\">";
    }

    /* 2. Bundled preset official logo */
    $presets = pmPresets();
    $p = $presets[$logoType] ?? null;

    if ($p && !empty($p['logo_img'])) {
        $diskFile = PM_LOGO_DISK_PATH . $p['logo_img'];
        if (file_exists($diskFile)) {
            $src = PM_LOGO_WEB_PATH . htmlspecialchars($p['logo_img'], ENT_QUOTES);
            return "<img src=\"{$src}\" alt=\"{$alt}\" style=\"{$imgStyle}\">";
        }
    }

    /* 3. Gradient + symbol badge fallback */
    if ($p) {
        $bg  = $p['bg'];
        $sym = $p['symbol'];
    } else {
        $bg  = "linear-gradient(135deg,{$color},{$color}99)";
        $sym = strtoupper(substr(strip_tags($name), 0, 2));
    }
    $fs = (strlen(strip_tags($sym)) > 2) ? '.75rem' : '1rem';

    return "<div class=\"pm-logo\" style=\"width:{$size}px;height:{$size}px;border-radius:{$br};background:{$bg};"
         . "display:flex;align-items:center;justify-content:center;font-size:{$fs};font-weight:800;"
         . "color:#fff;letter-spacing:-.5px;flex-shrink:0;\">"
         . htmlspecialchars($sym, ENT_QUOTES) . "</div>";
}

/** Type labels */
function pmTypeLabel(string $type): string {
    return match($type) {
        'mobile_wallet' => 'Mobile Wallet',
        'bank'          => 'Bank Transfer',
        'crypto'        => 'Cryptocurrency',
        default         => 'Other',
    };
}

/** Load & sort enabled payment methods */
function getEnabledPaymentMethods(): array {
    $methods = readJson('payment_methods');
    $methods = array_filter($methods, fn($m) => !empty($m['enabled']));
    usort($methods, fn($a, $b) => ($a['order'] ?? 0) <=> ($b['order'] ?? 0));
    return array_values($methods);
}

/** Handle payment logo image upload — returns ['ok'=>bool,'path'=>string,'msg'=>string] */
function handleLogoUpload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'msg' => 'Upload error.'];
    }
    if ($file['size'] > 2 * 1024 * 1024) {
        return ['ok' => false, 'path' => '', 'msg' => 'Logo image must be under 2 MB.'];
    }
    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $allowed = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    if (!in_array($mime, $allowed, true)) {
        return ['ok' => false, 'path' => '', 'msg' => 'Only JPEG, PNG, GIF or WebP images allowed for logo.'];
    }
    $ext     = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fname   = 'logo_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dir     = UPLOADS_PATH . '/payment_logos/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . $fname)) {
        return ['ok' => false, 'path' => '', 'msg' => 'Failed to save logo image.'];
    }
    return ['ok' => true, 'path' => 'payment_logos/' . $fname, 'msg' => ''];
}

/** Handle QR code image upload — returns ['ok'=>bool,'path'=>string,'msg'=>string] */
function handleQrUpload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) return ['ok'=>false,'path'=>'','msg'=>'Upload error.'];
    if ($file['size'] > 2 * 1024 * 1024) return ['ok'=>false,'path'=>'','msg'=>'QR image must be under 2 MB.'];
    $mime = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    if (!in_array($mime, ['image/jpeg','image/png','image/gif','image/webp'], true))
        return ['ok'=>false,'path'=>'','msg'=>'Only JPEG/PNG/GIF/WebP allowed for QR code.'];
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fname = 'qr_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dir   = UPLOADS_PATH . '/payment_qr/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . $fname))
        return ['ok'=>false,'path'=>'','msg'=>'Failed to save QR image.'];
    return ['ok'=>true,'path'=>'payment_qr/' . $fname,'msg'=>''];
}

/** Handle ad media upload (image or video) — returns ['ok'=>bool,'path'=>string,'type'=>string,'msg'=>string] */
function handleAdMediaUpload(array $file): array {
    if ($file['error'] !== UPLOAD_ERR_OK) {
        return ['ok' => false, 'path' => '', 'type' => '', 'msg' => 'Upload error.'];
    }
    $maxSize = 20 * 1024 * 1024; // 20 MB for video
    if ($file['size'] > $maxSize) {
        return ['ok' => false, 'path' => '', 'type' => '', 'msg' => 'Ad media must be under 20 MB.'];
    }
    $mime    = (new finfo(FILEINFO_MIME_TYPE))->file($file['tmp_name']);
    $imgTypes = ['image/jpeg', 'image/png', 'image/gif', 'image/webp'];
    $vidTypes = ['video/mp4', 'video/webm', 'video/ogg'];
    $allTypes = array_merge($imgTypes, $vidTypes);
    if (!in_array($mime, $allTypes, true)) {
        return ['ok' => false, 'path' => '', 'type' => '', 'msg' => 'Only JPEG/PNG/GIF/WebP images or MP4/WebM videos allowed.'];
    }
    $mediaType = in_array($mime, $vidTypes, true) ? 'video' : 'image';
    $ext   = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $fname = 'ad_' . bin2hex(random_bytes(8)) . '.' . $ext;
    $dir   = UPLOADS_PATH . '/ads/';
    if (!is_dir($dir)) mkdir($dir, 0755, true);
    if (!move_uploaded_file($file['tmp_name'], $dir . $fname)) {
        return ['ok' => false, 'path' => '', 'type' => '', 'msg' => 'Failed to save ad media.'];
    }
    return ['ok' => true, 'path' => 'ads/' . $fname, 'type' => $mediaType, 'msg' => ''];
}
