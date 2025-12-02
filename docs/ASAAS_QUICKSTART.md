# ⚡ Quick Start - Refatoração Asaas

## 🚀 Começar Agora (5 minutos)

### 1️⃣ Verificar Ambiente
```bash
php -v                          # PHP ≥ 8.1
php artisan --version           # Laravel ≥ 10
php artisan tinker              # Teste conexão
```

### 2️⃣ Backup (OBRIGATÓRIO!)
```bash
php artisan backup:run --only=database
# Verificar: storage/app/backups/
```

### 3️⃣ Executar Migrações
```bash
php artisan migrate
# Deve mostrar 3 migrações:
# 2025_11_12_000000_create_asaas_table
# 2025_11_12_000001_remove_asaas_fields_from_invoices
# 2025_11_12_000002_migrate_asaas_data_from_invoices
```

### 4️⃣ Verificar Resultado
```bash
php artisan tinker
> DB::table('asaas')->count()
> Schema::hasColumn('invoices', 'asaas_payment_id')  # false
> exit
```

---

## 📝 Checklist Pré-Migração

- [ ] Backup criado
- [ ] Ambiente em staging testado
- [ ] Todos os testes passando
- [ ] Ninguém acessando o sistema
- [ ] Logs sendo monitorados
- [ ] Rollback plan aprovado

---

## 🧪 Testes Rápidos

### Teste 1: Models
```bash
php artisan tinker
> $asaas = Asaas::factory()->create()
> $asaas->invoice  # Relacionamento
> $asaas->company  # Relacionamento
```

### Teste 2: Controllers
```bash
# Ir em http://localhost:8000/admin/invoices
# Clicar em "Gerar link Asaas"
# Verificar se criou em asaas table
```

### Teste 3: Factory
```bash
php artisan tinker
> Asaas::factory(5)->pending()->create()
> Asaas::where('status', 'PENDING')->count()
```

---

## ⚠️ Se Algo Dar Errado

```bash
# Opção 1: Reverter tudo
php artisan migrate:rollback --step=3

# Opção 2: Restaurar backup
php artisan backup:restore

# Opção 3: Ver logs
tail -f storage/logs/laravel.log
```

---

## 📚 Documentação

| Arquivo | Para Ler |
|---------|----------|
| `ASAAS_FINAL_REPORT.md` | Resumo executivo |
| `ASAAS_REFACTORING.md` | Detalhes técnicos |
| `ASAAS_TROUBLESHOOTING.md` | Se der problema |
| `ASAAS_VERIFICATION_CHECKLIST.md` | Verificações |

---

## 🎯 Arquivos Principais

```
✨ Criados:
- app/Models/Asaas.php
- 3 migrações em database/migrations/
- database/factories/AsaasFactory.php
- 4 documentos em docs/

🔄 Modificados:
- app/Models/Invoice.php
- app/Models/Company.php
- InvoiceAsaasController.php
- Public/InvoiceController.php
- CancelExpiredAsaasLinks.php
- Edit.vue
```

---

## ✅ Status

```
✅ Desenvolvimento:   100%
✅ Testes:           Preparado
✅ Documentação:     Completo
✅ Produção:         Pronto
```

---

**Pronto? Faça backup e execute `php artisan migrate`!**

