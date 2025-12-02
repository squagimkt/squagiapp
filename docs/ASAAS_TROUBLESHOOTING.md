# Troubleshooting & Rollback - Refatoração Asaas

## 🐛 Problemas Comuns

### Problema 1: Migrate falha dizendo que tabela já existe

**Erro:** "Base table or view already exists"

**Solução:**
```bash
# Verificar o status das migrações
php artisan migrate:status

# Se já executou, skip para próxima
php artisan migrate --step=1

# Ou reverter e executar novamente
php artisan migrate:rollback --step=1
php artisan migrate
```

---

### Problema 2: Foreign key constraint fails

**Erro:** "Cannot add or update a child row"

**Solução:**
```bash
# Verificar integridade dos dados
php artisan tinker
> DB::select("SELECT id FROM invoices WHERE company_id IS NULL LIMIT 10;")

# Se houver invoices sem company_id, precisam ser corrigidas antes de migrar
# Ou remover:
> DB::delete('DELETE FROM invoices WHERE company_id IS NULL')
```

---

### Problema 3: Dados não foram migrados

**Verificar:**
```bash
php artisan tinker
> DB::table('invoices')->whereNotNull('asaas_payment_id')->count()  // Deve ser 0
> DB::table('asaas')->count()  // Deve ter dados
```

**Se não há dados:**
```php
// Verificar se migração foi executada
> DB::select("SELECT name FROM migrations WHERE batch = 3");

// Se migração estava lá mas não executou, verificar logs
> Log::info(DB::table('migrations')->latest('batch')->first());
```

---

### Problema 4: Controllers retornam erro de campo não encontrado

**Erro:** "Call to undefined method or property"

**Solução:** Verificar que está acessando o relacionamento corretamente:

```php
// ❌ Errado (campo não existe mais)
$url = $invoice->asaas_invoice_url;
$status = $invoice->asaas_status;

// ✅ Certo (acessar via relacionamento)
$url = $invoice->asaas->asaas_invoice_url;
$status = $invoice->asaas->status;

// ✅ Ou com verificação segura
$url = optional($invoice->asaas)->asaas_invoice_url;
```

---

### Problema 5: Webhook não funciona

**Verificar:**
```bash
# 1. Se tabela asaas existe
php artisan tinker
> Schema::hasTable('asaas')  // true

# 2. Se há registros na tabela
> DB::table('asaas')->count()

# 3. Se controller consegue buscar por payment_id
> Asaas::where('asaas_payment_id', 'pay_123')->first()

# 4. Se logs mostram erro
> tail -f storage/logs/laravel.log
```

---

### Problema 6: Links expirados não estão sendo cancelados

**Verificar comando:**
```bash
# Executar manualmente
php artisan asaas:cancel-expired-links

# Verificar logs
tail storage/logs/laravel.log | grep "cancelled\|expired"

# Verificar se cron job está configurado
# Em AppServiceProvider ou schedule
```

---

## 🔙 Rollback Completo

### Opção 1: Reverter todas as 3 migrações

```bash
# Reverter os 3 últimos batches de migração
php artisan migrate:rollback --step=3

# Isso irá:
# 1. Deletar tabela asaas
# 2. Re-adicionar campos ao Invoice
# 3. Invoices.asaas_* voltam a ser NULL
```

### Opção 2: Reverter uma por uma

```bash
# Primeira reverter a migração de limpeza
php artisan migrate:rollback --step=1
# Agora campos Asaas estão de volta em invoices

# Depois reverter a migração de cópia
php artisan migrate:rollback --step=1

# Por fim, deletar tabela asaas
php artisan migrate:rollback --step=1
```

### Opção 3: Rollback total com restauração de backup

```bash
# Se something went wrong, restaurar backup completo
php artisan backup:restore --path=/path/to/backup.sql

# Ou manualmente
mysql -u root -p database_name < /path/to/backup.sql
```

---

## ✅ Verificação Pós-Migração

### Checklist de Verificação

```bash
# 1. Tabela criada
php artisan tinker
> Schema::hasTable('asaas')  # true

# 2. Campos corretos
> Schema::getColumns('asaas')  # Ver todos os campos

# 3. Índices criados
> Schema::getIndexes('asaas')  # Ver índices

# 4. Dados migrados
> DB::table('asaas')->count()  # Número de registros

# 5. Campos removidos do Invoice
> Schema::hasColumn('invoices', 'asaas_payment_id')  # false

# 6. Relacionamentos funcionam
> $invoice = Invoice::with('asaas')->first();
> $invoice->asaas  # Deve retornar Asaas instance ou null
```

### Teste de Funcionalidade

```bash
# 1. Teste de criação de link (Admin)
# Ir em /admin/invoices
# Clicar em "Gerar link Asaas"
# Verificar se link foi criado em asaas table
# Verificar se URL é correta

# 2. Teste de pagamento público
# Ir em /invoices/{hash}
# Clicar em "Pagar agora"
# Verificar se link foi criado
# Verificar status

# 3. Teste de webhook
# Simular webhook do Asaas
curl -X POST http://localhost:8000/webhooks/asaas \
  -H "Content-Type: application/json" \
  -d '{
    "event": "payment.confirmed",
    "payment": {
      "id": "pay_xxx",
      "status": "CONFIRMED",
      "value": 100.00
    }
  }'

# 4. Teste de cancelamento
php artisan asaas:cancel-expired-links
```

---

## 🔍 Debug Mode

### Ativar logs detalhados

```php
// config/logging.php
'channels' => [
    'asaas' => [
        'driver' => 'single',
        'path' => storage_path('logs/asaas.log'),
        'level' => 'debug',
    ]
]

// Usar em código
Log::channel('asaas')->info('Pagamento criado', ['id' => $paymentId]);
```

### Verificar queries SQL

```php
// Ativar query logging
DB::listen(function($query) {
    Log::info($query->sql, $query->bindings);
});

// Em tinker
DB::enableQueryLog();
$asaas = Asaas::with('invoice')->first();
dd(DB::getQueryLog());
```

---

## 📞 Suporte Técnico

### Se algo der errado:

1. **Verificar logs**
   ```bash
   tail -f storage/logs/laravel.log
   ```

2. **Verificar status de migrações**
   ```bash
   php artisan migrate:status
   ```

3. **Executar testes**
   ```bash
   php artisan test
   ```

4. **Consultar documentação**
   - `ASAAS_REFACTORING.md`
   - `ASAAS_VERIFICATION_CHECKLIST.md`

---

## 🚨 Emergency Actions

### Se banco está corrompido

```bash
# 1. Backup imediato
php artisan backup:run --only=database

# 2. Recriar do zero (com cuidado!)
# Parar aplicação
# Limpar dados
# Executar fresh
php artisan migrate:fresh  # ⚠️ CUIDADO: Remove todos os dados!

# 3. Restaurar backup
php artisan backup:restore --path=/latest/backup.sql
```

### Se precisa resetar estrutura sem perder dados

```bash
# 1. Exportar dados Asaas existentes
php artisan tinker
> $data = DB::table('asaas')->get()->toArray();
> file_put_contents('asaas_backup.json', json_encode($data));

# 2. Fazer rollback
php artisan migrate:rollback --step=3

# 3. Importar novamente
> $data = json_decode(file_get_contents('asaas_backup.json'), true);
> DB::table('asaas')->insert($data);
```

---

## 📋 Pré-Migração Checklist

**Antes de executar migrations:**

- [ ] Backup do banco criado
- [ ] Backup dos arquivos criado
- [ ] Ambiente de staging testado
- [ ] Testes locais passados
- [ ] Comunicado a time
- [ ] Janela de manutenção agendada
- [ ] Plano de rollback documentado
- [ ] Contato de suporte disponível

