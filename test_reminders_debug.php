<?php

require 'bootstrap/app.php';

$app = new Illuminate\Foundation\Application(dirname(__DIR__));

$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

use App\Models\Reminder;
use Carbon\Carbon;

echo "=== TESTE DE LEMBRETES ===\n\n";

// 1. Verificar total de lembretes
$totalReminders = Reminder::count();
echo "1. Total de lembretes no banco: {$totalReminders}\n\n";

// 2. Lembretes não enviados
$unsentReminders = Reminder::where('sent', false)->count();
echo "2. Lembretes NÃO enviados: {$unsentReminders}\n\n";

// 3. Lembretes não enviados e vencidos (<=agora)
$now = Carbon::now();
$dueReminders = Reminder::where('sent', false)
    ->where('reminder_datetime', '<=', $now)
    ->count();
echo "3. Lembretes vencidos (sent=false, reminder_datetime<={$now}): {$dueReminders}\n\n";

// 4. Listar alguns lembretes não enviados
echo "4. Últimos 5 lembretes não enviados:\n";
$reminders = Reminder::where('sent', false)
    ->orderBy('reminder_datetime', 'desc')
    ->limit(5)
    ->get();

if ($reminders->isEmpty()) {
    echo "   Nenhum lembrete não enviado encontrado!\n";
} else {
    foreach ($reminders as $r) {
        $status = $r->reminder_datetime <= $now ? "🔴 VENCIDO" : "🟡 PENDENTE";
        echo "   ID: {$r->id} | {$status} | DateTime: {$r->reminder_datetime} | Lead: {$r->lead_id} | Company: {$r->company_id}\n";
    }
}

echo "\n5. Lembretes enviados (últimos 5):\n";
$sentReminders = Reminder::where('sent', true)
    ->orderBy('reminder_datetime', 'desc')
    ->limit(5)
    ->get();

if ($sentReminders->isEmpty()) {
    echo "   Nenhum lembrete enviado encontrado!\n";
} else {
    foreach ($sentReminders as $r) {
        echo "   ID: {$r->id} | DateTime: {$r->reminder_datetime} | Lead: {$r->lead_id} | Company: {$r->company_id}\n";
    }
}

echo "\n6. Data/hora atual do servidor:\n";
echo "   {$now}\n";
echo "   Timezone: " . config('app.timezone') . "\n";

echo "\n";
?>
