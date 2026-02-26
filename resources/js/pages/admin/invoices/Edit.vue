<template>
  <AppLayout>
    <Head :title="`Fatura #${invoice?.id || 'Nova'}`" />
    
    <section class="p-4 md:p-6">
      <div class="flex justify-between items-center mb-6">
        <div class="flex items-center gap-3">
          <h1 class="text-2xl font-bold text-neutral-100">Fatura #{{ invoice?.id || 'Nova' }}</h1>
          <span v-if="invoice?.status || invoice?.status_label" :class="invoiceStatusClass" class="text-sm font-semibold">
            {{ invoiceStatusLabel }}
          </span>
        </div>
        <div ref="updateRoot" class="relative inline-flex">
          <button @click="submit()" :disabled="processing" class="px-4 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-l-md">Atualizar</button>
          <button @click.prevent="updateDropdownOpen = !updateDropdownOpen" :aria-expanded="updateDropdownOpen" class="px-3 py-2 bg-blue-600 hover:bg-blue-700 text-white rounded-r-md border-l border-blue-700">
            <span class="inline-block transform" :class="{'rotate-180': updateDropdownOpen}">▾</span>
          </button>

          <div v-if="updateDropdownOpen" class="absolute right-0 top-full mt-2 w-56 bg-white rounded shadow z-50 overflow-hidden">
            <ul class="text-sm text-neutral-800">
              <li>
                <button @click.prevent="viewInvoice()" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Ver fatura</button>
              </li>
              <li v-if="isPending">
                <button @click.prevent="goToNewPayment()" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Registrar pagamento</button>
              </li>
              <li>
                <button @click.prevent="resendWebhook()" :disabled="processing" class="w-full text-left px-4 py-2 hover:bg-neutral-100 disabled:opacity-50">Enviar fatura</button>
              </li>
              <li v-if="isSubscription() && !isCanceledSubscription()">
                <button @click.prevent="cancelSubscription()" :disabled="processing" class="w-full text-left px-4 py-2 hover:bg-orange-100 disabled:opacity-50 text-orange-600 font-semibold">{{ processing ? 'Cancelando...' : 'Cancelar Assinatura' }}</button>
              </li>
              <!-- Cancel child invoice -->
              <li v-if="invoice?.parent_invoice_id && invoice?.status !== 'cancelado' && !isPaid()">
                <button @click.prevent="cancelChildInvoice()" :disabled="processing" class="w-full text-left px-4 py-2 hover:bg-orange-100 disabled:opacity-50 text-orange-600 font-semibold">{{ processing ? 'Cancelando...' : 'Cancelar Parcela/Fatura' }}</button>
              </li>
              <!-- Delete parent invoice with warning -->
              <li v-if="!invoice?.parent_invoice_id">
                <button @click.prevent="showDeleteConfirmation()" :disabled="processing" class="w-full text-left px-4 py-2 hover:bg-red-100 disabled:opacity-50 text-red-600 font-semibold">{{ processing ? 'Deletando...' : 'Deletar Fatura' }}</button>
              </li>
              <li>
                <button @click.prevent="goBack()" class="w-full text-left px-4 py-2 hover:bg-neutral-100">Voltar</button>
              </li>
            </ul>
          </div>
        </div>
      </div>
      
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
          <div class="bg-neutral-800 p-4 rounded-lg">
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-neutral-300">Empresa emissora</label>
                <div class="relative" ref="companyRoot">
                  <button type="button" @click="openCompanyDropdown" :disabled="isCompanyFieldDisabled" class="w-full text-left px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 flex items-center justify-between disabled:opacity-50 disabled:cursor-not-allowed">
                    <span class="truncate">{{ companySearch || 'Selecione a empresa...' }}</span>
                    <span class="ml-2">▾</span>
                  </button>

                  <div v-if="companyDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-800 border border-neutral-700 rounded shadow max-h-64 overflow-auto">
                    <div class="p-2">
                      <input id="company-search-input" v-model="companySearch" @input="onCompanySearch" :disabled="isCompanyFieldDisabled" placeholder="Selecionar e começar a digitar" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed" />
                    </div>
                    <ul class="max-h-40 overflow-auto">
                      <li v-if="companyLoading" class="px-3 py-2 text-neutral-400">Buscando...</li>
                      <li v-else-if="!companySuggestions.length" class="px-3 py-2 text-neutral-400">Nenhuma empresa encontrada</li>
                      <li v-for="c in companySuggestions" :key="c.id" @click="selectCompany(c)" class="px-3 py-2 hover:bg-neutral-700 cursor-pointer text-neutral-100">{{ c.name }}</li>
                    </ul>
                  </div>
                </div>
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Tipo</label>
                <select v-model="form.type" :disabled="true" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <option value="Avulso">Avulso</option>
                  <option value="50/50">50/50</option>
                  <option value="Assinatura">Assinatura</option>
                  <option value="Parcelamento">Parcelamento</option>
                </select>
              </div>
            </div>
            <!-- merged metadata: dates, recurrence and discount inside same panel -->
            <div class="mt-4 grid grid-cols-1 sm:grid-cols-2 gap-3">
              <div>
                <label class="block text-sm text-neutral-300">Data da fatura <span class="text-red-400">*</span></label>
                <input v-model="form.invoice_date" type="date" :max="todayStr" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
              </div>
              <div>
                <label class="block text-sm text-neutral-300">Data de vencimento <span class="text-red-400">*</span></label>
                <input v-model="form.due_date" type="date" :min="minDue" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700" required />
              </div>

              <!-- Fatura Recorrente (oculto para 50/50) -->
              <div v-if="form.type !== '50/50'">
                <label class="block text-sm text-neutral-300">Fatura recorrente?</label>
                <select v-model="form.recurrence_period" 
                  :disabled="form.type === 'Avulso' || form.type === '50/50' || form.type === 'Parcelamento' || form.type === 'Assinatura'"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <option value="none">Não</option>
                  <option value="semanal">Semanal</option>
                  <option value="quinzenal">Quinzenal</option>
                  <option value="mensal">Mensal</option>
                  <option value="bimestral">Bimestral</option>
                  <option value="trimestral">Trimestral</option>
                  <option value="semestral">Semestral</option>
                  <option value="anual">Anual</option>
                </select>

                <div v-if="form.recurrence_period !== 'none'" class="mt-2 space-y-2">
                  <label v-if="form.type !== 'Parcelamento' && form.type !== 'Assinatura'" class="inline-flex items-center gap-2 text-sm text-neutral-300">
                    <input type="checkbox" v-model="form.infinite_recurrence" /> <span>Recorrência infinita</span>
                  </label>
                  <div v-if="!form.infinite_recurrence">
                    <label class="text-sm text-neutral-300">Total de ciclos</label>
                    <input type="number" v-model.number="form.total_cycles" min="2" step="1" inputmode="numeric"
                      :disabled="form.type === 'Parcelamento' || form.type === 'Assinatura'"
                      @input="form.total_cycles = Math.max(2, Math.round(form.total_cycles || 2))"
                      @change="form.total_cycles = Math.max(2, Math.round(form.total_cycles || 2))"
                      @keydown.up="$event.preventDefault(); form.total_cycles = Math.max(2, (form.total_cycles || 2) + 1)"
                      @keydown.down="$event.preventDefault(); form.total_cycles = Math.max(2, (form.total_cycles || 2) - 1)"
                      class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed" />
                  </div>
                </div>
              </div>

              <!-- Serviço (apenas para 50/50) -->
              <div v-if="form.type === '50/50'">
                <label class="block text-sm text-neutral-300">Serviço <span class="text-red-400">*</span></label>
                <div v-if="!form.company_id" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-400 border border-neutral-700 flex items-center">
                  <span class="text-sm">Selecione uma empresa emissora primeiro</span>
                </div>
                <select 
                  v-else
                  v-model.number="form.service_id" 
                  :disabled="isServiceFieldDisabled"
                  class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                  <option :value="null">Selecione um serviço</option>
                  <option 
                    v-if="form.service_id && linkedService"
                    :key="`selected-${linkedService.id}`"
                    :value="form.service_id">
                    {{ formatServiceOption(linkedService) }}
                  </option>
                  <option v-for="s in availableServices" :key="s.id" :value="s.id">
                    {{ formatServiceOption(s) }}
                  </option>
                </select>
                <p v-if="loadingServices" class="text-xs text-blue-400 mt-1">Carregando serviços...</p>
              </div>

              <div>
                <label class="block text-sm text-neutral-300">Agente de Venda</label>
                <div>
                  <select v-model="form.agent_id" :disabled="invoice.is_child" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700 disabled:opacity-50 disabled:cursor-not-allowed">
                    <option value="">Nenhum</option>
                    <option v-for="a in agentsList" :key="a.id" :value="a.id">{{ a.name || a.email || a.id }}</option>
                  </select>
                </div>
              </div>
            </div>
          </div>
        </div>

        <div class="lg:col-span-1 space-y-6">
          <!-- Desconto e Resumo agrupados em um único bloco -->
          <div class="bg-neutral-900 p-3 rounded mb-2">
            <label class="block text-sm text-neutral-300">Desconto</label>
            <div class="flex flex-col gap-2">
              <select v-model="form.discount_type" class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700">
                <option value="none">Sem desconto</option>
                <option value="percent">% Percentual</option>
                <option value="fixed">R$ Valor</option>
                <option value="coupon">Cupom</option>
              </select>
              
              <input 
                v-if="form.discount_type === 'percent' || form.discount_type === 'fixed'" 
                v-model.number="form.discount_value" 
                :placeholder="form.discount_type === 'percent' ? '0,00 %' : '0,00'" 
                type="number" 
                step="0.01" 
                min="0" 
                class="w-full px-3 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" 
              />

              <div v-if="form.discount_type === 'coupon'" class="mt-2">
                <label class="text-xs text-neutral-400">Cupom (ativos e válidos)</label>
                <div class="relative" ref="couponRoot">
                  <input type="text" v-model="couponSearch" @focus="couponDropdownOpen = true" placeholder="Digite o código do cupom" class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700" />
                  <div v-if="couponDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-48 overflow-auto">
                    <ul class="p-1">
                      <li v-if="!couponSuggestions.length" class="px-3 py-2 text-neutral-400">Nenhum cupom encontrado</li>
                      <li v-for="c in couponSuggestions" :key="c.id" @click="selectCoupon(c)" class="px-3 py-2 hover:bg-neutral-800 cursor-pointer text-neutral-100">
                        <div class="font-medium">{{ c.code }} <span class="text-xs text-neutral-400">{{ c.title || '' }}</span></div>
                        <div class="text-xs text-neutral-400">{{ c.value ? (c.type === 'percent' ? (String(c.value).replace('.', ',') + '%') : ('R$ ' + formatCurrency(c.value))) : '' }}</div>
                      </li>
                    </ul>
                  </div>
                </div>
              </div>

              <div class="mt-3 text-sm text-neutral-200">
                <div class="flex justify-between"><div>Subtotal</div><div>{{ formatCurrency(displayTotals.subtotal) }}</div></div>
                <div class="flex justify-between mt-1"><div>Impostos</div><div>{{ formatCurrency(displayTotals.totalTax) }}</div></div>
                <div class="flex justify-between mt-1"><div>Desconto</div><div class="text-rose-400">- {{ formatCurrency(displayTotals.discountAmount) }}</div></div>
                <div class="border-t border-neutral-700 mt-2 pt-2 flex justify-between font-semibold"><div>Total</div><div>{{ formatCurrency(displayTotals.total) }}</div></div>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Full width items panel -->
      <div class="mt-6">
        <div class="bg-neutral-800 p-4 rounded-lg w-full">
          <div class="mb-3">
            <div class="grid grid-cols-1 md:grid-cols-3 gap-3 items-center">
              <div class="col-span-1">
                <select v-model="selectedMasterItem" @change="prefillEditor" class="max-w-xs w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700">
                  <option value="">Adicionar Item</option>
                  <option v-for="it in itemsList" :key="it.id" :value="it.id">{{ it.name }} {{ it.value ? `(${String(it.value).replace('.', ',')})` : '' }}</option>
                </select>
              </div>
            </div>

            <div class="mt-3 bg-neutral-900 p-3 rounded">
              <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
                <input v-model="editorItem.name" placeholder="Descrição" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <input v-model="editorItem.description" placeholder="Descrição longa" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model.number="editorItem.unit" type="number" min="1" step="1" inputmode="numeric"
                    @input="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @change="editorItem.unit = Math.max(1, Math.round(editorItem.unit || 1))"
                    @keydown.up="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) + 1)"
                    @keydown.down="$event.preventDefault(); editorItem.unit = Math.max(1, (editorItem.unit || 1) - 1)"
                    class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" placeholder="Qtd" />
                </div>
                <div class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1">
                  <input v-model="editorItem.value" placeholder="0,00" class="w-full px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" />
                </div>
                  <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
                  <!-- Multi Tax Select Inline Component -->
                  <div class="relative" ref="taxSelectRoot">
                    <button type="button" @click.stop="toggleEditorTaxDropdown" :class="['w-full text-left px-2 py-2 rounded bg-neutral-900 text-neutral-100 flex items-center justify-between h-10', editorTaxDropdownOpen ? 'border-blue-600' : 'border-neutral-700']" style="border-width:1px">
                      <div class="truncate">{{ editorTaxButtonLabel }}</div>
                      <svg class="ml-2 h-4 w-4 text-neutral-600" :class="{'rotate-180': editorTaxDropdownOpen}" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.293l3.71-4.06a.75.75 0 111.1 1.02l-4.25 4.656a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd"/></svg>
                    </button>                    <div v-if="editorTaxDropdownOpen" class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-56 overflow-auto">
                      <ul class="p-1">
                        <li v-for="(opt, idx) in taxaList" :key="idx" class="px-2 py-1 hover:bg-neutral-800 rounded">
                          <button type="button" @click="toggleEditorTax(String(opt.id))" class="w-full text-left flex items-start gap-3">
                            <span class="flex-shrink-0 mt-0.5">
                              <svg v-if="editorItem.tax_id.includes(String(opt.id))" class="h-4 w-4 text-blue-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 00-1.414-1.414L8 11.172 4.707 7.879a1 1 0 10-1.414 1.414l4 4a1 1 0 001.414 0l8-8z" clip-rule="evenodd"/></svg>
                              <svg v-else class="h-4 w-4 text-neutral-500" viewBox="0 0 20 20" fill="none" stroke="currentColor"><rect x="1" y="1" width="18" height="18" rx="2" stroke-width="1.5"/></svg>
                            </span>
                            <div class="flex-1">
                              <div class="text-sm font-medium text-neutral-100">{{ formatTaxLabel(opt) }}</div>
                              <div class="text-xs text-neutral-400">{{ opt.title }}</div>
                            </div>
                          </button>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
                <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center">
                  <button @click.prevent="confirmAddEditorItem" class="w-full md:w-10 h-10 flex items-center justify-center bg-blue-600 hover:bg-blue-700 text-white rounded">✓</button>
                </div>
              </div>
            </div>
          </div>

          <label class="block text-sm text-neutral-300 mb-2">Itens</label>
          <div class="space-y-2">
            <div
              v-for="(it, idx) in items"
              :key="idx"
              class="bg-neutral-900 p-2 rounded flex items-center gap-2"
              draggable="true"
              @dragstart="onDragStart($event, idx)"
              @dragover.prevent="onDragOver($event, idx)"
              @drop.prevent="onDrop($event, idx)"
              @dragend="onDragEnd"
              :class="{ 'ring-2 ring-blue-500': dragOverIndex === idx }">
              
              <!-- drag handle -->
              <div class="flex-shrink-0 w-6 flex items-center justify-center text-neutral-400 cursor-grab hover:cursor-move select-none" title="Arrastar para reordenar">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                  <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 6h.01M8 12h.01M8 18h.01M16 6h.01M16 12h.01M16 18h.01" />
                </svg>
              </div>

              <!-- Item Row Inline Component -->
              <div class="flex-1 w-full">
                <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-6 lg:grid-cols-11 gap-2 items-center">
                  <input v-model="it.name" @input="() => updateItem(idx, it)" placeholder="Descrição" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                  <input v-model="it.description" @input="() => updateItem(idx, it)" placeholder="Descrição longa" class="col-span-1 sm:col-span-2 md:col-span-2 lg:col-span-3 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 h-10" />
                  <input v-model.number="it.unit" type="number" min="1" step="1" inputmode="numeric"
                    @input="it.unit = Math.max(1, Math.round(it.unit || 1)); updateItem(idx, it)"
                    @change="it.unit = Math.max(1, Math.round(it.unit || 1)); updateItem(idx, it)"
                    @keydown.up="$event.preventDefault(); it.unit = Math.max(1, (it.unit || 1) + 1); updateItem(idx, it)"
                    @keydown.down="$event.preventDefault(); it.unit = Math.max(1, (it.unit || 1) - 1); updateItem(idx, it)"
                    class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" placeholder="Qtd" />
                  <input v-model="it.value" @input="formatItemValue(it)" placeholder="0,00" class="col-span-1 sm:col-span-1 md:col-span-1 lg:col-span-1 px-2 py-2 rounded bg-neutral-800 text-neutral-100 border border-neutral-700 text-left h-10" />
                  
                  <!-- Item Tax Select -->
                  <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-2">
                    <div class="relative" :data-item-tax-dropdown="idx">
                      <button type="button" @click.stop="toggleItemTaxDropdown(idx)" :class="['w-full text-left px-2 py-2 rounded bg-neutral-900 text-neutral-100 flex items-center justify-between h-10', itemTaxDropdowns[idx] ? 'border-blue-600' : 'border-neutral-700']" style="border-width:1px">
                        <div class="truncate">{{ getItemTaxLabel(it) }}</div>
                        <svg class="ml-2 h-4 w-4 text-neutral-600" :class="{'rotate-180': itemTaxDropdowns[idx]}" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.293l3.71-4.06a.75.75 0 111.1 1.02l-4.25 4.656a.75.75 0 01-1.06 0L5.21 8.29a.75.75 0 01.02-1.08z" clip-rule="evenodd"/></svg>
                      </button>

                      <div v-if="itemTaxDropdowns[idx]" class="absolute z-50 mt-1 w-full bg-neutral-900 border border-neutral-700 rounded shadow max-h-56 overflow-auto">
                        <ul class="p-1">
                          <li v-for="(opt, optIdx) in taxaList" :key="optIdx" class="px-2 py-1 hover:bg-neutral-800 rounded">
                            <button type="button" @click="toggleItemTax(idx, String(opt.id))" class="w-full text-left flex items-start gap-3">
                              <span class="flex-shrink-0 mt-0.5">
                                <svg v-if="(it.tax_id || []).includes(String(opt.id))" class="h-4 w-4 text-blue-600" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.707 5.293a1 1 0 00-1.414-1.414L8 11.172 4.707 7.879a1 1 0 10-1.414 1.414l4 4a1 1 0 001.414 0l8-8z" clip-rule="evenodd"/></svg>
                                <svg v-else class="h-4 w-4 text-neutral-500" viewBox="0 0 20 20" fill="none" stroke="currentColor"><rect x="1" y="1" width="18" height="18" rx="2" stroke-width="1.5"/></svg>
                              </span>
                              <div class="flex-1">
                                <div class="text-sm font-medium text-neutral-100">{{ formatTaxLabel(opt) }}</div>
                                <div class="text-xs text-neutral-400">{{ opt.title }}</div>
                              </div>
                            </button>
                          </li>
                        </ul>
                      </div>
                    </div>
                  </div>

                  <div class="col-span-1 sm:col-span-2 md:col-span-1 lg:col-span-1 flex items-center justify-center h-10">
                    <button @click.prevent="removeItem(idx)" class="w-full md:w-10 h-10 flex items-center justify-center bg-red-600 hover:bg-red-700 text-white rounded">
                      <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor">
                        <path fill-rule="evenodd" d="M6 2a1 1 0 00-1 1v1H3a1 1 0 100 2h1v9a2 2 0 002 2h6a2 2 0 002-2V6h1a1 1 0 100-2h-2V3a1 1 0 00-1-1H6zm2 4a1 1 0 012 0v7a1 1 0 11-2 0V6zm4 0a1 1 0 10-2 0v7a1 1 0 102 0V6z" clip-rule="evenodd" />
                      </svg>
                    </button>
                  </div>
                </div>
              </div>
            </div>

            <!-- Empty State -->
            <div v-if="!items.length" class="text-center py-8 text-neutral-400">
              <p>Nenhum item adicionado ainda.</p>
              <p class="text-sm mt-1">Use o seletor acima para adicionar itens à fatura.</p>
            </div>
          </div>
        </div>
      </div>

      <!-- Notes: Admin and Client -->
      <div class="mt-4">
        <div class="bg-neutral-800 p-4 rounded-lg space-y-4">
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Admin</label>
            <textarea v-model="form.admin_note" rows="4" placeholder="Observações internas (visível apenas para admins)" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
          </div>
          <div>
            <label class="block text-sm text-neutral-300 mb-2">Nota do Cliente</label>
            <textarea v-model="form.client_note" rows="4" placeholder="Observações para o cliente" class="w-full px-3 py-2 rounded bg-neutral-900 text-neutral-100 border border-neutral-700"></textarea>
          </div>
        </div>
      </div>

      <!-- Payments Section -->
      <div class="mt-6">
        <div class="bg-neutral-800 p-4 rounded-lg" style="position: relative; overflow: visible;">
          <div class="flex justify-between items-center mb-4">
            <h3 class="text-lg font-semibold text-neutral-100">Pagamentos</h3>
            <button 
              v-if="invoice?.payments && invoice.payments.length > 0"
              @click="createPayment"
              class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded text-sm font-medium transition-colors"
              title="Registrar novo pagamento"
            >
              + Novo Pagamento
            </button>
          </div>

          <!-- Payments Table -->
          <div v-if="invoice?.payments && invoice.payments.length > 0" class="overflow-x-auto" style="overflow-y: visible; overflow: visible;">
            <table class="w-full">
              <thead class="bg-neutral-700">
                <tr>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">ID</th>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Data</th>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Método</th>
                  <th class="px-4 py-3 text-right text-neutral-300 text-sm font-medium">Valor</th>
                  <th class="px-4 py-3 text-center text-neutral-300 text-sm font-medium">Ações</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <tr v-for="payment in invoice.payments" :key="payment.id" class="hover:bg-neutral-700/50">
                  <td class="px-4 py-3 text-neutral-100">#{{ payment.id }}</td>
                  <td class="px-4 py-3 text-neutral-300">{{ formatPaymentDate(payment.created_at || payment.date) }}</td>
                  <td class="px-4 py-3">
                    <span class="text-neutral-100">{{ formatPaymentMethod(payment.paymentmethod || payment.payment_method) }}</span>
                  </td>
                  <td class="px-4 py-3 text-right text-green-400 font-semibold">{{ formatCurrency(payment.value) }}</td>
                  <td class="px-4 py-3 text-center">
                    <div class="relative" :data-payment-actions="payment.id">
                      <button 
                        @click.stop="togglePaymentActionsDropdown(payment.id, $event)"
                        class="p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
                        title="Ações"
                      >
                        <svg class="w-5 h-5" fill="currentColor" viewBox="0 0 20 20">
                          <path d="M10 6a2 2 0 110-4 2 2 0 010 4zM10 12a2 2 0 110-4 2 2 0 010 4zM10 18a2 2 0 110-4 2 2 0 010 4z"/>
                        </svg>
                      </button>
                      
                      <div 
                        v-if="paymentActionsDropdowns[payment.id]" 
                        class="absolute right-0 top-full mt-1 w-48 bg-neutral-800 border border-neutral-600 rounded shadow-xl z-50"
                      >
                        <div class="py-1">
                          <button 
                            @click="viewPaymentReceipt(payment.id)"
                            class="w-full px-4 py-2 text-left text-sm text-neutral-300 hover:bg-neutral-700 transition-colors"
                          >
                            Ver Comprovante
                          </button>
                          <button 
                            @click="editPayment(payment.id)"
                            class="w-full px-4 py-2 text-left text-sm text-neutral-300 hover:bg-neutral-700 transition-colors"
                          >
                            Editar
                          </button>
                          <button 
                            @click="duplicatePayment(payment.id)"
                            class="w-full px-4 py-2 text-left text-sm text-neutral-300 hover:bg-neutral-700 transition-colors"
                          >
                            Duplicar
                          </button>
                          <hr class="my-1 border-neutral-600" />
                          <button 
                            @click="deletePayment(payment.id)"
                            class="w-full px-4 py-2 text-left text-sm text-red-400 hover:bg-neutral-700 transition-colors"
                          >
                            Apagar
                          </button>
                        </div>
                      </div>
                    </div>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>

          <!-- Empty State -->
          <div v-else class="text-center py-8 text-neutral-400">
            <svg class="w-16 h-16 mx-auto mb-4 text-neutral-500" fill="none" viewBox="0 0 24 24" stroke="currentColor">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1" d="M17 9V7a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2m2 4h10a2 2 0 002-2v-6a2 2 0 00-2-2H9a2 2 0 00-2 2v6a2 2 0 002 2zm7-5a2 2 0 11-4 0 2 2 0 014 0z" />
            </svg>
            <p class="text-lg font-medium mb-2">Nenhum pagamento registrado</p>
            <p class="text-sm mb-4">Esta fatura ainda não possui pagamentos registrados.</p>
            <button 
              @click="createPayment"
              class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded text-sm font-medium transition-colors"
            >
              Registrar Primeiro Pagamento
            </button>
          </div>
          
          <!-- Payment Summary -->
          <div v-if="invoice?.payments && invoice.payments.length > 0" class="mt-4 pt-4 border-t border-neutral-700">
            <div class="flex justify-start items-center text-sm gap-2">
              <span class="text-neutral-300">Saldo Restante: R$</span>
              <span :class="remainingAmount <= 0 ? 'text-green-400' : 'text-red-400'" class="font-semibold">
                {{ formatCurrency(remainingAmount) }}
              </span>
            </div>
            
            <!-- Payment Status Indicator -->
            <div class="mt-3 p-3 rounded" :class="getPaymentStatusIndicatorClass()">
              <div class="flex items-center gap-2">
                <svg v-if="remainingAmount <= 0" class="w-5 h-5 text-green-400" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                </svg>
                <svg v-else-if="totalPayments > 0" class="w-5 h-5 text-yellow-400" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a1 1 0 000 2v3a1 1 0 001 1h1a1 1 0 100-2v-3a1 1 0 00-1-1H9z" clip-rule="evenodd" />
                </svg>
                <svg v-else class="w-5 h-5 text-red-400" fill="currentColor" viewBox="0 0 20 20">
                  <path fill-rule="evenodd" d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7 4a1 1 0 11-2 0 1 1 0 012 0zm-1-9a1 1 0 00-1 1v4a1 1 0 102 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                </svg>
                <span class="font-medium">{{ getPaymentStatusText() }}</span>
              </div>
            </div>
          </div>
        </div>
      </div>

      <!-- Related Invoices Section -->
      <div class="mt-6" v-if="relatedInvoices.length > 0 || (invoice?.parent_invoice_id && invoice?.parent_invoice?.id)">
        <div class="bg-neutral-800 p-4 rounded-lg">
          <h3 class="text-lg font-semibold text-neutral-100 mb-4">
            {{ invoice?.parent_invoice_id ? 'Faturas Relacionadas' : 'Faturas Filhas' }}
          </h3>
          
          <div class="overflow-x-auto">
            <table class="w-full">
              <thead class="bg-neutral-700">
                <tr>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">ID</th>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Vencimento</th>
                  <th class="px-4 py-3 text-left text-neutral-300 text-sm font-medium">Status</th>
                  <th class="px-4 py-3 text-right text-neutral-300 text-sm font-medium">Total</th>
                </tr>
              </thead>
              <tbody class="divide-y divide-neutral-700">
                <!-- Se for filha, mostrar a mestre primeiro -->
                <tr 
                  v-if="invoice?.parent_invoice_id && invoice?.parent_invoice?.id" 
                  @click="goToInvoice(invoice.parent_invoice.id)"
                  class="hover:bg-neutral-700 cursor-pointer bg-neutral-700/30 font-semibold transition-colors"
                >
                  <td class="px-4 py-3 text-neutral-100">
                    #{{ invoice.parent_invoice.id }}
                    <span class="text-xs text-neutral-400 ml-2">(Master)</span>
                  </td>
                  <td class="px-4 py-3 text-neutral-300">{{ formatDateShort(invoice.parent_invoice.duedate) }}</td>
                  <td class="px-4 py-3">
                    <span v-if="invoice.parent_invoice.status" :class="getStatusClass(invoice.parent_invoice.status)">
                      {{ getStatusLabel(invoice.parent_invoice.status) }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right text-neutral-100 font-semibold">{{ formatCurrency(invoice.parent_invoice.total) }}</td>
                </tr>
                
                <!-- Listar as filhas ou irmãs -->
                <tr 
                  v-for="related in relatedInvoices" 
                  :key="related?.id"
                  @click="related?.id && goToInvoice(related.id)"
                  :class="{ 'hover:bg-neutral-700 cursor-pointer transition-colors': related?.id }"
                >
                  <td class="px-4 py-3 text-neutral-100">#{{ related?.id || '-' }}</td>
                  <td class="px-4 py-3 text-neutral-300">{{ formatDateShort(related?.duedate) }}</td>
                  <td class="px-4 py-3">
                    <span v-if="related?.status" :class="getStatusClass(related.status)">
                      {{ getStatusLabel(related.status) }}
                    </span>
                  </td>
                  <td class="px-4 py-3 text-right text-neutral-100">{{ formatCurrency(related?.total) }}</td>
                </tr>

                <!-- Rodapé com total de faturas pagas -->
                <tr class="font-semibold">
                  <td colspan="4" class="px-4 py-3 text-right text-neutral-100">
                    Total fatura:<span class="ml-4">R${{ formatCurrency(totalPaidPlusCurrentInvoice) }}</span>
                  </td>
                </tr>
              </tbody>
            </table>
          </div>
        </div>
      </div>
    </section>
  </AppLayout>
</template>

<script setup lang="ts">
import { usePage, Head, router } from '@inertiajs/vue3'
import { ref, reactive, computed, watch, onMounted, nextTick, onUnmounted, Teleport } from 'vue'
import { useToast } from 'vue-toastification'
import AppLayout from '@/Layouts/AppLayout.vue'

const toast = useToast()
const processing = ref(false)

const { invoice } = defineProps<{
  invoice: any
}>()

// Form fields
const form = reactive({
  company_id: invoice?.company_id || null,
  type: invoice?.type || 'Avulso',
  invoice_date: invoice?.date ? (new Date(invoice.date)).toISOString().slice(0,10) : '',
  due_date: invoice?.duedate ? (new Date(invoice.duedate)).toISOString().slice(0,10) : '',
  recurrence_period: invoice?.is_child ? (invoice?.parent_recurrence_period || 'none') : (invoice?.recurrence_period || 'none'),
  infinite_recurrence: invoice?.infinite_recurrence || false,
  total_cycles: invoice?.is_child ? (invoice?.parent_total_cycles || 1) : (invoice?.total_cycles || 1),
  discount_type: invoice?.discount_type || 'none',
  discount_value: invoice?.discount || invoice?.discount_value || null as number | null,
  coupon_id: invoice?.coupon_id || null as number | null,
  agent_id: invoice?.collaborator_id || null as number | null,
  admin_note: invoice?.adminnote || '',
  client_note: invoice?.clientnote || '',
  // Para faturas filhas de 50/50, pega o serviço do pai; caso contrário, usa o serviço da fatura
  service_id: (invoice?.type === '50/50' && invoice?.parent_invoice_id) ? (invoice?.parent_invoice?.service_id || null) : (invoice?.service_id || null as number | null),
})

// Editor state (definido aqui antes dos watchers que o usam)
const editorItem = reactive({
  item_id: null as number | null,
  name: '',
  description: '',
  unit: 1,
  value: '0,00',
  tax_id: [] as string[],
})

// Helper functions
function formatYMD(d: Date) {
  const y = d.getFullYear()
  const m = String(d.getMonth() + 1).padStart(2, '0')
  const dd = String(d.getDate()).padStart(2, '0')
  return `${y}-${m}-${dd}`
}

const todayStr = formatYMD(new Date())
const minDue = computed(() => form.invoice_date || todayStr)

// Watchers
watch(() => form.invoice_date, (newVal) => {
  if (!newVal) return
  if (form.due_date && form.due_date < newVal) {
    form.due_date = newVal
  }
})

// Keep infinite_recurrence in sync with recurrence_period select
watch(() => form.recurrence_period, (val) => {
  form.infinite_recurrence = val !== 'none'
  if (val === 'none') {
    // not recurring: reset recurrence controls
    form.infinite_recurrence = false
    form.total_cycles = 1
  } else {
    // when user selects a recurrence, default to infinite recurrence
    // UNLESS it's Parcelamento type (which should stay false)
    if (form.type !== 'Parcelamento') {
      form.infinite_recurrence = true
    }
  }
})

// Watch form.type to auto-set recurrence when Assinatura/Parcelamento is selected
watch(() => form.type, (newType) => {
  if (newType === 'Assinatura') {
    // Automatically set recurrence to monthly for subscriptions
    form.recurrence_period = 'mensal'
    form.infinite_recurrence = true
  } else if (newType === 'Parcelamento') {
    // Automatically set recurrence to monthly with 2 cycles for installments
    form.recurrence_period = 'mensal'
    form.infinite_recurrence = false
    form.total_cycles = 2
  } else if (newType === '50/50' || newType === 'Avulso') {
    // Reset recurrence for non-subscription types
    form.recurrence_period = 'none'
    form.infinite_recurrence = false
    form.total_cycles = 1
  }
})

// Force total_cycles to always be an integer
watch(() => form.total_cycles, (val) => {
  if (val != null && !Number.isInteger(val)) {
    form.total_cycles = Math.round(val)
  }
}, { immediate: true })

// Force editorItem.unit to always be an integer
watch(() => editorItem.unit, (val) => {
  if (val != null && !Number.isInteger(val)) {
    editorItem.unit = Math.round(val)
  }
}, { immediate: true })

// keep discount value / coupon selection in sync when type changes
watch(() => form.discount_type, (val) => {
  if (val === 'coupon') {
    // clear numeric value
    form.discount_value = null
  } else {
    // clear coupon selection when not coupon
    form.coupon_id = null
  }
})

// Services management for 50/50 invoices
const availableServices = ref<any[]>([])
const loadingServices = ref(false)
const serviceSearchTimer = ref<ReturnType<typeof setTimeout> | null>(null)
const linkedService = ref<any>(null)
const linkedServiceValue = ref<number>(0)

/**
 * Verifica se é uma fatura filha de tipo 50/50
 */
const isChildOf5050 = computed(() => {
  return invoice?.type === '50/50' && (invoice?.parent_invoice_id || invoice?.is_child)
})

/**
 * Define se o campo de serviço pode ser selecionado/alterado
 * Lógica:
 * - Para 50/50 filha: SEMPRE desabilitado (puxa do pai)
 * - Para 50/50 pai: desbloqueado APENAS se não tem serviço vinculado
 * - Para outros tipos: sempre desbloqueado (mas invisível no form)
 */
const canSelectService = computed(() => {
  // Se é fatura filha de 50/50, não pode selecionar
  if (isChildOf5050.value) {
    return false
  }
  // Se a fatura NÃO tem um serviço vinculado, pode selecionar um novo
  return form.service_id == null
})

/**
 * Define se o campo de empresa emissora pode ser editado
 * Lógica:
 * - Se é um lead (tem user_company_id), desabilita para edição
 * - Se já tem uma empresa vinculada (company_id), também desabilita para edição
 * - Caso contrário, permite edição normal
 */
const isCompanyFieldDisabled = computed(() => {
  return isLeadInvoice.value || form.company_id != null
})

const isServiceFieldDisabled = computed(() => {
  // Desabilitar quando: carregando serviços OU já tem um serviço vinculado OU é fatura filha de 50/50
  return loadingServices.value || !canSelectService.value || isChildOf5050.value
})

async function loadServicesByCompany(companyId: number | null) {
  if (!companyId) {
    availableServices.value = []
    return
  }
  
  loadingServices.value = true
  try {
    const response = await fetch(`/admin/services/json?company_id=${companyId}&status=waiting_payment&exclude_with_invoices=1`)
    if (response.ok) {
      const data = await response.json()
      availableServices.value = Array.isArray(data) ? data : (data.data || [])
    }
  } catch (error) {
    console.error('Erro ao carregar serviços:', error)
    availableServices.value = []
  } finally {
    loadingServices.value = false
  }
}

async function loadLinkedService(serviceId: number | null) {
  if (!serviceId) {
    linkedService.value = null
    linkedServiceValue.value = 0
    return
  }

  try {
    const response = await fetch(`/admin/services/${serviceId}`)
    if (response.ok) {
      const data = await response.json()
      linkedService.value = data
      
      // Atualizar o valor com o total atual da fatura
      updateLinkedServiceValue()
    } else {
      linkedService.value = null
      linkedServiceValue.value = 0
    }
  } catch (error) {
    console.error('Erro ao carregar serviço vinculado:', error)
    linkedService.value = null
    linkedServiceValue.value = 0
  }
}

function updateLinkedServiceValue() {
  if (linkedService.value && form.service_id) {
    try {
      // Acessar o valor total da fatura
      const currentTotal = displayTotals?.total || 0
      linkedServiceValue.value = currentTotal
      console.log('Linked service value updated:', linkedServiceValue.value)
    } catch (e) {
      console.error('Error updating linked service value:', e)
    }
  }
}

function getLinkedServiceStatus(): string {
  if (!linkedService.value) return ''
  const status = linkedService.value.status
  const labels: any = {
    'waiting_payment': 'Aguardando Pagamento',
    'pending': 'Pendente',
    'accepted': 'Aceito',
    'in_progress': 'Em Andamento',
    'completed': 'Concluído',
    'canceled': 'Cancelado'
  }
  return labels[status] || status
}

function getServiceStatusLabel(status: string): string {
  const labels: any = {
    'waiting_payment': 'Aguardando Pagamento',
    'paid': 'Pago',
    'completed': 'Concluído',
    'cancelled': 'Cancelado'
  }
  return labels[status] || status
}

function getServiceTypeLabel(type: string): string {
  const labels: any = {
    'logo': 'Logotipo',
    'development': 'Desenvolvimento',
    'vectorization': 'Vetorização'
  }
  return labels[type] || type
}

function getPriorityLabel(priority: string): string {
  const labels: any = {
    'low': 'Baixa',
    'medium': 'Média',
    'high': 'Alta',
    'urgent': 'Urgente',
    'normal': 'Normal'
  }
  return labels[priority?.toLowerCase()] || priority || 'Normal'
}

function formatServiceOption(service: any): string {
  // Formato: #ID tipo - trabalho (prioridade)
  // Exemplo: #7 logotipo - Vetorização (Baixa)
  const serviceType = getServiceTypeLabel(service.type)
  const workType = service.work_type ? getServiceTypeLabel(service.work_type) : ''
  const priority = getPriorityLabel(service.priority)
  
  if (workType) {
    return `#${service.id} ${serviceType} - ${workType} (${priority})`
  }
  return `#${service.id} ${serviceType} (${priority})`
}

// Watch company_id to load services when it changes
watch(() => form.company_id, (newCompanyId) => {
  if (serviceSearchTimer.value) {
    clearTimeout(serviceSearchTimer.value)
  }
  
  if (newCompanyId) {
    serviceSearchTimer.value = setTimeout(() => {
      loadServicesByCompany(newCompanyId)
    }, 300)
  } else {
    availableServices.value = []
  }
})

// Watch service_id to load linked service details
watch(() => form.service_id, (newServiceId) => {
  loadLinkedService(newServiceId)
})

// Items management
const items = ref<any[]>([])

// Initialize items from invoice
if (invoice?.items && Array.isArray(invoice.items)) {
  items.value = invoice.items.map((i: any) => ({
    item_id: i?.id || i?.item_id || null,
    name: i?.name || '',
    description: i?.description || '',
    unit: Number(i?.unit || i?.qty) || 1,
    value: i?.value != null ? String(i.value).replace('.', ',') : '0,00',
    tax_id: Array.isArray(i?.tax_id) 
      ? i.tax_id.map((t: any) => String(t)).filter(Boolean)
      : [i?.tax_id, i?.tax2_id].filter(Boolean).map((t: any) => String(t)),
  }))
}

// Watch items array to update linked service value when invoice items change
watch(() => items.value.length, () => {
  updateLinkedServiceValue()
}, { immediate: false })

// Also watch discount changes
watch(() => form.discount_value, () => {
  updateLinkedServiceValue()
})

// Drag and drop
const dragIndex = ref<number | null>(null)
const dragOverIndex = ref<number | null>(null)

function onDragStart(e: DragEvent, idx: number) {
  dragIndex.value = idx
  try {
    e.dataTransfer?.setData('text/plain', String(idx))
    e.dataTransfer!.effectAllowed = 'move'
  } catch (err) { /* ignore */ }
}

function onDragOver(e: DragEvent, idx: number) {
  e.preventDefault()
  dragOverIndex.value = idx
}

function onDrop(e: DragEvent, idx: number) {
  e.preventDefault()
  const from = (dragIndex.value !== null) ? dragIndex.value : Number(e.dataTransfer?.getData('text/plain'))
  const to = idx
  if (isNaN(from) || from === to) {
    dragIndex.value = null
    dragOverIndex.value = null
    return
  }
  const moved = items.value.splice(from, 1)[0]
  const insertAt = (from < to) ? (to - 1) : to
  items.value.splice(insertAt, 0, moved)
  dragIndex.value = null
  dragOverIndex.value = null
}

function onDragEnd() {
  dragIndex.value = null
  dragOverIndex.value = null
}

// Lists
const itemsList = ref<Array<any>>([])
const taxaList = ref<Array<any>>([])
const agentsList = ref<Array<any>>([])
const couponsList = ref<Array<any>>([])
const selectedMasterItem = ref<string | number | null>('')

const editorTaxDropdownOpen = ref(false)
const taxSelectRoot = ref<HTMLElement | null>(null)

// Company search
const companySearch = ref('')
const companySuggestions = ref<Array<{ id: number; name: string }>>([])
const companyDropdownOpen = ref(false)
const companyLoading = ref(false)
let companySearchTimer: number | undefined
const companyRoot = ref<HTMLElement | null>(null)
const updateRoot = ref<HTMLElement | null>(null)
const updateDropdownOpen = ref(false)

// Lead company info
const leadData = ref<any>(null)
const isLeadInvoice = ref(false)
const leadCompanyLoading = ref(false)

// Coupon search
const couponSearch = ref('')
const couponDropdownOpen = ref(false)
const couponRoot = ref<HTMLElement | null>(null)

/**
 * Carrega informações do Lead pelo user_company_id
 */
async function loadLeadData(userId: number | null) {
  if (!userId) {
    leadData.value = null
    isLeadInvoice.value = false
    return
  }

  leadCompanyLoading.value = true
  try {
    const response = await fetch(`/admin/leads/${userId}/show`, { headers: { Accept: 'application/json' } })
    if (response.ok) {
      const data = await response.json()
      leadData.value = data
      isLeadInvoice.value = true
    }
  } catch (error) {
    console.error('Erro ao carregar dados do lead:', error)
    leadData.value = null
    isLeadInvoice.value = false
  } finally {
    leadCompanyLoading.value = false
  }
}

// Initialize company
if (invoice?.user_company_id && invoice?.company_id) {
  // Se tem ambos, usa user_company_id (lead)
  // O companySearch será atualizado quando o lead for carregado (via watcher)
} else if (invoice?.user_company_id && !invoice?.company_id) {
  // Se tem apenas user_company_id, também é lead
  // O companySearch será atualizado quando o lead for carregado (via watcher)
} else if (invoice?.company?.name) {
  // Caso contrário, usa company_id como antes
  companySearch.value = invoice.company.name
}

// Watch para atualizar companySearch quando leadData for carregado
watch(() => leadData.value?.company_name, (newCompanyName) => {
  if (newCompanyName && isLeadInvoice.value) {
    companySearch.value = `#${invoice?.lead_id} ${newCompanyName} (lead)`
  }
})

// Initialize coupon if exists
if (invoice?.coupon?.code) {
  couponSearch.value = invoice.coupon.code
}

// Item tax dropdowns
const itemTaxDropdowns = ref<{ [key: number]: boolean }>({})

// Payment actions dropdowns
const paymentActionsDropdowns = ref<{ [key: number]: boolean }>({})

// Computed
const editorTaxButtonLabel = computed(() => {
  if (!editorItem.tax_id || !editorItem.tax_id.length) return 'Sem Taxa'
  try {
    const labels = editorItem.tax_id.map(v => {
      const o = taxaList.value.find(x => String(x.id) === String(v))
      if (o) return formatTaxLabel(o)
      return `${String(v)}%`
    })
    return labels.join(', ')
  } catch (e) {
    return 'Sem Taxa'
  }
})

const invoiceStatusClass = computed(() => {
  const raw = invoice?.status_label || invoice?.status || ''
  const s = String(raw).toLowerCase().trim()
  const classes: Record<string,string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400'
  }
  return classes[s] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
})

/**
 * Função genérica para obter classe CSS de status de qualquer fatura
 */
function getStatusClass(status: string | null | undefined): string {
  if (!status) return 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
  const s = String(status).toLowerCase().trim()
  const classes: Record<string,string> = {
    'pending': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'pendente': 'px-2 py-1 rounded bg-yellow-900/50 text-yellow-400',
    'paid': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'pago': 'px-2 py-1 rounded bg-green-900/50 text-green-400',
    'canceled': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'cancelado': 'px-2 py-1 rounded bg-red-900/50 text-red-400',
    'refund': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'reembolso': 'px-2 py-1 rounded bg-gray-700/50 text-gray-300',
    'partial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400',
    'parcial': 'px-2 py-1 rounded bg-blue-900/50 text-blue-400'
  }
  return classes[s] || 'px-2 py-1 rounded bg-neutral-700 text-neutral-300'
}

/**
 * Função genérica para obter label formatado de status de qualquer fatura
 */
function getStatusLabel(status: string | null | undefined): string {
  if (!status) return '-'
  const s = String(status).toLowerCase().trim()
  const labels: Record<string,string> = {
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'accepted': 'Paga',
    'paid': 'Paga',
    'pago': 'Pago',
    'paga': 'Paga',
    'rejected': 'Recusada',
    'recusada': 'Recusada',
    'expired': 'Expirada',
    'expirada': 'Expirada',
    'canceled': 'Cancelada',
    'cancelada': 'Cancelada',
    'cancelado': 'Cancelado',
    'refund': 'Reembolso',
    'reembolso': 'Reembolso',
    'partial': 'Parcial',
    'parcial': 'Parcial',
    'draft': 'Rascunho',
    'unpaid': 'Não Paga',
    'overdue': 'Vencida',
  }
  return labels[s] || status || '-'
}

const invoiceStatusLabel = computed(() => {
  const raw = invoice?.status_label || invoice?.status || ''
  const s = String(raw).toLowerCase().trim()
  const labels: Record<string,string> = {
    'pending': 'Pendente',
    'pendente': 'Pendente',
    'paid': 'Pago',
    'pago': 'Pago',
    'canceled': 'Cancelado',
    'cancelado': 'Cancelado',
    'refund': 'Reembolso',
    'reembolso': 'Reembolso',
    'partial': 'Parcial',
    'parcial': 'Parcial'
  }
  return labels[s] || raw || ''
})

const isPending = computed(() => {
  const raw = invoice?.status_label || invoice?.status || ''
  const s = String(raw).toLowerCase().trim()
  return s === 'pending' || s === 'pendente'
})

// only show coupons that are active and valid (client-side heuristic)
const filteredCoupons = computed(() => {
  const now = new Date()
  return (couponsList.value || []).filter((c: any) => {
    if (!c) return false
    // prefer explicit active/enabled flags
    if (c.active === false || c.enabled === false) return false
    if (c.status && String(c.status).toLowerCase() === 'inactive') return false
    // start/expiry handling
    const startKeys = ['starts_at', 'start_at', 'valid_from']
    const endKeys = ['expires_at', 'expires', 'valid_until', 'ends_at']
    for (const k of startKeys) {
      if (c[k]) {
        const d = new Date(String(c[k]))
        if (!isNaN(d.getTime()) && d > now) return false
      }
    }
    for (const k of endKeys) {
      if (c[k]) {
        const d = new Date(String(c[k]))
        if (!isNaN(d.getTime()) && d < now) return false
      }
    }
    // usage limits
    if (c.max_uses != null && c.uses != null) {
      if (Number(c.uses) >= Number(c.max_uses)) return false
    }
    return true
  })
})

const couponSuggestions = computed(() => {
  const q = String(couponSearch.value || '').trim().toLowerCase()
  if (!q) return filteredCoupons.value.slice(0, 50)
  return filteredCoupons.value.filter((c: any) => {
    if (!c) return false
    const code = String(c.code || c.id || '').toLowerCase()
    const title = String(c.title || '').toLowerCase()
    return code.indexOf(q) !== -1 || title.indexOf(q) !== -1
  }).slice(0, 50)
})

const totals = computed(() => {
  let subtotal = 0
  let totalTax = 0
  for (const it of items.value) {
    const unit = Number(it.unit) || 0
    const unitValue = Number(String(it.value).replace(',', '.')) || 0
    const line = unit * unitValue
    subtotal += line
    
    let taxesToApply: any[] = []
    if (Array.isArray(it.tax_id) && it.tax_id.length) {
      taxesToApply = it.tax_id.slice()
    }
    for (const t of taxesToApply) {
      totalTax += computeTaxAmount(t, line, unit)
    }
  }
  return { subtotal: Number(subtotal.toFixed(2)), totalTax: Number(totalTax.toFixed(2)), total: Number((subtotal + totalTax).toFixed(2)) }
})

const displayTotals = computed(() => {
  const baseSubtotal = totals.value.subtotal
  const baseTax = totals.value.totalTax

  let discountBase = 0
  const dtype = form.discount_type
  const dval = Number(form.discount_value || 0)
  if (dtype === 'percent') {
    const pct = isNaN(dval) ? 0 : dval
    discountBase = (baseSubtotal * (pct / 100))
  } else if (dtype === 'fixed') {
    discountBase = isNaN(dval) ? 0 : dval
  } else if (dtype === 'coupon') {
    const c = couponsList.value.find((x: any) => String(x.id) === String(form.coupon_id))
    if (c) {
      if (c.type === 'percent') {
        const pct = Number(c.value) || 0
        discountBase = baseSubtotal * (pct / 100)
      } else {
        discountBase = Number(c.value) || 0
      }
    }
  }

  if (discountBase < 0) discountBase = 0

  const totalBefore = baseSubtotal + baseTax
  let final = totalBefore - discountBase
  if (final < 0) final = 0
  return {
    subtotal: Number(baseSubtotal.toFixed(2)),
    totalTax: Number(baseTax.toFixed(2)),
    discountAmount: Number(discountBase.toFixed(2)),
    total: Number(final.toFixed(2)),
  }
})

const totalPayments = computed(() => {
  if (!invoice?.payments || !Array.isArray(invoice.payments)) return 0
  return invoice.payments.reduce((sum: number, payment: any) => sum + (Number(payment.value) || 0), 0)
})

const remainingAmount = computed(() => {
  const invoiceTotal = displayTotals.value.total
  const paid = totalPayments.value
  return Math.max(0, invoiceTotal - paid)
})

// Functions
function convertBrazilianToDecimal(value: any): string {
  if (value == null) return '0.00'
  
  let strValue = String(value)
  
  // Check if it has thousand separators (dots) and decimal separator (comma)
  if (strValue.includes('.') && strValue.includes(',')) {
    // Format like "1.234,56" - remove dots, replace comma with dot
    strValue = strValue.replace(/\./g, '').replace(',', '.')
  } else if (strValue.includes(',')) {
    // Format like "45,00" - just replace comma with dot
    strValue = strValue.replace(',', '.')
  }
  // If only dots or already in English format, keep as is
  
  return strValue
}

function formatTaxLabel(o: any) {
  if (o.type === 'percent' && o.value != null) {
    return `${String(o.value).replace('.', ',')}%`
  }
  if (o.type === 'fixed' && o.value != null) {
    return `R$ ${formatCurrency(o.value)}`
  }
  if (o.value != null && !isNaN(Number(o.value))) {
    return `${String(o.value).replace('.', ',')}%`
  }
  return o.title || String(o)
}

function formatCurrency(v: any) {
  const n = Number(String(v).replace(',', '.'))
  if (isNaN(n)) return String(v)
  return n.toFixed(2).replace('.', ',')
}

function computeTaxAmount(tRef: any, lineAmount: number, unit: number) {
  try {
    let taxObj: any = null
    if (tRef != null && typeof tRef !== 'object') {
      taxObj = taxaList.value.find((x: any) => String(x.id) === String(tRef)) || null
    }

    if (taxObj) {
      if (taxObj.type === 'percent' && taxObj.value != null) {
        const pct = Number(taxObj.value) || 0
        return lineAmount * (pct / 100)
      }
      if (taxObj.type === 'fixed' && taxObj.value != null) {
        return Number(taxObj.value) * unit
      }
    }

    if (!isNaN(Number(tRef))) {
      const pct = Number(tRef) || 0
      return lineAmount * (pct / 100)
    }

    return 0
  } catch (e) { return 0 }
}

function toggleEditorTax(val: string) {
  const cur = Array.isArray(editorItem.tax_id) ? [...editorItem.tax_id] : []
  const idx = cur.indexOf(val)
  if (idx === -1) cur.push(val)
  else cur.splice(idx, 1)
  editorItem.tax_id = cur
}

function toggleEditorTaxDropdown() {
  editorTaxDropdownOpen.value = !editorTaxDropdownOpen.value
  console.log('Editor tax dropdown toggled:', editorTaxDropdownOpen.value)
}

function toggleItemTaxDropdown(idx: number) {
  // Close all other item dropdowns first
  for (const key in itemTaxDropdowns.value) {
    if (Number(key) !== idx) {
      itemTaxDropdowns.value[key] = false
    }
  }
  // Toggle the current one
  itemTaxDropdowns.value[idx] = !itemTaxDropdowns.value[idx]
  console.log(`Item tax dropdown ${idx} toggled:`, itemTaxDropdowns.value[idx])
}

function toggleItemTax(itemIdx: number, taxId: string) {
  const item = items.value[itemIdx]
  if (!Array.isArray(item.tax_id)) {
    item.tax_id = []
  }
  const idx = item.tax_id.indexOf(taxId)
  if (idx === -1) {
    item.tax_id.push(taxId)
  } else {
    item.tax_id.splice(idx, 1)
  }
  updateItem(itemIdx, item)
}

function getItemTaxLabel(item: any) {
  if (!item.tax_id || !item.tax_id.length) return 'Sem Taxa'
  try {
    const labels = item.tax_id.map((v: any) => {
      const o = taxaList.value.find(x => String(x.id) === String(v))
      if (o) return formatTaxLabel(o)
      return `${String(v)}%`
    })
    return labels.join(', ')
  } catch (e) {
    return 'Sem Taxa'
  }
}

function formatItemValue(item: any) {
  let value = item.value
  value = value.replace(/[^\d,]/g, '')
  const parts = value.split(',')
  if (parts.length > 2) {
    value = parts[0] + ',' + parts.slice(1).join('')
  }
  item.value = value
}

function prefillEditor() {
  const id = selectedMasterItem.value
  if (!id) {
    editorItem.item_id = null
    editorItem.name = ''
    editorItem.description = ''
    editorItem.unit = 1
    editorItem.value = '0,00'
    editorItem.tax_id = []
    return
  }
  const it = itemsList.value.find((x: any) => String(x.id) === String(id))
  if (!it) return
  editorItem.item_id = it.id
  editorItem.name = it.name || ''
  editorItem.description = it.description || ''
  editorItem.unit = 1
  editorItem.value = it.value != null ? String(it.value).replace('.', ',') : '0,00'
  editorItem.tax_id = []
}

function confirmAddEditorItem() {
  const newItem: any = { ...editorItem }
  newItem.tax_id = Array.isArray(editorItem.tax_id) ? [...editorItem.tax_id] : []
  items.value.push(newItem)
  selectedMasterItem.value = ''
  editorItem.item_id = null
  editorItem.name = ''
  editorItem.description = ''
  editorItem.unit = 1
  editorItem.value = '0,00'
  editorItem.tax_id = []
}

function updateItem(idx: number, payload: any) {
  items.value[idx] = { ...payload }
}

function removeItem(idx: number) {
  items.value.splice(idx, 1)
}

// API functions
async function loadItemsList() {
  try {
    const res = await fetch('/admin/items/json', { headers: { Accept: 'application/json' } })
    if (res.ok) itemsList.value = await res.json()
  } catch (e) { /* ignore */ }
}

async function loadTaxaList() {
  try {
    const res = await fetch('/admin/taxa/json', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      taxaList.value = await res.json()
      console.log('Taxas carregadas:', taxaList.value)
    }
  } catch (e) { 
    console.error('Erro ao carregar taxas:', e)
  }
}

async function loadAgentsList() {
  try {
    const res = await fetch('/admin/collaborators/json?perPage=1000', { 
      headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } 
    })
    if (res.ok) {
      const data = await res.json()
      const list = Array.isArray(data) ? data : (data.data || [])
      agentsList.value = list.map((u: any) => ({ 
        id: u.id, 
        name: ((u.first_name || '') + ' ' + (u.last_name || '')).trim() || u.email || String(u.id) 
      }))
    }
  } catch (e) {
    console.error('Erro ao carregar agentes:', e)
    agentsList.value = []
  }
}

async function loadCouponsList() {
  try {
    const res = await fetch('/admin/coupons/json', { headers: { Accept: 'application/json' } })
    if (!res.ok) return
    const payload = await res.json().catch(() => null)
    const list = (payload && payload.data) ? payload.data : payload
    couponsList.value = list || []
  } catch (e) { /* ignore */ }
}

async function loadAllCompanies() {
  companyLoading.value = true
  try {
    const res = await fetch('/admin/companies?perPage=1000', { headers: { Accept: 'application/json' } })
    if (res.ok) {
      const payload = await res.json()
      const list = (payload && payload.data) ? payload.data : payload
      companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
    }
  } catch (e) {
    // ignore
  }
  companyLoading.value = false
}

function onCompanySearch() {
  if (companySearchTimer) window.clearTimeout(companySearchTimer)
  companySearchTimer = window.setTimeout(async () => {
    const q = String(companySearch.value || '').trim()
    if (!q) {
      await loadAllCompanies()
      return
    }
    try {
      companyLoading.value = true
      const res = await fetch(`/admin/companies?q=${encodeURIComponent(q)}&perPage=50`, { headers: { Accept: 'application/json' } })
      if (res.ok) {
        const payload = await res.json()
        const list = (payload && payload.data) ? payload.data : payload
        companySuggestions.value = (list || []).map((c: any) => ({ id: c.id, name: c.name }))
      }
    } catch (e) {
      // ignore
    } finally {
      companyLoading.value = false
    }
  }, 250)
}

function selectCompany(c: { id: number; name: string }) {
  form.company_id = c.id
  companySearch.value = c.name
  companyDropdownOpen.value = false
}

function selectCoupon(c: any) {
  form.coupon_id = c ? c.id : null
  couponSearch.value = c ? (c.code || String(c.id)) : ''
  couponDropdownOpen.value = false
}

function openCompanyDropdown() {
  if (isCompanyFieldDisabled.value) return
  
  companyDropdownOpen.value = !companyDropdownOpen.value
  if (companyDropdownOpen.value) {
    if (!companySuggestions.value.length) loadAllCompanies()
    nextTick(() => {
      const el = document.getElementById('company-search-input') as HTMLInputElement | null
      if (el) el.focus()
    })
  }
}

function handleDocClick(ev: MouseEvent) {
  const target = ev.target as Node | null
  if (companyRoot.value) {
    if (target && !companyRoot.value.contains(target)) {
      companyDropdownOpen.value = false
    }
  }
  if (updateRoot.value) {
    if (target && !updateRoot.value.contains(target)) {
      updateDropdownOpen.value = false
    }
  }
  if (taxSelectRoot.value) {
    if (target && !taxSelectRoot.value.contains(target)) {
      editorTaxDropdownOpen.value = false
    }
  }
  if (couponRoot.value) {
    if (target && !couponRoot.value.contains(target)) {
      couponDropdownOpen.value = false
    }
  }
  // Close item tax dropdowns only if click is outside them
  for (const key in itemTaxDropdowns.value) {
    const dropdownElement = document.querySelector(`[data-item-tax-dropdown="${key}"]`)
    if (dropdownElement && target && !dropdownElement.contains(target)) {
      itemTaxDropdowns.value[key] = false
    } else if (!dropdownElement && target) {
      // Fallback: close all if we can't find the specific dropdown
      itemTaxDropdowns.value[key] = false
    }
  }
  
  // Close payment actions dropdowns when clicking outside
  for (const key in paymentActionsDropdowns.value) {
    const paymentDropdown = document.querySelector(`[data-payment-actions="${key}"]`)
    if (paymentDropdown && target && !paymentDropdown.contains(target)) {
      paymentActionsDropdowns.value[key] = false
    } else if (!paymentDropdown && target) {
      paymentActionsDropdowns.value[key] = false
    }
  }
}

async function submit(registerPayment: boolean = false) {
  if (!invoice || !invoice.id) {
    toast.error('Dados da fatura não encontrados')
    return
  }
  
  // Ensure minimum 2 cycles for non-infinite recurrence
  if (!form.infinite_recurrence && form.total_cycles != null && form.total_cycles < 2) {
    form.total_cycles = 2
  }
  
  // Teste simples primeiro - apenas campos básicos
  console.log('=== INÍCIO DEBUG SUBMIT ===')
  console.log('Invoice ID:', invoice.id)
  console.log('Form data:', form)
  console.log('Items:', items.value)
  
  if (!form.company_id) {
    toast.error('Informe a empresa emissora')
    return
  }
  if (!form.due_date) {
    toast.error('Data de vencimento é obrigatória')
    return
  }
  if (form.type === 'Assinatura' && form.recurrence_period === 'none') {
    toast.error('Faturas do tipo "Assinatura" devem ter recorrência definida')
    return
  }

  if (displayTotals.value.total <= 0) {
    toast.error('Valor total da fatura deve ser maior que zero')
    return
  }
  
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    console.log('CSRF Token:', token)
    
    if (form.due_date && form.invoice_date && form.due_date < form.invoice_date) {
      toast.error('Data de vencimento não pode ser anterior à data da fatura')
      processing.value = false
      return
    }
    
    // Validar se fatura paga pode ter valor alterado
    const rawStatus = String(invoice?.status_label || invoice?.status || '').toLowerCase()
    if (rawStatus === 'paid' || rawStatus === 'pago') {
      const totalPaid = invoice.paid_amount || 0
      const currentTotal = displayTotals.value.total
      
      if (currentTotal < totalPaid) {
        toast.error(`Não é possível alterar o valor para ${formatCurrency(currentTotal)} pois já foi pago ${formatCurrency(totalPaid)}. O novo valor deve ser superior ao valor pago.`)
        processing.value = false
        return
      }
    }
    
    // Teste com payload mínimo primeiro
    const payload = {
      company_id: form.company_id,
      type: form.type,
      invoice_date: form.invoice_date || undefined,
      due_date: form.due_date || undefined,
      infinite_recurrence: form.infinite_recurrence || false,
      recurrence_period: form.recurrence_period !== 'none' ? form.recurrence_period : null,
      total_cycles: form.infinite_recurrence ? null : form.total_cycles,
      discount_type: form.discount_type || 'none',
      discount_value: form.discount_type === 'percent' || form.discount_type === 'fixed' ? Number(form.discount_value || 0) : null,
      coupon_id: form.discount_type === 'coupon' ? form.coupon_id : null,
      agent_id: form.agent_id || null,
      adminnote: form.admin_note || null,
      clientnote: form.client_note || null,
      service_id: form.type === '50/50' ? form.service_id : null,
      register_payment: registerPayment ? 1 : 0,
      items: items.value.map(it => ({ 
        name: it.name,
        description: it.description,
        unit: it.unit,
        value: convertBrazilianToDecimal(it.value),
        tax_id: Array.isArray(it.tax_id) ? it.tax_id.map((t: any) => String(t)).filter(Boolean) : [],
      })),
    }
    
    console.log('Payload completo:', JSON.stringify(payload, null, 2))
    console.log('Invoice ID:', invoice.id)
    console.log('Items detalhados:', items.value)
    
    const res = await fetch(`/admin/invoices/${invoice.id}`, { 
      method: 'PATCH', 
      headers: { 'Content-Type':'application/json', 'X-CSRF-TOKEN': token }, 
      body: JSON.stringify(payload) 
    })
    
    console.log('Response status:', res.status)
    console.log('Response headers:', Object.fromEntries(res.headers.entries()))
    
    let responseData
    try {
      responseData = await res.json()
      console.log('Response data:', responseData)
    } catch (e) {
      const responseText = await res.text()
      console.log('Response text (not JSON):', responseText)
      responseData = { message: responseText }
    }
    
    if (res.ok) {
      console.log('Success response received, showing toast')
      toast.success(responseData.message || 'Fatura atualizada com sucesso!')
      // Recarregar a página atual em vez de redirecionar
      setTimeout(() => {
        window.location.reload()
      }, 1500) // Aguarda 1.5s para mostrar o toast antes de recarregar
    } else {
      console.error('Error response:', responseData)
      console.error('Full response details:', {
        status: res.status,
        statusText: res.statusText,
        headers: Object.fromEntries(res.headers.entries()),
        data: responseData
      })
      
      // Try to show more specific error message
      let errorMessage = 'Erro desconhecido'
      if (responseData.message) {
        errorMessage = responseData.message
      } else if (responseData.error) {
        errorMessage = responseData.error
      } else if (responseData.errors) {
        // Laravel validation errors
        const validationErrors = Object.values(responseData.errors).flat()
        errorMessage = validationErrors.join(', ')
      } else if (typeof responseData === 'string') {
        errorMessage = responseData
      }
      
      toast.error(`Erro ao atualizar fatura: ${res.status} - ${errorMessage}`)
    }
  } catch (e) {
    toast.error('Erro ao atualizar fatura')
    console.error(e)
  } finally { 
    processing.value = false 
  }
}

function viewInvoice() {
  if (!invoice || !invoice.hash) {
    toast.error('Hash da fatura não encontrado')
    return
  }
  window.open(`/invoices/${invoice.hash}`, '_blank')
  updateDropdownOpen.value = false
}

async function resendWebhook() {
  if (!invoice || !invoice.id) {
    toast.error('Dados da fatura não encontrados')
    return
  }
  
  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/invoices/${invoice.id}/resend-webhook`, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', 'X-CSRF-TOKEN': token },
      body: JSON.stringify({})
    })
    const data = await res.json().catch(() => ({}))
    if (res.ok && data.success) {
      toast.success(data.message || 'Fatura enviada com sucesso')
      updateDropdownOpen.value = false
    } else {
      toast.error(data.error || 'Erro ao reenviar webhook')
    }
  } catch (error) {
    toast.error('Erro ao reenviar webhook: ' + (error instanceof Error ? error.message : 'Erro desconhecido'))
  } finally {
    processing.value = false
  }
}

async function cancelSubscription() {
  if (!invoice || !invoice.id) {
    alert('ID da fatura não encontrado')
    return
  }

  const typeStr = invoice.parent_invoice_id ? 'fatura filha' : 'assinatura'
  
  if (!confirm(`Tem certeza que deseja cancelar esta ${typeStr}? Nenhuma nova fatura será gerada.`)) {
    return
  }

  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/invoices/${invoice.id}/cancel-subscription`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token
      }
    })

    const data = await res.json()
    if (res.ok && data.success) {
      alert(data.message || 'Assinatura cancelada com sucesso')
      
      // Recarregar após 1.5 segundos
      setTimeout(() => {
        window.location.href = '/admin/invoices'
      }, 1500)
    } else {
      alert(data.error || data.message || 'Erro ao cancelar assinatura')
    }
  } catch (error) {
    alert('Erro ao cancelar assinatura: ' + (error instanceof Error ? error.message : 'Erro desconhecido'))
  } finally {
    processing.value = false
  }
}

function isSubscription(): boolean {
  return invoice?.type === 'Assinatura' && (invoice?.infinite_recurrence === true || (invoice?.recurrence_period && invoice?.recurrence_period !== 'none'))
}

/**
 * Obtém as faturas relacionadas (filhas ou mestre+irmãs)
 * Inclui faturas canceladas também
 */
const relatedInvoices = computed(() => {
  try {
    if (!invoice) {
      return []
    }
    
    // Se é filha (tem parent_invoice_id), retorna as irmãs (filhas da mestre)
    if (invoice.parent_invoice_id) {
      // Tenta via parent_invoice primeiro
      if (invoice.parent_invoice?.child_invoices && Array.isArray(invoice.parent_invoice.child_invoices)) {
        const relatives = invoice.parent_invoice.child_invoices
          .filter((inv: any) => inv && inv.id && inv.id !== invoice.id) // Exclui a fatura atual e valida
          .sort((a: any, b: any) => (a?.id || 0) - (b?.id || 0))
        return relatives || []
      }
      // Se não tiver via relação, retorna vazio mas não quebra
      return []
    }
    
    // Se é mestre (sem parent_invoice_id), retorna as filhas
    if (!invoice.parent_invoice_id && invoice.child_invoices) {
      if (Array.isArray(invoice.child_invoices)) {
        const children = invoice.child_invoices
          .filter((inv: any) => inv && inv.id) // Remove items null/undefined e valida ID
          .sort((a: any, b: any) => (a?.id || 0) - (b?.id || 0))
        return children || []
      }
    }
    
    return []
  } catch (error) {
    console.error('Erro ao obter faturas relacionadas:', error)
    return []
  }
})

/**
 * Navega para uma fatura relacionada
 */
function goToInvoice(invoiceId: number) {
  if (invoiceId && !isNaN(invoiceId)) {
    window.location.href = `/admin/invoices/${invoiceId}/edit`
  }
}

/**
 * Formata datas no padrão curto DD/MM/YY
 */
function formatDateShort(date: string | null | undefined): string {
  if (!date) return '-'
  try {
    const d = new Date(date)
    if (isNaN(d.getTime())) return '-'
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yy = String(d.getFullYear()).slice(-2)
    return `${dd}/${mm}/${yy}`
  } catch (e) {
    return '-'
  }
}

/**
 * Calcula o total de faturas pagas + fatura atual
 */
const totalPaidPlusCurrentInvoice = computed(() => {
  let total = 0

  // Adicionar fatura atual
  if (invoice) {
    total = parseFloat(String(invoice.total || 0))
  }

  // Adicionar faturas relacionadas que foram pagas
  const relInvoices = relatedInvoices.value || []
  for (const inv of relInvoices) {
    if (inv && isPaidStatus(inv.status)) {
      total += parseFloat(String(inv.total || 0))
    }
  }

  // Se é filha, adicionar mestre se estiver paga
  if (invoice?.parent_invoice_id && invoice?.parent_invoice) {
    if (isPaidStatus(invoice.parent_invoice.status)) {
      total += parseFloat(String(invoice.parent_invoice.total || 0))
    }
  }

  return total
})

/**
 * Verifica se um status é "pago"
 */
function isPaidStatus(status: string | null | undefined): boolean {
  if (!status) return false
  const s = String(status).toLowerCase().trim()
  return s === 'paid' || s === 'pago'
}

/**
 * Verifica se uma assinatura foi cancelada
 * 
 * Lógica refinada:
 * - Para filha: is_recurring = false indica cancelamento
 * - Para mestre: total_cycles !== null indica que foi completada/cancelada
 */
function isCanceledSubscription(): boolean {
  // Se não é assinatura, não pode estar cancelada
  if (invoice?.type !== 'Assinatura') {
    return false
  }

  // Se é fatura filha (tem parent_invoice_id)
  if (invoice?.parent_invoice_id) {
    // Filha: verifica se is_recurring é false (foi zerada no cancelamento)
    return invoice?.is_recurring === false
  }

  // Se é fatura mestre (sem parent_invoice_id)
  // Mestre: verifica se total_cycles foi preenchido (significa que foi cancelada/concluída)
  if (!invoice?.parent_invoice_id) {
    return invoice?.total_cycles !== null && invoice?.total_cycles !== undefined
  }

  return false
}

function goBack() { 
  window.location.href = '/admin/invoices'
}

/**
 * Cancel child invoice (parcela/fatura filha)
 * Cascades cancellation to future parcelas if parcelamento
 * Disables recurring if assinatura
 */
async function cancelChildInvoice() {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }

  if (!invoice.parent_invoice_id) {
    toast.error('Apenas faturas filhas podem ser canceladas')
    return
  }

  const parentType = invoice.parent_invoice?.type || 'unknown'
  let confirmMsg = 'Tem certeza que deseja cancelar esta fatura filha?'
  
  if (parentType === 'Parcelamento') {
    confirmMsg += '\n\nIsso também cancelará todas as parcelas futuras.'
  } else if (parentType === 'Assinatura') {
    confirmMsg += '\n\nIsso desativará a assinatura e nenhuma nova fatura será gerada.'
  }

  if (!confirm(confirmMsg)) {
    return
  }

  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/invoices/${invoice.id}/cancel`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token
      }
    })

    const data = await res.json()
    if (res.ok) {
      toast.success(data.message || 'Fatura cancelada com sucesso!')
      
      // Recarregar após 1.5 segundos
      setTimeout(() => {
        window.location.reload()
      }, 1500)
    } else {
      toast.error(data.error || data.message || 'Erro ao cancelar fatura')
    }
  } catch (error) {
    toast.error('Erro ao cancelar fatura: ' + (error instanceof Error ? error.message : 'Erro desconhecido'))
  } finally {
    processing.value = false
    updateDropdownOpen.value = false
  }
}

/**
 * Show delete confirmation with cascade warning
 */
function showDeleteConfirmation() {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }

  // Get related invoices count
  const relatedCount = relatedInvoices.value.length

  let confirmMsg = 'Tem certeza que deseja deletar esta fatura?'
  
  if (invoice.type === 'Parcelamento' && relatedCount > 0) {
    confirmMsg = `Tem certeza que deseja deletar este parcelamento?\n\n⚠️ ATENÇÃO: Todas as ${relatedCount} parcelas vinculadas também serão deletadas!`
  } else if (invoice.type === 'Assinatura' && relatedCount > 0) {
    confirmMsg = `Tem certeza que deseja deletar esta assinatura?\n\n⚠️ ATENÇÃO: Todas as ${relatedCount} faturas vinculadas também serão deletadas!`
  }

  confirmMsg += '\n\nEsta ação não pode ser desfeita!'

  if (!confirm(confirmMsg)) {
    return
  }

  deleteInvoice()
}

/**
 * Delete invoice (parent only)
 * Cascades deletion to child invoices
 */
async function deleteInvoice() {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }

  if (invoice.parent_invoice_id) {
    toast.error('Faturas filhas não podem ser deletadas. Use "Cancelar" para faturas filhas.')
    return
  }

  processing.value = true
  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/invoices/${invoice.id}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token
      }
    })

    const data = await res.json()
    if (res.ok) {
      toast.success(data.message || 'Fatura deletada com sucesso!')
      
      // Recarregar após 1.5 segundos
      setTimeout(() => {
        window.location.href = '/admin/invoices'
      }, 1500)
    } else {
      toast.error(data.error || data.message || 'Erro ao deletar fatura')
    }
  } catch (error) {
    toast.error('Erro ao deletar fatura: ' + (error instanceof Error ? error.message : 'Erro desconhecido'))
  } finally {
    processing.value = false
    updateDropdownOpen.value = false
  }
}

/**
 * Check if invoice is paid
 */
function isPaid(): boolean {
  if (!invoice) return false
  const status = String(invoice.status || '').toLowerCase()
  return status === 'paid' || status === 'pago'
}

function formatPaymentDate(date: string | Date): string {
  if (!date) return '—'
  const d = typeof date === 'string' ? new Date(date) : date
  return d.toLocaleDateString('pt-BR')
}

function formatPaymentMethod(method: string): string {
  if (!method) return 'Não informado'
  
  const methodLower = String(method).toLowerCase().trim()
  const methods: Record<string, string> = {
    'pix': 'PIX',
    'boleto': 'Boleto', 
    'credit_card': 'Cartão de Crédito',
    'debit_card': 'Cartão de Débito',
    'bank_transfer': 'Transferência Bancária',
    'cash': 'Dinheiro',
    'mercado_pago': 'Mercado Pago',
    'mercadopago': 'Mercado Pago',
    'paypal': 'PayPal',
    'stripe': 'Stripe',
    'asaas': 'Asaas',
    'asaas_link': 'Asaas (Link)'
  }
  
  return methods[methodLower] || method || 'Método Personalizado'
}

function viewPaymentReceipt(paymentId: number) {
  window.open(`/receipts/${paymentId}`, '_blank')
  paymentActionsDropdowns.value[paymentId] = false
}

function editPayment(paymentId: number) {
  window.location.href = `/admin/payments/${paymentId}/edit`
  paymentActionsDropdowns.value[paymentId] = false
}

function togglePaymentActionsDropdown(paymentId: number, event?: MouseEvent) {
  console.log('togglePaymentActionsDropdown called with paymentId:', paymentId)
  
  // Fechar todos os outros dropdowns primeiro
  for (const key in paymentActionsDropdowns.value) {
    if (Number(key) !== paymentId) {
      paymentActionsDropdowns.value[key] = false
    }
  }
  
  // Alternar o dropdown atual
  paymentActionsDropdowns.value[paymentId] = !paymentActionsDropdowns.value[paymentId]
  
  console.log('Dropdown state after toggle:', paymentActionsDropdowns.value[paymentId])
}

async function deletePayment(paymentId: number) {
  if (!confirm('Tem certeza que deseja apagar este pagamento? Esta ação não pode ser desfeita.')) {
    return
  }

  try {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    
    const res = await fetch(`/admin/payments/${paymentId}`, {
      method: 'DELETE',
      headers: {
        'Content-Type': 'application/json',
        'X-CSRF-TOKEN': token,
        Accept: 'application/json'
      }
    })

    if (res.ok) {
      toast.success('Pagamento apagado com sucesso!')
      // Recarregar a página após 1 segundo para atualizar os dados
      setTimeout(() => {
        window.location.reload()
      }, 1000)
    } else {
      let errorMessage = 'Erro desconhecido'
      
      if (res.status === 404) {
        errorMessage = 'Pagamento não encontrado. Pode ter sido removido anteriormente.'
      } else if (res.status === 403) {
        errorMessage = 'Você não tem permissão para apagar este pagamento.'
      } else if (res.status === 422) {
        errorMessage = 'Não é possível apagar este pagamento. Verifique se não há dependências.'
      } else {
        try {
          const errorData = await res.json()
          errorMessage = errorData.message || errorData.error || `Erro HTTP ${res.status}`
        } catch (e) {
          errorMessage = `Erro HTTP ${res.status}: ${res.statusText}`
        }
      }
      
      toast.error(`Erro ao apagar pagamento: ${errorMessage}`)
    }
  } catch (e) {
    console.error('Erro ao apagar pagamento:', e)
    toast.error('Erro ao apagar pagamento')
  } finally {
    paymentActionsDropdowns.value[paymentId] = false
  }
}

function createPayment() {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }
  window.location.href = `/admin/payments/${invoice.id}/create`
}

function goToNewPayment() {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }
  updateDropdownOpen.value = false
  window.location.href = `/admin/payments/${invoice.id}/create`
}

function duplicatePayment(paymentId: number) {
  if (!invoice || !invoice.id) {
    toast.error('ID da fatura não encontrado')
    return
  }
  window.location.href = `/admin/payments/${invoice.id}/create?duplicate=${paymentId}`
  paymentActionsDropdowns.value[paymentId] = false
}

function getPaymentStatusIndicatorClass(): string {
  if (remainingAmount.value <= 0) {
    return 'bg-green-900/20 border border-green-700'
  } else if (totalPayments.value > 0) {
    return 'bg-yellow-900/20 border border-yellow-700'
  } else {
    return 'bg-red-900/20 border border-red-700'
  }
}

function getPaymentStatusText(): string {
  if (remainingAmount.value <= 0) {
    return 'Fatura totalmente paga'
  } else if (totalPayments.value > 0) {
    return 'Fatura parcialmente paga'
  } else {
    return 'Fatura não paga'
  }
}

onMounted(() => {
  loadAllCompanies()
  loadItemsList()
  loadTaxaList()
  loadAgentsList()
  loadCouponsList()
  document.addEventListener('click', handleDocClick)
  
  // Load lead data if it's a lead invoice
  if (invoice?.user_company_id) {
    loadLeadData(invoice.user_company_id)
  }
  
  // Load linked service if it's a child 50/50 invoice
  if (isChildOf5050.value && form.service_id) {
    loadLinkedService(form.service_id)
  }
  
  // Debug: Log invoice data on mount
  console.log('Invoice loaded:', invoice)
  console.log('Form recurrence_period:', form.recurrence_period)
  console.log('Form total_cycles:', form.total_cycles)
  console.log('Invoice is_child:', invoice.is_child)
  
  // Load available services if company is selected and invoice type is 50/50
  if (form.company_id && form.type === '50/50') {
    loadServicesByCompany(form.company_id)
  }
  
  // Load linked service if it exists
  if (form.service_id) {
    loadLinkedService(form.service_id)
  }
  
  // Debug payment data
  console.log('Invoice payments:', invoice.payments)
  if (invoice.payments && invoice.payments.length > 0) {
    console.log('First payment object:', invoice.payments[0])
  }
})

// Inicializar cupom após carregar a lista de cupons
watch(() => couponsList.value.length, (newLength) => {
  if (newLength > 0 && form.coupon_id && !couponSearch.value) {
    const selectedCoupon = couponsList.value.find((c: any) => String(c.id) === String(form.coupon_id))
    if (selectedCoupon) {
      couponSearch.value = selectedCoupon.code || String(selectedCoupon.id)
    }
  }
})

onUnmounted(() => {
  document.removeEventListener('click', handleDocClick)
})
</script>

<style scoped>
.menu-icon {
  width: 20px;
  height: 16px;
  position: relative;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.menu-icon span {
  height: 2px;
  background-color: currentColor;
  border-radius: 1px;
  transition: all 0.3s ease;
  transform-origin: left center;
}

/* Closed (compact) state: staggered widths */
.menu-icon:not(.opened) span:first-child {
  width: 50%;
}
.menu-icon:not(.opened) span:nth-child(2) {
  width: 75%;
}
.menu-icon:not(.opened) span:last-child {
  width: 100%;
}

/* Open state: uniform full-width lines */
.menu-icon.opened span {
  width: 100%;
}
</style>