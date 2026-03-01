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

            <div class="space-y-4">
              <!-- Seção: Dados Básicos -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase mb-2">Nome</p>
                <p class="text-neutral-100 font-medium">{{ service?.company?.name || '-' }}</p>
              </div>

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

              <!-- Nota de Contato -->
              <div class="border-t border-neutral-700 pt-3">
                <p v-if="service?.status === 'in_progress'" class="text-xs text-neutral-400">
                  Contato exclusivamente pela plataforma durante o desenvolvimento
                </p>
                <p v-else class="text-xs text-neutral-500 italic">
                  Mais informações disponíveis após começar o serviço.
                </p>
              </div>
            </div>
          </div>

          <!-- Card: Briefing da Arte -->
          <div v-if="service?.briefing" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h2 class="text-lg font-semibold text-neutral-100 mb-4">Briefing</h2>
            <p class="text-neutral-100 text-sm leading-relaxed">{{ service.briefing }}</p>
          </div>

          <!-- Card: Descrição -->
          <div v-if="service?.description || service?.description_feed || service?.audio_file" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Descrição</h3>
            
            <!-- Descrição em Texto -->
            <div v-if="service?.description_type === 'text' && service?.description" class="mb-4">
              <span class="text-xs text-neutral-400 font-medium uppercase">Descrição</span>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ service.description }}</p>
            </div>

            <!-- Descrição em Áudio -->
            <div v-if="service?.description_type === 'audio' && service?.audio_file" class="mb-4">
              <span class="text-xs text-neutral-400 font-medium uppercase">Descrição (Áudio)</span>
              <div class="mt-3">
                <audio controls class="w-full h-10 mt-2">
                  <source :src="`/storage/${service.audio_file}`" type="audio/webm" />
                  Seu navegador não suporta reprodução de áudio.
                </audio>
              </div>
            </div>

            <div v-if="service?.description_feed">
              <div class="flex items-center gap-2 mb-1">
                <span class="text-xs text-neutral-400 font-medium uppercase">Legenda do post</span>
                <button
                  @click="copyFeedCaption"
                  type="button"
                  class="p-1 text-neutral-400 hover:text-neutral-200 transition-colors"
                  title="Copiar legenda do post"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                  </svg>
                </button>
              </div>
              <p class="text-neutral-300 text-sm whitespace-pre-wrap mt-1">{{ service.description_feed }}</p>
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

                <!-- Se não for gráfica: múltiplos arquivos de imagem -->
                <template v-else>
                  <div class="text-neutral-400 text-sm mb-4">
                    <p>Quantidade de arquivos a enviar: <span class="font-medium text-neutral-100">{{ service?.art_quantity || 1 }}</span></p>
                  </div>
                  <div v-for="index in (service?.art_quantity || 1)" :key="index" class="mb-4">
                    <label class="text-neutral-400 text-sm font-medium block mb-2">
                      Arquivo #{{ index }} *
                      <span class="text-neutral-500 text-xs">(PNG, JPEG, JPG, WEBP)</span>
                    </label>
                    <input 
                      type="file" 
                      class="w-full px-3 py-2 bg-neutral-700 border border-neutral-600 rounded text-neutral-100 text-sm" 
                      accept=".png,.jpg,.jpeg,.webp" 
                      @change="handleArtFileUpload('custom', index - 1, $event)" 
                    />
                    <p v-if="artFiles.custom?.[index - 1]" class="text-green-400 text-xs mt-1">✓ {{ artFiles.custom[index - 1].name }}</p>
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
      // REGULAR: Must have exact quantity of images
      const expectedQuantity = props.service?.art_quantity || 1
      return artFiles.value.custom?.length === expectedQuantity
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
const handleMultipleArtFileUpload = (type: 'preview', event: Event) => {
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
  console.log(`🔴 VERIFY: artFiles.preview right after assignment:`, {
    length: artFiles.value.preview?.length,
    files: artFiles.value.preview?.map((f: File) => ({ name: f.name, size: f.size })),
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

    // DEBUG: Track files added to formData
    let filesAddedCount = 0

    // DEBUG - Log the state of artFiles.preview right NOW, before any processing
    console.log('🔴 CRITICAL - artFiles.preview AT SUBMIT TIME:', {
      length: artFiles.value.preview?.length,
      files: artFiles.value.preview?.map((f: File) => ({ name: f.name, size: f.size })),
    })

    // Adiciona arquivos baseado no tipo
    if (props.service.type === 'feed' && artFiles.value.feed?.length > 0) {
      console.log('📦 [FEED] Adding file:', artFiles.value.feed[0].name)
      formData.append('files', artFiles.value.feed[0])
      filesAddedCount++
    } else if (props.service.type === 'story' && artFiles.value.story?.length > 0) {
      console.log('📦 [STORY] Adding file:', artFiles.value.story[0].name)
      formData.append('files', artFiles.value.story[0])
      filesAddedCount++
    } else if (props.service.type === 'feed_story') {
      if (artFiles.value.feed?.length > 0) {
        console.log('📦 [FEED_STORY - FEED] Adding file:', artFiles.value.feed[0].name)
        formData.append('files[]', artFiles.value.feed[0])
        filesAddedCount++
      }
      if (artFiles.value.story?.length > 0) {
        console.log('📦 [FEED_STORY - STORY] Adding file:', artFiles.value.story[0].name)
        formData.append('files[]', artFiles.value.story[0])
        filesAddedCount++
      }
    } else if (props.service.type === 'custom') {
      if (props.service.for_graphic_printing) {
        // Debug state before adding
        console.log('📊 [GRAPHIC DEBUG] State before adding files:', {
          customLength: artFiles.value.custom?.length,
          customFiles: artFiles.value.custom?.map((f: File) => ({ name: f.name, size: f.size })) || [],
          previewLength: artFiles.value.preview?.length,
          previewFiles: artFiles.value.preview?.map((f: File) => ({ name: f.name, size: f.size })) || [],
        })

        // Design file - use separate field 'design_file'
        if (artFiles.value.custom?.length > 0 && artFiles.value.custom[0]) {
          const designFile = artFiles.value.custom[0]
          console.log('✅ [DESIGN] Adding design file to "design_file" field:', {
            name: designFile.name,
            size: designFile.size,
            type: designFile.type,
          })
          formData.append('design_file', designFile)
          filesAddedCount++
        } else {
          console.error('❌ [DESIGN] NO DESIGN FILE FOUND in artFiles.custom[0]')
        }
        
        // Preview files - use 'files[]' field (array notation so Laravel receives array)
        if (artFiles.value.preview?.length > 0) {
          console.log(`✅ [PREVIEWS] Adding ${artFiles.value.preview.length} preview file(s) to FormData with "files[]" field`)
          artFiles.value.preview.forEach((file: File, idx: number) => {
            console.log(`  [PREVIEW ${idx + 1}/${artFiles.value.preview.length}]`, { 
              name: file.name, 
              size: file.size,
              type: file.type 
            })
            formData.append('files[]', file)
            filesAddedCount++
          })
          console.log(`✅ All ${artFiles.value.preview.length} preview files added to FormData`)
        } else {
          console.error('❌ [PREVIEWS] NO PREVIEW FILES FOUND in artFiles.preview array!')
          console.error('  artFiles.preview:', artFiles.value.preview)
          console.error('  artFiles.preview?.length:', artFiles.value.preview?.length)
        }
      } else {
        // Regular custom files
        if (artFiles.value.custom?.length > 0) {
          artFiles.value.custom.forEach((file: File) => {
            console.log('📦 [CUSTOM] Adding file:', file.name)
            formData.append('files', file)
            filesAddedCount++
          })
        }
      }
    }

    console.log(`📤 Total files added to FormData: ${filesAddedCount}`)

    // CRITICAL: Log FormData contents
    console.log('🔴 CRITICAL - FormData inspection:')
    let formDataFilesCount = 0
    const formDataLog: any = []
    // @ts-ignore
    for (let pair of formData.entries()) {
      if (pair[0] === 'files[]') {
        console.log(`  [files[] entry #${formDataFilesCount + 1}]`, {
          name: pair[1].name,
          size: pair[1].size,
          type: pair[1].type,
        })
        formDataLog.push({
          name: pair[1].name,
          size: pair[1].size,
          type: pair[1].type,
        })
        formDataFilesCount++
      }
    }
    console.log(`  Total 'files[]' entries in FormData: ${formDataFilesCount}`)
    
    // SAVE TO LOCALSTORAGE BEFORE PAGE RELOAD (so we don't lose the log)
    localStorage.setItem('lastFormDataLog', JSON.stringify({
      timestamp: new Date().toISOString(),
      filesCount: formDataFilesCount,
      files: formDataLog,
    }))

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
