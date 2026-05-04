<?php
/*
 * ════════════════════════════════════════════════════════════════
 *  EarnZone  ·  File-Based TTL Cache
 *  ─────────────────────────────────────────────────────────────
 *  Avoids repeated expensive full-file scans (e.g. daily earnings,
 *  rate-limit checks, dashboard aggregates) by storing computed
 *  results in small per-key files with expiry timestamps.
 *
 *  Usage:
 *    fileCache()->remember('key', fn() => expensiveComputation(), 300);
 *    fileCache()->set('key', $value, 60);
 *    fileCache()->get('key');   // null if missing/expired
 *    fileCache()->delete('key');
 * ════════════════════════════════════════════════════════════════
 */

class FileCache
{
    private string $dir;
    private int    $defaultTtl;

    public function __construct(string $dir, int $defaultTtl = 300)
    {
        $this->dir        = $dir;
        $this->defaultTtl = $defaultTtl;
        if (!is_dir($dir)) @mkdir($dir, 0755, true);
    }

    public function get(string $key)
    {
        $path = $this->path($key);
        if (!file_exists($path)) return null;

        $raw = @file_get_contents($path);
        if ($raw === false) return null;

        $d = json_decode($raw, true);
        if (!is_array($d) || ($d['exp'] ?? 0) < time()) {
            @unlink($path);
            return null;
        }
        return $d['val'];
    }

    public function set(string $key, $value, ?int $ttl = null): void
    {
        $path = $this->path($key);
        $tmp  = $path . '.tmp.' . getmypid();
        $json = json_encode(['exp' => time() + ($ttl ?? $this->defaultTtl), 'val' => $value],
                            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($tmp, $json, LOCK_EX);
        rename($tmp, $path);
    }

    public function delete(string $key): void { @unlink($this->path($key)); }

    /** Get from cache; if missing/expired, compute via $fn, cache & return. */
    public function remember(string $key, callable $fn, ?int $ttl = null)
    {
        $v = $this->get($key);
        if ($v !== null) return $v;
        $v = $fn();
        $this->set($key, $v, $ttl);
        return $v;
    }

    /** Flush all cache entries (e.g. after bulk admin operations). */
    public function flush(): int
    {
        $files = glob($this->dir . '/*.json') ?: [];
        foreach ($files as $f) @unlink($f);
        return count($files);
    }

    /** Stats for the DB-Health dashboard. */
    public function stats(): array
    {
        $files   = glob($this->dir . '/*.json') ?: [];
        $bytes   = 0;
        $active  = 0;
        $expired = 0;
        $now     = time();
        foreach ($files as $f) {
            $bytes += (int)@filesize($f);
            $d = json_decode(@file_get_contents($f), true);
            if (is_array($d) && ($d['exp'] ?? 0) >= $now) $active++;
            else $expired++;
        }
        return [
            'entries' => count($files),
            'active'  => $active,
            'expired' => $expired,
            'bytes'   => $bytes,
        ];
    }

    private function path(string $key): string
    {
        return $this->dir . '/' . preg_replace('/[^a-zA-Z0-9_\-]/', '_', $key) . '.json';
    }
}

/** Singleton accessor */
function fileCache(): FileCache
{
    static $inst = null;
    if ($inst === null) $inst = new FileCache(DATA_PATH . '/cache', 300);
    return $inst;
}
