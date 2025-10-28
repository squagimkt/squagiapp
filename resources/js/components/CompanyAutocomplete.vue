<template>
  <div class="relative" ref="containerRef">
    <label v-if="label" class="block text-sm text-neutral-300 mb-1">
      {{ label }}
    </label>
    
    <input
      ref="inputRef"
      v-model="searchQuery"
      type="text"
      :placeholder="placeholder"
      class="w-full p-2 rounded bg-neutral-800 text-neutral-100 focus:outline-none focus:ring-2 focus:ring-blue-500"
      @focus="handleFocus"
      @input="handleInput"
      @keydown="handleKeydown"
    />

    <!-- Dropdown list -->
    <div
      v-if="showDropdown && filteredItems.length > 0"
      class="absolute z-10 w-full mt-1 bg-neutral-800 border border-neutral-700 rounded-lg shadow-lg max-h-60 overflow-y-auto"
    >
      <div
        v-for="(item, index) in filteredItems"
        :key="item.id"
        :class="[
          'px-4 py-2 cursor-pointer transition-colors',
          index === selectedIndex
            ? 'bg-blue-600 text-white'
            : 'text-neutral-100 hover:bg-neutral-700'
        ]"
        @click="selectItem(item)"
        @mouseenter="selectedIndex = index"
      >
        <span class="text-neutral-400 text-xs mr-2">#{{ item.id }}</span>
        <span>{{ item.name }}</span>
      </div>
    </div>

    <!-- No results message -->
    <div
      v-if="showDropdown && searchQuery && filteredItems.length === 0"
      class="absolute z-10 w-full mt-1 bg-neutral-800 border border-neutral-700 rounded-lg shadow-lg px-4 py-3 text-neutral-400 text-sm"
    >
      Nenhuma empresa encontrada
    </div>

    <!-- Selected company display -->
    <div
      v-if="selectedCompany"
      class="mt-2 flex items-center justify-between px-3 py-2 bg-neutral-800 rounded border border-neutral-700"
    >
      <div class="flex items-center gap-2">
        <span class="text-neutral-400 text-xs">#{{ selectedCompany.id }}</span>
        <span class="text-neutral-100">{{ selectedCompany.name }}</span>
      </div>
      <button
        type="button"
        @click="clearSelection"
        class="text-neutral-400 hover:text-red-500 transition-colors"
      >
        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
        </svg>
      </button>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onBeforeUnmount, watch } from 'vue';
import type { Company } from '@/types';

interface Props {
  label?: string;
  placeholder?: string;
  modelValue?: Company | null;
}

const props = withDefaults(defineProps<Props>(), {
  label: '',
  placeholder: 'Digite para buscar...',
  modelValue: null,
});

const emit = defineEmits<{
  'update:modelValue': [value: Company | null];
  'select': [company: Company];
}>();

const containerRef = ref<HTMLElement | null>(null);
const inputRef = ref<HTMLInputElement | null>(null);
const searchQuery = ref('');
const showDropdown = ref(false);
const selectedIndex = ref(0);
const companies = ref<Company[]>([]);
const isLoading = ref(false);
const selectedCompany = ref<Company | null>(props.modelValue);

// Watch for external changes to modelValue
watch(() => props.modelValue, (newValue) => {
  selectedCompany.value = newValue;
  if (newValue) {
    searchQuery.value = '';
  }
});

// Filtered items based on search query
const filteredItems = computed(() => {
  if (!searchQuery.value.trim()) {
    return companies.value;
  }

  const query = searchQuery.value.toLowerCase().trim();
  
  return companies.value.filter(company => {
    // Search by ID (exact match or starts with)
    const idMatch = company.id.toString().includes(query);
    
    // Search by name (contains)
    const nameMatch = company.name.toLowerCase().includes(query);
    
    return idMatch || nameMatch;
  });
});

// Fetch companies from API
async function fetchCompanies() {
  isLoading.value = true;
  try {
    const response = await fetch('/admin/companies?perPage=100', {
      headers: {
        'Accept': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    });
    
    if (response.ok) {
      const data = await response.json();
      console.log('Dados recebidos da API:', data);
      
      // O controller agora retorna { data: [...], meta: {...} } para requisições JSON
      if (Array.isArray(data.data)) {
        companies.value = data.data;
        console.log('Empresas carregadas:', companies.value.length);
      } else {
        console.warn('Formato de dados inesperado:', data);
        companies.value = [];
      }
    } else {
      console.error('Erro na resposta:', response.status, response.statusText);
    }
  } catch (error) {
    console.error('Erro ao buscar empresas:', error);
  } finally {
    isLoading.value = false;
  }
}

function handleFocus() {
  showDropdown.value = true;
  selectedIndex.value = 0;
}

function handleInput() {
  showDropdown.value = true;
  selectedIndex.value = 0;
}

function handleKeydown(event: KeyboardEvent) {
  if (!showDropdown.value) return;

  switch (event.key) {
    case 'ArrowDown':
      event.preventDefault();
      selectedIndex.value = Math.min(selectedIndex.value + 1, filteredItems.value.length - 1);
      break;
    case 'ArrowUp':
      event.preventDefault();
      selectedIndex.value = Math.max(selectedIndex.value - 1, 0);
      break;
    case 'Enter':
      event.preventDefault();
      if (filteredItems.value[selectedIndex.value]) {
        selectItem(filteredItems.value[selectedIndex.value]);
      }
      break;
    case 'Escape':
      showDropdown.value = false;
      break;
  }
}

function selectItem(item: Company) {
  selectedCompany.value = item;
  searchQuery.value = '';
  showDropdown.value = false;
  emit('update:modelValue', item);
  emit('select', item);
  inputRef.value?.blur();
}

function clearSelection() {
  selectedCompany.value = null;
  searchQuery.value = '';
  emit('update:modelValue', null);
}

function handleClickOutside(event: MouseEvent) {
  if (containerRef.value && !containerRef.value.contains(event.target as Node)) {
    showDropdown.value = false;
  }
}

onMounted(() => {
  fetchCompanies();
  document.addEventListener('click', handleClickOutside);
});

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside);
});

// Expose focus method for parent component
defineExpose({
  focus: () => inputRef.value?.focus(),
});
</script>
