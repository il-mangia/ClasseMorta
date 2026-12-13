<?php
/**
 * Database locale SQLite (PDO) per To-Do, preferenze, sessioni e throttling.
 * Lo schema conserva le tabelle del vecchio backend, con l'aggiunta di quelle
 * necessarie a mantenere le sessioni su disco:
 * su un hosting PHP condiviso non esiste uno stato in memoria condiviso tra richieste.
 */
declare(strict_types=1);

class DatabaseUnavailable extends RuntimeException
{
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!extension_loaded('pdo_sqlite')) {
        throw new DatabaseUnavailable('Estensione pdo_sqlite non disponibile');
    }

    $path = (string) cm_config('db_path');
    $dir = dirname($path);
    if (!is_dir($dir) && !@mkdir($dir, 0700, true) && !is_dir($dir)) {
        throw new DatabaseUnavailable('Impossibile creare la directory SQLite');
    }
    if (!is_writable($dir) || (file_exists($path) && !is_writable($path))) {
        throw new DatabaseUnavailable('Directory o file SQLite non scrivibile');
    }

    $connection = new PDO('sqlite:' . $path, null, null, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $connection->exec('PRAGMA busy_timeout = 5000');
    $connection->exec('PRAGMA secure_delete = ON');
    @chmod($path, 0600);
    $connection->exec('PRAGMA foreign_keys = ON');
    db_init($connection);
    db_migrate_preferences($connection);
    return $pdo = $connection;
}

function db_init(PDO $pdo): void
{
    $pdo->exec(<<<'SQL'
CREATE TABLE IF NOT EXISTS users (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    username TEXT NOT NULL UNIQUE,
    display_name TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS todo_items (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    title TEXT NOT NULL,
    description TEXT,
    completed INTEGER NOT NULL DEFAULT 0,
    priority INTEGER NOT NULL DEFAULT 0,
    due_date TEXT,
    source TEXT NOT NULL DEFAULT 'manual',
    source_id TEXT,
    created_at TEXT NOT NULL,
    updated_at TEXT NOT NULL,
    completed_at TEXT
);
CREATE INDEX IF NOT EXISTS idx_todo_user ON todo_items(user_id);
CREATE TABLE IF NOT EXISTS user_preferences (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL REFERENCES users(id) ON DELETE CASCADE,
    key TEXT NOT NULL,
    value TEXT,
    updated_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS account_preferences (
    account_key TEXT NOT NULL, key TEXT NOT NULL, value TEXT NOT NULL,
    updated_at TEXT NOT NULL, PRIMARY KEY(account_key, key)
);
CREATE TABLE IF NOT EXISTS class_timetables (
    school_code TEXT NOT NULL, class_name TEXT NOT NULL, school_year TEXT NOT NULL,
    source_url TEXT NOT NULL, source_hash TEXT NOT NULL,
    timetable_json TEXT NOT NULL, updated_at TEXT NOT NULL, next_scan_after TEXT NOT NULL,
    PRIMARY KEY(school_code, class_name, school_year)
);
CREATE TABLE IF NOT EXISTS class_timetable_attempts (
    cache_key TEXT PRIMARY KEY, expires_at INTEGER NOT NULL
);
CREATE TABLE IF NOT EXISTS cache_entries (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    key TEXT NOT NULL UNIQUE,
    value TEXT NOT NULL,
    expires_at TEXT NOT NULL,
    created_at TEXT NOT NULL
);
CREATE TABLE IF NOT EXISTS app_sessions (
    token TEXT PRIMARY KEY,
    username TEXT NOT NULL,
    cv_uid TEXT,
    cv_ident TEXT,
    cv_cookie TEXT,
    expires_at INTEGER NOT NULL,
    created_at INTEGER NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_sessions_expiry ON app_sessions(expires_at);
CREATE TABLE IF NOT EXISTS absence_consents (
    account_key TEXT PRIMARY KEY NOT NULL,
    grant_id TEXT NOT NULL,
    notice_version TEXT NOT NULL,
    granted_at INTEGER NOT NULL,
    revoked_at INTEGER
);
CREATE TABLE IF NOT EXISTS login_attempts (
    scope TEXT NOT NULL,
    name TEXT NOT NULL,
    expires_at INTEGER NOT NULL,
    count INTEGER NOT NULL DEFAULT 0,
    PRIMARY KEY (scope, name)
);
CREATE TABLE IF NOT EXISTS timetables (
    id INTEGER PRIMARY KEY AUTOINCREMENT,
    user_id INTEGER NOT NULL UNIQUE REFERENCES users(id) ON DELETE CASCADE,
    school_code TEXT,
    class_name TEXT,
    source_type TEXT NOT NULL DEFAULT 'upload',
    source_url TEXT,
    source_hash TEXT,
    timetable_json TEXT NOT NULL,
    model_used TEXT,
    last_scanned_at TEXT NOT NULL,
    next_scan_after TEXT NOT NULL,
    updated_at TEXT NOT NULL
);
CREATE INDEX IF NOT EXISTS idx_timetables_user ON timetables(user_id);
CREATE INDEX IF NOT EXISTS idx_timetables_school_class ON timetables(school_code, class_name);
CREATE INDEX IF NOT EXISTS idx_timetables_source_hash ON timetables(source_hash);
SQL);
}

function cm_datetime(): string
{
    return gmdate('Y-m-d\TH:i:s');
}

function get_or_create_user(string $username): array
{
    $pdo = db();
    $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
    $stmt->execute([$username]);
    $user = $stmt->fetch();
    if ($user) {
        return $user;
    }
    $now = cm_datetime();
    try {
        $stmt = $pdo->prepare('INSERT INTO users (username, display_name, created_at, updated_at) VALUES (?, ?, ?, ?)');
        $stmt->execute([$username, $username, $now, $now]);
        $id = (int) $pdo->lastInsertId();
    } catch (PDOException $e) {
        $stmt = $pdo->prepare('SELECT * FROM users WHERE username = ? LIMIT 1');
        $stmt->execute([$username]);
        $user = $stmt->fetch();
        if ($user) {
            return $user;
        }
        throw $e;
    }
    return get_user_by_id($id);
}

function get_user_by_id(int $id): array
{
    $stmt = db()->prepare('SELECT * FROM users WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        throw new RuntimeException('Utente non trovato');
    }
    return $row;
}

function find_local_user_id(string $username): ?int
{
    $stmt = db()->prepare('SELECT id FROM users WHERE username = ?');
    $stmt->execute([$username]);
    $id = $stmt->fetchColumn();
    return $id === false ? null : (int) $id;
}

/** Chiave locale, separata dal DB. Il file non è pubblico e non va distribuito. */
function db_privacy_key(): string
{
    static $key = null;
    if ($key !== null) return $key;
    $configured = cm_config('privacy_secret');
    if (is_string($configured) && preg_match('/^[a-fA-F0-9]{64}$/D', $configured)) {
        return $key = hex2bin($configured);
    }
    $path = (string) cm_config('db_path') . '.secret';
    $old = umask(0077);
    $handle = @fopen($path, 'c+b');
    umask($old);
    if (!$handle) throw new DatabaseUnavailable('Chiave privacy non disponibile');
    try {
        if (!flock($handle, LOCK_EX)) throw new DatabaseUnavailable('Chiave privacy non disponibile');
        @chmod($path, 0600);
        rewind($handle);
        $value = stream_get_contents($handle);
        if ($value === '') {
            $value = random_bytes(32);
            rewind($handle);
            if (fwrite($handle, $value) !== 32 || !fflush($handle)) {
                throw new DatabaseUnavailable('Chiave privacy non disponibile');
            }
        }
        if (!is_string($value) || strlen($value) !== 32) throw new DatabaseUnavailable('Chiave privacy non valida');
        return $key = $value;
    } finally {
        flock($handle, LOCK_UN);
        fclose($handle);
    }
}

function db_preference_key(string $username): string
{
    return hash_hmac('sha256', "preferences\0" . $username, db_privacy_key());
}

/** Lettura senza creare un record utente. Le preferenze storiche sono migrate in fase di manutenzione. */
function get_user_preferences(string $username): array
{
    $stmt = db()->prepare('SELECT key, value FROM account_preferences WHERE account_key = ? AND updated_at > ?');
    $stmt->execute([db_preference_key($username), gmdate('Y-m-d\TH:i:s', time() - 365 * 86400)]);
    $prefs = [];
    foreach ($stmt->fetchAll() as $row) $prefs[(string) $row['key']] = (string) $row['value'];
    return $prefs;
}

function set_user_preference(string $username, string $key, string $value): void
{
    $stmt = db()->prepare('INSERT INTO account_preferences (account_key, key, value, updated_at)
        VALUES (?, ?, ?, ?) ON CONFLICT(account_key, key) DO UPDATE SET value=excluded.value, updated_at=excluded.updated_at');
    $stmt->execute([db_preference_key($username), $key, $value, cm_datetime()]);
}

function reset_user_preferences(string $username): void
{
    $stmt = db()->prepare('DELETE FROM account_preferences WHERE account_key = ?');
    $stmt->execute([db_preference_key($username)]);
}

function db_migrate_preferences(PDO $pdo): void
{
    $rows = $pdo->query('SELECT u.username, p.id, p.key, p.value, p.updated_at FROM user_preferences p JOIN users u ON u.id=p.user_id ORDER BY p.updated_at DESC, p.id DESC')->fetchAll();
    if (!$rows) return;
    $pdo->beginTransaction();
    try {
        $save = $pdo->prepare('INSERT INTO account_preferences (account_key,key,value,updated_at) VALUES (?,?,?,?)
            ON CONFLICT(account_key,key) DO NOTHING');
        $remove = $pdo->prepare('DELETE FROM user_preferences WHERE id=?');
        foreach ($rows as $row) {
            $save->execute([db_preference_key($row['username']), $row['key'], $row['value'], $row['updated_at']]);
            $remove->execute([$row['id']]);
        }
        $pdo->commit();
    } catch (Throwable $e) {
        $pdo->rollBack();
        throw $e;
    }
}

/** Autenticazione dei token e cifratura del cookie remote session; niente password. */
function db_token_hash(string $token): string
{
    return 'h1:' . hash('sha256', $token);
}

function db_seal_session_cookie(?string $cookie): ?string
{
    if ($cookie === null) return null;
    $iv = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt($cookie, 'aes-256-gcm', db_privacy_key(), OPENSSL_RAW_DATA, $iv, $tag);
    if ($encrypted === false) throw new DatabaseUnavailable('Cifratura sessione non disponibile');
    return 'v1:' . base64_encode($iv . $tag . $encrypted);
}

function db_open_session_cookie(?string $cookie): ?string
{
    if ($cookie === null) return null;
    if (!str_starts_with($cookie, 'v1:')) return $cookie;
    $raw = base64_decode(substr($cookie, 3), true);
    if ($raw === false || strlen($raw) < 28) return null;
    $value = openssl_decrypt(substr($raw, 28), 'aes-256-gcm', db_privacy_key(), OPENSSL_RAW_DATA, substr($raw, 0, 12), substr($raw, 12, 16));
    return $value === false ? null : $value;
}

/**
 * Validazione dei campi To-Do. Ritorna null se i dati non sono validi.
 * I campi ammessi sono gli stessi di database.py: title, description,
 * priority, due_date, completed (completed vietato in creazione).
 */
function validated_todo(mixed $data, bool $creating = false): ?array
{
    if (!is_array($data)) {
        return null;
    }
    $allowed = ['title', 'description', 'priority', 'due_date', 'completed'];
    if ($creating) {
        $allowed = array_values(array_diff($allowed, ['completed']));
    }
    foreach (array_keys($data) as $key) {
        if (!in_array($key, $allowed, true)) {
            return null;
        }
    }
    if ($creating && !array_key_exists('title', $data)) {
        return null;
    }

    $result = $data;
    if (array_key_exists('title', $result)) {
        $title = $result['title'];
        if (!is_string($title)) {
            return null;
        }
        $title = trim($title);
        if ($title === '' || cm_text_length($title) > 500) {
            return null;
        }
        $result['title'] = $title;
    }
    if (array_key_exists('description', $result)) {
        $description = $result['description'];
        if ($description !== null && (!is_string($description) || cm_text_length($description) > 5000)) {
            return null;
        }
    }
    if (array_key_exists('priority', $result)) {
        $priority = $result['priority'];
        if (is_string($priority) && ctype_digit($priority)) {
            $priority = (int) $priority;
        }
        if (!is_int($priority) || !in_array($priority, [0, 1, 2], true)) {
            return null;
        }
        $result['priority'] = $priority;
    }
    if (array_key_exists('completed', $result)) {
        $completed = $result['completed'];
        if (is_string($completed)) {
            $completed = filter_var($completed, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
        }
        if (!is_bool($completed)) {
            return null;
        }
        $result['completed'] = $completed;
    }
    if (($result['due_date'] ?? null) !== null) {
        $due = $result['due_date'];
        if (!is_string($due) || strlen($due) !== 10) {
            return null;
        }
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $due, new DateTimeZone('UTC'));
        $errors = DateTimeImmutable::getLastErrors();
        if ($parsed === false || ($errors && ($errors['warning_count'] > 0 || $errors['error_count'] > 0)) || $parsed->format('Y-m-d') !== $due) {
            return null;
        }
        $result['due_date'] = $due . 'T00:00:00';
    }
    return $result;
}

function todo_to_array(array $row): array
{
    return [
        'id' => (int) $row['id'],
        'title' => $row['title'],
        'description' => $row['description'],
        'completed' => (int) $row['completed'] === 1,
        'priority' => (int) $row['priority'],
        'due_date' => $row['due_date'],
        'source' => $row['source'],
        'source_id' => $row['source_id'],
        'created_at' => $row['created_at'],
        'completed_at' => $row['completed_at'],
    ];
}

/* --- To-Do List sul database SQL: una tabella {uid}_todo per utente --- */

/** La to-do funziona solo se le credenziali SQL sono configurate in config.php. */
function db_sql_enabled(): bool
{
    return cm_config('todo_sql_privacy_verified', false) === true
        && is_string(cm_config('db_ssl_ca')) && is_readable((string) cm_config('db_ssl_ca'))
        && !empty(cm_config('db_name'))
        && !empty(cm_config('db_user'))
        && !empty(cm_config('db_host'))
        && extension_loaded('pdo_mysql');
}

function db_sql(): PDO
{
    static $pdo = null;
    if ($pdo instanceof PDO) {
        return $pdo;
    }
    if (!db_sql_enabled()) {
        throw new DatabaseUnavailable('Database SQL non configurato');
    }
    $dsn = sprintf(
        'mysql:host=%s;port=%d;dbname=%s;charset=%s',
        cm_config('db_host'),
        (int) cm_config('db_port', 3306),
        cm_config('db_name'),
        cm_config('db_charset', 'utf8mb4')
    );
    $options = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ];
    // TLS obbligatorio (Enzonic): verifica il certificato con il CA bundle configurato
    // oppure quello di OpenSSL. La CA è un path locale, mai un dato di rete.
    $ca = cm_config('db_ssl_ca');
    if ($ca === null) {
        $ca = ini_get('openssl.cafile');
    }
    if (!empty($ca)) {
        $options[PDO::MYSQL_ATTR_SSL_CA] = $ca;
        $options[PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT] = true;
    }
    if (empty($ca)) throw new DatabaseUnavailable('TLS SQL non configurato');
    $pdo = new PDO($dsn, cm_config('db_user'), (string) cm_config('db_password'), $options);
    return $pdo;
}

/** Nome tabella per-utente `{ident}_todo`; l'ident ClasseViva è alfanumerico (es. S11160298X). */
function sql_todo_table(string $uid): string
{
    // Alfanumerico+underscore: nome di colonna sicuro, niente backtick/iniezione.
    if (!preg_match('/^[A-Za-z0-9_]{1,50}$/', $uid)) {
        throw new RuntimeException('UID ClasseViva non valido');
    }
    return $uid . '_todo';
}

/** Crea la tabella to-do dell'utente se non esiste: chiamata al login. */
function sql_todo_ensure_table(string $uid): void
{
    $table = sql_todo_table($uid);
    db_sql()->exec("CREATE TABLE IF NOT EXISTS `$table` (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        title VARCHAR(500) NOT NULL,
        description TEXT,
        completed TINYINT(1) NOT NULL DEFAULT 0,
        priority TINYINT NOT NULL DEFAULT 0,
        due_date DATE,
        source VARCHAR(50) NOT NULL DEFAULT 'manual',
        source_id VARCHAR(100),
        created_at DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        completed_at DATETIME
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
}

function sql_todo_exists(string $uid): bool
{
    $stmt=db_sql()->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name=?');
    $stmt->execute([sql_todo_table($uid)]);
    return (int) $stmt->fetchColumn() > 0;
}

function sql_reset_todos(string $uid): void
{
    if (!sql_todo_exists($uid)) return;
    $table = sql_todo_table($uid);
    db_sql()->exec('DELETE FROM `' . $table . '`');
}

function sql_get_todos(string $uid, ?bool $completed = null): array
{
    if (!sql_todo_exists($uid)) return [];
    db_sql()->prepare('DELETE FROM `' . sql_todo_table($uid) . '` WHERE updated_at <= ?')->execute([gmdate('Y-m-d H:i:s', time()-365*86400)]);
    $table = sql_todo_table($uid);
    $params = [];
    $sql = 'SELECT * FROM `' . $table . '`';
    if ($completed !== null) {
        $sql .= ' WHERE completed = ?';
        $params[] = $completed ? 1 : 0;
    }
    // Nullslast: le scadenze nulle vengono dopo le date esistenti.
    $sql .= ' ORDER BY priority DESC, due_date IS NULL ASC, due_date ASC, created_at DESC';
    $stmt = db_sql()->prepare($sql);
    $stmt->execute($params);
    return array_map('todo_to_array', $stmt->fetchAll());
}

function sql_create_todo(string $uid, array $data): array
{
    sql_todo_ensure_table($uid);
    $table = sql_todo_table($uid);
    $now = cm_datetime();
    $stmt = db_sql()->prepare(
        'INSERT INTO `' . $table . '`
         (title, description, completed, priority, due_date, source, source_id, created_at, updated_at, completed_at)
         VALUES (?, ?, 0, ?, ?, ?, ?, ?, ?, NULL)'
    );
    $stmt->execute([
        $data['title'],
        $data['description'] ?? null,
        $data['priority'] ?? 0,
        ($data['due_date'] ?? '') !== '' ? substr((string) $data['due_date'], 0, 10) : null,
        $data['source'] ?? 'manual',
        $data['source_id'] ?? null,
        $now,
        $now,
    ]);
    $id = (int) db_sql()->lastInsertId();
    $stmt = db_sql()->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return todo_to_array($stmt->fetch());
}

function sql_update_todo(string $uid, int $id, array $data): ?array
{
    $table = sql_todo_table($uid);
    $pdo = db_sql();
    $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    $row = $stmt->fetch();
    if (!$row) {
        return null;
    }
    $fields = [];
    $params = [];
    foreach (['title', 'description', 'priority'] as $field) {
        if (array_key_exists($field, $data)) {
            $fields[] = $field . ' = ?';
            $params[] = $data[$field];
        }
    }
    if (array_key_exists('due_date', $data)) {
        $fields[] = 'due_date = ?';
        $value = (string) $data['due_date'];
        $params[] = $value !== '' ? substr($value, 0, 10) : null;
    }
    if (array_key_exists('completed', $data)) {
        $fields[] = 'completed = ?';
        $params[] = $data['completed'] ? 1 : 0;
        $fields[] = 'completed_at = ?';
        $params[] = $data['completed'] ? (string) $row['completed_at'] : null;
        if ((string) $row['completed_at'] === '') {
            $params[count($params) - 1] = cm_datetime();
        }
    }
    $fields[] = 'updated_at = ?';
    $params[] = cm_datetime();
    $params[] = $id;
    $stmt = $pdo->prepare('UPDATE `' . $table . '` SET ' . implode(', ', $fields) . ' WHERE id = ?');
    $stmt->execute($params);
    $stmt = $pdo->prepare('SELECT * FROM `' . $table . '` WHERE id = ? LIMIT 1');
    $stmt->execute([$id]);
    return todo_to_array($stmt->fetch());
}

function sql_delete_todo(string $uid, int $id): bool
{
    $table = sql_todo_table($uid);
    $stmt = db_sql()->prepare('DELETE FROM `' . $table . '` WHERE id = ?');
    $stmt->execute([$id]);
    return $stmt->rowCount() > 0;
}

/* --- Orario scolastico (OCR): tabella `timetables` condivisa, una riga per utente --- */

/** Crea la tabella condivisa `timetables` se non esiste (chiamata on-demand). */
function sql_timetable_ensure_table(): void
{
    db_sql()->exec('CREATE TABLE IF NOT EXISTS `timetables` (
        id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        user_key VARCHAR(50) NOT NULL,
        school_code VARCHAR(50),
        class_name VARCHAR(100),
        source_type VARCHAR(20) NOT NULL DEFAULT \'upload\',
        source_url VARCHAR(500),
        source_hash CHAR(64),
        timetable_json TEXT NOT NULL,
        model_used VARCHAR(100),
        last_scanned_at DATETIME NOT NULL,
        next_scan_after DATETIME NOT NULL,
        updated_at DATETIME NOT NULL,
        UNIQUE KEY uk_timetables_user (user_key),
        KEY idx_timetables_hash (source_hash),
        KEY idx_timetables_school_class (school_code, class_name)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4');
}

/** MySQL/MariaDB DATETIME non accetta il separatore ISO `T`: lo normalizza a spazio. */
function sql_mysql_datetime(string $iso): string
{
    return str_replace('T', ' ', $iso);
}

/** User key per la tabella oraria: stesso pattern della to-do (alphanumerico). */
function sql_timetable_key(string $key): string
{
    if (!preg_match('/^[A-Za-z0-9_]{1,50}$/', $key)) {
        throw new RuntimeException('User key non valida per la tabella timetables');
    }
    return $key;
}

function sql_get_timetable(string $userKey): ?array
{
    sql_timetable_ensure_table();
    $stmt = db_sql()->prepare('SELECT * FROM `timetables` WHERE user_key = ? LIMIT 1');
    $stmt->execute([sql_timetable_key($userKey)]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function sql_find_timetable_by_hash(string $hash, ?string $targetClass = null): ?array
{
    sql_timetable_ensure_table();
    $stmt = db_sql()->prepare(
        'SELECT * FROM `timetables` WHERE source_hash = ? AND next_scan_after > ? ORDER BY last_scanned_at DESC'
    );
    $stmt->execute([$hash, sql_mysql_datetime(cm_datetime())]);
    $rows = $stmt->fetchAll();
    foreach ($rows as $row) {
        $stored = strtoupper(preg_replace('/\s+/', '', trim((string) ($row['class_name'] ?? ''))));
        $wanted = $targetClass === null ? '' : strtoupper(preg_replace('/\s+/', '', trim($targetClass)));
        if ($wanted === '' || $stored === $wanted) {
            return $row;
        }
    }
    return null;
}

function sql_upsert_timetable(string $userKey, array $timetable, array $meta): void
{
    sql_timetable_ensure_table();
    $pdo = db_sql();
    $now = cm_datetime();
    $nextScan = (string) ($meta['next_scan_after'] ?? '');
    $json = json_encode($timetable, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);
    $key = sql_timetable_key($userKey);

    $fields = [
        'school_code' => $meta['school_code'] ?? null,
        'class_name' => $meta['class_name'] ?? null,
        'source_type' => in_array($meta['source_type'] ?? 'upload', ['upload', 'url', 'cache'], true) ? $meta['source_type'] : 'upload',
        'source_url' => $meta['source_url'] ?? null,
        'source_hash' => $meta['source_hash'] ?? null,
        'timetable_json' => $json,
        'model_used' => $meta['model_used'] ?? null,
        'last_scanned_at' => sql_mysql_datetime($now),
        'next_scan_after' => sql_mysql_datetime($nextScan !== '' ? $nextScan : cm_datetime()),
        'updated_at' => sql_mysql_datetime($now),
    ];
    $colNames = array_keys($fields);
    $cols = implode(', ', array_map(static fn($c) => "`$c`", $colNames));
    $sets = implode(', ', array_map(static fn($c) => "`$c` = ?", $colNames));
    $stmt = $pdo->prepare(
        "INSERT INTO `timetables` (user_key, $cols) VALUES (" . str_repeat('?, ', count($fields)) . '?' . ")
         ON DUPLICATE KEY UPDATE $sets"
    );
    $params = array_merge([$key], array_values($fields), array_values($fields));
    $stmt->execute($params);
}

function sql_refresh_timetable_scan(string $userKey, string $nextScan): void
{
    sql_timetable_ensure_table();
    $stmt = db_sql()->prepare(
        'UPDATE `timetables` SET last_scanned_at = ?, next_scan_after = ?, updated_at = ? WHERE user_key = ?'
    );
    $now = sql_mysql_datetime(cm_datetime());
    $stmt->execute([$now, sql_mysql_datetime($nextScan), $now, sql_timetable_key($userKey)]);
}

function sql_delete_timetable(string $userKey): bool
{
    sql_timetable_ensure_table();
    $stmt = db_sql()->prepare('DELETE FROM `timetables` WHERE user_key = ?');
    $stmt->execute([sql_timetable_key($userKey)]);
    return $stmt->rowCount() > 0;
}

/* --- Sessioni lato server --- */

/** Scadenze logiche, pulizia fisica alla successiva richiesta o via job CLI. */
function db_sessions_cleanup(): void
{
    $pdo = db();
    $now = time();
    $pdo->prepare('DELETE FROM app_sessions WHERE expires_at <= ?')->execute([$now]);
    $pdo->prepare('DELETE FROM cache_entries WHERE expires_at <= ?')->execute([cm_datetime()]);
    $pdo->prepare('DELETE FROM login_attempts WHERE expires_at <= ?')->execute([$now]);
    $cutoff = gmdate('Y-m-d\TH:i:s', $now - 365 * 86400);
    $pdo->prepare('DELETE FROM account_preferences WHERE updated_at <= ?')->execute([$cutoff]);
    // Consenso rinnovabile dopo un anno; prova minima conservata un ulteriore anno.
    $pdo->prepare('DELETE FROM absence_consents WHERE COALESCE(revoked_at, granted_at + 31536000) <= ?')->execute([$now - 31536000]);
    $pdo->prepare('DELETE FROM class_timetable_attempts WHERE expires_at <= ?')->execute([$now]);
    $pdo->prepare('DELETE FROM class_timetables WHERE updated_at <= ?')->execute([gmdate('Y-m-d\TH:i:s', $now - 7 * 86400)]);
    // Dati della vecchia modalità, non riutilizzati per l'OCR automatico.
    $pdo->prepare('DELETE FROM timetables WHERE next_scan_after <= ?')->execute([cm_datetime()]);
    $pdo->prepare('DELETE FROM todo_items WHERE updated_at <= ?')->execute([$cutoff]);
    $pdo->exec('DELETE FROM users WHERE NOT EXISTS (SELECT 1 FROM user_preferences WHERE user_id=users.id)
        AND NOT EXISTS (SELECT 1 FROM todo_items WHERE user_id=users.id)
        AND NOT EXISTS (SELECT 1 FROM timetables WHERE user_id=users.id)');
}

function db_session_get(?string $token): ?array
{
    if (!$token || str_starts_with($token, 'h1:')) return null;
    $pdo = db();
    db_sessions_cleanup();
    $hash = db_token_hash($token);
    $stmt = $pdo->prepare('SELECT * FROM app_sessions WHERE token IN (?, ?) AND expires_at > ? LIMIT 1');
    $stmt->execute([$hash, $token, time()]);
    $row = $stmt->fetch();
    if (!$row) return null;
    $cookie = db_open_session_cookie($row['cv_cookie']);
    if ($cookie === null && !empty($row['cv_cookie'])) {
        db_session_revoke($token);
        return null;
    }
    if ($row['token'] !== $hash || ($row['cv_cookie'] !== null && !str_starts_with($row['cv_cookie'], 'v1:'))) {
        $pdo->prepare('UPDATE app_sessions SET token=?, cv_cookie=? WHERE token=?')
            ->execute([$hash, db_seal_session_cookie($cookie), $row['token']]);
    }
    $row['token'] = $token;
    $row['cv_cookie'] = $cookie;
    return $row;
}

function db_session_create(string $username, array $clientData, int $lifetime): ?string
{
    $pdo = db();
    db_sessions_cleanup();
    if ((int) $pdo->query('SELECT COUNT(*) FROM app_sessions')->fetchColumn() >= 1024) return null;
    $token = random_token(32);
    $stmt = $pdo->prepare('INSERT INTO app_sessions (token, username, cv_uid, cv_ident, cv_cookie, expires_at, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)');
    $stmt->execute([db_token_hash($token), $username, $clientData['uid'] ?? null, $clientData['ident'] ?? null,
        db_seal_session_cookie($clientData['cookie'] ?? null), time() + $lifetime, time()]);
    return $token;
}

function db_session_revoke(?string $token): ?array
{
    if (!$token || str_starts_with($token, 'h1:')) return null;
    $pdo = db();
    $hash = db_token_hash($token);
    $stmt = $pdo->prepare('SELECT * FROM app_sessions WHERE token IN (?, ?) LIMIT 1');
    $stmt->execute([$hash, $token]);
    $row = $stmt->fetch();
    $pdo->prepare('DELETE FROM app_sessions WHERE token IN (?, ?)')->execute([$hash, $token]);
    return $row ?: null;
}

/** Identifica la scelta tra sessioni senza creare una riga in users. */
function db_absence_consent_key(string $token): ?string
{
    $stmt = db()->prepare(
        "SELECT username, COALESCE('ident:' || NULLIF(cv_ident, ''), 'uid:' || NULLIF(cv_uid, '')) AS profile
         FROM app_sessions WHERE token = ? AND expires_at > ?"
    );
    $stmt->execute([db_token_hash($token), time()]);
    $row = $stmt->fetch();
    if (!$row || $row['profile'] === null) {
        return null;
    }
    return hash('sha256', "absence-consent\0" . $row['username'] . "\0" . $row['profile']);
}

function db_absence_consent_id(string $token, string $version): ?string
{
    $key = db_absence_consent_key($token);
    if ($key === null) {
        return null;
    }
    $stmt = db()->prepare(
        'SELECT grant_id FROM absence_consents
         WHERE account_key = ? AND notice_version = ? AND revoked_at IS NULL AND granted_at > ?'
    );
    $stmt->execute([$key, $version, time() - 31536000]);
    $id = $stmt->fetchColumn();
    return is_string($id) ? $id : null;
}

function db_grant_absence_consent(string $token, string $version): bool
{
    $key = db_absence_consent_key($token);
    if ($key === null) {
        return false;
    }
    $now = time();
    $stmt = db()->prepare(
        'INSERT INTO absence_consents (account_key, grant_id, notice_version, granted_at)
         SELECT ?, ?, ?, ?
         WHERE EXISTS (SELECT 1 FROM app_sessions WHERE token = ? AND expires_at > ?)
         ON CONFLICT(account_key) DO UPDATE SET
             grant_id = excluded.grant_id,
             notice_version = excluded.notice_version,
             granted_at = excluded.granted_at,
             revoked_at = NULL
         WHERE absence_consents.revoked_at IS NOT NULL
            OR absence_consents.notice_version <> excluded.notice_version
            OR absence_consents.granted_at <= excluded.granted_at - 31536000'
    );
    $stmt->execute([$key, random_token(), $version, $now, db_token_hash($token), $now]);
    return db_absence_consent_id($token, $version) !== null;
}

function db_revoke_absence_consent(string $token): void
{
    $key = db_absence_consent_key($token);
    if ($key === null) {
        return;
    }
    $stmt = db()->prepare(
        'UPDATE absence_consents SET revoked_at = ?
         WHERE account_key = ? AND revoked_at IS NULL
           AND EXISTS (SELECT 1 FROM app_sessions WHERE token = ? AND expires_at > ?)'
    );
    $now = time();
    $stmt->execute([$now, $key, db_token_hash($token), $now]);
}

/* --- Throttling login --- */

function login_allow(string $address, string $username): bool
{
    $pdo = db();
    $now = time();
    $window = (int) cm_config('login_window', 300);
    $stmt = $pdo->prepare('DELETE FROM login_attempts WHERE expires_at <= ?');
    $stmt->execute([$now]);

    $keys = [
        ['source', $address, (int) cm_config('login_max_source', 20)],
        ['account', cm_lowercase($username), (int) cm_config('login_max_account', 8)],
    ];
    foreach ($keys as [$scope, $name, $limit]) {
        $stmt = $pdo->prepare('SELECT count FROM login_attempts WHERE scope = ? AND name = ? LIMIT 1');
        $stmt->execute([$scope, $name]);
        if ((int) $stmt->fetchColumn() >= $limit) {
            return false;
        }
    }
    $count = (int) $pdo->query('SELECT COUNT(*) FROM login_attempts')->fetchColumn();
    if ($count + count($keys) > 4096) {
        return false;
    }
    foreach ($keys as [$scope, $name]) {
        $stmt = $pdo->prepare(
            'INSERT INTO login_attempts (scope, name, expires_at, count) VALUES (?, ?, ?, 1)
             ON CONFLICT(scope, name) DO UPDATE SET count = count + 1'
        );
        $stmt->execute([$scope, $name, $now + $window]);
    }
    return true;
}

function login_clear_account(string $username): void
{
    $stmt = db()->prepare('DELETE FROM login_attempts WHERE scope = ? AND name = ?');
    $stmt->execute(['account', cm_lowercase($username)]);
}
