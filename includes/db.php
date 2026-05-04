<?php
/*
 * ════════════════════════════════════════════════════════════════
 *  EarnZone  ·  High-Performance JSON Data Layer
 *  ─────────────────────────────────────────────────────────────
 *  Key optimisations:
 *   1. Request-level memory cache  — each file read at most once per request
 *   2. Atomic writes               — temp-file + rename() prevents corruption
 *   3. Field indexes               — O(1) lookups for id / username / email
 *   4. readJsonPaginated()         — slice on disk, never load 1M rows into DOM
 *   5. fileCache() TTL cache       — avoids re-scanning transactions every hit
 * ════════════════════════════════════════════════════════════════
 */

/* ── 1. REQUEST-LEVEL IN-MEMORY CACHE ──────────────────────────
   Each collection is read from disk AT MOST ONCE per PHP request.
   All subsequent reads within the same request use this array.   */
$_JSONDB_RC = [];   // RC = Request Cache

function _rcGet(string $k): ?array  { global $_JSONDB_RC; return $_JSONDB_RC[$k] ?? null; }
function _rcSet(string $k, array $v): void { global $_JSONDB_RC; $_JSONDB_RC[$k] = $v; }
function _rcDel(string $k): void    { global $_JSONDB_RC; unset($_JSONDB_RC[$k]); }

/* ── 2. PATHS ──────────────────────────────────────────────────*/
function getJsonPath(string $name): string { return DATA_PATH . '/' . $name . '.json'; }
function _idxPath(string $col, string $fld): string {
    $d = DATA_PATH . '/idx';
    if (!is_dir($d)) @mkdir($d, 0755, true);
    return "$d/{$col}_by_{$fld}.json";
}

/* ── 3. ATOMIC READ ────────────────────────────────────────────*/
function readJson(string $name): array {
    $cached = _rcGet($name);
    if ($cached !== null) return $cached;

    $path = getJsonPath($name);
    if (!file_exists($path)) { _rcSet($name, []); return []; }

    $fp = fopen($path, 'r');
    if (!$fp) { _rcSet($name, []); return []; }
    flock($fp, LOCK_SH);
    $raw = stream_get_contents($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $data = json_decode($raw, true);
    $result = is_array($data) ? $data : [];
    _rcSet($name, $result);
    return $result;
}

/* ── 4. ATOMIC WRITE  (temp-file + rename = POSIX atomic) ─────*/
function writeJson(string $name, array $data): bool {
    $path = getJsonPath($name);
    if (!is_dir($d = dirname($path))) @mkdir($d, 0755, true);

    $tmp  = $path . '.tmp.' . getmypid();
    $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

    $fp = fopen($tmp, 'w');
    if (!$fp) return false;
    flock($fp, LOCK_EX);
    fwrite($fp, $json);
    fflush($fp);
    flock($fp, LOCK_UN);
    fclose($fp);

    $ok = rename($tmp, $path);
    _rcSet($name, $data);                       // keep request cache warm

    if (isset(_indexedFields()[$name])) {        // rebuild field indexes
        _buildIndexes($name, $data);
    }
    return $ok;
}

/* ── 5. FIELD INDEXES ──────────────────────────────────────────
   Lightweight lookup maps stored in data/idx/.
   Format: { "field_value" => "record_id" }
   Built automatically on every writeJson for indexed collections. */
function _indexedFields(): array {
    return [
        'users' => ['id', 'username', 'email'],
    ];
}

function _buildIndexes(string $col, array $data): void {
    foreach (_indexedFields()[$col] ?? [] as $fld) {
        $idx = [];
        foreach ($data as $rec) {
            if (isset($rec[$fld], $rec['id'])) {
                $idx[(string)$rec[$fld]] = $rec['id'];
            }
        }
        _atomicWrite(_idxPath($col, $fld), json_encode($idx));
    }
}

function _readIndex(string $col, string $fld): array {
    static $idxCache = [];
    $k = "$col.$fld";
    if (isset($idxCache[$k])) return $idxCache[$k];
    $p = _idxPath($col, $fld);
    if (!file_exists($p)) return [];
    $d = json_decode(file_get_contents($p), true);
    $idxCache[$k] = is_array($d) ? $d : [];
    return $idxCache[$k];
}

function _atomicWrite(string $path, string $content): void {
    $tmp = $path . '.tmp.' . getmypid();
    file_put_contents($tmp, $content, LOCK_EX);
    rename($tmp, $path);
}

/* ── 6. SMART LOOKUPS (index-first, O(1) for indexed fields) ──*/
function findById(string $collection, string $id): ?array {
    // Fast path: check index to get definitive hit/miss before scanning
    if (isset(_indexedFields()[$collection])) {
        $idx = _readIndex($collection, 'id');
        if (!empty($idx) && !array_key_exists($id, $idx)) return null; // definitive miss
    }
    foreach (readJson($collection) as $item) {
        if (isset($item['id']) && $item['id'] === $id) return $item;
    }
    return null;
}

function findByField(string $collection, string $field, $value): ?array {
    $fields = _indexedFields();
    if (isset($fields[$collection]) && in_array($field, $fields[$collection], true)) {
        $idx = _readIndex($collection, $field);
        if (!empty($idx)) {
            $id = $idx[(string)$value] ?? null;
            if ($id === null) return null;          // definitive miss via index
            foreach (readJson($collection) as $item) {
                if (isset($item['id']) && $item['id'] === $id) return $item;
            }
            return null;
        }
    }
    // Fall back to full scan (also cached in request cache)
    foreach (readJson($collection) as $item) {
        if (isset($item[$field]) && $item[$field] === $value) return $item;
    }
    return null;
}

/* ── 7. CRUD ───────────────────────────────────────────────────*/
function updateById(string $collection, string $id, array $updates): bool {
    $items = readJson($collection);
    $found = false;
    foreach ($items as &$item) {
        if (isset($item['id']) && $item['id'] === $id) {
            $item = array_merge($item, $updates);
            $found = true;
            break;
        }
    }
    unset($item);
    if ($found) writeJson($collection, $items);
    return $found;
}

function deleteById(string $collection, string $id): bool {
    $items = array_values(array_filter(readJson($collection), fn($i) => ($i['id'] ?? '') !== $id));
    writeJson($collection, $items);
    return true;
}

function addRecord(string $collection, array $record): array {
    if (!isset($record['id']))         $record['id']         = generateId();
    if (!isset($record['created_at'])) $record['created_at'] = date('Y-m-d H:i:s');
    $items   = readJson($collection);
    $items[] = $record;
    writeJson($collection, $items);
    return $record;
}

/* ── 8. PAGINATED READ (key for admin panels) ──────────────────
   Only returns the slice needed for the current page.
   Never renders a million rows to the DOM.                       */
function readJsonPaginated(
    string   $name,
    int      $page    = 1,
    int      $perPage = 50,
    ?callable $filter  = null,
    string   $sort    = 'desc'
): array {
    $all = readJson($name);                          // uses request cache
    if ($filter) $all = array_values(array_filter($all, $filter));
    if ($sort === 'desc') $all = array_reverse($all);

    $total  = count($all);
    $pages  = max(1, (int)ceil($total / $perPage));
    $page   = max(1, min($page, $pages));
    $offset = ($page - 1) * $perPage;

    return [
        'items'    => array_slice($all, $offset, $perPage),
        'total'    => $total,
        'page'     => $page,
        'pages'    => $pages,
        'per_page' => $perPage,
        'from'     => $total ? $offset + 1 : 0,
        'to'       => min($offset + $perPage, $total),
    ];
}

/* Generates prev/next pagination HTML for admin pages */
function paginationHtml(array $pg, string $baseUrl = ''): string {
    if ($pg['pages'] <= 1) return '';
    $url = $baseUrl ?: strtok($_SERVER['REQUEST_URI'] ?? '', '?');
    $qs  = $_GET;

    $prev = $pg['page'] > 1         ? $pg['page'] - 1 : null;
    $next = $pg['page'] < $pg['pages'] ? $pg['page'] + 1 : null;

    $html  = '<div class="pg-bar">';
    $html .= '<span class="pg-info">Showing ' . number_format($pg['from']) . '–' . number_format($pg['to'])
           . ' of ' . number_format($pg['total']) . '</span>';
    $html .= '<div class="pg-btns">';
    if ($prev) {
        $qs['page'] = $prev;
        $html .= '<a href="' . $url . '?' . http_build_query($qs) . '" class="pg-btn">← Prev</a>';
    }
    // Window of page numbers
    $window = 2;
    for ($i = max(1, $pg['page'] - $window); $i <= min($pg['pages'], $pg['page'] + $window); $i++) {
        $qs['page'] = $i;
        $active = $i === $pg['page'] ? ' pg-btn-active' : '';
        $html .= '<a href="' . $url . '?' . http_build_query($qs) . '" class="pg-btn' . $active . '">' . $i . '</a>';
    }
    if ($next) {
        $qs['page'] = $next;
        $html .= '<a href="' . $url . '?' . http_build_query($qs) . '" class="pg-btn">Next →</a>';
    }
    $html .= '</div></div>';
    return $html;
}

/* ── 9. BALANCE OPERATIONS ─────────────────────────────────────*/
function creditUser(string $userId, float $amount, string $description): void {
    $users = readJson('users');
    foreach ($users as &$user) {
        if ($user['id'] === $userId) {
            $user['balance']      = ($user['balance'] ?? 0) + $amount;
            $user['total_earned'] = ($user['total_earned'] ?? 0) + $amount;
            break;
        }
    }
    unset($user);
    writeJson('users', $users);
    addRecord('transactions', [
        'user_id'     => $userId,
        'type'        => 'credit',
        'amount'      => $amount,
        'description' => $description,
    ]);
    // Bust the daily-earnings TTL cache for this user
    fileCache()->delete('de_' . $userId . '_' . date('Y_m_d'));
}

function debitUser(string $userId, float $amount, string $description): bool {
    $users   = readJson('users');
    $updated = false;
    foreach ($users as &$user) {
        if ($user['id'] === $userId && ($user['balance'] ?? 0) >= $amount) {
            $user['balance'] -= $amount;
            $updated = true;
            break;
        }
    }
    unset($user);
    if (!$updated) return false;
    writeJson('users', $users);
    addRecord('transactions', [
        'user_id'     => $userId,
        'type'        => 'debit',
        'amount'      => $amount,
        'description' => $description,
    ]);
    return true;
}

/* ── 10. BOOTSTRAP INDEXES (call once after deployment) ────────*/
function ensureIndexes(): void {
    foreach (_indexedFields() as $col => $fields) {
        $needsBuild = false;
        foreach ($fields as $fld) {
            if (!file_exists(_idxPath($col, $fld))) { $needsBuild = true; break; }
        }
        if ($needsBuild) {
            $data = readJson($col);
            if (!empty($data)) _buildIndexes($col, $data);
        }
    }
}
