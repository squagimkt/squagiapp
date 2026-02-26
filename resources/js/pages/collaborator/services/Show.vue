<template>
  <AppLayout>
    <Head :title="`Solicitação de Logo - ${service?.id || 'Carregando...'}`" />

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
                  {{ getStatusLabel(service?.logo_status) }}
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

          <!-- Card: Empresa Detalhado -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Empresa</h3>

            <div class="space-y-4">
              <!-- Seção: Dados Básicos -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Nome</p>
                <p class="text-neutral-100 font-medium">{{ service?.company?.name || '-' }}</p>
              </div>

              <div v-if="(service?.company?.email || service?.company?.phone || service?.company?.website) && service?.logo_status !== 'pending'">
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

              <!-- Seção: Redes Sociais -->
              <div v-if="(service?.company?.socials && hasSocials) && service?.logo_status !== 'pending'" class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Redes Sociais</p>
                <div class="space-y-1 text-sm">
                  <p v-if="service.company.socials?.facebook">
                    <a :href="service.company.socials.facebook" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M24 12.073c0-6.627-5.373-12-12-12s-12 5.373-12 12c0 5.99 4.388 10.954 10.125 11.854v-8.385H7.078v-3.47h3.047V9.43c0-3.007 1.792-4.669 4.533-4.669 1.312 0 2.686.235 2.686.235v2.953H15.83c-1.491 0-1.956.925-1.956 1.874v2.25h3.328l-.532 3.47h-2.796v8.385C19.612 23.027 24 18.062 24 12.073Z"/></svg>
                      <span>Facebook</span>
                    </a>
                  </p>
                  <p v-if="service.company.socials?.instagram">
                    <a :href="service.company.socials.instagram" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M12 18C15.3137 18 18 15.3137 18 12C18 8.68629 15.3137 6 12 6C8.68629 6 6 8.68629 6 12C6 15.3137 8.68629 18 12 18ZM12 16C14.2091 16 16 14.2091 16 12C16 9.79086 14.2091 8 12 8C9.79086 8 8 9.79086 8 12C8 14.2091 9.79086 16 12 16Z"/>
                        <path d="M18 5C17.4477 5 17 5.44772 17 6C17 6.55228 17.4477 7 18 7C18.5523 7 19 6.55228 19 6C19 5.44772 18.5523 5 18 5Z"/>
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M1.65396 4.27606C1 5.55953 1 7.23969 1 10.6V13.4C1 16.7603 1 18.4405 1.65396 19.7239C2.2292 20.8529 3.14708 21.7708 4.27606 22.346C5.55953 23 7.23969 23 10.6 23H13.4C16.7603 23 18.4405 23 19.7239 22.346C20.8529 21.7708 21.7708 20.8529 22.346 19.7239C23 18.4405 23 16.7603 23 13.4V10.6C23 7.23969 23 5.55953 22.346 4.27606C21.7708 3.14708 20.8529 2.2292 19.7239 1.65396C18.4405 1 16.7603 1 13.4 1H10.6C7.23969 1 5.55953 1 4.27606 1.65396C3.14708 2.2292 2.2292 3.14708 1.65396 4.27606ZM13.4 3H10.6C8.88684 3 7.72225 3.00156 6.82208 3.0751C5.94524 3.14674 5.49684 3.27659 5.18404 3.43597C4.43139 3.81947 3.81947 4.43139 3.43597 5.18404C3.27659 5.49684 3.14674 5.94524 3.0751 6.82208C3.00156 7.72225 3 8.88684 3 10.6V13.4C3 15.1132 3.00156 16.2777 3.0751 17.1779C3.14674 18.0548 3.27659 18.5032 3.43597 18.816C3.81947 19.5686 4.43139 20.1805 5.18404 20.564C5.49684 20.7234 5.94524 20.8533 6.82208 20.9249C7.72225 20.9984 8.88684 21 10.6 21H13.4C15.1132 21 16.2777 20.9984 17.1779 20.9249C18.0548 20.8533 18.5032 20.7234 18.816 20.564C19.5686 20.1805 20.1805 19.5686 20.564 18.816C20.7234 18.5032 20.8533 18.0548 20.9249 17.1779C20.9984 16.2777 21 15.1132 21 13.4V10.6C21 8.88684 20.9984 7.72225 20.9249 6.82208C20.8533 5.94524 20.7234 5.49684 20.564 5.18404C20.1805 4.43139 19.5686 3.81947 18.816 3.43597C18.5032 3.27659 18.0548 3.14674 17.1779 3.0751C16.2777 3.00156 15.1132 3 13.4 3Z"/>
                      </svg>
                      <span>Instagram</span>
                    </a>
                  </p>
                  <p v-if="service.company.socials?.youtube">
                    <a :href="service.company.socials.youtube" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24"><path d="M23.498 6.186a3.016 3.016 0 0 0-2.122-2.136C19.505 3.545 12 3.545 12 3.545s-7.505 0-9.377.505A3.017 3.017 0 0 0 .502 6.186C0 8.07 0 12 0 12s0 3.93.502 5.814a3.016 3.016 0 0 0 2.122 2.136c1.871.505 9.376.505 9.376.505s7.505 0 9.377-.505a3.015 3.015 0 0 0 2.122-2.136C24 15.93 24 12 24 12s0-3.93-.502-5.814zM9.545 15.568V8.432L15.818 12l-6.273 3.568z"/></svg>
                      <span>YouTube</span>
                    </a>
                  </p>
                  <p v-if="service.company.socials?.linkedin">
                    <a :href="service.company.socials.linkedin" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="-143 145 512 512">
                        <path d="M329,145h-432c-22.1,0-40,17.9-40,40v432c0,22.1,17.9,40,40,40h432c22.1,0,40-17.9,40-40V185C369,162.9,351.1,145,329,145z M41.4,508.1H-8.5V348.4h49.9V508.1z M15.1,328.4h-0.4c-18.1,0-29.8-12.2-29.8-27.7c0-15.8,12.1-27.7,30.5-27.7c18.4,0,29.7,11.9,30.1,27.7C45.6,316.1,33.9,328.4,15.1,328.4z M241,508.1h-56.6v-82.6c0-21.6-8.8-36.4-28.3-36.4c-14.9,0-23.2,10-27,19.6c-1.4,3.4-1.2,8.2-1.2,13.1v86.3H71.8c0,0,0.7-146.4,0-159.7h56.1v25.1c3.3-11,21.2-26.6,49.8-26.6c35.5,0,63.3,23,63.3,72.4V508.1z"/>
                      </svg>
                      <span>LinkedIn</span>
                    </a>
                  </p>
                  <p v-if="service.company.socials?.tiktok">
                    <a :href="service.company.socials.tiktok" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 32 32">
                        <path d="M16.656 1.029c1.637-0.025 3.262-0.012 4.886-0.025 0.054 2.031 0.878 3.859 2.189 5.213l-0.002-0.002c1.411 1.271 3.247 2.095 5.271 2.235l0.028 0.002v5.036c-1.912-0.048-3.71-0.489-5.331-1.247l0.082 0.034c-0.784-0.377-1.447-0.764-2.077-1.196l0.052 0.034c-0.012 3.649 0.012 7.298-0.025 10.934-0.103 1.853-0.719 3.543-1.707 4.954l0.020-0.031c-1.652 2.366-4.328 3.919-7.371 4.011l-0.014 0c-0.123 0.006-0.268 0.009-0.414 0.009-1.73 0-3.347-0.482-4.725-1.319l0.040 0.023c-2.508-1.509-4.238-4.091-4.558-7.094l-0.004-0.041c-0.025-0.625-0.037-1.25-0.012-1.862 0.49-4.779 4.494-8.476 9.361-8.476 0.547 0 1.083 0.047 1.604 0.136l-0.056-0.008c0.025 1.849-0.050 3.699-0.050 5.548-0.423-0.153-0.911-0.242-1.42-0.242-1.868 0-3.457 1.194-4.045 2.861l-0.009 0.030c-0.133 0.427-0.21 0.918-0.21 1.426 0 0.206 0.013 0.41 0.037 0.61l-0.002-0.024c0.332 2.046 2.086 3.59 4.201 3.59 0.061 0 0.121-0.001 0.181-0.004l-0.009 0c1.463-0.044 2.733-0.831 3.451-1.994l0.010-0.018c0.267-0.372 0.45-0.822 0.511-1.311l0.001-0.014c0.125-2.237 0.075-4.461 0.087-6.698 0.012-5.036-0.012-10.060 0.025-15.083z"/>
                      </svg>
                      <span>TikTok</span>
                    </a>
                  </p>
                  <p v-if="service.company.socials?.telegram">
                    <a :href="service.company.socials.telegram" target="_blank" class="inline-flex items-center gap-2 text-neutral-300">
                      <svg class="w-4 h-4" fill="currentColor" viewBox="0 0 24 24">
                        <path fill-rule="evenodd" clip-rule="evenodd" d="M23.1117 4.49449C23.4296 2.94472 21.9074 1.65683 20.4317 2.227L2.3425 9.21601C0.694517 9.85273 0.621087 12.1572 2.22518 12.8975L6.1645 14.7157L8.03849 21.2746C8.13583 21.6153 8.40618 21.8791 8.74917 21.968C9.09216 22.0568 9.45658 21.9576 9.70712 21.707L12.5938 18.8203L16.6375 21.8531C17.8113 22.7334 19.5019 22.0922 19.7967 20.6549L23.1117 4.49449ZM3.0633 11.0816L21.1525 4.0926L17.8375 20.2531L13.1 16.6999C12.7019 16.4013 12.1448 16.4409 11.7929 16.7928L10.5565 18.0292L10.928 15.9861L18.2071 8.70703C18.5614 8.35278 18.5988 7.79106 18.2947 7.39293C17.9906 6.99479 17.4389 6.88312 17.0039 7.13168L6.95124 12.876L3.0633 11.0816ZM8.17695 14.4791L8.78333 16.6015L9.01614 15.321C9.05253 15.1209 9.14908 14.9366 9.29291 14.7928L11.5128 12.573L8.17695 14.4791Z"/>
                      </svg>
                      <span>Telegram</span>
                    </a>
                  </p>
                </div>
              </div>

              <!-- Seção: Cores da Marca -->
              <div v-if="(service?.company?.colors && service.company.colors.length > 0) && service?.logo_status !== 'pending'" class="border-t border-neutral-700 pt-3">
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

              <!-- Seção: Fontes -->
              <div v-if="(service?.company?.fonts && service.company.fonts.length > 0) && service?.logo_status !== 'pending'" class="border-t border-neutral-700 pt-3">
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

              <!-- Seção: Links do Site -->
              <div v-if="service?.company?.site" class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Site</p>
                <div class="space-y-1 text-sm">
                  <div v-if="service.company.site.dominio" class="flex justify-between">
                    <span class="text-neutral-300">Domínio:</span>
                    <span class="text-neutral-100">{{ service.company.site.dominio }}</span>
                  </div>
                  <div v-if="service.company.site.hospedagem" class="flex justify-between">
                    <span class="text-neutral-300">Hospedagem:</span>
                    <span class="text-neutral-100">{{ service.company.site.hospedagem }}</span>
                  </div>
                  <div v-if="service.company.site.desenvolvido_pela_squagi" class="flex justify-between">
                    <span class="text-neutral-300">Dev Squagi:</span>
                    <span class="text-green-400">✓ Sim</span>
                  </div>
                </div>
              </div>

              <!-- Seção: Logotipo -->
              <div v-if="service?.company?.logotipos && service?.logo_status !== 'pending'" class="border-t border-neutral-700 pt-3">
                <p class="text-neutral-400 text-xs font-medium uppercase mb-3">Logotipo</p>
                
                <div class="space-y-1.5">
                  <div v-if="service.company.logotipos.favicon" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.favicon)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Favicon
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.colored" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.colored)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Oficial
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.white" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.white)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Branco
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.black_white" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.black_white)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Preto e Branco
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.brand_identity" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.brand_identity)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Identidade
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.vectorized" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.vectorized)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Vetorizada
                    </button>
                  </div>

                  <div v-if="service.company.logotipos.logo_file" class="flex items-center">
                    <button
                      type="button"
                      @click="openLogoInNewTab(service.company.logotipos.logo_file)"
                      class="text-sm text-blue-400 hover:text-blue-300 transition-colors cursor-pointer hover:underline"
                      title="Clique para abrir em nova aba"
                    >
                      Arquivo
                    </button>
                  </div>
                </div>
              </div>

              <!-- Nota de Contato -->
              <div class="border-t border-neutral-700 pt-3">
                <p v-if="service?.logo_status === 'in_progress'" class="text-xs text-neutral-400">
                  Contato exclusivamente pela plataforma durante o desenvolvimento
                </p>
                <p v-else class="text-xs text-neutral-500 italic">
                  Mais informações disponíveis após começar o serviço.                </p>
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
                  <p v-if="service?.colored || selectedFiles.colored" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.colored ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Branca *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('white', $event)" />
                  <p v-if="service?.white || selectedFiles.white" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.white ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Preto e Branco *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('black_white', $event)" />
                  <p v-if="service?.black_white || selectedFiles.black_white" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.black_white ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Vetorizada (PDF) *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf" @change="handleFileUpload('vectorized', $event)" />
                  <p v-if="service?.vectorized || selectedFiles.vectorized" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.vectorized ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Arquivo de Trabalho (CDR, PSD, AI)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".cdr,.psd,.ai" @change="handleFileUpload('logo_file', $event)" />
                  <p v-if="service?.logo_file || selectedFiles.logo_file" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.logo_file ? 'Selecionado' : 'Enviado' }}</p>
                </div>
              </template>

              <!-- DESENVOLVIMENTO: favicon, colored, white, black_white, brand_identity, vectorized, logo_file -->
              <template v-else>
                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Favicon *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp,.svg" @change="handleFileUpload('favicon', $event)" />
                  <p v-if="service?.favicon || selectedFiles.favicon" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.favicon ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Colorida *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('colored', $event)" />
                  <p v-if="service?.colored || selectedFiles.colored" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.colored ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Branca *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('white', $event)" />
                  <p v-if="service?.white || selectedFiles.white" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.white ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Preto e Branco *</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".png,.jpg,.jpeg,.webp" @change="handleFileUpload('black_white', $event)" />
                  <p v-if="service?.black_white || selectedFiles.black_white" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.black_white ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Identidade de Logo</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf,.png,.jpg,.jpeg,.webp" @change="handleFileUpload('brand_identity', $event)" />
                  <p v-if="service?.brand_identity || selectedFiles.brand_identity" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.brand_identity ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Logo Vetorizada (PDF)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".pdf" @change="handleFileUpload('vectorized', $event)" />
                  <p v-if="service?.vectorized || selectedFiles.vectorized" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.vectorized ? 'Selecionado' : 'Enviado' }}</p>
                </div>

                <div>
                  <label class="text-neutral-400 text-sm font-medium block mb-2">Arquivo de Trabalho (CDR, PSD, AI)</label>
                  <input type="file" class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" accept=".cdr,.psd,.ai" @change="handleFileUpload('logo_file', $event)" />
                  <p v-if="service?.logo_file || selectedFiles.logo_file" class="text-green-400 text-xs mt-1">✓ {{ selectedFiles.logo_file ? 'Selecionado' : 'Enviado' }}</p>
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
  logoStatuses: Record<string, string>
}>()

const carouselReferenceIndex = ref(0)
const carouselDeliverableIndex = ref(0)
const activeTab = ref('reference')
const isStartingWork = ref(false)
const isAdjustingWork = ref(false)
const isSubmittingDelivery = ref(false)
const selectedFiles = ref<Record<string, File>>({})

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

// Verifica se há redes sociais preenchidas
const hasSocials = computed(() => {
  const socials = props.service?.company?.socials
  if (!socials) return false
  return !!(
    socials.facebook ||
    socials.instagram ||
    socials.youtube ||
    socials.tiktok ||
    socials.telegram ||
    socials.linkedin
  )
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

// Carregar arquivo em memória (sem enviar ainda)
const handleFileUpload = (fieldName: string, event: Event) => {
  const target = event.target as HTMLInputElement
  const file = target.files?.[0]
  
  if (!file) return
  
  // Armazenar arquivo em memória
  selectedFiles.value[fieldName] = file
}

// Submeter Entrega com todos os arquivos selecionados
const submitDelivery = async () => {
  isSubmittingDelivery.value = true
  try {
    const formData = new FormData()
    
    // Adicionar todos os arquivos selecionados ao FormData
    Object.entries(selectedFiles.value).forEach(([fieldName, file]) => {
      formData.append(fieldName, file)
    })
    
    // Usar fetch para enviar FormData com arquivos
    const response = await fetch(`/colab/services/${props.service.id}/submit-delivery`, {
      method: 'POST',
      body: formData,
      headers: {
        'X-CSRF-Token': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '',
      },
    })

    if (!response.ok) {
      throw new Error(`HTTP error! status: ${response.status}`)
    }

    // Recarregar a página após sucesso
    window.location.reload()
    
    // Limpar arquivos selecionados após sucesso
    selectedFiles.value = {}
  } catch (error) {
    console.error('Error submitting delivery:', error)
    alert('Erro ao enviar arquivos. Tente novamente.')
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

// Abrir logo em nova aba
const openLogoInNewTab = (path: string) => {
  if (path) {
    window.open(`/storage/${path}`, '_blank')
  }
}

// 🔄 Check service status via API polling
async function checkServiceStatus() {
  if (!props.service?.id || !isPolling.value) {
    return
  }

  try {
    console.log('🔍 Polling service status...', {
      service_id: props.service.id,
      current_collaborator_id: props.service.collaborator_id,
      current_user_id: currentUserId.value,
      is_polling: isPolling.value,
    })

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

    console.log('✓ Service status check response:', {
      service_id: data.service_id,
      collaborator_id: data.collaborator_id,
      collaborator_name: data.collaborator_name,
      status: data.status,
      props_collaborator_id: props.service.collaborator_id,
      current_user_id: currentUserId.value,
    })

    // 🔄 Detectar mudança no collaborator_id
    console.log('🔍 Comparing:', {
      'data.collaborator_id': data.collaborator_id,
      'props.service.collaborator_id': props.service.collaborator_id,
      'are_different': data.collaborator_id !== props.service.collaborator_id,
    })

    if (data.collaborator_id !== props.service.collaborator_id) {
      console.log('🔔 Status changed! Collaborator ID changed')
      
      // Se agora há um collaborator_id que NÃO é o usuário atual
      if (data.collaborator_id !== null && data.collaborator_id !== currentUserId.value) {
        console.log('🔔 Serviço foi pego por outro designer! Redirecionando...')
        
        // Show toast notification
        toast.info('Ops! Serviço foi iniciado por outro colaborador', {
          timeout: 3000,
        })

        // Stop polling
        if (pollingInterval.value) {
          clearInterval(pollingInterval.value)
        }
        isPolling.value = false

        // Redirect to services list after a short delay
        setTimeout(() => {
          router.visit('/colab/services')
        }, 2000)
      } else if (data.collaborator_id === currentUserId.value) {
        // Se for o mesmo usuário que clicou, recarregar a página
        console.log('✓ Você começou a trabalhar neste serviço. Recarregando página...')
        window.location.reload()
      }
    } else {
      console.log('✓ Nenhuma mudança detectada')
    }
  } catch (error) {
    console.error('❌ Error checking service status:', error)
    // Don't stop polling on error, just log it
  }
}

// Lifecycle hooks
onMounted(() => {
  console.log('📋 Show.vue mounted, service ID:', props.service?.id)
  console.log('📋 Current user ID:', currentUserId.value)
  console.log('📋 Service collaborator_id:', props.service?.collaborator_id)
  
  // Start polling for service status updates (ALWAYS if viewing a pending service)
  if (props.service?.id) {
    // Sempre faz polling para detectar mudanças em tempo real
    console.log('🔄 Starting service status polling...')
    isPolling.value = true
    
    // Check immediately on mount
    checkServiceStatus()
    
    // Then check every 10 seconds (same as invoice polling)
    pollingInterval.value = setInterval(() => {
      checkServiceStatus()
    }, 10000)
  } else {
    console.log('❌ NOT starting polling - no service ID')
  }
})

onUnmounted(() => {
  // 🛑 Stop polling
  if (pollingInterval.value) {
    clearInterval(pollingInterval.value)
    console.log('🛑 Service polling stopped')
  }
})
</script>
