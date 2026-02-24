<template>
  <AppLayout>
    <Head :title="`Solicitação de Logo - ${service?.id || 'Carregando...'}`" />

    <section class="p-4 md:p-6 max-h-[calc(100vh-3.5rem)] overflow-y-auto">
      <div class="mb-6 flex items-center justify-between">
        <h1 class="text-2xl font-bold text-neutral-100">Solicitação</h1>
        <Link href="/colab/services" class="text-neutral-400 hover:text-neutral-100 transition-colors">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" strokeWidth={1.5} stroke="currentColor" class="w-6 h-6">
            <path strokeLinecap="round" strokeLinejoin="round" d="M6 18 18 6M6 6l12 12" />
          </svg>
        </Link>
      </div>

      <!-- Grid principal -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Coluna Esquerda: Preview e Informações Técnicas -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Card: Arquivos de Referência - Carrosel -->
          <div v-if="activeTab === 'reference' && carouselReferences.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Abas dentro do card -->
            <div v-if="hasDeliverables && carouselReferences.length > 0" class="flex gap-2 mb-4">
              <button
                @click="activeTab = 'reference'"
                :class="[
                  'px-3 py-1 text-xs font-medium rounded transition-colors',
                  activeTab === 'reference'
                    ? 'bg-blue-600 text-white'
                    : 'bg-neutral-700 text-neutral-400 hover:bg-neutral-600'
                ]"
              >
                Referência
              </button>
              <button
                v-if="hasDeliverables"
                @click="activeTab = 'deliverable'"
                :class="[
                  'px-3 py-1 text-xs font-medium rounded transition-colors',
                  activeTab === 'deliverable'
                    ? 'bg-blue-600 text-white'
                    : 'bg-neutral-700 text-neutral-400 hover:bg-neutral-600'
                ]"
              >
                Logotipo
              </button>
            </div>
            
            <!-- Carrosel Container -->
            <div class="relative group">
              <!-- Imagem/Arquivo Atual -->
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="block">
                  <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;" @contextmenu.prevent>
                    <div v-if="isImageFile(carouselReferences[carouselReferenceIndex])" class="flex items-center justify-center w-full h-full select-none">
                      <img 
                        :src="`/storage/${carouselReferences[carouselReferenceIndex]}`" 
                        :alt="`Referência ${carouselReferenceIndex + 1}`" 
                        class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                        @contextmenu.prevent
                        @dragstart.prevent
                      />
                    </div>
                    <div v-else class="text-center py-16">
                      <p class="text-neutral-400 text-sm">📄 {{ getFileName(carouselReferences[carouselReferenceIndex]) }}</p>
                      <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                    </div>
                    
                    <!-- Indicador de slide -->
                    <div class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                      {{ carouselReferenceIndex + 1 }} / {{ carouselReferences.length }}
                    </div>
                  </div>
                </div>

                <!-- Seta Anterior (Esquerda) -->
                <button
                  v-if="carouselReferences.length > 1 && carouselReferenceIndex > 0"
                  @click="previousReferenceSlide"
                  class="absolute left-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                  </svg>
                </button>

                <!-- Seta Próxima (Direita) -->
                <button
                  v-if="carouselReferences.length > 1 && carouselReferenceIndex < carouselReferences.length - 1"
                  @click="nextReferenceSlide"
                  class="absolute right-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5L15.75 12l-7.5 7.5" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Card: Logotipo - Carrosel -->
          <div v-if="activeTab === 'deliverable' && carouselDeliverables.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Abas dentro do card -->
            <div v-if="hasDeliverables && carouselReferences.length > 0" class="flex gap-2 mb-4">
              <button
                @click="activeTab = 'reference'"
                :class="[
                  'px-3 py-1 text-xs font-medium rounded transition-colors',
                  activeTab === 'reference'
                    ? 'bg-blue-600 text-white'
                    : 'bg-neutral-700 text-neutral-400 hover:bg-neutral-600'
                ]"
              >
                Referência
              </button>
              <button
                v-if="hasDeliverables"
                @click="activeTab = 'deliverable'"
                :class="[
                  'px-3 py-1 text-xs font-medium rounded transition-colors',
                  activeTab === 'deliverable'
                    ? 'bg-blue-600 text-white'
                    : 'bg-neutral-700 text-neutral-400 hover:bg-neutral-600'
                ]"
              >
                Logotipo
              </button>
            </div>
            
            <!-- Carrosel Container -->
            <div class="relative group">
              <!-- Imagem/Arquivo Atual -->
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="block">
                  <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;" @contextmenu.prevent>
                    <div v-if="isImageFile(carouselDeliverables[carouselDeliverableIndex])" class="flex items-center justify-center w-full h-full select-none">
                      <img 
                        :src="`/storage/${carouselDeliverables[carouselDeliverableIndex]}`" 
                        :alt="`Logotipo ${carouselDeliverableIndex + 1}`" 
                        class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                        @contextmenu.prevent
                        @dragstart.prevent
                      />
                    </div>
                    <div v-else class="text-center py-16">
                      <p class="text-neutral-400 text-sm">📄 {{ getFileName(carouselDeliverables[carouselDeliverableIndex]) }}</p>
                      <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                    </div>
                    
                    <!-- Indicador de slide -->
                    <div class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                      {{ carouselDeliverableIndex + 1 }} / {{ carouselDeliverables.length }}
                    </div>
                  </div>
                </div>

                <!-- Seta Anterior (Esquerda) -->
                <button
                  v-if="carouselDeliverables.length > 1 && carouselDeliverableIndex > 0"
                  @click="previousDeliverableSlide"
                  class="absolute left-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                  </svg>
                </button>

                <!-- Seta Próxima (Direita) -->
                <button
                  v-if="carouselDeliverables.length > 1 && carouselDeliverableIndex < carouselDeliverables.length - 1"
                  @click="nextDeliverableSlide"
                  class="absolute right-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5L15.75 12l-7.5 7.5" />
                  </svg>
                </button>
              </div>
            </div>
          </div>

          <!-- Card: Briefing do Logo -->
          <div v-if="hasBriefingData" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>

            <div class="space-y-4">
              <div v-if="service?.logo_elements">
                <p class="text-neutral-400 text-sm font-medium">Elementos do Logo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_elements }}</p>
              </div>

              <div v-if="service?.products_description">
                <p class="text-neutral-400 text-sm font-medium">Produtos e Serviços</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.products_description }}</p>
              </div>

              <div v-if="service?.long_term_goals">
                <p class="text-neutral-400 text-sm font-medium">Metas a Longo Prazo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.long_term_goals }}</p>
              </div>

              <div v-if="service?.logo_reason">
                <p class="text-neutral-400 text-sm font-medium">Motivo do Logo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_reason }}</p>
              </div>

              <div v-if="service?.desired_feelings">
                <p class="text-neutral-400 text-sm font-medium">Sensações e Mensagens</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.desired_feelings }}</p>
              </div>

              <div v-if="service?.main_competitors">
                <p class="text-neutral-400 text-sm font-medium">Principais Concorrentes</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.main_competitors }}</p>
              </div>

              <div v-if="service?.competitors_differentials">
                <p class="text-neutral-400 text-sm font-medium">Diferenciais dos Concorrentes</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.competitors_differentials }}</p>
              </div>

              <div v-if="service?.target_audience">
                <p class="text-neutral-400 text-sm font-medium">Perfil do Público-Alvo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.target_audience }}</p>
              </div>

              <div v-if="service?.preferred_style">
                <p class="text-neutral-400 text-sm font-medium">Estilo Preferido</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_style }}</p>
              </div>

              <div v-if="service?.preferred_colors">
                <p class="text-neutral-400 text-sm font-medium">Preferência de Cores</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_colors }}</p>
              </div>

              <div v-if="service?.colors_to_avoid">
                <p class="text-neutral-400 text-sm font-medium">Cores a Evitar</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.colors_to_avoid }}</p>
              </div>

              <div v-if="service?.inspiring_logos">
                <p class="text-neutral-400 text-sm font-medium">Logos Inspiradores</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos }}</p>
              </div>

              <div v-if="service?.inspiring_logos_observations">
                <p class="text-neutral-400 text-sm font-medium">O que Chamou Atenção</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos_observations }}</p>
              </div>

              <div v-if="service?.typography_style">
                <p class="text-neutral-400 text-sm font-medium">Tipografia</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.typography_style }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Upload de Arquivos (Entrega) - Aparece quando Em Andamento -->
          <div v-if="service?.logo_status === 'in_progress'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">
              {{ service?.logo_type === 'vectorization' ? 'Entrega - Vetorização' : 'Entrega - Desenvolvimento' }}
            </h2>

            <div class="space-y-4">
              <!-- VETORIZAÇÃO: colored, white, black_white, vectorized, logo_file -->
              <template v-if="service?.logo_type === 'vectorization'">
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Colorida *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('colored', $event)" />
                  <p v-if="service?.colored" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Branca *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('white', $event)" />
                  <p v-if="service?.white" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Preto e Branco *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('black_white', $event)" />
                  <p v-if="service?.black_white" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Vetorizada (PDF) *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf" @change="handleFileUpload('vectorized', $event)" />
                  <p v-if="service?.vectorized" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Arquivo de Trabalho (CDR, PSD, AI)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".cdr,.psd,.ai" @change="handleFileUpload('logo_file', $event)" />
                  <p v-if="service?.logo_file" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>
              </template>

              <!-- DESENVOLVIMENTO: favicon, colored, white, black_white, brand_identity, vectorized, logo_file -->
              <template v-else>
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Favicon *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp,.svg" @change="handleFileUpload('favicon', $event)" />
                  <p v-if="service?.favicon" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Colorida *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('colored', $event)" />
                  <p v-if="service?.colored" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Branca *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('white', $event)" />
                  <p v-if="service?.white" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Preto e Branco *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('black_white', $event)" />
                  <p v-if="service?.black_white" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Identidade de Logo</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf,.png,.jpg,.jpeg,.webp" @change="handleFileUpload('brand_identity', $event)" />
                  <p v-if="service?.brand_identity" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Vetorizada (PDF)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf" @change="handleFileUpload('vectorized', $event)" />
                  <p v-if="service?.vectorized" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Arquivo de Trabalho (CDR, PSD, AI)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".cdr,.psd,.ai" @change="handleFileUpload('logo_file', $event)" />
                  <p v-if="service?.logo_file" class="text-green-400 text-xs mt-1">✓ Enviado</p>
                </div>
              </template>

              <!-- Botão Enviar Entrega -->
              <div class="pt-4 border-t border-neutral-700">
                <button
                  @click="submitDelivery"
                  :disabled="isSubmittingDelivery"
                  class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ isSubmittingDelivery ? 'Enviando...' : 'Enviar' }}
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Coluna Direita: Informações do Designer -->
        <div class="space-y-6">
          <!-- Card: Informações Técnicas -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Informações Técnicas</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">ID</p>
                <p class="text-neutral-100 font-medium">{{ service?.id }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Serviço</p>
                <p class="text-neutral-100 font-medium">Logotipo</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo</p>
                <p class="text-neutral-100 font-medium">{{ typeLabels[service?.logo_type] || service?.logo_type }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Status</p>
                <span :class="['mt-1 inline-block', getStatusClass(service?.logo_status)]">
                  {{ statusLabels[service?.logo_status] || service?.logo_status }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Prioridade</p>
                <span :class="['mt-1 inline-block', getPriorityClass(service?.priority)]">
                  {{ priorityLabels[service?.priority] || service?.priority }}
                </span>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Solicitado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.created_at) }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Prazo</p>
                <p :class="['font-medium text-sm mt-1', getTermClass(service?.term)]">
                  {{ formatTerm(service?.term) }}
                </p>
              </div>
              <div class="pt-2 border-t border-neutral-700">
                <button
                  v-if="service?.collaborator_id === null"
                  @click="startWork"
                  :disabled="isStartingWork"
                  class="w-full px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ isStartingWork ? 'Iniciando...' : 'Começar' }}
                </button>
                <button
                  v-else-if="service?.logo_status === 'rejected'"
                  @click="adjustWork"
                  :disabled="isAdjustingWork"
                  class="w-full px-4 py-2 bg-yellow-500 hover:bg-yellow-600 text-black font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
                >
                  {{ isAdjustingWork ? 'Ajustando...' : 'Ajustar' }}
                </button>
                <div v-else class="text-neutral-400 text-sm italic">
                  Trabalho iniciado
                </div>
              </div>
            </div>
          </div>

          <!-- Card: Solicitante -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Solicitante</h3>

            <div class="space-y-3">
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Empresa</p>
                <p class="text-neutral-100 mt-1">{{ service?.company?.name || '-' }}</p>
              </div>
              <div v-if="service?.collaborator_id !== null">
                <p class="text-neutral-400 text-xs font-medium uppercase">Telefone</p>
                <p class="text-neutral-100 mt-1">{{ service?.company?.phone || '-' }}</p>
              </div>
              <div v-else class="text-neutral-500 text-xs italic pt-1">
                Comunicação apenas via sistema
              </div>
            </div>
          </div>

          <!-- Card: Informações do Designer (sempre mostrar) -->
          <div v-if="service?.collaborator" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Informações do Designer</h3>

            <div class="space-y-4">
              <!-- ID -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">ID</p>
                <p class="text-neutral-100 font-medium">{{ service.collaborator.id }}</p>
              </div>

              <!-- Nome -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Designer</p>
                <p class="text-neutral-100 font-medium">{{ service.collaborator.name }}</p>
              </div>

              <!-- Separador -->
              <div class="border-t border-neutral-700"></div>

              <!-- Data de Início -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Designer Iniciou</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.designer_started_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Briefing do Logo -->
          <div v-if="hasBriefingData" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-6 z-10">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing do Logo</h2>

            <div class="space-y-4">
              <div v-if="service?.logo_elements">
                <p class="text-neutral-400 text-sm font-medium">Elementos do Logo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_elements }}</p>
              </div>

              <div v-if="service?.products_description">
                <p class="text-neutral-400 text-sm font-medium">Produtos e Serviços</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.products_description }}</p>
              </div>

              <div v-if="service?.long_term_goals">
                <p class="text-neutral-400 text-sm font-medium">Metas a Longo Prazo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.long_term_goals }}</p>
              </div>

              <div v-if="service?.logo_reason">
                <p class="text-neutral-400 text-sm font-medium">Motivo do Logo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.logo_reason }}</p>
              </div>

              <div v-if="service?.desired_feelings">
                <p class="text-neutral-400 text-sm font-medium">Sensações e Mensagens</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.desired_feelings }}</p>
              </div>

              <div v-if="service?.main_competitors">
                <p class="text-neutral-400 text-sm font-medium">Principais Concorrentes</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.main_competitors }}</p>
              </div>

              <div v-if="service?.competitors_differentials">
                <p class="text-neutral-400 text-sm font-medium">Diferenciais dos Concorrentes</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.competitors_differentials }}</p>
              </div>

              <div v-if="service?.target_audience">
                <p class="text-neutral-400 text-sm font-medium">Perfil do Público-Alvo</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.target_audience }}</p>
              </div>

              <div v-if="service?.preferred_style">
                <p class="text-neutral-400 text-sm font-medium">Estilo Preferido</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_style }}</p>
              </div>

              <div v-if="service?.preferred_colors">
                <p class="text-neutral-400 text-sm font-medium">Preferência de Cores</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.preferred_colors }}</p>
              </div>

              <div v-if="service?.colors_to_avoid">
                <p class="text-neutral-400 text-sm font-medium">Cores a Evitar</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.colors_to_avoid }}</p>
              </div>

              <div v-if="service?.inspiring_logos">
                <p class="text-neutral-400 text-sm font-medium">Logos Inspiradores</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos }}</p>
              </div>

              <div v-if="service?.inspiring_logos_observations">
                <p class="text-neutral-400 text-sm font-medium">O que Chamou Atenção</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.inspiring_logos_observations }}</p>
              </div>

              <div v-if="service?.typography_style">
                <p class="text-neutral-400 text-sm font-medium">Tipografia</p>
                <p class="text-neutral-100 mt-2 text-sm leading-relaxed">{{ service.typography_style }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Histórico de Rejeição -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Histórico de Rejeições</h3>
            
            <div v-if="service?.comments && service.comments.length > 0" class="space-y-4 mb-4 max-h-96 overflow-y-auto">
              <div v-for="comment in service.comments" :key="comment.id" class="bg-neutral-700 rounded-lg p-4 border-l-4 border-red-500">
                <!-- Header with user and date -->
                <div class="flex items-start justify-between mb-2">
                  <div>
                    <p class="text-neutral-100 font-medium text-sm">{{ comment.user?.name || 'Admin' }}</p>
                    <p class="text-neutral-400 text-xs">{{ formatCommentDate(comment.created_at) }}</p>
                  </div>
                </div>

                <!-- Comment Text or Audio -->
                <div v-if="comment.comment_text" class="text-neutral-100 text-sm leading-relaxed">
                  {{ comment.comment_text }}
                </div>
                <div v-if="comment.audio_path" class="flex items-center gap-2 mt-2">
                  <svg xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24" class="w-5 h-5 text-red-400">
                    <path d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5h4V7h2v5h4l-5 5z" />
                  </svg>
                  <audio controls class="h-8 flex-1">
                    <source :src="`/storage/${comment.audio_path}`" type="audio/webm" />
                    Seu navegador não suporta reprodução de áudio.
                  </audio>
                </div>
              </div>
            </div>

            <div v-else class="text-neutral-400 text-sm italic">
              Nenhuma rejeição ainda
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'

const page = usePage()
const currentUserId = computed(() => (page.props as any).auth?.user?.id)

const props = defineProps<{
  service: any
  statusLabels: Record<string, string>
  priorityLabels: Record<string, string>
  logoStatuses: Record<string, string>
}>()

const carouselReferenceIndex = ref(0)
const carouselDeliverableIndex = ref(0)
const activeTab = ref('reference')
const isStartingWork = ref(false)
const isAdjustingWork = ref(false)
const isSubmittingDelivery = ref(false)

const typeLabels = {
  development: 'Desenvolver',
  vectorization: 'Vetorizar',
}

const referenceFiles = computed(() => {
  if (!props.service?.reference_file_path) return []
  try {
    const parsed = JSON.parse(props.service.reference_file_path)
    return Array.isArray(parsed) ? parsed : []
  } catch {
    return []
  }
})

const hasBriefingData = computed(() => {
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
  return fields.some(field => props.service?.[field])
})

// Carrosel Arquivos de Referência: Mostra apenas as referências
const carouselReferences = computed(() => {
  return referenceFiles.value
})

// Carrosel Arquivos Entregues: Mostra colored, white e black_white
const carouselDeliverables = computed(() => {
  const deliverables = []
  
  // Se houver colored, white ou black_white, retorna esses arquivos
  if (props.service?.colored) {
    deliverables.push(props.service.colored)
  }
  if (props.service?.white) {
    deliverables.push(props.service.white)
  }
  if (props.service?.black_white) {
    deliverables.push(props.service.black_white)
  }
  
  return deliverables
})

// Verifica se há arquivos entregues (colored, white ou black_white)
const hasDeliverables = computed(() => {
  return !!(props.service?.colored || props.service?.white || props.service?.black_white)
})

// Watch para atualizar activeTab quando hasDeliverables muda
watch(
  () => hasDeliverables.value,
  (hasDeliv) => {
    if (hasDeliv) {
      activeTab.value = 'deliverable'
    } else {
      activeTab.value = 'reference'
    }
  },
  { immediate: true }
)

const statusLabels = computed(() => props.statusLabels || {})
const priorityLabels = computed(() => props.priorityLabels || {})

const formatDate = (date: string | null) => {
  if (!date) return '-'
  const dateObj = new Date(date)
  return dateObj.toLocaleDateString('pt-BR', {
    year: '2-digit',
    month: '2-digit',
    day: '2-digit',
  })
}

const formatCommentDate = (date: string | null) => {
  if (!date) return '-'
  const dateObj = new Date(date)
  return dateObj.toLocaleDateString('pt-BR', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit',
  })
}

const formatTerm = (term: string | null) => {
  if (!term) return '-'
  const termDate = new Date(term)
  return termDate.toLocaleDateString('pt-BR', {
    year: '2-digit',
    month: '2-digit',
    day: '2-digit',
  })
}

const getTermClass = (term: string | null) => {
  if (!term) return 'text-neutral-400'
  const termDate = new Date(term)
  const today = new Date()
  const diffTime = termDate.getTime() - today.getTime()
  const diffDays = Math.ceil(diffTime / (1000 * 60 * 60 * 24))
  
  if (diffDays < 0) {
    return 'text-red-400'
  }
  if (diffDays <= 2) {
    return 'text-orange-400'
  }
  if (diffDays <= 5) {
    return 'text-yellow-400'
  }
  return 'text-green-400'
}

const isImageFile = (path: string) => {
  const imageExtensions = ['.jpg', '.jpeg', '.png', '.gif', '.webp', '.svg']
  return imageExtensions.some(ext => path.toLowerCase().endsWith(ext))
}

const getFileName = (path: string) => {
  return path.split('/').pop() || 'arquivo'
}

const getUserRole = (role: string) => {
  const roleMap: Record<string, string> = {
    admin: 'Admin',
    owner: 'Proprietário',
    collaborator: 'Colaborador',
  }
  return roleMap[role] || role
}

const getStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
  }
  return classes[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const getPriorityClass = (priority: string) => {
  const classes: Record<string, string> = {
    low: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    medium: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    high: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    urgent: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
  }
  return classes[priority] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

// Funções do carrossel para Referências
const nextReferenceSlide = () => {
  if (carouselReferenceIndex.value < carouselReferences.value.length - 1) {
    carouselReferenceIndex.value++
  }
}

const previousReferenceSlide = () => {
  if (carouselReferenceIndex.value > 0) {
    carouselReferenceIndex.value--
  }
}

// Funções do carrossel para Arquivos Entregues
const nextDeliverableSlide = () => {
  if (carouselDeliverableIndex.value < carouselDeliverables.value.length - 1) {
    carouselDeliverableIndex.value++
  }
}

const previousDeliverableSlide = () => {
  if (carouselDeliverableIndex.value > 0) {
    carouselDeliverableIndex.value--
  }
}

// Iniciar trabalho
const startWork = async () => {
  isStartingWork.value = true
  try {
    await router.post(`/colab/services/${props.service.id}/start`, {}, {
      preserveState: true,
      preserveScroll: true,
    })
  } catch (error) {
    console.error('Error starting work:', error)
  } finally {
    isStartingWork.value = false
  }
}

// Ajustar trabalho rejeitado
const adjustWork = async () => {
  isAdjustingWork.value = true
  try {
    await router.post(`/colab/services/${props.service.id}/adjust`, {}, {
      preserveState: true,
      preserveScroll: true,
    })
  } catch (error) {
    console.error('Error adjusting work:', error)
  } finally {
    isAdjustingWork.value = false
  }
}

// Carregar e enviar arquivo
const handleFileUpload = async (fieldName: string, event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  
  if (!file) return
  
  const formData = new FormData()
  formData.append(fieldName, file)
  
  try {
    await router.post(`/colab/services/${props.service.id}/upload-file`, formData as any, {
      headers: {
        'Content-Type': 'multipart/form-data',
      },
      preserveState: true,
      preserveScroll: true,
    })
  } catch (error) {
    console.error('Error uploading file:', error)
  }
}

// Submeter Entrega
const submitDelivery = async () => {
  isSubmittingDelivery.value = true
  try {
    await router.post(`/colab/services/${props.service.id}/submit-delivery`, {}, {
      preserveState: true,
      preserveScroll: true,
    })
  } catch (error) {
    console.error('Error submitting delivery:', error)
  } finally {
    isSubmittingDelivery.value = false
  }
}
</script>
