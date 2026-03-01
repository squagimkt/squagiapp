# Limpeza de Arquivos Órfãos

## Visão Geral

Sistema automático para identificar e remover arquivos órfãos na storage - arquivos que não possuem vinculação a nenhum registro no banco de dados.

## Problema

Com o tempo, arquivos acumulam na storage que:
- Foram deletados do banco sem passar pelos observers
- Ficaram de testes ou migrações de dados
- Nunca foram vinculados completamente
- Foram de serviços/logos deletados

## Solução

Dois scripts PHP que:

1. **find_cleanup_orphaned_files.php** - Identifica arquivos órfãos
2. **cleanup_orphaned_files.php** - Remove os arquivos órfãos

## Como Usar

### 1. Identificar Arquivos Órfãos

```bash
php _dev/scripts/find_cleanup_orphaned_files.php
```

**Output:**
- Total de arquivos na storage
- Referências encontradas no banco
- Lista completa de arquivos órfãos
- Espaço total que será liberado

### 2. Remover Arquivos Órfãos

```bash
# Modo listagem (padrão)
php _dev/scripts/cleanup_orphaned_files.php list

# Modo deleção
php _dev/scripts/cleanup_orphaned_files.php delete
```

## Arquivos Monitorados

Os scripts verificam arquivos em todos os modelos que armazenam files:

- **ServiceLogo** - favicon, colored, white, black_white, brand_identity, vectorized, logo_file, reference_file_path
- **CompanyLogo** - favicon, colored, white, black_white, brand_identity, vectorized, logo_file
- **ServiceArtFile** - file (JSON array suportado)
- **ServiceArt** - reference_file, audio_file, template_file
- **ServiceComment** - audio_path
- **Expense** - file
- **ExpensePayment** - file

## Exemplos de Saída

### Identificação

```
╔════════════════════════════════════════════════════════════════╗
║           IDENTIFICADOR DE ARQUIVOS ÓRFÃOS                      ║
╚════════════════════════════════════════════════════════════════╝

1️⃣  Varrendo storage/app/public...
   ✓ Total de arquivos encontrados: 153

2️⃣  Coletando referências do banco de dados...
   ✓ Referências encontradas no banco: 48

3️⃣  Identificando arquivos órfãos...
   ⚠️  Arquivos órfãos encontrados: 105

📋 LISTA DE ARQUIVOS ÓRFÃOS:
[... lista detalhada ...]

Espaço total ocupado: 129.99 MB
```

### Limpeza

```
╔════════════════════════════════════════════════════════════════╗
║           LIMPEZA DE ARQUIVOS ÓRFÃOS                           ║
╚════════════════════════════════════════════════════════════════╝

1️⃣  Coletando informações...
3️⃣  Deletando arquivos órfãos...
   ✓ [1/105] Deletado: arts/17/...
   ✓ [2/105] Deletado: logos/1/...
   ...

╔════════════════════════════════════════════════════════════════╗
║                    RESUMO DA LIMPEZA                           ║
╚════════════════════════════════════════════════════════════════╝

📊 ESTATÍSTICAS:
   • Arquivos deletados: 105
   • Falhas: 0
   • Espaço liberado: 129.99 MB

✅ LIMPEZA CONCLUÍDA COM SUCESSO!
```

## Histórico de Limpezas

| Data | Arquivos Deletados | Espaço Liberado | Status |
|------|-------------------|-----------------|--------|
| 2026-03-01 | 105 | 129.99 MB | ✅ Sucesso |

## Logging

Todas as operações são registradas em `storage/logs/laravel.log`:

```
[2026-03-01 10:30:45] local.INFO: Orphaned file deleted {"file":"arts/17/..."}
[2026-03-01 10:30:45] local.ERROR: Failed to delete orphaned file {"file":"...","error":"..."}
```

## Dicas

**Executar Regularmente:**
- Recomenda-se executar `find_cleanup_orphaned_files.php` mensalmente
- Realizar limpeza quando necessário ou agendar via cron

**Segurança:**
- Sempre execute primeiro o modo `list` para revisar
- Os scripts ignoram automaticamente certos padrões (`.gitkeep`, `hot`, `test-`)
- Logging completo para auditoria

**Integração com Observers:**
Estes scripts complementam o sistema de observers que deleta arquivos automaticamente quando registros são deletados. A limpeza é necessária apenas para:
- Arquivos órfãos históricos
- Migrações que não passaram pelos observers
- Testes e desenvolvimento

## Estrutura de Arquivos Monitorados

```
storage/app/public/
├── arts/              # ServiceArtFile (deletadas)
├── logos/             # ServiceLogo, CompanyLogo
├── services/          # ServiceArt
├── description_audio_art/  # Áudio de artes
└── [outros...]
```

## Troubleshooting

**Nenhum arquivo órfão encontrado?**
- Seu sistema está limpo! ✅

**Erro "Tabela não encontrada"?**
- Normal se você não usa todas as tabelas
- O script continua com as outras

**Falhas na deleção?**
- Verifique permissões de arquivo
- Pode haver problemas de locks do sistema de arquivos
- Revise `storage/logs/laravel.log` para detalhes
