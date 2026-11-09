<?php
require __DIR__ . '/backend/vendor/autoload.php';
$app = require __DIR__ . '/backend/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$html = view('organizations.create', [
    'positions' => \App\Models\OrganizationMember::POSITIONS,
    'errors' => new \Illuminate\Support\ViewErrorBag(),
])->render();

if (str_contains($html, '<option value="Hash Master (Ketua Umum)"')) {
    echo "SUCCESS: Position names rendered correctly!\n";
} else {
    echo "FAILED: Options are not rendering position names.\n";
}

// Print some sample options from HTML:
preg_match_all('/<option[^>]*>[\s\S]*?<\/option>/', $html, $matches);
echo "Sample rendered options:\n";
foreach (array_slice($matches[0], 0, 10) as $opt) {
    echo "  " . trim(preg_replace('/\s+/', ' ', $opt)) . "\n";
}
