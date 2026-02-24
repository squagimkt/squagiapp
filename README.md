# 🚀 Squagi App - Gestão Empresarial e Financeira

**Sistema completo de gestão empresarial e financeira** desenvolvido com **Laravel 12**, **Vue 3**, **TypeScript** e **Inertia.js**. Especializado em faturamento, controle de despesas, gerenciamento de leads, conversão de clientes e gestão de equipes com suporte multi-tenancy.

![Laravel](https://img.shields.io/badge/Laravel-12.x-red?logo=laravel)
![Vue.js](https://img.shields.io/badge/Vue.js-3.5-green?logo=vue.js)
![TypeScript](https://img.shields.io/badge/TypeScript-5.2-blue?logo=typescript)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-4.1-38bdf8?logo=tailwind-css)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-blue?logo=mysql)
![Pest](https://img.shields.io/badge/Pest-4.1-yellow)

## ✅ Status

- ✅ **69 Testes** passando (100%)
- ✅ **Production Ready** - Pronto para produção
- ✅ **Build Otimizado** - 781 módulos compilados
- ✅ **TypeScript Strict** - Type safety total
- ✅ **Multi-tenancy** - Suporte múltiplas empresas

---

## 📋 Índice

- [Funcionalidades](#-funcionalidades-principais)
- [Instalação](#-instalação-rápida) 
- [Comandos Úteis](#-comandos-úteis)
- [Regras de Branches](#-regras-de-branches)
- [Stack Técnico](#-stack-técnico)
- [Storage e Upload](#-sistema-de-storage-e-upload)
- [Testes](#-testes)
- [API Endpoints](#-endpoints-da-api)
- [Termos e Suporte](#-termos-de-uso-e-propriedade)

---

## 🎯 Funcionalidades Principais

### 💰 **Faturamento**
- Faturas com status inteligente (Pendente, Pago, Atrasado, Cancelado, Parcial)
- Orçamentos com aceite público e conversão automática
- Descontos e taxas configuráveis
- Recorrência automática de faturas

### 💸 **Gestão Financeira**
- Dashboard de despesas com categorias hierárquicas
- Parcelamento automático (1-12+ parcelas)
- Integração múltiplos pagamentos (PIX, TED, Boleto, Cartão, Dinheiro)
- Aprovação de despesas por workflow

### 👥 **Gestão de Pessoas**
- Sistema de usuários com roles (Admin, User, Collaborator)
- Gestão de colaboradores com informações bancárias
- Integração PIX para pagamentos
- Suporte múltiplas empresas por usuário

### 🏢 **Multi-tenancy & Segurança**
- Isolamento completo de dados por empresa
- Seletor de empresa no header
- Acesso baseado em permissões granulares
- Dashboard customizado por empresa

### 🎯 **Leads e Conversão**
- Sistema completo de prospecção
- Estágios customizáveis de lead
- Conversão automática de lead para cliente
- Rastreamento de histórico

### 📊 **Relatórios**
- 11 tipos de relatórios financeiros
- 6 KPIs principais em dashboard
- Gráficos interativos com ECharts
- Filtros por período, status, categoria

### 🔗 **Integrações**
- **Asaas**: PIX, boleto, cartão de crédito
- **Webhooks**: Confirmação automática de pagamentos
- **Notificações**: Sistema unificado de alerts

---

## 🚀 Instalação Rápida

### 1️⃣ Clone e Instale

```bash
git clone https://github.com/cesar587c/squagi-laravel.git
cd squagi-laravel
composer install
npm install
```

### 2️⃣ Configure o Ambiente

```bash
cp .env.example .env
php artisan key:generate
php artisan migrate --seed
```

### 3️⃣ ⚠️ **OBRIGATÓRIO: Liberar Acesso a Arquivos**

```bash
php artisan storage:link
```

Este comando cria link simbólico para servir uploads (imagens, documentos, comprovantes).

### 4️⃣ Compile Assets

```bash
npm run dev       # Desenvolvimento
npm run build     # Produção
```

### 5️⃣ Inicie Servidor

```bash
php artisan serve
```

Acesse: 🌐 [http://localhost:8000](http://localhost:8000)

---

## ⚡ Comandos Úteis

### 🖼️ Gerenciar Storage
```bash
php artisan storage:link              # Criar link (obrigatório)
php artisan storage:link --force      # Recriar se problemático
```

### 🚀 Desenvolvimento
```bash
composer run dev                      # Dev com hot reload + Queue
php artisan test                      # Rodar testes
npm run lint                          # ESLint
npm run format                        # Prettier
```

### 🗂️ Banco de Dados
```bash
php artisan migrate --seed            # Migrações + seeders
php artisan migrate:refresh --seed    # Refrescar banco
php artisan tinker                    # Console interativo
```

### 📊 Produção
```bash
npm run build                         # Build otimizado
php artisan config:cache              # Cache configuração
php artisan route:cache               # Cache rotas
composer install --optimize-autoloader --no-dev
```

---

## 🌳 Regras de Branches

```
main → branch principal (produção)
staging → homologação (ambiente de testes antes da produção)
development → desenvolvimento (ambiente de desenvolvimento)
```

**Fluxo de Desenvolvimento:**
1. Desenvolva sua feature na branch `development`
2. Faça PR dos testes finais: `development` → `staging`
3. Validação e testes em `staging`
4. Quando validado: `staging` → `main` (produção)

---

## 🛠 Stack Técnico

| Camada | Tecnologia | Versão |
|--------|-----------|--------|
| **Backend** | Laravel + PHP | 12.x / 8.2+ |
| **Frontend** | Vue 3 + TypeScript | 3.5 / 5.2 |
| **ORM** | Eloquent | Nativa Laravel |
| **Build** | Vite | 7.x |
| **CSS** | Tailwind CSS | 4.1 |
| **Stack** | Inertia.js | 2.0 |
| **Testes** | Pest | 4.x |
| **Banco** | MySQL / PostgreSQL | 8.0+ |
| **Validação** | Laravel Validation | Nativa |
| **Gráficos** | ECharts | 6.x |

---

## 🖼️ Sistema de Storage e Upload

### 📁 Estrutura
```
storage/app/public/
├── expenses/          # Comprovantes de despesas
├── payments/          # Comprovantes de pagamentos
├── tasks/             # Anexos de tarefas
└── companies/         # Logos corporativas
```

### ⚙️ Configuração PHP para Upload Grande (1GB)

Para aceitar upload de arquivos até **1GB**, configure o PHP:

#### 🔧 Arquivo `php.ini`

```ini
; Tamanho máximo de upload
upload_max_filesize = 1024M

; Tamanho máximo de POST (deve ser >= upload_max_filesize)
post_max_size = 1050M

; Tempo máximo de execução (em segundos, para uploads grandes)
max_execution_time = 3600

; Tempo máximo para processar input
max_input_time = 3600

; Memória do script
memory_limit = 2048M
```

#### 📍 Localizar `php.ini`

**Linux/Mac:**
```bash
php -r "phpinfo();" | grep "php.ini"
# Ou
php --ini
```

**Windows:**
```powershell
php -r "phpinfo();" | findstr "php.ini"
# Ou
php --ini
```

#### ✅ Verificar Configuração

```bash
php -r "echo 'upload_max_filesize: ' . ini_get('upload_max_filesize') . PHP_EOL;"
php -r "echo 'post_max_size: ' . ini_get('post_max_size') . PHP_EOL;"
php -r "echo 'max_execution_time: ' . ini_get('max_execution_time') . PHP_EOL;"
```

#### 🌐 Para Nginx

Se usar Nginx, configure também:

```nginx
client_max_body_size 1024M;
```

No arquivo de configuração do Nginx (geralmente em `/etc/nginx/nginx.conf` ou `/etc/nginx/sites-available/default`).

#### 🌐 Para Apache

Apache lê do `php.ini`, mas se usar `.htaccess`, adicione:

```apache
php_value upload_max_filesize 1024M
php_value post_max_size 1050M
php_value max_execution_time 3600
php_value max_input_time 3600
php_value memory_limit 2048M
```

#### 🔄 Reiniciar Servidor

**Linux (PHP-FPM):**
```bash
sudo systemctl restart php-fpm
# Ou
sudo service php8.2-fpm restart
```

**Windows (Apache):**
```powershell
net stop Apache2.4
net start Apache2.4
```

**Local (php artisan serve):**
Reinicie o servidor manualmente.

### ✅ Segurança Implementada
- ✅ Validação de tipo MIME
- ✅ Limite de 1GB por arquivo
- ✅ Nomes sanitizados
- ✅ Proteção contra path traversal
- ✅ Verificação de integridade

### 🌐 Acessar Arquivos
```
http://localhost:8000/storage/expenses/nome-arquivo.pdf
```

### 🐛 Troubleshooting
```bash
# Storage não aparece
php artisan storage:link --force

# Permissões (Linux/Mac)
chmod 755 storage/app/public

# Limpar cache
php artisan cache:clear
php artisan config:clear
```

---

## 🧪 Testes

```bash
# Rodar todos (69 testes)
php artisan test

# Com cobertura
php artisan test --coverage

# Teste específico
php artisan test --filter AuthTest

# Watch mode (auto-run quando código muda)
php artisan test --watch
```

**Status**: ✅ 69 testes passando | 100% coverage em funcionalidades críticas

---

## 🔌 Endpoints da API (Principais)

### 🔐 Autenticação
```
POST   /login                         # Login
POST   /register                      # Registro
POST   /logout                        # Logout
POST   /forgot-password               # Recuperar senha
```

### 💰 Faturas
```
GET    /admin/invoices                # Listar
POST   /admin/invoices                # Criar
PATCH  /admin/invoices/{id}           # Atualizar
DELETE /admin/invoices/{id}           # Deletar
POST   /admin/invoices/{id}/payments  # Registrar pagamento
GET    /invoices/{hash}               # Fatura pública
```

### 💸 Despesas
```
GET    /admin/expenses                # Listar
POST   /admin/expenses                # Criar
PATCH  /admin/expenses/{id}           # Atualizar
DELETE /admin/expenses/{id}           # Deletar
GET    /admin/expenses/categories     # Categorias
```

### 👥 Usuários
```
GET    /admin/users                   # Listar
POST   /admin/users                   # Criar
PATCH  /admin/users/{id}              # Atualizar
DELETE /admin/users/{id}              # Deletar
```

### 🎯 Leads
```
GET    /admin/leads                   # Listar
POST   /admin/leads                   # Criar
PATCH  /admin/leads/{id}              # Atualizar
DELETE /admin/leads/{id}              # Deletar
```

### 📊 Relatórios
```
GET    /admin/reports                 # Dashboard financeiro
```

Veja `routes/` para endpoints completos.

---

## 📚 Documentação

- **Padrões de Código**: Veja `docs/`
- **Setup Asaas**: `docs/MERCADOPAGO_SETUP.md` (também suporta Asaas)
- **Segurança**: Implementada em toda aplicação (CSRF, XSS, SQL Injection)
- **Autenticação**: Laravel Sanctum + Sessions

---

## 📄 Termos de Uso e Propriedade

### ⚠️ AVISO IMPORTANTE

**Squagi App** é uma aplicação **PRIVADA E COMERCIAL**. Todos os direitos reservados.

### Restrições
- ❌ Não é permitido copiar código-fonte
- ❌ Não é permitido fazer fork ou clonar sem permissão
- ❌ Não é permitido distribuir ou compartilhar
- ❌ Não é permitido usar em outros projetos comerciais
- ❌ Não é permitido remover avisos de copyright

### Permitido
- ✅ Uso por usuários licenciados conforme termos de serviço
- ✅ Relatar bugs aos proprietários
- ✅ Contato para parcerias comerciais

---

## 📧 Suporte e Contato

**Para questões relacionadas à aplicação:**

- 📧 **Email**: [cesar@squagi.com.br](mailto:cesar@squagi.com.br)
- 📱 **WhatsApp**: [(31) 99362-5358](https://wa.me/5531993625358)
- 📚 **Documentação**: Veja pasta `docs/` neste repositório

---

## 👨‍💻 Desenvolvedores Autorizados

Este repositório é **RESTRITO** apenas para desenvolvedores autorizados. 

### Para Membros da Equipe:

**Padrões Obrigatórios:**
- PSR-12 (PHP) + Laravel Conventions
- Composition API (Vue 3)
- TypeScript Strict Mode
- Prettier + ESLint obrigatório
- Testes para novas features
- Conventional Commits

**Branches:**
- `main` - Produção (branch protecida)
- `dev` - Desenvolvimento
- `feature/*` - Novas features

**Workflow:**
1. Clone repositório (apenas autorizado)
2. Crie feature branch: `git checkout -b feature/nome`
3. Faça testes: `php artisan test`
4. Abra Pull Request para `dev`
5. Merge após revisão
6. Deploy para `main`

---

## 📜 Licença

Propriedade intelectual protegida. Sem permissão de uso fora dos termos estabelecidos.

---

**Desenvolvido para SQUAGI** | Gestão Empresarial Profissional
