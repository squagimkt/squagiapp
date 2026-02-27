<template>
  <AppLayout>
    <Head :title="`Editar Solicitação de Logo - ${service?.name || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
      <div class="mb-6">
        <h1 class="text-2xl font-bold text-neutral-100">Editar Solicitação de Logo</h1>
        <p class="text-neutral-400 text-sm mt-1">ID: {{ service?.id }}</p>
      </div>

      <!-- Alerta de erro geral -->
      <div v-if="Object.keys(briefingForm.errors).length > 0 || Object.keys(assignerForm.errors).length > 0 || Object.keys(statusForm.errors).length > 0" class="mb-4 p-4 bg-red-900 border border-red-700 rounded text-red-100">
        <p class="font-semibold mb-2">Erro ao atualizar:</p>
        <ul class="list-disc list-inside">
          <li v-for="(message, field) in {...briefingForm.errors, ...assignerForm.errors, ...statusForm.errors}" :key="field" class="text-sm">
            {{ Array.isArray(message) ? message[0] : message }}
          </li>
        </ul>
      </div>

      <!-- Modal de Confirmação de Cancelamento -->
      <div v-if="showCancelModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50">
        <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 w-96">
          <div class="mb-6">
            <h3 class="text-lg font-semibold text-neutral-100 mb-2">Cancelar Solicitação</h3>
            <p class="text-neutral-400 text-sm">Tem certeza que deseja cancelar esta solicitação? <strong>Essa ação não pode ser desfeita.</strong></p>
          </div>

          <div class="flex gap-3">
            <button
              @click="confirmCancel"
              :disabled="isCanceling"
              class="flex-1 px-4 py-2 bg-red-700 hover:bg-red-600 disabled:bg-red-800 disabled:cursor-not-allowed text-white font-medium rounded text-sm transition"
            >
              {{ isCanceling ? 'Cancelando...' : 'Sim, Cancelar' }}
            </button>
            <button
              @click="showCancelModal = false"
              :disabled="isCanceling"
              class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 disabled:bg-neutral-800 disabled:opacity-50 text-neutral-100 font-medium rounded text-sm transition"
            >
              Voltar
            </button>
          </div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Informações e Edição -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Card: Status e Informações Básicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Informações da Solicitação</h2>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
              <div>
                <p class="text-neutral-400 text-sm">Status</p>
                <p class="text-neutral-100 font-medium">{{ statusLabels[service?.status] || service?.status }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Prioridade</p>
                <p class="text-neutral-100 font-medium">{{ priorityLabels[service?.priority] || service?.priority }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Designer</p>
                <p class="text-neutral-100 font-medium">{{ service?.collaborator?.name || 'Não atribuído' }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Empresa</p>
                <p class="text-neutral-100 font-medium text-sm">{{ service?.company?.name }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-sm">Criada em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.created_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Editar Tipo de Serviço -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Tipo de Serviço</h2>
            
            <div class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Tipo de Serviço *
                </label>
                <select v-model="briefingForm.type"
                  disabled
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 disabled:opacity-60 disabled:cursor-not-allowed"
                  :class="{ 'border-red-500': briefingForm.errors.type }"
                >
                  <option value="development">Desenvolver</option>
                  <option value="vectorization">Vetorizar</option>
                </select>
                <p v-if="briefingForm.errors.type" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.type }}
                </p>
              </div>
            </div>
          </div>

          <!-- Card: Vetorização -->
          <div v-if="briefingForm.type === 'vectorization'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Imagem para Vetorização</h2>

            <form @submit.prevent="saveBriefing" class="space-y-4">
              <!-- Arquivo de Referência -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Imagem da logo para ser vetorizada
                  <span class="text-neutral-400 text-xs ml-2">Máximo 1 arquivo, 500MB</span>
                </label>
                <div class="relative">
                  <input 
                    type="file"
                    accept=".jpg,.png,.webp,.jpeg,.jpe,.pdf,.cdr,.ai,image/jpeg,image/png,image/webp,application/pdf"
                    @change="handleReferenceFileUpload"
                    class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700"
                  />
                </div>

                <!-- Mensagens de validação -->
                <div v-if="fileValidationErrors.length > 0" class="mt-2 p-2 bg-red-900 border border-red-700 rounded text-red-100 text-sm">
                  <ul class="list-disc list-inside">
                    <li v-for="(error, idx) in fileValidationErrors" :key="idx">{{ error }}</li>
                  </ul>
                </div>

                <!-- Lista de arquivos selecionados -->
                <div v-if="selectedReferenceFiles.length > 0" class="mt-3 space-y-2">
                  <p class="text-neutral-300 text-sm font-medium">Arquivo selecionado:</p>
                  <ul class="space-y-1">
                    <li v-for="(file, idx) in selectedReferenceFiles" :key="idx" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                      <div class="flex items-center flex-1 min-w-0">
                        <div class="flex-1 min-w-0">
                          <p class="truncate">{{ file.name }}</p>
                          <p class="text-xs text-neutral-400">{{ formatFileSize(file.size) }}</p>
                        </div>
                      </div>
                      <button 
                        type="button"
                        @click="removeReferenceFile(idx)"
                        class="ml-2 p-1 text-neutral-400 hover:text-red-400 transition-colors"
                        title="Remover arquivo"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </li>
                  </ul>
                </div>

                <!-- Arquivo já salvo para vetorização -->
                <div v-if="savedReferenceFiles.length > 0" class="mt-3 space-y-2">
                  <p class="text-neutral-300 text-sm font-medium">Arquivo salvo:</p>
                  <ul class="space-y-1">
                    <li v-for="(file, idx) in savedReferenceFiles" :key="`saved-${idx}`" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                      <div class="flex items-center flex-1 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4 text-green-400 mr-2 flex-shrink-0">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <a 
                          :href="file.url" 
                          target="_blank" 
                          rel="noopener noreferrer"
                          class="flex-1 min-w-0 hover:text-blue-400 transition-colors"
                        >
                          <p class="truncate">{{ file.name }}</p>
                        </a>
                      </div>
                      <button 
                        type="button"
                        @click="removeSavedFile(file.path, idx)"
                        :disabled="removingFile === file.path"
                        class="ml-2 p-1 text-neutral-400 hover:text-red-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Remover arquivo"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </li>
                  </ul>
                </div>
              </div>

              <!-- Botão Salvar -->
              <button type="submit" :disabled="briefingSubmitting"
                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm transition"
              >
                {{ briefingSubmitting ? 'Salvando...' : 'Salvar Informações' }}
              </button>
            </form>
          </div>

          <!-- Card: Briefing do Logo (apenas para Desenvolvimento) -->
          <div v-else class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>
            <p class="text-neutral-400 text-sm mb-4">Preencha pelo menos 2 campos (todos são opcionais, mas mínimo 2 obrigatório)</p>

            <form @submit.prevent="saveBriefing" class="space-y-4">
              <!-- Elementos do Logo -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Quais são os elementos que deverão compor o Logo?
                </label>
                <textarea v-model="briefingForm.logo_elements"
                  placeholder="Descreva os elementos desejados para o logo..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.logo_elements }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.logo_elements" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.logo_elements }}
                </p>
              </div>

              <!-- Produtos e Serviços -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Como você descreveria seus produtos e serviços?
                </label>
                <textarea v-model="briefingForm.products_description"
                  placeholder="Descreva seus produtos e serviços..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.products_description }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.products_description" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.products_description }}
                </p>
              </div>

              <!-- Metas a Longo Prazo -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Quais as metas a longo prazo de sua companhia?
                </label>
                <textarea v-model="briefingForm.long_term_goals"
                  placeholder="Descreva as metas..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.long_term_goals }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.long_term_goals" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.long_term_goals }}
                </p>
              </div>

              <!-- Motivo do Logo -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Por quais motivos você busca ter um Logotipo?
                </label>
                <textarea v-model="briefingForm.logo_reason"
                  placeholder="Explique o motivo..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.logo_reason }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.logo_reason" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.logo_reason }}
                </p>
              </div>

              <!-- Sensações e Mensagens -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Quais as sensações e mensagens que deverão ser passadas através desse novo logotipo?
                </label>
                <textarea v-model="briefingForm.desired_feelings"
                  placeholder="Descreva as sensações desejadas..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.desired_feelings }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.desired_feelings" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.desired_feelings }}
                </p>
              </div>

              <!-- Principais Concorrentes -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Quem são seus principais concorrentes?
                </label>
                <textarea v-model="briefingForm.main_competitors"
                  placeholder="Liste seus concorrentes..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.main_competitors }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.main_competitors" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.main_competitors }}
                </p>
              </div>

              <!-- Diferenciais dos Concorrentes -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Quais os diferenciais de seus concorrentes?
                </label>
                <textarea v-model="briefingForm.competitors_differentials"
                  placeholder="Descreva os diferenciais..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.competitors_differentials }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.competitors_differentials" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.competitors_differentials }}
                </p>
              </div>

              <!-- Perfil do Público-Alvo -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Qual o perfil de seu público-alvo?
                </label>
                <textarea v-model="briefingForm.target_audience"
                  placeholder="Descreva o perfil..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.target_audience }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.target_audience" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.target_audience }}
                </p>
              </div>

              <!-- Estilo Preferido -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Tem em mente algum estilo ou algo que queira que esteja presente no Logo?
                </label>
                <textarea v-model="briefingForm.preferred_style"
                  placeholder="Descreva o estilo preferido..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.preferred_style }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.preferred_style" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.preferred_style }}
                </p>
              </div>

              <!-- Preferência de Cores -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Possui alguma preferência de cor?
                </label>
                <textarea v-model="briefingForm.preferred_colors"
                  placeholder="Liste as cores preferidas..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.preferred_colors }"
                  rows="2"
                />
                <p v-if="briefingForm.errors.preferred_colors" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.preferred_colors }}
                </p>
              </div>

              <!-- Cores a Evitar -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Existe alguma cor que não gostaria que estivesse presente no Logo?
                </label>
                <textarea v-model="briefingForm.colors_to_avoid"
                  placeholder="Liste as cores a evitar..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.colors_to_avoid }"
                  rows="2"
                />
                <p v-if="briefingForm.errors.colors_to_avoid" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.colors_to_avoid }}
                </p>
              </div>

              <!-- Logos Inspiradores -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Cite pelo menos 5 exemplos de Logotipos de outras empresas que mais lhe agradam
                </label>
                <textarea v-model="briefingForm.inspiring_logos"
                  placeholder="Liste exemplos de logos que inspira..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.inspiring_logos }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.inspiring_logos" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.inspiring_logos }}
                </p>
              </div>

              <!-- O que Chamou Atenção -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Cite o que mais chamou a atenção em cada uma delas
                </label>
                <textarea v-model="briefingForm.inspiring_logos_observations"
                  placeholder="Descreva o que chamou atenção em cada logo..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.inspiring_logos_observations }"
                  rows="3"
                />
                <p v-if="briefingForm.errors.inspiring_logos_observations" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.inspiring_logos_observations }}
                </p>
              </div>

              <!-- Tipografia -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Como deseja que apareça a sua tipografia?
                </label>
                <textarea v-model="briefingForm.typography_style"
                  placeholder="Descreva a tipografia desejada..."
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 placeholder-neutral-500 focus:border-blue-500"
                  :class="{ 'border-red-500': briefingForm.errors.typography_style }"
                  rows="2"
                />
                <p v-if="briefingForm.errors.typography_style" class="text-red-400 text-sm mt-1">
                  {{ briefingForm.errors.typography_style }}
                </p>
              </div>

              <!-- Arquivos de Referência -->
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Imagens de Referência
                  <span class="text-neutral-400 text-xs ml-2">Máximo 10 arquivos, 500MB cada</span>
                </label>
                <div class="relative">
                  <input 
                    type="file"
                    multiple
                    accept=".jpg,.png,.webp,.jpeg,.jpe,.pdf,.cdr,.ai,image/jpeg,image/png,image/webp,application/pdf"
                    @change="handleReferenceFileUpload"
                    class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500 cursor-pointer file:mr-4 file:py-2 file:px-4 file:rounded file:border-0 file:text-sm file:font-semibold file:bg-blue-600 file:text-white hover:file:bg-blue-700"
                  />
                </div>

                <!-- Mensagens de validação -->
                <div v-if="fileValidationErrors.length > 0" class="mt-2 p-2 bg-red-900 border border-red-700 rounded text-red-100 text-sm">
                  <ul class="list-disc list-inside">
                    <li v-for="(error, idx) in fileValidationErrors" :key="idx">{{ error }}</li>
                  </ul>
                </div>

                <!-- Lista de arquivos já salvos -->
                <div v-if="savedReferenceFiles.length > 0" class="mt-4 space-y-2">
                  <p class="text-neutral-300 text-sm font-medium">Arquivos salvos:</p>
                  <ul class="space-y-1">
                    <li v-for="(file, idx) in savedReferenceFiles" :key="`saved-${idx}`" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                      <div class="flex items-center flex-1 min-w-0">
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-4 text-green-400 mr-2 flex-shrink-0">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <a 
                          :href="file.url" 
                          target="_blank" 
                          rel="noopener noreferrer"
                          class="flex-1 min-w-0 hover:text-blue-400 transition-colors"
                        >
                          <p class="truncate">{{ file.name }}</p>
                        </a>
                      </div>
                      <button 
                        type="button"
                        @click="removeSavedFile(file.path, idx)"
                        :disabled="removingFile === file.path"
                        class="ml-2 p-1 text-neutral-400 hover:text-red-400 disabled:opacity-50 disabled:cursor-not-allowed transition-colors"
                        title="Remover arquivo"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </li>
                  </ul>
                </div>

                <!-- Lista de arquivos selecionados -->
                <div v-if="selectedReferenceFiles.length > 0" class="mt-3 space-y-2">
                  <p class="text-neutral-300 text-sm font-medium">Arquivos selecionados:</p>
                  <ul class="space-y-1">
                    <li v-for="(file, idx) in selectedReferenceFiles" :key="idx" class="flex items-center justify-between text-sm text-neutral-300 bg-neutral-700 p-2 rounded">
                      <div class="flex items-center flex-1 min-w-0">
                        <div class="flex-1 min-w-0">
                          <p class="truncate">{{ file.name }}</p>
                          <p class="text-xs text-neutral-400">{{ formatFileSize(file.size) }}</p>
                        </div>
                      </div>
                      <button 
                        type="button"
                        @click="removeReferenceFile(idx)"
                        class="ml-2 p-1 text-neutral-400 hover:text-red-400 transition-colors"
                        title="Remover arquivo"
                      >
                        <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="size-5">
                          <path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12" />
                        </svg>
                      </button>
                    </li>
                  </ul>
                </div>
              </div>

              <!-- Botão Salvar -->
              <button type="submit" :disabled="briefingSubmitting || !canSave"
                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm transition"
              >
                {{ briefingSubmitting ? 'Salvando...' : 'Salvar Briefing' }}
              </button>
            </form>
          </div>
        </div>

        <!-- Coluna Direita: Ações -->
        <div class="space-y-6">
          <!-- Card: Atribuir Designer -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Designer Responsável</h3>

            <form @submit.prevent="assignDesigner" class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Selecione um Designer
                </label>
                <select v-model="assignerForm.collaborator_id"
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                  :class="{ 'border-red-500': assignerForm.errors.collaborator_id }"
                >
                  <option value="">Nenhum</option>
                  <option v-for="collaborator in collaborators" :key="collaborator.id" :value="collaborator.id">
                    {{ collaborator.name }}
                  </option>
                </select>
                <p v-if="assignerForm.errors.collaborator_id" class="text-red-400 text-sm mt-1">
                  {{ assignerForm.errors.collaborator_id }}
                </p>
              </div>

              <button type="submit" :disabled="assignSubmitting"
                class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-blue-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm"
              >
                {{ assignSubmitting ? 'Atribuindo...' : 'Atribuir Designer' }}
              </button>
            </form>
          </div>

          <!-- Card: Mudar Status -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Alterar Status</h3>

            <form @submit.prevent="changeStatus" class="space-y-4">
              <div>
                <label class="block text-sm font-medium text-neutral-300 mb-2">
                  Novo Status
                </label>
                <select v-model="statusForm.logo_status"
                  class="w-full px-3 py-2 rounded bg-neutral-700 border border-neutral-600 text-neutral-100 focus:border-blue-500"
                  :class="{ 'border-red-500': statusForm.errors.logo_status }"
                >
                  <option v-for="(label, value) in logoStatuses" :key="value" :value="value">
                    {{ label }}
                  </option>
                </select>
                <p v-if="statusForm.errors.logo_status" class="text-red-400 text-sm mt-1">
                  {{ statusForm.errors.logo_status }}
                </p>
              </div>

              <button type="submit" :disabled="statusSubmitting"
                class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 disabled:bg-green-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm"
              >
                {{ statusSubmitting ? 'Atualizando...' : 'Atualizar Status' }}
              </button>
            </form>
          </div>

          <!-- Botão Cancelar -->
          <button
            @click="showCancelModal = true"
            :disabled="isCanceling"
            class="block w-full px-4 py-2 bg-red-700 hover:bg-red-600 disabled:bg-red-800 disabled:cursor-not-allowed text-white rounded font-medium text-sm text-center transition"
          >
            ✕ Cancelar Solicitação
          </button>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref, computed, reactive, watch } from 'vue'
import { Head, Link, useForm, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const props = defineProps<{
  service: any
  collaborators: any[]
  statuses: Record<string, string>
  logoStatuses: Record<string, string>
  priorities: Record<string, string>
  referenceFiles?: any[]
}>()

const assignSubmitting = ref(false)
const statusSubmitting = ref(false)
const briefingSubmitting = ref(false)
const isCanceling = ref(false)
const showCancelModal = ref(false)

const savedReferenceFiles = reactive<any[]>(props.referenceFiles || [])
const selectedReferenceFiles = reactive<File[]>([])
const fileValidationErrors = reactive<string[]>([])
const removingFile = ref<string | null>(null)

const MAX_FILE_SIZE = 500 * 1024 * 1024 // 500MB em bytes
const MAX_FILES = 10
const ALLOWED_EXTENSIONS = ['jpg', 'png', 'webp', 'jpeg', 'jpe', 'pdf', 'cdr', 'ai']

const assignerForm = useForm({
  collaborator_id: props.service?.collaborator_id || '',
})

const statusForm = useForm({
  logo_status: props.service?.logo_status || 'pending',
})

// Função para obter dados iniciais do logoDetails
const getInitialBriefingData = () => {
  const logoDetails = props.service?.logoDetails
  return {
    type: logoDetails?.type || 'development',
    logo_elements: logoDetails?.logo_elements || '',
    products_description: logoDetails?.products_description || '',
    long_term_goals: logoDetails?.long_term_goals || '',
    logo_reason: logoDetails?.logo_reason || '',
    desired_feelings: logoDetails?.desired_feelings || '',
    main_competitors: logoDetails?.main_competitors || '',
    competitors_differentials: logoDetails?.competitors_differentials || '',
    target_audience: logoDetails?.target_audience || '',
    preferred_style: logoDetails?.preferred_style || '',
    preferred_colors: logoDetails?.preferred_colors || '',
    colors_to_avoid: logoDetails?.colors_to_avoid || '',
    inspiring_logos: logoDetails?.inspiring_logos || '',
    inspiring_logos_observations: logoDetails?.inspiring_logos_observations || '',
    typography_style: logoDetails?.typography_style || '',
    reference_file_path: null as File | null,
  }
}

const briefingForm = useForm(getInitialBriefingData())

// Sync form data when service data is updated
watch(
  () => props.service?.logoDetails,
  async (newLogoDetails) => {
    if (newLogoDetails) {
      // Direct assignment to ensure form population
      briefingForm.type = newLogoDetails.type || 'development'
      briefingForm.logo_elements = newLogoDetails.logo_elements || ''
      briefingForm.products_description = newLogoDetails.products_description || ''
      briefingForm.long_term_goals = newLogoDetails.long_term_goals || ''
      briefingForm.logo_reason = newLogoDetails.logo_reason || ''
      briefingForm.desired_feelings = newLogoDetails.desired_feelings || ''
      briefingForm.main_competitors = newLogoDetails.main_competitors || ''
      briefingForm.competitors_differentials = newLogoDetails.competitors_differentials || ''
      briefingForm.target_audience = newLogoDetails.target_audience || ''
      briefingForm.preferred_style = newLogoDetails.preferred_style || ''
      briefingForm.preferred_colors = newLogoDetails.preferred_colors || ''
      briefingForm.colors_to_avoid = newLogoDetails.colors_to_avoid || ''
      briefingForm.inspiring_logos = newLogoDetails.inspiring_logos || ''
      briefingForm.inspiring_logos_observations = newLogoDetails.inspiring_logos_observations || ''
      briefingForm.typography_style = newLogoDetails.typography_style || ''
    }
  },
  { immediate: true, deep: true }
)

// Sync reference files when they change
watch(
  () => props.referenceFiles,
  (newFiles) => {
    if (newFiles && newFiles.length > 0) {
      // Convert Proxy to regular array and populate savedReferenceFiles
      const filesArray = Array.from(newFiles)
      savedReferenceFiles.length = 0
      filesArray.forEach((file) => {
        savedReferenceFiles.push(file)
      })
    }
  },
  { immediate: true }
)

// Count filled briefing fields
const filledFieldsCount = computed(() => {
  const fields = [
    'logo_elements',
    'products_description',
    'long_term_goals',
    'logo_reason',
    'desired_feelings',
    'main_competitors',
    'competitors_differentials',
    'target_audience',
    'preferred_style',
    'preferred_colors',
    'colors_to_avoid',
    'inspiring_logos',
    'inspiring_logos_observations',
    'typography_style',
  ]
  return fields.filter(field => briefingForm[field].trim() !== '').length
})

const canSave = computed(() => filledFieldsCount.value >= 2)

const statusLabels = computed(() => props.statuses || {})
const priorityLabels = computed(() => props.priorities || {})

const typeLabels = {
  development: 'Desenvolver',
  vectorization: 'Vetorizar',
}

const formatDate = (date: string | null) => {
  if (!date) return '-'
  return new Date(date).toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const handleFileUpload = (e: Event) => {
  const input = e.target as HTMLInputElement
  if (input.files && input.files[0]) {
    briefingForm.reference_file_path = input.files[0]
  }
}

const assignDesigner = () => {
  assignSubmitting.value = true
  assignerForm.patch(route('admin.logos.assign-collaborator', props.service.id), {
    onFinish: () => {
      assignSubmitting.value = false
    }
  })
}

const changeStatus = () => {
  statusSubmitting.value = true
  statusForm.patch(route('admin.logos.update', props.service.id), {
    onFinish: () => {
      statusSubmitting.value = false
    }
  })
}

const saveBriefing = async () => {
  if (!canSave.value) {
    alert('Por favor, preencha pelo menos 2 campos do briefing.')
    return
  }
  
  briefingSubmitting.value = true

  try {
    // Se houver arquivos, usar FormData; senão, usar patch normal
    if (selectedReferenceFiles.length > 0) {
      const formData = new FormData()
      
      // Adicionar campos de texto
      formData.append('type', briefingForm.type)
      formData.append('logo_elements', briefingForm.logo_elements)
      formData.append('products_description', briefingForm.products_description)
      formData.append('long_term_goals', briefingForm.long_term_goals)
      formData.append('logo_reason', briefingForm.logo_reason)
      formData.append('desired_feelings', briefingForm.desired_feelings)
      formData.append('main_competitors', briefingForm.main_competitors)
      formData.append('competitors_differentials', briefingForm.competitors_differentials)
      formData.append('target_audience', briefingForm.target_audience)
      formData.append('preferred_style', briefingForm.preferred_style)
      formData.append('preferred_colors', briefingForm.preferred_colors)
      formData.append('colors_to_avoid', briefingForm.colors_to_avoid)
      formData.append('inspiring_logos', briefingForm.inspiring_logos)
      formData.append('inspiring_logos_observations', briefingForm.inspiring_logos_observations)
      formData.append('typography_style', briefingForm.typography_style)
      
      // Adicionar arquivos
      selectedReferenceFiles.forEach((file) => {
        formData.append('reference_file_path', file)
      })

      // Adicionar _method para PATCH
      formData.append('_method', 'PATCH')

      const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
      const response = await fetch(`/admin/logos/${props.service.id}`, {
        method: 'POST',
        headers: {
          'X-CSRF-TOKEN': token,
          'Accept': 'application/json',
        },
        body: formData
      })

      if (response.ok) {
        selectedReferenceFiles.length = 0
        // Reload page after successful save
        setTimeout(() => {
          router.visit(`/admin/logos/${props.service.id}/edit`, { 
            only: ['service', 'referenceFiles'] 
          })
        }, 500)
      } else {
        let errorMessage = 'Por favor, tente novamente.'
        try {
          const error = await response.json()
          errorMessage = error.message || errorMessage
        } catch (e) {
          // If response is not JSON, use generic message
        }
        briefingSubmitting.value = false
        alert('Erro ao salvar: ' + errorMessage)
      }
    } else {
      // Sem arquivos, usar patch normal
      briefingForm.patch(`/admin/logos/${props.service.id}`, {
        onSuccess: () => {
          briefingSubmitting.value = false
          router.visit(`/admin/logos/${props.service.id}/edit`)
        },
        onError: (errors: any) => {
          briefingSubmitting.value = false
          console.error('Erro ao salvar briefing:', errors)
        },
        onFinish: () => {
          briefingSubmitting.value = false
        }
      })
    }
  } catch (error: any) {
    briefingSubmitting.value = false
    alert('Erro ao salvar: ' + error.message)
  }
}

const cancelService = async () => {
  isCanceling.value = true
  try {
    await router.patch(`/admin/logos/${props.service.id}`, {
      status: 'canceled'
    }, {
      preserveState: false,
      preserveScroll: false,
    })
  } catch (error) {
    console.error('Erro ao cancelar solicitação:', error)
    isCanceling.value = false
    showCancelModal.value = false
  }
}

const confirmCancel = () => {
  cancelService()
}

const formatFileSize = (bytes: number): string => {
  if (bytes === 0) return '0 Bytes'
  const k = 1024
  const sizes = ['Bytes', 'KB', 'MB', 'GB']
  const i = Math.floor(Math.log(bytes) / Math.log(k))
  return Math.round(bytes / Math.pow(k, i) * 100) / 100 + ' ' + sizes[i]
}

const getFileExtension = (filename: string): string => {
  return filename.split('.').pop()?.toLowerCase() || ''
}

const handleReferenceFileUpload = (event: Event) => {
  const target = event.target as HTMLInputElement
  const files = Array.from(target.files || [])
  
  fileValidationErrors.length = 0

  // Se for vetorização, apenas 1 arquivo
  if (briefingForm.type === 'vectorization') {
    if (files.length === 0) {
      return
    }

    if (files.length > 1) {
      fileValidationErrors.push('Para vetorização, selecione apenas 1 arquivo.')
      target.value = ''
      return
    }

    const file = files[0]
    const ext = getFileExtension(file.name)

    // Verificar extensão
    if (!ALLOWED_EXTENSIONS.includes(ext)) {
      fileValidationErrors.push(`${file.name}: formato não permitido. Use: ${ALLOWED_EXTENSIONS.join(', ')}`)
      target.value = ''
      return
    }

    // Verificar tamanho
    if (file.size > MAX_FILE_SIZE) {
      fileValidationErrors.push(`${file.name}: arquivo excede 500MB (${formatFileSize(file.size)})`)
      target.value = ''
      return
    }

    // Limpar lista anterior e adicionar novo arquivo
    selectedReferenceFiles.length = 0
    selectedReferenceFiles.push(file)
  } else {
    // Para desenvolvimento, múltiplos arquivos
    // Validar quantidade total de arquivos
    if (selectedReferenceFiles.length + files.length > MAX_FILES) {
      fileValidationErrors.push(`Máximo de ${MAX_FILES} arquivos permitidos. Você selecionou ${selectedReferenceFiles.length + files.length}.`)
      return
    }

    // Validar cada arquivo
    const newFiles: File[] = []
    for (const file of files) {
      const ext = getFileExtension(file.name)

      // Verificar extensão
      if (!ALLOWED_EXTENSIONS.includes(ext)) {
        fileValidationErrors.push(`${file.name}: formato não permitido. Use: ${ALLOWED_EXTENSIONS.join(', ')}`)
        continue
      }

      // Verificar tamanho
      if (file.size > MAX_FILE_SIZE) {
        fileValidationErrors.push(`${file.name}: arquivo excede 500MB (${formatFileSize(file.size)})`)
        continue
      }

      newFiles.push(file)
    }

    // Adicionar arquivos válidos
    if (newFiles.length > 0) {
      selectedReferenceFiles.push(...newFiles)
    }
  }

  // Limpar o input para permitir selecionar o mesmo arquivo novamente
  target.value = ''
}

const removeReferenceFile = (index: number) => {
  selectedReferenceFiles.splice(index, 1)
}

const removeSavedFile = async (filePath: string, index: number) => {
  if (!window.confirm('Tem certeza que deseja remover este arquivo?')) {
    return
  }

  removingFile.value = filePath

  try {
    const response = await fetch(`/admin/logos/${props.service.id}/reference-file`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
      body: JSON.stringify({
        file_path: filePath,
      }),
    })

    if (response.ok) {
      savedReferenceFiles.splice(index, 1)
    } else {
      const error = await response.json()
      alert('Erro ao remover: ' + (error.error || 'Por favor, tente novamente.'))
    }
  } catch (error: any) {
    alert('Erro ao remover: ' + error.message)
  } finally {
    removingFile.value = null
  }
}
</script>
