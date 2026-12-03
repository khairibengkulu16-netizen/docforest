<?php
require __DIR__ . '/../vendor/autoload.php';
$app = require_once __DIR__ . '/../bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\Document;

$docs = Document::all();
$files = array_values(array_filter(scandir(storage_path('app/documents')), fn($f)=> !in_array($f, ['.','..'])));

echo "Files in storage (documents):\n";
foreach ($files as $f) echo " - $f\n";

echo "\nDocuments with missing files:\n";
foreach ($docs as $d) {
    $full = storage_path('app/' . $d->file_path);
    if (!file_exists($full)) {
        echo "ID {$d->id} | Title: {$d->title} | file_path: {$d->file_path}\n";
        // suggest candidates by extension and title words
        $ext = pathinfo($d->file_path, PATHINFO_EXTENSION);
        $candidates = [];
        foreach ($files as $f) {
            if ($ext && pathinfo($f, PATHINFO_EXTENSION) === $ext) {
                // check if any word from title appears in filename
                $titleWords = preg_split('/\s+/', strtolower($d->title));
                $fname = strtolower($f);
                $score = 0;
                foreach ($titleWords as $w) {
                    if (strlen($w) < 3) continue;
                    if (strpos($fname, $w) !== false) $score += 2;
                }
                // also prefer filenames that contain 'doc_' prefix
                if (strpos($fname, 'doc_') === 0) $score += 1;
                if ($score > 0) $candidates[$f] = $score;
            }
        }
        if (!$candidates) {
            // fallback: any file with same extension
            foreach ($files as $f) if (pathinfo($f, PATHINFO_EXTENSION) === $ext) $candidates[$f] = 1;
        }
        if ($candidates) {
            arsort($candidates);
            echo "  Candidates:\n";
            foreach ($candidates as $f => $s) echo "    - $f (score:$s)\n";
        } else {
            echo "  No candidates found.\n";
        }
    }
}
