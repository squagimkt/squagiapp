# 🚀 Squagi App

![Laravel](https://img.shields.io/badge/Laravel-11.x-red?logo=laravel)
![Vue.js](https://img.shields.io/badge/Vue.js-3.5-green?logo=vue.js)
![TypeScript](https://img.shields.io/badge/TypeScript-5.2-blue?logo=typescript)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-4.1-38bdf8?logo=tailwind-css)
![Inertia.js](https://img.shields.io/badge/Inertia.js-2.0-blueviolet)

Sistema moderno de gerenciamento empresarial desenvolvido com Laravel 11, Vue 3 (Composition API), TypeScript e Inertia.js.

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

### 👥 **Gestão de Usuários**
- CRUD completo de usuários
- Paginação, busca e filtros avançados
- Validação de duplicatas (email e telefone)
- Gerenciamento de status (ativo/inativo)

### 🏢 **Gestão de Empresas**
- CRUD completo de empresas
- Vinculação de usuários a empresas (multi-company)
- Controle de roles por empresa (Owner/Member)
- Dashboard customizado por empresa

### 🎨 **Interface Moderna**
- Design responsivo com Tailwind CSS 4
- Componentes reutilizáveis
- Toast notifications
- Sidebar navegável com estados ativos
- Data tables com paginação

### 💼 **Funcionalidades Extras**
- Configurações de PIX
- Gestão de senha
- Exclusão de conta
- Notificações em tempo real
- Categorias de despesas com subcategorias (Admin > Financeiro > Categorias de despesas), descrição opcional, bloqueio de exclusão com vínculos
- Padrão global de fechar modais/menus ao clicar fora (v-click-outside) e notificações unificadas (vue-toastification)
- Padrão de confirmação por modal (sem alert nativo) para ações destrutivas
- Em edição de usuário, exibição de "Criado: dd/mm/aaaa" ao lado oposto do botão de ação

---

## 🛠 Tecnologias

### Backend
- **Laravel 11** - Framework PHP moderno
- **PHP 8.4** - Última versão do PHP
- **MySQL** - Banco de dados relacional
- **Inertia.js 2.0** - Stack moderno sem API REST

### Frontend
- **Vue 3.5** - Framework JavaScript progressivo
- **TypeScript 5.2** - Tipagem estática
- **Composition API** - Padrão moderno do Vue
- **Tailwind CSS 4.1** - Framework CSS utility-first
- **Vite 7** - Build tool ultra-rápido
- **Vue Toastification** - Notificações elegantes
- **ECharts** - Gráficos e dashboards

### Ferramentas de Desenvolvimento
- **ESLint** - Linting JavaScript/TypeScript
- **Prettier** - Formatação de código
- **TypeScript ESLint** - Lint para TypeScript
- **Vue TSC** - Type checking para Vue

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

### 5. Execute as migrações

```bash
php artisan migrate --seed
```

### 6. Compile os assets

**Desenvolvimento:**
```bash
npm run dev
```

**Produção:**
```bash
npm run build
```

### 7. Inicie o servidor

```bash
php artisan serve
```

Acesse: [http://localhost:8000](http://localhost:8000)

---

## 🆕 Novidades recentes (resumo)

- Admin > Financeiro > Categorias de despesas
  - CRUD com subcategorias (self-reference), descrição opcional
  - Exclusão bloqueada quando houver despesas vinculadas ou subcategorias
  - Lista responsiva (tabela desktop, cards mobile) e modal para visualizar descrição
  - Rotas:
    - GET /admin/expenses/categories (Inertia)
    - GET /admin/expenses/categories/json?q=...
    - POST /admin/expenses/categories
    - DELETE /admin/expenses/categories/{category}
- UX global
  - Diretiva v-click-outside para fechar modais/menus ao clicar fora
  - Toasts com vue-toastification em vez de alert/confirm nativos
  - Confirmação de exclusão por modal (categorias)
- Edição de Usuário
  - Mostra "Criado: dd/mm/aaaa" à direita do botão Salvar
  - Removido botão "Voltar" na tela de edição
- Migrações
  - Tabela expense_categories consolidada: coluna category_id (FK auto-referente) e description agora no create
  - Migração complementar transformada em no-op idempotente para não quebrar ambientes existentes
  - Dev: para um schema limpo com 1 arquivo, usar `php artisan migrate:fresh`
  - Produção: manter sequência atual (sem migrate:fresh) para evitar perda de dados
- Testes (Pest)
  - Unit: ExpenseCategory (relações/escopo), User (accessor/pivot), PasswordResetService
  - Feature: Admin\ExpenseCategoryController (JSON/lista/filtro/criar/excluir com guards), middleware Admin
  - Como rodar: `php artisan test`

---

## 📂 Estrutura do Projeto

```
squagi-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/               # Controllers da área administrativa
│   │   │   │   ├── CompanyController.php
│   │   │   │   ├── CompanyUserController.php
│   │   │   │   └── UserController.php
│   │   │   ├── AuthController.php
│   │   │   ├── DashboardController.php
│   │   │   └── SettingsController.php
│   │   ├── Middleware/
│   │   │   ├── AdminMiddleware.php  # Proteção de rotas admin
│   │   │   └── HandleInertiaRequests.php
│   │   ├── Requests/                # Form Requests (validações)
│   │   │   └── Admin/
│   │   │       ├── StoreUserRequest.php
│   │   │       ├── UpdateUserRequest.php
│   │   │       ├── StoreCompanyRequest.php
│   │   │       └── UpdateCompanyRequest.php
│   │   └── Resources/               # API Resources (transformação de dados)
│   │       ├── UserResource.php
│   │       ├── CompanyResource.php
│   │       └── CompanyUserResource.php
│   ├── Models/
│   │   ├── User.php
│   │   ├── Company.php
│   │   └── CompanyUser.php
│   ├── Notifications/
│   │   └── ResetPasswordNotification.php
│   └── Services/                    # Lógica de negócio
│       └── PasswordResetService.php
├── resources/
│   ├── css/
│   │   ├── app.css
│   │   └── sidebar-nav.css
│   └── js/
│       ├── app.ts                   # Entry point
│       ├── ssr.ts                   # Server-side rendering
│       ├── composables/             # 🆕 Composables reutilizáveis
│       │   ├── index.ts
│       │   ├── useAuth.ts           # Gestão de autenticação
│       │   ├── useForm.ts           # Forms com validação
│       │   ├── usePagination.ts     # Paginação de dados
│       │   └── useToast.ts          # Notificações toast
│       ├── components/              # Componentes Vue reutilizáveis
│       │   ├── AdminDataTable.vue
│       │   ├── CompaniesDataTable.vue
│       │   ├── QuickLinkModal.vue
│       │   ├── Sidebar.vue
│       │   └── sidebar/
│       ├── layouts/
│       │   └── AppLayout.vue        # Layout principal
│       ├── lib/                     # Utilitários
│       │   ├── phone.ts
│       │   └── utils.ts
│       ├── pages/                   # Páginas da aplicação
│       │   ├── auth/
│       │   │   ├── Login.vue
│       │   │   ├── Register.vue
│       │   │   ├── ForgotPassword.vue
│       │   │   └── ResetPassword.vue
│       │   ├── admin/
│       │   │   ├── users/
│       │   │   └── company/
│       │   ├── settings/
│       │   └── Dashboard.vue
│       └── types/                   # 🆕 Definições TypeScript
│           ├── index.d.ts           # Tipos principais
│           └── globals.d.ts
├── routes/
│   └── web.php                      # Rotas da aplicação
├── database/
│   ├── migrations/
│   └── seeders/
├── tests/
├── .env.example
├── composer.json
├── package.json
├── tsconfig.json
├── tailwind.config.js
├── vite.config.ts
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

#### **Admin - Vínculos Empresa-Usuário**
```
GET    /admin/companies/{company}/users                  - Listar usuários da empresa
POST   /admin/companies/{company}/users                  - Vincular usuário
PATCH  /admin/companies/{company}/users/{user}           - Atualizar vínculo
DELETE /admin/companies/{company}/users/{user}           - Desvincular usuário
POST   /admin/company-users/quick-link                   - Vínculo rápido
```

---

## 🧪 Testes

```bash
# Executar todos os testes
php artisan test

# Executar testes com cobertura
php artisan test --coverage

# Executar teste específico
php artisan test --filter UserTest
```

---

## 🚢 Deploy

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

# 5. Limpar caches antigos
php artisan cache:clear
```

### Variáveis de Ambiente (Produção)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seudominio.com

DB_CONNECTION=mysql
DB_HOST=seu-host-db
DB_DATABASE=seu_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=senha_segura

MAIL_MAILER=smtp
MAIL_HOST=smtp.seuservidor.com
```

---

## 🤝 Contribuindo

1. Fork o projeto
2. Crie uma branch para sua feature (`git checkout -b feature/MinhaFeature`)
3. Commit suas mudanças (`git commit -m 'Adiciona MinhaFeature'`)
4. Push para a branch (`git push origin feature/MinhaFeature`)
5. Abra um Pull Request

### Padrões de Código

- **PHP**: PSR-12
- **JavaScript/TypeScript**: ESLint + Prettier
- **Vue**: Vue 3 Style Guide (Composition API)
- **Commits**: Conventional Commits

---

## 📄 Licença

Este projeto está sob a licença MIT. Veja o arquivo [LICENSE](LICENSE) para mais detalhes.

---

## 👨‍💻 Autor

**Cesar Santos**
- GitHub: [@cesar587c](https://github.com/cesar587c)
- Email: cesar587c@gmail.com

---

## 🙏 Agradecimentos

- [Laravel](https://laravel.com)
- [Vue.js](https://vuejs.org)
- [Inertia.js](https://inertiajs.com)
- [Tailwind CSS](https://tailwindcss.com)
- Comunidade open-source

---

**Made with ❤️ and ☕**
