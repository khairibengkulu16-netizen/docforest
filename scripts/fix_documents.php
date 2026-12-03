<?php
// Fix document file_path entries
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Document;

// Update documents with correct file path
$updates = [
    1 => 'documents/doc_690fe466ae57a_1762649190.pdf',
    2 => 'documents/doc_690fe466ae57a_1762649190.pdf',
];

foreach ($updates as $id => $newPath) {
    $doc = Document::find($id);
    if ($doc) {
        $oldPath = $doc->file_path;
        $doc->file_path = $newPath;
        $doc->save();
        echo "Updated Doc $id: '$oldPath' → '$newPath'\n";
    } else {
        echo "Document $id not found\n";
    }
}

echo "\nVerification:\n";
$docs = Document::whereIn('id', [1, 2])->get();
foreach ($docs as $d) {
    $full = storage_path('app/' . $d->file_path);
    $exists = file_exists($full) ? 'YES' : 'NO';
    echo $d->id . ' | ' . $d->title . ' | ' . $d->file_path . ' | exists=' . $exists . "\n";
}
