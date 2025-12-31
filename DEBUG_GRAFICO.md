# 🔧 Guia de Debug - Gráfico Dinâmico

## O que fazer para ver o gráfico funcionando:

### 1️⃣ Abrir o Console do Navegador
- Pressione **F12** ou **Ctrl+Shift+I**
- Vá para a aba **Console**

### 2️⃣ Acessar a Página de Relatórios
- Navegue para **Relatórios Financeiros** (`/admin/reports`)

### 3️⃣ Observar os Logs

O console mostrará logs como:

```
📅 Datas padrão: { startDate: '2025-01-01', endDate: '2025-12-31' }
🔄 Aplicando filtro: { startDate: '2025-01-01', endDate: '2025-12-31', period: 'month' }
✅ Dados recebidos: { kpis: {...}, monthlyComparison: [...], ... }
📊 Processando dados do gráfico: [Array]
Item 0: { period: '2025-01-01', item: {...} }
Item 1: { period: '2025-02-01', item: {...} }
...
✅ Dados processados: { categories: ['Jan/25', 'Fev/25', ...], receita: [...], despesa: [...], liquido: [...] }
📈 chartData.value atualizado: { categories: [...], receita: [...], ... }
✨ nextTick concluído
👁️ chartData alterado: { categories: [...], receita: [...], ... }
📊 chartOptions atualizado: { color: [...], series: [...], ... }
```

---

## 🐛 Possíveis Problemas e Soluções

### Problema 1: "Carregando dados..." está visível
**Causa**: `chartData.categories` está vazio  
**Solução**: 
- Verifique se `monthlyComparison` está vindo do backend
- Veja o log "📊 Processando dados do gráfico" no console
- Se houver "Sem dados mensais para exibir", o backend não está retornando dados

### Problema 2: Gráfico em branco
**Causa**: Dados foram processados mas o gráfico não renderizou  
**Solução**:
- Verifique se há erros em vermelho no console
- Procure por erros relacionados a "echarts" ou "v-chart"
- Tente clicar em outro período (Dia/Semana/Mês/Ano)

### Problema 3: Dados não atualizam ao mudar período
**Causa**: Watcher não está funcionando  
**Solução**:
- Abra o console e observe se há logs quando clica nos botões
- Você deve ver "🔄 Período alterado para: day" (ou outro período)

---

## 📊 Estrutura do Dado Esperado

O backend deve retornar `monthlyComparison` assim:

```json
"monthlyComparison": [
  {
    "month": "Jan/25",
    "fullMonth": "2025-01-01",
    "revenue": 5000.00,
    "expense": 1000.00,
    "margin": 4000.00
  },
  {
    "month": "Fev/25",
    "fullMonth": "2025-02-01",
    "revenue": 6000.00,
    "expense": 1200.00,
    "margin": 4800.00
  }
]
```

---

## 🚀 Como Testar Localmente

### 1. Compilar assets
```bash
npm run build
```

### 2. Iniciar servidor Laravel
```bash
php artisan serve
```

### 3. Abrir página de relatórios
```
http://localhost:8000/admin/reports
```

### 4. Verificar console do navegador
- Abra DevTools (F12)
- Vá para Console
- Procure pelos logs com emojis 📊 📈 ✅

---

## ✅ Checklist Final

- [ ] Console mostra "✅ Dados recebidos"
- [ ] Console mostra "✅ Dados processados"
- [ ] Console mostra "📈 chartData.value atualizado"
- [ ] `chartData.categories` tem valores (não está vazio)
- [ ] Gráfico aparece com 3 barras coloridas
- [ ] Botões Dia/Semana/Mês/Ano funcionam
- [ ] Ao clicar em período, logs aparecem no console

---

## 📞 Se ainda não funcionar

Envie os logs do console para debug:
1. Abra Console (F12)
2. Faça um clique em um dos botões de período
3. Copie todos os logs que aparecerem
4. Compartilhe comigo

---

**Última atualização**: 31/12/2025
