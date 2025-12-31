<template>
  <AppLayout>
    <Head title="Tentativas de Login" />

    <section class="p-4 md:p-6">
      <h1 class="text-2xl font-bold text-neutral-100 mb-6">Tentativas de Login</h1>

      <!-- Pesquisa simples -->
      <div class="flex items-center gap-3 mb-6">
        <input
          v-model="searchEmail"
          type="email"
          placeholder="Pesquisar por email..."
          class="pl-3 pr-3 py-2 rounded flex-1"
          :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
          @keyup.enter="loadAttempts(1)"
        />
        <select
          v-model="pageSize"
          @change="loadAttempts(1)"
          class="px-3 py-2 rounded"
          :style="{ background: '#262626', color: '#818081', borderColor: '#3a3a3a' }"
        >
          <option value="25">25</option>
          <option value="50">50</option>
          <option value="100">100</option>
        </select>
      </div>

      <!-- Stats -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Total</p>
          <p class="text-2xl font-bold text-neutral-100">{{ totalAttempts }}</p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Falhas (24h)</p>
          <p class="text-2xl font-bold text-red-400">{{ failuresLast24h }}</p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">Bloqueadas</p>
          <p class="text-2xl font-bold text-yellow-400">{{ lockedAccountsCount }}</p>
        </div>
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-4">
          <p class="text-neutral-400 text-sm">IPs Suspeitos</p>
          <p class="text-2xl font-bold text-orange-400">{{ suspiciousIPsCount }}</p>
        </div>
      </div>

      <!-- Tabela -->
      <div class="border border-neutral-700 rounded-md overflow-hidden">
        <div v-if="loading" class="text-center py-8 text-neutral-400 bg-neutral-900">
          <p>Carregando...</p>
        </div>
        <div v-else-if="attempts.length === 0" class="text-center py-8 text-neutral-400 bg-neutral-900">
          <p>Nenhuma tentativa encontrada</p>
        </div>
        <div v-else class="overflow-x-auto">
          <table class="w-full text-sm">
            <thead class="bg-neutral-800 text-neutral-200 border-b border-neutral-700">
              <tr>
                <th class="px-4 py-3 text-left">Email</th>
                <th class="px-4 py-3 text-left">IP</th>
                <th class="px-4 py-3 text-left">Status</th>
                <th class="px-4 py-3 text-left">Bloqueio</th>
                <th class="px-4 py-3 text-left">Motivo</th>
                <th class="px-4 py-3 text-left">Data/Hora</th>
                <th class="px-4 py-3 text-center">Ações</th>
              </tr>
            </thead>
            <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
              <tr
                v-for="attempt in attempts"
                :key="attempt.id"
                class="hover:bg-neutral-800 transition"
              >
                <td class="px-4 py-3">{{ attempt.email }}</td>
                <td class="px-4 py-3 text-neutral-300 font-mono text-xs">{{ attempt.ip_address }}</td>
                <td class="px-4 py-3">
                  <span v-if="attempt.success" class="px-2 py-1 bg-green-900/30 text-green-300 rounded text-xs border border-green-700">
                    ✓ Sucesso
                  </span>
                  <span v-else class="px-2 py-1 bg-red-900/30 text-red-300 rounded text-xs border border-red-700">
                    ✗ Falha
                  </span>
                </td>
                <td class="px-4 py-3">
                  <span v-if="!attempt.locked_until" class="text-neutral-500">—</span>
                  <span v-else-if="attempt.lockout_type === 'soft'" class="px-2 py-1 bg-yellow-900/30 text-yellow-300 rounded text-xs border border-yellow-700">
                    15 min
                  </span>
                  <span v-else-if="attempt.lockout_type === 'hard'" class="px-2 py-1 bg-red-900/30 text-red-300 rounded text-xs border border-red-700">
                    24h
                  </span>
                </td>
                <td class="px-4 py-3 text-neutral-400 text-xs">{{ attempt.reason || '—' }}</td>
                <td class="px-4 py-3 text-neutral-400 text-xs">{{ formatDateTime(attempt.attempted_at) }}</td>
                <td class="px-4 py-3 text-center">
                  <div class="flex items-center justify-center gap-2">
                    <button
                      @click="unlockAccount(attempt.email)"
                      :disabled="unlockingEmails.includes(attempt.email)"
                      class="px-2 py-1 bg-white text-black rounded text-xs border border-neutral-300 hover:bg-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                      {{ unlockingEmails.includes(attempt.email) ? '...' : 'Desbloquear' }}
                    </button>
                    <button
                      @click="clearAttempts(attempt.email)"
                      :disabled="clearingEmails.includes(attempt.email)"
                      class="px-2 py-1 bg-white text-black rounded text-xs border border-neutral-300 hover:bg-neutral-100 disabled:opacity-50 disabled:cursor-not-allowed transition cursor-pointer"
                    >
                      {{ clearingEmails.includes(attempt.email) ? '...' : 'Limpar' }}
                    </button>
                  </div>
                </td>
              </tr>
            </tbody>
          </table>
        </div>
      </div>

      <!-- Paginação -->
      <div v-if="meta && meta.last_page > 1" class="mt-6 flex flex-col sm:flex-row justify-between items-center gap-4">
        <p class="text-neutral-400 text-sm">
          Exibindo {{ meta.from }} a {{ meta.to }} de {{ meta.total }}
        </p>
        <div class="flex gap-2">
          <button
            @click="previousPage"
            :disabled="meta.current_page === 1"
            class="px-3 py-2 bg-white text-black rounded border border-neutral-300 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-100 transition cursor-pointer"
          >
            ← Anterior
          </button>
          <span class="text-neutral-400 px-3 py-2">{{ meta.current_page }} de {{ meta.last_page }}</span>
          <button
            @click="nextPage"
            :disabled="meta.current_page === meta.last_page"
            class="px-3 py-2 bg-white text-black rounded border border-neutral-300 disabled:opacity-50 disabled:cursor-not-allowed hover:bg-neutral-100 transition cursor-pointer"
          >
            Próxima →
          </button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage, router } from '@inertiajs/vue3'
import { ref, computed, watch } from 'vue'

const page = usePage()

// Reactive state
const attempts = ref<any[]>([])
const meta = ref<any>(null)
const loading = ref(false)
const searchEmail = ref('')
const pageSize = ref('25')
const unlockingEmails = ref<string[]>([])
const clearingEmails = ref<string[]>([])

// Computed stats
const totalAttempts = computed(() => meta.value?.total || 0)
const failuresLast24h = computed(() => {
  const cutoff = new Date(Date.now() - 24 * 60 * 60 * 1000)
  return attempts.value.filter(a => !a.success && new Date(a.attempted_at) > cutoff).length
})
const lockedAccountsCount = computed(() => {
  const locked = new Set(attempts.value.filter(a => a.locked_until && new Date(a.locked_until) > new Date()).map(a => a.email))
  return locked.size
})
const suspiciousIPsCount = computed(() => {
  const ips = new Map<string, number>()
  attempts.value.forEach(a => {
    ips.set(a.ip_address, (ips.get(a.ip_address) || 0) + 1)
  })
  return Array.from(ips.values()).filter(count => count >= 5).length
})

// Methods
async function loadAttempts(pageNum: number = 1) {
  loading.value = true
  try {
    const params = new URLSearchParams({
      page: String(pageNum),
      email: searchEmail.value,
    })

    const response = await fetch(`/admin/login-attempts?${params}`)
    const data = await response.json()

    attempts.value = data.data || []
    meta.value = {
      current_page: data.current_page,
      last_page: data.last_page,
      total: data.total,
      from: data.from,
      to: data.to,
      per_page: data.per_page,
    }
  } catch (error) {
    console.error('Erro ao carregar tentativas:', error)
    alert('Erro ao carregar dados')
  } finally {
    loading.value = false
  }
}

async function unlockAccount(email: string) {
  if (!confirm(`Desbloquear conta "${email}"?`)) return

  unlockingEmails.value.push(email)
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const response = await fetch('/admin/security/unlock-account', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify({ email }),
    })

    const data = await response.json()
    if (response.ok) {
      alert(data.message)
      await loadAttempts(meta.value?.current_page || 1)
    } else {
      alert('Erro: ' + (data.message || 'Erro desconhecido'))
    }
  } catch (error) {
    console.error('Erro ao desbloquear:', error)
    alert('Erro ao desbloquear conta')
  } finally {
    unlockingEmails.value = unlockingEmails.value.filter(e => e !== email)
  }
}

async function clearAttempts(email: string) {
  if (!confirm(`Limpar todas as tentativas de "${email}"?`)) return

  clearingEmails.value.push(email)
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const response = await fetch('/admin/security/clear-attempts', {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
      },
      body: JSON.stringify({ email }),
    })

    const data = await response.json()
    if (response.ok) {
      alert(data.message)
      await loadAttempts(meta.value?.current_page || 1)
    } else {
      alert('Erro: ' + (data.message || 'Erro desconhecido'))
    }
  } catch (error) {
    console.error('Erro ao limpar:', error)
    alert('Erro ao limpar tentativas')
  } finally {
    clearingEmails.value = clearingEmails.value.filter(e => e !== email)
  }
}

function nextPage() {
  if (meta.value && meta.value.current_page < meta.value.last_page) {
    loadAttempts(meta.value.current_page + 1)
  }
}

function previousPage() {
  if (meta.value && meta.value.current_page > 1) {
    loadAttempts(meta.value.current_page - 1)
  }
}

function formatDateTime(date: string) {
  return new Date(date).toLocaleString('pt-BR')
}

// Load on mount
loadAttempts(1)
</script>
