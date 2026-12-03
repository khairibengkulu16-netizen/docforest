<?php
// Small helper to dump latest documents for debugging
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Document;

$docs = Document::orderBy('id', 'desc')->take(20)->get();
if ($docs->isEmpty()) {
    echo "No documents found\n";
    exit(0);
}
foreach ($docs as $d) {
    $full = storage_path('app/' . $d->file_path);
    $exists = file_exists($full) ? 'YES' : 'NO';
    echo $d->id . ' | ' . $d->title . ' | ' . $d->file_path . ' | exists=' . $exists . "\n";
}
