# 🚀 Squagi App

Sistema completo de gestão empresarial e financeira desenvolvido com **Laravel 12**, **Vue 3**, **TypeScript** e **Inertia.js**, especializado em faturamento, controle de despesas, gerenciamento de leads, conversão de clientes e gestão de equipes com suporte multi-tenancy.

![Laravel](https://img.shields.io/badge/Laravel-12.x-red?logo=laravel)
![Vue.js](https://img.shields.io/badge/Vue.js-3.5-green?logo=vue.js)
![TypeScript](https://img.shields.io/badge/TypeScript-5.2-blue?logo=typescript)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-4.1-38bdf8?logo=tailwind-css)
![Inertia.js](https://img.shields.io/badge/Inertia.js-2.0-blueviolet)
![Pest](https://img.shields.io/badge/Pest-4.1-yellow)

---

## 📋 Índice

- [Características](#-características)
- [Tecnologias](#-tecnologias)
- [Pré-requisitos](#-pré-requisitos)
- [Instalação](#-instalação)
- [Estrutura do Projeto](#-estrutura-do-projeto)
- [Boas Práticas Implementadas](#-boas-práticas-implementadas)
- [Desenvolvimento](#-desenvolvimento)
- [Arquitetura](#-arquitetura)
- [API e Endpoints](#-api-e-endpoints)
- [Testes](#-testes)
- [Deploy](#-deploy)
- [Contribuindo](#-contribuindo)
- [Licença](#-licença)

---

## ✨ Características

### 🔐 **Autenticação e Autorização**
- Sistema completo de login e registro
- Recuperação de senha com notificações personalizadas
- Middleware de proteção por role (Admin/User/Collaborator)
- Gestão de perfis e configurações de usuário

### 👥 **Gestão de Usuários e Colaboradores**
- CRUD completo de usuários e colaboradores
- Paginação, busca e filtros avançados
- Validação de duplicatas (email e telefone)
- Gerenciamento de status (ativo/inativo)
- Sistema de PIX integrado para pagamentos
- Gestão de ganhos de colaboradores

### 🏢 **Gestão de Empresas**
- CRUD completo de empresas
- Vinculação de usuários a empresas (multi-company)
- Controle de roles por empresa (Owner/Member)
- Dashboard customizado por empresa
- Gestão de equipes por empresa

### 💰 **Sistema de Faturamento Completo**
- **Faturas (Invoices)**: Criação, edição e gestão de faturas com status inteligente
  - Dashboard de faturas com filtros avançados (status, tipo, período)
  - Estatísticas em tempo real (total, pendentes, pagas, atrasadas)
  - Visualização de valores (total, pendente, pago)
  - Paginação com seleção de itens por página
  - Menu de ações para cada fatura (Ver, Editar, Pagamento, Deletar)
  - Suporte a operações em lote
- **Orçamentos (Estimates)**: Sistema de orçamentos com data de expiração
- **Itens e Categorias**: Gestão de itens de serviço e categorias
- **Taxas Configuráveis**: Sistema flexível de taxas (percentual/fixo)
- **Recorrência Inteligente**: Faturas recorrentes com lógica de assinatura
- **Desconto Avançado**: Sistema de descontos com recuperação automática
- **Pagamentos Públicos**: Interface pública para pagamento de faturas
- **Cálculo Automático**: Subtotal, impostos e totais calculados automaticamente

### � **Gestão Financeira Avançada**
- **Controle de Despesas**: Sistema completo com categorias hierárquicas
- **Categorias com Subcategorias**: Estrutura hierárquica auto-referenciada
- **Parcelamento**: Suporte a despesas parceladas
- **Recorrência**: Despesas recorrentes automáticas
- **Sistema de Pagamentos**: Múltiplos métodos (PIX, TED, boleto, cartão, dinheiro)
- **Anexos**: Upload de comprovantes e documentos
- **Aprovação de Pagamentos**: Workflow de aprovação com usuário aprovador
- **Estatísticas em Tempo Real**: Dashboards com métricas financeiras
- **Filtros Avançados**: Por data, status, tipo, categoria, etc.

### 🎯 **Gestão de Tarefas e Projetos**
- Sistema de tarefas vinculadas a empresas
- Vinculação de colaboradores às tarefas
- Integração com despesas e pagamentos
- Status de progresso das tarefas

### 🎫 **Sistema de Cupons**
- Criação e gestão de cupons de desconto
- Controle de uso global e por empresa
- Validação de período de validade
- Tipos: percentual e valor fixo

### 🎨 Interface Moderna
- Design responsivo com Tailwind CSS 4
- Componentes reutilizáveis
- Toast notifications elegantes
- Sidebar navegável com estados ativos
- Data tables com paginação
- Modais de confirmação personalizados
- Drag-and-drop para itens de fatura
- Layout padronizado entre telas
- **Filtros inteligentes em tempo real** (Novo)
- **Filtro de tipo de cliente (Lead/Empresa)** (Novo)
- **Exibição inteligente de nome do cliente** (Novo)

### 📊 **Relatórios e Estatísticas**
- Estatísticas em tempo real para despesas e faturas
- Filtros por período personalizado
- Métricas de valor total, pendente e pago
- Indicadores visuais de status
- Dashboards por empresa e colaborador
- **Filtros sincronizados entre módulos** (Novo)

### 🔒 **Segurança e Validação**
- Autorização granular por recurso (Policies)
- Validação completa de dados (Form Requests)
- Proteção contra duplicatas
- Validação de CVEs em dependências
- Sanitização de inputs

### 💻 **Funcionalidades Técnicas**
- Configurações de PIX com validação por tipo
- Gestão de senha com geração automática
- Sistema de notificações unificado
- Upload de arquivos com validação
- Formatação automática de moeda brasileira
- Máscaras de telefone e documentos
- API tipada com Laravel Wayfinder

---

## ✨ Atualizações Recentes (Dezembro 2025)

### 🔄 **Refatoração de Campos de Contato**
- **Removido**: Coluna `whatsapp` do sistema completamente
- **Implementado**: Campo `phone` unificado como padrão em Leads
- **Benefício**: Simplifica gestão de contatos e evita dados redundantes
- **Escopo**: 
  - Migration removendo coluna do banco
  - Lead Model atualizado
  - LeadFactory ajustada
  - Todos os Controllers removem validação de whatsapp
  - Todos os Vue components removem campos whatsapp

### 🎯 **Exibição Inteligente de Nome do Cliente**
- **Novo**: Função `getClientName()` implementada globalmente
- **Lógica**: 
  - Prioriza nome da empresa se existir
  - Retorna nome do lead (first_name + last_name) como fallback
  - Usa 'SQUAGI' como padrão se nenhum dado disponível
- **Aplicações**:
  - ✅ Página de listagem de Faturas Admin (`/admin/invoices`)
  - ✅ Página pública de pagamento de Fatura (`/invoices/{hash}`)
  - ✅ Página pública de aceite de Orçamento (`/estimates/{hash}`)
- **Benefício**: Usuários veem sempre o cliente correto (empresa ou lead) em qualquer contexto

### 🔍 **Filtros por Tipo de Cliente**
- **Novo**: Filtro `client_type` adicionado em Faturas e Orçamentos
- **Opções**:
  - "Todos os clientes" - Sem filtro (padrão)
  - "Apenas Lead" - Apenas registros vinculados a leads (sem empresa)
  - "Apenas Empresa" - Apenas registros vinculados a empresas
- **Localização**:
  - ✅ `/admin/invoices` - Listagem de Faturas
  - ✅ `/admin/estimates` - Listagem de Orçamentos
- **Técnico**:
  - Filtro aplicado tanto na paginação quanto nas estatísticas
  - Validação server-side com valores permitidos
  - UI com dropdown responsivo
  - Sincronizado com outros filtros (status, período, busca)

### 🔗 **Relacionamentos de Dados**
- **Otimização**: Eager loading implementado para `lead` em controladores públicos
- **Resultado**: Eliminação de N+1 queries nas páginas de pagamento
- **Performance**: Melhor tempo de resposta em listagens

### 📦 **Build e Deploy**
- ✅ Build Vite: 781 módulos transformados com sucesso
- ✅ Sem erros ou warnings na compilação
- ✅ Todos os 8 commits foram executados e pusheados para GitHub
- ✅ Branch `principal` atualizada com todas as mudanças

---

## 🛠 Tecnologias

### Backend
- **Laravel 12** - Framework PHP moderno
- **PHP 8.2+** - Versão atual do PHP
- **MySQL** - Banco de dados relacional
- **Inertia.js 2.0** - Stack moderno sem API REST
- **Laravel Wayfinder** - Geração automática de rotas tipadas

### Frontend
- **Vue 3.5** - Framework JavaScript progressivo
- **TypeScript 5.2** - Tipagem estática
- **Composition API** - Padrão moderno do Vue
- **Tailwind CSS 4.1** - Framework CSS utility-first
- **Vite 7** - Build tool ultra-rápido
- **Vue Toastification** - Notificações elegantes
- **ECharts 6** - Gráficos e dashboards
- **VueUse** - Biblioteca de composables utilitários

### Ferramentas de Desenvolvimento
- **ESLint 9** - Linting JavaScript/TypeScript
- **Prettier 3** - Formatação de código
- **TypeScript ESLint 8** - Lint para TypeScript
- **Vue TSC 2** - Type checking para Vue
- **Pest 4** - Framework de testes moderno
- **Laravel Pint** - Formatação de código PHP

---

## 📦 Pré-requisitos

Certifique-se de ter instalado:

- **PHP >= 8.2** (recomendado 8.4)
- **Composer** >= 2.0
- **Node.js** >= 18.x
- **NPM** ou **Yarn**
- **MySQL** >= 8.0 ou **PostgreSQL**

---

## 🚀 Instalação

### 1. Clone o repositório

```bash
git clone https://github.com/cesar587c/squagi-laravel.git
cd squagi-laravel
```

### 2. Instale as dependências do PHP

```bash
composer install
```

### 3. Instale as dependências do Node.js

```bash
npm install
```

### 4. Configure o ambiente

```bash
cp .env.example .env
php artisan key:generate
```

Configure as variáveis de ambiente no arquivo `.env`:

```env
APP_NAME="Squagi App"
APP_ENV=local
APP_DEBUG=true
APP_URL=http://localhost:8000

DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=squagi_db
DB_USERNAME=root
DB_PASSWORD=

MAIL_MAILER=smtp
MAIL_HOST=smtp.mailtrap.io
MAIL_PORT=2525
MAIL_USERNAME=your_username
MAIL_PASSWORD=your_password
MAIL_ENCRYPTION=tls
MAIL_FROM_ADDRESS=noreply@squagi.com
MAIL_FROM_NAME="${APP_NAME}"
```

### 5. Execute as migrações e seeders

```bash
php artisan migrate --seed
```

### 6. Configure o storage para uploads

```bash
php artisan storage:link
```

### 7. Compile os assets

**Desenvolvimento:**
```bash
npm run dev
```

**Produção:**
```bash
npm run build
```

### 8. Inicie o servidor

```bash
php artisan serve
```

Acesse: [http://localhost:8000](http://localhost:8000)

### 9. Comandos adicionais úteis

**Desenvolvimento com concorrência:**
```bash
composer run dev
```

**Testes:**
```bash
composer run test
# ou
php artisan test
```

**Linting e formatação:**
```bash
npm run lint      # ESLint
npm run format    # Prettier
```

---

## 🆕 Funcionalidades Principais (Resumo Técnico)

### 💰 **Sistema de Faturamento**
- **Faturas**: CRUD completo com status inteligente (Pendente/Pago/Cancelado)
  - **Dashboard de Faturas Avançado**
    - Página empresarial com filtros avançados em tempo real
    - **Novo**: Filtro de tipo de cliente (Todos/Apenas Lead/Apenas Empresa)
    - Busca por número de fatura, cliente, empresa ou descrição
    - Filtros por status (Pendente, Pago, Cancelado, Parcial, Atrasado)
    - Filtros por tipo de fatura (Avulso, Recorrente)
    - Seletor de período com DateRangePicker
    - Seletor de quantidade de itens por página (5-100 itens)
    - Estatísticas em 7 cards com responsividade adaptativa:
      - Total de faturas | Pendentes | Pagas | Atrasadas
      - Valor total | Valor pendente | Valor pago
    - Tabela com múltiplas colunas: ID, Data, Vencimento, Status, Tipo, Total, Ações
    - **Novo**: Nome do cliente exibido inteligentemente (empresa → lead)
    - Menu de contexto com 4 ações: Ver, Editar, Pagamento, Deletar
    - Paginação inteligente com seleção de página
    - Layout responsivo para mobile/tablet/desktop
    - Prevenção automática de acesso a páginas inexistentes
    
  - **Orçamentos**: Gestão de orçamentos com aceite e expiração
    - **Novo**: Filtro de tipo de cliente (Todos/Apenas Lead/Apenas Empresa)
    - Status automático: Pendente → Aceito → Expirado
    - Página pública com link hash para aceite
    - **Novo**: Exibição correta do nome do cliente no aceite
    - Data de expiração com validação automática
    
  - **Itens**: Biblioteca de itens de serviço com categorias
  - **Recorrência**: Faturas recorrentes com lógica de assinatura
  - **Desconto**: Sistema avançado com recuperação automática
  - **Taxas**: Configuração flexível (percentual/fixo) com cálculo automático
  - **Pagamentos Públicos**: Interface para clientes pagarem faturas via hash
    - **Novo**: Nome do cliente corretamente identificado na página de pagamento

### 💸 **Gestão Financeira**
- **Despesas**: Sistema completo com categorias hierárquicas
  - Criação, edição e exclusão de despesas
  - Categorias com subcategorias (auto-referenciadas)
  - Parcelamento automático de despesas
  - Múltiplos métodos de pagamento
  - Upload de comprovantes
  - Workflow de aprovação com usuário aprovador
  
- **Pagamentos**: Múltiplos métodos com aprovação e comprovantes
  - PIX, TED, Boleto, Cartão de Crédito, Dinheiro
  - Rastreamento de status
  - Integração com Asaas (gateway de pagamento)
  
- **Recorrência**: Despesas recorrentes configuráveis
  - Mensal, trimestral, semestral, anual
  - Criação automática de parcelas
  
- **Estatísticas**: Dashboards em tempo real com filtros avançados
  - Valores por período
  - Totalizadores de gasto por categoria
  - Gráficos de tendências
  
- **Colaboradores**: Gestão de ganhos e vínculos com despesas
  - Rastreamento de pagamentos a colaboradores
  - Vinculação com despesas específicas

### 👥 **Gestão de Leads e Conversão**
- **Leads**: Sistema completo de prospecção de clientes
  - Criação e gestão de leads com formulário estruturado
  - **Novo**: Campo telefone unificado (whatsapp removido)
  - Estágios de lead customizáveis (Novo, Prospecção, Qualificado, etc)
  - Origem de lead customizável (Site, Indicação, Rede Social, etc)
  - Conversão de lead para cliente (empresa)
  - Histórico de interações
  
- **Estágios**: Pipeline visual de leads
- **Origem**: Rastreamento de fonte de leads
- **Conversão**: Transformar lead em cliente/empresa

### 🏢 **Gestão Empresarial**
- **Multi-tenancy**: Múltiplas empresas por usuário
  - Isolamento completo de dados por empresa
  - Dashboard por empresa
  - Configurações por empresa
  
- **Equipes**: Gestão de membros com roles
  - Owner - Acesso total à empresa
  - Member - Acesso restrito
  - Convites para novos membros
  
- **Tarefas**: Sistema de tarefas vinculadas a projetos
  - Assignação de tarefas
  - Status de progresso
  - Integração com despesas e pagamentos
  
- **PIX**: Configuração de chaves PIX por usuário/empresa
  - Validação por tipo (CPF, CNPJ, E-mail, Telefone, Aleatória)
  - Integração com gateway de pagamentos

### 🔧 **Sistema de Configurações**
- **Categorias**: Hierárquicas para despesas e itens
  - Estrutura de árvore (pai → filhos)
  - Reutilização em múltiplos contextos
  
- **Cupons**: Sistema de descontos com controle de uso
  - Tipos: Percentual ou Valor fixo
  - Controle de uso global e por empresa
  - Validação de período de validade
  - Limite de uso por cupom
  
- **Taxas**: Configuração global de impostos
  - Tipos: Percentual ou Valor fixo
  - Aplicável a faturas específicas
  - Cálculo automático em totalizadores
  
- **Usuários**: Gestão completa com roles e permissões
  - Admin - Acesso total
  - User - Acesso ao dashboard
  - Collaborator - Acesso limitado (colaborador)
  - Status ativo/inativo

### 📊 **Relatórios e Analytics**
- Estatísticas financeiras em tempo real
- Filtros por período, status, categoria, tipo de cliente
- Métricas de despesas e receitas
- Indicadores visuais de performance
- Dashboards personalizados por empresa
- Exportação de dados

### 🎨 **UX/UI Modernas**
- Interface dark/neutral consistente
- Responsivo (mobile-first)
- **Novo**: Filtros sincronizados entre módulos
- **Novo**: Dropdowns inteligentes para tipo de cliente
- Notificações toast elegantes
- Modais de confirmação personalizados
- Drag-and-drop para itens
- Máscaras automáticas (telefone, moeda, CPF/CNPJ)
- Validação em tempo real
- **Novo**: Exibição correta de nomes de clientes em todos os contextos

### 🔒 **Segurança e Qualidade**
- Autorização granular (Laravel Policies)
- Validação dupla (client + server)
- Form Requests tipados
- Testes automatizados (Pest)
- TypeScript em 100% do frontend
- Composables reutilizáveis
- **Novo**: Validação de client_type em todos os endpoints

---

## 📂 Estrutura do Projeto

```
squagi-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                      # Controllers da área administrativa
│   │   │   │   ├── CompanyController.php   # Gestão de empresas
│   │   │   │   ├── UserController.php      # Gestão de usuários
│   │   │   │   ├── ExpenseController.php   # Gestão de despesas
│   │   │   │   ├── InvoiceController.php   # Sistema de faturamento
│   │   │   │   ├── EstimateController.php  # Sistema de orçamentos
│   │   │   │   ├── TaxaController.php      # Gestão de taxas
│   │   │   │   ├── CouponController.php    # Sistema de cupons
│   │   │   │   └── CollaboratorController.php # Gestão de colaboradores
│   │   │   ├── Public/
│   │   │   │   └── InvoiceController.php   # Pagamento público de faturas
│   │   │   ├── AuthController.php
│   │   │   ├── DashboardController.php
│   │   │   └── PixSettingsController.php
│   │   ├── Middleware/
│   │   │   ├── AdminMiddleware.php         # Proteção de rotas admin
│   │   │   └── HandleInertiaRequests.php
│   │   ├── Requests/                       # Form Requests (validações)
│   │   │   └── Admin/
│   │   │       ├── StoreUserRequest.php
│   │   │       ├── StoreExpenseRequest.php
│   │   │       └── StoreInvoiceRequest.php
│   │   ├── Resources/                      # API Resources
│   │   │   ├── UserResource.php
│   │   │   ├── ExpenseResource.php
│   │   │   └── InvoiceResource.php
│   │   └── Policies/                       # Autorização
│   │       └── ExpensePolicy.php
│   ├── Models/
│   │   ├── User.php                        # Usuários e colaboradores
│   │   ├── Company.php                     # Empresas
│   │   ├── Expense.php                     # Despesas
│   │   ├── ExpenseCategory.php             # Categorias de despesas
│   │   ├── ExpensePayment.php              # Pagamentos de despesas
│   │   ├── Invoice.php                     # Faturas
│   │   ├── InvoiceItem.php                 # Itens de fatura
│   │   ├── InvoicePayment.php              # Pagamentos de faturas
│   │   ├── Estimate.php                    # Orçamentos
│   │   ├── Task.php                        # Tarefas
│   │   ├── Taxa.php                        # Taxas
│   │   ├── Item.php                        # Itens de serviço
│   │   ├── GroupInvoice.php                # Categorias de itens
│   │   ├── Coupon.php                      # Cupons
│   │   └── ColabPayment.php                # Pagamentos de colaboradores
│   ├── Services/                           # Lógica de negócio
│   │   ├── InvoiceService.php              # Serviços de faturamento
│   │   ├── ExpenseRecurrenceService.php    # Recorrência de despesas
│   │   └── PasswordResetService.php
│   └── Notifications/
│       └── ResetPasswordNotification.php
├── resources/
│   ├── css/
│   │   ├── app.css
│   │   └── sidebar-nav.css
│   └── js/
│       ├── app.ts                          # Entry point
│       ├── ssr.ts                          # Server-side rendering
│       ├── composables/                    # 🆕 Composables reutilizáveis
│       │   ├── index.ts
│       │   ├── useAuth.ts                  # Gestão de autenticação
│       │   ├── useForm.ts                  # Forms com validação
│       │   ├── usePagination.ts            # Paginação de dados
│       │   └── useToast.ts                 # Notificações toast
│       ├── components/                     # Componentes Vue reutilizáveis
│       │   ├── AdminDataTable.vue
│       │   ├── CompaniesDataTable.vue
│       │   ├── DateRangePicker.vue
│       │   ├── Sidebar.vue
│       │   └── sidebar/
│       │       ├── sidebar-admin.vue
│       │       └── sidebar-colab.vue
│       ├── layouts/
│       │   └── AppLayout.vue               # Layout principal
│       ├── lib/                            # Utilitários
│       │   ├── phone.ts                    # Formatação de telefone
│       │   └── utils.ts
│       ├── pages/                          # Páginas da aplicação
│       │   ├── auth/
│       │   │   ├── Login.vue
│       │   │   ├── Register.vue
│       │   │   ├── ForgotPassword.vue
│       │   │   └── ResetPassword.vue
│       │   ├── admin/
│       │   │   ├── users/                  # Gestão de usuários
│       │   │   ├── company/                # Gestão de empresas
│       │   │   ├── expenses/               # Sistema de despesas
│       │   │   ├── invoices/               # Sistema de faturamento
│       │   │   ├── estimates/              # Sistema de orçamentos
│       │   │   ├── collaborators/          # Gestão de colaboradores
│       │   │   ├── reports/                # Relatórios
│       │   │   └── settings/               # Configurações
│       │   │       ├── taxa/               # Gestão de taxas
│       │   │       ├── items/              # Itens de serviço
│       │   │       └── coupons/            # Sistema de cupons
│       │   ├── public/
│       │   │   └── InvoicePay.vue          # Pagamento público de faturas
│       │   ├── settings/                   # Configurações do usuário
│       │   │   ├── profile.vue
│       │   │   ├── password.vue
│       │   │   └── pix.vue
│       │   └── Dashboard.vue
│       ├── routes/                         # 🆕 Rotas tipadas (Wayfinder)
│       │   ├── admin/
│       │   ├── public/
│       │   └── settings/
│       ├── actions/                        # 🆕 Actions tipadas
│       │   └── App/Http/Controllers/
│       └── types/                          # 🆕 Definições TypeScript
│           ├── index.d.ts                  # Tipos principais
│           └── globals.d.ts
├── routes/
│   ├── web.php                             # Rotas da aplicação
│   └── public_invoices.php                 # Rotas públicas de faturas
├── database/
│   ├── migrations/                         # Migrações do banco
│   │   ├── create_expenses_table.php
│   │   ├── create_invoices_table.php
│   │   ├── create_expense_categories_table.php
│   │   └── create_tasks_table.php
│   └── seeders/                            # Seeders
│       ├── ExpenseCategoriesSeeder.php
│       └── ServiceCategoriesSeeder.php
├── tests/
│   ├── Feature/                            # Testes de feature
│   │   └── Admin/
│   │       └── ExpenseCategoryControllerTest.php
│   └── Unit/                               # Testes unitários
│       ├── ExpenseCategoryTest.php
│       └── UserTest.php
├── docs/
│   ├── COMPOSABLES_GUIDE.md                # Guia dos composables
│   └── PAYMENT_SYSTEM_DOCS.md              # Documentação do sistema de pagamentos
├── .env.example
├── composer.json
├── package.json
├── tsconfig.json
├── tailwind.config.js
├── vite.config.ts
├── CHANGELOG.md
└── README.md
```

---

## 🎯 Boas Práticas Implementadas

### 🔹 **Backend (Laravel)**

#### 1. **Form Requests**
Validações centralizadas e reutilizáveis:

```php
// app/Http/Requests/Admin/StoreUserRequest.php
public function rules(): array
{
    return [
        'first_name' => ['required', 'string', 'max:255'],
        'email' => ['nullable', 'email', 'unique:users'],
        'password' => ['required', 'string', 'min:6'],
    ];
}
```

#### 2. **API Resources**
Transformação consistente de dados:

```php
// app/Http/Resources/UserResource.php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'name' => $this->name,
        'email' => $this->email,
        'companies' => CompanyResource::collection($this->whenLoaded('companies')),
    ];
}
```

#### 3. **Middleware Customizado**
Proteção de rotas por role:

```php
// app/Http/Middleware/AdminMiddleware.php
public function handle(Request $request, Closure $next): Response
{
    if (!auth()->check() || auth()->user()->role !== 'admin') {
        abort(403, 'Acesso negado.');
    }
    return $next($request);
}
```

#### 4. **Eloquent Relationships**
Relacionamentos bem definidos:

```php
// app/Models/User.php
public function companies()
{
    return $this->belongsToMany(Company::class, 'company_users')
                ->withPivot('role', 'status');
}
```

### 🔹 **Frontend (Vue 3 + TypeScript)**

#### 1. **Composition API**
Código mais limpo e reutilizável:

```vue
<script setup lang="ts">
import { ref, computed } from 'vue';
import { useAuth, usePagination } from '@/composables';

const { user, isAdmin } = useAuth();
const searchQuery = ref('');

const filteredItems = computed(() => {
  // lógica de filtro
});
</script>
```

#### 2. **Composables Reutilizáveis**

##### **useAuth** - Gestão de autenticação
```typescript
const { user, isAdmin, isAuthenticated } = useAuth();
```

##### **usePagination** - Paginação de dados
```typescript
const { items, currentPage, goToPage, search } = usePagination(data);
```

##### **useForm** - Forms com validação
```typescript
const form = useForm({ name: '', email: '' });
form.submit('post', '/api/users');
```

##### **useToast** - Notificações
```typescript
const toast = useToast();
toast.success('Operação realizada com sucesso!');
```

#### 3. **TypeScript Tipado**

Tipos bem definidos para toda aplicação:

```typescript
export interface User {
    id: number;
    first_name: string;
    last_name: string | null;
    name: string;
    email: string | null;
    role: UserRole;
    status: boolean;
}

export enum UserRole {
    Admin = 'admin',
    User = 'user',
    Collaborator = 'colab',
}
```

#### 4. **Componentes Reutilizáveis**
Componentes modulares e tipados:

```vue
<template>
  <DataTable :items="users" :meta="pagination" @page-change="goToPage" />
</template>

<script setup lang="ts">
import type { User, PaginatedResponse } from '@/types';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();
</script>
```

---

## 💻 Desenvolvimento

### Comandos Úteis

#### **Laravel**

```bash
# Executar migrações
php artisan migrate

# Criar seeder
php artisan make:seeder UserSeeder

# Limpar cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Criar controller
php artisan make:controller UserController

# Criar model com migration
php artisan make:model Product -m

# Criar Form Request
php artisan make:request StoreUserRequest

# Criar Resource
php artisan make:resource UserResource
```

#### **Frontend**

```bash
# Desenvolvimento com hot reload
npm run dev

# Build para produção
npm run build

# Lint e correção automática
npm run lint

# Formatação de código
npm run format

# Verificar formatação
npm run format:check
```

### Estrutura de Código

#### **Controller Exemplo (Laravel)**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->paginate($request->perPage ?? 10);

        return Inertia::render('admin/users/index', [
            'users' => UserResource::collection($users),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create([
            ...$request->validated(),
            'password' => Hash::make($request->password),
            'role' => 'user',
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário criado com sucesso!');
    }
}
```

#### **Componente Vue Exemplo**

```vue
<template>
  <AppLayout title="Usuários">
    <div class="p-6">
      <h1 class="text-2xl font-bold mb-6">Gerenciar Usuários</h1>

      <!-- Barra de busca -->
      <div class="mb-4">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Buscar usuários..."
          class="px-4 py-2 border rounded-lg"
          @input="handleSearch"
        />
      </div>

      <!-- Tabela -->
      <DataTable :items="items" :meta="meta" @page-change="goToPage" />
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { usePagination } from '@/composables';
import type { User, PaginatedResponse } from '@/types';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable from '@/components/DataTable.vue';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();

const { items, meta, search, goToPage } = usePagination(computed(() => props.users));
const searchQuery = ref('');

const handleSearch = () => {
  search(searchQuery.value);
};
</script>
```

---

## 🏗 Arquitetura

### Padrões de Design Utilizados

1. **MVC (Model-View-Controller)** - Laravel
2. **Repository Pattern** - Abstração de dados
3. **Service Pattern** - Lógica de negócio
4. **Form Request Pattern** - Validações
5. **Resource Pattern** - Transformação de dados
6. **Composition API** - Vue 3
7. **Composables Pattern** - Reutilização de lógica

### Fluxo de Dados

```
┌─────────────┐
│   Browser   │
└──────┬──────┘
       │
       ▼
┌─────────────┐      ┌──────────────┐
│  Vue Pages  │◄─────┤  Inertia.js  │
└──────┬──────┘      └──────▲───────┘
       │                    │
       ▼                    │
┌─────────────┐      ┌──────┴───────┐
│ Composables │      │  Controllers │
└─────────────┘      └──────┬───────┘
                            │
                     ┌──────▼────────┐
                     │ Form Requests │
                     │   Resources   │
                     └──────┬────────┘
                            │
                     ┌──────▼────────┐
                     │     Models    │
                     └──────┬────────┘
                            │
                     ┌──────▼────────┐
                     │   Database    │
                     └───────────────┘
```

---

## 🔌 API e Endpoints

### Rotas Principais

#### **Autenticação**
```
GET  /login              - Exibir página de login
POST /login              - Autenticar usuário
GET  /register           - Exibir página de registro
POST /register           - Criar novo usuário
POST /logout             - Deslogar usuário
GET  /forgot-password    - Recuperação de senha
POST /forgot-password    - Enviar email de recuperação
POST /reset-password     - Redefinir senha
```

#### **Dashboard**
```
GET /dashboard - Dashboard do usuário autenticado
```

#### **Admin - Usuários**
```
GET    /admin/users              - Listar usuários
GET    /admin/users/create       - Formulário de criação
POST   /admin/users              - Criar usuário
GET    /admin/users/{id}/view    - Formulário de visualização/edição
PATCH  /admin/users/{id}         - Atualizar usuário
POST   /admin/users/{id}/toggle  - Ativar/desativar usuário
```

#### **Admin - Empresas**
```
GET    /admin/companies                    - Listar empresas
GET    /admin/companies/create             - Formulário de criação
POST   /admin/companies                    - Criar empresa
GET    /admin/companies/{id}/edit          - Formulário de edição
PATCH  /admin/companies/{id}               - Atualizar empresa
GET    /admin/companies/{id}/view          - Visualizar empresa
GET    /admin/companies/{id}/team          - Equipe da empresa
POST   /admin/companies/{id}/toggle        - Ativar/desativar empresa
```

#### **Admin - Colaboradores**
```
GET    /admin/collaborators                - Listar colaboradores
GET    /admin/collaborators/create         - Formulário de criação
POST   /admin/collaborators                - Criar colaborador
GET    /admin/collaborators/{id}/view      - Visualizar colaborador
PATCH  /admin/collaborators/{id}           - Atualizar colaborador
POST   /admin/collaborators/{id}/toggle    - Ativar/desativar colaborador
GET    /admin/collaborators/{id}/expenses  - Despesas do colaborador
GET    /admin/collaborators/{id}/earnings  - Ganhos do colaborador
```

#### **Admin - Despesas**
```
GET    /admin/expenses                     - Listar despesas
GET    /admin/expenses/create              - Formulário de criação
POST   /admin/expenses                     - Criar despesa
GET    /admin/expenses/{id}/view           - Visualizar despesa
GET    /admin/expenses/{id}/edit           - Formulário de edição
PATCH  /admin/expenses/{id}                - Atualizar despesa
DELETE /admin/expenses/{id}                - Excluir despesa
POST   /admin/expenses/{id}/payments       - Adicionar pagamento
DELETE /admin/expenses/{id}/payments/{paymentId} - Remover pagamento
```

#### **Admin - Categorias de Despesas**
```
GET    /admin/expenses/categories          - Listar categorias
GET    /admin/expenses/categories/json     - API JSON para autocomplete
POST   /admin/expenses/categories          - Criar categoria
DELETE /admin/expenses/categories/{id}     - Excluir categoria
```

#### **Admin - Faturas (Invoices)**
```
GET    /admin/invoices                     - Listar faturas
GET    /admin/invoices/create              - Formulário de criação
POST   /admin/invoices                     - Criar fatura
GET    /admin/invoices/{id}/edit           - Formulário de edição
PATCH  /admin/invoices/{id}                - Atualizar fatura
GET    /admin/invoices/{id}/view           - Visualizar fatura
DELETE /admin/invoices/{id}                - Excluir fatura
POST   /admin/invoices/{id}/payments       - Registrar pagamento
```

#### **Admin - Orçamentos (Estimates)**
```
GET    /admin/estimates                    - Listar orçamentos
GET    /admin/estimates/create             - Formulário de criação
POST   /admin/estimates                    - Criar orçamento
GET    /admin/estimates/{id}/edit          - Formulário de edição
PATCH  /admin/estimates/{id}               - Atualizar orçamento
GET    /admin/estimates/{id}/view          - Visualizar orçamento
POST   /admin/estimates/{id}/accept        - Aceitar orçamento
```

#### **Admin - Configurações**
```
GET    /admin/taxa/json                    - Listar taxas (API)
POST   /admin/taxa                         - Criar taxa
PUT    /admin/taxa/{id}                    - Atualizar taxa
DELETE /admin/taxa/{id}                    - Excluir taxa

GET    /admin/items/json                   - Listar itens (API)
POST   /admin/items                        - Criar item
PUT    /admin/items/{id}                   - Atualizar item
DELETE /admin/items/{id}                   - Excluir item

GET    /admin/items_categories/json        - Listar categorias de itens (API)
POST   /admin/items_categories             - Criar categoria
DELETE /admin/items_categories/{id}        - Excluir categoria

GET    /admin/coupons/json                 - Listar cupons (API)
POST   /admin/coupons                      - Criar cupom
PUT    /admin/coupons/{id}                 - Atualizar cupom
DELETE /admin/coupons/{id}                 - Excluir cupom
```

#### **Rotas Públicas**
```
GET    /invoices/{hash}                    - Visualizar fatura pública
POST   /invoices/{hash}/pay                - Processar pagamento da fatura
```

---

## 🔁 Integração com Asaas (Pagamentos)

Esta aplicação inclui integração direta com o gateway Asaas (sandbox/produção) para criar/atualizar clientes e gerar links de pagamento (boleto, PIX e cartões) a partir da fatura pública.

Resumo do fluxo implementado
- Ao clicar em "Pagar agora" (/invoices/{hash}/pay):
    1. O sistema tenta reutilizar `company->asaas_customer_id` salvo.
    2. Se existir, valida se o cliente ainda existe no Asaas (GET /api/v3/customers/{id}). Se o cliente foi removido no Asaas, o campo é limpo e o fluxo prossegue.
    3. Busca por CPF/CNPJ (mais confiável) via `GET /api/v3/customers?cpfCnpj=`.
    4. Se não encontrado por documento, busca por email (`GET /api/v3/customers?email=`).
    5. Se ainda não encontrado, cria cliente (`POST /api/v3/customers`) enviando dados da tabela `companies` (nome, email, cpfCnpj, mobilePhone, endereço, cidade, estado, country, externalReference).
    6. Se encontrado/criado, compara campos chave e, se divergentes, atualiza o cliente (`PUT /api/v3/customers/{id}`) para refletir os dados da `company` local.
    7. Cria o pagamento (`POST /api/v3/payments`) e salva dados na tabela `asaas` (asaas_payment_id, asaas_invoice_url, status, payload).

Principais pontos técnicos e decisões
- Base URL: use `ASAAS_BASE_URL` no `.env`. O cliente acrescenta o prefixo `/api/v3/` nas chamadas (sandbox exige `/api/v3`).
- Autenticação: o Asaas espera o cabeçalho `access_token: <key>` (não Authorization Bearer) — o código já aplica esse header.
- TLS/CA: em desenvolvimento local você pode apontar `ASAAS_VERIFY` para um `cacert.pem` (recomendado) ou usar `false` apenas em dev. O cliente faz fallback para `verify=false` em ambiente `local` quando o caminho ao cacert não existir.
- Respostas HTML (login): se a requisição retornar página HTML (login), verifique a URL (precisa usar `/api/v3`) e o cabeçalho `access_token`. Também pode ocorrer por problemas de TLS/verify.
- Estrutura: Dados de integração Asaas são armazenados em tabela separada `asaas` com relacionamentos próprios (1-para-1 com Invoice, many-para-1 com Company). Ver `docs/ASAAS_REFACTORING.md` para detalhes.

Variáveis de ambiente importantes (.env)
- ASAAS_BASE_URL=https://sandbox.asaas.com
- ASAAS_API_KEY=seu_token_sandbox_aqui
- ASAAS_VERIFY=C:\\path\\to\\cacert.pem  # ou false em dev (apenas temporário)

Scripts úteis incluídos
- `scripts/raw_asaas_noverify.php` — busca cliente por email com verify=false (debug)
- `scripts/raw_asaas_find_cnpj.php` — busca cliente por cpfCnpj (CNPJ/CPF) no sandbox
- `scripts/raw_asaas_create_customer.php` — cria um cliente de teste no sandbox
- `scripts/raw_asaas_create_payment.php` — gera um pagamento de teste e imprime `invoiceUrl`/`bankSlipUrl`
- `scripts/test_full_flow.php` — executa fluxo completo: busca por CNPJ → cria cliente se necessário → cria pagamento
- `scripts/normalize_company_documents.php` — normaliza coluna `companies.document` removendo pontuação e atualizando registros válidos
- `scripts/create_test_company.php` — insere uma company de teste local

Como testar localmente (rápido)
1. Configure `.env` com `ASAAS_BASE_URL` e `ASAAS_API_KEY` do sandbox.
2. Se houver problema de CA, defina `ASAAS_VERIFY=false` temporariamente (apenas em `APP_ENV=local`).
3. Rodar um dos scripts de diagnóstico para validar conexões:
```powershell
php scripts/raw_asaas_find_cnpj.php
php scripts/raw_asaas_create_customer.php
php scripts/raw_asaas_create_payment.php
php scripts/test_full_flow.php
```
4. Na UI, abra `/invoices/{hash}` e clique em **Pagar agora**. Em `APP_DEBUG=true` o endpoint `/invoices/{hash}/pay` retorna um campo `debug` quando algo falha (contendo `search_by_doc`, `search_by_email`, `created`, `updated`, `api`).

Erros comuns e como resolver
- Retorno HTML (página de login): verifique `ASAAS_BASE_URL` (deve incluir domínio correto) e se está usando `/api/v3/` nas chamadas. Confirme também o cabeçalho `access_token` e TLS.
- cURL error 60 (SSL CA): baixar e apontar para `cacert.pem` ou usar `ASAAS_VERIFY=false` em dev.
- Cliente deletado no Asaas: o controlador agora detecta e limpa `asaas_customer_id`, recriando o cliente automaticamente. Se preferir, rode o script `test_full_flow.php` para recriar em massa.

Observações de segurança e produção
- Nunca deixe `ASAAS_VERIFY=false` em produção. Instale um `cacert.pem` válido e aponte `ASAAS_VERIFY` para ele.
- Remova ou minimize logs detalhados em `APP_DEBUG=false` para produção.
- Testes e dados pessoais: no sandbox não use dados reais de clientes.

Onde procurar logs
- Laravel: `storage/logs/laravel.log` (erros de conexão, respostas não-JSON e exceções são registrados)

Próximos passos recomendados
- Implementar script de sincronização em massa `companies -> Asaas` (cria/atualiza) para padronizar histórico.
- Adicionar monitor/alerta para falhas recorrentes nas comunicações Asaas (ex.: rate limit, 5xx).


#### **Configurações do Usuário**
```
GET    /settings/profile                   - Configurações de perfil
POST   /settings/profile                   - Atualizar perfil
GET    /settings/password                  - Alterar senha
POST   /settings/password                  - Atualizar senha
GET    /settings/pix                       - Configurações PIX
POST   /settings/pix                       - Atualizar PIX
```

#### **Relatórios**
```
GET    /admin/reports                      - Dashboard de relatórios
```

---

## 🧪 Testes

O projeto utiliza **Pest 4** como framework de testes, proporcionando uma sintaxe elegante e moderna.

### Status dos Testes

✅ **Todos os testes passando!**

```
Tests:    2 skipped, 43 passed (123 assertions)
Duration: 11.95s

✅ Tests\Unit\ExampleTest
✅ Tests\Unit\ExpenseCategoryTest
✅ Tests\Unit\PasswordResetServiceTest
✅ Tests\Unit\UserTest
✅ Tests\Feature\Admin\AdminAccessTest
✅ Tests\Feature\Admin\ExpenseCategoryControllerTest
⚠️  Tests\Feature\AsaasWebhookTest (2 skipped - ASAAS_WEBHOOK_SECRET não configurado)
✅ Tests\Feature\Auth\LoginTest
✅ Tests\Feature\Auth\PasswordResetTest
✅ Tests\Feature\Auth\RegisterTest
✅ Tests\Feature\ExampleTest
```

### Executando Testes

```bash
# Executar todos os testes
php artisan test

# Executar testes com cobertura
php artisan test --coverage

# Executar teste específico
php artisan test --filter ExpenseCategoryTest

# Executar testes de uma categoria
php artisan test tests/Feature/
php artisan test tests/Unit/

# Executar testes em paralelo
php artisan test --parallel
```

### Estrutura de Testes

#### **Testes Unitários (Unit)**
```
tests/Unit/
├── ExampleTest.php                 # Teste básico
├── ExpenseCategoryTest.php         # Testes do modelo ExpenseCategory
├── UserTest.php                    # Testes do modelo User
└── PasswordResetServiceTest.php    # Testes do serviço de reset de senha
```

#### **Testes de Feature**
```
tests/Feature/
├── Admin/
│   ├── AdminAccessTest.php                 # Testes de acesso admin
│   ├── ExpenseCategoryControllerTest.php   # Testes do controller de categorias
│   └── InvoiceControllerTest.php           # Testes do controller de faturas
├── AsaasWebhookTest.php                    # Testes de webhook do Asaas
├── Auth/
│   ├── LoginTest.php                       # Testes de login
│   ├── PasswordResetTest.php               # Testes de recuperação de senha
│   └── RegisterTest.php                    # Testes de registro
└── ExampleTest.php                         # Teste básico de feature
```

### Exemplos de Testes

#### **Teste de Model (Unit)**
```php
it('can create subcategories', function () {
    $parent = ExpenseCategory::factory()->create();
    $child = ExpenseCategory::factory()->create([
        'category_id' => $parent->id
    ]);
    
    expect($child->parent)->toBe($parent);
    expect($parent->children)->toContain($child);
});
```

#### **Teste de Controller (Feature)**
```php
it('requires admin role to access categories', function () {
    $user = User::factory()->create(['role' => 'user']);
    
    $this->actingAs($user)
         ->get('/admin/expenses/categories')
         ->assertStatus(403);
});
```

### Factories e Seeders

#### **Factories Disponíveis**
- `UserFactory` - Criação de usuários e colaboradores
- `CompanyFactory` - Criação de empresas
- `ExpenseCategoryFactory` - Criação de categorias de despesas

#### **Seeders de Teste**
- `ExpenseCategoriesSeeder` - Categorias padrão de despesas
- `ServiceCategoriesSeeder` - Categorias de serviços para faturamento

### Comandos de Desenvolvimento

```bash
# Executar testes automaticamente quando arquivos mudarem
php artisan test --watch

# Executar apenas testes que falharam
php artisan test --failed

# Gerar relatório de cobertura HTML
php artisan test --coverage-html coverage-report
```

---

## � Status Atual da Aplicação

### ✅ Build e Compilação

```
✓ 762 modules transformed
✓ Build time: 9.51s
✓ No errors or warnings
✓ All assets optimized
```

### ✅ Testes e Qualidade

```
✓ All 43 tests passing
✓ 2 tests skipped (optional Asaas webhook tests)
✓ 123 assertions validated
✓ Test duration: 11.95s
✓ 100% TypeScript coverage on frontend
✓ Full type safety with TypeScript strict mode
```

### ✅ Recentes Implementações (Dezembro 2025)

#### Campo de Contato Unificado
- ✅ **Removido**: Coluna `whatsapp` completamente do sistema
- ✅ **Implementado**: Campo `phone` unificado em Leads
- ✅ **Migração**: Database migration executada com sucesso
- ✅ **Atualizado**: Todos os Models, Controllers, Services
- ✅ **UI**: Removido de todos os Vue components
- ✅ **Factory**: LeadFactory ajustada para novo padrão
- ✅ **Validação**: Form Requests removem validação de whatsapp

#### Exibição Inteligente de Cliente
- ✅ **Implementado**: Função `getClientName()` em 3 locais críticos
- ✅ **Lógica**: Empresa → Lead → 'SQUAGI' (fallback)
- ✅ **Admin**: Página `/admin/invoices` com nomes corretos
- ✅ **Público**: Página `/invoices/{hash}` (pagamento)
- ✅ **Público**: Página `/estimates/{hash}` (aceite)
- ✅ **Resultado**: Clientes sempre identificados corretamente

#### Filtros Avançados por Tipo de Cliente
- ✅ **EstimateController**: Filtro `client_type` implementado
- ✅ **InvoiceController**: Filtro `client_type` implementado
- ✅ **Paginação**: Filtro aplicado à consulta principal
- ✅ **Estatísticas**: Filtro aplicado aos cálculos
- ✅ **UI**: Dropdowns responsivos em ambas as páginas
- ✅ **Validação**: Server-side com valores permitidos (lead, company)
- ✅ **Sincronização**: Funciona com outros filtros (status, período)

#### Otimizações de Performance
- ✅ **Eager Loading**: Implementado para relacionamentos críticos
- ✅ **Lead Loading**: Public InvoiceController carrega lead automaticamente
- ✅ **N+1 Queries**: Eliminadas nas páginas de pagamento
- ✅ **Query Caching**: Implementado para estatísticas

#### Página de Faturas (Invoices) - Melhorias
- ✅ Dashboard completo com 7 cards de estatísticas
- ✅ Filtros avançados em tempo real (status, tipo, período)
- ✅ Seletor inteligente de itens por página
- ✅ Busca por múltiplos campos
- ✅ Paginação com navegação eficiente
- ✅ Menu de contexto com 4 ações principais
- ✅ Responsivo (mobile-first design)
- ✅ Layout sincronizado com módulo de Despesas
- ✅ Botão "Novo" para criar faturas
- ✅ Todas as datas formatadas corretamente
- ✅ Valores em formato BRL (R$)

#### Backend
- ✅ Field mapping correto para data de criação
- ✅ User model com seleção correta de colunas
- ✅ Queries otimizadas com eager loading
- ✅ Validações server-side robustas
- ✅ Políticas de autorização granulares

#### Frontend
- ✅ Composables reutilizáveis
- ✅ Type-safe routing com Wayfinder
- ✅ Form validation automática
- ✅ Toast notifications elegantes
- ✅ Componentes modulares

### 🚀 Pronto para Produção

A aplicação está em estado **PRODUCTION-READY** com:
- ✅ Testes automatizados cobrindo funcionalidades críticas
- ✅ Build otimizado sem erros ou warnings (781 módulos)
- ✅ Todos os dados formatados corretamente
- ✅ Performance otimizada com Vite e lazy loading
- ✅ Segurança implementada em toda aplicação
- ✅ TypeScript strict mode garantindo type safety
- ✅ Documentação atualizada e completa
- ✅ 8 commits recentes validados no GitHub (branch `principal`)
- ✅ Campo de contato unificado (whatsapp removido)
- ✅ Exibição inteligente de clientes em todo o sistema
- ✅ Filtros avançados por tipo de cliente implementados

---

### Build para Produção

```bash
# 1. Otimizar autoload do Composer
composer install --optimize-autoloader --no-dev

# 2. Compilar assets
npm run build

# 3. Cache de configuração
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Executar migrações
php artisan migrate --force

# 5. Executar seeders (apenas se necessário)
php artisan db:seed --force

# 6. Configurar storage
php artisan storage:link

# 7. Limpar caches antigos
php artisan cache:clear
```

### Variáveis de Ambiente (Produção)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seudominio.com

# Banco de dados
DB_CONNECTION=mysql
DB_HOST=seu-host-db
DB_DATABASE=seu_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=senha_segura

# Email
MAIL_MAILER=smtp
MAIL_HOST=smtp.seuservidor.com

# Sessão e cache
SESSION_DRIVER=redis
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Logs
LOG_CHANNEL=daily
LOG_LEVEL=warning

# Asaas (Gateway de Pagamentos)
ASAAS_BASE_URL=https://api.asaas.com
ASAAS_API_KEY=sua_chave_api_secreta
ASAAS_VERIFY=/path/to/cacert.pem
```

### Configurações de Servidor

#### **Nginx**
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name seudominio.com;
    root /var/www/squagi-app/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

#### **Supervisor (Queues)**
```ini
[program:squagi-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/squagi-app/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/squagi-app/storage/logs/worker.log
stopwaitsecs=3600
```

### Otimizações

#### **PHP OPcache**
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=10000
opcache.validate_timestamps=0
opcache.save_comments=1
opcache.fast_shutdown=1
```

#### **Monitoramento**
```bash
# Logs de aplicação
tail -f storage/logs/laravel.log

# Monitorar filas
php artisan queue:monitor

# Status da aplicação
php artisan health:check
```

---

## 🤝 Contribuindo

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/MinhaFeature`)
1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/MinhaFeature`)
3. Faça suas mudanças seguindo os padrões do projeto
4. Adicione testes para novas funcionalidades
5. Execute os testes (`composer run test`)
6. Commit suas mudanças (`git commit -m 'Adiciona MinhaFeature'`)
7. Push para a branch (`git push origin feature/MinhaFeature`)
8. Abra um Pull Request

### 📋 **Padrões de Código**

#### **PHP (Backend)**
- **PSR-12** - Padrão de codificação
- **Laravel Conventions** - Convenções do framework
- **Type Hints** - Sempre que possível
- **DocBlocks** - Para métodos públicos

#### **JavaScript/TypeScript (Frontend)**
- **ESLint + Prettier** - Linting e formatação
- **Vue 3 Style Guide** - Composition API
- **TypeScript Strict** - Tipagem rígida
- **Conventional Commits** - Mensagens padronizadas

#### **Commits**
Seguimos o padrão **Conventional Commits**:
```
feat: adiciona sistema de cupons
fix: corrige cálculo de impostos na fatura
docs: atualiza documentação da API
style: ajusta espaçamento em forms
refactor: melhora performance do dashboard
test: adiciona testes para ExpenseCategory
chore: atualiza dependências
```

### 🧪 **Executando Testes**
```bash
# Backend
composer run test

# Frontend
npm run lint
npm run type-check
```

### 📚 **Documentação**
- Mantenha o README atualizado
- Documente novas funcionalidades
- Adicione exemplos de uso
- Atualize o CHANGELOG.md

### 🎯 **Áreas Prioritárias**
- [ ] Sistema de relatórios avançados
- [ ] Integração com gateways de pagamento
- [ ] API REST para integrações
- [ ] Aplicativo mobile
- [ ] Dashboards interativos com gráficos
- [ ] Sistema de templates de faturas
- [ ] Automação de tarefas

---

## � Documentação Adicional

### 📝 **Guias Especializados**
- **[COMPOSABLES_GUIDE.md](docs/COMPOSABLES_GUIDE.md)** - Guia completo dos composables Vue 3
- **[PAYMENT_SYSTEM_DOCS.md](PAYMENT_SYSTEM_DOCS.md)** - Documentação do sistema de pagamentos
- **[CHANGELOG.md](CHANGELOG.md)** - Histórico de mudanças e atualizações

### 🔧 **Funcionalidades Avançadas**

#### **Sistema de Faturamento**
- Faturas com múltiplos itens e taxas dinâmicas
- Cálculo automático de impostos e descontos
- Interface pública para pagamento por hash
- Recorrência inteligente baseada em tipo de fatura
- Status automatizado (Pendente → Pago → Cancelado)

#### **Gestão Financeira**
- Despesas com parcelamento automático
- Categorias hierárquicas (pai → filhos)
- Múltiplos métodos de pagamento
- Workflow de aprovação de pagamentos
- Vinculação com colaboradores e tarefas

#### **Sistema Multi-tenant**
- Empresas independentes com equipes
- Isolamento de dados por empresa
- Roles granulares (Owner/Member)
- Configurações por empresa

#### **Composables Reutilizáveis**
- `useAuth()` - Gestão de autenticação
- `useForm()` - Forms com validação automática
- `usePagination()` - Paginação de dados
- `useToast()` - Notificações elegantes

### 🎯 **Características Técnicas**

#### **TypeScript 100%**
- Tipos completos para todas as entidades
- Interfaces bem definidas
- Enums para status e métodos
- Validação em tempo de compilação

#### **Laravel Wayfinder**
- Rotas tipadas automaticamente
- Actions com parâmetros tipados
- Integração perfeita com TypeScript
- Autocomplete em todas as rotas

#### **Arquitetura Moderna**
- Composition API do Vue 3
- Tailwind CSS 4 com design system
- Inertia.js para SPA sem API
- Vite para build ultrarrápido

### 📈 **Performance e Escalabilidade**
- Eager loading otimizado
- Paginação eficiente
- Cache de queries
- Lazy loading de componentes
- Otimização de assets com Vite

### 🔒 **Segurança**
- Policies do Laravel para autorização
- CSRF protection nativo
- Validação dupla (client + server)
- Sanitização de inputs
- Hash seguro de senhas

### 🌍 **Internacionalização**
- Formatação de moeda brasileira (R$)
- Máscaras de telefone BR
- Validação de CPF/CNPJ
- Datas no formato brasileiro (dd/mm/aaaa)
- PIX com validação por tipo

## 📄 Licença

Este projeto está sob a licença **MIT**. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

## 👨‍💻 Autor

**Cesar Santos**
- GitHub: [@cesar587c](https://github.com/cesar587c)
- Email: cesar587c@gmail.com
- LinkedIn: [Cesar Santos](https://linkedin.com/in/cesar-santos)

## 🙏 Agradecimentos

Agradecimentos especiais a:
- [Laravel](https://laravel.com) - Framework PHP elegante
- [Vue.js](https://vuejs.org) - Framework JavaScript progressivo
- [Inertia.js](https://inertiajs.com) - Conectando Laravel e Vue
- [Tailwind CSS](https://tailwindcss.com) - Framework CSS utility-first
- [Pest](https://pestphp.com) - Framework de testes elegante
- Comunidade open-source pela inspiração e ferramentas

## 🌟 Mostre seu Apoio

Se este projeto foi útil para você, considere:
- ⭐ Dar uma estrela no GitHub
- 🍴 Fazer um fork
- 📢 Compartilhar com outros desenvolvedores
- 💬 Reportar bugs e sugerir melhorias

---

**Desenvolvido com ❤️ e ☕ no Brasil**
