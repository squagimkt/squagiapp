# Lead Duplicate Validation

## Overview
Implementação de validação para prevenir a criação de leads com dados já existentes no sistema. O sistema verifica se o email ou telefone do lead já existem em usuários (`users`) ou empresas (`companies`).

## Comparação de Dados

### Validação ao Criar Lead
Quando um novo lead é criado, o sistema valida os seguintes campos:

| Campo Lead | Compara com | Descrição |
|-----------|------------|-----------|
| `email` | `users.email` | Email já registrado em usuários |
| `email` | `companies.email` | Email já registrado em empresas |
| `phone` / `whatsapp` | `users.phone` | Telefone já registrado em usuários |
| `phone` / `whatsapp` | `companies.phone` | Telefone já registrado em empresas |

### Fluxo de Validação

```
Lead Creation Request
    ↓
StoreLeadRequest Validation
    ↓
checkForDuplicates() (private method)
    ├─ Check email in users
    ├─ Check email in companies
    ├─ Check phone in users
    └─ Check phone in companies
    ↓
If conflicts found:
    └─ Throw ValidationException with conflicts array
If no conflicts:
    └─ Create Lead
```

## Implementação Técnica

### Form Request: `StoreLeadRequest`
**Localização:** `app/Http/Requests/StoreLeadRequest.php`

```php
// Exemplo de resposta de erro
{
    "message": "Dados já existem no sistema",
    "errors": {
        "duplicate_conflict": {
            "message": "Dados já existem no sistema",
            "conflicts": [
                {
                    "field": "email",
                    "label": "Email",
                    "message": "Este email já está registrado em usuários"
                },
                {
                    "field": "phone",
                    "label": "Telefone",
                    "message": "Este telefone já está registrado em empresas"
                }
            ]
        }
    }
}
```

**Métodos:**
- `rules()` - Define as regras de validação básicas
- `checkForDuplicates()` - Verifica se email/phone já existem
- `failedValidation()` - Checa duplicatas antes de falhar
- `validated()` - Checa duplicatas antes de retornar dados validados

**Lógica de Busca:**
- Email: Case-insensitive (usando `LOWER()` no banco)
- Telefone: Busca exata com trim
- Verifica em ambas as tabelas: `users` e `companies`

### Controller: `LeadController`
**Localização:** `app/Http/Controllers/Admin/LeadController.php`

```php
public function store(StoreLeadRequest $request)
{
    $data = $request->validated(); // Já executa validação de duplicatas
    $lead = Lead::create($data);
    
    return $request->wantsJson()
        ? response()->json(['success' => true, 'lead' => $lead], 201)
        : redirect()->route('admin.leads.index')->with('success', 'Lead criado');
}
```

### API Endpoint: Validação de Lead
**Rota:** `POST /api/leads/check-exists`
**Controlador:** `App/Http/Controllers/Public/EstimateController@checkLeadExists`

```php
// Request
{
    "email": "contato@empresa.com",
    "phone": "(31) 98765-4321"
}

// Response (com conflitos)
{
    "success": true,
    "exists": true,
    "matches": [
        {
            "field": "email",
            "label": "Email",
            "message": "Este email já está registrado em empresas",
            "source": "companies"
        }
    ]
}

// Response (sem conflitos)
{
    "success": true,
    "exists": false,
    "matches": []
}
```

## Casos de Uso

### 1. Criar Lead via Admin Panel
- Admin preenche formulário com dados do lead
- Sistema valida email/phone contra `users` e `companies`
- Se encontrar duplicatas, exibe erro com lista de conflitos
- Lead não é criado

### 2. API Validation (Frontend)
Frontend pode pré-validar dados antes de enviar:
```javascript
const response = await fetch('/api/leads/check-exists', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
        email: formData.email,
        phone: formData.phone
    })
});

const result = await response.json();
if (result.matches.length > 0) {
    // Mostrar erro ao usuário
    console.log('Dados já existem:', result.matches);
}
```

## Tratamento de Erros

### Validação Falha (422)
```json
{
    "message": "Dados já existem no sistema",
    "errors": {
        "duplicate_conflict": [
            {
                "message": "Dados já existem no sistema",
                "conflicts": [...]
            }
        ]
    }
}
```

### Email já existe em usuários
```
"Este email já está registrado em usuários"
```

### Telefone já existe em empresas
```
"Este telefone já está registrado em empresas"
```

## Configurações de Busca

### Case Sensitivity
- **Email:** Case-insensitive (usa `LOWER()`)
- **Telefone:** Case-sensitive com trim

### Busca em Múltiplas Tabelas
1. `users.email` / `users.phone`
2. `companies.email` / `companies.phone`

### Campos Validados
- `email` (da tabela leads)
- `phone` ou `whatsapp` (da tabela leads)

## Integração com Estimate Payment Flow

Quando um lead aceita um orçamento em `EstimatePay.vue`:
1. Sistema já valida company_document, company_email, company_phone (para empresas)
2. API `/api/leads/check-exists` pode ser usada para validar lead data antes
3. Dupla validação garante integridade dos dados

## Testes

### Test Case 1: Lead com Email Duplicado
```php
$user = User::create(['email' => 'teste@email.com']);
$response = $this->post('/leads', [
    'first_name' => 'João',
    'email' => 'teste@email.com', // Duplicado
    'stage_id' => 1
]);

$response->assertStatus(422);
$response->assertSeeText('email já está registrado');
```

### Test Case 2: Lead com Telefone Duplicado
```php
$company = Company::create(['phone' => '31987654321']);
$response = $this->post('/leads', [
    'first_name' => 'Maria',
    'whatsapp' => '31987654321', // Duplicado
    'stage_id' => 1
]);

$response->assertStatus(422);
$response->assertSeeText('telefone já está registrado');
```

### Test Case 3: Lead Válido
```php
$response = $this->post('/leads', [
    'first_name' => 'Pedro',
    'email' => 'novo@email.com',
    'whatsapp' => '31999999999',
    'stage_id' => 1
]);

$response->assertStatus(201);
$response->assertJsonPath('success', true);
```

## Notas Importantes

1. **Validação Automática:** O método `checkForDuplicates()` é chamado automaticamente em `failedValidation()` e `validated()`
2. **Case-Insensitive Email:** A busca de email usa `LOWER()` para evitar duplicatas com diferentes cases
3. **Trim em Valores:** Telefones e emails são trimmed antes da comparação
4. **Erro Customizado:** A exceção usa `errorBag('conflicts')` para diferenciar erros de duplicação
5. **API Endpoint:** Disponível para pré-validação no frontend

## Documentação Relacionada

- [Lead Model Documentation](../LEADS_DOCUMENTATION.md)
- [Company Validation](./COMPANY_DUPLICATE_VALIDATION.md)
- [EstimatePayment Flow](./ESTIMATE_PAYMENT_FLOW.md)

---

**Data de Criação:** 2025-12-14  
**Status:** Implementado  
**Versão:** 1.0
