# ✅ Pasta Checks

Contém scripts de verificação e validação de dados/integridade.

## Arquivos

- `check_*.php` - Scripts PHP para verificação de:
  - Consistência de dados
  - Integridade de relacionamentos
  - Validação de regras de negócio
  - Status de entidades

## Principais Verificações

- **check_all_companies.php** - Valida todas as empresas
- **check_parent_child.php** - Verifica relacionamentos pai-filho
- **check_infinite_recurrence.php** - Detecta recorrências infinitas
- **check_permissions.php** - Valida permissões
- **check_canceled_children.php** - Verifica cancelamentos em cascata

## Uso

```bash
php checks/check_all_companies.php
php checks/check_permissions.php
```

**Nota:** Use para auditorias e testes de integridade de dados.
