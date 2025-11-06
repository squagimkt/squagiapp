# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [2.0.0] - 2025-11-06

### Added
- 💰 **Sistema Completo de Faturamento**
  - Faturas com status inteligente (Pendente/Pago/Cancelado)
  - Orçamentos com data de expiração e aceite
  - Sistema de recorrência com lógica de assinatura
  - Desconto avançado com recuperação automática
  - Interface pública para pagamento de faturas
  - Cálculo automático de impostos e totais

- 💸 **Gestão Financeira Avançada**
  - Sistema de despesas com categorias hierárquicas
  - Parcelamento automático de despesas
  - Múltiplos métodos de pagamento (PIX, TED, boleto, cartão, dinheiro)
  - Workflow de aprovação de pagamentos
  - Upload de comprovantes e anexos
  - Estatísticas em tempo real com filtros avançados

- 👥 **Gestão de Colaboradores**
  - CRUD completo de colaboradores
  - Sistema de ganhos vinculados a despesas
  - Gestão de PIX por colaborador
  - Dashboard específico para colaboradores

- 🎯 **Sistema de Tarefas**
  - Tarefas vinculadas a empresas e colaboradores
  - Integração com despesas e pagamentos
  - Status de progresso (Pendente/Em Progresso/Concluído/Cancelado)

- 🎫 **Sistema de Cupons**
  - Criação e gestão de cupons de desconto
  - Controle de uso global e por empresa
  - Validação de período de validade
  - Tipos: percentual e valor fixo

- 🔧 **Configurações Avançadas**
  - Gestão de taxas configuráveis (percentual/fixo)
  - Sistema de itens de serviço com categorias
  - Categorias hierárquicas para despesas
  - Configurações de PIX com validação por tipo

- 📊 **Relatórios e Analytics**
  - Estatísticas financeiras em tempo real
  - Dashboards por empresa e colaborador
  - Filtros avançados por período e categoria
  - Métricas de valor total, pendente e pago

### Enhanced
- 🎨 **Interface Moderna**
  - Design system consistente com Tailwind CSS 4
  - Componentes reutilizáveis padronizados
  - Notificações toast elegantes
  - Modais de confirmação personalizados
  - Drag-and-drop para itens de fatura
  - Layout responsivo otimizado

- 🔒 **Segurança Aprimorada**
  - Laravel Policies para autorização granular
  - Validação dupla (client-side + server-side)
  - Form Requests tipados
  - Proteção contra CVEs

- 🚀 **Performance e Tecnologia**
  - Migração para Laravel 12
  - TypeScript 100% no frontend
  - Laravel Wayfinder para rotas tipadas
  - Composables Vue 3 reutilizáveis
  - Vite 7 para build ultrarrápido
  - Pest 4 para testes modernos

### Changed
- 🔄 **Arquitetura Modernizada**
  - Composition API em todos os componentes Vue
  - Sistema de rotas tipadas com Wayfinder
  - Estrutura de composables padronizada
  - API Resources para transformação de dados

- 📱 **UX/UI Refinada**
  - Máscaras automáticas (telefone, moeda, CPF/CNPJ)
  - Formatação brasileira consistente
  - Validação em tempo real
  - Feedback visual aprimorado

### Security
- 🛡️ **Melhorias de Segurança**
  - Autorização baseada em Policies
  - Validação de dependências contra CVEs
  - Sanitização avançada de inputs
  - Hash seguro de senhas e chaves

### Testing
- 🧪 **Cobertura de Testes Expandida**
  - Testes unitários para modelos e serviços
  - Testes de feature para controllers
  - Testes de integração para workflows
  - Factory pattern para dados de teste

## [1.0.0] - 2025-10-27

### Added
- ✨ Sistema completo de autenticação (login, registro, recuperação de senha)
- 👥 CRUD de usuários com paginação e busca
- 🏢 CRUD de empresas com gestão completa
- 🔗 Sistema de vinculação usuário-empresa (multi-company)
- 🎨 Interface moderna com Tailwind CSS 4
- 🔐 Middleware de proteção por role (Admin)
- 📝 Form Requests para validações
- 🔄 API Resources para transformação de dados
- 🎯 Composables reutilizáveis (useAuth, useForm, usePagination, useToast)
- 📊 Tipos TypeScript completos
- 🎨 Componentes Vue modulares e reutilizáveis
- 📱 Design responsivo
- 🔔 Sistema de notificações toast
- ⚙️ Configurações de perfil e PIX
- 📖 Documentação completa (README)

### Changed
- 🚀 Migração para Vue 3 Composition API
- 📦 Atualização para Laravel 11
- 🎨 Adoção do Tailwind CSS 4
- 📝 Implementação de TypeScript em todo frontend

### Security
- 🔒 Proteção de rotas administrativas
- 🔐 Validações server-side e client-side
- 🛡️ Sanitização de inputs
- 🔑 Hash de senhas com bcrypt
