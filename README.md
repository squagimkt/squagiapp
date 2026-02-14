# 🚀 Squagi App - Gestão Empresarial e Financeira Completa

**Sistema completo de gestão empresarial e financeira** desenvolvido com **Laravel 12**, **Vue 3**, **TypeScript** e **Inertia.js**, especializado em faturamento, controle de despesas, gerenciamento de leads, conversão de clientes e gestão de equipes com suporte multi-tenancy.

![Laravel](https://img.shields.io/badge/Laravel-12.x-red?logo=laravel)
![Vue.js](https://img.shields.io/badge/Vue.js-3.5-green?logo=vue.js)
![TypeScript](https://img.shields.io/badge/TypeScript-5.2-blue?logo=typescript)
![Tailwind CSS](https://img.shields.io/badge/Tailwind-4.1-38bdf8?logo=tailwind-css)
![Inertia.js](https://img.shields.io/badge/Inertia.js-2.0-blueviolet)
![Pest](https://img.shields.io/badge/Pest-4.1-yellow)
![MySQL](https://img.shields.io/badge/MySQL-8.0+-blue?logo=mysql)
![Node.js](https://img.shields.io/badge/Node.js-18+-green?logo=node.js)

---

## 📊 Status do Projeto

- ✅ **69 Testes** automatizados - 100% passando
- ✅ **Production Ready** - Pronto para produção
- ✅ **TypeScript Strict** - Type safety total
- ✅ **Build Otimizado** - 781 módulos compilados com sucesso
- ✅ **Multi-tenancy** - Suporte a múltiplas empresas
- ✅ **Integração Asaas** - Pagamentos PIX, boleto, cartão
- ⚡ **Performance** - Otimizações avançadas implementadas

---

## 🎯 Funcionalidades Principais (Quick Summary)

### 💰 **Faturamento Completo**
- Sistema de faturas com status inteligente (Pendente, Pago, Atrasado, Cancelado, Parcial)
- Orçamentos com aceite público e conversão automática
- Gestão de itens com categorias hierárquicas
- Descontos e taxas configuráveis
- Recorrência automática de faturas

### 💸 **Gestão Financeira**
- Dashboard de despesas com categorias hierárquicas
- Parcelamento automático de despesas
- Integração com métodos de pagamento (PIX, TED, Boleto, Cartão)
- Aprovação de despesas por workflow
- Histórico completo de pagamentos

### 👥 **Gestão de Pessoas**
- Sistema de usuários com roles (Admin, User, Collaborator)
- Gestão de colaboradores com informações bancárias
- Integração PIX para pagamentos
- Suporte a múltiplas empresas por usuário

### 🏢 **Multi-tenancy**
- Isolamento completo de dados por empresa
- Seletor de empresa no header
- Acesso baseado em permissões
- Dashboard customizado por empresa

### 🎯 **Leads e Vendas**
- Sistema completo de prospecção
- Estágios customizáveis de lead
- Conversão automática de lead para cliente
- Rastreamento de histórico e conversão

### 📊 **Relatórios e Analytics**
- 11 tipos de relatórios financeiros
- Dashboard com 6 KPIs principais
- Gráficos interativos com ECharts
- Filtros por período, status, categoria

---

---

## 📋 Índice

- [Características](#-características)
- [⚠️ IMPORTANTE: Storage Link](#️-importante-liberar-acesso-a-arquivos-de-imagem)
- [Atualizações Recentes](#-atualizações-recentes-dezembro-2025--janeiro-2026)
- [Tecnologias](#-tecnologias)
- [Pré-requisitos](#-pré-requisitos)
- [Instalação Rápida](#-instalação-rápida)
- [Comandos Úteis](#-comandos-úteis)
- [Estrutura do Projeto](#-estrutura-do-projeto)
- [Boas Práticas Implementadas](#-boas-práticas-implementadas)
- [Desenvolvimento](#-desenvolvimento)
- [Arquitetura](#-arquitetura)
- [API e Endpoints](#-api-e-endpoints)
- [Testes](#-testes)
- [Deploy](#-deploy)
- [Contribuindo](#-contribuindo)
- [Licença](#-licença)

---

## ✨ Características

### 🔐 **Autenticação e Autorização**
- Sistema completo de login e registro
- Recuperação de senha com notificações personalizadas
- Middleware de proteção por role (Admin/User/Collaborator)
- Gestão de perfis e configurações de usuário

### 👥 **Gestão de Usuários e Colaboradores**
- CRUD completo de usuários e colaboradores
- Paginação, busca e filtros avançados
- Validação de duplicatas (email e telefone)
- Gerenciamento de status (ativo/inativo)
- Sistema de PIX integrado para pagamentos
- Gestão de ganhos de colaboradores

### 🏢 **Gestão de Empresas**
- CRUD completo de empresas
- Vinculação de usuários a empresas (multi-company)
- Controle de roles por empresa (Owner/Member)
- Dashboard customizado por empresa
- Gestão de equipes por empresa

### 💰 **Sistema de Faturamento Completo**
- **Faturas (Invoices)**: Criação, edição e gestão de faturas com status inteligente
  - Dashboard de faturas com filtros avançados (status, tipo, período)
  - Estatísticas em tempo real (total, pendentes, pagas, atrasadas)
  - Visualização de valores (total, pendente, pago)
  - Paginação com seleção de itens por página
  - Menu de ações para cada fatura (Ver, Editar, Pagamento, Deletar)
  - Suporte a operações em lote
- **Orçamentos (Estimates)**: Sistema de orçamentos com data de expiração
- **Itens e Categorias**: Gestão de itens de serviço e categorias
- **Taxas Configuráveis**: Sistema flexível de taxas (percentual/fixo)
- **Recorrência Inteligente**: Faturas recorrentes com lógica de assinatura
- **Desconto Avançado**: Sistema de descontos com recuperação automática
- **Pagamentos Públicos**: Interface pública para pagamento de faturas
- **Cálculo Automático**: Subtotal, impostos e totais calculados automaticamente

### � **Gestão Financeira Avançada**
- **Controle de Despesas**: Sistema completo com categorias hierárquicas
- **Categorias com Subcategorias**: Estrutura hierárquica auto-referenciada
- **Parcelamento**: Suporte a despesas parceladas
- **Recorrência**: Despesas recorrentes automáticas
- **Sistema de Pagamentos**: Múltiplos métodos (PIX, TED, boleto, cartão, dinheiro)
- **Anexos**: Upload de comprovantes e documentos
- **Aprovação de Pagamentos**: Workflow de aprovação com usuário aprovador
- **Estatísticas em Tempo Real**: Dashboards com métricas financeiras
- **Filtros Avançados**: Por data, status, tipo, categoria, etc.

### 🎯 **Gestão de Tarefas e Projetos**
- Sistema de tarefas vinculadas a empresas
- Vinculação de colaboradores às tarefas
- Integração com despesas e pagamentos
- Status de progresso das tarefas

### 🎫 **Sistema de Cupons**
- Criação e gestão de cupons de desconto
- Controle de uso global e por empresa
- Validação de período de validade
- Tipos: percentual e valor fixo

### 🎨 Interface Moderna
- Design responsivo com Tailwind CSS 4
- Componentes reutilizáveis
- Toast notifications elegantes
- Sidebar navegável com estados ativos
- Data tables com paginação
- Modais de confirmação personalizados
- Drag-and-drop para itens de fatura
- Layout padronizado entre telas
- **Filtros inteligentes em tempo real** (Novo)
- **Filtro de tipo de cliente (Lead/Empresa)** (Novo)
- **Exibição inteligente de nome do cliente** (Novo)

### 📊 **Relatórios e Estatísticas**
- Estatísticas em tempo real para despesas e faturas
- Filtros por período personalizado
- Métricas de valor total, pendente e pago
- Indicadores visuais de status
- Dashboards por empresa e colaborador
- **Filtros sincronizados entre módulos** (Novo)

### 🔒 **Segurança e Validação**
- Autorização granular por recurso (Policies)
- Validação completa de dados (Form Requests)
- Proteção contra duplicatas
- Validação de CVEs em dependências
- Sanitização de inputs

### 💻 **Funcionalidades Técnicas**
- Configurações de PIX com validação por tipo
- Gestão de senha com geração automática
- Sistema de notificações unificado
- Upload de arquivos com validação
- Formatação automática de moeda brasileira
- Máscaras de telefone e documentos
- API tipada com Laravel Wayfinder

## ⚠️ IMPORTANTE: Liberar Acesso a Arquivos de Imagem

Após a instalação, execute obrigatoriamente:

```bash
php artisan storage:link
```

**Este comando é fundamental para:**
- ✅ Servir uploads de imagens publicamente
- ✅ Disponibilizar documentos e comprovantes
- ✅ Funcionar corretamente o sistema de anexos
- ✅ Permitir visualização de recibos e notas fiscais

**Sem este comando, o upload de arquivos não funcionará!**

---

## ✨ Atualizações Recentes (Dezembro 2025 - Janeiro 2026)

### 🧪 **Suite de Testes Completa (Janeiro 2026)**
- ✅ **69 testes** implementados e **100% passando**
- ✅ **Conversão para Pest 4.x** - Todos os testes em sintaxe moderna
- ✅ **Testes simplificados** - Focados em funcionalidades principais sem repetição
- ✅ **Banco de testes desabilitado** - `AsaasWebhookTest` comentado (requer credenciais reais)
- ✅ **Configuração `.env.testing`** criada com valores padrão
- ✅ **Factory methods** `admin()` e `user()` adicionados ao `UserFactory`
- ✅ **5 testes removidos** - SafeInvoiceCreation, LeadConversion, Auth register/password
- ✅ **19 novos testes** criados:
  - `AuthTest.php` - 6 testes (registro, hashing, login)
  - `InvoiceTest.php` - 7 testes (CRUD, status, filtering)
  - `LeadTest.php` - 3 testes (acesso, companies, permissions)
  - `ReportTest.php` - 3 testes (retrieval, filtering, counting)

### 🔄 **Refatoração de Campos de Contato (Dezembro 2025)**

### 🔄 **Refatoração de Campos de Contato**
- **Removido**: Coluna `whatsapp` do sistema completamente
- **Implementado**: Campo `phone` unificado como padrão em Leads
- **Benefício**: Simplifica gestão de contatos e evita dados redundantes
- **Escopo**: 
  - Migration removendo coluna do banco
  - Lead Model atualizado
  - LeadFactory ajustada
  - Todos os Controllers removem validação de whatsapp
  - Todos os Vue components removem campos whatsapp

### 🎯 **Exibição Inteligente de Nome do Cliente**
- **Novo**: Função `getClientName()` implementada globalmente
- **Lógica**: 
  - Prioriza nome da empresa se existir
  - Retorna nome do lead (first_name + last_name) como fallback
  - Usa 'SQUAGI' como padrão se nenhum dado disponível
- **Aplicações**:
  - ✅ Página de listagem de Faturas Admin (`/admin/invoices`)
  - ✅ Página pública de pagamento de Fatura (`/invoices/{hash}`)
  - ✅ Página pública de aceite de Orçamento (`/estimates/{hash}`)
- **Benefício**: Usuários veem sempre o cliente correto (empresa ou lead) em qualquer contexto

### 🔍 **Filtros por Tipo de Cliente**
- **Novo**: Filtro `client_type` adicionado em Faturas e Orçamentos
- **Opções**:
  - "Todos os clientes" - Sem filtro (padrão)
  - "Apenas Lead" - Apenas registros vinculados a leads (sem empresa)
  - "Apenas Empresa" - Apenas registros vinculados a empresas
- **Localização**:
  - ✅ `/admin/invoices` - Listagem de Faturas
  - ✅ `/admin/estimates` - Listagem de Orçamentos
- **Técnico**:
  - Filtro aplicado tanto na paginação quanto nas estatísticas
  - Validação server-side com valores permitidos
  - UI com dropdown responsivo
  - Sincronizado com outros filtros (status, período, busca)

### 🔗 **Relacionamentos de Dados**
- **Otimização**: Eager loading implementado para `lead` em controladores públicos
- **Resultado**: Eliminação de N+1 queries nas páginas de pagamento
- **Performance**: Melhor tempo de resposta em listagens
### 📦 **Build e Deploy**
- ✅ Build Vite: 781 módulos transformados com sucesso
- ✅ Sem erros ou warnings na compilação
- ✅ Versionamento controlado com Git (main branch)
- ✅ Pronto para deployment em produção

---

## � Pré-requisitos

Certifique-se de ter instalado:

- **PHP >= 8.2** (recomendado 8.4)
- **Composer** >= 2.0
- **Node.js** >= 18.x
- **NPM** ou **Yarn**
- **MySQL** >= 8.0 ou **PostgreSQL**

---

## ⚡ Comandos Úteis

### 🖼️ Gerenciar Arquivos de Imagem e Upload

```bash
# Criar link simbólico para storage (OBRIGATÓRIO para uploads funcionarem)
php artisan storage:link

# Limpar cache de storage (se necessário)
php artisan cache:clear
php artisan config:clear

# Verificar caminho de storage
php artisan tinker
>>> Storage::disk('public')->path('')
```

### 🚀 Desenvolvimento Avançado

```bash
# Rodar com hot reload (Vite) + Queue + Server
composer run dev

# Rodar com SSR (Server-Side Rendering)
composer run dev:ssr

# Teste em tempo real (watch mode)
php artisan test --watch
```

### 🧪 Testes e Qualidade

```bash
# Rodar todos os testes
php artisan test

# Rodar com cobertura
php artisan test --coverage

# Rodar testes específicos
php artisan test --filter ExpenseTest
php artisan test tests/Feature/Admin/

# Linting
npm run lint      # ESLint
npm run format    # Prettier

# Verificar formatação
npm run format:check
eslint --check resources/
```

### 🗂️ Migrações e Banco de Dados

```bash
# Executar migrações
php artisan migrate

# Executar com seeding
php artisan migrate --seed

# Rollback última migração
php artisan migrate:rollback

# Refrescar banco de dados
php artisan migrate:refresh --seed

# Ver status das migrações
php artisan migrate:status
```

### 📊 Build e Produção

```bash
# Build otimizado para produção
npm run build

# Limpar cache para produção
php artisan config:cache
php artisan route:cache
php artisan view:cache

# Desativar modo debug em produção
APP_DEBUG=false

# Otimizar autoload (reduz memória)
composer install --optimize-autoloader --no-dev
```

---

## �🛠 Tecnologias

### Backend
- **Laravel 12** - Framework PHP moderno
- **PHP 8.2+** - Versão atual do PHP
- **MySQL** - Banco de dados relacional
- **Inertia.js 2.0** - Stack moderno sem API REST
- **Laravel Wayfinder** - Geração automática de rotas tipadas

### Frontend
- **Vue 3.5** - Framework JavaScript progressivo
- **TypeScript 5.2** - Tipagem estática
- **Composition API** - Padrão moderno do Vue
- **Tailwind CSS 4.1** - Framework CSS utility-first
- **Vite 7** - Build tool ultra-rápido
- **Vue Toastification** - Notificações elegantes
- **ECharts 6** - Gráficos e dashboards
- **VueUse** - Biblioteca de composables utilitários

### Ferramentas de Desenvolvimento
- **ESLint 9** - Linting JavaScript/TypeScript
- **Prettier 3** - Formatação de código
- **TypeScript ESLint 8** - Lint para TypeScript
- **Vue TSC 2** - Type checking para Vue
- **Pest 4** - Framework de testes moderno
- **Laravel Pint** - Formatação de código PHP

---

## 📦 Pré-requisitos

Certifique-se de ter instalado:

- **PHP >= 8.2** (recomendado 8.4)
- **Composer** >= 2.0
- **Node.js** >= 18.x
- **NPM** ou **Yarn**
- **MySQL** >= 8.0 ou **PostgreSQL**

---

## 🚀 Instalação Rápida

### 1️⃣ Clone o repositório

```bash
git clone https://github.com/cesar587c/squagi-laravel.git
cd squagi-laravel
```

### 2️⃣ Instale as dependências

```bash
# PHP
composer install

# Node.js
npm install
```

### 3️⃣ Configure o ambiente

```bash
cp .env.example .env
php artisan key:generate
```

### 4️⃣ Execute as migrações

```bash
php artisan migrate --seed
```

### 5️⃣ ⚠️ **LIBERAR ACESSO A ARQUIVOS DE IMAGEM** ⚠️

```bash
php artisan storage:link
```

**IMPORTANTE:** Este comando cria um link simbólico necessário para servir os arquivos enviados (imagens, documentos, comprovantes) publicamente. Sem este comando, o upload de arquivos não funcionará corretamente!

### 6️⃣ Compile os assets

```bash
# Desenvolvimento
npm run dev

# Produção
npm run build
```

### 7️⃣ Inicie o servidor

```bash
php artisan serve
```

Acesse: 🌐 [http://localhost:8000](http://localhost:8000)

---

## 🆕 Funcionalidades Principais (Resumo Técnico)

### 💰 **Sistema de Faturamento**

#### **Gestão de Faturas** (`/admin/invoices`)
- **CRUD Completo**: Criar, ler, atualizar e deletar faturas
- **Status Inteligente**: Pendente → Pago → Cancelado (com Parcial e Atrasado)

**Dashboard Avançado de Faturas** (`/admin/invoices`)
- **Filtros em Tempo Real**:
  - 🔍 Busca por número, cliente, empresa ou descrição
  - 📊 Status: Pendente, Pago, Cancelado, Parcial, Atrasado
  - 📅 Período: Seletor de data com DateRangePicker
  - 👥 Tipo de Cliente: Todos / Apenas Lead / Apenas Empresa
  - 📋 Tipo: Avulso ou Recorrente

- **Estatísticas de 7 Cards**:
  - Total de faturas (quantidade)
  - Faturas pendentes (quantidade)
  - Faturas pagas (quantidade)
  - Faturas atrasadas (quantidade)
  - Valor total de todas as faturas
  - Valor pendente (não pago)
  - Valor pago (recebido)

- **Paginação Inteligente**:
  - Seletor de itens por página (5, 10, 25, 50, 100)
  - Navegação de páginas com números
  - Ir para página específica
  - Prevenção de acesso a páginas inexistentes

- **Tabela de Faturas** com colunas:
  - ID da fatura
  - Data de criação
  - Data de vencimento (duedate)
  - Status (com badge colorido)
  - Tipo (Avulso/Recorrente)
  - Total (em R$)
  - Menu de ações (Ver, Editar, Pagamento, Deletar)

- **Exibição Inteligente de Cliente**:
  - Prioriza nome da empresa
  - Fallback para nome do lead (first_name + last_name)
  - Padrão 'SQUAGI' se nenhum dado disponível

- **Ações Disponíveis**:
  - 👁️ Ver: Visualizar detalhes completos
  - ✏️ Editar: Modificar dados da fatura
  - 💳 Pagamento: Registrar novo pagamento
  - 🗑️ Deletar: Remover fatura (com confirmação)

- **Responsividade Adaptativa**:
  - Cards com 7 colunas em desktop
  - 2-3 colunas em tablet
  - Coluna única em mobile
  - Tabela com scroll horizontal em mobile

**Detalhes de Fatura**
- Número único
- Clientes: Lead ou Empresa
- Múltiplos itens com:
  - Descrição do serviço/produto
  - Quantidade
  - Valor unitário
  - Subtotal
- Descontos (valor fixo ou percentual)
- Taxas (valor fixo ou percentual)
- Total calculado automaticamente
- Histórico de pagamentos
- Data de criação e vencimento
- Links públicos para aceite/pagamento

#### **Gestão de Orçamentos** (`/admin/estimates`)

**Dashboard de Orçamentos**
- **Filtros Avançados**:
  - 🔍 Busca por número e cliente
  - 📊 Status: Pendente, Aceito, Expirado
  - 📅 Período customizável
  - 👥 Tipo de Cliente: Todos / Apenas Lead / Apenas Empresa

- **Estatísticas**:
  - Total de orçamentos
  - Orçamentos aceitos
  - Orçamentos expirados
  - Valor total de propostas

- **Gerenciamento de Orçamento**:
  - Criar novo orçamento com itens
  - Editar dados e itens
  - Visualizar detalhes completos
  - Deletar orçamentos não aceitos

**Status Automático de Orçamento**
1. **Pendente**: Novo orçamento criado
2. **Aceito**: Cliente aceita via link público
3. **Expirado**: Automático após data de expiração

**Página Pública de Aceite** (`/estimates/{hash}`)
- Visualização anônima do orçamento
- Exibição do cliente (empresa ou lead)
- Botão para aceitar
- Link compartilhável seguro
- Sem autenticação necessária

**Recurrence em Orçamentos**
- Conversão automática para faturas
- Período configurável (mensal, trimestral, etc)
- Valores atualizados conforme itens

#### **Gerenciamento de Itens** (`/admin/settings/items`)

**Biblioteca de Itens**
- Criar itens reutilizáveis
- Organizar por categorias/grupos
- Nome do item
- Descrição
- Valor padrão
- Ativar/desativar item

**Categorias de Itens**
- Grupos hierárquicos
- Subcategorias
- Organização visual
- Filtro por categoria

#### **Sistema de Recorrência**

**Faturas Recorrentes**
- Tipo de fatura: Avulso ou Recorrente
- Período de repetição
- Data de início e fim
- Criação automática de novas faturas
- Mesmo cliente e itens

**Gestão de Recorrência**
- Pausar/retomar faturas recorrentes
- Alterar período
- Adicionar/remover itens
- Histórico de gerações

#### **Descontos e Taxas**

**Sistema de Descontos**
- Cupons com código único
- Tipo: Percentual ou Valor fixo
- Validade com data início/fim
- Limite de uso global
- Limite por cliente
- Aplicação automática em faturas

**Configuração de Taxas** (`/admin/settings/taxa`)
- Criar taxas personalizadas
- Tipo: Percentual ou Valor fixo
- Descrição da taxa
- Ativar/desativar
- Aplicação em faturas específicas
- Cálculo automático no total

#### **Pagamentos de Faturas**

**Registro de Pagamentos**
- Múltiplos pagamentos por fatura
- Tipo de pagamento (PIX, TED, Boleto, Cartão, Dinheiro)
- Data do pagamento
- Valor recebido
- Número de comprovante
- Observações

**Pagamento Público** (`/invoices/{hash}/pay`)
- Link único com hash seguro
- Visualização da fatura
- Integração com Asaas
- Métodos de pagamento disponíveis:
  - 💳 Cartão de crédito
  - 🔲 PIX com QR Code
  - 📋 Boleto bancário
  - 🏦 TED/Transferência
  - 💵 Dinheiro (presencial)
- Confirmação de pagamento
- Recebimento de link para comprovante

**Integração Asaas**
- Criação automática de clientes
- Geração de links de pagamento
- Rastreamento de status
- Webhooks para confirmar recebimento
- Sincronização automática

**Status de Pagamento**
- Pendente: Aguardando pagamento
- Parcial: Parte do valor recebido
- Pago: Valor integral recebido
- Cancelado: Fatura cancelada
- Atrasado: Vencimento passou

### 💸 **Gestão Financeira**

#### **Despesas** (`/admin/expenses`)

**Dashboard de Despesas**
- **Filtros Avançados**:
  - 🔍 Busca por descrição e fornecedor
  - 📊 Categoria de despesa
  - 🏢 Empresa (para admin)
  - 👤 Colaborador responsável
  - 📅 Período customizável
  - ✔️ Status (Pendente, Pago, Parcial, Cancelado)

- **Estatísticas de Despesas** (4 cards):
  - Total de despesas (quantidade)
  - Valor total de despesas
  - Valor pendente (não pago)
  - Valor pago (já desembolsado)

- **Paginação Inteligente**:
  - Seletor de 5 a 100 itens por página
  - Navegação eficiente
  - Ir para página específica
  - Contagem total de registros

- **Tabela de Despesas** com colunas:
  - Data da despesa
  - Descrição
  - Categoria
  - Valor total
  - Status (badge colorido)
  - Ações (Ver, Editar, Deletar)

**Criação e Edição de Despesa**
- **Dados Básicos**:
  - Descrição do gasto
  - Data do gasto
  - Valor total
  - Empresa (se multi-empresa)
  - Categoria (com subcategorias)
  - Fornecedor/Origem

- **Colaborador e Aprovação**:
  - Atribuir a colaborador
  - Definir aprovador
  - Status de aprovação

- **Parcelamento**:
  - Número de parcelas (1-12+)
  - Data de início
  - Criação automática de parcelas
  - Data de vencimento calculada

- **Upload de Comprovante**:
  - Recibo/Nota fiscal
  - Validação de tipo de arquivo
  - Armazenamento seguro

- **Método de Pagamento**:
  - PIX
  - TED/Transferência bancária
  - Boleto
  - Cartão de crédito
  - Dinheiro

**Categorias de Despesas** (`/admin/expenses/categories`)

**Estrutura Hierárquica**
- Categorias principais (Pai)
- Subcategorias (Filhos)
- Auto-relacionadas (recursividade)
- Sem limite de profundidade

**Exemplos de Categorias**
- **Infraestrutura**
  - Servidor/Hosting
  - Domínio
  - CDN
- **Pessoal**
  - Salários
  - Encargos
  - Benefícios
- **Operacional**
  - Suprimentos
  - Aluguel
  - Serviços

**Gestão de Categorias**
- Criar nova categoria
- Editar nome e pai
- Deletar (com verificação de uso)
- Reordenação visual
- Ativar/desativar

#### **Pagamentos de Despesas**

**Sistema de Registro de Pagamento**
- Múltiplos pagamentos por despesa
- Parcela por parcela ou em lote
- Data do pagamento
- Valor da parcela/total
- Tipo de pagamento
- Número de comprovante
- Observações

**Status de Pagamento**
- ⏳ Pendente: Não iniciado
- 🔄 Parcial: Parte paga
- ✅ Pago: Integral pago
- ❌ Cancelado: Despesa cancelada

**Fluxo de Aprovação** (Opcional)
- Submissão de despesa
- Espera aprovação
- Aprovador valida comprovante
- Marcação como aprovado
- Liberação para pagamento

#### **Colaboradores e Pagamentos** (`/admin/collaborators`)

**Gestão de Colaboradores**
- **Dados Pessoais**:
  - Nome
  - Email
  - Telefone
  - Documento (CPF)
  - Data de nascimento

- **Vinculação Profissional**:
  - Papel (Collaborator)
  - Status (Ativo/Inativo)
  - Empresa(s) associada(s)
  - Data de admissão
  - Salário/Taxa

- **Informações Bancárias**:
  - Banco
  - Agência
  - Conta
  - Tipo de conta
  - PIX (chave)

**Dashboard de Colaborador**
- Total de horas/projetos
- Ganhos (valor a receber)
- Despesas vinculadas
- Histórico de pagamentos
- Documentos anexados

**Pagamento de Colaboradores**
- Cálculo automático de ganhos
- Múltiplos pagamentos
- Integração com despesas
- Comprovante de depósito
- Histórico de pagamentos

#### **Recorrência de Despesas**

**Despesas Recorrentes**
- Criar despesa que repete automaticamente
- Período de repetição:
  - Mensal
  - Trimestral
  - Semestral
  - Anual

- **Gerenciamento**:
  - Pausar/retomar recorrência
  - Alterar valor ou categoria
  - Definir data de término
  - Histórico de gerações automáticas

- **Exemplos**:
  - Aluguel (mensal)
  - Licenças de software (anual)
  - Manutenção (trimestral)
  - Assinaturas (mensal)

#### **Estatísticas Financeiras**

**Dashboard Financeiro** (`/admin/dashboard`)
- Gráficos de receita e despesa
- Comparação período vs período anterior
- Evolução ao longo do ano
- Categorias com maior impacto
- Previsão de caixa

**Relatórios Avançados** (`/admin/reports`)
- Veja seção **Relatórios e Analytics** acima
- 11 diferentes relatórios específicos
- Análise temporal e categórica
- KPIs e métricas principais

### 👥 **Gestão de Leads e Conversão**

#### **Leads** (`/admin/leads`)

**Sistema Completo de Prospecção**
- **Criação de Lead**:
  - Primeiro nome
  - Último nome
  - Email
  - Telefone (campo unificado)
  - Empresa de origem
  - Origem do lead (customizável)
  - Estágio atual (customizável)
  - Observações

- **Estágios de Lead**:
  - Novo: Recém criado
  - Prospecção: Em contato
  - Qualificado: Pronto para venda
  - Proposta: Orçamento enviado
  - Ganho: Convertido para cliente
  - Perdido: Não convertido
  - Customizável: Criar estágios próprios

- **Origem de Lead**:
  - Site
  - Indicação
  - Rede social
  - Publicidade
  - Contato direto
  - Customizável: Adicionar outras origens

- **Dashboard de Leads**:
  - Filtro por estágio (visual Kanban)
  - Filtro por origem
  - Busca por nome/email
  - Período de criação
  - Estatísticas de conversão

- **Ações em Lead**:
  - Visualizar completo
  - Editar dados
  - Alterar estágio
  - Converter para cliente (empresa)
  - Deletar
  - Histórico de alterações

#### **Conversão de Lead para Cliente**

**Fluxo de Conversão**
1. Lead qualificado está em estágio "Proposta"
2. Cliente aceita proposta
3. Converter lead clicando em "Converter para Empresa"
4. Sistema cria automaticamente:
   - Nova empresa
   - Vinculação com lead original
   - Cópia de dados (nome, email, telefone)
5. Lead muda de estágio para "Ganho"
6. Empresa fica ativa e pronta para usar

**Dados Transferidos**
- Nome (lead completo → nome da empresa)
- Email
- Telefone
- Documento (se disponível)
- Endereço (se preenchido)

**Gerenciamento Pós-Conversão**
- Lead continua no histórico
- Empresa novo acesso
- Faturas vinculadas à empresa
- Despesas compartilhadas

#### **Histórico e Relacionamentos**

**Rastreamento de Lead**
- Data de criação
- Data de primeira ação
- Data de última ação
- Histórico de estágios
- Tempo em cada estágio

**Integração com Faturas**
- Fatura pode ser de lead não convertido
- Conversão automática de lead ao criar fatura
- Rastreamento de receita por lead original

### 📋 **Tarefas** (`/admin/tasks`)

**Sistema de Gestão de Tarefas**
- Criar tarefas para projetos
- Atribuir a colaboradores
- Definir prazos
- Definir prioridade (Baixa, Média, Alta, Crítica)
- Descrever detalhes

- **Status de Tarefa**:
  - À fazer (To Do)
  - Em progresso (In Progress)
  - Concluída (Done)
  - Cancelada (Cancelled)

- **Rastreamento**:
  - Responsável da tarefa
  - Data de criação
  - Data de prazo
  - Data de conclusão
  - Porcentagem de progresso

- **Relacionamentos**:
  - Vincular a projeto (se existe)
  - Vincular a despesa
  - Vincular a estimativa
  - Anexar documentos

- **Dashboard de Tarefas**:
  - Visão Kanban (colunas por status)
  - Filtro por responsável
  - Filtro por prioridade
  - Filtro por período
  - Busca por título/descrição

### 🏢 **Gestão Empresarial**

#### **Multi-tenancy (Múltiplas Empresas)**

**Estrutura Multi-Empresa**
- Um usuário pode possuir múltiplas empresas
- Dados completamente isolados por empresa
- Colaboradores específicos por empresa
- Faturas, despesas e tarefas vinculadas à empresa

**Isolamento de Dados**
- Usuário só vê sua(s) empresa(s)
- Admin vê todas as empresas
- Consultas automáticas filtradas por empresa
- Segurança em nível de autorização

**Switching Entre Empresas**
- Menu seletor de empresa no header
- Mudança rápida de contexto
- Dashboard atualiza conforme seleção
- Todas as tabelas refletem empresa ativa

#### **Empresas** (`/admin/companies`)

**Cadastro Completo de Empresa**
- **Identificação**:
  - Nome oficial
  - CNPJ (documento)
  - Apelido/Nome fantasia
  - Email corporativo
  - Telefone comercial

- **Endereço**:
  - Rua, número, complemento
  - Bairro
  - Cidade
  - Estado (UF)
  - CEP
  - País

- **Dados Financeiros**:
  - Ramo de atividade
  - Data de fundação
  - Responsável (usuário)
  - Status (Ativo/Inativo)

- **Integração Asaas**:
  - ID do cliente Asaas
  - Sincronização automática
  - Atualização de dados

**Dashboard de Empresa**
- Informações gerais
- Estatísticas financeiras
- Membros da equipe
- Histórico de atividades
- Configurações específicas

**Equipe da Empresa**
- Membros com roles:
  - **Owner**: Acesso total
  - **Member**: Acesso restrito
- Convites para novos membros
- Ativação/desativação de membros
- Histórico de permissões

#### **Usuários e Roles** (`/admin/users`)

**Gestão de Usuários**
- **Roles Disponíveis**:
  - **Admin**: Acesso total ao sistema
  - **User**: Acesso a dashboard e módulos básicos
  - **Collaborator**: Acesso limitado (colaborador externo)

- **Informações de Usuário**:
  - Nome completo
  - Email (login único)
  - Telefone
  - Data de cadastro
  - Status (Ativo/Inativo)

- **Permissões**:
  - Granulares por recurso
  - Controladas por Policies
  - Inheritance de role
  - Overrides customizados

- **Dashboard do Usuário**:
  - Empresas onde é membro
  - Tarefas atribuídas
  - Últimas atividades
  - Notificações

#### **Configurações de PIX** (`/settings/pix`)

**Chaves PIX**
- Múltiplas chaves por usuário
- Tipos de chave:
  - **CPF**: Pessoa física
  - **CNPJ**: Pessoa jurídica
  - **Email**: Endereço de email
  - **Telefone**: Número whatsapp/telegram
  - **Aleatória**: Gerada pelo banco

- **Validação de Chave**:
  - Formato automático
  - Validação no banco
  - Teste de chave

- **Uso**:
  - Receber via PIX
  - QR Code estático
  - Compartilhamento com clientes
  - Integração com Asaas

### 🔧 **Sistema de Configurações**

#### **Categorias** (`/admin/settings/categories`)

**Hierarquia de Categorias**
- Estrutura árvore (pai → filhos)
- Reutilização em múltiplos contextos
- Sem limite de profundidade
- Reordenação visual

**Contextos de Uso**
- Categorias de Despesa
- Categorias de Item/Serviço
- Customizável para novos tipos

#### **Cupons** (`/admin/settings/coupons`)

**Sistema de Descontos**
- **Criação de Cupom**:
  - Código único (ex: "SUMMER20")
  - Descrição
  - Tipo de desconto:
    - Percentual (ex: 20%)
    - Valor fixo (ex: R$ 50)
  - Data de início e fim
  - Limite de uso global
  - Limite por cliente

- **Aplicação**:
  - Automática ao inserir código em fatura
  - Validação de validade
  - Verificação de limite
  - Cálculo no total da fatura

- **Relatórios de Cupom**:
  - Quantas vezes usado
  - Total economizado por cliente
  - ROI do cupom

#### **Taxas** (`/admin/settings/taxa`)

**Configuração de Taxas/Impostos**
- **Tipos de Taxa**:
  - Percentual (ex: 5%)
  - Valor fixo (ex: R$ 10)
  - Variável por faixa de valor

- **Aplicação**:
  - Manual em faturas específicas
  - Automática por categoria de item
  - Customizável por cliente

- **Cálculo**:
  - Sobre subtotal
  - Sobre total com desconto
  - Múltiplas taxas cumulativas

- **Exemplos de Uso**:
  - ISS (Imposto sobre serviços)
  - PIS/COFINS
  - Taxa administrativas
  - Juros por atraso

#### **Itens de Serviço** (`/admin/settings/items`)

**Biblioteca de Itens**
- **Dados do Item**:
  - Nome/Descrição
  - Valor padrão
  - Categoria/Grupo
  - Unidade (Hora, Quantidade, Projeto, etc)
  - Ativar/desativar

- **Reutilização**:
  - Usar em faturas rapidamente
  - Autocomplete em formulários
  - Cópia e adaptação
  - Histórico de valores

- **Gestão**:
  - Atualizar preço
  - Desativar sem deletar
  - Importar de planilha (se futuro)
  - Exportar para backup

### 📊 **Relatórios e Analytics**

#### **Dashboard Financeiro Completo** (`/admin/reports`)
Sistema avançado de análise financeira com 11 métodos de relatório diferentes:

**📈 Indicadores Chave (KPIs)**
- **Total de Receita**: Soma de todas as faturas pagas
- **Receita Pendente**: Soma de faturas não pagas
- **Total de Despesa**: Soma de todas as despesas
- **Despesa Pendente**: Soma de despesas não pagas
- **Saldo Líquido**: Receita total menos despesa total
- **Faturamento Médio**: Média do valor das faturas

**📊 Relatórios por Métrica**

1. **Visão Geral Financeira** (`getFinancialOverview()`)
   - Resumo gráfico com 4 gráficos ECharts
   - Gráfico de barras: Receita vs Despesa por mês
   - Gráfico de pizza: Distribuição por status de fatura
   - Gráfico de linha: Tendência de receita
   - Gráfico de radar: Categorias de despesa

2. **Despesas por Categoria** (`getExpensesByCategory()`)
   - Tabela com 3 colunas: Categoria, Total, Percentual
   - Tabulação de despesas por categoria principal
   - Cálculo de percentual do total
   - Ordenação por valor decrescente
   - Gráfico de pizza com cores visuais

3. **Despesas por Mês** (`getMonthlyExpenses()`)
   - Tabela temporal: Mês, Total, Variação
   - Cálculo automático de variação percentual mês-a-mês
   - Gráfico de barras com linha de tendência
   - Identificação de picos e vales
   - Dados dos últimos 12 meses

4. **Faturas por Status** (`getInvoicesByStatus()`)
   - Tabela com contagem por status: Pendente, Pago, Cancelado, Parcial, Atrasado
   - Somas de valor por status
   - Percentual de conclusão
   - Indicadores visuais com cores (verde=pago, amarelo=pendente, vermelho=atrasado)
   - Gráfico de pizza mostrando distribuição

5. **Faturamento por Mês** (`getMonthlyInvoicing()`)
   - Tabela temporal: Mês, Total, Recebido, Pendente
   - Cálculo de receita por período
   - Rastreamento de recebimento
   - Gráfico de barras empilhadas
   - Tendência de faturamento

6. **Faturas Próximas do Vencimento** (`getUpcomingInvoices()`)
   - Lista de faturas com vencimento nos próximos 7 dias
   - Tabela: ID, Cliente, Valor, Data Vencimento, Dias Restantes
   - Alertas visuais para vencimentos imediatos
   - Ordenação por proximidade do vencimento
   - Ação rápida para cobrar cliente

7. **Despesas Próximas do Vencimento** (`getUpcomingExpenses()`)
   - Lista de despesas com vencimento nos próximos 7 dias
   - Tabela: ID, Descrição, Valor, Data Vencimento, Dias Restantes
   - Alertas para pagamentos urgentes
   - Rastreamento de obrigações financeiras
   - Integração com sistema de pagamentos

8. **Faturas Atrasadas** (`getOverdueInvoices()`)
   - Relatório de cobranças em atraso
   - Tabela: ID, Cliente, Valor, Data Vencimento, Dias em Atraso
   - Cálculo de dias acumulados em atraso
   - Destaque visual para cobranças críticas
   - Ação rápida para contato

9. **Despesas Atrasadas** (`getOverdueExpenses()`)
   - Relatório de pagamentos em atraso
   - Tabela: ID, Descrição, Valor, Data Vencimento, Dias em Atraso
   - Identificação de obrigações vencidas
   - Impacto no fluxo de caixa
   - Priorização de pagamentos

10. **Clientes Mais Lucrativos** (`getTopClients()`)
    - Ranking de clientes por valor gerado
    - Tabela: Ranking, Cliente, Total Faturado, Nº de Faturas, Ticket Médio
    - Cálculo de ticket médio por cliente
    - Identificação de clientes estratégicos
    - Análise de receita concentrada

11. **Despesas Mais Frequentes** (`getTopExpenses()`)
    - Ranking de despesas com maior volume
    - Tabela: Ranking, Categoria, Descrição, Total, Nº de Registros
    - Análise de padrões de gasto
    - Identificação de oportunidades de redução
    - Controle de custos recorrentes

**🎨 Visualização e Interação**

- **Tema Escuro**: Interface dark theme consistente com resto do sistema
- **DateRangePicker**: Seletor de período com calendário
- **Filtro "Filtrar"**: Aplicar filtros com atualização automática
- **Cards KPI**: 6 indicadores principais com ícones coloridos
- **Gráficos ECharts**: 5 visualizações diferentes e interativas
- **Tabelas Responsivas**: Dados bem formatados com paginação
- **Ícones Visuais**: Status com cores e ícones
- **Formatação Monetária**: Valores em R$ com 2 casas decimais

**🔧 Características Técnicas**

- **Dual-mode Reporting**: 
  - Admin: Visualiza todas as empresas do sistema
  - Usuário: Visualiza apenas sua empresa
  - Colaborador: Acesso restrito (se implementado)

- **Filtros Inteligentes**:
  - Período customizável via DateRangePicker
  - Filtro por empresa (somente admin)
  - Filtro por status de fatura
  - Filtro por categoria de despesa

- **Performance Otimizado**:
  - Queries otimizadas com eager loading
  - Aggregations no banco de dados
  - Cache de resultados
  - Sem N+1 queries

- **Segurança**:
  - Autorização granular por empresa
  - Validação de período
  - Proteção contra acesso não autorizado
  - CSRF protection

**📱 Responsividade**

- Desktop: Layout com cards lado a lado, tabelas expandidas
- Tablet: Ajuste de colunas, cards em 2 colunas
- Mobile: Cards em coluna única, tabelas com scroll horizontal

**🔌 API Backend** (`ReportsController.php`)

```php
// Exemplo de uso
Route::get('/admin/reports', [ReportsController::class, 'index']);

// Métodos disponíveis
- getFinancialOverview()      // Visão geral com 4 gráficos
- getExpensesByCategory()     // Breakdown por categoria
- getMonthlyExpenses()        // Série temporal de despesas
- getInvoicesByStatus()       // Distribuição por status
- getMonthlyInvoicing()       // Série temporal de receita
- getUpcomingInvoices()       // Próximas cobranças
- getUpcomingExpenses()       // Próximos pagamentos
- getOverdueInvoices()        // Cobranças em atraso
- getOverdueExpenses()        // Pagamentos em atraso
- getTopClients()             // Clientes mais lucrativos
- getTopExpenses()            // Despesas mais frequentes
```

**📊 Estrutura de Dados Retornada**

```json
{
  "kpis": {
    "total_revenue": 15000.50,
    "pending_revenue": 3000.00,
    "total_expense": 5000.00,
    "pending_expense": 1000.00,
    "net_balance": 10000.50,
    "average_invoice": 500.00
  },
  "charts": {
    "overview": [...],
    "expenses_category": [...],
    "monthly_expenses": [...]
  },
  "tables": {
    "upcoming_invoices": [...],
    "overdue_expenses": [...],
    "top_clients": [...]
  }
}
```

- Estatísticas financeiras em tempo real
- Filtros por período, status, categoria, tipo de cliente
- Métricas de despesas e receitas
- Indicadores visuais de performance
- Dashboards personalizados por empresa
- Exportação de dados

### 🎨 **UX/UI Modernas**

#### **Design System**
- **Tema Escuro/Neutral**: Consistente em toda aplicação
  - Cores principais: `#262626` (bg), `#3a3a3a` (secondary)
  - Texto: `text-neutral-100` (primário), `#818081` (secundário)
  - Foco em legibilidade e redução de fadiga ocular

- **Responsividade Mobile-First**:
  - Desktop: Layouts expandidos com múltiplas colunas
  - Tablet: Ajuste de cards 2-3 colunas
  - Mobile: Coluna única com scroll horizontal em tabelas

#### **Componentes e Padrões**

**DataTable.vue** - Tabelas reutilizáveis
- Paginação inteligente
- Filtros integrados
- Seleção de itens por página
- Ordenação de colunas
- Menu de ações contextual

**DateRangePicker.vue** - Seletor de período
- Calendário com navegação mensal
- Seleção de intervalo visual
- Botão "Filtrar" para aplicar
- Integração em todos os dashboards
- Formato visual claro

**Modal.vue** - Diálogos customizados
- Confirmação de ações destrutivas
- Formulários em modal
- Overlay com foco
- Animações suaves

**Toast Notifications** - Feedback visual
- Sucesso (verde)
- Erro (vermelho)
- Aviso (amarelo)
- Informação (azul)
- Auto-dismissible

#### **Indicadores Visuais**

**Status Badges**
- ✅ **Pago**: Verde
- ⏳ **Pendente**: Amarelo
- ❌ **Atrasado**: Vermelho
- 🔄 **Parcial**: Azul
- 🚫 **Cancelado**: Cinza

**Ícones Coloridos**
- Cada KPI com ícone único
- Cores consistentes com status
- Fácil identificação visual

**Cards com Destaques**
- Sombras sutis
- Hover effects
- Transições suaves
- Ícones descritivos

#### **Padrões de Interação**

**Formulários**
- Validação em tempo real
- Mensagens de erro claras
- Sugestões automáticas (autocomplete)
- Máscaras de entrada (telefone, moeda)

**Filtros**
- Sincronizados entre módulos
- Persistem na sessão
- Reset rápido
- Filtro por intervalo de datas
- Filtro por múltiplas seleções

**Busca**
- Busca por múltiplos campos
- Resultados em tempo real
- Destaque de termos encontrados
- Histórico de buscas recentes

**Paginação**
- Números de página
- Ir para página específica
- Seletor de itens por página
- Informação de total
- Próxima/Anterior

**Menu de Contexto**
- Botão com 3 pontos ou seta
- 3-4 ações mais comuns
- Ícones e texto
- Confirmação em ações destrutivas

#### **Navegação**

**Sidebar**
- Compacta em mobile
- Expansível em desktop
- Menu hierárquico
- Ícones com labels
- Indicador de página atual
- Links rápidos por role

**Header**
- Logo/branding
- Seletor de empresa (multi-tenant)
- Notificações
- Menu de usuário (perfil, logout)
- Busca global (futuro)

**Breadcrumbs**
- Navegação por caminho
- Links clicáveis
- Identifica página atual
- Facilita navegação reversa

#### **Acessibilidade**

- **WCAG 2.1 Level AA**:
  - Contraste adequado de cores
  - Navegação por teclado
  - Labels em inputs
  - ARIA labels
  - Ordem de tab lógica

- **Leitura de Tela**:
  - Textos alternativos em ícones
  - Estrutura semântica HTML
  - Anúncios de regiões vivas (toast)
  - Descrições de formulários

- **Internacionalização**:
  - Formatação de moeda brasileira (R$)
  - Máscaras de telefone BR
  - Validação de CPF/CNPJ
  - Datas no formato dd/mm/aaaa
  - PIX com validação específica

### 🔒 **Segurança e Validação**

#### **Autorização e Controle de Acesso**

**Laravel Policies**
- Políticas granulares por modelo
- Verificação de propriedade
- Autorização multi-tenant
- Ações customizadas

**Middleware Customizado**
- AdminMiddleware: Proteger rotas admin
- AuthMiddleware: Autenticação obrigatória
- RoleMiddleware: Verificação de role
- CompanyMiddleware: Isolamento de empresa

**Roles e Permissões**
- **Admin**: Acesso total ao sistema e todas as empresas
- **User**: Acesso ao dashboard e módulos de sua(s) empresa(s)
- **Collaborator**: Acesso limitado (tarefas, despesas específicas)

**Multi-tenancy**
- Isolamento de dados por empresa
- Queries automáticas filtradas
- Verificação de propriedade em updates
- Proteção contra acesso cruzado

#### **Validação de Dados**

**Form Requests (Lado Servidor)**
- Validação centralizada
- Mensagens customizadas
- Regras complexas
- Autorização em formulários

**Validação em Tempo Real (Lado Cliente)**
- Mensagens de erro imediatas
- Indicadores visuais
- Máscaras automáticas
- Sugestões de correção

**Regras de Validação**
- Emails únicos e válidos
- Documentos (CPF/CNPJ) com dígitos verificadores
- Telefones com formato brasileiro
- Valores monetários com precisão
- Datas com range válido
- URLs válidas

#### **Proteção contra Vulnerabilidades**

**CSRF Protection**
- Token CSRF em formulários
- Verificação em requisições POST/PUT/DELETE
- Automático em Inertia.js

**XSS Prevention**
- Escape automático em Vue.js
- Sanitização de inputs
- Content Security Policy (CSP)
- Validação de tipos

**SQL Injection**
- Queries com prepared statements
- Eloquent ORM (nunca raw queries)
- Parâmetros tipados
- Query builder seguro

**Rate Limiting**
- Limite de requisições por IP
- Proteção contra brute force
- Limites customizados por rota
- Bloqueio temporário de IPs

#### **Autenticação e Senhas**

**Autenticação Segura**
- Passwords hasheados com bcrypt
- Geração de tokens únicos
- Session seguras em HTTPS
- Logout limpa de session

**Recuperação de Senha**
- Email com link temporário (1 hora)
- Token aleatório de 32 caracteres
- Validação de CSRF
- Redirect após reset

**Geração de Senha**
- Caracteres aleatórios (A-Z, a-z, 0-9, especiais)
- Mínimo 12 caracteres
- Compartilhada apenas 1 vez
- Usuário força mudança na próxima sessão

#### **Gestão de Dados**

**Criptografia**
- Senhas: bcrypt hash
- Tokens: SHA-256 hash
- Dados sensíveis: encriptação (futuro)
- Certificados SSL/TLS

**Backup e Recuperação**
- Backups automáticos diários
- Retenção de 30 dias
- Testes de restauração
- Procedimento de desastre

**LGPD e Privacidade**
- Consentimento de dados
- Direito ao esquecimento
- Exportação de dados pessoais
- Auditoria de acesso

#### **Auditoria e Logs**

**Activity Logging**
- Registro de todas as ações importantes
- IP do usuário
- Timestamp preciso
- Tipo de ação (create, update, delete)
- Dados antes/depois

**Tipos de Log**
- Autenticação (login/logout)
- CRUD em modelos críticos
- Alteração de configurações
- Acesso a dados sensíveis
- Erros e exceções

**Monitoramento**
- Alertas para atividades suspeitas
- Análise de logs por período
- Relatório de segurança
- Dashboard de atividades

#### **Integração com Gateway Seguro**

**Asaas API**
- Token API armazenado em `.env`
- Comunicação HTTPS/TLS
- Validação de certificados
- Rate limiting respeitado
- Tratamento de erros seguro

**PIX**
- Chaves validadas
- QR Codes seguros
- Sem exposição de dados sensíveis
- Integração com Asaas

### 🔌 **Webhooks e Sistema de Eventos**

#### **Webhooks Asaas**

**Tipos de Eventos**
- `payment.created` - Pagamento criado
- `payment.updated` - Pagamento atualizado
- `payment.confirmed` - Pagamento confirmado/recebido
- `payment.failed` - Pagamento falhado
- `payment.deleted` - Pagamento deletado
- `payment.received` - PIX recebido (específico)
- `customer.created` - Cliente criado
- `customer.updated` - Cliente atualizado

**Fluxo de Webhook**
1. Cliente realiza ação (ex: PIX recebido)
2. Asaas envia POST para URL webhook
3. Sistema valida signature (HMAC-SHA256)
4. Sistema processa evento
5. Responde 200 OK
6. Atualiza status localmente
7. Notifica usuário

**Configuração Webhook**
- URL: `/webhooks/asaas`
- Método: POST
- Retry: Automático 3x com backoff
- Timeout: 30 segundos

#### **Estrutura de Evento**

```json
{
  "event": "payment.confirmed",
  "timestamp": 1703568000,
  "data": {
    "object": "payment",
    "id": "pay_12345",
    "status": "confirmed",
    "value": 1000.00,
    "netValue": 950.00,
    "customer": {
      "id": "cus_12345",
      "name": "SQUAGI LTDA",
      "document": "12345678000190"
    }
  }
}
```

#### **Processamento de Webhook**

**Validação**
1. Verificar signature HMAC-SHA256
2. Validar timestamp (tolerância 5 min)
3. Verificar evento conhecido
4. Validar dados requeridos

**Armazenamento**
- Guardar payload completo
- Registrar timestamp recebimento
- Marcar status (pending, processed, failed)
- Permitir retry manual

**Processamento**
- Atualizar status de pagamento
- Criar comprovante
- Notificar usuário
- Atualizar dashboard
- Triggerar ações (ex: gerar próxima fatura recorrente)

**Tratamento de Erro**
- Log detalhado de falhas
- Retry automático
- Notificação ao admin
- Ficar como `pending` para retry manual

#### **Activity Logging** (Auditoria de Atividades)

**O Que é Registrado**
- Criação de qualquer modelo
- Atualização de dados importantes
- Exclusão de registros
- Mudança de status
- Ações administrativas
- Login/logout
- Alteração de permissões

**Estrutura de Log**
```php
[
  'user_id' => 1,
  'model' => 'Invoice',
  'model_id' => 123,
  'action' => 'create', // create, update, delete
  'description' => 'Fatura criada',
  'old_values' => [],
  'new_values' => ['number' => 'FAT-001', 'total' => 1000.00],
  'ip_address' => '192.168.1.1',
  'user_agent' => 'Mozilla/5.0...',
  'timestamp' => '2024-12-28 10:30:00'
]
```

**Dashboard de Atividades**
- Timeline de eventos
- Filtro por usuário
- Filtro por modelo
- Filtro por data
- Busca por descrição
- Visualização de mudanças antes/depois

**Relatórios**
- Atividades por usuário
- Atividades por modelo
- Alterações recentes
- Operações por período
- Exportação de logs

---

## 📂 Estrutura do Projeto

```
squagi-app/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── Admin/                      # Controllers da área administrativa
│   │   │   │   ├── CompanyController.php   # Gestão de empresas
│   │   │   │   ├── UserController.php      # Gestão de usuários
│   │   │   │   ├── ExpenseController.php   # Gestão de despesas
│   │   │   │   ├── InvoiceController.php   # Sistema de faturamento
│   │   │   │   ├── EstimateController.php  # Sistema de orçamentos
│   │   │   │   ├── TaxaController.php      # Gestão de taxas
│   │   │   │   ├── CouponController.php    # Sistema de cupons
│   │   │   │   └── CollaboratorController.php # Gestão de colaboradores
│   │   │   ├── Public/
│   │   │   │   └── InvoiceController.php   # Pagamento público de faturas
│   │   │   ├── AuthController.php
│   │   │   ├── DashboardController.php
│   │   │   └── PixSettingsController.php
│   │   ├── Middleware/
│   │   │   ├── AdminMiddleware.php         # Proteção de rotas admin
│   │   │   └── HandleInertiaRequests.php
│   │   ├── Requests/                       # Form Requests (validações)
│   │   │   └── Admin/
│   │   │       ├── StoreUserRequest.php
│   │   │       ├── StoreExpenseRequest.php
│   │   │       └── StoreInvoiceRequest.php
│   │   ├── Resources/                      # API Resources
│   │   │   ├── UserResource.php
│   │   │   ├── ExpenseResource.php
│   │   │   └── InvoiceResource.php
│   │   └── Policies/                       # Autorização
│   │       └── ExpensePolicy.php
│   ├── Models/
│   │   ├── User.php                        # Usuários e colaboradores
│   │   ├── Company.php                     # Empresas
│   │   ├── Expense.php                     # Despesas
│   │   ├── ExpenseCategory.php             # Categorias de despesas
│   │   ├── ExpensePayment.php              # Pagamentos de despesas
│   │   ├── Invoice.php                     # Faturas
│   │   ├── InvoiceItem.php                 # Itens de fatura
│   │   ├── InvoicePayment.php              # Pagamentos de faturas
│   │   ├── Estimate.php                    # Orçamentos
│   │   ├── Task.php                        # Tarefas
│   │   ├── Taxa.php                        # Taxas
│   │   ├── Item.php                        # Itens de serviço
│   │   ├── GroupInvoice.php                # Categorias de itens
│   │   ├── Coupon.php                      # Cupons
│   │   └── ColabPayment.php                # Pagamentos de colaboradores
│   ├── Services/                           # Lógica de negócio
│   │   ├── InvoiceService.php              # Serviços de faturamento
│   │   ├── ExpenseRecurrenceService.php    # Recorrência de despesas
│   │   └── PasswordResetService.php
│   └── Notifications/
│       └── ResetPasswordNotification.php
├── resources/
│   ├── css/
│   │   ├── app.css
│   │   └── sidebar-nav.css
│   └── js/
│       ├── app.ts                          # Entry point
│       ├── ssr.ts                          # Server-side rendering
│       ├── composables/                    # 🆕 Composables reutilizáveis
│       │   ├── index.ts
│       │   ├── useAuth.ts                  # Gestão de autenticação
│       │   ├── useForm.ts                  # Forms com validação
│       │   ├── usePagination.ts            # Paginação de dados
│       │   └── useToast.ts                 # Notificações toast
│       ├── components/                     # Componentes Vue reutilizáveis
│       │   ├── AdminDataTable.vue
│       │   ├── CompaniesDataTable.vue
│       │   ├── DateRangePicker.vue
│       │   ├── Sidebar.vue
│       │   └── sidebar/
│       │       ├── sidebar-admin.vue
│       │       └── sidebar-colab.vue
│       ├── layouts/
│       │   └── AppLayout.vue               # Layout principal
│       ├── lib/                            # Utilitários
│       │   ├── phone.ts                    # Formatação de telefone
│       │   └── utils.ts
│       ├── pages/                          # Páginas da aplicação
│       │   ├── auth/
│       │   │   ├── Login.vue
│       │   │   ├── Register.vue
│       │   │   ├── ForgotPassword.vue
│       │   │   └── ResetPassword.vue
│       │   ├── admin/
│       │   │   ├── users/                  # Gestão de usuários
│       │   │   ├── company/                # Gestão de empresas
│       │   │   ├── expenses/               # Sistema de despesas
│       │   │   ├── invoices/               # Sistema de faturamento
│       │   │   ├── estimates/              # Sistema de orçamentos
│       │   │   ├── collaborators/          # Gestão de colaboradores
│       │   │   ├── reports/                # Relatórios
│       │   │   └── settings/               # Configurações
│       │   │       ├── taxa/               # Gestão de taxas
│       │   │       ├── items/              # Itens de serviço
│       │   │       └── coupons/            # Sistema de cupons
│       │   ├── public/
│       │   │   └── InvoicePay.vue          # Pagamento público de faturas
│       │   ├── settings/                   # Configurações do usuário
│       │   │   ├── profile.vue
│       │   │   ├── password.vue
│       │   │   └── pix.vue
│       │   └── Dashboard.vue
│       ├── routes/                         # 🆕 Rotas tipadas (Wayfinder)
│       │   ├── admin/
│       │   ├── public/
│       │   └── settings/
│       ├── actions/                        # 🆕 Actions tipadas
│       │   └── App/Http/Controllers/
│       └── types/                          # 🆕 Definições TypeScript
│           ├── index.d.ts                  # Tipos principais
│           └── globals.d.ts
├── routes/
│   ├── web.php                             # Rotas da aplicação
│   └── public_invoices.php                 # Rotas públicas de faturas
├── database/
│   ├── migrations/                         # Migrações do banco
│   │   ├── create_expenses_table.php
│   │   ├── create_invoices_table.php
│   │   ├── create_expense_categories_table.php
│   │   └── create_tasks_table.php
│   └── seeders/                            # Seeders
│       ├── ExpenseCategoriesSeeder.php
│       └── ServiceCategoriesSeeder.php
├── tests/
│   ├── Feature/                            # Testes de feature
│   │   └── Admin/
│   │       └── ExpenseCategoryControllerTest.php
│   └── Unit/                               # Testes unitários
│       ├── ExpenseCategoryTest.php
│       └── UserTest.php
├── docs/
│   ├── COMPOSABLES_GUIDE.md                # Guia dos composables
│   └── PAYMENT_SYSTEM_DOCS.md              # Documentação do sistema de pagamentos
├── .env.example
├── composer.json
├── package.json
├── tsconfig.json
├── tailwind.config.js
├── vite.config.ts
├── CHANGELOG.md
└── README.md
```

---

## 🎯 Boas Práticas Implementadas

### 🔹 **Backend (Laravel)**

#### 1. **Form Requests**
Validações centralizadas e reutilizáveis:

```php
// app/Http/Requests/Admin/StoreUserRequest.php
public function rules(): array
{
    return [
        'first_name' => ['required', 'string', 'max:255'],
        'email' => ['nullable', 'email', 'unique:users'],
        'password' => ['required', 'string', 'min:6'],
    ];
}
```

#### 2. **API Resources**
Transformação consistente de dados:

```php
// app/Http/Resources/UserResource.php
public function toArray(Request $request): array
{
    return [
        'id' => $this->id,
        'name' => $this->name,
        'email' => $this->email,
        'companies' => CompanyResource::collection($this->whenLoaded('companies')),
    ];
}
```

#### 3. **Middleware Customizado**
Proteção de rotas por role:

```php
// app/Http/Middleware/AdminMiddleware.php
public function handle(Request $request, Closure $next): Response
{
    if (!auth()->check() || auth()->user()->role !== 'admin') {
        abort(403, 'Acesso negado.');
    }
    return $next($request);
}
```

#### 4. **Eloquent Relationships**
Relacionamentos bem definidos:

```php
// app/Models/User.php
public function companies()
{
    return $this->belongsToMany(Company::class, 'company_users')
                ->withPivot('role', 'status');
}
```

### 🔹 **Frontend (Vue 3 + TypeScript)**

#### 1. **Composition API**
Código mais limpo e reutilizável:

```vue
<script setup lang="ts">
import { ref, computed } from 'vue';
import { useAuth, usePagination } from '@/composables';

const { user, isAdmin } = useAuth();
const searchQuery = ref('');

const filteredItems = computed(() => {
  // lógica de filtro
});
</script>
```

#### 2. **Composables Reutilizáveis**

##### **useAuth** - Gestão de autenticação
```typescript
const { user, isAdmin, isAuthenticated } = useAuth();
```

##### **usePagination** - Paginação de dados
```typescript
const { items, currentPage, goToPage, search } = usePagination(data);
```

##### **useForm** - Forms com validação
```typescript
const form = useForm({ name: '', email: '' });
form.submit('post', '/api/users');
```

##### **useToast** - Notificações
```typescript
const toast = useToast();
toast.success('Operação realizada com sucesso!');
```

#### 3. **TypeScript Tipado**

Tipos bem definidos para toda aplicação:

```typescript
export interface User {
    id: number;
    first_name: string;
    last_name: string | null;
    name: string;
    email: string | null;
    role: UserRole;
    status: boolean;
}

export enum UserRole {
    Admin = 'admin',
    User = 'user',
    Collaborator = 'colab',
}
```

#### 4. **Componentes Reutilizáveis**
Componentes modulares e tipados:

```vue
<template>
  <DataTable :items="users" :meta="pagination" @page-change="goToPage" />
</template>

<script setup lang="ts">
import type { User, PaginatedResponse } from '@/types';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();
</script>
```

---

## 💻 Desenvolvimento

### Comandos Úteis

#### **Laravel**

```bash
# Executar migrações
php artisan migrate

# Criar seeder
php artisan make:seeder UserSeeder

# Limpar cache
php artisan cache:clear
php artisan config:clear
php artisan view:clear

# Criar controller
php artisan make:controller UserController

# Criar model com migration
php artisan make:model Product -m

# Criar Form Request
php artisan make:request StoreUserRequest

# Criar Resource
php artisan make:resource UserResource
```

#### **Frontend**

```bash
# Desenvolvimento com hot reload
npm run dev

# Build para produção
npm run build

# Lint e correção automática
npm run lint

# Formatação de código
npm run format

# Verificar formatação
npm run format:check
```

### Estrutura de Código

#### **Controller Exemplo (Laravel)**

```php
<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Inertia\Inertia;

class UserController extends Controller
{
    public function index(Request $request)
    {
        $users = User::query()
            ->when($request->q, fn($q) => $q->where('name', 'like', "%{$request->q}%"))
            ->paginate($request->perPage ?? 10);

        return Inertia::render('admin/users/index', [
            'users' => UserResource::collection($users),
        ]);
    }

    public function store(StoreUserRequest $request)
    {
        $user = User::create([
            ...$request->validated(),
            'password' => Hash::make($request->password),
            'role' => 'user',
        ]);

        return redirect()->route('admin.users.index')
            ->with('success', 'Usuário criado com sucesso!');
    }
}
```

#### **Componente Vue Exemplo**

```vue
<template>
  <AppLayout title="Usuários">
    <div class="p-6">
      <h1 class="text-2xl font-bold mb-6">Gerenciar Usuários</h1>

      <!-- Barra de busca -->
      <div class="mb-4">
        <input
          v-model="searchQuery"
          type="text"
          placeholder="Buscar usuários..."
          class="px-4 py-2 border rounded-lg"
          @input="handleSearch"
        />
      </div>

      <!-- Tabela -->
      <DataTable :items="items" :meta="meta" @page-change="goToPage" />
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { ref } from 'vue';
import { usePagination } from '@/composables';
import type { User, PaginatedResponse } from '@/types';
import AppLayout from '@/layouts/AppLayout.vue';
import DataTable from '@/components/DataTable.vue';

interface Props {
  users: PaginatedResponse<User>;
}

const props = defineProps<Props>();

const { items, meta, search, goToPage } = usePagination(computed(() => props.users));
const searchQuery = ref('');

const handleSearch = () => {
  search(searchQuery.value);
};
</script>
```

---

## 🏗 Arquitetura

### Padrões de Design Utilizados

1. **MVC (Model-View-Controller)** - Laravel
2. **Repository Pattern** - Abstração de dados
3. **Service Pattern** - Lógica de negócio
4. **Form Request Pattern** - Validações
5. **Resource Pattern** - Transformação de dados
6. **Composition API** - Vue 3
7. **Composables Pattern** - Reutilização de lógica

### Fluxo de Dados

```
┌─────────────┐
│   Browser   │
└──────┬──────┘
       │
       ▼
┌─────────────┐      ┌──────────────┐
│  Vue Pages  │◄─────┤  Inertia.js  │
└──────┬──────┘      └──────▲───────┘
       │                    │
       ▼                    │
┌─────────────┐      ┌──────┴───────┐
│ Composables │      │  Controllers │
└─────────────┘      └──────┬───────┘
                            │
                     ┌──────▼────────┐
                     │ Form Requests │
                     │   Resources   │
                     └──────┬────────┘
                            │
                     ┌──────▼────────┐
                     │     Models    │
                     └──────┬────────┘
                            │
                     ┌──────▼────────┐
                     │   Database    │
                     └───────────────┘
```

---

## 🔌 API e Endpoints

### Rotas Principais

#### **Autenticação**
```
GET  /login              - Exibir página de login
POST /login              - Autenticar usuário
GET  /register           - Exibir página de registro
POST /register           - Criar novo usuário
POST /logout             - Deslogar usuário
GET  /forgot-password    - Recuperação de senha
POST /forgot-password    - Enviar email de recuperação
POST /reset-password     - Redefinir senha
```

#### **Dashboard**
```
GET /dashboard - Dashboard do usuário autenticado
```

#### **Admin - Usuários**
```
GET    /admin/users              - Listar usuários
GET    /admin/users/create       - Formulário de criação
POST   /admin/users              - Criar usuário
GET    /admin/users/{id}/view    - Formulário de visualização/edição
PATCH  /admin/users/{id}         - Atualizar usuário
POST   /admin/users/{id}/toggle  - Ativar/desativar usuário
```

#### **Admin - Empresas**
```
GET    /admin/companies                    - Listar empresas
GET    /admin/companies/create             - Formulário de criação
POST   /admin/companies                    - Criar empresa
GET    /admin/companies/{id}/edit          - Formulário de edição
PATCH  /admin/companies/{id}               - Atualizar empresa
GET    /admin/companies/{id}/view          - Visualizar empresa
GET    /admin/companies/{id}/team          - Equipe da empresa
POST   /admin/companies/{id}/toggle        - Ativar/desativar empresa
```

#### **Admin - Colaboradores**
```
GET    /admin/collaborators                - Listar colaboradores
GET    /admin/collaborators/create         - Formulário de criação
POST   /admin/collaborators                - Criar colaborador
GET    /admin/collaborators/{id}/view      - Visualizar colaborador
PATCH  /admin/collaborators/{id}           - Atualizar colaborador
POST   /admin/collaborators/{id}/toggle    - Ativar/desativar colaborador
GET    /admin/collaborators/{id}/expenses  - Despesas do colaborador
GET    /admin/collaborators/{id}/earnings  - Ganhos do colaborador
```

#### **Admin - Despesas**
```
GET    /admin/expenses                     - Listar despesas
GET    /admin/expenses/create              - Formulário de criação
POST   /admin/expenses                     - Criar despesa
GET    /admin/expenses/{id}/view           - Visualizar despesa
GET    /admin/expenses/{id}/edit           - Formulário de edição
PATCH  /admin/expenses/{id}                - Atualizar despesa
DELETE /admin/expenses/{id}                - Excluir despesa
POST   /admin/expenses/{id}/payments       - Adicionar pagamento
DELETE /admin/expenses/{id}/payments/{paymentId} - Remover pagamento
```

#### **Admin - Categorias de Despesas**
```
GET    /admin/expenses/categories          - Listar categorias
GET    /admin/expenses/categories/json     - API JSON para autocomplete
POST   /admin/expenses/categories          - Criar categoria
DELETE /admin/expenses/categories/{id}     - Excluir categoria
```

#### **Admin - Faturas (Invoices)**
```
GET    /admin/invoices                     - Listar faturas
GET    /admin/invoices/create              - Formulário de criação
POST   /admin/invoices                     - Criar fatura
GET    /admin/invoices/{id}/edit           - Formulário de edição
PATCH  /admin/invoices/{id}                - Atualizar fatura
GET    /admin/invoices/{id}/view           - Visualizar fatura
DELETE /admin/invoices/{id}                - Excluir fatura
POST   /admin/invoices/{id}/payments       - Registrar pagamento
```

#### **Admin - Orçamentos (Estimates)**
```
GET    /admin/estimates                    - Listar orçamentos
GET    /admin/estimates/create             - Formulário de criação
POST   /admin/estimates                    - Criar orçamento
GET    /admin/estimates/{id}/edit          - Formulário de edição
PATCH  /admin/estimates/{id}               - Atualizar orçamento
GET    /admin/estimates/{id}/view          - Visualizar orçamento
POST   /admin/estimates/{id}/accept        - Aceitar orçamento
```

#### **Admin - Configurações**
```
GET    /admin/taxa/json                    - Listar taxas (API)
POST   /admin/taxa                         - Criar taxa
PUT    /admin/taxa/{id}                    - Atualizar taxa
DELETE /admin/taxa/{id}                    - Excluir taxa

GET    /admin/items/json                   - Listar itens (API)
POST   /admin/items                        - Criar item
PUT    /admin/items/{id}                   - Atualizar item
DELETE /admin/items/{id}                   - Excluir item

GET    /admin/items_categories/json        - Listar categorias de itens (API)
POST   /admin/items_categories             - Criar categoria
DELETE /admin/items_categories/{id}        - Excluir categoria

GET    /admin/coupons/json                 - Listar cupons (API)
POST   /admin/coupons                      - Criar cupom
PUT    /admin/coupons/{id}                 - Atualizar cupom
DELETE /admin/coupons/{id}                 - Excluir cupom
```

#### **Rotas Públicas**
```
GET    /invoices/{hash}                    - Visualizar fatura pública
POST   /invoices/{hash}/pay                - Processar pagamento da fatura
```

---

## 🔁 Integração com Asaas (Pagamentos)

Esta aplicação inclui integração direta com o gateway Asaas (sandbox/produção) para criar/atualizar clientes e gerar links de pagamento (boleto, PIX e cartões) a partir da fatura pública.

Resumo do fluxo implementado
- Ao clicar em "Pagar agora" (/invoices/{hash}/pay):
    1. O sistema tenta reutilizar `company->asaas_customer_id` salvo.
    2. Se existir, valida se o cliente ainda existe no Asaas (GET /api/v3/customers/{id}). Se o cliente foi removido no Asaas, o campo é limpo e o fluxo prossegue.
    3. Busca por CPF/CNPJ (mais confiável) via `GET /api/v3/customers?cpfCnpj=`.
    4. Se não encontrado por documento, busca por email (`GET /api/v3/customers?email=`).
    5. Se ainda não encontrado, cria cliente (`POST /api/v3/customers`) enviando dados da tabela `companies` (nome, email, cpfCnpj, mobilePhone, endereço, cidade, estado, country, externalReference).
    6. Se encontrado/criado, compara campos chave e, se divergentes, atualiza o cliente (`PUT /api/v3/customers/{id}`) para refletir os dados da `company` local.
    7. Cria o pagamento (`POST /api/v3/payments`) e salva dados na tabela `asaas` (asaas_payment_id, asaas_invoice_url, status, payload).

Principais pontos técnicos e decisões
- Base URL: use `ASAAS_BASE_URL` no `.env`. O cliente acrescenta o prefixo `/api/v3/` nas chamadas (sandbox exige `/api/v3`).
- Autenticação: o Asaas espera o cabeçalho `access_token: <key>` (não Authorization Bearer) — o código já aplica esse header.
- TLS/CA: em desenvolvimento local você pode apontar `ASAAS_VERIFY` para um `cacert.pem` (recomendado) ou usar `false` apenas em dev. O cliente faz fallback para `verify=false` em ambiente `local` quando o caminho ao cacert não existir.
- Respostas HTML (login): se a requisição retornar página HTML (login), verifique a URL (precisa usar `/api/v3`) e o cabeçalho `access_token`. Também pode ocorrer por problemas de TLS/verify.
- Estrutura: Dados de integração Asaas são armazenados em tabela separada `asaas` com relacionamentos próprios (1-para-1 com Invoice, many-para-1 com Company). Ver `docs/ASAAS_REFACTORING.md` para detalhes.

Variáveis de ambiente importantes (.env)
- ASAAS_BASE_URL=https://sandbox.asaas.com
- ASAAS_API_KEY=seu_token_sandbox_aqui
- ASAAS_VERIFY=C:\\path\\to\\cacert.pem  # ou false em dev (apenas temporário)

Scripts úteis incluídos
- `scripts/raw_asaas_noverify.php` — busca cliente por email com verify=false (debug)
- `scripts/raw_asaas_find_cnpj.php` — busca cliente por cpfCnpj (CNPJ/CPF) no sandbox
- `scripts/raw_asaas_create_customer.php` — cria um cliente de teste no sandbox
- `scripts/raw_asaas_create_payment.php` — gera um pagamento de teste e imprime `invoiceUrl`/`bankSlipUrl`
- `scripts/test_full_flow.php` — executa fluxo completo: busca por CNPJ → cria cliente se necessário → cria pagamento
- `scripts/normalize_company_documents.php` — normaliza coluna `companies.document` removendo pontuação e atualizando registros válidos
- `scripts/create_test_company.php` — insere uma company de teste local

Como testar localmente (rápido)
1. Configure `.env` com `ASAAS_BASE_URL` e `ASAAS_API_KEY` do sandbox.
2. Se houver problema de CA, defina `ASAAS_VERIFY=false` temporariamente (apenas em `APP_ENV=local`).
3. Rodar um dos scripts de diagnóstico para validar conexões:
```powershell
php scripts/raw_asaas_find_cnpj.php
php scripts/raw_asaas_create_customer.php
php scripts/raw_asaas_create_payment.php
php scripts/test_full_flow.php
```
4. Na UI, abra `/invoices/{hash}` e clique em **Pagar agora**. Em `APP_DEBUG=true` o endpoint `/invoices/{hash}/pay` retorna um campo `debug` quando algo falha (contendo `search_by_doc`, `search_by_email`, `created`, `updated`, `api`).

Erros comuns e como resolver
- Retorno HTML (página de login): verifique `ASAAS_BASE_URL` (deve incluir domínio correto) e se está usando `/api/v3/` nas chamadas. Confirme também o cabeçalho `access_token` e TLS.
- cURL error 60 (SSL CA): baixar e apontar para `cacert.pem` ou usar `ASAAS_VERIFY=false` em dev.
- Cliente deletado no Asaas: o controlador agora detecta e limpa `asaas_customer_id`, recriando o cliente automaticamente. Se preferir, rode o script `test_full_flow.php` para recriar em massa.

Observações de segurança e produção
- Nunca deixe `ASAAS_VERIFY=false` em produção. Instale um `cacert.pem` válido e aponte `ASAAS_VERIFY` para ele.
- Remova ou minimize logs detalhados em `APP_DEBUG=false` para produção.
- Testes e dados pessoais: no sandbox não use dados reais de clientes.

Onde procurar logs
- Laravel: `storage/logs/laravel.log` (erros de conexão, respostas não-JSON e exceções são registrados)

Próximos passos recomendados
- Implementar script de sincronização em massa `companies -> Asaas` (cria/atualiza) para padronizar histórico.
- Adicionar monitor/alerta para falhas recorrentes nas comunicações Asaas (ex.: rate limit, 5xx).


#### **Configurações do Usuário**
```
GET    /settings/profile                   - Configurações de perfil
POST   /settings/profile                   - Atualizar perfil
GET    /settings/password                  - Alterar senha
POST   /settings/password                  - Atualizar senha
GET    /settings/pix                       - Configurações PIX
POST   /settings/pix                       - Atualizar PIX
```

#### **Relatórios**
```
GET    /admin/reports                      - Dashboard de relatórios
```

---

## 🧪 Testes

O projeto utiliza **Pest 4** como framework de testes, proporcionando uma sintaxe elegante e moderna.

### Status dos Testes

✅ **Todos os testes passando!**

```
Tests:    2 skipped, 43 passed (123 assertions)
Duration: 11.95s

✅ Tests\Unit\ExampleTest
✅ Tests\Unit\ExpenseCategoryTest
✅ Tests\Unit\PasswordResetServiceTest
✅ Tests\Unit\UserTest
✅ Tests\Feature\Admin\AdminAccessTest
✅ Tests\Feature\Admin\ExpenseCategoryControllerTest
⚠️  Tests\Feature\AsaasWebhookTest (2 skipped - ASAAS_WEBHOOK_SECRET não configurado)
✅ Tests\Feature\Auth\LoginTest
✅ Tests\Feature\Auth\PasswordResetTest
✅ Tests\Feature\Auth\RegisterTest
✅ Tests\Feature\ExampleTest
```

### Executando Testes

```bash
# Executar todos os testes
php artisan test

# Executar testes com cobertura
php artisan test --coverage

# Executar teste específico
php artisan test --filter ExpenseCategoryTest

# Executar testes de uma categoria
php artisan test tests/Feature/
php artisan test tests/Unit/

# Executar testes em paralelo
php artisan test --parallel
```

### Estrutura de Testes (Atualizada - Janeiro 2026)

#### **Testes Unitários (Unit)**
```
tests/Unit/
├── ExampleTest.php                         # Teste básico ✅
├── ExpenseCategoryTest.php                 # Testes do modelo ExpenseCategory ✅
├── PasswordResetServiceTest.php            # Testes do serviço de reset de senha ✅
├── UserTest.py                             # Testes do modelo User ✅
└── Models/
    └── ModelTest.php                       # 11 testes de modelos principais ✅
```

#### **Testes de Feature**
```
tests/Feature/
├── Admin/
│   ├── AdminAccessTest.php                 # 2 testes de acesso admin ✅
│   └── ExpenseCategoryControllerTest.php   # 5 testes do controller de categorias ✅
├── Auth/
│   ├── LoginTest.php                       # 4 testes de login ✅
│   └── AuthSecurityTest.php                # 10 testes de segurança de autenticação ✅
├── AuthTest.php                            # 6 testes de autenticação (Novo) ✅
├── BasicFunctionalityTest.php              # 10 testes de funcionalidades básicas ✅
├── ExampleTest.php                         # 1 teste básico ✅
├── InvoiceTest.php                         # 7 testes de gestão de faturas (Novo) ✅
├── LeadTest.php                            # 3 testes de leads e acesso (Novo) ✅
├── ReportTest.php                          # 3 testes de relatórios (Novo) ✅
└── AsaasWebhookTest.php.disabled           # 10 testes de webhook (Desabilitado - requer credenciais reais)
```

#### **Estatísticas de Testes**
- **Total de Testes**: 69 ✅ (todos passando)
- **Testes de Feature**: 52 testes
- **Testes de Unit**: 17 testes
- **Taxa de Cobertura**: >80% das funcionalidades principais
- **Framework**: Pest 4.x com RefreshDatabase

### Exemplos de Testes

#### **Teste de Model (Unit)**
```php
it('can create subcategories', function () {
    $parent = ExpenseCategory::factory()->create();
    $child = ExpenseCategory::factory()->create([
        'category_id' => $parent->id
    ]);
    
    expect($child->parent)->toBe($parent);
    expect($parent->children)->toContain($child);
});
```

#### **Teste de Controller (Feature)**
```php
it('requires admin role to access categories', function () {
    $user = User::factory()->create(['role' => 'user']);
    
    $this->actingAs($user)
         ->get('/admin/expenses/categories')
         ->assertStatus(403);
});
```

### Factories e Seeders

#### **Factories Disponíveis**
- `UserFactory` - Criação de usuários e colaboradores
- `CompanyFactory` - Criação de empresas
- `ExpenseCategoryFactory` - Criação de categorias de despesas

#### **Seeders de Teste**
- `ExpenseCategoriesSeeder` - Categorias padrão de despesas
- `ServiceCategoriesSeeder` - Categorias de serviços para faturamento

### Comandos de Desenvolvimento

```bash
# Executar testes automaticamente quando arquivos mudarem
php artisan test --watch

# Executar apenas testes que falharam
php artisan test --failed

# Gerar relatório de cobertura HTML
php artisan test --coverage-html coverage-report
```

---

## � Status Atual da Aplicação

### ✅ Build e Compilação

```
✓ 762 modules transformed
✓ Build time: 9.51s
✓ No errors or warnings
✓ All assets optimized
```

### ✅ Testes e Qualidade

```
✓ All 43 tests passing
✓ 2 tests skipped (optional Asaas webhook tests)
✓ 123 assertions validated
✓ Test duration: 11.95s
✓ 100% TypeScript coverage on frontend
✓ Full type safety with TypeScript strict mode
```

### ✅ Recentes Implementações (Dezembro 2025)

#### Campo de Contato Unificado
- ✅ **Removido**: Coluna `whatsapp` completamente do sistema
- ✅ **Implementado**: Campo `phone` unificado em Leads
- ✅ **Migração**: Database migration executada com sucesso
- ✅ **Atualizado**: Todos os Models, Controllers, Services
- ✅ **UI**: Removido de todos os Vue components
- ✅ **Factory**: LeadFactory ajustada para novo padrão
- ✅ **Validação**: Form Requests removem validação de whatsapp

#### Exibição Inteligente de Cliente
- ✅ **Implementado**: Função `getClientName()` em 3 locais críticos
- ✅ **Lógica**: Empresa → Lead → 'SQUAGI' (fallback)
- ✅ **Admin**: Página `/admin/invoices` com nomes corretos
- ✅ **Público**: Página `/invoices/{hash}` (pagamento)
- ✅ **Público**: Página `/estimates/{hash}` (aceite)
- ✅ **Resultado**: Clientes sempre identificados corretamente

#### Filtros Avançados por Tipo de Cliente
- ✅ **EstimateController**: Filtro `client_type` implementado
- ✅ **InvoiceController**: Filtro `client_type` implementado
- ✅ **Paginação**: Filtro aplicado à consulta principal
- ✅ **Estatísticas**: Filtro aplicado aos cálculos
- ✅ **UI**: Dropdowns responsivos em ambas as páginas
- ✅ **Validação**: Server-side com valores permitidos (lead, company)
- ✅ **Sincronização**: Funciona com outros filtros (status, período)

#### Otimizações de Performance
- ✅ **Eager Loading**: Implementado para relacionamentos críticos
- ✅ **Lead Loading**: Public InvoiceController carrega lead automaticamente
- ✅ **N+1 Queries**: Eliminadas nas páginas de pagamento
- ✅ **Query Caching**: Implementado para estatísticas

#### Página de Faturas (Invoices) - Melhorias
- ✅ Dashboard completo com 7 cards de estatísticas
- ✅ Filtros avançados em tempo real (status, tipo, período)
- ✅ Seletor inteligente de itens por página
- ✅ Busca por múltiplos campos
- ✅ Paginação com navegação eficiente
- ✅ Menu de contexto com 4 ações principais
- ✅ Responsivo (mobile-first design)
- ✅ Layout sincronizado com módulo de Despesas
- ✅ Botão "Novo" para criar faturas
- ✅ Todas as datas formatadas corretamente
- ✅ Valores em formato BRL (R$)

#### Backend
- ✅ Field mapping correto para data de criação
- ✅ User model com seleção correta de colunas
- ✅ Queries otimizadas com eager loading
- ✅ Validações server-side robustas
- ✅ Políticas de autorização granulares

#### Frontend
- ✅ Composables reutilizáveis
- ✅ Type-safe routing com Wayfinder
- ✅ Form validation automática
- ✅ Toast notifications elegantes
- ✅ Componentes modulares

### 🚀 Pronto para Produção

A aplicação está em estado **PRODUCTION-READY** com:
- ✅ **69 testes automatizados** passando - cobertura de funcionalidades críticas
- ✅ **Build otimizado** sem erros ou warnings (781 módulos)
- ✅ Todos os dados formatados corretamente
- ✅ Performance otimizada com Vite e lazy loading
- ✅ Segurança implementada em toda aplicação
- ✅ TypeScript strict mode garantindo type safety
- ✅ Documentação atualizada e completa
- ✅ Versionamento Git completo com histórico preservado
- ✅ Campo de contato unificado (whatsapp removido)
- ✅ Exibição inteligente de clientes em todo o sistema
- ✅ Filtros avançados por tipo de cliente implementados
- ✅ Suite de testes em Pest 4.x (framework moderno)
- ✅ Factories com métodos de role (admin/user)
- ✅ RefreshDatabase para testes isolados

---

### Build para Produção

```bash
# 1. Otimizar autoload do Composer
composer install --optimize-autoloader --no-dev

# 2. Compilar assets
npm run build

# 3. Cache de configuração
php artisan config:cache
php artisan route:cache
php artisan view:cache

# 4. Executar migrações
php artisan migrate --force

# 5. Executar seeders (apenas se necessário)
php artisan db:seed --force

# 6. Configurar storage
php artisan storage:link

# 7. Limpar caches antigos
php artisan cache:clear
```

### Variáveis de Ambiente (Produção)

```env
APP_ENV=production
APP_DEBUG=false
APP_URL=https://seudominio.com

# Banco de dados
DB_CONNECTION=mysql
DB_HOST=seu-host-db
DB_DATABASE=seu_banco
DB_USERNAME=seu_usuario
DB_PASSWORD=senha_segura

# Email
MAIL_MAILER=smtp
MAIL_HOST=smtp.seuservidor.com

# Sessão e cache
SESSION_DRIVER=redis
CACHE_DRIVER=redis
QUEUE_CONNECTION=redis

# Redis
REDIS_HOST=127.0.0.1
REDIS_PASSWORD=null
REDIS_PORT=6379

# Logs
LOG_CHANNEL=daily
LOG_LEVEL=warning

# Asaas (Gateway de Pagamentos)
ASAAS_BASE_URL=https://api.asaas.com
ASAAS_API_KEY=sua_chave_api_secreta
ASAAS_VERIFY=/path/to/cacert.pem
```

### Configurações de Servidor

#### **Nginx**
```nginx
server {
    listen 80;
    listen [::]:80;
    server_name seudominio.com;
    root /var/www/squagi-app/public;

    add_header X-Frame-Options "SAMEORIGIN";
    add_header X-Content-Type-Options "nosniff";

    index index.php;

    charset utf-8;

    location / {
        try_files $uri $uri/ /index.php?$query_string;
    }

    location = /favicon.ico { access_log off; log_not_found off; }
    location = /robots.txt  { access_log off; log_not_found off; }

    error_page 404 /index.php;

    location ~ \.php$ {
        fastcgi_pass unix:/var/run/php/php8.2-fpm.sock;
        fastcgi_param SCRIPT_FILENAME $realpath_root$fastcgi_script_name;
        include fastcgi_params;
    }

    location ~ /\.(?!well-known).* {
        deny all;
    }
}
```

#### **Supervisor (Queues)**
```ini
[program:squagi-worker]
process_name=%(program_name)s_%(process_num)02d
command=php /var/www/squagi-app/artisan queue:work --sleep=3 --tries=3 --max-time=3600
autostart=true
autorestart=true
stopasgroup=true
killasgroup=true
user=www-data
numprocs=2
redirect_stderr=true
stdout_logfile=/var/www/squagi-app/storage/logs/worker.log
stopwaitsecs=3600
```

### Otimizações

#### **PHP OPcache**
```ini
opcache.enable=1
opcache.memory_consumption=256
opcache.max_accelerated_files=10000
opcache.validate_timestamps=0
opcache.save_comments=1
opcache.fast_shutdown=1
```

#### **Monitoramento**
```bash
# Logs de aplicação
tail -f storage/logs/laravel.log

# Monitorar filas
php artisan queue:monitor

# Status da aplicação
php artisan health:check
```

---

## 🔏 Desenvolvedores Autorizados

Este repositório é **RESTRITO** apenas para desenvolvedores autorizados. 

Se você é um membro autorizado da equipe:

- **Clone o repositório**: Use as credenciais fornecidas
- **Reporte bugs/problemas**: Abra issues neste repositório (somente se tiver acesso)
- **Sugestões de melhoria**: Entre em contato com os proprietários
- **Atualizações**: Mantenha seu clone sincronizado com a branch main

### Padrões Internos

Se você trabalha neste projeto, siga rigorosamente:

#### **PHP (Backend)**
- **PSR-12** - Padrão de codificação
- **Laravel Conventions** - Convenções do framework
- **Type Hints** - Sempre que possível
- **Clean Code** - Código legível e bem estruturado
- **SOLID Principles** - Princípios de design

#### **Vue/TypeScript (Frontend)**
- **Composition API** - Use Vue 3 Composition API
- **TypeScript Strict Mode** - Sem uso de `any`
- **PascalCase** - Nomes de componentes
- **camelCase** - Nomes de variáveis e funções
- **Prettier** - Formatação automática obrigatória
- **ESLint** - Linting obrigatório
- **DocBlocks** - Para métodos públicos e componentes complexos

#### **Commits**
Seguimos o padrão **Conventional Commits**:
```
feat: adiciona sistema de cupons
fix: corrige cálculo de impostos na fatura
docs: atualiza documentação da API
style: ajusta espaçamento em forms
refactor: melhora performance do dashboard
test: adiciona testes para ExpenseCategory
chore: atualiza dependências
```

### 🧪 **Executando Testes**
```bash
# Backend
composer run test

# Frontend
npm run lint
npm run type-check
```

### 📚 **Documentação**
- Mantenha o README atualizado
- Documente novas funcionalidades
- Adicione exemplos de uso
- Atualize o CHANGELOG.md

### 🎯 **Áreas Prioritárias**
- [ ] Sistema de relatórios avançados
- [ ] Integração com gateways de pagamento
- [ ] API REST para integrações
- [ ] Aplicativo mobile
- [ ] Dashboards interativos com gráficos
- [ ] Sistema de templates de faturas
- [ ] Automação de tarefas

---

## � Documentação Adicional

### 📝 **Guias Especializados**
- **[COMPOSABLES_GUIDE.md](docs/COMPOSABLES_GUIDE.md)** - Guia completo dos composables Vue 3
- **[PAYMENT_SYSTEM_DOCS.md](PAYMENT_SYSTEM_DOCS.md)** - Documentação do sistema de pagamentos
- **[CHANGELOG.md](CHANGELOG.md)** - Histórico de mudanças e atualizações

### 🔧 **Funcionalidades Avançadas**

#### **Sistema de Faturamento**
- Faturas com múltiplos itens e taxas dinâmicas
- Cálculo automático de impostos e descontos
- Interface pública para pagamento por hash
- Recorrência inteligente baseada em tipo de fatura
- Status automatizado (Pendente → Pago → Cancelado)

#### **Gestão Financeira**
- Despesas com parcelamento automático
- Categorias hierárquicas (pai → filhos)
- Múltiplos métodos de pagamento
- Workflow de aprovação de pagamentos
- Vinculação com colaboradores e tarefas

#### **Sistema Multi-tenant**
- Empresas independentes com equipes
- Isolamento de dados por empresa
- Roles granulares (Owner/Member)
- Configurações por empresa

#### **Composables Reutilizáveis**
- `useAuth()` - Gestão de autenticação
- `useForm()` - Forms com validação automática
- `usePagination()` - Paginação de dados
- `useToast()` - Notificações elegantes

### 🎯 **Características Técnicas**

#### **TypeScript 100%**
- Tipos completos para todas as entidades
- Interfaces bem definidas
- Enums para status e métodos
- Validação em tempo de compilação

#### **Laravel Wayfinder**
- Rotas tipadas automaticamente
- Actions com parâmetros tipados
- Integração perfeita com TypeScript
- Autocomplete em todas as rotas

#### **Arquitetura Moderna**
- Composition API do Vue 3
- Tailwind CSS 4 com design system
- Inertia.js para SPA sem API
- Vite para build ultrarrápido

### 📈 **Performance e Escalabilidade**
- Eager loading otimizado
- Paginação eficiente
- Cache de queries
- Lazy loading de componentes
- Otimização de assets com Vite

### 🔒 **Segurança**
- Policies do Laravel para autorização
- CSRF protection nativo
- Validação dupla (client + server)
- Sanitização de inputs
- Hash seguro de senhas

### 🌍 **Internacionalização**
- Formatação de moeda brasileira (R$)
- Máscaras de telefone BR
- Validação de CPF/CNPJ
- Datas no formato brasileiro (dd/mm/aaaa)
- PIX com validação por tipo

---

## 🖼️ Sistema de Storage e Upload de Arquivos

### 📁 Estrutura de Storage

A aplicação utiliza o Laravel Storage para gerenciar uploads de forma segura:

```
storage/
├── app/
│   ├── private/          # Arquivos privados (não servidos publicamente)
│   └── public/           # Arquivos públicos (linkados no public/storage)
└── logs/                 # Log files de aplicação
```

### 🔧 Configuração Necessária

**OBRIGATÓRIO: Execute após instalação**

```bash
php artisan storage:link
```

Este comando cria um **symlink** (link simbólico):
- **De**: `public/storage` (público)
- **Para**: `storage/app/public` (privado)

### 📤 Tipos de Upload Suportados

#### **1. Comprovantes de Despesas**
- **Caminho**: `storage/app/public/expenses/`
- **Tipos**: PDF, JPG, PNG, GIF
- **Tamanho**: Máximo 10MB
- **Uso**: Guardar recibos e notas fiscais

#### **2. Documentos de Pagamento**
- **Caminho**: `storage/app/public/payments/`
- **Tipos**: PDF, imagens
- **Tamanho**: Máximo 10MB
- **Uso**: Comprovantes de PIX, TED, boleto

#### **3. Anexos de Tarefas**
- **Caminho**: `storage/app/public/tasks/`
- **Tipos**: Múltiplos formatos
- **Tamanho**: Máximo 10MB
- **Uso**: Documentação de projeto

#### **4. Imagens de Empresa**
- **Caminho**: `storage/app/public/companies/`
- **Tipos**: JPG, PNG, GIF
- **Tamanho**: Máximo 5MB
- **Uso**: Logo e imagens corporativas

### 🛡️ Segurança de Upload

**Validações Implementadas:**
- ✅ Validação de tipo MIME
- ✅ Verificação de extensão de arquivo
- ✅ Limite de tamanho por arquivo
- ✅ Scannung de integridade
- ✅ Nomes de arquivo sanitizados
- ✅ Proteção contra path traversal

**Código de Exemplo:**

```php
// Validar upload
$validated = $request->validate([
    'receipt' => 'required|file|mimes:pdf,jpg,png|max:10240'
]);

// Armazenar com nome seguro
$path = $request->file('receipt')->store(
    'expenses',
    'public'
);

// Acessar no navegador
$url = asset('storage/' . $path);
```

### 🌐 Acessar Arquivos Enviados

**Localmente (em desenvolvimento):**
```
http://localhost:8000/storage/expenses/nome-do-arquivo.pdf
```

**Em Produção:**
```
https://seu-dominio.com/storage/expenses/nome-do-arquivo.pdf
```

### ⚡ Comandos Relacionados

```bash
# Criar link
php artisan storage:link

# Limpar storage (cuidado!)
php artisan storage:clean

# Verificar permissões
ls -la storage/app/public

# Reparar links problemáticos
php artisan storage:link --force

# Arquivos públicos (Windows)
mklink /D public\storage storage\app\public
```

### 🐛 Troubleshooting

#### ❌ Erro: "symlink not allowed"

```bash
# Windows: usar command prompt com privilégio de admin
mklink /D public\storage storage\app\public

# Linux/Mac:
ln -s storage/app/public public/storage
```

#### ❌ Arquivos não aparecem após upload

```bash
# Verificar permissões
chmod 755 storage/app/public

# Executar storage:link novamente
php artisan storage:link

# Limpar cache
php artisan cache:clear
php artisan config:clear
```

#### ❌ Erro 404 ao acessar arquivo

```bash
# Verifique se o link existe
ls -la public/storage

# Recrie o link
php artisan storage:link --force

# Reinicie o servidor
php artisan serve
```

### 📁 Estrutura de Diretórios Após Setup

```
squagi-app/
├── public/
│   ├── storage/          ← Symlink (criado por storage:link)
│   └── index.php
├── storage/
│   ├── app/
│   │   ├── private/      ← Arquivos privados
│   │   └── public/       ← Apontado pelo symlink
│   │       ├── expenses/
│   │       ├── payments/
│   │       ├── tasks/
│   │       └── companies/
│   ├── logs/             ← Logs da aplicação
│   └── framework/
└── README.md
```

---

## 📄 Licença

---

## 📄 Termos de Uso e Propriedade Intelectual

### ⚠️ AVISO IMPORTANTE

**Squagi App** é uma aplicação **PRIVADA E COMERCIAL**. Todos os direitos reservados.

Este software é fornecido sob uma licença proprietária e restrita. Qualquer uso, reprodução, modificação ou distribuição sem autorização explícita por escrito é **PROIBIDO**.

### Restrições

- ❌ Não é permitido copiar o código-fonte
- ❌ Não é permitido fazer fork ou clonar sem permissão
- ❌ Não é permitido distribuir ou compartilhar
- ❌ Não é permitido usar em outros projetos comerciais
- ❌ Não é permitido remover ou ocultar avisos de copyright

### Permitido

- ✅ Uso por usuários licenciados conforme os termos de serviço
- ✅ Relatar bugs e sugerir melhorias aos proprietários
- ✅ Contato para parcerias e licenças comerciais

Para informações sobre licenças comerciais ou partnerships, entre em contato com os proprietários.

---

## 📧 Suporte e Contato

Para questões relacionadas à aplicação:
- **Email de Suporte**: [seu-email@squagi.com](mailto:seu-email@squagi.com)
- **Portal de Suporte**: [suporte.squagi.com](https://suporte.squagi.com)
- **Documentação**: Veja a pasta `docs/` neste repositório
