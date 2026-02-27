<?php

use App\Models\ServiceArt;

$arts = ServiceArt::orderBy('service_id')->get();

echo "Total de artes: " . count($arts) . "\n";
echo str_repeat("=", 80) . "\n";

foreach ($arts as $art) {
    echo sprintf("Art #%-3d | Service #%-3d | %s\n", 
        $art->id, 
        $art->service_id, 
        $art->title
    );
}

echo str_repeat("=", 80) . "\n";
echo "✅ Verificação concluída!\n";
