<?php

use App\Models\ServiceArt;
use App\Models\Service;

echo "Deletando artes duplicadas (service_id = 7)...\n";
echo str_repeat("=", 80) . "\n";

// Deletar todos os ServiceArts com service_id = 7
$deletedCount = ServiceArt::where('service_id', 7)->delete();
echo "✓ Deletadas $deletedCount artes com service_id=7\n";

// Deletar o Service #7 se existir
if (Service::find(7)) {
    Service::find(7)->delete();
    echo "✓ Deletado Service #7\n";
}

echo str_repeat("=", 80) . "\n";
echo "✅ Limpeza concluída!\n";
echo "Agora restam apenas as 16 artes corretas.\n";
