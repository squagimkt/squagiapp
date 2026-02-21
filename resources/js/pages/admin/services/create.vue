<template>
  <AppLayout>
    <Head title="Nova Solicitação de Logo" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Nova Solicitação de Logo</h1>
        <p class="text-neutral-400 text-sm mt-1">Preencha pelo menos 2 campos do formulário de briefing</p>
      </div>

      <!-- Alerta de erro geral -->
      <div v-if="errors && Object.keys(errors).length > 0" class="mb-4 p-4 bg-red-900 border border-red-700 rounded text-red-100">
        <p class="font-semibold mb-2">Erro ao criar solicitação:</p>
        <ul class="list-disc list-inside">
          <li v-for="(message, field) in errors" :key="field" class="text-sm">
            {{ Array.isArray(message) ? message[0] : message }}
          </li>
        </ul>
      </div>

      <form @submit.prevent="submit" class="space-y-6">
        <!-- Seção Básica -->
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
          <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações Básicas</h2>

          <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
            <!-- Estabelecimento -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Estabelecimento <span class="text-red-500">*</span>
              </label>
              <select v-model="form.company_id" 
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': errors.company_id }"
              >
                <option value="">Selecione um estabelecimento</option>
                <option v-for="company in companies" :key="company.id" :value="company.id">
                  {{ company.name }}
                </option>
              </select>
              <p v-if="errors.company_id" class="text-red-400 text-sm mt-1">{{ errors.company_id }}</p>
            </div>

            <!-- Prioridade -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Prioridade <span class="text-red-500">*</span>
              </label>
              <select v-model="form.priority"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': errors.priority }"
              >
                <option value="">Selecione a prioridade</option>
                <option value="low">Baixa</option>
                <option value="medium">Média</option>
                <option value="high">Alta</option>
                <option value="urgent">Urgente</option>
              </select>
              <p v-if="errors.priority" class="text-red-400 text-sm mt-1">{{ errors.priority }}</p>
            </div>

            <!-- Tipo de Serviço -->
            <div>
              <label class="block text-sm font-medium text-neutral-300 mb-2">
                Tipo de Serviço <span class="text-red-500">*</span>
              </label>
              <select v-model="form.type"
                class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                :class="{ 'border-red-500': errors.type }"
              >
                <option value="">Selecione o tipo</option>
                <option value="development">Desenvolver</option>
                <option value="vectorization">Vetorizar</option>
              </select>
              <p v-if="errors.type" class="text-red-400 text-sm mt-1">{{ errors.type }}</p>
            </div>
          </div>
        </div>

        <!-- Seção Briefing -->
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
          <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>
          <p class="text-neutral-400 text-sm mb-4">Preencha pelo menos 2 campos (todos são opcionais, mas mínimo 2 obrigatório)</p>

          <!-- Campo: Elementos do Logo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais são os elementos que deverão compor o Logo?
            </label>
            <textarea v-model="form.logo_elements"
              placeholder="Descreva os elementos desejados para o logo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Produtos e Serviços -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Como você descreveria seus produtos e serviços?
            </label>
            <textarea v-model="form.products_description"
              placeholder="Descreva seus produtos e serviços..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Metas a Longo Prazo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais as metas a longo prazo de sua companhia?
            </label>
            <textarea v-model="form.long_term_goals"
              placeholder="Descreva as metas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Motivo do Logo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Por quais motivos você busca ter um Logotipo?
            </label>
            <textarea v-model="form.logo_reason"
              placeholder="Explique o motivo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Sensações e Mensagens -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais as sensações e mensagens que deverão ser passadas através desse novo logotipo?
            </label>
            <textarea v-model="form.desired_feelings"
              placeholder="Descreva as sensações desejadas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Principais Concorrentes -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quem são seus principais concorrentes?
            </label>
            <textarea v-model="form.main_competitors"
              placeholder="Liste seus concorrentes..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Diferenciais dos Concorrentes -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Quais os diferenciais de seus concorrentes?
            </label>
            <textarea v-model="form.competitors_differentials"
              placeholder="Descreva os diferenciais..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Perfil do Público-Alvo -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Qual o perfil de seu público-alvo?
            </label>
            <textarea v-model="form.target_audience"
              placeholder="Descreva o perfil..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Estilo Preferido -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Tem em mente algum estilo ou algo que queira que esteja presente no Logo?
            </label>
            <textarea v-model="form.preferred_style"
              placeholder="Descreva o estilo preferido..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Preferência de Cores -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Possui alguma preferência de cor?
            </label>
            <textarea v-model="form.preferred_colors"
              placeholder="Liste as cores preferidas..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Cores a Evitar -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Existe alguma cor que não gostaria que estivesse presente no Logo?
            </label>
            <textarea v-model="form.colors_to_avoid"
              placeholder="Liste as cores a evitar..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Logos Inspiradores -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Cite pelo menos 5 exemplos de Logotipos de outras empresas que mais lhe agradam
            </label>
            <textarea v-model="form.inspiring_logos"
              placeholder="Liste exemplos de logos que inspira..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: O que Chamou Atenção -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Cite o que mais chamou a atenção em cada uma delas
            </label>
            <textarea v-model="form.inspiring_logos_observations"
              placeholder="Descreva o que chamou atenção em cada logo..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="3"
            ></textarea>
          </div>

          <!-- Campo: Tipografia -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Como deseja que apareça a sua tipografia?
            </label>
            <textarea v-model="form.typography_style"
              placeholder="Descreva a tipografia desejada..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 resize-none"
              rows="2"
            ></textarea>
          </div>

          <!-- Campo: Arquivo de Referência -->
          <div class="mb-4">
            <label class="block text-sm font-medium text-neutral-300 mb-2">
              Arquivo de referência (.jpg, .png, .jpeg, .jpe, .pdf, .cdr, .ai)
            </label>
            <input v-model="form.reference_file_path"
              type="text"
              placeholder="Caminho ou nome do arquivo de referência..."
              class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
            />
          </div>

          <!-- Erro de validação de campos preenchidos -->
          <p v-if="errors.briefing" class="text-red-400 text-sm mt-2">{{ errors.briefing }}</p>
        </div>

        <!-- Botões de Ação -->
        <div class="flex gap-3">
          <button type="submit" :disabled="submitting"
            class="px-6 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium"
          >
            {{ submitting ? 'Criando...' : 'Criar Solicitação' }}
          </button>
          <Link href="/admin/services"
            class="px-6 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded font-medium inline-block"
          >
            Cancelar
          </Link>
        </div>
      </form>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue'
import { Head, Link, useForm } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  companies: any[]
  priorities: Record<string, string>
  types: Record<string, string>
}>()

const submitting = ref(false)

const form = useForm({
  company_id: '',
  priority: 'low',
  type: 'development',
  logo_elements: '',
  products_description: '',
  long_term_goals: '',
  logo_reason: '',
  desired_feelings: '',
  main_competitors: '',
  competitors_differentials: '',
  target_audience: '',
  preferred_style: '',
  preferred_colors: '',
  colors_to_avoid: '',
  inspiring_logos: '',
  inspiring_logos_observations: '',
  typography_style: '',
  reference_file_path: '',
})

const submit = () => {
  submitting.value = true
  form.post(route('admin.services.store'), {
    onFinish: () => {
      submitting.value = false
    }
  })
}
</script>
