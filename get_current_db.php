<?php
require __DIR__ . '/backend/vendor/autoload.php';
$app = require __DIR__ . '/backend/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$members = \App\Models\OrganizationMember::orderBy('sort_order')->orderBy('id')->get();
echo "Total in DB: " . $members->count() . "\n";
foreach ($members as $m) {
    echo $m->id . ' | ' . $m->name . ' | ' . $m->position . ' | sort_order=' . $m->sort_order . "\n";
}
