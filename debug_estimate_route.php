<?php

use Illuminate\Support\Facades\Log;

// This is a test route to debug estimate items
Route::get('/debug/estimate/{id}', function ($id) {
    $estimate = \App\Models\Estimate::with(['estimateItems', 'company', 'lead'])->find($id);
    
    if (!$estimate) {
        return response()->json(['error' => 'Estimate not found'], 404);
    }
    
    return response()->json([
        'estimate_id' => $estimate->id,
        'estimate_items_count' => $estimate->estimateItems->count(),
        'estimate_items' => $estimate->estimateItems->toArray(),
        'estimate_data' => $estimate->toArray(),
    ]);
});
