# Sistema de Limpeza Automática de Arquivos no Storage

## 📋 Resumo da Implementação

Este documento descreve o sistema implementado para garantir que sempre que um registro com arquivo seja deletado no banco de dados, o arquivo também seja removido do storage (disco público).

## 🎯 Problema Identificado

Antes desta implementação, quando modelos contendo referências a arquivos eram deletados, os registros no banco de dados eram apagados, mas os arquivos permaneciam no storage. Isso causava acúmulo de arquivos órfãos e desperdício de espaço em disco.

## ✅ Solução Implementada

### Observers Criados

1. **ServiceLogoObserver** (`app/Observers/ServiceLogoObserver.php`)
   - Monitora deleção de `ServiceLogo`
   - Limpa arquivos de: favicon, colored, white, black_white, brand_identity, vectorized, logo_file
   - Suporta JSON arrays para reference_file_path (múltiplos arquivos)

2. **CompanyLogoObserver** (`app/Observers/CompanyLogoObserver.php`)
   - Monitora deleção de `CompanyLogo`
   - Limpa arquivos de: favicon, colored, white, black_white, brand_identity, vectorized, logo_file

3. **ServiceArtFileObserver** (`app/Observers/ServiceArtFileObserver.php`)
   - Monitora deleção de `ServiceArtFile`
   - Limpa campo `file` que pode conter caminho único ou JSON array com múltiplos caminhos
   - Essencial para o fluxo de arte pois permite múltiplos arquivos por arquivo de arte

4. **ServiceArtObserver** (`app/Observers/ServiceArtObserver.php`)
   - Monitora deleção de `ServiceArt`
   - Limpa arquivos de: reference_file, audio_file, template_file

5. **ServiceCommentObserver** (`app/Observers/ServiceCommentObserver.php`)
   - Monitora deleção de `ServiceComment`
   - Limpa arquivo de áudio armazenado em `audio_path`

6. **ExpenseObserver** (`app/Observers/ExpenseObserver.php`)
   - Monitora deleção de `Expense`
   - Limpa arquivo de boleto/nota fiscal em `file`

7. **ExpensePaymentObserver** (`app/Observers/ExpensePaymentObserver.php`)
   - Monitora deleção de `ExpensePayment`
   - Limpa arquivo de comprovante de pagamento em `file`

### Registro dos Observers

Todos os observers foram registrados em `AppServiceProvider.php`:

```php
// Boot method
ServiceLogo::observe(ServiceLogoObserver::class);
CompanyLogo::observe(CompanyLogoObserver::class);
ServiceArtFile::observe(ServiceArtFileObserver::class);
ServiceArt::observe(ServiceArtObserver::class);
ServiceComment::observe(ServiceCommentObserver::class);
Expense::observe(ExpenseObserver::class);
ExpensePayment::observe(ExpensePaymentObserver::class);
```

## 🔧 Características Técnicas

### Tratamento de JSON Arrays

Alguns campos (como `reference_file_path` e `ServiceArtFile.file`) podem armazenar múltiplos caminhos em formato JSON:

```php
// Exemplo: reference_file_path contém array JSON
["logos/1/arquivo1.pdf", "logos/1/arquivo2.pdf"]

// O observer trata ambos os casos:
// 1. String única: "logos/1/arquivo.pdf"
// 2. JSON array: '["logos/1/arquivo1.pdf", "logos/1/arquivo2.pdf"]'
```

### Logging Estruturado

Cada deleção de arquivo é registrada em logs:

```
INFO: ServiceLogo file deleted from storage
    service_logo_id: 5
    field: favicon
    path: logos/5/favicon.png

WARNING: Failed to delete ServiceLogo file from storage
    service_logo_id: 5
    field: reference_file_path
    path: logos/5/nonexistent.pdf
    error: File not found
```

### Tratamento de Erros

- Não interrompe a deleção se o arquivo não existir no storage
- Registra tentativas falhadas em logs com mensagens descritivas
- Permite que o registro seja deletado mesmo se o arquivo não puder ser removido

## 📍 Locais de Armazenamento Afetados

- `storage/app/public/logos/` - Logos de serviços
- `storage/app/public/` - Logos de empresas (company_logotipos path)
- `storage/app/public/services/` - Arquivos de artes e comentários
- `storage/app/public/expense-files/` - Arquivos de despesas

## 🔄 Fluxo de Execução

1. Usuário deleta um registro (ex: `ServiceLogo::find(5)->delete()`)
2. Laravel dispara o evento `deleting`
3. Observer `ServiceLogoObserver` intercepta via método `deleting()`
4. Identifica todos os campos com caminhos de arquivo
5. Verifica se cada arquivo existe em storage
6. Deleta cada arquivo do disco público
7. Registra sucesso ou falha em logs
8. Permite que a deleção do banco de dados prossiga

## 🧪 Testando a Implementação

### Teste Manual

```php
// Terminal ou Tinker
$logo = ServiceLogo::find(1);
$files_before = Storage::disk('public')->files('logos/1');
$logo->delete();
$files_after = Storage::disk('public')->files('logos/1');
// $files_before > $files_after (verificar redução de arquivos)
```

### Verificando Logs

```bash
tail -f storage/logs/laravel.log | grep "file deleted from storage"
```

## 📊 Impacto

- ✅ Sem acúmulo de arquivos órfãos
- ✅ Limpeza automática e transparente
- ✅ Logging detalhado para auditoria
- ✅ Tratamento robusto de JSON arrays
- ✅ Não interrompe fluxo mesmo com erros

## 🚀 Commit

```
e0ac31cc - feat: implement comprehensive storage cleanup for all file deletions
```

Implementação completa em 7 observers que cobrem todos os modelos que armazenam arquivos no sistema.
