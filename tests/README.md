# 🧪 Pasta Tests

Contém scripts de teste, desenvolvimento e validação de funcionalidades.

## Estrutura

### Testes de API
- `test_api_*.php` - Testes de endpoints da API
- `test_controller_*.php` - Testes de funcionamento dos controllers
- `test_statement_*.php` - Testes específicos de statements

### Testes de Lógica
- `test_logic.php` - Testes da lógica de negócio
- `test_new_logic*.php` - Testes de novas funcionalidades
- `test_middleware.php` - Testes de middleware

### Testes de Funcionalidades Específicas
- `test_invoice_*.php` - Testes de geração e manipulação de invoices
- `test_statement_*.php` - Testes de statements financeiros
- `test_recurring.php` - Testes de recorrências
- `test_rate_limiting_*.php` - Testes de rate limiting
- `test_periods.php` - Testes de períodos

### Utilitários
- `create_test_data.php` - Gera dados de teste
- `clear_invoices.php` - Limpa dados de teste de invoices
- `verify_statement.php` - Verifica integridade de statements
- `analyze_production_migration.php` - Análise de migração em produção
- `artisan_cache_refresh.php` - Script para limpar cache Laravel
- `routes.txt` - Lista de rotas da aplicação
- `DEPLOYMENT_SUMMARY.php` - Resumo de deployment
- `test_output.txt` e `test_results.txt` - Resultados de testes

## Uso

```bash
# Criar dados de teste
php tests/create_test_data.php

# Rodar teste específico
php tests/test_api_direct.php

# Limpar dados de teste
php tests/clear_invoices.php
```

## PHPUnit

Os testes unitários estão em `tests/` (pasta integrada do Laravel).
Execute com:

```bash
php artisan test
```

**Nota:** Scripts de teste são apenas para desenvolvimento.
