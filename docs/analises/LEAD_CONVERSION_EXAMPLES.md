# Exemplos de Uso - Sistema de Conversão de Leads

Este arquivo contém exemplos práticos de como usar o sistema de conversão de leads em diferentes contextos.

## Exemplo 1: Verificar se um Lead é Convertido

```php
<?php
use App\Models\Lead;

// No controlador, service ou qualquer lugar
$lead = Lead::find(1);

// Verificar se está convertido
if ($lead->isConverted()) {
    echo "Lead foi convertido em cliente";
} else {
    echo "Lead ainda não foi convertido";
}
```

## Exemplo 2: Converter um Lead Manualmente

```php
<?php
use App\Models\Lead;
use App\Services\LeadConversionService;

$lead = Lead::find(1);
$conversionService = app(LeadConversionService::class);

// Verificar se pode ser convertido
if ($conversionService->isConvertedLead($lead)) {
    try {
        $conversionService->convertLead($lead);
        echo "Lead convertido com sucesso!";
    } catch (\Exception $e) {
        echo "Erro ao converter: " . $e->getMessage();
    }
} else {
    echo "Lead não atende aos critérios de conversão";
}
```

## Exemplo 3: No Controller - Usar a Rota de Conversão

```php
<?php
// POST /admin/leads/{lead}/convert

namespace App\Http\Controllers\Admin;

use App\Models\Lead;
use App\Services\LeadConversionService;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function convert(Request $request, Lead $lead, LeadConversionService $conversionService)
    {
        // O método já está implementado no controller
        // Basta fazer uma requisição POST
    }
}
```

### Via cURL

```bash
curl -X POST http://localhost:8000/admin/leads/1/convert \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: $(php artisan tinker --execute='echo csrf_token()')" \
  -d '{}'
```

### Via JavaScript/Fetch

```javascript
async function convertLead(leadId) {
    const response = await fetch(`/admin/leads/${leadId}/convert`, {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content
        },
        body: JSON.stringify({})
    });

    const data = await response.json();
    
    if (response.ok) {
        console.log('Lead convertido:', data.lead);
        // Redirecionar ou atualizar a página
        window.location.href = `/admin/leads/${leadId}/show`;
    } else {
        console.error('Erro:', data.error);
    }
}
```

### Em Vue.js (Inertia)

```vue
<script setup>
import { router } from '@inertiajs/vue3'

const convertLead = (leadId) => {
    router.post(`/admin/leads/${leadId}/convert`, {}, {
        onSuccess: () => {
            // Lead convertido com sucesso
            router.visit(`/admin/leads/${leadId}/show`)
        },
        onError: (errors) => {
            console.error('Erro ao converter:', errors)
        }
    })
}
</script>
```

## Exemplo 4: Verificar Permissões via Policy

```php
<?php
use App\Models\Lead;
use Illuminate\Support\Facades\Gate;

$lead = Lead::find(1);

// Verificar se pode editar
if (Gate::allows('update', $lead)) {
    // Pode editar
    echo "Pode editar";
} else {
    // Não pode editar (provavelmente convertido)
    echo "Não pode editar - lead convertido";
}

// Com usuário específico
if (auth()->user()->can('update', $lead)) {
    // Pode editar
}
```

## Exemplo 5: Em Views Blade

```blade
@can('update', $lead)
    <!-- Mostrar formulário de edição -->
    <form method="POST" action="{{ route('leads.update', $lead) }}">
        @csrf
        @method('PATCH')
        <input type="text" name="first_name" value="{{ $lead->first_name }}" />
        <button type="submit">Salvar</button>
    </form>
@else
    <!-- Lead convertido - apenas visualização -->
    <p>{{ $lead->first_name }}</p>
    @if($lead->isConverted())
        <div class="alert alert-warning">
            Este lead foi convertido em cliente e não pode ser editado.
        </div>
    @endif
@endcan
```

## Exemplo 6: Em Componentes Vue (Inertia)

```vue
<template>
  <div>
    <!-- Mostrar badge de convertido -->
    <div v-if="lead.isConverted()" class="badge badge-success">
      Convertido em Cliente
    </div>

    <!-- Renderizar formulário ou visualização -->
    <form v-if="!lead.isConverted()" @submit.prevent="saveLead">
      <!-- Inputs -->
      <button type="submit">Salvar</button>
    </form>
    <div v-else>
      <!-- Apenas visualização -->
      <p>{{ lead.first_name }} {{ lead.last_name }}</p>
    </div>
  </div>
</template>

<script setup>
// No componente Show.vue que você forneceu anteriormente,
// você já teria acesso ao status de conversão via $lead.isConverted()
</script>
```

## Exemplo 7: Detalhes do que Acontece na Conversão

```php
<?php
use App\Models\Lead;
use App\Services\LeadConversionService;

class LeadConversionDetailsExample
{
    public function showConversionDetails()
    {
        $lead = Lead::find(1);
        $service = app(LeadConversionService::class);

        // 1. Verifica critérios
        $isConverted = $service->isConvertedLead($lead);
        echo "Convertido: " . ($isConverted ? 'Sim' : 'Não') . "\n";

        // 2. Lembretes que serão deletados
        $pendingReminders = $service->getPendingReminders($lead);
        echo "Lembretes pendentes (serão deletados): " . count($pendingReminders) . "\n";

        // 3. Lembretes que serão mantidos
        $sentReminders = $service->getSentReminders($lead);
        echo "Lembretes enviados (serão mantidos): " . count($sentReminders) . "\n";

        // 4. Orçamentos que serão cancelados
        $openEstimates = $service->getOpenEstimates($lead);
        echo "Orçamentos abertos (serão cancelados): " . count($openEstimates) . "\n";

        // 5. Faturas que serão canceladas
        $openInvoices = $service->getOpenInvoices($lead);
        echo "Faturas abertas (serão canceladas): " . count($openInvoices) . "\n";

        // 6. Etapa "Convertido"
        $convertedStage = $service->getConvertedStage();
        echo "Etapa 'Convertido': " . $convertedStage->name . " (ID: " . $convertedStage->id . ")\n";

        // 7. Converter se elegível
        if ($isConverted) {
            $service->convertLead($lead);
            echo "Lead convertido!\n";
            echo "Etapa atual: " . $lead->fresh()->stage->name . "\n";
        }
    }
}
```

## Exemplo 8: Tratamento de Erros

```php
<?php
use App\Models\Lead;
use App\Services\LeadConversionService;
use Illuminate\Support\Facades\Log;

class ConversionErrorHandling
{
    public function convertWithErrorHandling($leadId)
    {
        try {
            $lead = Lead::findOrFail($leadId);
            $service = app(LeadConversionService::class);

            if (!$service->isConvertedLead($lead)) {
                return [
                    'success' => false,
                    'message' => 'Lead não atende aos critérios de conversão',
                    'details' => [
                        'has_company' => (bool) $lead->company_id,
                        'has_paid_invoice' => $lead->invoices()->where('status', 'paid')->exists(),
                    ]
                ];
            }

            $service->convertLead($lead);

            Log::info("Lead {$leadId} convertido com sucesso");

            return [
                'success' => true,
                'message' => 'Lead convertido em cliente',
                'lead' => $lead->fresh(['stage', 'company'])
            ];

        } catch (\ModelNotFoundException $e) {
            Log::error("Lead não encontrado: {$leadId}");
            return [
                'success' => false,
                'message' => 'Lead não encontrado'
            ];
        } catch (\Exception $e) {
            Log::error("Erro ao converter lead: " . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Erro ao converter o lead'
            ];
        }
    }
}
```

## Exemplo 9: Evento LeadConverted Personalizado

Se você quiser adicionar comportamento personalizado quando um lead é convertido, pode criar seu próprio listener:

```php
<?php
namespace App\Listeners;

use App\Events\LeadConverted;

class SendConversionNotification
{
    public function handle(LeadConverted $event): void
    {
        $lead = $event->lead;
        
        // Enviar email
        Mail::to($lead->company?->email)
            ->send(new LeadConvertedMail($lead));
        
        // Notificar via webhook
        // ...
        
        // Registrar no analytics
        // ...
    }
}
```

Depois registre em `AppServiceProvider`:

```php
Event::listen(LeadConverted::class, function (LeadConverted $event) {
    app(HandleLeadConversion::class)->handle($event);
    app(SendConversionNotification::class)->handle($event); // Seu listener customizado
});
```

## Exemplo 10: Teste Unitário

```php
<?php
namespace Tests\Feature;

use Tests\TestCase;
use App\Models\Lead;
use App\Models\Company;
use App\Models\Invoice;
use App\Services\LeadConversionService;

class LeadConversionTest extends TestCase
{
    public function testLeadConversion()
    {
        // Setup
        $lead = Lead::factory()->create();
        $company = Company::factory()->create();
        $lead->update(['company_id' => $company->id]);
        
        // Criar fatura paga
        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Teste
        $service = app(LeadConversionService::class);
        $this->assertTrue($service->isConvertedLead($lead));

        // Converter
        $service->convertLead($lead);

        // Verificar
        $lead->refresh();
        $this->assertNotNull($lead->stage_id);
        $this->assertEquals('Convertido', $lead->stage->name);
    }

    public function testLeadCannotBeConvertedWithoutPaidInvoice()
    {
        // Setup
        $lead = Lead::factory()->create();
        $company = Company::factory()->create();
        $lead->update(['company_id' => $company->id]);

        // Teste
        $service = app(LeadConversionService::class);
        $this->assertFalse($service->isConvertedLead($lead));
    }

    public function testConversionDeletesPendingReminders()
    {
        // Setup
        $lead = Lead::factory()->create();
        $company = Company::factory()->create();
        $lead->update(['company_id' => $company->id]);
        
        $pendingReminder = Reminder::factory()->create([
            'lead_id' => $lead->id,
            'sent' => false,
        ]);

        Invoice::factory()->create([
            'lead_id' => $lead->id,
            'status' => 'paid',
        ]);

        // Converter
        $service = app(LeadConversionService::class);
        $service->convertLead($lead);

        // Verificar que lembrete foi deletado
        $this->assertDatabaseMissing('reminders', ['id' => $pendingReminder->id]);
    }
}
```

## Exemplo 11: Migration para Criar Etapa "Convertido"

Se você quer criar a etapa manualmente:

```php
<?php
namespace Database\Seeders;

use App\Models\LeadStage;
use Illuminate\Database\Seeder;

class CreateConvertedLeadStage extends Seeder
{
    public function run(): void
    {
        // Criar etapa "Convertido" se não existir
        LeadStage::firstOrCreate(
            ['name' => 'Convertido'],
            ['position' => 999]
        );
    }
}
```

Execute com:
```bash
php artisan db:seed --class=CreateConvertedLeadStage
```

## Exemplo 12: Integração com Guest Component

Se você tiver um componente que mostra informações do lead:

```vue
<!-- resources/js/components/LeadInfo.vue -->
<template>
  <div class="card">
    <div class="card-header">
      <h5>{{ lead.first_name }} {{ lead.last_name }}</h5>
      <span v-if="lead.isConverted" class="badge badge-success">
        ✓ Convertido
      </span>
    </div>
    <div class="card-body">
      <p><strong>Email:</strong> {{ lead.email }}</p>
      <p><strong>Telefone:</strong> {{ lead.phone }}</p>
      <p v-if="lead.company"><strong>Empresa:</strong> {{ lead.company.name }}</p>
      
      <div v-if="!lead.isConverted" class="alert alert-info">
        <strong>Critérios para conversão:</strong>
        <ul>
          <li>
            <span v-if="lead.company_id" class="text-success">✓</span>
            <span v-else class="text-danger">✗</span>
            Empresa vinculada
          </li>
          <li>
            <span v-if="hasPaidInvoice" class="text-success">✓</span>
            <span v-else class="text-danger">✗</span>
            Fatura paga
          </li>
        </ul>
        
        <button 
          v-if="hasPaidInvoice && lead.company_id"
          @click="convertLead"
          class="btn btn-primary mt-3"
        >
          Converter em Cliente
        </button>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { router } from '@inertiajs/vue3'

defineProps({
  lead: Object,
  hasPaidInvoice: Boolean
})

const convertLead = () => {
  router.post(`/admin/leads/${lead.id}/convert`, {})
}
</script>
```

---

Esses exemplos cobrem todos os casos de uso principais do sistema de conversão de leads. Customize conforme necessário para sua aplicação.
