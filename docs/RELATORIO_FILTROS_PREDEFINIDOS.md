# Relatório Financeiro - Filtros Predefinidos

## 📋 Visão Geral

O sistema de relatórios financeiros agora possui filtros predefinidos que permitem visualizar dados de faturamento e despesas em diferentes períodos de forma rápida e intuitiva.

## 🎯 Filtros Disponíveis

### 1. **Hoje**
- **Período**: Data atual (início e fim do dia)
- **Uso**: Ver faturamento e despesas do dia em questão
- **Exemplo**: Se for 31/12/2025, mostra dados apenas de 31/12/2025

### 2. **Esta Semana**
- **Período**: Primeiro dia da semana (segunda) até hoje
- **Uso**: Visualizar performance semanal
- **Exemplo**: De segunda-feira até o dia atual da semana

### 3. **Este Mês**
- **Período**: Primeiro dia do mês até hoje
- **Uso**: Acompanhar performance mensal acumulada
- **Exemplo**: De 01/12/2025 até 31/12/2025

### 4. **Bimestral**
- **Período**: Primeiro dia do bimestre até hoje
- **Uso**: Análise de períodos de 2 meses
- **Exemplo**: Janeiro-Fevereiro, Março-Abril, etc.

### 5. **Trimestral**
- **Período**: Primeiro dia do trimestre até hoje
- **Uso**: Análise de períodos de 3 meses
- **Exemplo**: Q1 (Jan-Mar), Q2 (Abr-Jun), etc.

### 6. **Este Ano**
- **Período**: 01 de Janeiro até hoje
- **Uso**: Visualizar performance anual acumulada
- **Exemplo**: De 01/01/2025 até 31/12/2025

### 7. **Personalizado**
- **Período**: Usar DateRangePicker para escolher datas
- **Uso**: Filtros customizados que não se enquadram nos predefinidos
- **Exemplo**: De 15/10/2025 a 20/11/2025

## 🔄 Como Funciona

1. **Clique em um botão de filtro** (Hoje, Esta Semana, etc.)
2. As datas são **automaticamente calculadas** baseado na data atual
3. O sistema **requisita novos dados** ao servidor (Laravel)
4. Os gráficos e KPIs são **atualizados automaticamente**
5. O botão do filtro ativo fica **destacado em azul**

## 📊 Dados Atualizados

Quando você aplica um filtro, os seguintes dados são atualizados:

### KPIs (Indicadores-Chave de Performance)
- ✅ Receita Total
- ✅ Despesa Total
- ✅ Faturado vs Recebido
- ✅ Taxa de Conversão
- ✅ Orçamentos Aprovados

### Gráficos
- 📈 Comparativo Mensal (Receita, Despesa, Margem)
- 📊 Tendência de Receita vs Despesa
- 💰 Fluxo de Caixa
- 🥧 Distribuição de Despesas
- 👥 Top 5 Clientes

### Tabelas
- 📝 Faturas Recentes
- 💸 Despesas Recentes
- ⏳ Faturas Pendentes

## 🔧 Detalhes Técnicos

### Cálculo das Datas

```javascript
// Função para converter datas em formato ISO
formatDateToISO(date) // Retorna: 'YYYY-MM-DD'

// Exemplos de períodos:
- Hoje: 2025-12-31 a 2025-12-31
- Esta Semana: 2025-12-29 a 2025-12-31
- Este Mês: 2025-12-01 a 2025-12-31
- Bimestral: 2025-11-01 a 2025-12-31
- Trimestral: 2025-10-01 a 2025-12-31
- Este Ano: 2025-01-01 a 2025-12-31
```

### Sincronização de Dados

O componente Vue utiliza watchers para sincronizar:

1. **watch() dos props.filters**: Mantém as datas sincronizadas
2. **watch() dos dados dos gráficos**: Força redimensionamento e atualização dos charts

```javascript
// Sincronização de filtros
watch(() => props.filters, (newFilters) => {
  filters.value.start_date = newFilters.start_date;
  filters.value.end_date = newFilters.end_date;
}, { deep: true });

// Atualização dos gráficos
watch(() => [props.monthlyComparison, props.revenueTrend, ...], () => {
  // Força redimensionamento e atualização dos charts
}, { deep: true });
```

### Requisição ao Servidor

```javascript
router.get(route('admin.reports.index'), {
  start_date: '2025-12-01',
  end_date: '2025-12-31',
}, {
  preserveScroll: false,  // Recarrega dados
  replace: false,         // Mantém no histórico
  onSuccess: () => {
    // Redimensiona gráficos após sucesso
  }
});
```

## 🎨 Interface

### Botões de Filtro
```vue
<button
  @click="setDateFilter('today')"
  :class="[
    activeFilter === 'today' 
      ? 'bg-blue-600 text-white'      // Ativo
      : 'bg-neutral-700 text-neutral-300 hover:bg-neutral-600'  // Inativo
  ]"
>
  Hoje
</button>
```

- **Botão Ativo**: Fundo azul, texto branco
- **Botão Inativo**: Fundo cinzento, texto cinzento claro
- **Hover**: Fundo cinzento mais claro

## ⚙️ Endpoints do Laravel

### GET /admin/reports?start_date=YYYY-MM-DD&end_date=YYYY-MM-DD

**Parâmetros:**
- `start_date`: Data inicial (ISO format)
- `end_date`: Data final (ISO format)

**Retorno:**
```json
{
  "monthlyComparison": [...],
  "revenueTrend": [...],
  "expenseDistribution": [...],
  "topClients": [...],
  "topExpenses": [...],
  "kpis": {...},
  "recentInvoices": [...],
  "recentExpenses": [...],
  "pendingInvoices": [...],
  "leadConversion": {...},
  "cashFlow": [...],
  "filters": {
    "start_date": "2025-12-01",
    "end_date": "2025-12-31"
  }
}
```

## 🐛 Troubleshooting

### Problema: Dados não atualizam ao clicar em um filtro

**Solução:**
1. Verifique o console do navegador (F12)
2. Procure por erros de requisição HTTP
3. Verifique se as datas estão em formato ISO (YYYY-MM-DD)

### Problema: Gráficos não se redimensionam corretamente

**Solução:**
1. Os watchers devem estar ativos
2. Verifique se `monthlyChart.value?.chart` existe
3. Tente recarregar a página (F5)

### Problema: Filtro personalizado não funciona

**Solução:**
1. Selecione as datas no DateRangePicker
2. Clique no botão "Aplicar"
3. As datas devem estar no formato correto

## 📱 Responsividade

Os botões de filtro são:
- ✅ Responsivos em dispositivos móveis
- ✅ Podem quebrar em múltiplas linhas em telas pequenas
- ✅ Totalmente clicáveis em todos os dispositivos

## 🚀 Performance

- Requisições são feitas apenas quando necessário
- Gráficos são redimensionados com delay de 100ms para evitar lag
- Watch handlers são otimizados com `{ deep: true }`

## 📝 Notas

- Os filtros sempre calculam até "hoje" (data atual)
- Períodos anteriores não são incluídos (ex: Esta Semana não inclui semana passada)
- O sistema considera segunda como primeiro dia da semana
- Todas as datas são tratadas como início do dia (00:00:00)
