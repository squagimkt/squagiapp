<template>
  <div class="max-w-screen-2xl mx-auto">
    <!-- Two-column layout -->
    <div class="flex items-start gap-6">
      <!-- Left column -->
      <aside class="hidden md:flex flex-col w-64 self-start flex-shrink-0">
        <!-- Company name OUTSIDE the menu background -->
        <h2 class="text-lg font-semibold text-white truncate mb-6 px-2.5 pt-1">
          {{ company.name }}
        </h2>

        <!-- Menu with background -->
        <div class="bg-[#121212] border-r border-neutral-800/50 p-3 rounded-sm">
          <nav class="flex flex-col space-y-0.5">
            <Link
              :href="`/admin/companies/${company.id}/view`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'view'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/team`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'team'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Equipe
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/estimates`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'estimates'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Orçamentos
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/invoices`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'invoices'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Faturas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/subscriptions`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'subscriptions'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Assinaturas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/expenses`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'expenses'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Despesas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/reminders`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'reminders'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Lembretes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/notes`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'notes'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Notas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/keys`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'keys'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Credenciais
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/site`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'site'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Site
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/socials`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'socials'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Redes Sociais
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/competitors`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'competitors'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Concorrentes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/colors`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'colors'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Cores
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/fonts`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'fonts'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Fontes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/logos`"
              :class="[
                'px-2.5 py-2 rounded text-sm text-left transition-colors',
                current === 'logos'
                  ? 'bg-neutral-900 text-white'
                  : 'text-neutral-300 hover:bg-neutral-800'
              ]"
            >
              Logotipo
            </Link>
          </nav>
        </div>
      </aside>

      <!-- Main content column -->
      <div class="flex-1">
        <!-- Mobile header (only visible on small screens) -->
        <div class="px-4 md:hidden mb-4">
          <h2 class="text-lg font-semibold text-white truncate mb-2">
            {{ company.name }}
          </h2>

          <nav class="flex space-x-4">
            <Link
              :href="`/admin/companies/${company.id}/view`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'view'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Dados
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/team`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'team'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Equipe
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/estimates`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'estimates'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Orçamentos
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/invoices`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'invoices'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Faturas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/subscriptions`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'subscriptions'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Assinaturas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/expenses`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'expenses'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Despesas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/reminders`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'reminders'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Lembretes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/notes`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'notes'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Notas
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/keys`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'keys'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Credenciais
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/site`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'site'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Site
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/socials`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'socials'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Redes Sociais
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/competitors`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'competitors'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Concorrentes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/colors`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'colors'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Cores
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/fonts`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'fonts'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Fontes
            </Link>
            <Link
              :href="`/admin/companies/${company.id}/logos`"
              :class="[
                'px-3 py-1.5 rounded text-sm transition-colors',
                current === 'logos'
                  ? 'bg-neutral-800 text-white'
                  : 'text-neutral-400 hover:text-white'
              ]"
            >
              Logotipo
            </Link>
          </nav>
        </div>

        <!-- Main content -->
        <div class="px-0 md:px-0">
          <slot />
        </div>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { defineProps } from 'vue'
import { Link } from '@inertiajs/vue3'

const props = defineProps<{
  company: any
  current?: string
}>()

const company = props.company || {}
const current = props.current || 'view'
</script>

<style scoped>
.rounded-sm {
  border-radius: 4px;
}
</style>
