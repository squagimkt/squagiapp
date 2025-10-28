# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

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
