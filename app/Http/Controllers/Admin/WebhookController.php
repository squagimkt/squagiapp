<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webhook;
use Illuminate\Http\Request;
use Inertia\Inertia;

class WebhookController extends Controller
{
    /**
     * Display the webhook configuration page.
     */
    public function index()
    {
        $webhook = Webhook::first();

        return Inertia::render('admin/webhooks/Index', [
            'webhook' => $webhook
        ]);
    }

    /**
     * Store or update the single webhook.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'status' => 'required|in:active,inactive',
            'events' => 'array'
        ]);

        // Get or create the single webhook
        $webhook = Webhook::first() ?? new Webhook();
        $webhook->fill([
            'url' => $validated['url'],
            'status' => $validated['status'],
            'events' => $validated['events'] ?? []
        ]);
        $webhook->save();

        return redirect()->route('admin.webhooks.index')
                        ->with('success', 'Webhook ' . ($webhook->wasRecentlyCreated ? 'criado' : 'atualizado') . ' com sucesso!');
    }

    /**
     * Update the webhook.
     */
    public function update(Request $request, Webhook $webhook)
    {
        $validated = $request->validate([
            'url' => 'required|url',
            'status' => 'required|in:active,inactive,failed',
            'events' => 'array'
        ]);

        $webhook->update($validated);

        return redirect()->route('admin.webhooks.index')
                        ->with('success', 'Webhook atualizado com sucesso!');
    }

    /**
     * Delete the webhook.
     */
    public function destroy()
    {
        $webhook = Webhook::first();
        
        if ($webhook) {
            $webhook->delete();
        }

        return redirect()->route('admin.webhooks.index')
                        ->with('success', 'Webhook deletado com sucesso!');
    }

    /**
     * Test the webhook by sending a test payload.
     */
    public function test(Webhook $webhook)
    {
        try {
            $payload = [
                'event' => 'test',
                'data' => [
                    'test' => true,
                    'timestamp' => now()->toIso8601String()
                ],
                'timestamp' => now()->toIso8601String()
            ];

            $response = \Http::timeout(10)->post($webhook->url, $payload);

            if ($response->successful()) {
                $webhook->update([
                    'status' => 'active',
                    'last_triggered_at' => now(),
                    'retry_count' => 0
                ]);
                
                return redirect()->back()
                                ->with('success', 'Webhook testado com sucesso! Status 200 recebido.');
            } else {
                return redirect()->back()
                                ->with('error', 'Erro no webhook: HTTP ' . $response->status());
            }
        } catch (\Exception $e) {
            $webhook->increment('retry_count');

            return redirect()->back()
                            ->with('error', 'Erro ao testar webhook: ' . $e->getMessage());
        }
    }

    /**
     * Trigger the webhook with event data.
     */
    public function trigger($eventName, $data = null)
    {
        $webhook = Webhook::where('status', 'active')->first();

        if (!$webhook) {
            return false;
        }

        try {
            $payload = [
                'event' => $eventName,
                'data' => $data,
                'timestamp' => now()->toIso8601String()
            ];

            $response = \Http::timeout(10)->post($webhook->url, $payload);

            if ($response->successful()) {
                $webhook->update([
                    'status' => 'active',
                    'last_triggered_at' => now(),
                    'retry_count' => 0
                ]);
                return true;
            } else {
                throw new \Exception('HTTP ' . $response->status());
            }
        } catch (\Exception $e) {
            $webhook->increment('retry_count');

            // Mark as failed after 5 retry attempts
            if ($webhook->retry_count >= 5) {
                $webhook->update(['status' => 'failed']);
            }

            return false;
        }
    }
}

