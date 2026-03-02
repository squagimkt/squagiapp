<template>
  <AppLayout>
    <Head :title="`Solicitação de Arte - ${service?.id || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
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
          <!-- Card: Arquivo de Referência - Carrossel -->
          <div v-if="carouselReferences.length > 0 || carouselSubmittedImages.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Abas dentro do card (aparecem apenas se houver referência E imagem final) -->
            <div v-if="carouselReferences.length > 0 && carouselSubmittedImages.length > 0" class="flex gap-2 mb-4 flex-wrap">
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
                v-if="carouselSubmittedImages.length > 0"
                @click="activeTab = 'submitted'"
                :class="[
                  'px-3 py-1 text-xs font-medium rounded transition-colors',
                  activeTab === 'submitted'
                    ? 'bg-blue-600 text-white'
                    : 'bg-neutral-700 text-neutral-400 hover:bg-neutral-600'
                ]"
              >
                Arte
              </button>
            </div>
            
            <!-- Carrosel Container - Referências -->
            <div v-if="activeTab === 'reference' || carouselSubmittedImages.length === 0" class="relative group">
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;" @contextmenu.prevent>
                  <!-- Imagem detectada -->
                  <div v-if="carouselReferences[carouselReferenceIndex] && isImageFile(carouselReferences[carouselReferenceIndex])" class="flex items-center justify-center w-full h-full select-none">
                    <img 
                      :src="getImagePath(carouselReferences[carouselReferenceIndex])" 
                      :alt="`Referência ${carouselReferenceIndex + 1}`" 
                      class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                      @contextmenu.prevent
                      @dragstart.prevent
                      @error="handleImageError"
                    />
                  </div>
                  <!-- Arquivo não é imagem -->
                  <div v-else class="text-center py-16">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-400 mx-auto mb-3">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h4.875a2.625 2.625 0 0 0 2.625-2.625V4.5m0 0H5.25A2.25 2.25 0 0 0 3 6.75V15m0 0a2.25 2.25 0 0 0 2.25 2.25h13.5A2.25 2.25 0 0 0 21 15" />
                    </svg>
                    <p class="text-neutral-400 text-sm font-medium">{{ getFileName(carouselReferences[carouselReferenceIndex]) }}</p>
                    <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                  </div>
                  
                  <!-- Indicador de slide -->
                  <div v-if="carouselReferences.length > 1" class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                    {{ carouselReferenceIndex + 1 }} / {{ carouselReferences.length }}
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



            <!-- Carrosel Container - Imagens Enviadas -->
            <div v-if="activeTab === 'submitted' && carouselSubmittedImages.length > 0" class="relative group mt-6">
              <div class="bg-neutral-700 rounded-lg overflow-hidden">
                <div class="bg-neutral-900 flex items-center justify-center hover:bg-neutral-800 transition relative" style="height: 70vh;" @contextmenu.prevent>
                  <!-- Imagem detectada -->
                  <div v-if="carouselSubmittedImages[carouselSubmittedIndex] && isImageFile(carouselSubmittedImages[carouselSubmittedIndex]?.path)" class="flex items-center justify-center w-full h-full select-none">
                    <img 
                      :src="getImagePath(carouselSubmittedImages[carouselSubmittedIndex]?.path)" 
                      :alt="`Imagem Enviada ${carouselSubmittedIndex + 1}`" 
                      class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                      @contextmenu.prevent
                      @dragstart.prevent
                      @error="handleImageError"
                    />
                  </div>
                  <!-- Arquivo não é imagem -->
                  <div v-else class="text-center py-16">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-12 h-12 text-neutral-400 mx-auto mb-3">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h4.875a2.625 2.625 0 0 0 2.625-2.625V4.5m0 0H5.25A2.25 2.25 0 0 0 3 6.75V15m0 0a2.25 2.25 0 0 0 2.25 2.25h13.5A2.25 2.25 0 0 0 21 15" />
                    </svg>
                    <p class="text-neutral-400 text-sm font-medium">{{ getFileName(carouselSubmittedImages[carouselSubmittedIndex]?.path || '') }}</p>
                    <p class="text-neutral-500 text-xs mt-1">{{ carouselSubmittedImages[carouselSubmittedIndex]?.type }}</p>
                  </div>
                  
                  <!-- Indicador de slide -->
                  <div v-if="carouselSubmittedImages.length > 1" class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                    {{ carouselSubmittedIndex + 1 }} / {{ carouselSubmittedImages.length }}
                  </div>
                </div>

                <!-- Seta Anterior (Esquerda) -->
                <button
                  v-if="carouselSubmittedImages.length > 1 && carouselSubmittedIndex > 0"
                  @click="previousSubmittedSlide"
                  class="absolute left-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                  </svg>
                </button>

                <!-- Seta Próxima (Direita) -->
                <button
                  v-if="carouselSubmittedImages.length > 1 && carouselSubmittedIndex < carouselSubmittedImages.length - 1"
                  @click="nextSubmittedSlide"
                  class="absolute right-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M8.25 4.5L15.75 12l-7.5 7.5" />
                  </svg>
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
                <p class="text-neutral-100 font-medium">#{{ service?.id }}</p>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo</p>
                <p class="text-neutral-100 font-medium">{{ typeLabels[service?.type] || service?.type }}</p>
              </div>
              <div v-if="service?.for_graphic_printing" class="p-3 bg-blue-900/30 border border-blue-700/50 rounded">
                <p class="text-blue-300 text-sm font-medium">Esta arte será impressa em gráfica.</p>
              </div>
              <div v-if="service?.width || service?.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Unidade</p>
                <p class="text-neutral-100 font-medium">{{ getUnitLabel(service?.unit) }}</p>
              </div>
              <div v-if="service?.width || service?.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Largura</p>
                <p class="text-neutral-100 font-medium">{{ service?.width }}</p>
              </div>
              <div v-if="service?.width || service?.height">
                <p class="text-neutral-400 text-xs font-medium uppercase">Altura</p>
                <p class="text-neutral-100 font-medium">{{ service?.height }}</p>
              </div>
              <div v-if="service?.art_quantity">
                <p class="text-neutral-400 text-xs font-medium uppercase">Quantidade de Arte (Página)</p>
                <p class="text-neutral-100 font-medium">{{ service?.art_quantity }}</p>
              </div>
              <div v-if="service?.printing_type">
                <p class="text-neutral-400 text-xs font-medium uppercase">Tipo de Impressão</p>
                <p class="text-neutral-100 font-medium">{{ service?.printing_type }}</p>
              </div>
              <div v-if="service?.template_file">
                <button
                  @click="downloadTemplate"
                  class="flex items-center gap-2 text-blue-400 hover:text-blue-300 transition-colors"
                  title="Baixar Gabarito"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 0 0 5.25 21h13.5A2.25 2.25 0 0 0 21 18.75V16.5M16.5 12L12 16.5m0 0L7.5 12m4.5 4.5V3" />
                  </svg>
                  <span class="text-sm">Gabarito</span>
                </button>
              </div>
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Status</p>
                <span :class="['mt-1 inline-block', getStatusClass(service?.status)]">
                  {{ getStatusLabel(service?.status) }}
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
                <p class="text-neutral-400 text-xs font-medium uppercase">Atualizado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.updated_at) }}</p>
              </div>
              <div v-if="service?.status !== 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Prazo</p>
                <p :class="['font-medium text-sm mt-1', getTermClass(service?.term)]">
                  {{ formatTerm(service?.term) }}
                </p>
              </div>
              <div v-if="service?.completed_at">
                <p class="text-neutral-400 text-xs font-medium uppercase">Concluído em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.completed_at) }}</p>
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
                  v-else-if="service?.status === 'rejected'"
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

          <!-- Card: Empresa Detalhado -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Empresa</h3>

            <!-- Quando NÃO está em andamento: apenas nome + mensagem -->
            <template v-if="service?.status !== 'in_progress'">
              <div class="space-y-4">
                <!-- Seção: Nome da Empresa -->
                <div>
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-1">Nome</p>
                  <p class="text-neutral-100">{{ service?.company?.name || '-' }}</p>
                </div>

                <!-- Mensagem -->
                <div class="border-t border-neutral-700 pt-3">
                  <p class="text-xs text-neutral-500 italic">
                    Mais informações disponíveis após começar o serviço.
                  </p>
                </div>
              </div>
            </template>

            <!-- Quando está em andamento: informações completas -->
            <template v-else>
              <div class="space-y-4">
                <!-- Seção: Nome da Empresa -->
                <div>
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-1">Nome</p>
                  <p class="text-neutral-100">{{ service?.company?.name || '-' }}</p>
                </div>

                <!-- Seção: Contato -->
                <div v-if="(service?.company?.email || service?.company?.phone || service?.company?.website) && service?.status !== 'pending'">
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Contato</p>
                  <div class="space-y-1 text-sm">
                    <p v-if="service?.company?.email" class="text-neutral-100 cursor-pointer hover:text-blue-400 transition-colors" @click="copyToClipboard(service.company.email, 'Email')" title="Clique para copiar">
                      {{ service.company.email }}
                    </p>
                    <p v-if="service?.company?.phone" class="text-neutral-100 cursor-pointer hover:text-blue-400 transition-colors" @click="copyToClipboard(service.company.phone, 'Telefone')" title="Clique para copiar">
                      {{ service.company.phone }}
                    </p>
                    <p v-if="service?.company?.website" class="text-neutral-100">
                      <a :href="service.company.website" target="_blank" class="text-blue-400 hover:text-blue-300 underline">
                        {{ service.company.website }}
                      </a>
                    </p>
                  </div>
                </div>

                <!-- Seção: Redes Sociais (Apenas em andamento) -->
                <div v-if="service?.company?.socials" class="border-t border-neutral-700 pt-3">
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Redes Sociais</p>
                  <div class="space-y-1 text-sm">
                    <p v-if="service.company.socials?.facebook">
                      <a :href="service.company.socials.facebook" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073Z"/></svg>
                        <span>Facebook</span>
                      </a>
                    </p>
                    <p v-if="service.company.socials?.instagram">
                      <a :href="service.company.socials.instagram" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M12 18C15.3137 18 18 15.3137 18 12C18 8.68629 15.3137 6 12 6C8.68629 6 6 8.68629 6 12C6 15.3137 8.68629 18 12 18ZM12 16C14.2091 16 16 14.2091 16 12C16 9.79086 14.2091 8 12 8C9.79086 8 8 9.79086 8 12C8 14.2091 9.79086 16 12 16Z"/>
                          <path d="M18 5C17.4477 5 17 5.44772 17 6C17 6.55228 17.4477 7 18 7C18.5523 7 19 6.55228 19 6C19 5.44772 18.5523 5 18 5Z"/>
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M1.65396 4.27606C1 5.55953 1 7.23969 1 10.6V13.4C1 16.7603 1 18.4405 1.65396 19.7239C2.2292 20.8529 3.14708 21.7708 4.27606 22.346C5.55953 23 7.23969 23 10.6 23H13.4C16.7603 23 18.4405 23 19.7239 22.346C20.8529 21.7708 21.7708 20.8529 22.346 19.7239C23 18.4405 23 16.7603 23 13.4V10.6C23 7.23969 23 5.55953 22.346 4.27606C21.7708 3.14708 20.8529 2.2292 19.7239 1.65396C18.4405 1 16.7603 1 13.4 1H10.6C7.23969 1 5.55953 1 4.27606 1.65396C3.14708 2.2292 2.2292 3.14708 1.65396 4.27606ZM13.4 3H10.6C8.88684 3 7.72225 3.00156 6.82208 3.0751C5.94524 3.14674 5.49684 3.27659 5.18404 3.43597C4.43139 3.81947 3.81947 4.43139 3.43597 5.18404C3.27659 5.49684 3.14674 5.94524 3.0751 6.82208C3.00156 7.72225 3 8.88684 3 10.6V13.4C3 15.1132 3.00156 16.2777 3.0751 17.1779C3.14674 18.0548 3.27659 18.5032 3.43597 18.816C3.81947 19.5686 4.43139 20.1805 5.18404 20.564C5.49684 20.7234 5.94524 20.8533 6.82208 20.9249C7.72225 20.9984 8.88684 21 10.6 21H13.4C15.1132 21 16.2777 20.9984 17.1779 20.9249C18.0548 20.8533 18.5032 20.7234 18.816 20.564C19.5686 20.1805 20.1805 19.5686 20.564 18.816C20.7234 18.5032 20.8533 18.0548 20.9249 17.1779C20.9984 16.2777 21 15.1132 21 13.4V10.6C21 8.88684 20.9984 7.72225 20.9249 6.82208C20.8533 5.94524 20.7234 5.49684 20.564 5.18404C20.1805 4.43139 19.5686 3.81947 18.816 3.43597C18.5032 3.27659 18.0548 3.14674 17.1779 3.0751C16.2777 3.00156 15.1132 3 13.4 3Z"/>
                        </svg>
                        <span>Instagram</span>
                      </a>
                    </p>
                    <p v-if="service.company.socials?.youtube">
                      <a :href="service.company.socials.youtube" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                        <span>YouTube</span>
                      </a>
                    </p>
                    <p v-if="service.company.socials?.linkedin">
                      <a :href="service.company.socials.linkedin" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="-143 145 512 512">
                          <path d="M329,145h-432c-22.1,0-40,17.9-40,40v432c0,22.1,17.9,40,40,40h432c22.1,0,40-17.9,40-40V185C369,162.9,351.1,145,329,145z M41.4,508.1H-8.5V348.4h49.9V508.1z M15.1,328.4h-0.4c-18.1,0-29.8-12.2-29.8-27.7c0-15.8,12.1-27.7,30.5-27.7c18.4,0,29.7,11.9,30.1,27.7C45.6,316.1,33.9,328.4,15.1,328.4z M241,508.1h-56.6v-82.6c0-21.6-8.8-36.4-28.3-36.4c-14.9,0-23.2,10-27,19.6c-1.4,3.4-1.2,8.2-1.2,13.1v86.3H71.8c0,0,0.7-146.4,0-159.7h56.1v25.1c3.3-11,21.2-26.6,49.8-26.6c35.5,0,63.3,23,63.3,72.4V508.1z"/>
                        </svg>
                        <span>LinkedIn</span>
                      </a>
                    </p>
                    <p v-if="service.company.socials?.tiktok">
                      <a :href="service.company.socials.tiktok" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 32 32">
                          <path d="M16.656 1.029c1.637-0.025 3.262-0.012 4.886-0.025 0.054 2.031 0.878 3.859 2.189 5.213l-0.002-0.002c1.411 1.271 3.247 2.095 5.271 2.235l0.028 0.002v5.036c-1.912-0.048-3.71-0.489-5.331-1.247l0.082 0.034c-0.784-0.377-1.447-0.764-2.077-1.196l0.052 0.034c-0.012 3.649 0.012 7.298-0.025 10.934-0.103 1.853-0.719 3.543-1.707 4.954l0.020-0.031c-1.652 2.366-4.328 3.919-7.371 4.011l-0.014 0c-0.123 0.006-0.268 0.009-0.414 0.009-1.73 0-3.347-0.482-4.725-1.319l0.040 0.023c-2.508-1.509-4.238-4.091-4.558-7.094l-0.004-0.041c-0.025-0.625-0.037-1.25-0.012-1.862 0.49-4.779 4.494-8.476 9.361-8.476 0.547 0 1.083 0.047 1.604 0.136l-0.056-0.008c0.025 1.849-0.050 3.699-0.050 5.548-0.423-0.153-0.911-0.242-1.42-0.242-1.868 0-3.457 1.194-4.045 2.861l-0.009 0.030c-0.133 0.427-0.21 0.918-0.21 1.426 0 0.206 0.013 0.41 0.037 0.61l-0.002-0.024c0.332 2.046 2.086 3.59 4.201 3.59 0.061 0 0.121-0.001 0.181-0.004l-0.009 0c1.463-0.044 2.733-0.831 3.451-1.994l0.010-0.018c0.267-0.372 0.45-0.822 0.511-1.311l0.001-0.014c0.125-2.237 0.075-4.461 0.087-6.698 0.012-5.036-0.012-10.060 0.025-15.083z"/>
                        </svg>
                        <span>TikTok</span>
                      </a>
                    </p>
                    <p v-if="service.company.socials?.telegram">
                      <a :href="service.company.socials.telegram" target="_blank" class="inline-flex items-center gap-2 text-neutral-300 hover:text-blue-400 transition-colors">
                        <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                          <path fill-rule="evenodd" clip-rule="evenodd" d="M23.1117 4.49449C23.4296 2.94472 21.9074 1.65683 20.4317 2.227L2.3425 9.21601C0.694517 9.85273 0.621087 12.1572 2.22518 12.8975L6.1645 14.7157L8.03849 21.2746C8.13583 21.6153 8.40618 21.8791 8.74917 21.968C9.09216 22.0568 9.45658 21.9576 9.70712 21.707L12.5938 18.8203L16.6375 21.8531C17.8113 22.7334 19.5019 22.0922 19.7967 20.6549L23.1117 4.49449ZM3.0633 11.0816L21.1525 4.0926L17.8375 20.2531L13.1 16.6999C12.7019 16.4013 12.1448 16.4409 11.7929 16.7928L10.5565 18.0292L10.928 15.9861L18.2071 8.70703C18.5614 8.35278 18.5988 7.79106 18.2947 7.39293C17.9906 6.99479 17.4389 6.88312 17.0039 7.13168L6.95124 12.876L3.0633 11.0816ZM8.17695 14.4791L8.78333 16.6015L9.01614 15.321C9.05253 15.1209 9.14908 14.9366 9.29291 14.7928L11.5128 12.573L8.17695 14.4791Z"/>
                        </svg>
                        <span>Telegram</span>
                      </a>
                    </p>
                  </div>
                </div>

                <!-- Seção: Cores da Marca (Apenas em andamento) -->
                <div v-if="service?.company?.colors?.length > 0" class="border-t border-neutral-700 pt-3">
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Cores</p>
                  <div class="flex flex-wrap gap-2">
                    <div v-for="(color, idx) in service.company.colors" :key="idx" class="flex items-center gap-2 cursor-pointer" @click="copyToClipboard(color.color_code, 'Cor')">
                      <div 
                        class="w-8 h-8 rounded border border-neutral-600 shadow-sm hover:shadow-md transition-shadow" 
                        :style="{ backgroundColor: color.color_code }"
                        :title="`Clique para copiar: ${color.color_code}`"
                      />
                      <span class="text-xs text-neutral-300 hover:text-blue-400 transition-colors">{{ color.color_code }}</span>
                    </div>
                  </div>
                </div>

                <!-- Seção: Tipografias (Apenas em andamento) -->
                <div v-if="service?.company?.fonts?.length > 0" class="border-t border-neutral-700 pt-3">
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Tipografias</p>
                  <div class="space-y-1">
                    <div v-for="font in service.company.fonts" :key="font.id" class="flex items-center justify-between text-sm">
                      <span class="text-neutral-100 cursor-pointer hover:text-blue-400 transition-colors" @click="copyToClipboard(font.name, 'Tipografia')" :title="`Clique para copiar: ${font.name}`">{{ font.name }}</span>
                      <a v-if="font.font_link" :href="font.font_link" target="_blank" class="text-blue-400 hover:text-blue-300 text-xs underline">
                        Ver
                      </a>
                    </div>
                  </div>
                </div>

                <!-- Seção: Logotipo (Apenas em andamento) -->
                <div v-if="service?.company?.logotipos" class="border-t border-neutral-700 pt-3">
                  <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Logotipo</p>
                  <div class="space-y-1">
                    <button
                      v-if="service.company.logotipos?.favicon"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.favicon)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Favicon
                    </button>
                    <button
                      v-if="service.company.logotipos?.colored"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.colored)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Oficial
                    </button>
                    <button
                      v-if="service.company.logotipos?.white"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.white)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Branco
                    </button>
                    <button
                      v-if="service.company.logotipos?.black_white"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.black_white)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Preto e Branco
                    </button>
                    <button
                      v-if="service.company.logotipos?.brand_identity"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.brand_identity)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Identidade
                    </button>
                    <button
                      v-if="service.company.logotipos?.vectorized"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.vectorized)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Vetorizada
                    </button>
                    <button
                      v-if="service.company.logotipos?.logo_file"
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.logo_file)"
                      class="w-full text-left text-sm text-blue-400 hover:text-blue-300 transition-colors underline"
                    >
                      Arquivo
                    </button>
                  </div>
                </div>

                <!-- Nota de Contato -->
                <div class="border-t border-neutral-700 pt-3">
                  <p class="text-xs text-neutral-400">
                    Contato exclusivamente pela plataforma durante o desenvolvimento
                  </p>
                </div>
              </div>
            </template>
          </div>

          <!-- Card: Descrição -->
          <div v-if="service?.description || service?.description_feed" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Descrição</h3>
            
            <!-- Descrição em Texto -->
            <div v-if="service?.description" class="mb-4">
              <span class="text-xs text-neutral-400 font-medium uppercase">Descrição</span>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ service.description }}</p>
            </div>

            <!-- Legenda Feed -->
            <div v-if="service?.description_feed">
              <span class="text-xs text-neutral-400 font-medium uppercase">Legenda Feed</span>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ service.description_feed }}</p>
            </div>
          </div>

          <!-- Card: Briefing da Arte -->
          <div v-if="service?.briefing" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing</h2>
            <p class="text-neutral-100 text-sm leading-relaxed">{{ service.briefing }}</p>
          </div>

          <!-- Card: Histórico de Rejeição -->
          <div v-if="service?.comments && service.comments.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Histórico de Rejeições</h3>
            
            <div v-if="service?.comments && service.comments.length > 0" class="space-y-4">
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

          <!-- Card: Upload de Arquivos (Entrega) - Aparece quando Em Andamento -->
          <div v-if="service?.status === 'in_progress'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Entrega - Arte</h2>

            <div class="space-y-4">
              <!-- Feed: 1 arquivo de imagem -->
              <template v-if="service?.type === 'feed'">
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">
                    Arquivo Feed (Imagem) *
                    <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP)</span>
                  </label>
                  <input 
                    type="file" 
                    class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                    accept=".png,.jpg,.jpeg,.webp" 
                    @change="handleArtFileUpload('feed', 0, $event)" 
                  />
                  <p v-if="artFiles.feed?.[0]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.feed[0].name }}</p>
                </div>
              </template>

              <!-- Story: 1 arquivo de imagem -->
              <template v-else-if="service?.type === 'story'">
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">
                    Arquivo Story (Imagem) *
                    <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP)</span>
                  </label>
                  <input 
                    type="file" 
                    class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                    accept=".png,.jpg,.jpeg,.webp" 
                    @change="handleArtFileUpload('story', 0, $event)" 
                  />
                  <p v-if="artFiles.story?.[0]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.story[0].name }}</p>
                </div>
              </template>

              <!-- Feed + Story: 2 arquivos de imagem -->
              <template v-else-if="service?.type === 'feed_story'">
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">
                    Arquivo Feed (Imagem) *
                    <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP)</span>
                  </label>
                  <input 
                    type="file" 
                    class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                    accept=".png,.jpg,.jpeg,.webp" 
                    @change="handleArtFileUpload('feed', 0, $event)" 
                  />
                  <p v-if="artFiles.feed?.[0]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.feed[0].name }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">
                    Arquivo Story (Imagem) *
                    <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP)</span>
                  </label>
                  <input 
                    type="file" 
                    class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                    accept=".png,.jpg,.jpeg,.webp" 
                    @change="handleArtFileUpload('story', 0, $event)" 
                  />
                  <p v-if="artFiles.story?.[0]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.story[0].name }}</p>
                </div>
              </template>

              <!-- Custom: Quantidade dinâmica ou arquivo gráfico -->
              <template v-else-if="service?.type === 'custom'">
                <!-- Se for impressão gráfica: 1 arquivo de design + múltiplos previews -->
                <template v-if="service?.for_graphic_printing">
                  <div>
                    <label class="text-neutral-400 text-sm font-medium block mb-2">
                      Arquivo Design (Gráfica) *
                      <span class="text-neutral-500 text-xs">(CDR, PSD, AI, PDF)</span>
                    </label>
                    <input 
                      type="file" 
                      class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                      accept=".cdr,.psd,.ai,.pdf" 
                      @change="handleArtFileUpload('custom', 0, $event)" 
                    />
                    <p v-if="artFiles.custom?.[0]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.custom[0].name }}</p>
                  </div>

                  <!-- Previews para gráfica -->
                  <div class="border-t border-neutral-700 pt-4">
                    <label class="text-neutral-400 text-sm font-medium block mb-2">
                      Previews (Imagens) *
                      <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP - máx: {{ service?.art_quantity || 1 }} arquivo(s))</span>
                    </label>
                    <input 
                      type="file" 
                      multiple
                      class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                      accept=".png,.jpg,.jpeg,.webp" 
                      @change="handleMultipleArtFileUpload('preview', $event)" 
                    />
                    <div v-if="artFiles.preview?.length > 0" class="mt-3 space-y-1">
                      <p class="text-neutral-300 text-xs font-medium">{{ artFiles.preview.length }} arquivo(s) selecionado(s):</p>
                      <div v-for="(file, index) in artFiles.preview" :key="index" class="text-green-400 text-xs ml-2">
                        ✓ {{ file.name }}
                      </div>
                    </div>
                    <p v-if="artFiles.preview?.length > (service?.art_quantity || 1)" class="text-red-400 text-xs mt-2">
                      ⚠ Máximo de {{ service?.art_quantity || 1 }} arquivo(s) permitido(s)
                    </p>
                  </div>
                </template>

                <!-- Se não for gráfica: múltiplos arquivos de imagem em um único input -->
                <template v-else>
                  <div>
                    <label class="text-neutral-400 text-sm font-medium block mb-2">
                      Arquivos de Arte (Imagens) *
                      <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP - máx: {{ service?.art_quantity || 1 }} arquivo(s))</span>
                    </label>
                    <input 
                      type="file" 
                      multiple
                      class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                      accept=".png,.jpg,.jpeg,.webp" 
                      @change="handleMultipleArtFileUpload('custom', $event)" 
                    />
                    <div v-if="artFiles.custom?.length > 0" class="mt-3 space-y-1">
                      <p class="text-neutral-300 text-xs font-medium">{{ artFiles.custom.length }} arquivo(s) selecionado(s):</p>
                      <div v-for="(file, index) in artFiles.custom" :key="index" class="text-green-400 text-xs ml-2">
                        ✓ {{ file.name }}
                      </div>
                    </div>
                    <p v-if="artFiles.custom?.length > (service?.art_quantity || 1)" class="text-red-400 text-xs mt-2">
                      ⚠ Máximo de {{ service?.art_quantity || 1 }} arquivo(s) permitido(s)
                    </p>
                  </div>
                </template>
              </template>

              <!-- Botão Enviar Entrega -->
              <div class="pt-4 border-t border-neutral-700">
                <button
                  @click="submitArtDelivery"
                  :disabled="isSubmittingDelivery || !isArtDeliveryValid"
                  class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
                  :title="isArtDeliveryValid ? '' : 'Preencha todos os campos obrigatórios'"
                >
                  {{ isSubmittingDelivery ? 'Enviando...' : 'Enviar' }}
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch, onMounted, onUnmounted } from 'vue'
import { Head, Link, router, usePage } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'

const page = usePage()
const toast = useToast()
const currentUserId = computed(() => (page.props as any).auth?.user?.id)

// Polling state
const pollingInterval = ref<ReturnType<typeof setInterval> | null>(null)
const isPolling = ref(false)

const props = defineProps<{
  service: any
  statusLabels: Record<string, string>
  priorityLabels: Record<string, string>
  artFilesSubmitted?: Array<{
    id: number
    type: string
    paths: string[]
    created_at: string
  }>
}>()

const carouselReferenceIndex = ref(0)
const carouselSubmittedIndex = ref(0)
const activeTab = ref('reference')
const isStartingWork = ref(false)
const isAdjustingWork = ref(false)
const isSubmittingDelivery = ref(false)
const artFiles = ref<Record<string, File[]>>({
  feed: [],
  story: [],
  custom: [],
  preview: [],
})

const typeLabels = {
  post: 'Post',
  story: 'Story',
  feed: 'Feed',
  feed_story: 'Feed / Story',
  custom: 'Personalizado',
}

const referenceFiles = computed(() => {
  // Props.service vem com reference_file (JSON string do banco)
  if (props.service?.reference_file) {
    try {
      const data = props.service.reference_file
      const parsed = typeof data === 'string' ? JSON.parse(data) : data
      return Array.isArray(parsed) ? parsed : [parsed]
    } catch (e) {
      console.warn('Erro ao parsear reference_file:', e)
      return []
    }
  }
  
  return []
})

// Carrosel Arquivos de Referência
const carouselReferences = computed(() => {
  return referenceFiles.value
})

// Carrosel Arquivos Enviados (salvo no banco) - Agrega TODAS as imagens enviadas
const latestSubmittedImage = computed(() => {
  if (!props.artFilesSubmitted || props.artFilesSubmitted.length === 0) {
    return null
  }
  
  // Ordena por created_at DESC
  const sorted = [...props.artFilesSubmitted].sort((a, b) => {
    const dateA = new Date(a.created_at).getTime()
    const dateB = new Date(b.created_at).getTime()
    return dateB - dateA  // DESC order
  })
  
  // Agregar todos os paths de TODOS os registros
  const allPaths: string[] = []
  let latestDate = null
  let latestType = null
  
  sorted.forEach((record) => {
    // Pega todos os paths deste registro
    if (record.paths && Array.isArray(record.paths)) {
      allPaths.push(...record.paths)
    }
    
    // Pega a data mais recente e o tipo mais recente
    if (!latestDate || new Date(record.created_at).getTime() > new Date(latestDate).getTime()) {
      latestDate = record.created_at
      latestType = record.type
    }
  })
  
  if (allPaths.length === 0) {
    return null
  }
  
  return {
    paths: allPaths,
    type: latestType,
    created_at: latestDate,
  }
})

// Carrosel Arquivos Enviados (para navegação entre imagens do arquivo final)
const carouselSubmittedImages = computed(() => {
  if (!latestSubmittedImage.value || !latestSubmittedImage.value.paths) {
    return []
  }
  
  return latestSubmittedImage.value.paths.map((path) => ({
    path,
    type: latestSubmittedImage.value!.type,
    created_at: latestSubmittedImage.value!.created_at,
  }))
})

// Verifica se há arquivos entregues ou imagens enviadas
const hasDeliverables = computed(() => {
  return carouselReferences.value.length > 0 || carouselSubmittedImages.value.length > 0
})

// Validação da entrega de arte
const isArtDeliveryValid = computed(() => {
  const type = props.service?.type

  if (type === 'feed') {
    return artFiles.value.feed?.length > 0
  }
  if (type === 'story') {
    return artFiles.value.story?.length > 0
  }
  if (type === 'feed_story') {
    return artFiles.value.feed?.length > 0 && artFiles.value.story?.length > 0
  }
  if (type === 'custom') {
    if (props.service?.for_graphic_printing) {
      // GRAPHIC: Must have design file AND at least 1 preview (max = art_quantity)
      const maxQuantity = props.service?.art_quantity || 1
      const hasDesignFile = artFiles.value.custom?.length > 0 && artFiles.value.custom[0] instanceof File
      const hasValidPreviews = artFiles.value.preview?.length > 0 && artFiles.value.preview?.length <= maxQuantity
      
      return hasDesignFile && hasValidPreviews
    } else {
      // REGULAR CUSTOM: Must have at least 1 image, max = art_quantity
      const maxQuantity = props.service?.art_quantity || 1
      return artFiles.value.custom?.length > 0 && artFiles.value.custom?.length <= maxQuantity
    }
  }

  return false
})

// Watch para atualizar activeTab quando carouselSubmittedImages muda
watch(
  () => carouselSubmittedImages.value.length,
  (length) => {
    if (length > 0) {
      activeTab.value = 'submitted'
    } else {
      activeTab.value = 'reference'
    }
  },
  { immediate: true }
)

const statusLabels = computed(() => props.statusLabels || {})
const priorityLabels = computed(() => props.priorityLabels || {})

const getStatusLabel = (status: string) => {
  const labels: Record<string, string> = {
    pending: 'Pendente',
    waiting_payment: 'Pendente',
    in_progress: 'Andamento',
    awaiting_review: 'Aguardando Revisão',
    rejected: 'Rejeitado',
    completed: 'Concluído',
    canceled: 'Cancelado',
  }
  return labels[status] || status
}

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

const getImagePath = (path: string) => {
  if (!path) return ''
  // Se já começa com / ou http, retorna como está
  if (path.startsWith('/') || path.startsWith('http')) {
    return path
  }
  // Caso contrário, adiciona /storage/
  return `/storage/${path}`
}

const handleImageError = (event: Event) => {
  const img = event.target as HTMLImageElement
  console.error('Erro ao carregar imagem:', img.src)
  // Opcional: mostrar um placeholder ou ícone de erro
}

const getStatusClass = (status: string) => {
  const classes: Record<string, string> = {
    pending: 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    waiting_payment: 'px-2 py-1 rounded bg-orange-900/50 text-orange-400',
    in_progress: 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    awaiting_review: 'px-2 py-1 rounded bg-purple-900/50 text-purple-400',
    rejected: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    completed: 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    canceled: 'px-2 py-1 rounded bg-red-900/50 text-red-400',
  }
  return classes[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const getPriorityClass = (priority: string) => {
  const classes: Record<string, string> = {
    low: 'px-3 py-1 bg-blue-900 text-blue-200 rounded',
    medium: 'px-3 py-1 bg-green-900 text-green-200 rounded',
    high: 'px-3 py-1 bg-orange-900 text-orange-200 rounded',
    urgent: 'px-3 py-1 bg-red-900 text-red-200 rounded',
  }
  return classes[priority] || 'px-3 py-1 bg-neutral-700 text-neutral-200 rounded'
}

const getUnitLabel = (unit: string) => {
  const labels: Record<string, string> = {
    pixels: 'Pixels',
    inches: 'Polegadas',
    millimeters: 'Milímetros',
    centimeters: 'Centímetros',
    meters: 'Metros',
  }
  return labels[unit] || unit
}

const downloadTemplate = () => {
  if (props.service?.template_file) {
    const link = document.createElement('a')
    link.href = `/storage/${props.service.template_file}`
    link.download = 'gabarito.zip'
    document.body.appendChild(link)
    link.click()
    document.body.removeChild(link)
  }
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

// Funções do carrossel para Arquivos Enviados
const nextSubmittedSlide = () => {
  if (carouselSubmittedIndex.value < carouselSubmittedImages.value.length - 1) {
    carouselSubmittedIndex.value++
  }
}

const previousSubmittedSlide = () => {
  if (carouselSubmittedIndex.value > 0) {
    carouselSubmittedIndex.value--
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
    const response = await fetch(`/colab/services/${props.service.id}/adjust`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData?.error || `HTTP error! status: ${response.status}`)
    }

    const data = await response.json()
    
    if (data.success) {
      toast.success(data.message || 'Ajustes liberados com sucesso!')
      setTimeout(() => {
        window.location.reload()
      }, 1500)
    } else {
      throw new Error(data.error || 'Erro ao ajustar trabalho')
    }
  } catch (error) {
    console.error('Error adjusting work:', error)
    toast.error(`Erro: ${error instanceof Error ? error.message : 'Tente novamente.'}`)
  } finally {
    isAdjustingWork.value = false
  }
}

// Carregar arquivo em memória
const handleArtFileUpload = (type: 'feed' | 'story' | 'custom' | 'preview', index: number, event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]

  if (!file) return

  if (!artFiles.value[type]) {
    artFiles.value[type] = []
  }

  artFiles.value[type][index] = file
}

// Carregar múltiplos arquivos
const handleMultipleArtFileUpload = (type: 'preview' | 'custom', event: Event) => {
  const target = event.target as HTMLInputElement
  const files = target.files

  if (!files || files.length === 0) return

  const maxQuantity = props.service?.art_quantity || 1
  const newFiles = Array.from(files)
  
  // Debug: Log what's being added
  console.log(`📁 [${type.toUpperCase()}] Selecting ${newFiles.length} file(s), max allowed: ${maxQuantity}`)
  newFiles.forEach((f, idx) => {
    console.log(`  [${idx + 1}]`, { name: f.name, size: f.size })
  })
  
  // Resetar e pegar apenas os arquivos selecionados (respeitando limite)
  console.log(`🔧 Creating new array with ${maxQuantity === 1 ? 'up to' : ''} ${maxQuantity} file(s)...`)
  const slicedFiles = newFiles.slice(0, maxQuantity)
  console.log(`🔧 Sliced array length: ${slicedFiles.length}`)
  
  artFiles.value[type] = slicedFiles
  
  console.log(`✅ Total files in artFiles.${type} after selection: ${artFiles.value[type].length}`)
  
  // CRITICAL: Verify immediately after assignment
  console.log(`🔴 VERIFY: artFiles.${type} right after assignment:`, {
    length: artFiles.value[type]?.length,
    files: artFiles.value[type]?.map((f: File) => ({ name: f.name, size: f.size })),
  })
}

// Submeter Entrega de Arte
const submitArtDelivery = async () => {
  if (!isArtDeliveryValid.value) {
    toast.error('Preencha todos os campos obrigatórios')
    return
  }

  // Extra validation for graphic printing
  if (props.service?.type === 'custom' && props.service?.for_graphic_printing) {
    if (!artFiles.value.custom?.[0]) {
      toast.error('Arquivo de design (PSD, AI, CDR, PDF) é obrigatório')
      return
    }
    if (!artFiles.value.preview?.length || artFiles.value.preview.length === 0) {
      toast.error('Pelo menos uma imagem de preview é obrigatória')
      return
    }
  }

  isSubmittingDelivery.value = true
  try {
    const formData = new FormData()
    formData.append('service_art_id', props.service.id)
    formData.append('type', props.service.type)

    let filesAddedCount = 0

    // Adiciona arquivos baseado no tipo
    if (props.service.type === 'feed' && artFiles.value.feed?.length > 0) {
      formData.append('files', artFiles.value.feed[0])
      filesAddedCount++
    } else if (props.service.type === 'story' && artFiles.value.story?.length > 0) {
      formData.append('files', artFiles.value.story[0])
      filesAddedCount++
    } else if (props.service.type === 'feed_story') {
      if (artFiles.value.feed?.length > 0) {
        formData.append('files[]', artFiles.value.feed[0])
        filesAddedCount++
      }
      if (artFiles.value.story?.length > 0) {
        formData.append('files[]', artFiles.value.story[0])
        filesAddedCount++
      }
    } else if (props.service.type === 'custom') {
      if (props.service.for_graphic_printing) {
        // Design file - use separate field 'design_file'
        if (artFiles.value.custom?.length > 0 && artFiles.value.custom[0]) {
          const designFile = artFiles.value.custom[0]
          formData.append('design_file', designFile)
          filesAddedCount++
        }
        
        // Preview files - use 'files[]' field (array notation so Laravel receives array)
        if (artFiles.value.preview?.length > 0) {
          artFiles.value.preview.forEach((file: File) => {
            formData.append('files[]', file)
            filesAddedCount++
          })
        }
      } else {
        // Regular custom files - send all files in 'files[]' array
        if (artFiles.value.custom?.length > 0) {
          artFiles.value.custom.forEach((file: File) => {
            formData.append('files[]', file)
            filesAddedCount++
          })
        }
      }
    }

    console.log(`📤 Total files added to FormData: ${filesAddedCount}`)

    const response = await fetch(`/colab/services/${props.service.id}/submit-art`, {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    if (!response.ok) {
      const errorData = await response.json()
      throw new Error(errorData?.error || `HTTP error! status: ${response.status}`)
    }

    toast.success('Arquivos enviados com sucesso!')
    setTimeout(() => {
      window.location.reload()
    }, 1500)
  } catch (error) {
    console.error('Error submitting art delivery:', error)
    toast.error(`Erro ao enviar arquivos: ${error instanceof Error ? error.message : 'Tente novamente.'}`)
  } finally {
    isSubmittingDelivery.value = false
  }
}

// Copiar para clipboard
const copyToClipboard = async (text: string, fieldName: string = '') => {
  if (!text) return
  try {
    await navigator.clipboard.writeText(text)
    toast.success(`${fieldName} copiado!`)
  } catch (error) {
    console.error('Erro ao copiar:', error)
    toast.error('Erro ao copiar. Tente novamente.')
  }
}

// Copiar legenda do post
const copyFeedCaption = () => {
  if (props.service?.description_feed) {
    navigator.clipboard.writeText(props.service.description_feed).then(() => {
      toast.success('Legenda do post copiada!', {
        position: 'top-right',
        timeout: 2000,
      })
    }).catch(() => {
      toast.error('Erro ao copiar!', {
        position: 'top-right',
        timeout: 2000,
      })
    })
  }
}

// Abrir logo em nova aba
const openLogoInNewTab = (path: string) => {
  if (path) {
    window.open(`/storage/${path}`, '_blank')
  }
}

// Check service status via API polling
async function checkServiceStatus() {
  if (!props.service?.id || !isPolling.value) {
    return
  }

  try {
    const response = await fetch(`/api/services/${props.service.id}/status`, {
      method: 'GET',
      headers: {
        'Content-Type': 'application/json',
        'X-Requested-With': 'XMLHttpRequest',
      },
    })

    if (!response.ok) {
      console.warn('⚠️ Status check failed:', response.status)
      return
    }

    const data = await response.json()

    if (!data.success) {
      console.warn('⚠️ Status check failed:', data)
      return
    }

    if (data.collaborator_id !== props.service.collaborator_id) {
      if (data.collaborator_id !== null && data.collaborator_id !== currentUserId.value) {
        toast.info('Ops! Serviço foi iniciado por outro colaborador', {
          timeout: 3000,
        })

        if (pollingInterval.value) {
          clearInterval(pollingInterval.value)
        }
        isPolling.value = false

        setTimeout(() => {
          router.visit('/colab/services')
        }, 2000)
      } else if (data.collaborator_id === currentUserId.value) {
        window.location.reload()
      }
    }
  } catch (error) {
    console.error('❌ Error checking service status:', error)
  }
}

// Lifecycle hooks
onMounted(() => {
  if (props.service?.id) {
    isPolling.value = true
    checkServiceStatus()
    pollingInterval.value = setInterval(() => {
      checkServiceStatus()
    }, 10000)
  }
})

onUnmounted(() => {
  if (pollingInterval.value) {
    clearInterval(pollingInterval.value)
  }
})
</script>
