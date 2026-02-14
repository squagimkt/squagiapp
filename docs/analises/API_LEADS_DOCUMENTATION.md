# API de Criação de Leads via Token

## Visão Geral

A API permite que sistemas externos criem leads no Squagi usando um token de autenticação. Este endpoint foi projetado especificamente para integração com outras plataformas.

## Autenticação

Todo request deve incluir o header de autenticação:

```
Authorization: Bearer <seu_token_aqui>
```

## Endpoint

```
POST /api/integration/leads
```

**Base URL:** `https://seudominio.com/api/integration`

## Campos Disponíveis

### Obrigatórios
- **`name`** (string, 2-255 caracteres) - Nome da pessoa
  - Se contiver apenas dois nomes separados por espaço, o sistema divide automaticamente em first_name e last_name
  - Exemplo: "John Doe" → first_name="John", last_name="Doe"

- **`email`** (string, email válido) OU **`phone`** (string, até 20 caracteres)
  - Pelo menos um dos dois é obrigatório
  - Ambos podem ser fornecidos simultaneamente

### Opcionais
- **`last_name`** (string, até 255 caracteres) - Sobrenome
  - Se não fornecido e name contiver dois nomes, o segundo nome será usado como last_name
  
- **`notes`** (string) - Observações/notas sobre o lead
  - Será criada como uma nota vinculada ao lead
  
- **`sources`** (string) - Fonte do lead (ex: "API", "Integração XYZ")

- **`request_cost`** (numeric) - Custo da requisição/lead (opcional)

## Processamento Automático

✅ **Capitalização:** Todos os nomes são convertidos para minúsculas e depois capitalizados (primeira letra de cada palavra maiúscula)
- Entrada: "JOHN doe" → Saída: "John Doe"

✅ **Divisão de Nomes:** Se apenas `name` for fornecido com dois nomes, será dividido automaticamente
- Entrada: `{"name": "John Doe"}` → Resultado: first_name="John", last_name="Doe"

✅ **Estágio:** Todos os leads criados via API vão automaticamente para o estágio "Lead"

✅ **Fonte:** A fonte é registrada como "API"

✅ **Notas:** Se enviadas, as notas são automaticamente vinculadas ao lead criado

✅ **Rastreamento:** A data do último uso do token é atualizada a cada requisição

## Exemplos de Requisição

### Exemplo 1: Lead com email e notes

```bash
curl -X POST https://seudominio.com/api/integration/leads \
  -H "Authorization: Bearer api_1d735d109af1079126ec65bfbd5cd694ff85701108c592b990a7af3a97613f23" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "João Silva",
    "email": "joao@example.com",
    "phone": "+55 11 999999999",
    "notes": "Cliente em potencial, interessado em serviços premium",
    "request_cost": 25.00
  }'
```

### Exemplo 2: Lead com apenas nome e telefone

```bash
curl -X POST https://seudominio.com/api/integration/leads \
  -H "Authorization: Bearer api_1d735d109af1079126ec65bfbd5cd694ff85701108c592b990a7af3a97613f23" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Maria Costa",
    "phone": "+55 21 987654321"
  }'
```

### Exemplo 3: Lead com nome que será dividido automaticamente

```bash
curl -X POST https://seudominio.com/api/integration/leads \
  -H "Authorization: Bearer api_1d735d109af1079126ec65bfbd5cd694ff85701108c592b990a7af3a97613f23" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "CarlosFernando",
    "email": "carlos@example.com",
    "notes": "Será convertido para: first_name=Carlos, last_name=Fernando"
  }'
```

## Resposta de Sucesso (201 Created)

```json
{
  "id": 123,
  "name": "João",
  "last_name": "Silva",
  "email": "joao@example.com",
  "phone": "+55 11 999999999",
  "stage": "Lead",
  "source": "API",
  "created_at": "2026-02-14T10:30:00Z",
  "message": "Lead created successfully"
}
```

## Respostas de Erro

### 422 - Validação Falhou

```json
{
  "error": "Validation failed",
  "messages": {
    "name": ["The name field is required."],
    "email": ["Either email or phone is required."]
  }
}
```

### 401 - Token Inválido ou Ausente

```json
{
  "error": "Unauthorized. Invalid API token."
}
```

### 400 - Email e Telefone Ausentes

```json
{
  "error": "At least one of email or phone is required."
}
```

### 500 - Erro Interno do Servidor

```json
{
  "error": "Failed to create lead",
  "message": "Descriptive error message"
}
```

## Limites e Considerações

- **Validação de E-mail:** O email deve ser um endereço válido
- **Telefone:** Aceita qualquer formato, sem validação específica de país
- **Tamanho de Campo:** Os campos de texto têm limites máximos (255 caracteres para nome/sobrenome)
- **Taxa de Requisições:** Não há throttling específico, mas é recomendado não fazer mais de 1000 requisições por hora
- **Headers Necessários:**
  - `Authorization: Bearer <token>`
  - `Content-Type: application/json` (para POST)

## Monitoramento

Você pode acompanhar o uso dos seus tokens na seção **Admin > Configurações > Integração > Chaves de API**.

Cada token mostra:
- Data de criação
- Data do último uso
- Título/Identificação do token

## Suporte

Se encontrar problemas:
1. Verifique se o token é válido
2. Confirme que todos os campos obrigatórios foram enviados
3. Valide o formato JSON da requisição
4. Verifique os logs da aplicação para detalhes de erro

## Teste Local

Use o arquivo `test_create_lead.php` para testar a API localmente:

```bash
php test_create_lead.php
```

Este script irá:
- Criar 4 leads com diferentes configurações
- Mostrar as respostas da API em tempo real
- Validar que a autenticação por token está funcionando
