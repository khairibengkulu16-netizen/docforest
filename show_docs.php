<?php
$dsn = 'mysql:host=127.0.0.1;dbname=docforest';
$pdo = new PDO($dsn, 'root', '');
$stmt = $pdo->query('SELECT id, title, file_path FROM documents ORDER BY id');
echo "Documents in database:\n";
echo str_pad("ID", 4) . " " . str_pad("Title", 35) . " " . str_pad("File Path", 50) . " Exists\n";
echo str_repeat("-", 110) . "\n";
while ($row = $stmt->fetch(PDO::FETCH_ASSOC)) {
    $path = __DIR__ . '/storage/app/' . $row['file_path'];
    $exists = file_exists($path) ? 'YES' : 'NO';
    echo str_pad($row['id'], 4) . " " . 
         str_pad(substr($row['title'], 0, 33), 35) . " " . 
         str_pad($row['file_path'], 50) . " " . 
         $exists . "\n";
}
