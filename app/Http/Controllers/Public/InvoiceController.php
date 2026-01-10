<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Inertia\Inertia;
use App\Models\Invoice;
use App\Models\Asaas;
use App\Services\AsaasClient;
use Carbon\Carbon;

class InvoiceController extends Controller
{
    // Show public invoice page by hash
    public function show($hash)
    {
        $invoice = Invoice::where('hash', $hash)->with(['items','payments','company','lead','clientCompany','asaas','user','estimate','parentInvoice'])->firstOrFail();
        
        // For child invoices in parcelamento, inherit total_cycles from parent if not set
        if ($invoice->type === 'Parcelamento' && !$invoice->total_cycles && $invoice->parentInvoice) {
            $invoice->total_cycles = $invoice->parentInvoice->total_cycles;
        }
        
        // Add calculated status_label for partially paid invoices
        $paidValue = $invoice->payments ? $invoice->payments->sum('value') : 0;
        if ($invoice->status === 'pending' && $paidValue > 0.01 && $paidValue < $invoice->total) {
            $invoice->status_label = 'partial';
        } else {
            $invoice->status_label = $invoice->status;
        }

        // Generate static QR Code from Asaas using system PIX key
        $qrCode = null;
        $qrCodeImage = null;
        try {
            $pendingAmount = max(0, $invoice->total - $paidValue);
            
            if ($pendingAmount > 0) {
                // Use the fixed PIX key from the system (30375461000100)
                $pixKey = '30375461000100';
                
                // Set expiration date (recommended: 7 days from now)
                $expirationDate = Carbon::now()->addDays(7)->format('Y-m-d H:i:s');
                
                $client = new AsaasClient();
                $result = $client->generateStaticQrCodeWithExpiration($pendingAmount, $pixKey, $expirationDate);
                
                if ($result['success'] && !empty($result['data'])) {
                    $data = $result['data'];
                    // Asaas API returns 'payload' as the PIX string and 'encodedImage' as Base64 image
                    $qrCode = $data['payload'] ?? null;
                    // Convert Base64 to data URI for direct embedding in HTML
                    if (!empty($data['encodedImage'])) {
                        $qrCodeImage = 'data:image/png;base64,' . $data['encodedImage'];
                    }
                }
            }
        } catch (\Exception $e) {
            // Log error but don't fail the page
            \Log::warning('Failed to generate Asaas QR Code for invoice ' . $invoice->id, ['error' => $e->getMessage()]);
        }
        
        return Inertia::render('public/InvoicePay', [
            'invoice' => $invoice,
            'qrCode' => $qrCode,
            'qrCodeImage' => $qrCodeImage,
        ]);
    }
}
