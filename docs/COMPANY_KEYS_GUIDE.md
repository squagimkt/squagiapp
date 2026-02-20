# Sistema de Gerenciamento de Credenciais (Senhas)

## 📋 Descrição

O sistema de gerenciamento de credenciais permite que você armazene, organize e acesse senhas e credenciais de diferentes tipos de serviços de forma segura. Cada credencial é vinculada a uma empresa e protegida por criptografia.

## 🔒 Segurança

- **Criptografia**: Todas as senhas e credenciais confidenciais são criptografadas com a chave `APP_KEY` do Laravel
- **Autenticação**: Apenas usuários autenticados podem acessar as credenciais
- **Autorização**: Baseada em policies - apenas membros da empresa podem visualizar suas credenciais
- **Verificação de Senha**: Para visualizar/copiar uma credencial, o usuário deve digitar sua senha
- **Auditoria**: Sistema rastreia quem criou/editou cada credencial e quando foi usada pela última vez

## 📊 Tipos de Credenciais Suportados

### 1. **Simples** (URL + Login + Senha)
Para plataformas web, emails, redes sociais, etc.
- URL da plataforma
- Login/Email
- Senha

**Exemplo**: Gmail, Instagram, Dropbox

### 2. **FTPS** (Host + Porta + Login + Senha)
Para servidores FTP com ou sem SSL
- Host do servidor
- Porta (padrão: 21)
- Login/Usuário
- Senha

### 3. **SSH** (Host + Porta + Login + Senha)
Para acesso via SSH a servidores
- Host do servidor
- Porta (padrão: 22)
- Login/Usuário
- Senha

### 4. **SMTP** (Host + Porta + Login + Senha)
Para configuração de envio de emails
- Host do servidor SMTP
- Porta (padrão: 587)
- Login/Email
- Senha

### 5. **API** (API Key + Secret + Base URL)
Para integrações de API
- Chave da API (api_key)
- Secret da API (api_secret)
- URL base da API
- Campos opcionais no JSON: versão, ambiente, etc.

### 6. **Banco de Dados** (Host + Porta + Usuário + Senha)
Para acesso a bancos de dados
- Host do servidor
- Porta (padrão: 3306)
- Usuário/Login
- Senha

### 7. **Customizado**
Para tipos de credenciais não previstos

---

## 📝 Campos Comuns

Todos os tipos têm os seguintes campos:

| Campo | Tipo | Obrigatório | Descrição |
|-------|------|-------------|-----------|
| Nome | Texto | Sim | Nome descritivo para identificar a credencial |
| Tipo | Select | Sim | Tipo de credencial (listado acima) |
| Descrição | Textarea | Não | Observação opcional sobre a credencial |
| Host | Texto | Depende do tipo | URL ou host do servidor |
| Porta | Número | Depende do tipo | Porta de acesso |
| Login | Texto | Depende do tipo | Usuário/Email para acesso |
| Senha | Texto | Depende do tipo | Senha (criptografada) |
| Credenciais | JSON | Se tipo=API | Dados específicos de API |

---

## 🎯 Como Usar

### Acessar o Gerenciador de Credenciais

1. No painel da empresa, clique em **"Senhas"** no menu lateral
2. Você verá a listagem de todas as credenciais da empresa

### Criar Uma Nova Credencial

1. Clique no botão **"+ Adicionar"**
2. Preencha o nome e descrição (opcional)
3. Selecione o tipo de credencial
4. Preencha os campos obrigatórios conforme o tipo
5. Clique em **"Criar Credencial"**

### Visualizar Uma Credencial

1. Clique no ícone de olho (👁️) na linha da credencial
2. Digite sua senha para confirmar sua identidade
3. Veja os dados da credencial (host, login, senha, etc.)
4. Use o botão de copiar (📋) para copiar cada campo

**Nota**: A senha é mostrada com asteriscos (*) por padrão. Clique no ícone de olho próximo ao campo para revelar.

### Editar Uma Credencial

1. Clique no ícone de editar (✎) na linha da credencial
2. Altere os dados desejados
3. **Campos de senha**: Deixe em branco para manter a senha atual
4. Clique em **"Salvar Alterações"**

### Ativar/Desativar Uma Credencial

1. Clique no ícone de toggle (◐/◑) na linha da credencial
2. A credencial mudará seu status sem ser deletada

### Deletar Uma Credencial

1. Clique no ícone de lixeira (🗑️) na linha da credencial
2. Confirme a exclusão (não pode ser desfeita)

---

## 🔐 Boas Práticas de Segurança

1. **Use senhas fortes**: Utilize senhas complexas com letras, números e caracteres especiais
2. **Atualize regularmente**: Altere senhas conforme a política de segurança da empresa
3. **Compartilhe com cuidado**: Compartilhe credenciais apenas com quem realmente precisa
4. **Revise o acesso**: Verifique periodicamente quem tem acesso às credenciais
5. **Monitore o uso**: Verifique o campo "Último uso" para detectar atividades suspeitas
6. **Senhas diferentes**: Não reutilize a mesma senha em múltiplos serviços

---

## 📋 Estrutura de Dados

### Tabela: `company_keys`

```sql
CREATE TABLE company_keys (
    id BIGINT UNSIGNED PRIMARY KEY,
    company_id BIGINT UNSIGNED NOT NULL,
    name VARCHAR(255),
    type ENUM('simple', 'ftps', 'ssh', 'smtp', 'api', 'database', 'custom'),
    description TEXT,
    host VARCHAR(255),
    port INT,
    login VARCHAR(255),
    password VARCHAR(255) -- Criptografado
    credentials JSON -- Criptografado
    is_active BOOLEAN,
    last_used_at TIMESTAMP,
    created_by BIGINT UNSIGNED,
    updated_by BIGINT UNSIGNED,
    created_at TIMESTAMP,
    updated_at TIMESTAMP
);
```

---

## 🔄 Fluxo de Criptografia

```
Entrada (Usuário digitando)
    ↓
Validação do Formula
    ↓
Criptografia (Eloquent Cast)
    ↓
Armazenamento no Banco
    ↓
---
    ↓
Leitura do Banco
    ↓
Descriptografia (Eloquent Cast)
    ↓
Verificação de Senha do Usuário
    ↓
Visualização (Componente mostra com asteriscos)
    ↓
Cópia (Navigator.clipboard)
```

---

## 🛠️ Endpoints da API

### Listagem
```
GET /admin/companies/{company}/keys
```

### Criar
```
POST /admin/companies/{company}/keys
Content-Type: application/json
```

### Visualizar (com proteção)
```
GET /admin/companies/{company}/keys/{key}
```

### Verificar Senha e Revelar
```
POST /admin/companies/{company}/keys/{key}/verify
Content-Type: application/json
Body: { password: "user_password" }
Response: { host, port, login, password, credentials }
```

### Editar
```
PATCH /admin/companies/{company}/keys/{key}
Content-Type: application/json
```

### Deletar
```
DELETE /admin/companies/{company}/keys/{key}
```

### Ativar/Desativar
```
POST /admin/companies/{company}/keys/{key}/toggle
```

---

## 📖 Exemplos de Uso

### Exemplo 1: Credencial Simples (Gmail)
```json
{
    "name": "Gmail Corporativo",
    "type": "simple",
    "description": "Conta de email do administrativo",
    "host": "https://mail.google.com",
    "login": "empresa@gmail.com",
    "password": "SenhaForte123!@#"
}
```

### Exemplo 2: Credencial FTPS
```json
{
    "name": "FTP Servidor Web",
    "type": "ftps",
    "description": "Acesso ao servidor de hospedagem",
    "host": "ftp.exemplo.com",
    "port": 21,
    "login": "usuario_ftp",
    "password": "SenhaFTP123!@#"
}
```

### Exemplo 3: Credencial API
```json
{
    "name": "PaymentGateway API",
    "type": "api",
    "description": "Credenciais de API para pagamentos",
    "credentials": {
        "api_key": "sk_live_abc123xyz",
        "api_secret": "secret_xyz789abc",
        "base_url": "https://api.payment.com/v1"
    }
}
```

---

## ❓ FAQ

**P: O que acontece se esquecer a senha de uma credencial?**
R: As senhas são criptografadas e não podem ser recuperadas. Será necessário editar a credencial e inserir uma nova senha.

**P: Quem pode ver as credenciais?**
R: Apenas membros da empresa com acesso ao sistema podem visualizar as credenciais da empresa.

**P: As credenciais são sincronizadas com outros dispositivos?**
R: As credenciais são armazenadas no banco de dados central, então estarão disponíveis em qualquer dispositivo onde você faça login.

**P: Posso exportar as credenciais?**
R: Não há funcionalidade de exportação automática. Você precisará copiar manualmente cada credencial.

**P: Com que frequência devo atualizar as senhas?**
R: Recomenda-se atualizar senhas a cada 90 dias ou conforme a política de segurança da sua organização.

---

## 🐛 Troubleshooting

**Problema**: Mensagem "A senha fornecida está incorreta"
**Solução**: Verifique se digitou sua senha de login corretamente (sensível a maiúsculas/minúsculas)

**Problema**: Não consigo editar uma credencial
**Solução**: Verifique suas permissões na empresa (precisa ser admin ou gerente)

**Problema**: Campo de senha vazio após criar
**Solução**: A senha é armazenada criptografada e não é exibida em texto claro por segurança

---

## 📞 Suporte

Para problemas ou sugestões, entre em contato com o administrador do sistema.
