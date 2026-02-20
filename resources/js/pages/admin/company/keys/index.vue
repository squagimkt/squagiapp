<template>
  <AppLayout>
    <Head :title="`Senhas — ${company.name || '—'}`" />

    <CompanyLayout :company="company" current="keys">
      <section class="px-3 sm:px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex flex-col sm:flex-row items-start sm:items-center justify-between gap-3 mb-5">
          <h1 class="text-base sm:text-lg md:text-xl font-semibold text-white mb-1 pt-1">Credenciais</h1>

          <Link
            as="button"
            :href="`/admin/companies/${company.id}/keys/create`"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Nova
          </Link>
        </div>

        <!-- Empty state -->
        <div v-if="keys.data.length === 0" class="bg-neutral-900 border border-neutral-800 rounded p-8 text-center">
          <p class="text-neutral-400 mb-4">Nenhuma credencial cadastrada</p>
          <Link
            as="button"
            :href="`/admin/companies/${company.id}/keys/create`"
            class="w-full sm:w-auto px-3 sm:px-4 py-2 bg-white hover:bg-neutral-100 text-black rounded cursor-pointer transition-colors text-xs sm:text-sm font-medium flex-shrink-0"
          >
            Criar primeira credencial
          </Link>
        </div>

        <!-- Keys Cards -->
        <div v-else class="space-y-4">
          <div v-for="key in keys.data" :key="key.id" class="bg-neutral-900 border border-neutral-800 rounded-lg p-3 sm:p-4 hover:border-neutral-700 transition-colors">
            <!-- Card Header -->
            <div class="flex flex-col sm:flex-row items-start justify-between mb-4 gap-2 sm:gap-3">
              <div class="flex-1 min-w-0">
                <p class="text-white font-semibold text-sm sm:text-base md:text-base truncate cursor-pointer hover:underline transition-all" @click="openLinkInNewTab(key)">{{ key.host }}</p>
                <span :class="['px-2 py-1 rounded text-xs font-medium inline-block mt-2', getTypeBadgeClass(key.type)]">
                  {{ getTypeLabel(key.type) }}
                </span>
              </div>
              <div class="flex gap-2 flex-shrink-0">
                <button
                  @click="openCopyModal(key)"
                  class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-white transition-colors active:bg-neutral-800 rounded"
                  title="Copiar credenciais"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                  </svg>
                </button>
                <Link
                  :href="`/admin/companies/${company.id}/keys/${key.id}/edit`"
                  class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-white transition-colors active:bg-neutral-800 rounded"
                  title="Editar"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
                  </svg>
                </Link>
                <button
                  @click="deleteKey(key)"
                  class="p-2 sm:px-2 sm:py-1.5 text-neutral-300 hover:text-red-400 transition-colors active:bg-neutral-800 rounded"
                  title="Deletar"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 sm:w-5 sm:h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                  </svg>
                </button>
              </div>
            </div>

            <!-- Card Info -->
            <div class="space-y-3 mb-4 text-xs sm:text-sm text-neutral-400 border-t border-neutral-800 pt-4">
              <div v-if="key.type === 'simple' || key.type === 'ftps' || key.type === 'ssh' || key.type === 'smtp' || key.type === 'database'">
                <p v-if="key.port" class="break-all mb-2"><span class="text-neutral-300 font-medium">Porta:</span> <span class="text-neutral-200">{{ key.port }}</span></p>
                <p class="break-all mb-3"><span class="text-neutral-300 font-medium">Usuário:</span> <span class="text-neutral-200">{{ key.login }}</span></p>
                <div class="flex flex-col sm:flex-row sm:items-center gap-2">
                  <span class="text-neutral-300 font-medium">Senha:</span>
                  <div class="flex items-center gap-2 flex-wrap">
                    <span class="text-neutral-200 font-mono text-xs sm:text-sm break-all">{{ unlockedKeys.includes(key.id) ? (getUnlockedPassword(key.id) || '••••••••••') : '••••••••••' }}</span>
                    <div class="flex gap-1 flex-shrink-0">
                      <button
                        v-if="unlockedKeys.includes(key.id)"
                        @click="copyToClipboard(getUnlockedPassword(key.id))"
                        class="p-1.5 text-neutral-300 hover:text-blue-400 transition-colors duration-300 active:bg-neutral-800 rounded"
                        title="Copiar"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                        </svg>
                      </button>
                      <button
                        @click="unlockedKeys.includes(key.id) ? lockKey(key.id) : openAuthModal(key)"
                        @mouseenter="hoveredKeyId = key.id"
                        @mouseleave="hoveredKeyId = null"
                        class="p-1.5 text-neutral-300 hover:text-blue-400 transition-colors duration-300 active:bg-neutral-800 rounded"
                        :title="unlockedKeys.includes(key.id) ? 'Trancar' : 'Ver credencial'"
                      >
                        <!-- Closed Lock -->
                        <svg v-if="!unlockedKeys.includes(key.id) && hoveredKeyId !== key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-all duration-300">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                        <!-- Open Lock (on hover or unlocked) -->
                        <svg v-if="unlockedKeys.includes(key.id) || hoveredKeyId === key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 transition-all duration-300">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                        </svg>
                      </button>
                    </div>
                  </div>
                </div>
              </div>
              <div v-else-if="key.type === 'api'">
                <div class="flex items-baseline gap-2">
                  <span class="text-neutral-300 text-sm">API Key:</span>
                  <span class="text-neutral-200 font-mono text-sm">{{ unlockedKeys.includes(key.id) ? (getUnlockedApiKey(key.id) || '••••••••••') : '••••••••••' }}</span>
                  <button
                    v-if="unlockedKeys.includes(key.id)"
                    @click="copyToClipboard(getUnlockedApiKey(key.id))"
                    class="text-neutral-300 hover:text-blue-400 transition-colors duration-300 inline-block flex items-center"
                    title="Copiar"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                    </svg>
                  </button>
                  <button
                    @click="unlockedKeys.includes(key.id) ? lockKey(key.id) : openAuthModal(key)"
                    @mouseenter="hoveredKeyId = key.id"
                    @mouseleave="hoveredKeyId = null"
                    class="text-neutral-300 hover:text-blue-400 transition-colors duration-300 inline-block flex items-center"
                    :title="unlockedKeys.includes(key.id) ? 'Trancar' : 'Ver credencial'"
                  >
                    <!-- Closed Lock -->
                    <svg v-if="!unlockedKeys.includes(key.id) && hoveredKeyId !== key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 transition-all duration-300">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <!-- Open Lock (on hover or unlocked) -->
                    <svg v-if="unlockedKeys.includes(key.id) || hoveredKeyId === key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 transition-all duration-300">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                  </button>
                </div>
                <div class="flex items-baseline gap-2">
                  <span class="text-neutral-300 text-sm">API Secret:</span>
                  <span class="text-neutral-200 font-mono text-sm">{{ unlockedKeys.includes(key.id) ? (getUnlockedApiSecret(key.id) || '••••••••••') : '••••••••••' }}</span>
                  <button
                    v-if="unlockedKeys.includes(key.id)"
                    @click="copyToClipboard(getUnlockedApiSecret(key.id))"
                    class="text-neutral-300 hover:text-blue-400 transition-colors duration-300 inline-block flex items-center"
                    title="Copiar"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                    </svg>
                  </button>
                  <button
                    @click="unlockedKeys.includes(key.id) ? lockKey(key.id) : openAuthModal(key)"
                    @mouseenter="hoveredKeyId = key.id"
                    @mouseleave="hoveredKeyId = null"
                    class="text-neutral-300 hover:text-blue-400 transition-colors duration-300 inline-block flex items-center"
                    :title="unlockedKeys.includes(key.id) ? 'Trancar' : 'Ver credencial'"
                  >
                    <!-- Closed Lock -->
                    <svg v-if="!unlockedKeys.includes(key.id) && hoveredKeyId !== key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 transition-all duration-300">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 1 0-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H6.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                    <!-- Open Lock (on hover or unlocked) -->
                    <svg v-if="unlockedKeys.includes(key.id) || hoveredKeyId === key.id" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-3 h-3 transition-all duration-300">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M13.5 10.5V6.75a4.5 4.5 0 1 1 9 0v3.75M3.75 21.75h10.5a2.25 2.25 0 0 0 2.25-2.25v-6.75a2.25 2.25 0 0 0-2.25-2.25H3.75a2.25 2.25 0 0 0-2.25 2.25v6.75a2.25 2.25 0 0 0 2.25 2.25Z" />
                    </svg>
                  </button>
                </div>
              </div>
              <p v-if="key.description" class="break-words"><span class="text-neutral-300">Descrição:</span> {{ key.description }}</p>
            </div>




          </div>
        </div>

        <!-- Pagination -->
        <div v-if="keys.links && keys.links.length > 3" class="mt-6 flex justify-center gap-2">
          <Link
            v-for="link in keys.links"
            :key="link.label"
            :href="link.url || '#'"
            :class="[
              'px-3 py-1.5 text-sm rounded transition-colors',
              link.active
                ? 'bg-blue-600 text-white'
                : link.url
                  ? 'bg-neutral-800 text-neutral-300 hover:bg-neutral-700'
                  : 'bg-neutral-800 text-neutral-500 cursor-not-allowed'
            ]"
            v-html="link.label"
          />
        </div>
      </section>

      <!-- Auth Modal -->
      <div v-if="showAuthModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 w-full max-w-sm mx-4">
          <h2 class="text-white font-semibold text-lg mb-4">Verificar Identidade</h2>
          <p class="text-neutral-400 text-sm mb-4">Digite sua senha para visualizar a credencial</p>
          
          <input
            v-model="authPassword"
            type="password"
            placeholder="Sua senha"
            class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
            @keyup.enter="verifyPassword"
          />
          
          <div v-if="authError" class="mt-2 text-red-400 text-xs">{{ authError }}</div>

          <div class="flex gap-3 mt-4">
            <button
              @click="closeAuthModal"
              class="flex-1 px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded transition-colors"
            >
              Cancelar
            </button>
            <button
              @click="verifyPassword"
              :disabled="authLoading"
              class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-neutral-700 text-white rounded transition-colors"
            >
              {{ authLoading ? 'Verificando...' : 'Verificar' }}
            </button>
          </div>
        </div>
      </div>

      <!-- Copy Modal -->
      <div v-if="showCopyModal" class="fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-neutral-900 border border-neutral-800 rounded-lg p-6 w-full max-w-sm mx-4">
          <h2 class="text-white font-semibold text-lg mb-4">Copiar Credenciais</h2>
          <p class="text-neutral-400 text-sm mb-4">Digite sua senha para copiar as credenciais formatadas</p>
          
          <input
            v-model="copyModalPassword"
            type="password"
            placeholder="Sua senha"
            class="w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
            @keyup.enter="copyFormattedCredentials"
          />
          
          <div v-if="copyModalError" class="mt-2 text-red-400 text-xs">{{ copyModalError }}</div>

          <div class="flex gap-3 mt-4">
            <button
              @click="closeCopyModal"
              class="flex-1 px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded transition-colors"
            >
              Cancelar
            </button>
            <button
              @click="copyFormattedCredentials"
              :disabled="copyModalLoading"
              class="flex-1 px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-neutral-700 text-white rounded transition-colors"
            >
              {{ copyModalLoading ? 'Copiando...' : 'Copiar' }}
            </button>
          </div>
        </div>
      </div>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { defineProps, ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import { Link, router } from '@inertiajs/vue3'
import { Head } from '@inertiajs/vue3'
import { useToast } from '@/composables/useToast'
import Icon from '@/components/Icon.vue'

const props = defineProps({
  company: Object,
  keys: Object,
})

const toast = useToast()
const unlockedKeys = ref([])
const unlockedCredentials = ref({}) // Armazena credenciais descriptografadas por ID
const hoveredKeyId = ref(null)
const showAuthModal = ref(false)
const authPassword = ref('')
const authError = ref('')
const authLoading = ref(false)
const showCopyModal = ref(false)
const copyModalPassword = ref('')
const copyModalError = ref('')
const copyModalLoading = ref(false)
let currentKeyForAuth = null
let currentKeyForCopy = null

const typeLabels = {
  simple: 'Simples',
  ftps: 'FTPS',
  ssh: 'SSH',
  smtp: 'SMTP',
  api: 'API',
  database: 'Banco de Dados',
  custom: 'Customizado',
}

const typeBadgeClasses = {
  simple: 'bg-blue-900/40 text-blue-300',
  ftps: 'bg-purple-900/40 text-purple-300',
  ssh: 'bg-orange-900/40 text-orange-300',
  smtp: 'bg-green-900/40 text-green-300',
  api: 'bg-pink-900/40 text-pink-300',
  database: 'bg-cyan-900/40 text-cyan-300',
  custom: 'bg-gray-900/40 text-gray-300',
}

const getTypeLabel = (type) => typeLabels[type] || type
const getTypeBadgeClass = (type) => typeBadgeClasses[type] || 'bg-neutral-800 text-neutral-300'

const getUnlockedPassword = (keyId) => {
  const cred = unlockedCredentials.value[keyId]
  if (!cred) return null
  return cred.password || null
}

const getUnlockedApiKey = (keyId) => {
  const cred = unlockedCredentials.value[keyId]
  if (!cred || !cred.credentials) return null
  return cred.credentials.api_key || null
}

const getUnlockedApiSecret = (keyId) => {
  const cred = unlockedCredentials.value[keyId]
  if (!cred || !cred.credentials) return null
  return cred.credentials.api_secret || null
}

const formatDate = (date) => {
  return new Date(date).toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const openAuthModal = (key) => {
  currentKeyForAuth = key
  showAuthModal.value = true
  authPassword.value = ''
  authError.value = ''
}

const closeAuthModal = () => {
  showAuthModal.value = false
  authPassword.value = ''
  authError.value = ''
  currentKeyForAuth = null
}

const verifyPassword = async () => {
  if (!authPassword.value.trim()) {
    authError.value = 'Digite sua senha'
    return
  }

  authLoading.value = true
  authError.value = ''

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    const response = await fetch(`/admin/companies/${props.company.id}/keys/${currentKeyForAuth.id}/verify`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token || '',
      },
      body: JSON.stringify({ password: authPassword.value }),
    })

    if (response.ok) {
      const data = await response.json()
      unlockedKeys.value.push(currentKeyForAuth.id)
      // Armazena a credencial descriptografada
      unlockedCredentials.value[currentKeyForAuth.id] = data
      // Log para debug
      console.log('Credenciais desbloqueadas:', data)
      closeAuthModal()
      toast.success('Credencial desbloqueada!')
    } else {
      const data = await response.json()
      authError.value = data.message || 'Senha incorreta'
    }
  } catch (error) {
    console.error('Erro ao verificar senha:', error)
    authError.value = 'Erro ao verificar senha'
  } finally {
    authLoading.value = false
  }
}

const lockKey = (keyId) => {
  unlockedKeys.value = unlockedKeys.value.filter(id => id !== keyId)
  toast.info('Credencial trancada')
}

const openCopyModal = (key) => {
  currentKeyForCopy = key
  showCopyModal.value = true
  copyModalPassword.value = ''
  copyModalError.value = ''
}

const closeCopyModal = () => {
  showCopyModal.value = false
  copyModalPassword.value = ''
  copyModalError.value = ''
  currentKeyForCopy = null
}

const formatCredentialsForCopy = (key, credentialsData) => {
  let formatted = ''
  
  if (key.type === 'api') {
    formatted = `Host: ${key.host}\nAPI Key: ${credentialsData.credentials?.api_key || ''}\nAPI Secret: ${credentialsData.credentials?.api_secret || ''}`
  } else if (key.type === 'simple' || key.type === 'ftps' || key.type === 'ssh' || key.type === 'smtp' || key.type === 'database') {
    formatted = `Host: ${key.host}`
    if (key.port) {
      formatted += `\nPorta: ${key.port}`
    }
    formatted += `\nLogin: ${key.login}\nSenha: ${credentialsData.password || ''}`
  }
  
  return formatted
}

const copyFormattedCredentials = async () => {
  if (!copyModalPassword.value.trim()) {
    copyModalError.value = 'Digite sua senha'
    return
  }

  copyModalLoading.value = true
  copyModalError.value = ''

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content')
    const response = await fetch(`/admin/companies/${props.company.id}/keys/${currentKeyForCopy.id}/verify`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
        'X-CSRF-TOKEN': token || '',
      },
      body: JSON.stringify({ password: copyModalPassword.value }),
    })

    if (response.ok) {
      const data = await response.json()
      const formatted = formatCredentialsForCopy(currentKeyForCopy, data)
      
      navigator.clipboard.writeText(formatted).then(() => {
        closeCopyModal()
        toast.success('Credenciais copiadas para área de transferência!')
      }).catch(() => {
        toast.error('Erro ao copiar')
      })
    } else {
      const data = await response.json()
      copyModalError.value = data.message || 'Senha incorreta'
    }
  } catch (error) {
    console.error('Erro ao copiar credenciais:', error)
    copyModalError.value = 'Erro ao copiar credenciais'
  } finally {
    copyModalLoading.value = false
  }
}

const copyToClipboard = (text) => {
  if (!text) return
  navigator.clipboard.writeText(text).then(() => {
    toast.success('Copiado para área de transferência!')
  }).catch(() => {
    toast.error('Erro ao copiar')
  })
}

const toggleStatus = (key) => {
  if (confirm(`Tem certeza que deseja ${key.is_active ? 'desativar' : 'ativar'} esta credencial?`)) {
    router.post(`/admin/companies/${props.company.id}/keys/${key.id}/toggle`)
  }
}

const deleteKey = (key) => {
  const label = `${getTypeLabel(key.type)} #${key.id}`
  if (confirm(`Tem certeza que deseja deletar "${label}"? Esta ação não pode ser desfeita.`)) {
    router.delete(`/admin/companies/${props.company.id}/keys/${key.id}`)
  }
}

const openLinkInNewTab = (key) => {
  const url = key.host
  if (url && (url.startsWith('http://') || url.startsWith('https://'))) {
    window.open(url, '_blank')
  }
}
</script>
