<?php
header('Content-Type: text/plain');

echo "=== Database Connection Diagnostic Tool ===\n\n";

require_once __DIR__ . '/DBConnection.php';

$driver = $db_connection->is_pgsql ? 'PostgreSQL (Neon / PDO_PGSQL)' : 'MySQL / MariaDB (MySQLi)';
echo "Driver: " . $driver . "\n";
echo "Server Version: " . ($conn->server_info ?? 'unknown') . "\n\n";

$result = $conn->query("SHOW TABLES");
if ($result) {
    echo "Tables present in database:\n";
    while ($row = $result->fetch_row()) {
        $tbl = $row[0];
        $cntRes = $conn->query("SELECT COUNT(*) FROM `{$tbl}`");
        $cnt = $cntRes ? $cntRes->fetch_row()[0] : '?';
        echo " - {$tbl} ({$cnt} rows)\n";
    }
} else {
    echo "Error listing tables: " . ($conn->error ?? 'unknown error') . "\n";
}

echo "\n=== Diagnostic Complete ===\n";
