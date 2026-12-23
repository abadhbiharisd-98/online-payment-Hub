<?php

if (!defined('MYSQLI_ASSOC')) define('MYSQLI_ASSOC', 1);
if (!defined('MYSQLI_NUM')) define('MYSQLI_NUM', 2);
if (!defined('MYSQLI_BOTH')) define('MYSQLI_BOTH', 3);

if (!class_exists('PGResultWrapper')) {
    class PGResultWrapper {
        public int $num_rows = 0;
        private array $rows = [];
        private int $pos = 0;

        public function __construct(\PDOStatement $stmt) {
            $this->rows = $stmt->fetchAll(\PDO::FETCH_BOTH);
            $this->num_rows = count($this->rows);
        }

        public function fetch_array(int $mode = MYSQLI_BOTH): ?array {
            if ($this->pos >= $this->num_rows) {
                return null;
            }
            $row = $this->rows[$this->pos++];
            if ($mode === MYSQLI_ASSOC) {
                return array_filter($row, 'is_string', ARRAY_FILTER_USE_KEY);
            }
            if ($mode === MYSQLI_NUM) {
                return array_filter($row, 'is_int', ARRAY_FILTER_USE_KEY);
            }
            return $row;
        }

        public function fetch_assoc(): ?array {
            return $this->fetch_array(MYSQLI_ASSOC);
        }

        public function fetch_row(): ?array {
            return $this->fetch_array(MYSQLI_NUM);
        }

        public function free(): void {
            $this->rows = [];
            $this->num_rows = 0;
            $this->pos = 0;
        }
    }
}

if (!class_exists('PGConnectionWrapper')) {
    class PGConnectionWrapper {
        public ?\PDO $pdo = null;
        public string $error = '';
        public int $errno = 0;
        public ?string $connect_error = null;
        public int $connect_errno = 0;
        public int $insert_id = 0;
        public string $server_info = '';

        public function __construct(string $dsn, string $user, string $pass) {
            $this->pdo = new \PDO($dsn, $user, $pass, [
                \PDO::ATTR_ERRMODE => \PDO::ERRMODE_EXCEPTION,
            ]);
            $this->server_info = (string)$this->pdo->getAttribute(\PDO::ATTR_SERVER_VERSION);
        }

        private function translateSql(string $sql): string {
            $trimmed = trim($sql);

            // Handle MySQL metadata queries used by DBConnection / test_db
            if (preg_match("/^SHOW\s+TABLES\s+LIKE\s+'([^']+)'\s*;?$/i", $trimmed, $m)) {
                $tbl = str_replace("'", "''", $m[1]);
                return "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' AND table_name LIKE '{$tbl}'";
            }
            if (preg_match("/^SHOW\s+TABLES\s*;?$/i", $trimmed)) {
                return "SELECT table_name FROM information_schema.tables WHERE table_schema = 'public' ORDER BY table_name";
            }
            if (preg_match("/^SHOW\s+COLUMNS\s+FROM\s+`?([a-zA-Z0-9_]+)`?\s+LIKE\s+'([^']+)'\s*;?$/i", $trimmed, $m)) {
                $tbl = str_replace("'", "''", $m[1]);
                $col = str_replace("'", "''", $m[2]);
                return "SELECT column_name FROM information_schema.columns WHERE table_schema = 'public' AND table_name = '{$tbl}' AND column_name = '{$col}'";
            }

            // Strip MySQL backticks outside single-quoted string literals
            $out = '';
            $inQuote = false;
            $len = strlen($sql);
            for ($i = 0; $i < $len; $i++) {
                $ch = $sql[$i];
                if ($ch === "'") {
                    if ($inQuote && $i + 1 < $len && $sql[$i + 1] === "'") {
                        $out .= "''";
                        $i++;
                        continue;
                    }
                    $inQuote = !$inQuote;
                    $out .= $ch;
                } elseif ($ch === '`' && !$inQuote) {
                    $out .= '"';
                } else {
                    $out .= $ch;
                }
            }

            // Translate unix_timestamp(...) if any remain
            $out = preg_replace('/\bunix_timestamp\s*\(/i', 'EXTRACT(EPOCH FROM ', $out);

            return $out;
        }

        public function query(string $sql) {
            if (!$this->pdo) {
                $this->error = 'Connection closed.';
                return false;
            }
            $this->error = '';
            $this->errno = 0;
            try {
                $pgSql = $this->translateSql($sql);
                $stmt = $this->pdo->query($pgSql);
                if ($stmt === false) {
                    return false;
                }
                if (preg_match('/^\s*INSERT\b/i', $pgSql)) {
                    try {
                        $this->insert_id = (int)$this->pdo->lastInsertId();
                    } catch (\Throwable $e) {
                        $this->insert_id = 0;
                    }
                }
                if ($stmt->columnCount() > 0) {
                    return new PGResultWrapper($stmt);
                }
                return true;
            } catch (\Throwable $e) {
                $this->error = $e->getMessage();
                $this->errno = is_numeric($e->getCode()) ? (int)$e->getCode() : 1;
                return false;
            }
        }

        public function execRaw(string $sql): void {
            if ($this->pdo) {
                $this->pdo->exec($sql);
            }
        }

        public function real_escape_string(string $str): string {
            if (!$this->pdo) {
                return str_replace("'", "''", $str);
            }
            $quoted = $this->pdo->quote($str);
            if ($quoted !== false && strlen($quoted) >= 2) {
                return substr($quoted, 1, -1);
            }
            return str_replace("'", "''", $str);
        }

        public function close(): void {
            $this->pdo = null;
        }
    }
}

class DBConnection {
    protected $db;
    public bool $is_pgsql = false;

    function __construct() {
        $databaseUrl = getenv('DATABASE_URL') ?: '';
        $dbConnection = strtolower((string)(getenv('DB_CONNECTION') ?: ''));
        $envHost = getenv('DB_HOST') ?: '';
        $envPort = getenv('DB_PORT') ?: '';

        $this->is_pgsql = (
            stripos($databaseUrl, 'postgres://') === 0 ||
            stripos($databaseUrl, 'postgresql://') === 0 ||
            in_array($dbConnection, ['pgsql', 'postgres', 'postgresql'], true) ||
            $envPort === '5432' ||
            stripos($envHost, 'neon.tech') !== false
        );

        if ($this->is_pgsql) {
            $this->connectPostgres($databaseUrl);
        } else {
            $this->connectMysql();
        }
    }

    private function connectPostgres(string $databaseUrl): void {
        $host = getenv('DB_HOST') ?: 'localhost';
        $port = getenv('DB_PORT') ? (int)getenv('DB_PORT') : 5432;
        $user = getenv('DB_USER') ?: 'postgres';
        $pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
        $name = getenv('DB_NAME') ?: 'spms_db';
        $sslmode = (getenv('DB_SSL') === 'false' || getenv('DB_SSL') === '0') ? 'disable' : 'require';

        if (!empty($databaseUrl)) {
            $parts = parse_url($databaseUrl);
            if ($parts !== false) {
                if (!empty($parts['host'])) $host = $parts['host'];
                if (!empty($parts['port'])) $port = (int)$parts['port'];
                if (isset($parts['user'])) $user = urldecode($parts['user']);
                if (isset($parts['pass'])) $pass = urldecode($parts['pass']);
                if (!empty($parts['path'])) $name = urldecode(ltrim($parts['path'], '/'));
                if (!empty($parts['query'])) {
                    parse_str($parts['query'], $q);
                    if (!empty($q['sslmode'])) {
                        $sslmode = $q['sslmode'];
                    }
                }
            }
        }

        $quotedName = "'" . str_replace(["\\", "'"], ["\\\\", "\\'"], $name) . "'";
        $dsn = "pgsql:host={$host};port={$port};dbname={$quotedName};sslmode={$sslmode}";

        try {
            $this->db = new PGConnectionWrapper($dsn, $user, $pass);
        } catch (\Throwable $e) {
            die("Database Connection Error: " . $e->getMessage());
        }

        // Auto-initialize all database tables if employee_list is missing
        $table_check = @$this->db->query("SHOW TABLES LIKE 'employee_list'");
        if ($table_check && $table_check->num_rows === 0) {
            $sql_file = __DIR__ . '/db/spms_pg.sql';
            if (file_exists($sql_file)) {
                $sql_content = file_get_contents($sql_file);
                if (!empty($sql_content)) {
                    try {
                        $this->db->execRaw($sql_content);
                    } catch (\Throwable $e) {
                        // Continue if partial tables already exist
                    }
                }
            }
        }
    }

    private function connectMysql(): void {
        $host = getenv('DB_HOST') ?: 'localhost';
        $user = getenv('DB_USER') ?: 'root';
        $pass = getenv('DB_PASSWORD') !== false ? getenv('DB_PASSWORD') : (getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
        $name = getenv('DB_NAME') ?: 'spms_db';
        $port = getenv('DB_PORT') ? (int)getenv('DB_PORT') : 3306;

        // Aiven MySQL requires SSL. Auto-detect Aiven or DB_SSL flag.
        $use_ssl = (getenv('DB_SSL') === 'true' || getenv('DB_SSL') === '1' || stripos($host, 'aivencloud.com') !== false);

        $this->db = mysqli_init();

        if (!$this->db) {
            die("Database Initialization Error: mysqli_init failed.");
        }

        if ($use_ssl) {
            $this->db->ssl_set(NULL, NULL, NULL, NULL, NULL);
            if (defined('MYSQLI_OPT_SSL_VERIFY_SERVER_CERT')) {
                $this->db->options(MYSQLI_OPT_SSL_VERIFY_SERVER_CERT, false);
            }
            @$connected = $this->db->real_connect($host, $user, $pass, $name, $port, NULL, MYSQLI_CLIENT_SSL);
        } else {
            @$connected = $this->db->real_connect($host, $user, $pass, $name, $port);
        }

        if (!$connected || $this->db->connect_error) {
            die("Database Connection Error (" . $this->db->connect_errno . "): " . $this->db->connect_error);
        }

        // Auto-initialize all database tables if employee_list is missing
        $table_check = @$this->db->query("SHOW TABLES LIKE 'employee_list'");
        if ($table_check && $table_check->num_rows === 0) {
            $sql_file = __DIR__ . '/db/spms_db.sql';
            if (file_exists($sql_file)) {
                $sql_content = file_get_contents($sql_file);
                if (!empty($sql_content)) {
                    $queries = preg_split('/;\s*[\r\n]+/', $sql_content);
                    foreach ($queries as $query) {
                        $query = trim($query);
                        if (empty($query)) continue;
                        try {
                            $this->db->query($query);
                        } catch (\Throwable $e) {
                            // Continue on any notice/duplicate
                        }
                    }
                }
            }
        }

        // Auto-migrate: ensure employee_list has the status column
        $col_check = @$this->db->query("SHOW COLUMNS FROM `employee_list` LIKE 'status'");
        if ($col_check && $col_check->num_rows === 0) {
            try {
                @$this->db->query("ALTER TABLE `employee_list` ADD COLUMN `status` tinyint(1) NOT NULL DEFAULT 1 AFTER `monthly_salary`");
                @$this->db->query("UPDATE `employee_list` SET `status` = 1 WHERE `status` IS NULL");
            } catch (\Throwable $e) {}
        }

        // Auto-migrate: ensure payroll_list has the payroll_type column
        $col_check2 = @$this->db->query("SHOW COLUMNS FROM `payroll_list` LIKE 'payroll_type'");
        if ($col_check2 && $col_check2->num_rows === 0) {
            try {
                @$this->db->query("ALTER TABLE `payroll_list` ADD COLUMN `payroll_type` tinyint(1) NOT NULL DEFAULT 1 AFTER `employee_id`");
                @$this->db->query("UPDATE `payroll_list` SET `payroll_type` = 1 WHERE `payroll_type` IS NULL");
            } catch (\Throwable $e) {}
        }
    }

    function connection() {
        return $this->db;
    }

    function __destruct() {
        if ($this->db && empty($this->db->connect_error)) {
            $this->db->close();
        }
    }
}

$db_connection = new DBConnection();
$conn = $db_connection->connection();
