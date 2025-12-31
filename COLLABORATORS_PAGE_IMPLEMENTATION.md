# Implementação - Página /admin/collaborators

## 📋 Funcionalidades Implementadas

### 1. ✅ Pesquisa com Enter/Blur
- **Enter**: Executa a busca imediatamente ao pressionar Enter
- **Blur**: Executa a busca ao sair do input, mas apenas se não foi feita busca nos últimos 300ms (evita duplicação com Enter)
- **Sem tempo real**: Não usa @input, evitando requisições desnecessárias
- **Persistência**: O valor da pesquisa persiste no input quando a página recarrega via `filters.q`

### 2. ✅ Page Size Selector (Default: 25)
- **Opções**: 10, 25, 50, 100, Todos (0)
- **Default**: 25 registros por página
- **Valor "Todos"**: Retorna 0 (sem paginação)
- **Comportamento**:
  - Quando "Todos" é selecionado, o controle de paginação é **desabilitado**
  - Quando outro valor é selecionado, paginação fica **habilitada**

### 3. ✅ Falsy Value Handling
- **Comparação segura**: Usa `>= 0` em vez de `||` para validar `perPage`
- **Garante que 0 não seja convertido**: O valor 0 (Todos) não é sobrescrito pelo default
- **Aplicado em todos os lugares**:
  - `filterPerPageValue` (computed)
  - `buildQuery()` function
  - Validações nos handlers

### 4. ✅ Estilo Padrão do Seletor
```vue
<select v-model="filters.perPage" @change="handlePerPageChange"
  class="form-select filter-control rounded px-3 py-2 border w-full sm:w-auto"
  :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }">
```
- **Classes**: `form-select filter-control rounded px-3 py-2 border w-full sm:w-auto`
- **Styles**: `background: '#262626'`, `color: '#818081'`, `borderColor: '#3a3a3a'`, `minWidth: '3.25rem'`
- **Compatível** com a página `/admin/invoices`

### 5. ✅ Backend Ajustado

#### CollaboratorController.php - Método `index()`
```php
public function index(Request $request)
{
    // Search filter com suporte a: id, name, email, phone, state
    if ($request->filled('q')) {
        $search = $request->input('q');
        $query->where(function ($q) use ($search) {
            $q->where('id', 'like', "%{$search}%")
                ->orWhere('first_name', 'like', "%{$search}%")
                ->orWhere('last_name', 'like', "%{$search}%")
                ->orWhere('email', 'like', "%{$search}%")
                ->orWhere('phone', 'like', "%{$search}%")
                ->orWhere('state', 'like', "%{$search}%");
        });
    }

    // perPage = 0 ou negativo retorna TODOS sem paginação
    $perPage = (int) $request->input('perPage', 25);
    
    if ($perPage <= 0) {
        // Retorna todos os registros
        $users = $query->get();
        // Meta data: last_page = 1, per_page = 0
    } else {
        // Paginação normal
        $users = $query->paginate($perPage);
    }
}
```

**Default**: `perPage = 25`

**Retorna**:
- `usersData`: Array de usuários
- `usersMeta`: Metadata com `current_page`, `last_page`, `per_page`, `total`, `from`, `to`
- `filters`: Objeto com filtros atuais (`q`, `perPage`)

## 🗂️ Arquivos Modificados

### 1. Frontend
**`resources/js/pages/admin/collaborators/index.vue`**
- Template: Adicionados filtros com seletor de page size e input de pesquisa
- Script: Implementada lógica de pesquisa com Enter/Blur, handlers de mudança de página, tratamento seguro de valores

### 2. Backend
**`app/Http/Controllers/Admin/CollaboratorController.php`**
- Completado método `index()` com assinatura correta
- Adicionado suporte a `perPage = 0` para retornar todos sem paginação
- Expandido search para incluir campos: `id`, `state`
- Retorna `filters` nos props para persistência

## 🎯 Detalhes Técnicos

### Frontend: Valor de perPage
```typescript
// Computed que garante o tipo correto
const filterPerPageValue = computed(() => {
  const val = filters.value.perPage
  return val !== undefined && val !== null && val !== ''
    ? parseInt(String(val))
    : 25
})
```

### Frontend: Build Query
```typescript
function buildQuery() {
  const data: Record<string, any> = {}
  // Usa >= 0 para permitir 0 (Todos)
  const perPageNum = filterPerPageValue.value >= 0 ? filterPerPageValue.value : 25
  data.perPage = perPageNum
  if (filters.value.q && String(filters.value.q).trim() !== '') {
    data.q = String(filters.value.q).trim()
  }
  return data
}
```

### Frontend: Paginação Condicional
```vue
<!-- Desabilitada quando perPage é 0 (Todos) -->
<div v-if="usersMeta.last_page > 1 && filterPerPageValue > 0" class="mt-4 flex justify-center">
  <PaginationControl 
    :meta="usersMeta"
    @pagechange="handlePageChange"
  />
</div>
```

## 📝 Fluxo de Busca

1. **Usuario digita** no input → Nada acontece
2. **Usuario aperta ENTER** → `handleSearchEnter()` executa busca imediatamente
3. **Usuario sai do input (blur)** → `handleSearchBlur()` verifica timestamp da última busca
   - Se > 300ms: Executa busca
   - Se <= 300ms: Nada (foi ENTER que executou)

## 🔄 Comportamento do "Todos"

1. Usuario seleciona "Todos" → `handlePerPageChange()` dispara
2. Backend recebe `perPage = 0`
3. Backend retorna `last_page = 1`, `per_page = 0` (todos os resultados)
4. Frontend: Condicional `filterPerPageValue > 0` avalia como **falso**
5. Paginação é **ocultada**

## ✅ Checklist de Validação

- [x] Pesquisa funciona com ENTER
- [x] Pesquisa funciona com BLUR (300ms delay)
- [x] Sem pesquisa em tempo real (@input)
- [x] Valor de pesquisa persiste ao recarregar
- [x] Seletor de page size com opções corretas
- [x] Default: 25
- [x] Opção "Todos" tem valor 0
- [x] Paginação desabilitada com "Todos"
- [x] Comparação `>= 0` em todas as validações de perPage
- [x] Estilo padrão aplicado
- [x] Backend ajustado para perPage = 0
- [x] Search funcional em: id, name, email, phone, state
- [x] Meta data retornada corretamente
