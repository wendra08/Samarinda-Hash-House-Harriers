<?php
require __DIR__ . '/backend/vendor/autoload.php';
$app = require __DIR__ . '/backend/bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

$positions = \App\Models\OrganizationMember::POSITIONS;

$members = \App\Models\OrganizationMember::all();
echo "Found " . $members->count() . " members in DB.\n";

foreach ($members as $m) {
    if (isset($positions[$m->position])) {
        $m->sort_order = $positions[$m->position]['order'];
        $m->level = $positions[$m->position]['level'];
        $m->save();
        echo "Updated [ID: {$m->id}] {$m->name} ({$m->position}) -> sort_order: {$m->sort_order}\n";
    }
}

\Illuminate\Support\Facades\Cache::flush();
echo "Flushed all cache.\n";
