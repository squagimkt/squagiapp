# 🗄️ Pasta SQL

Contém scripts SQL para administração do banco de dados.

## Arquivos

- `production_backup.sql` - Backup do banco de produção
- `production_audit_queries.sql` - Queries para auditoria de produção

## Uso

### Restaurar Backup

```bash
mysql -u usuario -p banco_dados < sql/production_backup.sql
```

### Executar Queries de Auditoria

```bash
mysql -u usuario -p banco_dados < sql/production_audit_queries.sql
```

## ⚠️ Importante

- **NÃO** execute scripts SQL diretamente em produção sem backup
- Sempre verifique o conteúdo antes de executar
- Mantenha backups regularizados

**Nota:** Estes arquivos devem ser versionados com cuidado.
