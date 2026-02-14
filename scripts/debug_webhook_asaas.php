<?php
/**
 * DEBUG SCRIPT - Webhook Error Investigation
 * 
 * Use this to test webhook scenarios locally with Ngrok
 * 
 * Installation:
 * 1. Download Ngrok from https://ngrok.com/download
 * 2. Extract and run: ngrok http 8000
 * 3. Copy the public URL (e.g., https://xxx-xxx-xxx.ngrok.io)
 * 4. Set in Asaas webhook settings: https://xxx-xxx-xxx.ngrok.io/webhooks/asaas
 * 5. Send test payments
 */

// Test payload from Asaas
$payload = [
    'id' => 'evt_d26e303b238e509335ac9ba210e51b0f&1223879816',
    'event' => 'PAYMENT_RECEIVED',
    'payment' => [
        'id' => 'pay_g2g2ffr36ejkvyrl',
        'customer' => 'cus_000146211761',
        'pixQrCodeId' => 'SQUAGI0000000597240704ASA',
        'description' => 'Cobrança gerada automaticamente a partir de Pix recebido. Mensagem: CESARAUGUSTO',
        'status' => 'RECEIVED',
        'value' => 1,
    ]
];

echo "=== WEBHOOK DEBUG ===\n";
echo "Payload: " . json_encode($payload, JSON_PRETTY_PRINT) . "\n\n";

// Check database
echo "=== DATABASE CHECK ===\n";
echo "1. Check if Asaas record exists:\n";
echo "   SELECT * FROM asaas WHERE asaas_payment_id = 'pay_g2g2ffr36ejkvyrl';\n";
echo "   SELECT * FROM asaas WHERE asaas_qrcode_id = 'SQUAGI0000000597240704ASA';\n\n";

echo "2. Check if open lead invoices exist:\n";
echo "   SELECT * FROM invoices WHERE lead_id IS NOT NULL AND status != 'paid' AND status != 'cancelled';\n\n";

echo "3. Check invoice constraint:\n";
echo "   SELECT * FROM invoices WHERE company_id IS NULL AND lead_id IS NULL;\n\n";

echo "=== LOGS TO CHECK ===\n";
echo "tail -f storage/logs/laravel.log | grep -i 'webhook\\|strategy'\n\n";

echo "=== POSSIBLE ISSUES ===\n";
echo "1. ✗ Webhook secret not configured in .env (ASAAS_WEBHOOK_SECRET)\n";
echo "2. ✗ No open lead invoices in database\n";
echo "3. ✗ Invoice constraint violation (company_id AND lead_id both NULL)\n";
echo "4. ✗ Database relationship broken between Asaas and Invoice\n";
echo "5. ✗ InvoiceService::recordPayment() throwing exception\n";
echo "6. ✗ Cast issue with payload (description or value type)\n\n";

echo "=== NGROK TOOLS ===\n";
echo "Alternative tools for webhook testing:\n";
echo "- Ngrok: https://ngrok.com/download (RECOMMENDED)\n";
echo "- Localtunnel: npm install -g localtunnel && lt --port 8000\n";
echo "- Exposé: https://expose.dev/\n";
echo "- Serveo: ssh -R 80:localhost:8000 serveo.net\n\n";

?>
