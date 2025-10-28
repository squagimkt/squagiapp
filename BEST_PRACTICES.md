# 📚 Guia de Boas Práticas - Squagi App

## 🎯 Princípios Gerais

### SOLID
- **S**ingle Responsibility: Cada classe/componente tem uma única responsabilidade
- **O**pen/Closed: Aberto para extensão, fechado para modificação
- **L**iskov Substitution: Subtipos devem ser substituíveis por seus tipos base
- **I**nterface Segregation: Interfaces específicas são melhores que genéricas
- **D**ependency Inversion: Dependa de abstrações, não de implementações

### DRY (Don't Repeat Yourself)
- Use composables para lógica reutilizável
- Crie componentes genéricos
- Extraia funções utilitárias

### KISS (Keep It Simple, Stupid)
- Código simples é melhor que código complexo
- Evite over-engineering
- Priorize legibilidade

---

## 🔧 Laravel (Backend)

### 1. Controllers

#### ✅ Faça:
```php
class UserController extends Controller
{
    // Métodos concisos e focados
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->paginate(10);

        return Inertia::render('admin/users/index', [
            'users' => UserResource::collection($users),
        ]);
    }
}
```

#### ❌ Evite:
```php
class UserController extends Controller
{
    // Controller fazendo muita coisa
    public function index(Request $request)
    {
        // 50 linhas de lógica de negócio
        // Validações inline
        // Queries complexas
        // etc...
    }
}
```

### 2. Form Requests

#### ✅ Faça:
```php
class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->role === 'admin';
    }

    public function rules(): array
    {
        return [
            'first_name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'unique:users'],
        ];
    }

    public function messages(): array
    {
        return [
            'first_name.required' => 'O nome é obrigatório',
            'email.unique' => 'Este e-mail já está em uso',
        ];
    }
}
```

### 3. Models

#### ✅ Faça:
```php
class User extends Authenticatable
{
    protected $fillable = ['first_name', 'last_name', 'email'];
    protected $hidden = ['password', 'remember_token'];
    protected $casts = [
        'email_verified_at' => 'datetime',
        'status' => 'boolean',
    ];

    // Relationships
    public function companies(): BelongsToMany
    {
        return $this->belongsToMany(Company::class, 'company_users')
                    ->withPivot('role', 'status');
    }

    // Scopes
    public function scopeActive($query)
    {
        return $query->where('status', true);
    }

    // Accessors
    public function getFullNameAttribute(): string
    {
        return "{$this->first_name} {$this->last_name}";
    }
}
```

### 4. API Resources

#### ✅ Faça:
```php
class UserResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'created_at' => $this->created_at->toISOString(),
            // Relacionamentos condicionais
            'companies' => CompanyResource::collection($this->whenLoaded('companies')),
        ];
    }
}
```

### 5. Migrations

#### ✅ Faça:
```php
Schema::create('users', function (Blueprint $table) {
    $table->id();
    $table->string('first_name');
    $table->string('last_name')->nullable();
    $table->string('email')->unique()->nullable();
    $table->string('phone')->unique()->nullable();
    $table->enum('role', ['admin', 'user', 'colab'])->default('user');
    $table->boolean('status')->default(true);
    $table->timestamps();

    // Índices
    $table->index('email');
    $table->index('status');
});
```

---

## 🎨 Vue 3 + TypeScript (Frontend)

### 1. Composition API

#### ✅ Faça:
```vue
<script setup lang="ts">
import { ref, computed } from 'vue';
import { useAuth, usePagination } from '@/composables';
import type { User } from '@/types';

const { user, isAdmin } = useAuth();
const searchQuery = ref('');

const filteredUsers = computed(() => {
  // lógica de filtro
});

const handleSubmit = () => {
  // lógica de submit
};
</script>
```

#### ❌ Evite:
```vue
<script>
export default {
  data() {
    return {
      searchQuery: '',
    };
  },
  computed: {
    // Options API é obsoleto para novos projetos
  },
};
</script>
```

### 2. Componentes

#### ✅ Faça:
```vue
<template>
  <div class="user-card">
    <h2>{{ user.name }}</h2>
    <p>{{ user.email }}</p>
  </div>
</template>

<script setup lang="ts">
import type { User } from '@/types';

interface Props {
  user: User;
}

const props = defineProps<Props>();
const emit = defineEmits<{
  select: [userId: number];
}>();

const handleClick = () => {
  emit('select', props.user.id);
};
</script>

<style scoped>
.user-card {
  @apply p-4 bg-white rounded-lg shadow;
}
</style>
```

### 3. Composables

#### ✅ Faça:
```typescript
// composables/useCounter.ts
import { ref, computed } from 'vue';

export function useCounter(initialValue = 0) {
  const count = ref(initialValue);
  const doubled = computed(() => count.value * 2);

  const increment = () => {
    count.value++;
  };

  const decrement = () => {
    count.value--;
  };

  return {
    count,
    doubled,
    increment,
    decrement,
  };
}

// Usage
const { count, increment } = useCounter(10);
```

### 4. TypeScript

#### ✅ Faça:
```typescript
// Tipos bem definidos
export interface User {
  id: number;
  first_name: string;
  last_name: string | null;
  email: string | null;
  role: UserRole;
}

export enum UserRole {
  Admin = 'admin',
  User = 'user',
  Collaborator = 'colab',
}

// Função tipada
function getUserFullName(user: User): string {
  return `${user.first_name} ${user.last_name ?? ''}`.trim();
}
```

#### ❌ Evite:
```typescript
// Uso excessivo de 'any'
function process(data: any): any {
  return data;
}
```

### 5. Gerenciamento de Estado

#### ✅ Faça:
```typescript
// Use Inertia props + composables
const { user } = useAuth(); // Reactive e tipado
const { items, goToPage } = usePagination(data);
```

#### ❌ Evite:
```typescript
// Evite stores globais desnecessárias com Inertia
// Inertia já gerencia estado via props
```

---

## 🎨 Tailwind CSS

### 1. Classes Utilitárias

#### ✅ Faça:
```vue
<div class="flex items-center justify-between p-4 bg-white rounded-lg shadow-md">
  <h2 class="text-xl font-bold text-gray-900">Título</h2>
  <button class="px-4 py-2 text-white bg-blue-600 rounded hover:bg-blue-700">
    Ação
  </button>
</div>
```

### 2. Componentes Reutilizáveis

#### ✅ Faça:
```vue
<!-- components/Button.vue -->
<template>
  <button
    :class="[
      'px-4 py-2 rounded font-medium transition-colors',
      variantClasses[variant],
    ]"
  >
    <slot />
  </button>
</template>

<script setup lang="ts">
type Variant = 'primary' | 'secondary' | 'danger';

interface Props {
  variant?: Variant;
}

const props = withDefaults(defineProps<Props>(), {
  variant: 'primary',
});

const variantClasses: Record<Variant, string> = {
  primary: 'bg-blue-600 text-white hover:bg-blue-700',
  secondary: 'bg-gray-200 text-gray-900 hover:bg-gray-300',
  danger: 'bg-red-600 text-white hover:bg-red-700',
};
</script>
```

---

## 📁 Organização de Arquivos

### Backend (Laravel)
```
app/
├── Http/
│   ├── Controllers/          # Lógica de apresentação
│   │   └── Admin/           # Namespace para controllers admin
│   ├── Middleware/          # Middlewares customizados
│   ├── Requests/            # Form Requests (validações)
│   └── Resources/           # API Resources
├── Models/                  # Eloquent Models
├── Services/                # Lógica de negócio
└── Notifications/           # Notificações

database/
├── migrations/              # Migrações
├── seeders/                # Seeders
└── factories/              # Factories
```

### Frontend (Vue)
```
resources/js/
├── composables/            # Lógica reutilizável
│   ├── useAuth.ts
│   ├── useForm.ts
│   └── usePagination.ts
├── components/            # Componentes reutilizáveis
│   ├── Button.vue
│   ├── DataTable.vue
│   └── Modal.vue
├── layouts/              # Layouts
│   └── AppLayout.vue
├── pages/                # Páginas (rotas)
│   ├── auth/
│   ├── admin/
│   └── Dashboard.vue
├── lib/                  # Utilitários
│   ├── utils.ts
│   └── phone.ts
└── types/               # Tipos TypeScript
    └── index.d.ts
```

---

## 🧪 Testes

### Laravel (Pest/PHPUnit)

```php
test('can create user', function () {
    $data = [
        'first_name' => 'John',
        'last_name' => 'Doe',
        'email' => 'john@example.com',
        'password' => 'password123',
    ];

    $response = $this->post('/admin/users', $data);

    $response->assertRedirect('/admin/users');
    $this->assertDatabaseHas('users', [
        'email' => 'john@example.com',
    ]);
});
```

---

## 🔒 Segurança

### 1. Validação
- ✅ Sempre valide inputs no backend (Form Requests)
- ✅ Valide também no frontend (melhor UX)
- ✅ Sanitize HTML outputs

### 2. Autenticação/Autorização
- ✅ Use middleware para proteger rotas
- ✅ Verifique permissões nos controllers
- ✅ Use Gates e Policies quando necessário

### 3. CSRF
- ✅ Inertia.js já gerencia CSRF automaticamente
- ✅ Nunca desabilite proteção CSRF

### 4. SQL Injection
- ✅ Use Eloquent ORM
- ✅ Use prepared statements
- ❌ Nunca concatene SQL direto

---

## 📝 Documentação

### Comentários

#### ✅ Faça:
```php
/**
 * Store a newly created user.
 *
 * @param  StoreUserRequest  $request
 * @return \Illuminate\Http\RedirectResponse
 */
public function store(StoreUserRequest $request): RedirectResponse
```

#### ❌ Evite:
```php
// Cria usuário
public function store($request)
```

---

## 🚀 Performance

### Backend
- ✅ Use eager loading: `User::with('companies')->get()`
- ✅ Cache queries pesadas
- ✅ Use índices no banco
- ✅ Pagine resultados grandes

### Frontend
- ✅ Lazy load componentes: `defineAsyncComponent()`
- ✅ Use `v-show` para toggles frequentes
- ✅ Use `v-if` para renderização condicional
- ✅ Minimize re-renders desnecessários

---

## 📚 Recursos Adicionais

- [Laravel Documentation](https://laravel.com/docs)
- [Vue 3 Documentation](https://vuejs.org)
- [Inertia.js Documentation](https://inertiajs.com)
- [TypeScript Handbook](https://www.typescriptlang.org/docs/)
- [Tailwind CSS Documentation](https://tailwindcss.com/docs)

---

**Happy Coding! 🚀**
