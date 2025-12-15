# Microsserviço de Conversão Lead → Cliente

## 📋 Descrição

Este microsserviço monitora quando uma **Invoice (Fatura)** recebe pagamento completo. Se a fatura está vinculada a um **Lead** que ainda não foi convertido em cliente, ele automaticamente:

1. ✅ Cria um novo **User** com dados do Lead
2. ✅ Cria uma nova **Company** com dados do Lead  
3. ✅ Vincula o User à Company (como owner)
4. ✅ Marca o Lead como convertido

## 🏗️ Arquitetura

### Componentes

#### 1. **Event: `InvoicePaid`** (`App\Events\InvoicePaid`)
- Disparado quando uma Invoice é totalmente paga
- Contém referência à Invoice paga

#### 2. **Listener: `ConvertLeadToCustomerListener`** (`App\Listeners\ConvertLeadToCustomerListener`)
- Escuta o evento `InvoicePaid`
- Extrai o Lead da Invoice
- Valida se pode ser convertido
- Chama o serviço de conversão

#### 3. **Service: `ConvertLeadToCustomerService`** (`App\Services\ConvertLeadToCustomerService`)
- Contém a lógica de conversão
- Gerencia a transação e integridade dos dados
- Valida dados antes da conversão

#### 4. **Trigger: `InvoiceService::updateInvoiceStatus()`**
- Monitora mudanças de status da Invoice
- Dispara `InvoicePaid` quando Status passa a PAID

## 🔄 Fluxo de Execução

```
1. Payment adicionado → InvoicePaymentController::store()
                ↓
2. updateInvoiceStatus() → InvoiceService
                ↓
3. Status muda para PAID
                ↓
4. InvoicePaid::dispatch($invoice)
                ↓
5. ConvertLeadToCustomerListener::handle()
                ↓
6. Validações:
   - Lead tem User? → Parar
   - Lead tem Company? → Parar
   - Lead tem email? → Parar
   - Email já existe em Users? → Parar
   - Email já existe em Companies? → Parar
                ↓
7. ConvertLeadToCustomerService::convert()
   - Criar User
   - Criar Company
   - Vincular User ↔ Company
   - Atualizar Lead com referências
                ↓
8. ✅ Lead convertido em Cliente
```

## 📊 Dados Transferidos

### De Lead para User:
- `first_name`
- `last_name`
- `email`
- `whatsapp` → `phone`

### De Lead para Company:
- `first_name + last_name` → `name`
- `email`
- `whatsapp` → `phone`
- Outros campos preenchidos com valores padrão

### Lead após Conversão:
- `user_id` → ID do novo User criado
- `company_id` → ID da nova Company criada
- `full_data_filled` → true (marca como convertido)

## 🔐 Validações Implementadas

1. **Lead não pode ter User já vinculado**
   - Se tem `user_id`, conversão é cancelada

2. **Lead não pode ter Company já vinculada**
   - Se tem `company_id`, conversão é cancelada

3. **Lead deve ter email e nome**
   - Campos obrigatórios para criar User/Company

4. **Email não pode duplicar em Users**
   - Valida case-insensitive

5. **Email não pode duplicar em Companies**
   - Valida case-insensitive

## 📝 Logs Gerados

Todos os eventos são logados em `storage/logs/laravel.log`:

```
[2025-12-15 16:30:45] INFO: Lead 5 convertido com sucesso em Cliente. User: 12, Company: 8
[2025-12-15 16:30:45] INFO: Lead 5 convertido com sucesso após pagamento da Invoice 3

[2025-12-15 16:35:20] INFO: Lead 6 não pode ser convertido: Email já está registrado em usuários
[2025-12-15 16:35:20] INFO: Invoice 8 não possui Lead vinculado. Conversão cancelada.

[2025-12-15 16:40:10] ERROR: Erro ao converter Lead 7 em Cliente: [erro detalhado]
```

## 🧪 Testando o Microsserviço

### 1. Criar um Lead de teste
```bash
# Acesse /admin/leads e crie um novo lead:
- Nome: "João Silva"
- Email: "joao@example.com"
- WhatsApp: "11987654321"
```

### 2. Criar uma Invoice vinculada ao Lead
```bash
# Na criação de Invoice, vincule ao Lead criado
```

### 3. Registrar pagamento
```bash
# Registre um pagamento que cubra 100% da fatura
# Isso triggerará a conversão automaticamente
```

### 4. Verificar os logs
```bash
tail -f storage/logs/laravel.log
```

### 5. Validar dados criados
```bash
# Verificar se o User foi criado
# Verificar se a Company foi criada
# Verificar se o Lead tem user_id e company_id preenchidos
# Verificar se o Lead tem full_data_filled = true
```

## ⚙️ Configurações

Não há configurações adicionais necessárias. O microsserviço funciona automaticamente.

**Porém, você pode querer:**
- Notificar o novo User sobre sua conta criada
- Gerar uma senha temporária ao invés de aleatória
- Enviar email de boas-vindas com instruções

Isso pode ser feito estendendo o `ConvertLeadToCustomerListener`.

## 🐛 Troubleshooting

### "Lead não convertido mas deveria ter sido"

**Causas possíveis:**
1. Invoice não recebeu 100% de pagamento (ainda Pending)
2. Lead não tem email
3. Lead já tem user_id ou company_id preenchido
4. Email já existe em Users ou Companies

**Solução:**
Verifique os logs em `storage/logs/laravel.log`

### "Conversão duplicada"

**Não é possível** devido às validações:
- Lead só é convertido se não tiver `user_id`
- Segunda tentativa é automaticamente cancelada

## 📈 Métricas de Sucesso

- ✅ Evento disparado quando Invoice é paga
- ✅ Listener captura o evento
- ✅ Validações impedem duplicação
- ✅ Dados do Lead são preservados no User/Company
- ✅ Todos os relacionamentos são criados corretamente
- ✅ Logs indicam sucesso ou falha

## 🔗 Relacionamentos Criados

```
User ← → Company (via CompanyUser)
  ↓
Lead (user_id, company_id preenchidos)
  ↓
Invoice (lead_id referencia o Lead)
  ↓
InvoicePayment (pagamento da Invoice)
```

## 🚀 Próximos Passos (Opcional)

1. **Notificação ao User**: Enviar email com instruções de acesso
2. **Geração de Senha Temporária**: Usar TemporaryPasswordService
3. **Onboarding**: Redirecionar User para página de perfil incompleto
4. **Histórico**: Criar log detalhado da conversão em Lead timeline
5. **Webhook**: Chamar webhook externo após conversão
