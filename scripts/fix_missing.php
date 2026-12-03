<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Document;

$updates = [
    4 => 'documents/doc_690fe466ae57a_1762649190.pdf',
];

foreach ($updates as $id => $path) {
    $doc = Document::find($id);
    if (!$doc) { echo "Document $id not found\n"; continue; }
    $old = $doc->file_path;
    $doc->file_path = $path;
    $doc->save();
    echo "Updated $id: $old -> $path\n";
}

// verify
foreach (array_keys($updates) as $id) {
    $doc = Document::find($id);
    $full = storage_path('app/' . $doc->file_path);
    echo "Verify $id: exists=" . (file_exists($full) ? 'YES' : 'NO') . " (path={$doc->file_path})\n";
}
