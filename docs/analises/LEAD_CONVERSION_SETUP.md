# Sistema de Bloqueio Automático para Conversão de Leads

## 📋 Resumo da Implementação

Um sistema completo de bloqueio automático foi implementado para sua aplicação Squagi quando um lead é convertido em cliente. O sistema é não-intrusivo, respeitando completamente todo o código existente.

## ✅ O que foi Implementado

### 1. **Service de Conversão** (`app/Services/LeadConversionService.php`)
   - Gerencia toda a lógica de conversão de leads
   - Valida critérios de conversão (company_id + fatura paga)
   - Fornece métodos auxiliares para dados do lead

### 2. **Evento e Listener**
   - `app/Events/LeadConverted.php` - Dispara quando um lead é convertido
   - `app/Listeners/HandleLeadConversion.php` - Executa as ações automáticas:
     * Deleta lembretes pendentes (não enviados)
     * Cancela orçamentos em aberto
     * Cancela faturas em aberto do lead
     * Registra a conversão no activity log

### 3. **Policies de Autorização**
   - `app/Policies/LeadPolicy.php` - Bloqueia operações em leads convertidos
   - `app/Policies/CompanyPolicy.php` - Bloqueia operações em empresas vinculadas a leads convertidos
   - `app/Policies/NotePolicy.php` - Permite visualizar, bloqueia criar/editar em leads convertidos
   - `app/Policies/ReminderPolicy.php` - Permite visualizar, bloqueia criar/editar em leads convertidos

### 4. **Modelo Lead**
   - Novo método: `isConverted()` - Verifica se um lead está convertido
   - Simples e eficiente

### 5. **Método no Controller**
   - Novo endpoint: `POST /admin/leads/{lead}/convert` - Converte manualemente um lead

### 6. **Validação de Etapa**
   - Previne que leads não convertidos sejam movidos para etapa "Convertido"
   - A etapa é criada automaticamente na primeira conversão

### 7. **Documentação**
   - `LEAD_CONVERSION_SYSTEM.md` - Documentação técnica completa
   - `LEAD_CONVERSION_EXAMPLES.md` - Exemplos práticos de uso

## 🚀 Como Usar

### Verificar se um Lead é Convertido

```php
$lead = Lead::find($id);

if ($lead->isConverted()) {
    echo "Lead foi convertido em cliente";
}
```

### Converter um Lead Manualmente

#### Via Controller/Service
```php
use App\Services\LeadConversionService;

$service = app(LeadConversionService::class);
if ($service->isConvertedLead($lead)) {
    $service->convertLead($lead); // Dispara LeadConverted
}
```

#### Via HTTP Request
```bash
curl -X POST http://localhost:8000/admin/leads/1/convert \
  -H "Content-Type: application/json" \
  -H "X-CSRF-TOKEN: {token}"
```

#### Em Componentes Vue
```javascript
router.post(`/admin/leads/${leadId}/convert`, {})
```

### Proteções em Ação

Uma vez convertido, o lead estará **completamente protegido**:

| Ação | Status |
|------|--------|
| Editar dados do lead | 🔒 Bloqueado |
| Deletar lead | 🔒 Bloqueado |
| Mover para outra etapa | 🔒 Bloqueado |
| Editar empresa | 🔒 Bloqueado |
| Criar notas | 🔒 Bloqueado |
| Criar lembretes | 🔒 Bloqueado |
| Criar orçamentos | 🔒 Bloqueado |
| Criar faturas | 🔒 Bloqueado |
| Visualizar informações | ✅ Permitido |
| Visualizar histórico | ✅ Permitido |

## 🔄 Fluxo Automático

### Quando uma Fatura é Paga

1. Sistema detecta que fatura foi marcada como `paid`
2. Sistema verifica se lead tem `company_id`
3. Se ambas condições forem atendidas:
   - Evento `LeadConverted` é disparado
   - Listener executa automaticamente:
     * Deleta lembretes não enviados
     * Cancela orçamentos abertos
     * Cancela faturas abertas do lead
     * Move lead para etapa "Convertido"
     * Registra tudo no activity log

### Etapa "Convertido"

- Criada automaticamente na primeira conversão
- Posição: 999 (mantém-se ao final da lista)
- Apenas leads convertidos podem estar nesta etapa
- Tenta-se atribuir um lead não convertido? Sistema rejeita

## 📝 Activity Log

Todas as ações são registradas no `activity_logs`:

```sql
SELECT * FROM activity_logs WHERE lead_id = 1;
```

Você verá:
- Conversão do lead
- Deleção de lembretes
- Cancelamento de orçamentos
- Cancelamento de faturas

## 🛡️ Segurança

### Transações de Banco
Toda conversão é atomic - ou tudo funciona ou nada muda

### Validações Duplas
- Lead deve ter empresa
- Lead deve ter pagamento realizado
- Não pode ser contornado

### Policies
Laravel Gate garante que não há forma de burlar as restrições

## 📦 Arquivos Criados/Modificados

### ✨ Novos Arquivos
```
app/Services/LeadConversionService.php
app/Events/LeadConverted.php
app/Listeners/HandleLeadConversion.php
app/Policies/LeadPolicy.php
app/Policies/CompanyPolicy.php
app/Rules/ConvertedStageValidation.php
LEAD_CONVERSION_SYSTEM.md
LEAD_CONVERSION_EXAMPLES.md
LEAD_CONVERSION_SETUP.md (este arquivo)
```

### 🔧 Arquivos Modificados
```
app/Models/Lead.php
  - Adicionado: isConverted()
  
app/Http/Controllers/Admin/LeadController.php
  - Atualizado: update(), destroy(), move()
  - Adicionado: convert()
  - Atualizado: isLeadLocked() (agora usa isConverted)
  
app/Policies/NotePolicy.php
  - Atualizado para bloquear em leads convertidos
  
app/Policies/ReminderPolicy.php
  - Atualizado para bloquear em leads convertidos
  
app/Providers/AppServiceProvider.php
  - Registrados: Event listeners
  - Registradas: Policies
  
routes/web.php
  - Adicionada: POST /admin/leads/{lead}/convert
```

## ✅ Verificação de Funcionamento

### 1. Verificar que Service Está Instalado
```bash
php artisan tinker
>>> app(App\Services\LeadConversionService::class)->getConvertedStage()
```

### 2. Verificar que Evento Está Registrado
```bash
php artisan tinker
>>> unset($this->app['events']->listeners[App\Events\LeadConverted::class])
>>> app('events')->listen(App\Events\LeadConverted::class)
```

### 3. Testar Conversão Manualmente
```bash
php artisan tinker

# Criar lead de teste
>>> $lead = App\Models\Lead::find(1);
>>> $lead->company_id = 1;
>>> $lead->save();

# Criar fatura paga
>>> App\Models\Invoice::create([
    'lead_id' => 1,
    'company_id' => 1,
    'status' => 'paid',
    'total' => 100,
    'date' => now(),
    'duedate' => now()->addDays(30)
]);

# Verificar conversão
>>> $lead->isConverted()
=> true

# Converter
>>> app(App\Services\LeadConversionService::class)->convertLead($lead)
```

### 4. Verificar Activity Log
```bash
php artisan tinker
>>> App\Models\ActivityLog::where('lead_id', 1)->latest()->limit(5)->get()
```

## 🐛 Troubleshooting

### Lead não é detectado como convertido
- Verifique se tem `company_id`
- Verifique se tem invoice com status `paid`
- Teste manualmente: `$lead->isConverted()`

### Conversão não executa automaticamente
- Verifique se event listener está registrado
- Verifique `config/app.php` para providers corretos
- Rode `php artisan config:cache`

### Não consigo editar um lead que deveria estar livre
- Teste: `$lead->isConverted()`
- Se retorna true, lead está convertido
- Verifique a lógica em `LeadConversionService::isConvertedLead()`

## 📚 Documentação Adicional

- **LEAD_CONVERSION_SYSTEM.md** - Documentação técnica detalhada
- **LEAD_CONVERSION_EXAMPLES.md** - 12 exemplos práticos de uso

## 🎯 Próximos Passos (Opcional)

Se desejar expandir o sistema:

### 1. Enviar Email na Conversão
Crie um listener adicional que envie email quando lead for convertido

### 2. Integrar com Sistema de Pagamento
Detectar automaticamente quando pagamento é recebido

### 3. Criar Dashboard
Mostrar status dos leads convertidos vs pendentes

### 4. Webhooks
Disparar webhooks quando lead é convertido

### 5. Políticas Customizadas
Criar roles com permissões diferentes para diferentes usuários

## 💬 Suporte

Se tiver dúvidas sobre a implementação:

1. Consulte `LEAD_CONVERSION_SYSTEM.md` para detalhes técnicos
2. Consulte `LEAD_CONVERSION_EXAMPLES.md` para exemplos de uso
3. Verifique `app/Services/LeadConversionService.php` para ver toda a lógica
4. Verifique `app/Listeners/HandleLeadConversion.php` para ver ações automáticas

---

**Status:** ✅ Implementação Completa
**Última Atualização:** Fevereiro 2026
