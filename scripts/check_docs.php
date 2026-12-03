<?php
require_once __DIR__ . '/../bootstrap/app.php';

use App\Models\Document;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$docs = Document::all();
foreach ($docs as $doc) {
    $path = storage_path('app/' . $doc->file_path);
    $exists = file_exists($path) ? 'YES' : 'NO';
    $ext = pathinfo($doc->file_path, PATHINFO_EXTENSION);
    echo sprintf("[%d] %s | File: %s | Type: %s | Exists: %s\n", 
        $doc->id, $doc->title, basename($doc->file_path), strtoupper($ext), $exists);
}
