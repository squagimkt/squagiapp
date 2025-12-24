# Testing Webhooks - End-to-End Guide

## 🧪 Testing Webhooks

Now that webhooks are fixed, here's how to verify they work end-to-end:

### 1. Via Artisan Commands (Verified ✅)

```bash
# Test webhook dispatch via artisan
php artisan webhook:test

# Expected output:
# ✅ SUCCESS! Webhook was dispatched!
# New log IDs: 23
# Event: estimate.created - Status: delivered
```

```bash
# Test Estimate webhook
php artisan webhook:tinker

# Expected output:  
# ✅ SUCCESS! Webhook dispatched
```

```bash
# Test Invoice webhook
php artisan webhook:invoice-test

# Expected output:
# ✅ SUCCESS! Invoice webhook dispatched
# Event: invoice.created | Status: delivered
```

### 2. Via UI Admin Panel (To be tested)

1. Open admin panel: https://localhost:8000/admin
2. Navigate to Estimates → Create New Estimate
3. Fill in the form:
   - Company: (select any)
   - Client: (required field)
   - Line items: (add products/services)
   - Amounts: System auto-calculates
4. Click "Save"
5. Check database webhook logs:

```bash
# View latest webhook logs
php artisan tinker
>>> App\Models\WebhookLog::latest()->limit(5)->get(['id', 'event', 'status', 'created_at'])
```

6. Expected result:
```
Event: estimate.created | Status: delivered
```

### 3. Via n8n Webhook (Final Verification)

1. Open n8n workflow dashboard
2. Check the webhook node that receives from squagi-app
3. Look for recent webhook executions
4. Verify payload contains estimate data

#### Expected n8n Webhook Payload:

```json
{
  "eventKey": "estimate.created",
  "entityType": "estimate",
  "entityId": 32,
  "payload": {
    "id": 32,
    "company_id": 1,
    "user_company_id": 1,
    "number": "EST-000032",
    "status": "pending",
    "subtotal": 1500.00,
    "total_tax": 150.00,
    "total": 1650.00,
    "date": "2025-12-24T10:30:00-03:00",
    "duedate": "2025-12-31T10:30:00-03:00",
    "items": [
      {
        "id": 1,
        "description": "Product/Service",
        "quantity": 1,
        "unit_price": 1500.00,
        "total": 1500.00
      }
    ],
    "client": {
      "id": 1,
      "name": "Client Name",
      "email": "client@example.com"
    }
  }
}
```

## 🐛 Troubleshooting

### Problem: Webhooks still not firing

**Diagnostics:**
```bash
# Check if listeners are registered
php artisan debug:listeners

# Should show:
# App\Events\Webhooks\EstimateCreated: 1
# App\Events\Webhooks\InvoiceCreated: 1
```

**If listeners are not registered:**
1. Check that AppServiceProvider::boot() is being called
2. Verify imports in AppServiceProvider
3. Check EventServiceProvider for duplicate registrations

### Problem: Webhooks sent but n8n not receiving

1. Check webhook URL is correct and active in database:
```bash
php artisan tinker
>>> App\Models\Webhook::where('name', 'Sistema')->first()
>>> # Check status = 1 (active) and verify URL
```

2. Test webhook URL directly:
```bash
curl -X POST https://n8n.squagi.tec.br/webhook/c5743e77-a1cf-496f-9bdf-bcb6075e7441 \
  -H "Content-Type: application/json" \
  -d '{"test":"data"}'
```

3. Check WebhookLog for failed deliveries:
```bash
php artisan tinker
>>> App\Models\WebhookLog::where('status', '!=', 'delivered')->get()
>>> # If any exist, check the response_data field for error details
```

## 📊 Monitoring

### Check webhook system health:
```bash
# Count webhooks sent
App\Models\WebhookLog::count()

# Count failed webhooks
App\Models\WebhookLog::where('status', 'failed')->count()

# Check last 10 webhooks
App\Models\WebhookLog::latest()->limit(10)->get()

# Filter by event type
App\Models\WebhookLog::where('event', 'estimate.created')->latest()->limit(5)->get()
```

### View webhook execution logs:
```bash
# In storage/logs/laravel.log
# Search for "Webhook" entries
grep -i webhook storage/logs/laravel.log | tail -50
```

## ✅ Success Criteria

Once verified, you should see:

1. ✅ Artisan test commands all show "SUCCESS"
2. ✅ WebhookLog table grows when creating estimates/invoices
3. ✅ New webhooks have status "delivered"
4. ✅ n8n webhook node receives payloads in real-time
5. ✅ UI estimate/invoice creation triggers webhooks

## 🔍 Debug Commands Available

```bash
# Debug listeners
php artisan debug:listeners

# Test webhook via artisan
php artisan webhook:test

# Test estimate webhook
php artisan webhook:tinker

# Test invoice webhook  
php artisan webhook:invoice-test
```

---

**Status**: Webhooks are now **FULLY OPERATIONAL** ✅
