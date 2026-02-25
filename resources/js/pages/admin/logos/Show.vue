<template>
  <AppLayout>
    <Head :title="`Solicitação de Logo - ${service?.id || 'Carregando...'}`" />

    <section class="p-4 md:p-6">
      <div class="mb-6 flex items-center justify-between">
        <div class="flex items-center gap-0">
          <!-- Menu de Ações -->
          <div class="relative">
            <button
              @click="isActionMenuOpen = !isActionMenuOpen"
              class="text-neutral-400 transition-colors p-2 rounded-lg"
              title="Mais opções"
            >
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
              </svg>
            </button>
            <!-- Dropdown Menu -->
            <div
              v-if="isActionMenuOpen"
              class="absolute left-0 mt-2 w-48 bg-neutral-800 border border-neutral-700 rounded-lg shadow-lg z-50"
            >
              <button
                @click="handleEditService"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors first:rounded-t-lg flex items-center gap-2"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487l1.687-1.688a1.875 1.875 0 112.652 2.652L10.582 16.07a4.5 4.5 0 01-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 011.13-1.897l8.932-8.931zm0 0L19.5 7.125M18 9.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
                </svg>
                Editar
              </button>
              <button
                @click="handleDuplicateService"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors flex items-center gap-2"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 01-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 011.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-.621-.504-1.125-1.125-1.125H9.375c-.621 0-1.125.504-1.125 1.125v5.375c0 .621.504 1.125 1.125 1.125z" />
                </svg>
                Duplicar
              </button>
              <button
                @click="handleDownloadFiles"
                class="w-full text-left px-4 py-2 text-neutral-200 hover:bg-neutral-700 transition-colors flex items-center gap-2"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M3 16.5v2.25A2.25 2.25 0 005.25 21h13.5A2.25 2.25 0 0021 18.75V16.5M7.5 12l4.72-4.72a.75.75 0 011.06 0l4.72 4.72m-6-6v12" />
                </svg>
                Baixar Arquivos
              </button>
              <button
                @click="handleDeleteService"
                class="w-full text-left px-4 py-2 text-red-400 hover:bg-red-900/20 transition-colors last:rounded-b-lg flex items-center gap-2"
              >
                <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
                  <path stroke-linecap="round" stroke-linejoin="round" d="M14.74 9l-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 2.991a1.125 1.125 0 00-1.06-.814h-7.2a1.125 1.125 0 00-1.06.814l-.822 12.844m13.24-3.06a2.25 2.25 0 00-2.25-2.25H7.5a2.25 2.25 0 00-2.25 2.25m13.5 0a2.25 2.25 0 01-2.25 2.25H7.5a2.25 2.25 0 01-2.25-2.25" />
                </svg>
                Deletar
              </button>
            </div>
          </div>
          <h1 class="text-2xl font-bold text-neutral-100">Solicitação</h1>
        </div>
        <Link href="/admin/logos" class="text-neutral-400 hover:text-neutral-100 transition-colors">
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
          <div v-if="activeTab === 'reference' && referenceFiles.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6 sticky top-5 z-20">
            <!-- Abas dentro do card -->
            <div v-if="hasDeliverables && referenceFiles.length > 0" class="flex gap-2 mb-4">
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
                    <div v-if="isImageFile(referenceFiles[carouselIndex])" class="flex items-center justify-center w-full h-full select-none">
                      <img 
                        :src="`/storage/${referenceFiles[carouselIndex]}`" 
                        :alt="`Referência ${carouselIndex + 1}`" 
                        class="max-h-full max-w-full object-contain p-4 pointer-events-none" 
                        @contextmenu.prevent
                        @dragstart.prevent
                      />
                    </div>
                    <div v-else class="text-center py-16">
                      <p class="text-neutral-400 text-sm">📄 {{ getFileName(referenceFiles[carouselIndex]) }}</p>
                      <p class="text-neutral-500 text-xs mt-1">Arquivo</p>
                    </div>
                    
                    <!-- Indicador de slide -->
                    <div class="absolute top-4 right-4 bg-neutral-900 bg-opacity-75 px-3 py-1 rounded-full text-neutral-100 text-sm font-medium">
                      {{ carouselIndex + 1 }} / {{ referenceFiles.length }}
                    </div>
                  </div>
                </div>

                <!-- Seta Anterior (Esquerda) -->
                <button
                  v-if="referenceFiles.length > 1 && carouselIndex > 0"
                  @click="previousSlide"
                  class="absolute left-4 top-1/2 -translate-y-1/2 bg-neutral-900 bg-opacity-0 hover:bg-opacity-60 text-white rounded-full p-2 transition duration-300 opacity-0 group-hover:opacity-100"
                >
                  <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-6 h-6">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5L8.25 12l7.5-7.5" />
                  </svg>
                </button>

                <!-- Seta Próxima (Direita) -->
                <button
                  v-if="referenceFiles.length > 1 && carouselIndex < referenceFiles.length - 1"
                  @click="nextSlide"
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
            <div v-if="hasDeliverables && referenceFiles.length > 0" class="flex gap-2 mb-4">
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
                <p class="text-neutral-100 font-medium">#{{ service?.id }} Designer</p>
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
              <div v-if="service?.logo_status !== 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Atualizado em</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.updated_at) }}</p>
              </div>
              <div v-if="service?.logo_status !== 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Prazo</p>
                <p :class="['font-medium text-sm mt-1', getTermClass(service?.term)]">
                  {{ formatTerm(service?.term) }}
                </p>
              </div>
              <div v-if="service?.logo_status === 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Concluído</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.completed_at) }}</p>
              </div>
            </div>
          </div>

          <!-- Card: Solicitante -->
          <div class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Solicitante</h3>

            <div class="space-y-4">
              <!-- Seção Empresa -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Empresa</p>
                <div v-if="service?.company" class="mt-2 space-y-2">
                  <div>
                    <p class="text-neutral-400 text-xs uppercase">Nome</p>
                    <p class="text-neutral-100">#{{ service.company.id }} {{ service.company.name }}</p>
                  </div>
                  <div>
                    <p class="text-neutral-400 text-xs uppercase">Telefone</p>
                    <p class="text-neutral-100">{{ service.company.phone || '-' }}</p>
                  </div>
                </div>
              </div>

              <!-- Separador -->
              <div class="border-t border-neutral-700"></div>

              <!-- Seção Solicitante -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Usuário</p>
                <div v-if="service?.creator" class="mt-2 space-y-2">
                  <div>
                    <p class="text-neutral-400 text-xs uppercase">Nome</p>
                    <p class="text-neutral-100">#{{ service.creator.id }} {{ service.creator.name }} <span class="text-neutral-500">({{ getUserRole(service.creator.role) }})</span></p>
                  </div>
                  <div>
                    <p class="text-neutral-400 text-xs uppercase">Telefone</p>
                    <p class="text-neutral-100">{{ service.creator.phone || '-' }}</p>
                  </div>
                </div>
                <div v-else class="text-neutral-400 italic text-sm">
                  Informação não disponível
                </div>
              </div>
            </div>
          </div>

          <!-- Card: Informações do Designer -->
          <div v-if="service?.collaborator" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Informações do Designer</h3>

            <div class="space-y-4">
              <!-- ID e Nome do Designer -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Designer</p>
                <p class="text-neutral-100 font-medium">#{{ service.collaborator.id }} {{ service.collaborator.name }}</p>
              </div>

              <!-- Separador -->
              <div class="border-t border-neutral-700"></div>

              <!-- Data de Início -->
              <div>
                <p class="text-neutral-400 text-xs font-medium uppercase">Designer Iniciou</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(designerStartedAt) }}</p>
              </div>

              <!-- Data de Conclusão -->
              <div v-if="service?.logo_status === 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Designer Concluiu</p>
                <p class="text-neutral-100 font-medium text-sm">{{ formatDate(service?.designer_completed_at) || '-' }}</p>
              </div>

              <!-- Horas Trabalhadas -->
              <div v-if="service?.logo_status === 'completed'">
                <p class="text-neutral-400 text-xs font-medium uppercase">Horas Trabalhadas</p>
                <p class="text-neutral-100 font-medium text-sm">{{ service?.hours_worked || '-' }}</p>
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

          <!-- Card: Histórico de Rejeições (Sempre Visível) -->
          <div v-if="service?.comments && service.comments.length > 0" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Histórico de Rejeições</h3>

            <!-- Comments List -->
            <div v-if="service?.comments && service.comments.length > 0" class="space-y-4 mb-4 max-h-96 overflow-y-auto">
              <div
                v-for="comment in service.comments"
                :key="comment.id"
                class="bg-neutral-700 rounded-lg p-4 border-l-4 border-red-500"
              >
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
                  <svg
                    xmlns="http://www.w3.org/2000/svg"
                    fill="currentColor"
                    viewBox="0 0 24 24"
                    class="w-5 h-5 text-red-400"
                  >
                    <path
                      d="M12 2C6.48 2 2 6.48 2 12s4.48 10 10 10 10-4.48 10-10S17.52 2 12 2zm-2 15l-5-5h4V7h2v5h4l-5 5z"
                    />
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

          <!-- Card: Ações de Revisão -->
          <div v-if="!showApprovalForm && !showApprovalConfirmation && service?.logo_status === 'awaiting_review'" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h3 class="font-semibold text-neutral-100 mb-4">Revisão do Serviço</h3>
            <div class="flex gap-3">
              <button
                @click="showApprovalConfirmation = true"
                :disabled="isProcessing"
                class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ isProcessing ? 'Processando...' : 'Aprovar' }}
              </button>
              <button
                @click="showApprovalForm = true"
                :disabled="isProcessing"
                class="flex-1 px-4 py-2 bg-red-600 hover:bg-red-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ isProcessing ? 'Processando...' : 'Reprovar' }}
              </button>
            </div>
          </div>

          <!-- Card: Chat de Rejeição -->
          <ServiceCommentSection 
            v-show="showApprovalForm"
            :service="service" 
            :comments="service?.comments || []"
            @close="showApprovalForm = false"
          />

          <!-- Card: Confirmação de Aprovação -->
          <div v-if="showApprovalConfirmation" class="bg-neutral-800 border border-neutral-700 rounded-lg p-6">
            <h4 class="font-medium text-neutral-100 mb-4">Confirmar Aprovação</h4>
            
            <!-- Aviso Importante -->
            <div class="mb-4 p-4 bg-yellow-500 bg-opacity-20 border border-yellow-500 rounded-lg">
              <p class="text-black text-sm font-semibold">
                Atenção: Após aprovação, não será possível fazer reajustes. Entendemos que o serviço foi concluído com sucesso.
              </p>
            </div>

            <!-- Toggle para Substituição de Arquivos -->
            <div class="mb-6 p-4 bg-neutral-700 bg-opacity-30 rounded-lg border border-neutral-600">
              <div class="flex items-center justify-between">
                <label class="text-neutral-100 text-sm font-medium">
                  Substituir arquivos da empresa?
                </label>
                <button
                  @click="replaceCompanyLogos = !replaceCompanyLogos"
                  :class="[
                    'relative inline-flex h-6 w-12 items-center rounded-full transition-colors',
                    replaceCompanyLogos ? 'bg-green-600' : 'bg-neutral-600'
                  ]"
                >
                  <span
                    :class="[
                      'inline-block h-5 w-5 transform rounded-full bg-white transition-transform',
                      replaceCompanyLogos ? 'translate-x-6' : 'translate-x-0.5'
                    ]"
                  ></span>
                </button>
              </div>
              <p class="text-neutral-400 text-xs mt-2">
                {{ replaceCompanyLogos ? 'Sim' : 'Não' }} - {{ replaceCompanyLogos ? 'Os arquivos de logo da empresa serão substituídos' : 'Os arquivos de logo da empresa não serão alterados' }}
              </p>
            </div>

            <!-- Botões -->
            <div class="flex gap-3">
              <button
                @click="approveService"
                :disabled="isProcessing"
                class="flex-1 px-4 py-2 bg-green-600 hover:bg-green-700 text-white font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                {{ isProcessing ? 'Processando...' : 'Aprovar' }}
              </button>
              <button
                @click="showApprovalConfirmation = false"
                :disabled="isProcessing"
                class="flex-1 px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 font-medium rounded text-sm transition disabled:opacity-50 disabled:cursor-not-allowed"
              >
                Cancelar
              </button>
            </div>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { computed, ref, watch } from 'vue'
import { Head, Link, router } from '@inertiajs/vue3'
import AppLayout from '@/Layouts/AppLayout.vue'
import ServiceCommentSection from '@/components/ServiceCommentSection.vue'

const props = defineProps<{
  service: any
  statusLabels: Record<string, string>
  priorityLabels: Record<string, string>
  logoStatuses: Record<string, string>
}>()

const carouselIndex = ref(0)
const carouselDeliverableIndex = ref(0)
const activeTab = ref('reference')
const isProcessing = ref(false)
const showApprovalForm = ref(false)
const showApprovalConfirmation = ref(false)
const replaceCompanyLogos = ref(false)
const isActionMenuOpen = ref(false)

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

// Get oldest work session created_at for the designer
const designerStartedAt = computed(() => {
  if (!props.service?.work_sessions || props.service.work_sessions.length === 0) {
    return props.service?.designer_started_at || null
  }
  
  const sessions = props.service.work_sessions
  const oldestSession = sessions.reduce((oldest: any, session: any) => {
    if (!oldest) return session
    const oldestDate = new Date(oldest.created_at).getTime()
    const sessionDate = new Date(session.created_at).getTime()
    return sessionDate < oldestDate ? session : oldest
  })
  
  return oldestSession?.created_at || props.service?.designer_started_at || null
})

const statusLabels = computed(() => props.statusLabels || {})
const priorityLabels = computed(() => props.priorityLabels || {})

const formatDate = (date: string | null) => {
  if (!date) return '-'
  const dateObj = new Date(date)
  const datePart = dateObj.toLocaleDateString('pt-BR', {
    year: 'numeric',
    month: '2-digit',
    day: '2-digit',
  })
  const timePart = dateObj.toLocaleTimeString('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
  })
  return `${datePart} - ${timePart}`
}

const formatCommentDate = (date: string | null) => {
  if (!date) return '-'
  const dateObj = new Date(date)
  const datePart = dateObj.toLocaleDateString('pt-BR', {
    year: '2-digit',
    month: '2-digit',
    day: '2-digit',
  })
  const timePart = dateObj.toLocaleTimeString('pt-BR', {
    hour: '2-digit',
    minute: '2-digit',
  })
  return `${datePart} - ${timePart}`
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

// Approve Service
const approveService = async () => {
  isProcessing.value = true
  try {
    await router.patch(`/admin/logos/${props.service.id}`, {
      status: 'completed',
      completed_at: new Date().toISOString(),
      replace_company_logos: replaceCompanyLogos.value,
    }, {
      preserveState: true,
      preserveScroll: true,
    })
    showApprovalConfirmation.value = false
  } catch (error) {
    console.error('Error approving service:', error)
  } finally {
    isProcessing.value = false
  }
}

// Funções do carrossel para Referências
const nextSlide = () => {
  if (carouselIndex.value < referenceFiles.value.length - 1) {
    carouselIndex.value++
  }
}

const previousSlide = () => {
  if (carouselIndex.value > 0) {
    carouselIndex.value--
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

// Ações do Menu
const handleEditService = () => {
  isActionMenuOpen.value = false
  router.visit(`/admin/logos/${props.service.id}/edit`)
}

const handleDuplicateService = () => {
  isActionMenuOpen.value = false
  router.post(`/admin/logos/${props.service.id}/duplicate`, {}, {
    preserveState: true,
    preserveScroll: true,
  })
}

const handleDeleteService = () => {
  if (confirm('Tem certeza que deseja deletar esta solicitação?')) {
    isActionMenuOpen.value = false
    router.delete(`/admin/logos/${props.service.id}`, {
      preserveState: true,
      preserveScroll: true,
    })
  }
}

const handleDownloadFiles = () => {
  isActionMenuOpen.value = false
  // Implementar download dos arquivos entregues
  console.log('Baixando arquivos...')
}
</script>
