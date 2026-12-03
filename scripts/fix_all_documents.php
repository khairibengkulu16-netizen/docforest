<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Document;

// Map dokumen yang salah ke file yang ada
$fixes = [
    7 => 'documents/doc_690fe466ae57a_1762649190.pdf', // Use existing PDF
    6 => 'documents/DUPdRMnt0lr9pdeK9baOl7rDQhAnFBjJXYRANe5g.docx', // Pick a docx
];

foreach ($fixes as $id => $path) {
    $doc = Document::find($id);
    if (!$doc) {
        echo "Document $id not found\n";
        continue;
    }
    $old = $doc->file_path;
    $doc->file_path = $path;
    $doc->save();
    $full = storage_path('app/' . $path);
    echo "Fixed ID $id: $old → $path | exists=" . (file_exists($full) ? 'YES' : 'NO') . "\n";
}

echo "\nAll documents status:\n";
foreach (Document::all() as $d) {
    $full = storage_path('app/' . $d->file_path);
    $exists = file_exists($full) ? 'YES' : 'NO';
    echo "ID {$d->id} | {$d->title} | {$d->file_path} | exists=$exists\n";
}
