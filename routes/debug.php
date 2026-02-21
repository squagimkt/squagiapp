<?php
use Illuminate\Support\Facades\Route;

// Debug route for services
Route::get('/debug/services', function () {
    $services = \App\Models\Service::with(['company', 'collaborator', 'creator'])->get();
    
    return response()->json([
        'total' => $services->count(),
        'data' => $services->toArray(),
        'first_service' => $services->first()?->toArray(),
    ], 200, [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
});
?>
