# Complete Workflow Seeder

## Overview

The `CompleteWorkflowSeeder` demonstrates a complete workflow in the Squagi CRM platform, showing how data flows from lead to paid invoice and expense tracking.

## What It Creates

### 1. **Lead** (SEM VÍNCULO INICIAL)
- Name: Carlos Silva
- Email: Unique (timestamp-based)
- Phone: Unique (random)
- Status: Full data filled and accepted
- Company information: Complete with CNPJ, phone, address, etc.

### 2. **Estimate** (VINCULADO AO LEAD)
- Linked to the created Lead via `lead_id`
- 2 items:
  - Consultoria de Gestão Empresarial (20h @ R$50)
  - Implementação de Processos (10h @ R$75)
- Total: R$ 1.150,00
- Status: Aceito (Accepted)

### 3. **Invoice** (VINCULADO AO LEAD → COMPANY)
- Created from Estimate data
- Initially linked to Lead via `lead_id`
- After payment and conversion: Auto-linked to Company via `company_id`
- Same items and values as Estimate
- Status: Pago (Paid)

### 4. **Invoice Payment**
- Amount: R$ 1.150,00
- Method: PIX (pix_static)
- Transaction ID: Auto-generated
- Triggers Lead → Company conversion

### 5. **Lead Conversion**
- Creates new User (the customer)
- Creates new Company with all lead company_* fields
- Establishes User ↔ Company relationship
- Updates Estimate and Invoice to link to the new Company
- Status: Full data filled = true

### 6. **Expense** (SEM VÍNCULO - STANDALONE)
- Name: Materiais de escritório para consultoria
- Type: Variável (Variable)
- Status: Pago (Paid)
- Value: R$ 250,00
- Payment Method: TED (Transferência Eletrônica)
- NOT linked to the Lead or Invoice (standalone record)

### 7. **Collaborator Earnings**
- Commission Rate: 15%
- Calculation: Invoice Total × 15% = R$ 172,50
- Associated with collaborator user

## Running the Seeder

### Fresh Database
```bash
php artisan migrate:fresh --seed --class=CompleteWorkflowSeeder
```

### On Existing Database
```bash
php artisan db:seed --class=CompleteWorkflowSeeder
```

## Console Output

When executed, the seeder displays:

```
✅ COMPLETE WORKFLOW SEEDER EXECUTED SUCCESSFULLY
================================================

📊 CREATED DATA:
├─ Lead ID: 15 (Vinculado)
│  ├─ Name: Carlos Silva
│  ├─ Email: carlos.silva.1765834268@example.com
│  └─ Status: Convertido para Customer

📋 Estimate ID: 14 (Vinculado ao Lead)
│  ├─ Hash: b4209124109c8fbbb4a25c10
│  ├─ Total: R$ 1.150,00
│  ├─ Items: 2
│  └─ Status: Aceito

💰 Invoice ID: 14 (Vinculado ao Lead → Company)
│  ├─ Hash: ee1fb38a6568aac8e6b4c272
│  ├─ Total: R$ 1.150,00
│  ├─ Items: 2
│  ├─ Status: Pago ✅
│  └─ Payment ID: 12

💸 Expense ID: 10 (SEM VÍNCULO - Standalone)
│  ├─ Description: Materiais de escritório para consultoria
│  ├─ Value: R$ 250,00
│  ├─ Category: Serviços
│  └─ Status: Pago ✅

👤 Collaborator Earnings
│  ├─ User: João Colaborador
│  ├─ Commission Rate: 15%
│  ├─ Invoice Amount: R$ 1.150,00
│  └─ Earnings: R$ 172,50

📈 SUMMARY:
├─ Total Invoices Created: 1
├─ Total Expenses Created: 1
├─ Lead → Company Conversion: ✅ Done
├─ Payment Recording: ✅ Done
└─ Collaborator Earnings: ✅ Tracked

🏢 CONVERTED COMPANY:
├─ Company ID: 7
├─ Name: Silva Consultoria LTDA
├─ Document: 12.345.678/0001-90
├─ Email: contato@silvaconsultoria.com.br
├─ City: Campo Grande, MS
└─ Invoices Count: 1
```

## Data Relationships

### With Vinculos (Links)
- Lead → Estimate (linked via `lead_id`)
- Lead → Invoice (linked via `lead_id`)
- Invoice → Company (linked via `company_id` after conversion)
- Invoice → Items (linked via `invoice_id`)
- Invoice → Payment (linked via `invoice_id`)

### Without Vinculos (Unlinked)
- Expense (standalone, independent company_id)
- Expense → Payment (linked via `expense_id`)

## Key Features

1. **Demonstrates Complete Workflow**: Lead creation → Estimate → Invoice → Payment → Conversion
2. **Shows Linked vs Unlinked Data**: Vinculos (estimates/invoices) and sem vinculos (expense)
3. **Automatic Company Creation**: Triggered by invoice payment
4. **Relationship Updates**: All related records are auto-updated during conversion
5. **Unique Data**: Each run creates unique emails and phone numbers to avoid conflicts
6. **Status Tracking**: Shows progression from pending to completed states

## Technical Notes

- **Status Enums**: Expenses use `('pending','paid','canceled','refund','requested','waiting')`
- **Payment Methods**: Expense payments use `('pix','ted','boleto','cartao_credito','cartao_debito','dinheiro')`
- **Invoice Types**: Uses 'Avulso' (One-time/Ad-hoc)
- **Expense Types**: Uses 'variável' (Variable)
- **Commission**: Hardcoded at 15% - modify in seeder if needed

## Common Issues

### Duplicate Phone/Email Error
- The seeder generates unique emails using timestamps
- Phone numbers are randomized (last 2 digits)
- If you run the seeder multiple times, it creates different records

### Lead Conversion Failing
- Ensure the email is unique across the system
- Verify company_* fields are populated on the Lead
- Check logs in `storage/logs/laravel.log` for detailed errors

## File Location

```
database/seeders/CompleteWorkflowSeeder.php
```
