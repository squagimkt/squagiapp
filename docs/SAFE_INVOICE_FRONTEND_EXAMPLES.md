# Exemplos de Integração Frontend

## 🎯 Vue.js / JavaScript

### Exemplo 1: Criação Síncrona Simples

```vue
<template>
  <div class="create-invoice">
    <button 
      @click="createInvoiceSync" 
      :disabled="isLoading"
      class="btn btn-primary"
    >
      <span v-if="!isLoading">Criar Fatura (Imediato)</span>
      <span v-else>⏳ Criando...</span>
    </button>
    
    <div v-if="error" class="alert alert-danger">
      {{ error }}
      <button @click="retrySync">Tentar Novamente</button>
    </div>
    
    <div v-if="success" class="alert alert-success">
      ✅ Fatura criada com sucesso!
      <a href="/admin/invoices">Ver invoices</a>
    </div>
  </div>
</template>

<script>
export default {
  data() {
    return {
      isLoading: false,
      error: null,
      success: false,
      idempotencyKey: null,
    };
  },
  
  methods: {
    async createInvoiceSync() {
      this.isLoading = true;
      this.error = null;
      this.success = false;
      this.idempotencyKey = this.generateUUID();
      
      try {
        const response = await fetch('/api/invoices/sync', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Authorization': `Bearer ${this.$page.props.auth.token}`,
            'X-Idempotency-Key': this.idempotencyKey,
          },
          body: JSON.stringify({
            company_id: this.selectedCompanyId,
            type: 'Avulso',
            due_date: this.dueDate,
            invoice_date: new Date().toISOString().split('T')[0],
            items: this.items,
            discount_type: this.discountType,
            discount_value: this.discountValue,
          })
        });
        
        if (!response.ok) {
          const data = await response.json();
          throw new Error(data.error || 'Erro ao criar fatura');
        }
        
        const data = await response.json();
        
        if (data.is_duplicate) {
          this.$notify({
            type: 'warning',
            title: 'Atenção',
            message: 'Esta fatura já foi criada anteriormente'
          });
        } else {
          this.$notify({
            type: 'success',
            title: 'Sucesso',
            message: 'Fatura criada com sucesso!'
          });
        }
        
        this.success = true;
        
        // Redireciona após 2 segundos
        setTimeout(() => {
          window.location.href = data.redirect;
        }, 2000);
        
      } catch (error) {
        console.error('Erro:', error);
        this.error = error.message;
      } finally {
        this.isLoading = false;
      }
    },
    
    async retrySync() {
      this.error = null;
      await this.createInvoiceSync();
    },
    
    generateUUID() {
      return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
        const r = Math.random() * 16 | 0;
        const v = c === 'x' ? r : (r & 0x3 | 0x8);
        return v.toString(16);
      });
    }
  }
};
</script>
```

### Exemplo 2: Criação Assíncrona com Polling

```vue
<template>
  <div class="create-invoice-async">
    <button 
      @click="createInvoiceAsync" 
      :disabled="isLoading || isPolling"
      class="btn btn-primary"
    >
      <span v-if="!isLoading && !isPolling">Criar Fatura (Background)</span>
      <span v-else-if="isLoading">📤 Enviando...</span>
      <span v-else>⏳ Processando {{ pollingAttempts }}/{{ maxPollingAttempts }}</span>
    </button>
    
    <!-- Status -->
    <div v-if="isPolling" class="card mt-3">
      <div class="card-body">
        <h5>Status da Criação</h5>
        <div class="progress">
          <div 
            class="progress-bar progress-bar-animated" 
            role="progressbar" 
            :style="{ width: progressPercent + '%' }"
          ></div>
        </div>
        <small class="text-muted">
          Chave: {{ idempotencyKey }}
        </small>
      </div>
    </div>
    
    <!-- Sucesso -->
    <div v-if="success" class="alert alert-success mt-3">
      ✅ Fatura criada com sucesso!
      <br>
      <small>ID: {{ createdInvoiceId }}</small>
      <br>
      <a href="/admin/invoices" class="btn btn-sm btn-primary mt-2">
        Ver invoices
      </a>
    </div>
    
    <!-- Erro -->
    <div v-if="error" class="alert alert-danger mt-3">
      {{ error }}
      <button @click="retryAsync" class="btn btn-sm btn-warning mt-2">
        Tentar Novamente
      </button>
    </div>
  </div>
</template>

<script>
export default {
  data() {
    return {
      isLoading: false,
      isPolling: false,
      error: null,
      success: false,
      idempotencyKey: null,
      createdInvoiceId: null,
      statusUrl: null,
      pollingInterval: null,
      pollingAttempts: 0,
      maxPollingAttempts: 30, // 30 × 2s = 60s max
    };
  },
  
  computed: {
    progressPercent() {
      return (this.pollingAttempts / this.maxPollingAttempts) * 100;
    }
  },
  
  methods: {
    async createInvoiceAsync() {
      this.isLoading = true;
      this.error = null;
      this.success = false;
      
      try {
        const response = await fetch('/api/invoices/async', {
          method: 'POST',
          headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
            'Authorization': `Bearer ${this.$page.props.auth.token}`,
          },
          body: JSON.stringify({
            company_id: this.selectedCompanyId,
            type: 'Avulso',
            due_date: this.dueDate,
            invoice_date: new Date().toISOString().split('T')[0],
            items: this.items,
            discount_type: this.discountType,
            discount_value: this.discountValue,
          })
        });
        
        if (response.status !== 202) {
          const data = await response.json();
          throw new Error(data.error || 'Erro ao enfileirar fatura');
        }
        
        const data = await response.json();
        
        this.idempotencyKey = data.idempotency_key;
        this.statusUrl = data.status_url;
        this.isPolling = true;
        this.pollingAttempts = 0;
        
        // Inicia polling
        this.pollStatus();
        
      } catch (error) {
        console.error('Erro:', error);
        this.error = error.message;
      } finally {
        this.isLoading = false;
      }
    },
    
    async pollStatus() {
      this.pollingInterval = setInterval(async () => {
        this.pollingAttempts++;
        
        // Timeout após N tentativas
        if (this.pollingAttempts > this.maxPollingAttempts) {
          clearInterval(this.pollingInterval);
          this.isPolling = false;
          this.error = 'Timeout na criação da fatura. Tente novamente.';
          return;
        }
        
        try {
          const response = await fetch(this.statusUrl, {
            headers: {
              'Authorization': `Bearer ${this.$page.props.auth.token}`,
            }
          });
          
          if (response.status === 200) {
            // ✅ Invoice criada!
            const data = await response.json();
            
            clearInterval(this.pollingInterval);
            this.isPolling = false;
            this.success = true;
            this.createdInvoiceId = data.invoice_id;
            
            this.$notify({
              type: 'success',
              title: 'Sucesso',
              message: 'Fatura criada com sucesso!'
            });
            
            // Redireciona após 3 segundos
            setTimeout(() => {
              window.location.href = '/admin/invoices';
            }, 3000);
            
          } else if (response.status !== 202) {
            // Erro
            throw new Error('Erro ao verificar status');
          }
          // Se 202, continua pollingando
          
        } catch (error) {
          console.error('Erro no polling:', error);
          clearInterval(this.pollingInterval);
          this.isPolling = false;
          this.error = 'Erro ao verificar status da fatura';
        }
      }, 2000); // Poll a cada 2 segundos
    },
    
    async retryAsync() {
      this.error = null;
      await this.createInvoiceAsync();
    }
  },
  
  beforeUnmount() {
    if (this.pollingInterval) {
      clearInterval(this.pollingInterval);
    }
  }
};
</script>
```

### Exemplo 3: Composable Reutilizável

```javascript
// composables/useInvoiceCreation.js

import { ref } from 'vue';

export function useInvoiceCreation() {
  const isLoading = ref(false);
  const error = ref(null);
  const success = ref(false);
  const idempotencyKey = ref(null);
  const createdInvoiceId = ref(null);

  const generateUUID = () => {
    return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
      const r = Math.random() * 16 | 0;
      const v = c === 'x' ? r : (r & 0x3 | 0x8);
      return v.toString(16);
    });
  };

  const createSync = async (invoiceData, token) => {
    isLoading.value = true;
    error.value = null;
    success.value = false;
    idempotencyKey.value = generateUUID();

    try {
      const response = await fetch('/api/invoices/sync', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          'Authorization': `Bearer ${token}`,
          'X-Idempotency-Key': idempotencyKey.value,
        },
        body: JSON.stringify(invoiceData)
      });

      if (!response.ok) {
        const data = await response.json();
        throw new Error(data.error || 'Erro ao criar fatura');
      }

      const data = await response.json();
      createdInvoiceId.value = data.id;
      success.value = true;

      return { success: true, data };

    } catch (err) {
      error.value = err.message;
      return { success: false, error: err.message };
    } finally {
      isLoading.value = false;
    }
  };

  const createAsync = async (invoiceData, token) => {
    isLoading.value = true;
    error.value = null;
    idempotencyKey.value = null;

    try {
      const response = await fetch('/api/invoices/async', {
        method: 'POST',
        headers: {
          'Content-Type': 'application/json',
          'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
          'Authorization': `Bearer ${token}`,
        },
        body: JSON.stringify(invoiceData)
      });

      if (response.status !== 202) {
        const data = await response.json();
        throw new Error(data.error || 'Erro ao enfileirar fatura');
      }

      const data = await response.json();
      idempotencyKey.value = data.idempotency_key;

      return { 
        success: true, 
        idempotencyKey: data.idempotency_key,
        statusUrl: data.status_url
      };

    } catch (err) {
      error.value = err.message;
      return { success: false, error: err.message };
    } finally {
      isLoading.value = false;
    }
  };

  const checkStatus = async (statusUrl, token) => {
    try {
      const response = await fetch(statusUrl, {
        headers: {
          'Authorization': `Bearer ${token}`,
        }
      });

      if (response.status === 200) {
        const data = await response.json();
        createdInvoiceId.value = data.invoice_id;
        success.value = true;
        return { completed: true, data };
      } else if (response.status === 202) {
        return { completed: false };
      } else {
        throw new Error('Erro ao verificar status');
      }

    } catch (err) {
      error.value = err.message;
      return { completed: false, error: err.message };
    }
  };

  return {
    isLoading,
    error,
    success,
    idempotencyKey,
    createdInvoiceId,
    createSync,
    createAsync,
    checkStatus,
    generateUUID,
  };
}
```

### Exemplo 4: Uso da Composable

```vue
<template>
  <div class="invoice-form">
    <form @submit.prevent="handleSubmit">
      <!-- Campos do formulário -->
      <div class="form-group">
        <label>Empresa</label>
        <select v-model="formData.company_id" required>
          <option value="">Selecione...</option>
          <option v-for="c in companies" :key="c.id" :value="c.id">
            {{ c.name }}
          </option>
        </select>
      </div>

      <div class="form-group">
        <label>Data de Vencimento</label>
        <input 
          v-model="formData.due_date" 
          type="date" 
          required
        >
      </div>

      <!-- Itens -->
      <div class="items-section">
        <h5>Itens</h5>
        <div v-for="(item, index) in formData.items" :key="index">
          <input 
            v-model="item.name" 
            placeholder="Nome do item"
            type="text"
          >
          <input 
            v-model.number="item.unit" 
            placeholder="Quantidade"
            type="number"
          >
          <input 
            v-model="item.value" 
            placeholder="Valor (ex: 100,50)"
            type="text"
          >
          <button @click="removeItem(index)" type="button">
            Remover
          </button>
        </div>
        <button @click="addItem" type="button">
          + Adicionar Item
        </button>
      </div>

      <!-- Descontos -->
      <div class="form-group">
        <label>Tipo de Desconto</label>
        <select v-model="formData.discount_type">
          <option value="none">Nenhum</option>
          <option value="percent">Percentual</option>
          <option value="fixed">Valor Fixo</option>
          <option value="coupon">Cupom</option>
        </select>
      </div>

      <div v-if="formData.discount_type !== 'none'" class="form-group">
        <label v-if="formData.discount_type !== 'coupon'">Valor do Desconto</label>
        <input 
          v-if="formData.discount_type !== 'coupon'"
          v-model="formData.discount_value" 
          type="text"
          placeholder="Ex: 10 (para %) ou 50 (para valor fixo)"
        >
      </div>

      <!-- Modo de criação -->
      <div class="form-group">
        <label>
          <input type="radio" v-model="creationMode" value="sync">
          Criar Imediatamente
        </label>
        <label>
          <input type="radio" v-model="creationMode" value="async">
          Criar em Background
        </label>
      </div>

      <!-- Botões -->
      <button 
        type="submit" 
        :disabled="isLoading"
        class="btn btn-primary"
      >
        {{ isLoading ? 'Processando...' : 'Criar Fatura' }}
      </button>
    </form>

    <!-- Feedback -->
    <div v-if="error" class="alert alert-danger mt-3">
      {{ error }}
    </div>

    <div v-if="success" class="alert alert-success mt-3">
      ✅ Fatura #{{ createdInvoiceId }} criada com sucesso!
    </div>

    <!-- Loading bar para async -->
    <div v-if="isPolling" class="progress mt-3">
      <div 
        class="progress-bar progress-bar-animated" 
        :style="{ width: progressPercent + '%' }"
      ></div>
    </div>
  </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { useInvoiceCreation } from '@/composables/useInvoiceCreation';

const invoice = useInvoiceCreation();
const creationMode = ref('sync');
const isPolling = ref(false);
const pollingAttempts = ref(0);
const maxPollingAttempts = 30;

const formData = ref({
  company_id: '',
  due_date: '',
  items: [{ name: '', unit: 1, value: '' }],
  discount_type: 'none',
  discount_value: '',
});

const progressPercent = computed(() => {
  return (pollingAttempts.value / maxPollingAttempts) * 100;
});

const addItem = () => {
  formData.value.items.push({ name: '', unit: 1, value: '' });
};

const removeItem = (index) => {
  formData.value.items.splice(index, 1);
};

const handleSubmit = async () => {
  const data = {
    ...formData.value,
    invoice_date: new Date().toISOString().split('T')[0],
  };

  if (creationMode.value === 'sync') {
    const result = await invoice.createSync(
      data, 
      document.querySelector('meta[name="auth-token"]').content
    );
    
    if (result.success) {
      setTimeout(() => {
        window.location.href = '/admin/invoices';
      }, 2000);
    }
  } else {
    const result = await invoice.createAsync(
      data,
      document.querySelector('meta[name="auth-token"]').content
    );

    if (result.success) {
      isPolling.value = true;
      pollStatus(result.statusUrl);
    }
  }
};

const pollStatus = () => {
  const interval = setInterval(async () => {
    pollingAttempts.value++;

    if (pollingAttempts.value > maxPollingAttempts) {
      clearInterval(interval);
      isPolling.value = false;
      invoice.error.value = 'Timeout na criação';
      return;
    }

    const result = await invoice.checkStatus(
      result.statusUrl,
      document.querySelector('meta[name="auth-token"]').content
    );

    if (result.completed) {
      clearInterval(interval);
      isPolling.value = false;
      invoice.success.value = true;
      
      setTimeout(() => {
        window.location.href = '/admin/invoices';
      }, 2000);
    }
  }, 2000);
};
</script>
```

## 🔧 Integração com Inertia.js

```javascript
// app/Http/Controllers/Admin/InvoiceFormController.php

use Inertia\Inertia;

public function create() {
    return Inertia::render('Admin/Invoices/Create', [
        'companies' => Company::all(),
        'csrfToken' => csrf_token(),
        'authToken' => auth()->user()->createToken('invoice-creation')->plainTextToken,
    ]);
}
```

## 📱 Tratamento de Offline

```javascript
// Salvar dados localmente se offline
const saveInvoiceDraft = (data) => {
  localStorage.setItem('invoice_draft', JSON.stringify({
    data,
    timestamp: new Date().toISOString(),
  }));
};

const loadInvoiceDraft = () => {
  const draft = localStorage.getItem('invoice_draft');
  if (draft) {
    return JSON.parse(draft);
  }
  return null;
};

const clearInvoiceDraft = () => {
  localStorage.removeItem('invoice_draft');
};

// Usar em formulário
if (navigator.onLine) {
  await createInvoice();
  clearInvoiceDraft();
} else {
  saveInvoiceDraft(formData);
  showNotification('Você está offline. Dados salvos localmente.');
}
```

## 🎨 Componente Reutilizável

```vue
<!-- components/InvoiceCreateModal.vue -->
<template>
  <div class="modal" v-if="isOpen">
    <div class="modal-dialog">
      <div class="modal-content">
        <div class="modal-header">
          <h5>Criar Fatura</h5>
          <button @click="close" type="button" class="btn-close"></button>
        </div>
        
        <div class="modal-body">
          <!-- Formulário aqui -->
        </div>
        
        <div class="modal-footer">
          <button @click="close" type="button" class="btn btn-secondary">
            Cancelar
          </button>
          <button 
            @click="submit" 
            type="button" 
            class="btn btn-primary"
            :disabled="isLoading"
          >
            {{ isLoading ? 'Criando...' : 'Criar' }}
          </button>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
defineProps({
  isOpen: Boolean,
});

defineEmits(['close', 'created']);

const { isLoading, createSync } = useInvoiceCreation();

const close = () => {
  emit('close');
};

const submit = async () => {
  const result = await createSync(/* dados */);
  if (result.success) {
    emit('created', result.data);
    close();
  }
};
</script>
```

---

**Pronto para integrar! 🚀**
