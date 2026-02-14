# Sistema de Bloqueio Automático para Conversão de Leads

## Visão Geral

Este sistema implementa regras automáticas de bloqueio quando um lead é convertido em cliente. O objetivo é garantir que uma vez que um lead se torna cliente (tem empresa vinculada e pelo menos uma fatura paga), suas informações e relacionamentos sejam protegidos de alterações indesejadas.

## Critério de Conversão

Um lead é considerado **CONVERTIDO** quando atende **ambas** as condições:
1. Possui `company_id` preenchido (empresa vinculada)
2. Possui pelo menos uma invoice com status `paid` (fatura paga)

### Verificação do Status de Conversão

```php
// No modelo Lead
$lead->isConverted(); // Retorna bool
```

## Componentes do Sistema

### 1. Service: `LeadConversionService`

Localização: `app/Services/LeadConversionService.php`

Responsável por:
- Verificar se um lead está convertido
- Obter ou criar a etapa "Convertido"
- Executar a conversão de um lead

**Métodos principais:**

```php
// Verificar se convertido
$service->isConvertedLead(Lead $lead): bool

// Converter lead
$service->convertLead(Lead $lead): bool

// Obter etapa "Convertido"
$service->getConvertedStage(): LeadStage

// Obter lembretes pendentes/enviados
$service->getPendingReminders(Lead $lead)
$service->getSentReminders(Lead $lead)

// Obter orçamentos/faturas abertas
$service->getOpenEstimates(Lead $lead)
$service->getOpenInvoices(Lead $lead)
```

### 2. Evento: `LeadConverted`

Localização: `app/Events/LeadConverted.php`

Disparado quando um lead é convertido. É a peça fundamental do sistema que inicia todas as ações automáticas.

### 3. Listener: `HandleLeadConversion`

Localização: `app/Listeners/HandleLeadConversion.php`

Escuta o evento `LeadConverted` e executa automaticamente:

1. **Deletar lembretes pendentes** (não enviados)
   - Mantém lembretes que já foram enviados
   - Deleta lembretes com `sent = 0`

2. **Cancelar orçamentos abertos**
   - Altera status de `pending` e `draft` para `canceled`
   - Registra a mudança no activity log

3. **Cancelar faturas abertas**
   - Altera status de `pending` e `partial` para `canceled`
   - Registra a mudança no activity log

4. **Registrar a conversão**
   - Cria entry no activity log para auditoria

### 4. Policies: Controle de Acesso

#### `LeadPolicy` (app/Policies/LeadPolicy.php)

Controla ações no modelo Lead:
- `view()` - Sempre permitido
- `update()` - Bloqueado se convertido
- `delete()` - Bloqueado se convertido
- `move()` - Bloqueado se convertido
- `createEstimate()` - Bloqueado se convertido
- `createInvoice()` - Bloqueado se convertido
- `createReminder()` - Bloqueado se convertido
- `createNote()` - Bloqueado se convertido

#### `CompanyPolicy` (app/Policies/CompanyPolicy.php)

Protege a empresa vinculada a um lead convertido:
- `view()` - Sempre permitido
- `update()` - Bloqueado se vinculada a lead convertido
- `delete()` - Bloqueado se vinculada a lead convertido

#### `NotePolicy` (app/Policies/NotePolicy.php)

Permite visualizar notas, mas bloqueia modificações em leads convertidos:
- `view()` - Sempre permitido
- `create()` - Bloqueado se lead convertido
- `update()` - Bloqueado se lead convertido
- `delete()` - Bloqueado se lead convertido

#### `ReminderPolicy` (app/Policies/ReminderPolicy.php)

Permite visualizar lembretes, mas bloqueia modificações em leads convertidos:
- `view()` - Sempre permitido
- `create()` - Bloqueado se lead convertido
- `update()` - Bloqueado se lead convertido
- `delete()` - Bloqueado se lead convertido (exceto durante conversão automática)

### 5. Modelo Lead

Localização: `app/Models/Lead.php`

Nova propriedade:
```php
public function isConverted(): bool
```

Verifica se o lead está convertido (possui company_id e fatura paga).

## Fluxo de Conversão

### Conversão Automática

Quando uma fatura vinculada a um lead é marcada como paga E o lead já tem company_id:

1. **Invoice Payment** recebe a fatura marcada como paga
2. Sistema detecta a conversão automaticamente
3. **LeadConverted** é disparado
4. **HandleLeadConversion** executa as ações:
   - Deleta lembretes pendentes
   - Cancela orçamentos abertos
   - Cancela faturas abertas do lead
   - Move lead para etapa "Convertido"
   - Registra a conversão no activity log

### Conversão Manual

Via controller (método `convert`):

```php
POST /admin/leads/{id}/convert
```

Valida e executa a conversão se o lead atender aos critérios.

## Bloqueios Implementados

### 1. Dados do Lead
- ✅ BLOQUEADO: Edição de campos do lead
- ✅ BLOQUEADO: Exclusão do lead
- ✅ BLOQUEADO: Movimento para outra etapa
- ✅ PERMITIDO: Visualização dos dados

### 2. Empresa (Company)
- ✅ BLOQUEADO: Edição de dados da empresa
- ✅ BLOQUEADO: Exclusão da empresa
- ✅ PERMITIDO: Visualização dos dados da empresa

### 3. Notas
- ✅ PERMITIDO: Visualizar notas existentes
- ✅ BLOQUEADO: Criar novas notas
- ✅ BLOQUEADO: Editar notas existentes
- ✅ BLOQUEADO: Deletar notas

### 4. Lembretes
- ✅ MANTIDO: Todos os lembretes enviados (sent = 1)
- ✅ DELETADO: Lembretes não enviados (sent = 0)
- ✅ BLOQUEADO: Criar novos lembretes
- ✅ BLOQUEADO: Editar lembretes
- ✅ BLOQUEADO: Deletar lembretes enviados

### 5. Orçamentos
- ✅ CANCELADO: Automaticamente todos os orçamentos abertos
- ✅ BLOQUEADO: Criar novos orçamentos como lead
- ✅ Orçamentos futuros só podem ser criados como cliente

### 6. Faturas
- ✅ CANCELADO: Automaticamente faturas abertas do lead
- ✅ BLOQUEADO: Criar novas faturas como lead
- ✅ Faturas futuras só podem ser criadas como cliente

### 7. Exclusão
- ✅ BLOQUEADO: Permanentemente excluido lead convertido
- ✅ BLOQUEADO: Exclusão da empresa vinculada

### 8. Etapa
- ✅ MOVIDO: Lead para etapa "Convertido"
- ✅ BLOQUEADO: Movimento para outra etapa
- ✅ BLOQUEADO: Outro lead entrar em "Convertido" sem estar convertido

## Validações de Etapa

### Etapa "Convertido"

A etapa "Convertido" é criada automaticamente com posição 999 (mantém-se ao final).

**Regras:**
- Apenas leads que atendem aos critérios de conversão podem ser movidos para esta etapa
- Se um lead for movido manualmente para "Convertido", seu status será validado
- Leads que não têm company_id ou fatura paga não podem entrar nesta etapa

## Fluxo de Dados e Auditoria

Todas as ações automáticas são registradas no `activity_logs`:

```php
// Exemplo de registro
ActivityLog::create([
    'user_type' => 'system',
    'user_name' => 'Sistema - Conversão de Lead',
    'action' => 'status_changed',
    'model_type' => Invoice::class,
    'category' => 'invoice',
    'description' => 'Fatura cancelada automaticamente na conversão do lead',
    'lead_id' => $lead->id,
    // ...
]);
```

As mudanças de status são registradas em `activity_log_changes` para auditoria completa.

## Integração com o Controller LeadController

### Métodos Atualizados

- `update()` - Verifica se convertido antes de permitir edição
- `destroy()` - Verifica se convertido antes de permitir exclusão
- `move()` - Verifica se convertido e valida etapa "Convertido"
- `convert()` - Novo método para conversão manual

### Método Legado

O método `isLeadLocked()` foi mantido mas agora é um alias para `Lead::isConverted()` para compatibilidade com código existente.

## Uso em Controladores

### Verificar se um lead está convertido

```php
use App\Models\Lead;

$lead = Lead::find($id);
if ($lead->isConverted()) {
    // Lead foi convertido
}
```

### Converter um lead manualmente

```php
use App\Services\LeadConversionService;

$service = app(LeadConversionService::class);

if ($service->isConvertedLead($lead)) {
    $service->convertLead($lead); // Dispara o evento LeadConverted
}
```

### Verificar permissões via Policy

```php
// No controller
$this->authorize('update', $lead); // Lança AuthorizationException se convertido

// Em views (Blade/Vue)
@can('update', $lead)
    {{-- Renderizar input --}}
@endcan
```

## Configurações Necessárias

As seguintes configurações já estão implementadas em `AppServiceProvider`:

```php
// Registrar o policy
Gate::policy(Lead::class, LeadPolicy::class);
Gate::policy(Company::class, CompanyPolicy::class);

// Registrar o event listener
Event::listen(LeadConverted::class, function (LeadConverted $event) {
    app(HandleLeadConversion::class)->handle($event);
});
```

## Notas Importantes

1. **Sem Modificação de Código Existente**: O sistema foi implementado para não afetar funcionalidades existentes. Todas as ações de bloqueio são verificadas antes de qualquer operação.

2. **Transações de Banco**: A conversão é envolvida em uma transação para garantir que todas as operações sejam bem-sucedidas ou revertidas.

3. **Activity Logging**: Todas as ações são registradas automaticamente via `ActivityLog` para auditoria completa.

4. **Etapa "Convertido" Automática**: A etapa é criada automaticamente na primeira conversão se não existir.

5. **Lembretes Pendentes Deletados**: Apenas lembretes com `sent = 0` são deletados. Lembretes já enviados são preservados no histórico.

## Testes Recomendados

```bash
# Testar conversão
php artisan test tests/Feature/LeadConversionTest.php

# Testar policies
php artisan test tests/Unit/Policies/LeadPolicyTest.php

# Testar service
php artisan test tests/Unit/Services/LeadConversionServiceTest.php
```

## Troubleshooting

### Lead não está sendo convertido automaticamente

1. Verifique se a fatura realmente foi marcada como `paid`
2. Confirme se o lead tem `company_id` preenchido
3. Verifique os logs: `storage/logs/laravel.log`

### Não consigo editar um lead que deveria estar desbloqueado

1. Verifique se `Lead::isConverted()` retorna false
2. Cheque se há uma fatura com status `paid` vinculada
3. Confirme se `company_id` está NULL

### Event listener não está executando

1. Verifique se `HandleLeadConversion` está registrado em `AppServiceProvider`
2. Execute: `php artisan config:cache`
3. Verifique o arquivo `config/app.php` para providers corretos
