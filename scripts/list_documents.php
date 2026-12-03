<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';

use Illuminate\Foundation\Console\Kernel;

$kernel = $app->make(Kernel::class);
$kernel->bootstrap();

use App\Models\Document;
use Illuminate\Support\Facades\Storage;

$docs = Document::with('uploader')->get();
foreach ($docs as $d) {
    $exists = Storage::exists($d->file_path) ? 'EXISTS' : 'MISSING';
    echo "ID: {$d->id} | Title: {$d->title} | Path: {$d->file_path} | {$exists}\n";
}
if ($docs->isEmpty()) {
    echo "No documents found in database.\n";
}
