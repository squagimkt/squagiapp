# 🎯 Guia de Uso dos Composables

Este guia mostra como usar os composables reutilizáveis criados para o Squagi App.

---

## 📚 Índice

1. [useAuth](#useauth) - Autenticação e usuário
2. [useToast](#usetoast) - Notificações
3. [usePagination](#usepagination) - Paginação de dados
4. [useForm](#useform) - Formulários com validação

---

## 🔐 useAuth

Gerencia autenticação e informações do usuário logado.

### Importação

```typescript
import { useAuth } from '@/composables';
```

### Uso Básico

```vue
<script setup lang="ts">
import { useAuth } from '@/composables';

const { user, isAuthenticated, isAdmin } = useAuth();
</script>

<template>
  <div v-if="isAuthenticated">
    <h1>Bem-vindo, {{ user?.name }}!</h1>
    
    <div v-if="isAdmin">
      <p>Você tem acesso administrativo</p>
    </div>
  </div>
</template>
```

### API Completa

```typescript
const {
  auth,              // ComputedRef<Auth> - Objeto de autenticação completo
  user,              // ComputedRef<User | null> - Usuário logado
  isAuthenticated,   // ComputedRef<boolean> - Se está autenticado
  isAdmin,           // ComputedRef<boolean> - Se é admin
  isUser,            // ComputedRef<boolean> - Se é usuário comum
  isCollaborator,    // ComputedRef<boolean> - Se é colaborador
  hasRole,           // (role: UserRole | UserRole[]) => boolean - Verifica role
} = useAuth();
```

### Exemplos

#### Verificar role específica

```typescript
const { hasRole } = useAuth();

if (hasRole('admin')) {
  console.log('Usuário é admin');
}

// Verificar múltiplas roles
if (hasRole(['admin', 'user'])) {
  console.log('Usuário é admin OU user');
}
```

#### Renderização condicional

```vue
<template>
  <div>
    <!-- Mostra apenas para admins -->
    <AdminPanel v-if="isAdmin" />
    
    <!-- Mostra apenas para usuários comuns -->
    <UserDashboard v-if="isUser" />
    
    <!-- Mostra para qualquer usuário autenticado -->
    <Settings v-if="isAuthenticated" />
  </div>
</template>
```

---

## 🔔 useToast

Exibe notificações toast elegantes.

### Importação

```typescript
import { useToast } from '@/composables';
```

### Uso Básico

```vue
<script setup lang="ts">
import { useToast } from '@/composables';

const toast = useToast();

const handleSuccess = () => {
  toast.success('Operação realizada com sucesso!');
};

const handleError = () => {
  toast.error('Ocorreu um erro!');
};
</script>

<template>
  <div>
    <button @click="handleSuccess">Sucesso</button>
    <button @click="handleError">Erro</button>
  </div>
</template>
```

### API Completa

```typescript
const {
  show,      // (message: string, type: ToastType) => void
  success,   // (message: string) => void
  error,     // (message: string) => void
  warning,   // (message: string) => void
  info,      // (message: string) => void
} = useToast();
```

### Exemplos

```typescript
const toast = useToast();

// Sucesso (verde)
toast.success('Usuário criado com sucesso!');

// Erro (vermelho)
toast.error('Falha ao salvar dados');

// Aviso (amarelo)
toast.warning('Atenção: dados incompletos');

// Informação (azul)
toast.info('Processando...');

// Customizado
toast.show('Mensagem customizada', 'success');
```

---

## 📄 usePagination

Gerencia paginação de dados com Inertia.js.

### Importação

```typescript
import { usePagination } from '@/composables';
import type { PaginatedResponse, User } from '@/types';
```

### Uso Básico

```vue
<script setup lang="ts">
import { computed } from 'vue';
import { usePagination } from '@/composables';
import type { PaginatedResponse, User } from '@/types';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();

const {
  items,
  currentPage,
  lastPage,
  total,
  goToPage,
  nextPage,
  previousPage,
  search,
} = usePagination(computed(() => props.users));
</script>

<template>
  <div>
    <!-- Lista de itens -->
    <div v-for="user in items" :key="user.id">
      {{ user.name }}
    </div>

    <!-- Paginação -->
    <div class="flex gap-2">
      <button @click="previousPage" :disabled="currentPage === 1">
        Anterior
      </button>
      
      <span>Página {{ currentPage }} de {{ lastPage }}</span>
      
      <button @click="nextPage" :disabled="currentPage === lastPage">
        Próxima
      </button>
    </div>
    
    <!-- Total de registros -->
    <p>Total: {{ total }} registros</p>
  </div>
</template>
```

### API Completa

```typescript
const {
  filters,           // Reactive<DataTableFilters> - Filtros atuais
  items,             // ComputedRef<T[]> - Itens da página atual
  meta,              // ComputedRef<PaginationMeta> - Metadados
  currentPage,       // ComputedRef<number> - Página atual
  lastPage,          // ComputedRef<number> - Última página
  total,             // ComputedRef<number> - Total de registros
  perPage,           // ComputedRef<number> - Itens por página
  from,              // ComputedRef<number> - Primeiro item
  to,                // ComputedRef<number> - Último item
  hasNextPage,       // ComputedRef<boolean> - Tem próxima página
  hasPreviousPage,   // ComputedRef<boolean> - Tem página anterior
  isEmpty,           // ComputedRef<boolean> - Lista vazia
  updateFilters,     // (filters: Partial<DataTableFilters>) => void
  goToPage,          // (page: number) => void
  nextPage,          // () => void
  previousPage,      // () => void
  search,            // (query: string) => void
  changePerPage,     // (perPage: number) => void
} = usePagination(data);
```

### Exemplos

#### Busca

```vue
<script setup lang="ts">
const { search } = usePagination(computed(() => props.users));

const searchQuery = ref('');

const handleSearch = () => {
  search(searchQuery.value);
};
</script>

<template>
  <input
    v-model="searchQuery"
    @input="handleSearch"
    placeholder="Buscar..."
  />
</template>
```

#### Alterar itens por página

```vue
<script setup lang="ts">
const { changePerPage, perPage } = usePagination(computed(() => props.users));
</script>

<template>
  <select @change="changePerPage(Number($event.target.value))">
    <option value="10" :selected="perPage === 10">10</option>
    <option value="25" :selected="perPage === 25">25</option>
    <option value="50" :selected="perPage === 50">50</option>
  </select>
</template>
```

#### Lista vazia

```vue
<template>
  <div v-if="isEmpty">
    <p>Nenhum registro encontrado</p>
  </div>
  <div v-else>
    <!-- Lista de itens -->
  </div>
</template>
```

---

## 📝 useForm

Gerencia formulários com validação e notificações automáticas.

### Importação

```typescript
import { useForm } from '@/composables';
```

### Uso Básico

```vue
<script setup lang="ts">
import { useForm } from '@/composables';

const form = useForm({
  first_name: '',
  last_name: '',
  email: '',
  password: '',
});

const handleSubmit = () => {
  form.submit('post', '/admin/users', {
    successMessage: 'Usuário criado com sucesso!',
    onSuccess: () => {
      form.reset();
    },
  });
};
</script>

<template>
  <form @submit.prevent="handleSubmit">
    <div>
      <label>Nome</label>
      <input v-model="form.first_name" type="text" />
      <span v-if="form.errors.first_name">
        {{ form.errors.first_name }}
      </span>
    </div>

    <div>
      <label>E-mail</label>
      <input v-model="form.email" type="email" />
      <span v-if="form.errors.email">
        {{ form.errors.email }}
      </span>
    </div>

    <button type="submit" :disabled="form.processing">
      {{ form.processing ? 'Salvando...' : 'Salvar' }}
    </button>
  </form>
</template>
```

### API Completa

```typescript
const form = useForm<MyFormData>({
  // dados iniciais
});

// Propriedades herdadas do Inertia useForm
form.data;          // Dados do formulário
form.errors;        // Erros de validação
form.processing;    // Se está processando
form.wasSuccessful; // Se teve sucesso
form.recentlySuccessful; // Se teve sucesso recentemente
form.isDirty;       // Se foi modificado

// Métodos herdados
form.reset();       // Reseta para valores iniciais
form.clearErrors(); // Limpa erros

// Método customizado
form.submit(
  method: 'get' | 'post' | 'put' | 'patch' | 'delete',
  url: string,
  options?: {
    onSuccess?: () => void;
    onError?: (errors: ValidationErrors) => void;
    successMessage?: string;
    preserveScroll?: boolean;
  }
);
```

### Exemplos

#### Formulário de edição

```vue
<script setup lang="ts">
import { useForm } from '@/composables';
import type { User } from '@/types';

interface Props {
  user: User;
}

const props = defineProps<Props>();

const form = useForm({
  first_name: props.user.first_name,
  last_name: props.user.last_name,
  email: props.user.email,
});

const handleUpdate = () => {
  form.submit('patch', `/admin/users/${props.user.id}`, {
    successMessage: 'Usuário atualizado!',
  });
};
</script>
```

#### Tratamento de erros customizado

```vue
<script setup lang="ts">
const form = useForm({ email: '' });

const handleSubmit = () => {
  form.submit('post', '/users', {
    onSuccess: () => {
      console.log('Sucesso!');
    },
    onError: (errors) => {
      console.error('Erros:', errors);
      // Lógica customizada de erro
    },
  });
};
</script>
```

#### Reset após sucesso

```vue
<script setup lang="ts">
const form = useForm({ name: '', email: '' });

const handleSubmit = () => {
  form.submit('post', '/users', {
    onSuccess: () => {
      form.reset(); // Limpa o formulário
    },
  });
};
</script>
```

---

## 🎨 Combinando Composables

Você pode usar múltiplos composables juntos:

```vue
<script setup lang="ts">
import { computed, ref } from 'vue';
import { useAuth, useForm, usePagination, useToast } from '@/composables';
import type { User, PaginatedResponse } from '@/types';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();

// Auth
const { isAdmin } = useAuth();

// Toast
const toast = useToast();

// Pagination
const { items, search, goToPage } = usePagination(computed(() => props.users));

// Form
const form = useForm({
  first_name: '',
  email: '',
});

const handleSubmit = () => {
  if (!isAdmin.value) {
    toast.error('Acesso negado');
    return;
  }

  form.submit('post', '/admin/users', {
    successMessage: 'Usuário criado!',
    onSuccess: () => {
      form.reset();
      goToPage(1);
    },
  });
};
</script>

<template>
  <div>
    <!-- Formulário -->
    <form v-if="isAdmin" @submit.prevent="handleSubmit">
      <!-- campos do form -->
    </form>

    <!-- Lista paginada -->
    <div v-for="user in items" :key="user.id">
      {{ user.name }}
    </div>
  </div>
</template>
```

---

## 📖 Tipos TypeScript

Todos os composables são totalmente tipados. Os tipos estão em `resources/js/types/index.d.ts`:

```typescript
import type {
  User,
  Company,
  CompanyUser,
  UserRole,
  CompanyUserRole,
  PaginatedResponse,
  PaginationMeta,
  ValidationErrors,
  ToastType,
  DataTableFilters,
} from '@/types';
```

---

## 🚀 Próximos Passos

1. Explore os composables em `resources/js/composables/`
2. Veja exemplos reais em `resources/js/pages/`
3. Leia o [BEST_PRACTICES.md](../BEST_PRACTICES.md) para mais dicas
4. Consulte a documentação oficial:
   - [Vue 3 Composition API](https://vuejs.org/guide/extras/composition-api-faq.html)
   - [Inertia.js](https://inertiajs.com)
   - [TypeScript](https://www.typescriptlang.org)

---

**Happy Coding! 🎉**
