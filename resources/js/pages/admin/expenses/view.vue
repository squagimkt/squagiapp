<template>
  <AppLayout>
  <Head :title="`Despesa${expense?.id ? ' #' + expense.id : ''}: ${expense?.name || ''}`" />

    <section class="p-4 md:p-6">
      <!-- flash handled centrally by AppLayout -->

      <!-- Notificação de cópia -->
      <div v-if="copyNotification" class="fixed top-4 right-4 bg-green-600 text-white rounded-lg shadow-lg z-50 overflow-hidden min-w-[200px]">
        <div class="px-4 py-3 flex items-center gap-3">
          <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5 flex-shrink-0">
            <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
          </svg>
          <span class="flex-1 font-medium">Código/PIX copiado</span>
          <button @click="copyNotification = false" class="flex-shrink-0 hover:bg-green-700 rounded p-1 transition-colors">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
            </svg>
          </button>
        </div>
        <!-- Barra de progresso -->
        <div class="h-1 bg-green-700/50">
          <div class="h-full bg-white animate-progress"></div>
        </div>
      </div>

      <!-- Header -->
      <div class="flex justify-between items-center mb-6 relative">
        <div>
          <span :class="expense?.is_overdue ? overdueClass : getStatusClass(expense?.status_label || expense?.status || '')">
            {{ expense?.is_overdue ? 'Atrasado' : getStatusLabel(expense?.status_label || expense?.status || '') }}
          </span>
        </div>
        <div class="flex gap-2 items-center">
          <!-- Botão Pagamento - só aparece se houver valor pendente -->
          <button 
            v-if="hasPendingValue" 
            @click="showPaymentModal = true" 
            class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded flex items-center gap-2"
          >
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15" />
            </svg>
            <span>Pagamento</span>
          </button>
          <!-- Kebab menu -->
          <button @click="showActionsMenu = !showActionsMenu" class="px-2 py-2 text-neutral-300">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
              <path stroke-linecap="round" stroke-linejoin="round" d="M12 6.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 12.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5ZM12 18.75a.75.75 0 1 1 0-1.5.75.75 0 0 1 0 1.5Z" />
            </svg>
          </button>
        </div>
        <!-- Dropdown menu -->
        <div v-if="showActionsMenu" class="absolute right-0 top-full mt-2 w-48 bg-neutral-800 rounded shadow-lg border border-neutral-700 z-10">
          <button @click="goToEdit(); showActionsMenu = false" class="w-full px-4 py-2 text-left text-neutral-200 hover:bg-neutral-700 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="m16.862 4.487 1.687-1.688a1.875 1.875 0 1 1 2.652 2.652L10.582 16.07a4.5 4.5 0 0 1-1.897 1.13L6 18l.8-2.685a4.5 4.5 0 0 1 1.13-1.897l8.932-8.931Zm0 0L19.5 7.125M18 14v4.75A2.25 2.25 0 0 1 15.75 21H5.25A2.25 2.25 0 0 1 3 18.75V8.25A2.25 2.25 0 0 1 5.25 6H10" />
            </svg>
            <span>Editar</span>
          </button>
          <button @click="confirmDelete(); showActionsMenu = false" class="w-full px-4 py-2 text-left text-red-400 hover:bg-neutral-700 flex items-center gap-2">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4">
              <path stroke-linecap="round" stroke-linejoin="round" d="m14.74 9-.346 9m-4.788 0L9.26 9m9.968-3.21c.342.052.682.107 1.022.166m-1.022-.165L18.16 19.673a2.25 2.25 0 0 1-2.244 2.077H8.084a2.25 2.25 0 0 1-2.244-2.077L4.772 5.79m14.456 0a48.108 48.108 0 0 0-3.478-.397m-12 .562c.34-.059.68-.114 1.022-.165m0 0a48.11 48.11 0 0 1 3.478-.397m7.5 0v-.916c0-1.18-.91-2.164-2.09-2.201a51.964 51.964 0 0 0-3.32 0c-1.18.037-2.09 1.022-2.09 2.201v.916m7.5 0a48.667 48.667 0 0 0-7.5 0" />
            </svg>
            <span>Excluir</span>
          </button>
        </div>
      </div>


      <!-- Top summary -->
      <div class="grid grid-cols-1 md:grid-cols-4 gap-4 mb-6">
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Valor total</div>
          <div class="text-neutral-100 text-xl font-semibold">{{ expense?.value_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Pago</div>
          <div class="text-green-400 text-xl font-semibold">{{ expense?.total_paid_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Pendente</div>
          <div class="text-yellow-400 text-xl font-semibold">{{ expense?.pending_value_formatted }}</div>
        </div>
        <div class="bg-neutral-800 p-4 rounded">
          <div class="text-neutral-400 text-sm">Vencimento</div>
          <div class="text-neutral-100 text-xl font-semibold">{{ expense?.payment_limit_date_formatted || '-' }}</div>
        </div>
      </div>

      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Informações da Despesa -->
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-6 rounded">
            <div class="flex items-center justify-between mb-4">
              <h3 class="text-lg font-semibold text-neutral-100">Informações da Despesa</h3>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 gap-6">
              <!-- Título -->
              <div>
                <div class="text-xs text-neutral-400 mb-1">
                  Título
                </div>
                <div class="text-neutral-100 font-medium">
                  {{ expense?.name || '—' }}
                </div>
              </div>

              <!-- Categoria -->
              <div>
                <div class="text-xs text-neutral-400 mb-1">Categoria</div>
                <div class="text-neutral-100 font-medium">{{ expense?.category?.name || '—' }}</div>
              </div>

              <!-- Tipo -->
              <div>
                <div class="text-xs text-neutral-400 mb-1">Tipo</div>
                <div class="text-neutral-100 font-medium capitalize">{{ expense?.type || '—' }}</div>
              </div>

              <!-- Recorrência -->
              <div v-if="expense?.recurrence_period">
                <div class="text-xs text-neutral-400 mb-1">Recorrência</div>
                <div class="text-neutral-100 font-medium capitalize">
                  {{ expense.recurrence_period }}
                </div>
              </div>

              <!-- Período de recorrência -->
              <div v-if="expense?.infinite_recurrence || expense?.total_parcels || expense?.recurrence_period">
                <div class="text-xs text-neutral-400 mb-1">Período de recorrência</div>
                <div class="text-neutral-100 font-medium">
                  <span v-if="expense?.infinite_recurrence" class="inline-flex items-center gap-1">
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-4 h-4 text-blue-400">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                    </svg>
                    <span>Infinita</span>
                  </span>
                  <span v-else-if="expense?.total_parcels">
                    Parcela {{ expense?.parcel_number || 1 }} / {{ expense.total_parcels }}
                  </span>
                  <span v-else class="capitalize">
                    {{ expense?.recurrence_period }}
                  </span>
                </div>
              </div>

              <!-- Lembrete de Vencimento -->
              <div v-if="expense?.due_date_reminder">
                <div class="text-xs text-neutral-400 mb-1">Lembrete</div>
                <div class="text-neutral-100 font-medium">
                  {{ expense?.reminder_days || 0 }} {{ expense?.reminder_days === 1 ? 'dia' : 'dias' }} antes
                </div>
              </div>

              <!-- Colaborador -->
              <div v-if="expense?.user">
                <div class="text-xs text-neutral-400 mb-1">Colaborador</div>
                <div class="text-neutral-100 font-medium">
                  {{ expense?.user ? `${expense.user.first_name} ${expense.user.last_name || ''}`.trim() : '—' }}
                  <span v-if="expense?.billable && !expense?.company?.name" class="text-xs text-neutral-400 ml-1">/ Faturável</span>
                </div>
              </div>

              <!-- Empresa -->
              <div v-if="expense?.company?.name">
                <div class="text-xs text-neutral-400 mb-1">Empresa</div>
                <div class="text-neutral-100 font-medium">
                  <button 
                    @click="goToCompany(expense?.company?.id)" 
                    class="text-neutral-100 hover:text-neutral-50 cursor-pointer transition-colors"
                  >
                    {{ expense?.company?.name || '—' }}
                  </button>
                  <span v-if="expense?.billable" class="text-xs text-neutral-400 ml-1">/ Faturável</span>
                </div>
              </div>

              <!-- Desconto -->
              <div v-if="expense?.discount_amount && Number(expense.discount_amount) > 0">
                <div class="text-xs text-neutral-400 mb-1">Desconto</div>
                <div class="text-green-400 font-medium">
                  {{ expense.discount_amount_formatted }}
                </div>
              </div>

              <!-- Multa/Juros -->
              <div v-if="expense?.fine_amount && Number(expense.fine_amount) > 0">
                <div class="text-xs text-neutral-400 mb-1">Multa/Juros</div>
                <div class="text-red-400 font-medium">
                  {{ expense.fine_amount_formatted }}
                </div>
              </div>

              <!-- Comentário (col-span-2 para ocupar toda largura) -->
              <div class="md:col-span-2" v-if="expense?.comment">
                <div class="text-xs text-neutral-400 mb-1">Descrição</div>
                <div class="text-neutral-100 font-medium">
                  <span v-if="!showFullComment && expense.comment.length > 150">
                    {{ expense.comment.substring(0, 150) }}...
                    <button @click="showFullComment = true" class="text-blue-400 hover:text-blue-300 text-xs ml-1">Ver mais</button>
                  </span>
                  <span v-else>
                    {{ expense.comment }}
                    <button v-if="expense.comment.length > 150" @click="showFullComment = false" class="text-blue-400 hover:text-blue-300 text-xs ml-1">Ver menos</button>
                  </span>
                </div>
              </div>

              <!-- Código/PIX - Só aparece se houver valor pendente -->
              <div v-if="hasPendingValue && expense?.code" class="md:col-span-2">
                <div class="text-xs text-neutral-400 mb-1">Código/PIX</div>
                <div class="relative">
                  <input 
                    type="text" 
                    :value="expense?.code || '—'" 
                    readonly 
                    @click="copyToClipboard(expense?.code || '')"
                    class="w-full px-3 py-2 pr-12 rounded bg-green-900/30 text-green-400 border border-green-600/50 focus:outline-none cursor-pointer font-mono text-sm"
                    title="Clique para copiar"
                  />
                  <button 
                    @click="copyToClipboard(expense?.code || '')" 
                    class="absolute right-2 top-1/2 -translate-y-1/2 text-green-400 hover:text-green-300 p-1"
                    title="Copiar código"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M15.75 17.25v3.375c0 .621-.504 1.125-1.125 1.125h-9.75a1.125 1.125 0 0 1-1.125-1.125V7.875c0-.621.504-1.125 1.125-1.125H6.75a9.06 9.06 0 0 1 1.5.124m7.5 10.376h3.375c.621 0 1.125-.504 1.125-1.125V11.25c0-4.46-3.243-8.161-7.5-8.876a9.06 9.06 0 0 0-1.5-.124H9.375c-.621 0-1.125.504-1.125 1.125v3.5m7.5 10.375H9.375a1.125 1.125 0 0 1-1.125-1.125v-9.25m12 6.625v-1.875a3.375 3.375 0 0 0-3.375-3.375h-1.5a1.125 1.125 0 0 1-1.125-1.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H9.75" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- Boleto e Payments -->
        <div class="space-y-6">
          <!-- Boleto -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Boleto</h3>
            <div v-if="!expense?.file_url" class="text-neutral-400 text-sm">
              Nenhum boleto anexado.
            </div>
            <div v-else class="space-y-3">
              <!-- Preview do boleto clicável -->
              <div
                v-if="isPDF(expense?.file_url)"
                @click="openBoleto"
                role="button"
                title="Abrir boleto em nova aba"
                class="rounded overflow-hidden cursor-pointer"
              >
                <iframe :src="expense?.file_url" class="w-full h-40 bg-white pointer-events-none"></iframe>
              </div>
              <div
                v-else
                @click="openBoleto"
                role="button"
                title="Abrir boleto em nova aba"
                class="rounded overflow-hidden cursor-pointer"
              >
                <img :src="expense?.file_url" alt="Preview do boleto" class="w-full h-40 object-cover object-top pointer-events-none rounded-none" />
              </div>
            </div>
          </div>

          <!-- Pagamentos -->
          <div class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Pagamentos</h3>
            <div v-if="(expense?.payments || []).length === 0" class="text-neutral-400 text-sm">
              Nenhum pagamento anexado.
            </div>
            <div v-else class="space-y-2">
              <!-- Card de cada pagamento -->
              <div 
                v-for="p in expense?.payments" 
                :key="p.id" 
                class="bg-neutral-700/50 rounded-lg overflow-hidden"
              >
                <!-- Linha Principal -->
                <div class="flex items-center justify-between gap-3 p-3 cursor-pointer hover:bg-neutral-700 transition-colors" @click="togglePaymentExpand(p.id)">
                  <!-- ID do Pagamento ao lado do método -->
                  <span class="text-neutral-400 text-sm font-medium flex-shrink-0">#{{ p.id }}</span>

                  <!-- Método de Pagamento -->
                  <div class="flex-1 min-w-0">
                    <div class="text-neutral-200 font-medium text-sm truncate">
                      {{ p.payment_method ? formatPaymentMethod(p.payment_method) : 'Sem método' }}
                    </div>
                  </div>

                  <!-- Data -->
                  <div class="text-neutral-300 text-sm font-medium flex-shrink-0">
                    {{ p.date_formatted }}
                  </div>

                  <!-- Valor -->
                  <div class="text-green-400 font-semibold text-sm flex-shrink-0">
                    {{ p.value_formatted }}
                  </div>

                  <!-- Botão Expandir -->
                  <button 
                    class="text-neutral-400 p-1 flex-shrink-0 transition-transform"
                    :class="{ 'rotate-90': expandedPayments.has(p.id) }"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="m8.25 4.5 7.5 7.5-7.5 7.5" />
                    </svg>
                  </button>
                </div>

                <!-- Detalhes Expandidos -->
                <div v-if="expandedPayments.has(p.id)" class="px-3 pb-3 pt-2 border-t border-neutral-600 space-y-3">
                  <!-- ID da Transação -->
                  <div v-if="p.transaction_id">
                    <label class="block text-xs text-neutral-400 mb-1">ID Transação</label>
                    <div class="text-neutral-200 text-sm">{{ p.transaction_id }}</div>
                  </div>

                  <!-- Comentário -->
                  <div v-if="p.comment">
                    <label class="block text-xs text-neutral-400 mb-1">Comentário</label>
                    <div class="text-neutral-200 text-sm">{{ p.comment }}</div>
                  </div>

                  <!-- Botão Ver Comprovante -->
                  <button 
                    v-if="p.file_url"
                    @click="openPaymentFile(p.file_url)" 
                    class="w-full px-4 py-2 bg-neutral-700 hover:bg-neutral-600 text-neutral-100 rounded transition-colors font-medium flex items-center justify-center gap-2"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                      <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m3.75 9v7.5m2.25-6.466a9.016 9.016 0 0 0-3.461-.203c-.536.072-.974.478-1.021 1.017a4.559 4.559 0 0 0-.018.402c0 .464.336.844.775.994l2.95 1.012c.44.15.775.53.775.994 0 .136-.006.27-.018.402-.047.539-.485.945-1.021 1.017a9.077 9.077 0 0 1-3.461-.203M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                    </svg>
                    Ver comprovante
                  </button>

                  <!-- Botão Deletar -->
                  <button 
                    @click="removePayment(p.id)" 
                    class="w-full px-4 py-2 bg-red-600 hover:bg-red-700 text-white rounded transition-colors font-medium"
                  >
                    Deletar
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Solicitações vinculadas (payments_colab) -->
          <div v-if="expense?.payments_colab && expense.payments_colab.length > 0" class="bg-neutral-800 p-4 rounded">
            <h3 class="text-neutral-200 font-semibold mb-3">Solicitações vinculadas</h3>
            <div class="space-y-2">
              <div
                v-for="cp in expense.payments_colab"
                :key="cp.id"
                class="bg-neutral-700/50 rounded-lg overflow-hidden"
              >
                <div class="flex items-center justify-between gap-3 p-3">
                  <button
                    type="button"
                    @click="goToColabEarnings()"
                    class="text-neutral-400 text-sm font-medium flex-shrink-0 cursor-pointer"
                    title="Abrir ganhos do colaborador"
                  >
                    #{{ cp.id }}
                  </button>
                  <div class="flex-1 min-w-0">
                    <button
                      type="button"
                      @click="goToColabEarnings()"
                      class="text-neutral-300 text-sm truncate text-left cursor-pointer"
                      title="Abrir ganhos do colaborador"
                    >
                      {{ cp.created_at_formatted || '-' }}
                    </button>
                  </div>
                  <div class="text-green-400 font-semibold text-sm flex-shrink-0">
                    {{ cp.value_formatted }}
                  </div>
                  <!-- Menu de ações (3 pontinhos) -->
                  <button
                    v-if="expense?.status !== 'paid'"
                    @click.stop="toggleColabMenu(cp, $event)"
                    class="px-2 py-1 rounded hover:bg-neutral-600 focus:outline-none"
                    title="Ações"
                  >
                    <svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor" class="w-5 h-5 text-neutral-300">
                      <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z" />
                    </svg>
                  </button>
                </div>
              </div>
            </div>
          </div>

          <!-- Despesas Relacionadas -->
          <div v-if="hasRelatedExpenses" class="bg-neutral-800 p-4 rounded">
            <div class="flex items-center justify-between mb-3">
              <h3 class="text-neutral-200 font-semibold">Relacionadas</h3>
              <span v-if="isMasterExpense" class="px-2 py-1 bg-purple-900/50 text-purple-300 text-xs font-semibold rounded border border-purple-600/40">
                MESTRE
              </span>
            </div>
            
            <!-- Lista de despesas relacionadas -->
            <div class="space-y-2">
              <!-- Despesa Pai (se existir) -->
              <div v-if="expense?.parent_expense" class="bg-neutral-700/50 rounded-lg p-3 hover:bg-neutral-700 transition-colors">
                <button 
                  @click="goToExpense(expense.parent_expense.id)" 
                  class="w-full text-left"
                >
                  <div class="flex items-center justify-between gap-3 mb-2">
                    <div class="flex items-center gap-2">
                      <span class="px-2 py-1 bg-purple-900/50 text-purple-300 text-xs font-semibold rounded border border-purple-600/40">
                        MESTRE
                      </span>
                      <span class="text-neutral-500 text-xs">
                        Parcela 1{{ expense.parent_expense.total_parcels ? ' / ' + expense.parent_expense.total_parcels : '' }}
                      </span>
                    </div>
                    <span class="px-2 py-1 text-xs font-semibold rounded" :class="expense.parent_expense.is_overdue ? 'bg-red-900/60 text-red-300 border border-red-600/40' : getStatusClass(expense.parent_expense.status)">
                      {{ expense.parent_expense.is_overdue ? 'Atrasado' : getStatusLabel(expense.parent_expense.status) }}
                    </span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-neutral-400">{{ expense.parent_expense.payment_limit_date_formatted }}</span>
                    <span class="text-neutral-300 font-semibold">{{ expense.parent_expense.value_formatted }}</span>
                  </div>
                </button>
              </div>

              <!-- Irmãos (outras despesas filhas do mesmo pai) -->
              <div 
                v-for="sibling in expense?.parent_expense?.siblings" 
                :key="sibling.id" 
                class="bg-neutral-700/50 rounded-lg p-3 hover:bg-neutral-700 transition-colors"
              >
                <button 
                  @click="goToExpense(sibling.id)" 
                  class="w-full text-left"
                >
                  <div class="flex items-center justify-between gap-3 mb-2">
                    <span v-if="sibling.parcel_number" class="text-neutral-500 text-xs">
                      Parcela {{ sibling.parcel_number }}{{ expense?.parent_expense?.total_parcels ? ' / ' + expense.parent_expense.total_parcels : '' }}
                    </span>
                    <span class="px-2 py-1 text-xs font-semibold rounded ml-auto" :class="sibling.is_overdue ? 'bg-red-900/60 text-red-300 border border-red-600/40' : getStatusClass(sibling.status)">
                      {{ sibling.is_overdue ? 'Atrasado' : getStatusLabel(sibling.status) }}
                    </span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-neutral-400">{{ sibling.payment_limit_date_formatted }}</span>
                    <span class="text-neutral-300 font-semibold">{{ sibling.value_formatted }}</span>
                  </div>
                </button>
              </div>

              <!-- Despesas Filhas (se esta for a mestre) -->
              <div 
                v-for="child in expense?.children" 
                :key="child.id" 
                class="bg-neutral-700/50 rounded-lg p-3 hover:bg-neutral-700 transition-colors"
              >
                <button 
                  @click="goToExpense(child.id)" 
                  class="w-full text-left"
                >
                  <div class="flex items-center justify-between gap-3 mb-2">
                    <span v-if="child.parcel_number" class="text-neutral-500 text-xs">
                      Parcela {{ child.parcel_number }}{{ expense?.total_parcels ? ' / ' + expense.total_parcels : '' }}
                    </span>
                    <span class="px-2 py-1 text-xs font-semibold rounded ml-auto" :class="child.is_overdue ? 'bg-red-900/60 text-red-300 border border-red-600/40' : getStatusClass(child.status)">
                      {{ child.is_overdue ? 'Atrasado' : getStatusLabel(child.status) }}
                    </span>
                  </div>
                  <div class="flex items-center justify-between text-sm">
                    <span class="text-neutral-400">{{ child.payment_limit_date_formatted }}</span>
                    <span class="text-neutral-300 font-semibold">{{ child.value_formatted }}</span>
                  </div>
                </button>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal Novo Pagamento -->
    <Teleport to="body">
      <div v-if="showPaymentModal" class="fixed inset-0 bg-black/50 flex items-center justify-center z-50 p-4" @click.self="showPaymentModal = false">
        <div class="bg-neutral-800 rounded-lg shadow-xl max-w-md w-full p-6">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-xl font-semibold text-neutral-100">Pagamento</h3>
            <button @click="showPaymentModal = false" class="text-neutral-400 hover:text-neutral-200">
              <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-6 h-6">
                <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
              </svg>
            </button>
          </div>

          <div class="space-y-4">
            <div>
              <label class="block text-sm text-neutral-300 mb-1">Data *</label>
              <input v-model="paymentForm.date" type="date" :max="maxDate" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
              <p v-if="paymentValidationErrors.date" class="text-red-400 text-sm mt-1">{{ paymentValidationErrors.date }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Valor (R$) *</label>
              <input v-model="paymentForm.value" type="text" inputmode="decimal" placeholder="0,00" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
              <p v-if="paymentValidationErrors.value" class="text-red-400 text-sm mt-1">{{ paymentValidationErrors.value }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Método de Pagamento *</label>
              <select v-model="paymentForm.payment_method" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none cursor-pointer">
                <option :value="undefined">Selecione...</option>
                <option value="pix">PIX</option>
                <option value="ted">TED</option>
                <option value="boleto">Boleto</option>
                <option value="cartao_credito">Cartão de Crédito</option>
                <option value="cartao_debito">Cartão de Débito</option>
                <option value="dinheiro">Dinheiro</option>
              </select>
              <p v-if="paymentValidationErrors.payment_method" class="text-red-400 text-sm mt-1">{{ paymentValidationErrors.payment_method }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">ID Transação</label>
              <input v-model="paymentForm.transaction_id" type="text" placeholder="Código da transação" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none" />
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Comprovante (PDF ou Imagem) *</label>
              <input @change="onPaymentFileChange" type="file" accept=".pdf,.jpg,.jpeg,.png" required class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none cursor-pointer" />
              <p class="text-xs text-neutral-400 mt-1">Máximo 15MB</p>
              <p v-if="paymentValidationErrors.file" class="text-red-400 text-sm mt-1">{{ paymentValidationErrors.file }}</p>
            </div>

            <div>
              <label class="block text-sm text-neutral-300 mb-1">Comentário</label>
              <textarea v-model="paymentForm.comment" rows="3" placeholder="Observações sobre o pagamento" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 focus:border-blue-500 focus:outline-none"></textarea>
            </div>

            <div v-if="pErrors.error" class="text-red-400 text-sm">{{ pErrors.error }}</div>

            <div class="pt-4">
              <button @click="submitPayment" :disabled="paymentForm.processing" class="w-full px-4 py-2 bg-green-600 hover:bg-green-700 disabled:opacity-50 text-white rounded flex items-center justify-center gap-2">
                <svg v-if="paymentForm.processing" class="animate-spin h-4 w-4 text-white" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                  <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                  <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span>{{ paymentForm.processing ? 'Adicionando...' : 'Adicionar Pagamento' }}</span>
              </button>
            </div>
          </div>
        </div>
      </div>
    </Teleport>

    <!-- Menu de ações (teleport) para Ganhos vinculados -->
    <Teleport to="body">
      <div 
        v-if="colabOpenMenuId" 
        ref="colabMenuRef"
        class="absolute z-50 mt-2 w-40 rounded-md shadow-lg bg-neutral-800 border border-neutral-700 focus:outline-none"
        :style="{ top: colabMenuTop + 'px', left: colabMenuLeft + 'px' }"
      >
        <div class="py-1" role="menu" aria-orientation="vertical">
          <button
            v-if="expense?.status !== 'pago'"
            @click="detachColabPayment(colabCurrent?.id); closeColabMenu()"
            class="w-full text-left px-4 py-2 text-sm text-red-400 hover:bg-neutral-700 flex items-center gap-2"
            role="menuitem"
          >
            Desvincular
          </button>
        </div>
      </div>
    </Teleport>
  </AppLayout>
</template>

<script setup lang="ts">
// @ts-ignore
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, router, useForm, usePage } from '@inertiajs/vue3'
import { computed, ref, watch, onMounted, onBeforeUnmount } from 'vue'
import { useToast } from 'vue-toastification'
import type { Expense, ExpenseCategory, User, Company, ValidationErrors } from '@/types'

const page = usePage()
const props = page.props as any
const toast = useToast()

// Modal de pagamento
const showPaymentModal = ref(false)

// Verifica se deve abrir o modal de pagamento via URL
onMounted(() => {
  const urlParams = new URLSearchParams(window.location.search)
  if (urlParams.get('payment') === '1') {
    showPaymentModal.value = true
  }
})

// Menu de ações
const showActionsMenu = ref(false)

// Mostrar descrição completa
const showFullComment = ref(false)

// Notificação de cópia
const copyNotification = ref(false)

// Controle de pagamentos expandidos
const expandedPayments = ref(new Set<number>())

// Watch para preencher valor pendente ao abrir modal
watch(showPaymentModal, (isOpen) => {
  if (isOpen) {
    // Limpa erros de validação
    paymentValidationErrors.value = {
      date: '',
      value: '',
      payment_method: '',
      file: '',
    }
    
    // Define data atual no formato YYYY-MM-DD
    const today = new Date()
    const year = today.getFullYear()
    const month = String(today.getMonth() + 1).padStart(2, '0')
    const day = String(today.getDate()).padStart(2, '0')
    paymentForm.date = `${year}-${month}-${day}`
    
    // Converte o valor pendente para formato brasileiro (com vírgula)
    if (expense.value?.pending_value) {
      const pendingValue = Number(expense.value.pending_value)
      paymentForm.value = pendingValue.toFixed(2).replace('.', ',')
    }
    
    // Reseta outros campos
    paymentForm.payment_method = undefined
    paymentForm.transaction_id = ''
    paymentForm.file = null
    paymentForm.comment = ''
  }
})

// Data máxima permitida (hoje)
const maxDate = computed(() => {
  const today = new Date()
  const year = today.getFullYear()
  const month = String(today.getMonth() + 1).padStart(2, '0')
  const day = String(today.getDate()).padStart(2, '0')
  return `${year}-${month}-${day}`
})

// Fecha o menu ao clicar fora
function handleClickOutside(event: MouseEvent) {
  const target = event.target as HTMLElement
  if (showActionsMenu.value && !target.closest('.relative')) {
    showActionsMenu.value = false
  }
}

onMounted(() => {
  document.addEventListener('click', handleClickOutside)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', handleClickOutside)
})

// Tenta acessar de diferentes formas
const expenseData = props.expense?.data || props.expense

const expense = computed<Expense | undefined>(() => {
  const exp = props.expense?.data || props.expense
  return exp
})
const categories = computed<ExpenseCategory[]>(() => props.categories || [])
const users = computed<User[]>(() => props.users || [])
const companies = computed<Company[]>(() => props.companies || [])

const flashSuccess = computed<string | undefined>(() => (page.props as any)?.flash?.success)

// flash success is shown centrally by AppLayout; no local toast here

// Verifica se ainda há valor pendente para pagamento
const hasPendingValue = computed<boolean>(() => {
  const exp = expense.value
  if (!exp) return false
  
  // Se tiver pending_value (valor pendente), verifica se é maior que 0
  if (exp.pending_value !== undefined && exp.pending_value !== null) {
    return Number(exp.pending_value) > 0
  }
  
  // Caso contrário, compara valor total com valor pago
  const totalValue = Number(exp.value || 0)
  const paidValue = Number(exp.total_paid || 0)
  
  return paidValue < totalValue
})

// Verifica se há despesas relacionadas (pai, filhos ou irmãos)
const hasRelatedExpenses = computed<boolean>(() => {
  const exp = expense.value
  if (!exp) return false
  
  const hasParent = !!exp.parent_expense
  const hasChildren = !!(exp.children && exp.children.length > 0)
  const hasSiblings = !!(exp.parent_expense?.siblings && exp.parent_expense.siblings.length > 0)
  
  return hasParent || hasChildren || hasSiblings
})

// Verifica se esta despesa é uma despesa mestre (tem filhos mas não tem pai)
const isMasterExpense = computed<boolean>(() => {
  const exp = expense.value
  if (!exp) return false
  
  return !exp.parent_expense && !!(exp.children && exp.children.length > 0)
})

const expenseForm = useForm({
  name: '',
  category_id: undefined as number | undefined,
  type: 'fixa' as 'fixa' | 'variável',
  status: 'pending' as 'pending' | 'paid' | 'canceled' | 'refund',
  payment_limit_date: '',
  value: '',
  comment: '',
  code: '',
  file: null as File | null,
  billable: false as boolean,
  user_id: undefined as number | undefined,
  company_id: undefined as number | undefined,
  infinite_recurrence: false as boolean,
  recurrence_period: '',
  is_parcel: false as boolean,
  parcel_number: '',
  total_parcels: undefined as number | undefined,
  parent_expense_id: undefined as number | undefined,
  due_date_reminder: false as boolean,
  reminder_days: undefined as number | undefined,
})

// Popula o form quando a expense carrega
watch(expense, (newExpense) => {
  if (newExpense) {
    // Se tiver .data, usa .data
    const data = (newExpense as any).data || newExpense
    
    expenseForm.name = data.name || ''
    expenseForm.category_id = data.category?.id
    expenseForm.type = data.type || 'fixa'
    expenseForm.status = data.status || 'pending'
    expenseForm.payment_limit_date = data.payment_limit_date || ''
    expenseForm.value = String(data.value ?? '')
    expenseForm.comment = data.comment || ''
    expenseForm.code = data.code || ''
    expenseForm.billable = data.billable || false
    expenseForm.user_id = data.user?.id
    expenseForm.company_id = data.company?.id
    expenseForm.infinite_recurrence = data.infinite_recurrence || false
    expenseForm.recurrence_period = data.recurrence_period || ''
    expenseForm.is_parcel = data.is_parcel || false
    expenseForm.parcel_number = data.parcel_number || ''
    expenseForm.total_parcels = data.total_parcels ?? undefined
    expenseForm.parent_expense_id = data.parent_expense_id ?? undefined
    expenseForm.due_date_reminder = data.due_date_reminder || false
    expenseForm.reminder_days = data.reminder_days ?? undefined
  }
}, { immediate: true })

watch(() => expenseForm.user_id, (v) => { if (v) expenseForm.company_id = undefined })
watch(() => expenseForm.company_id, (v) => { if (v) expenseForm.user_id = undefined })

const errors = computed<ValidationErrors>(() => (props.errors || {}) as ValidationErrors)

function onExpenseFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length) {
    const f = input.files[0]
    if (f.size > 15 * 1024 * 1024) { alert('Arquivo > 15MB'); input.value = ''; return }
    expenseForm.file = f
  }
}

function submitExpense() {
  expenseForm.transform((data) => data).patch(`/admin/expenses/${expense.value?.id}`, {
    forceFormData: true,
    onSuccess: () => {
      // After update redirect to the expense view so the server flash message is present
      router.visit(`/admin/expenses/${expense.value?.id}/view`)
    },
    onError: (errors) => {
      try {
        const first = Object.values(errors)[0]
        const message = Array.isArray(first) ? first[0] : String(first)
        toast.error(message)
      } catch (e) {
        toast.error('Erro ao atualizar despesa')
      }
    },
  })
}

// Payments
const paymentForm = useForm({
  date: '',
  value: '',
  payment_method: undefined as string | undefined,
  transaction_id: '',
  file: null as File | null,
  comment: '',
})

// Erros de validação customizados
const paymentValidationErrors = ref({
  date: '',
  value: '',
  payment_method: '',
  file: '',
})

const pErrors = computed<ValidationErrors>(() => (props.errors || {}) as ValidationErrors)

function onPaymentFileChange(e: Event) {
  const input = e.target as HTMLInputElement
  if (input.files && input.files.length) {
    const f = input.files[0]
    if (f.size > 15 * 1024 * 1024) { alert('Arquivo > 15MB'); input.value = ''; return }
    paymentForm.file = f
  }
}

function submitPayment() {
  console.log('submitPayment chamado')
  console.log('paymentForm:', paymentForm)
  
  // Limpa erros anteriores
  paymentValidationErrors.value = {
    date: '',
    value: '',
    payment_method: '',
    file: '',
  }
  
  let hasError = false
  
  // Validação de campos obrigatórios
  if (!paymentForm.date) {
    paymentValidationErrors.value.date = 'A data é obrigatória'
    hasError = true
  }
  
  if (!paymentForm.value || paymentForm.value.trim() === '') {
    paymentValidationErrors.value.value = 'O valor é obrigatório'
    hasError = true
  }
  
  if (!paymentForm.payment_method) {
    paymentValidationErrors.value.payment_method = 'O método de pagamento é obrigatório'
    hasError = true
  }
  
  if (!paymentForm.file) {
    paymentValidationErrors.value.file = 'O comprovante é obrigatório'
    hasError = true
  }
  
  console.log('hasError:', hasError)
  console.log('paymentValidationErrors:', paymentValidationErrors.value)
  
  // Se houver erros, não continua
  if (hasError) {
    return
  }
  
  // Validação: valor do pagamento não pode ser maior que o valor pendente
  const paymentValue = parseFloat(paymentForm.value.replace(',', '.'))
  const pendingValue = Number(expense.value?.pending_value || 0)
  
  console.log('paymentValue:', paymentValue, 'pendingValue:', pendingValue)
  
  if (paymentValue > pendingValue) {
    paymentValidationErrors.value.value = `O valor não pode ser maior que o valor pendente (${expense.value?.pending_value_formatted})`
    return
  }
  
  console.log('Enviando pagamento para:', `/admin/expenses/${expense.value?.id}/payments`)
  
  // Converte o valor de formato brasileiro (vírgula) para formato internacional (ponto)
  const valueToSend = paymentForm.value.replace(',', '.')
  
  paymentForm.transform((data) => ({
    ...data,
    value: valueToSend, // Envia com ponto decimal
  })).post(`/admin/expenses/${expense.value?.id}/payments`, {
    forceFormData: true,
    onSuccess: () => {
      console.log('Pagamento adicionado com sucesso!')
      showPaymentModal.value = false
      router.visit(`/admin/expenses/${expense.value?.id}/view`)
    },
    onError: (errors) => {
      console.error('Erro ao adicionar pagamento:', errors)
    },
  })
}

function removePayment(id: number) {
  router.delete(`/admin/expenses/${expense.value?.id}/payments/${id}`, {
    onSuccess: () => router.visit(`/admin/expenses/${expense.value?.id}/view`)
  })
}

function detachColabPayment(colabPaymentId: number) {
  if (!expense.value?.id) return
  if (!confirm('Deseja desvincular este ganho desta despesa?')) return
  router.delete(`/admin/expenses/${expense.value.id}/colab-payments/${colabPaymentId}`, {
    onSuccess: () => router.visit(`/admin/expenses/${expense.value?.id}/view`),
  })
}

function goBack() {
  router.visit('/admin/expenses')
}

function goToEdit() {
  router.visit(`/admin/expenses/${expense.value?.id}/edit`)
}

function goToExpense(id: number) {
  router.visit(`/admin/expenses/${id}/view`)
}

function goToCompany(id: number | undefined) {
  if (id) {
    router.visit(`/admin/companies/${id}/view`)
  }
}

function confirmDelete() {
  if (!confirm('Tem certeza que deseja excluir esta despesa?')) return
  router.delete(`/admin/expenses/${expense.value?.id}`, {
    onSuccess: () => router.visit('/admin/expenses')
  })
}

function openBoleto() {
  const url = expense.value?.file_url
  if (url) window.open(url, '_blank')
}

function openPaymentFile(url?: string) {
  if (url) window.open(url, '_blank')
}

function togglePaymentExpand(paymentId: number) {
  if (expandedPayments.value.has(paymentId)) {
    expandedPayments.value.delete(paymentId)
  } else {
    expandedPayments.value.add(paymentId)
  }
  // Reassign to trigger Vue reactivity when using Set
  expandedPayments.value = new Set(expandedPayments.value)
}

function copyToClipboard(text: string) {
  if (!text) return
  navigator.clipboard.writeText(text).then(() => {
    copyNotification.value = true
    setTimeout(() => {
      copyNotification.value = false
    }, 3000)
  }).catch(() => {
    alert('Erro ao copiar código')
  })
}

function isPDF(url: string | undefined): boolean {
  if (!url) return false
  return url.toLowerCase().endsWith('.pdf')
}

function getStatusClass(status: string): string {
  const statusMap: Record<string, string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
  }
  return statusMap[status] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

const overdueClass = 'px-2 py-1 rounded bg-red-900/60 text-red-300 border border-red-600/40'

function getStatusLabel(status: string): string {
  const statusMap: Record<string, string> = {
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'paid': 'Pago',
    'pago': 'Pago',
    'canceled': 'Cancelado',
    'cancelado': 'Cancelado',
    'refund': 'Reembolso',
    'reembolso': 'Reembolso',
    'partial': 'Parcial',
    'parcial': 'Parcial',
  }
  return statusMap[status] || status
}


function goToColabEarnings() {
  const userId = expense.value?.user?.id
  if (!userId) return
  router.visit(`/admin/collaborators/${userId}/earnings`)
}

// Estado e handlers do menu (3 pontinhos) dos ganhos vinculados
const colabOpenMenuId = ref<number | null>(null)
const colabCurrent = ref<any>(null)
const colabMenuTop = ref(0)
const colabMenuLeft = ref(0)
const colabMenuRef = ref<HTMLElement | null>(null)

function toggleColabMenu(cp: any, event: MouseEvent) {
  if (colabOpenMenuId.value === cp.id) {
    closeColabMenu()
  } else {
    colabCurrent.value = cp
    colabOpenMenuId.value = cp.id
    const target = event.currentTarget as HTMLElement
    const rect = target.getBoundingClientRect()
    positionColabMenu(rect)
  }
}

function closeColabMenu() {
  colabOpenMenuId.value = null
  colabCurrent.value = null
}

function positionColabMenu(rect: DOMRect) {
  const menuWidth = 160
  const menuHeight = 80
  const viewportWidth = window.innerWidth
  const viewportHeight = window.innerHeight

  let top = rect.bottom + window.scrollY
  let left = rect.left + window.scrollX

  if (left + menuWidth > viewportWidth) {
    left = rect.right + window.scrollX - menuWidth
  }
  if (top + menuHeight > viewportHeight + window.scrollY) {
    top = rect.top + window.scrollY - menuHeight
  }

  colabMenuTop.value = top
  colabMenuLeft.value = left
}

function colabHandleClickOutside(event: MouseEvent) {
  if (colabOpenMenuId.value && colabMenuRef.value && !colabMenuRef.value.contains(event.target as Node)) {
    closeColabMenu()
  }
}

function colabHandleEscKey(event: KeyboardEvent) {
  if (event.key === 'Escape' && colabOpenMenuId.value) {
    closeColabMenu()
  }
}

function colabHandleScroll() {
  if (colabOpenMenuId.value) {
    closeColabMenu()
  }
}

onMounted(() => {
  document.addEventListener('click', colabHandleClickOutside)
  document.addEventListener('keydown', colabHandleEscKey)
  window.addEventListener('scroll', colabHandleScroll, true)
  window.addEventListener('resize', colabHandleScroll)
})

onBeforeUnmount(() => {
  document.removeEventListener('click', colabHandleClickOutside)
  document.removeEventListener('keydown', colabHandleEscKey)
  window.removeEventListener('scroll', colabHandleScroll, true)
  window.removeEventListener('resize', colabHandleScroll)
})

function formatPaymentMethod(method: string): string {
  const methods = {
    'pix': 'PIX',
    'ted': 'TED',
    'boleto': 'Boleto',
    'cartao_credito': 'Cartão de Crédito',
    'cartao_debito': 'Cartão de Débito',
    'dinheiro': 'Dinheiro',
  }
  return methods[method as keyof typeof methods] || method
}
</script>

<style scoped>
@keyframes progress {
  from {
    width: 100%;
  }
  to {
    width: 0%;
  }
}

.animate-progress {
  animation: progress 3s linear forwards;
}

/* Estilizar ícone de calendário do input date */
input[type="date"]::-webkit-calendar-picker-indicator {
  filter: invert(1);
  cursor: pointer;
}
</style>

