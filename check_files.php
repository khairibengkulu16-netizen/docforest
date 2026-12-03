<?php
$env = parse_ini_file(__DIR__ . '/.env');
$mysql = new mysqli($env['DB_HOST'], $env['DB_USER'], $env['DB_PASSWORD'], $env['DB_DATABASE']);

$result = $mysql->query('SELECT id, title, file_path FROM documents ORDER BY id');
echo "Documents in database:\n";
while ($row = $result->fetch_assoc()) {
    $path = __DIR__ . '/storage/app/' . $row['file_path'];
    $exists = file_exists($path) ? 'YES' : 'NO';
    echo sprintf("[%d] %s | Path: %s | Exists: %s\n", 
        $row['id'], substr($row['title'], 0, 30), $row['file_path'], $exists);
}
$mysql->close();
