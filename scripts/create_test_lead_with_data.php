<?php
/**
 * Script to create a test lead with related data (estimates, invoices, reminders, notes)
 * Usage: php artisan tinker < scripts/create_test_lead_with_data.php
 * Or: php scripts/create_test_lead_with_data.php
 */

use App\Models\Lead;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\Reminder;
use App\Models\Note;
use App\Models\LeadStage;
use App\Models\LeadSource;

// Get or create a lead
$stage = LeadStage::first() ?? LeadStage::create(['name' => 'Prospect']);
$source = LeadSource::first() ?? LeadSource::create(['name' => 'Direct']);

$lead = Lead::create([
    'first_name' => 'João',
    'last_name' => 'Silva',
    'email' => 'joao.silva@test.com',
    'phone' => '11999999999',
    'stage_id' => $stage->id,
    'source_id' => $source->id,
]);

echo "✅ Lead criado: ID {$lead->id} - {$lead->full_name}\n";

// Create 2 Estimates
$estimate1 = Estimate::create([
    'lead_id' => $lead->id,
    'title' => 'Orçamento Website',
    'amount' => 5000.00,
    'status' => 'pending',
    'due_date' => now()->addDays(7),
]);

$estimate2 = Estimate::create([
    'lead_id' => $lead->id,
    'title' => 'Orçamento Consultoria',
    'amount' => 3000.00,
    'status' => 'approved',
    'due_date' => now()->addDays(14),
]);

echo "✅ Orçamentos criados: #{$estimate1->id} e #{$estimate2->id}\n";

// Create 2 Invoices
$invoice1 = Invoice::create([
    'lead_id' => $lead->id,
    'reference' => 'INV-' . date('Ymd') . '-001',
    'amount' => 5000.00,
    'status' => 'pending',
    'due_date' => now()->addDays(30),
    'document_type' => 'invoice',
]);

$invoice2 = Invoice::create([
    'lead_id' => $lead->id,
    'reference' => 'INV-' . date('Ymd') . '-002',
    'amount' => 2500.00,
    'status' => 'sent',
    'due_date' => now()->addDays(45),
    'document_type' => 'invoice',
]);

echo "✅ Faturas criadas: #{$invoice1->id} e #{$invoice2->id}\n";

// Create 2 Reminders
$reminder1 = Reminder::create([
    'lead_id' => $lead->id,
    'title' => 'Lembrete de follow-up',
    'description' => 'Ligar para o cliente para acompanhar o orçamento',
    'reminder_date' => now()->addDays(3),
    'status' => 'pending',
]);

$reminder2 = Reminder::create([
    'lead_id' => $lead->id,
    'title' => 'Enviar proposta atualizada',
    'description' => 'Enviar nova proposta com desconto',
    'reminder_date' => now()->addDays(5),
    'status' => 'pending',
]);

echo "✅ Lembretes criados: #{$reminder1->id} e #{$reminder2->id}\n";

// Create 2 Notes
$note1 = Note::create([
    'lead_id' => $lead->id,
    'content' => 'Cliente interessado em website com sistema de agendamento. Pediu referências.',
]);

$note2 = Note::create([
    'lead_id' => $lead->id,
    'content' => 'Cliente informou que precisa da solução até fim do mês. Prazo apertado!',
]);

echo "✅ Notas criadas: #{$note1->id} e #{$note2->id}\n";

echo "\n📊 RESUMO DO LEAD DE TESTE:\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "Lead ID: {$lead->id}\n";
echo "Nome: {$lead->full_name}\n";
echo "Email: {$lead->email}\n";
echo "Telefone: {$lead->phone}\n";
echo "URL: http://localhost:8000/admin/leads/{$lead->id}\n";
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━\n";
echo "├─ 2 Orçamentos (Estimates)\n";
echo "├─ 2 Faturas (Invoices)\n";
echo "├─ 2 Lembretes (Reminders)\n";
echo "└─ 2 Notas (Notes)\n";
echo "\n✨ Agora você pode deletar este lead para testar a cascata!\n";
