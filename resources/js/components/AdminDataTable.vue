<template>
  <div class="w-full">
    <!-- toast for copy feedback (icon + message + progress) -->
    <div v-if="toast.show" class="fixed top-4 right-4 z-50">
      <div class="max-w-md w-auto px-4 py-3 rounded bg-green-500 text-white text-sm shadow flex items-start gap-3">
        <div class="flex-shrink-0 mt-0.5">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" :stroke-width="1.5" stroke="currentColor" class="h-6 w-6 text-white">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
          </svg>
        </div>
        <div class="flex-1">
          <div class="flex items-center justify-between">
            <div class="truncate font-medium">{{ toast.msg }}</div>
            <button @click="hideToast" aria-label="Fechar" class="ml-4 text-white/90 hover:text-white">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 011.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd" />
              </svg>
            </button>
          </div>
          <div class="mt-2 h-2 w-full bg-white/20 rounded overflow-hidden">
            <div class="h-2 bg-white" :style="{ width: toast.progressWidth, transitionDuration: toast.duration + 'ms' }"></div>
          </div>
        </div>
      </div>
    </div>
    <!-- Controls: per-page, search, actions -->
    <div class="flex items-center justify-between gap-3 mb-4">
      <!-- left: select + input (take available space) -->
      <div class="flex items-center gap-3 flex-1">
        <select 
          v-model="localPerPage" 
          @change="changePerPage" 
          class="form-select filter-control rounded px-3 py-2"
          :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a', minWidth: '3.25rem' }"
        >
          <option v-for="opt in perPageOptions" :key="opt" :value="opt">{{ opt }}</option>
        </select>

        <div class="relative flex-1">
          <input 
            v-model="localQuery" 
            @input="onSearch"
            placeholder="Pesquisar" 
            class="pl-3 pr-3 py-2 rounded filter-control w-full md:w-50" 
            :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
          />
          <div v-if="isSearching" class="absolute right-3 top-1/2 -translate-y-1/2">
            <div class="w-4 h-4 border-2 border-neutral-300 border-t-neutral-600 rounded-full animate-spin"></div>
          </div>
        </div>
      </div>

      <!-- desktop actions (visible on md+) -->
      <div class="hidden md:flex items-center gap-2 justify-end">
        <button v-if="!showRole" @click="$emit('companies')" class="px-3 py-2 bg-white text-black rounded border border-neutral-300 cursor-pointer">Empresas</button>
        <button @click="$emit('new')" class="px-3 py-2 bg-white text-black rounded border border-neutral-300 cursor-pointer">Novo</button>
      </div>

      <!-- mobile menu (three dots) aligned to right on small screens -->
      <div class="md:hidden relative" ref="mobileMenuRoot">
        <button @click.stop="showMobileMenu = !showMobileMenu" class="three-dots-btn px-2 py-1 rounded text-neutral-200 cursor-pointer focus:outline-none" aria-label="menu">
          <!-- three dots icon -->
          <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
            <circle cx="10" cy="4" r="1.8" />
            <circle cx="10" cy="10" r="1.8" />
            <circle cx="10" cy="16" r="1.8" />
          </svg>
        </button>
        <div v-if="showMobileMenu" class="absolute right-0 mt-2 w-40 bg-neutral-900 border border-neutral-700 rounded shadow-md z-50">
          <button v-if="!showRole" @click="$emit('companies'); showMobileMenu = false" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Empresas</button>
          <button @click="$emit('new'); showMobileMenu = false" class="w-full text-left px-3 py-2 hover:bg-neutral-800">Novo</button>
        </div>
      </div>
    </div>

  <!-- Desktop table -->
  <div class="hidden sm:block overflow-visible rounded-md border border-neutral-700">
      <table class="min-w-full divide-y divide-neutral-700">
        <thead class="bg-neutral-800 text-neutral-200">
          <tr>
            <th class="px-4 py-3 text-left">ID</th>
            <th class="px-4 py-3 text-left">Nome</th>
            <th class="px-4 py-3 text-left">E-mail</th>
            <th class="px-4 py-3 text-left">WhatsApp</th>
            <th class="px-4 py-3 text-left">{{ showRole ? 'Cargo' : 'Empresa' }}</th>
            <th class="px-4 py-3 text-left">Status</th>
          </tr>
        </thead>
        <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
          <tr v-for="item in items" :key="item.id" class="hover:bg-neutral-800">
            <td class="px-4 py-3 align-top">
              <button type="button" @click="copyToClipboard(String(item.id))" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.id }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.first_name }} {{ item.last_name || '' }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ item.email }}
              </button>
            </td>
            <td class="px-4 py-3 align-top">
              <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-left w-full text-neutral-100 cursor-pointer">
                {{ formatPhone(item.phone) || '' }}
              </button>
            </td>
            <td class="px-4 py-3 align-top relative">
              <!-- Mostrar cargo se showRole for true -->
              <div v-if="showRole && item.role">
                <span :class="getRoleBadgeClass(item.role)">
                  {{ getRoleLabel(item.role) }}
                </span>
              </div>
              <!-- Mostrar empresas se showRole for false -->
              <div v-else-if="item.companies && item.companies.length > 0" class="relative">
                <div class="flex items-center cursor-pointer" @click.stop="toggleCompanyDropdown(item.id)">
                  <span>{{ item.companies[0].name }}</span>
                  <span v-if="item.companies.length > 1" class="ml-1">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                      <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                    </svg>
                  </span>
                </div>
                <div v-if="openCompanyDropdown === item.id && item.companies.length > 0" 
                     class="absolute z-50 mt-1 w-48 bg-neutral-800 border border-neutral-700 rounded shadow-lg">
                  <div v-for="company in item.companies" 
                       :key="company.id"
                       class="px-4 py-2 hover:bg-neutral-700 cursor-pointer"
                       @click="goToCompany(company.id)">
                    {{ company.name }}
                  </div>
                </div>
              </div>
              <span v-else>-</span>
            </td>
            <td class="px-4 py-3 align-top">
              <label class="inline-flex items-center space-x-2 cursor-pointer">
                <input type="checkbox" :checked="displayedStatus(item) == 1" @change="toggleStatus(item)" class="sr-only" />
                <span :class="['w-12 h-6 rounded-full transition-colors inline-flex items-center p-0.5', displayedStatus(item)==1 ? 'bg-green-500' : 'bg-neutral-700']">
                  <span :class="['block w-5 h-5 bg-white rounded-full transform transition-transform', displayedStatus(item)==1 ? 'translate-x-6' : 'translate-x-0']"></span>
                </span>
              </label>
            </td>
          </tr>
        </tbody>
      </table>
    </div>

    <!-- Mobile cards -->
    <div class="sm:hidden space-y-4">
      <div v-for="item in items" :key="item.id" class="p-4 bg-neutral-900 rounded-lg border border-neutral-800 shadow-sm">
        <div class="flex justify-between items-start">
          <div>
            <div class="text-sm text-neutral-300">ID: <button type="button" @click="copyToClipboard(String(item.id))" class="text-neutral-100 font-medium">{{ item.id }}</button></div>
            <div class="text-sm text-neutral-300">Nome: <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-neutral-100 font-medium">{{ item.first_name }} {{ item.last_name || '' }}</button></div>
            <div class="text-sm text-neutral-300">E-mail: <button type="button" @click="$emit('rowclick', { id: item.id })" class="text-neutral-100 font-medium">{{ item.email }}</button></div>
            <div class="text-sm text-neutral-300">Estabelecimentos:
              <div class="text-neutral-100 font-medium inline-block ml-1 relative">
                <button type="button" class="flex items-center gap-1" @click.stop="toggleCompanyDropdown(item.id)">
                  <span>{{ (item.companies && item.companies.length>0) ? item.companies[0].name : '-' }}</span>
                  <svg v-if="item.companies && item.companies.length > 1" xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z" clip-rule="evenodd" />
                  </svg>
                </button>
                <div v-if="openCompanyDropdown === item.id && item.companies && item.companies.length > 0" class="absolute right-0 mt-1 w-40 bg-neutral-800 border border-neutral-700 rounded shadow-lg z-50">
                  <div v-for="company in item.companies" :key="company.id" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer" @click="goToCompany(company.id)">
                    {{ company.name }}
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="ml-3">
            <label class="inline-flex items-center space-x-2 cursor-pointer">
              <input type="checkbox" :checked="displayedStatus(item) == 1" @change="toggleStatus(item)" class="sr-only" />
              <span :class="['w-12 h-6 rounded-full transition-colors inline-flex items-center p-0.5', displayedStatus(item)==1 ? 'bg-green-500' : 'bg-neutral-700']">
                <span :class="['block w-5 h-5 bg-white rounded-full transform transition-transform', displayedStatus(item)==1 ? 'translate-x-6' : 'translate-x-0']"></span>
              </span>
            </label>
          </div>
        </div>
      </div>
    </div>

    <!-- Pagination -->
    <div class="mt-4 flex flex-col items-center justify-center gap-2">
      <nav class="flex items-center gap-1" aria-label="Pagination">
        <button 
          :disabled="meta.current_page <= 1"
          @click="gotoPage(meta.current_page - 1)"
          class="px-2 py-1 bg-neutral-800 text-neutral-200 rounded-l hover:bg-neutral-700 disabled:opacity-50 disabled:hover:bg-neutral-800 cursor-pointer disabled:cursor-not-allowed"
        >
          «
        </button>

        <template v-for="p in pagesToShow" :key="p">
          <button
            @click="gotoPage(p)"
            :class="['px-3 py-1 hover:bg-neutral-700 cursor-pointer', meta.current_page === p ? 'bg-blue-600 text-white' : 'bg-neutral-800 text-neutral-200']"
          >
            {{ p }}
          </button>
        </template>

        <button 
          :disabled="meta.current_page >= meta.last_page"
          @click="gotoPage(meta.current_page + 1)"
          class="px-2 py-1 bg-neutral-800 text-neutral-200 rounded-r hover:bg-neutral-700 disabled:opacity-50 disabled:hover:bg-neutral-800 cursor-pointer disabled:cursor-not-allowed"
        >
          »
        </button>
      </nav>

      <div class="text-sm text-neutral-400" v-if="meta.total">
        Mostrando {{ meta.from }}-{{ meta.to }} de {{ meta.total }} registros
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, computed, watch, reactive, onMounted, onBeforeUnmount } from 'vue'
import { router } from '@inertiajs/vue3'
import formatPhone from '@/lib/phone'

const props = defineProps({
  items: { type: Array as () => Array<any>, default: () => [] },
  meta: { 
    type: Object as () => any, 
    default: () => ({ 
      current_page: 1, last_page: 1, from: 0, to: 0, total: 0, per_page: 10
    })
  },
  perPageOptions: { type: Array as () => number[], default: () => [10,25,50] },
  initialQuery: { type: String, default: '' },
  initialPerPage: { type: Number, default: 10 },
  showRole: { type: Boolean, default: false }, // nova prop para mostrar cargo ao invés de empresa
})

const emit = defineEmits(['new','companies','toggle','rowclick','search','perpage','pagechange'])

const localQuery = ref(props.initialQuery ?? '')
const localPerPage = ref(Number(props.initialPerPage) || 10)
const searchTimeout = ref<ReturnType<typeof setTimeout> | null>(null)
const isSearching = ref(false)
const toggledStates = reactive<Record<string, number>>({})
const showMobileMenu = ref(false)
const openCompanyDropdown = ref<number | null>(null)

// toast state for copy feedback
const toast = ref({ show: false, msg: '', progressWidth: '100%', duration: 1500 })
let toastTimeout: ReturnType<typeof setTimeout> | null = null


const items = computed(() => props.items || [])
const meta = computed(() => ({
  current_page: props.meta?.current_page ?? props.meta?.meta?.current_page ?? 1,
  last_page: props.meta?.last_page ?? props.meta?.meta?.last_page ?? 1,
  total: props.meta?.total ?? props.meta?.meta?.total ?? 0,
  from: props.meta?.from ?? props.meta?.meta?.from ?? 0,
  to: props.meta?.to ?? props.meta?.meta?.to ?? 0,
  per_page: props.meta?.per_page ?? props.meta?.meta?.per_page ?? 10
}))

watch(() => props.initialQuery, (newValue) => {
  if (newValue !== localQuery.value) localQuery.value = newValue ?? ''
})

watch(() => props.initialPerPage, (newValue) => {
  const numValue = Number(newValue)
  if (numValue !== localPerPage.value) localPerPage.value = numValue || 10
})

function copyToClipboard(value: string) {
  if (!value) return
  if (window.navigator && navigator.clipboard && navigator.clipboard.writeText) {
    navigator.clipboard.writeText(value).then(() => {
      showToast('ID copiado')
    }).catch(() => {
      fallbackCopy(value)
      showToast('ID copiado')
    })
  } else {
    fallbackCopy(value)
    showToast('ID copiado')
  }
}

function fallbackCopy(val: string) {
  const ta = document.createElement('textarea')
  ta.value = val
  ta.setAttribute('readonly', '')
  ta.style.position = 'absolute'
  ta.style.left = '-9999px'
  document.body.appendChild(ta)
  ta.select()
  try { document.execCommand('copy') } catch (e) {}
  document.body.removeChild(ta)
}

function showToast(message: string, ms = 1500) {
  if (toastTimeout) { clearTimeout(toastTimeout); toastTimeout = null }
  toast.value.msg = message
  toast.value.duration = ms
  toast.value.progressWidth = '100%'
  toast.value.show = true
  setTimeout(() => { toast.value.progressWidth = '0%' }, 10)
  toastTimeout = setTimeout(() => { toast.value.show = false; toastTimeout = null }, ms)
}

function hideToast() {
  if (toastTimeout) { clearTimeout(toastTimeout); toastTimeout = null }
  toast.value.show = false
}

// Emit events instead of performing navigation here. Page component will fetch data.
function onSearch() {
  if (searchTimeout.value) clearTimeout(searchTimeout.value)
  searchTimeout.value = setTimeout(() => {
    // inform parent to search (reset to page 1)
    emit('search', { q: localQuery.value })
  }, 300)
}

function gotoPage(page: number) {
  if (!page || page < 1) return
  
  // CORREÇÃO: Enviar a nova página, query e perPage
  emit('pagechange', { 
    page: page,
    q: localQuery.value,      // Adiciona o termo de pesquisa atual
    perPage: localPerPage.value // Adiciona o perPage atual
  })
}

function changePerPage() {
  const n = Number(localPerPage.value) || 10
  emit('perpage', n)
}

function displayedStatus(item:any) { return toggledStates[item.id] ?? item.status }
function toggleStatus(item:any) { 
  const newStatus = displayedStatus(item) === 1 ? 0 : 1
  toggledStates[item.id] = newStatus
  emit('toggle', { id: item.id, status: newStatus })
}

function getRoleLabel(role: string): string {
  switch (role) {
    case 'admin':
      return 'Administrador'
    case 'colab':
      return 'Colaborador'
    default:
      return role
  }
}

function getRoleBadgeClass(role: string): string {
  switch (role) {
    case 'admin':
      return 'px-2 py-1 bg-purple-900 text-purple-200 rounded text-xs font-semibold'
    case 'colab':
      return 'px-2 py-1 bg-blue-900 text-blue-200 rounded text-xs font-semibold'
    default:
      return 'px-2 py-1 bg-gray-700 text-gray-200 rounded text-xs font-semibold'
  }
}

// Páginas visíveis
const pagesToShow = computed(() => {
  const total = meta.value.last_page
  const current = meta.value.current_page
  if (total <= 7) return Array.from({ length: total }, (_, i) => i + 1)
  const pages = [1]
  if (current > 3) pages.push(current - 1, current, current + 1)
  pages.push(total)
  return Array.from(new Set(pages)).filter(p => p > 0 && p <= total)
})

// close mobile menu when clicking outside
const mobileMenuRoot = ref<HTMLElement | null>(null)
function onDocumentClick(e: Event) {
  try {
    const target = e.target as Node
    const path = (e as any).composedPath ? (e as any).composedPath() as EventTarget[] : null

    // handle mobile menu
    const rootEl = mobileMenuRoot.value
    const clickedInsideMenu = rootEl && (path ? path.indexOf(rootEl) !== -1 : rootEl.contains(target))
    if (!clickedInsideMenu) showMobileMenu.value = false

    // close any open company dropdown on outside clicks; opening uses @click.stop so this won't run on the open click
    if (openCompanyDropdown.value !== null) {
      // we don't track per-dropdown roots; close on any outside click
      openCompanyDropdown.value = null
    }
  } catch (err) {
    // ignore
  }
}

function toggleCompanyDropdown(id: number | null) {
  if (openCompanyDropdown.value === id) {
    openCompanyDropdown.value = null
  } else {
    openCompanyDropdown.value = id
  }
}

function goToCompany(id: number | null) {
  if (!id && id !== 0) return
  // close dropdown then navigate
  openCompanyDropdown.value = null
  router.visit(`/admin/companies/${id}/view`)
}

onMounted(() => document.addEventListener('click', onDocumentClick, true))
onBeforeUnmount(() => document.removeEventListener('click', onDocumentClick, true))
</script>

<style scoped>
input.sr-only { position: absolute; width: 1px; height: 1px; padding: 0; margin: -1px; overflow: hidden; clip: rect(0,0,0,0); white-space: nowrap; border: 0 }
/* filter control custom colors */
.filter-control {
  border-width: 1px;
  border-style: solid;
}
.filter-control::placeholder {
  color: #818081;
  opacity: 1;
}
/* three dots button: transparent background, no box, aligned with header */
.three-dots-btn {
  background: transparent !important;
  box-shadow: none !important;
}
.three-dots-btn:hover {
  background: transparent !important;
}
.three-dots-btn:focus {
  outline: none !important;
  box-shadow: none !important;
}
</style>
