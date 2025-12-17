#!/bin/bash
# COMANDOS RÁPIDOS - SISTEMA DE REGISTROS DE ATIVIDADE

# ============================================
# INICIAR SERVIDOR
# ============================================
# Execute em um terminal:
php artisan serve

# Saída esperada:
#   ✓ Application ready! Visit http://127.0.0.1:8000

# ============================================
# ACESSAR A PÁGINA
# ============================================
# Abra no navegador:
# http://localhost:8000/admin/logs

# ============================================
# VERIFICAR DADOS NO BANCO
# ============================================
# Execute no terminal:
php artisan tinker

# Dentro do tinker:
# App\Models\ActivityLog::count()  # Deve retornar 14

# Ver primeiros 5 registros:
# App\Models\ActivityLog::select('id', 'action', 'user_type', 'description')->limit(5)->get()

# Contar por ação:
# App\Models\ActivityLog::groupBy('action')->selectRaw('action, count(*) as total')->get()

# ============================================
# RECOMPILAR ASSETS (se necessário)
# ============================================
npm run dev      # Modo desenvolvimento (watch mode)
npm run build    # Modo produção

# ============================================
# LIMPAR CACHE (se houver problemas)
# ============================================
php artisan cache:clear
php artisan view:clear
php artisan config:clear
php artisan route:clear

# ============================================
# EXECUTAR TESTES TÉCNICOS
# ============================================
php teste_final_logs.php              # Teste de verificação técnica
php verify_logs_system.php            # Teste de dados no banco
php verify_system_complete.php        # Teste de componentes

# ============================================
# TESTAR ROTAS
# ============================================
php artisan route:list | grep logs

# Saída esperada:
#   GET|HEAD  /admin/logs ............................ logs.index
#   GET|HEAD  /admin/logs/{id} ..................... logs.show

# ============================================
# TESTAR FILTROS NO BANCO (artisan tinker)
# ============================================
php artisan tinker

# Dentro do tinker, executar:

# Teste 1: Todos os registros
App\Models\ActivityLog::count()
# Esperado: 14

# Teste 2: Apenas 'created'
App\Models\ActivityLog::where('action', 'created')->count()
# Esperado: 8

# Teste 3: Apenas 'updated'
App\Models\ActivityLog::where('action', 'updated')->count()
# Esperado: 4

# Teste 4: Apenas 'deleted'
App\Models\ActivityLog::where('action', 'deleted')->count()
# Esperado: 2

# Teste 5: Apenas 'user' type
App\Models\ActivityLog::where('user_type', 'user')->count()
# Esperado: 2

# Teste 6: Apenas 'system' type
App\Models\ActivityLog::where('user_type', 'system')->count()
# Esperado: 12

# Teste 7: Combinar filtros
App\Models\ActivityLog::where('action', 'created')->where('user_type', 'user')->count()
# Esperado: 0 ou mais

# ============================================
# CHECKLIST DE VERIFICAÇÃO RÁPIDA
# ============================================

echo "=== CHECKLIST RÁPIDO ==="
echo ""
echo "☐ Servidor iniciado: php artisan serve"
echo "☐ Página carrega: http://localhost:8000/admin/logs"
echo "☐ Tabela mostra 50 itens (ou menos)"
echo ""
echo "☐ FILTROS:"
echo "  ☐ Mudar perPage para 10 → Tabela muda"
echo "  ☐ Selecionar 'Usuário' em tipo → Mostra 2 itens"
echo "  ☐ Selecionar 'Criado' em ação → Mostra 8 itens"
echo "  ☐ Digitar na busca → Filtra após 200ms"
echo ""
echo "☐ NAVEGAÇÃO:"
echo "  ☐ URL atualiza com parâmetros"
echo "  ☐ Mudar página → Filtros mantêm"
echo "  ☐ Botão 'Ver' → Vai para /admin/logs/{id}"
echo ""
echo "☐ DADOS:"
echo "  ☐ Nomes de usuários exibem corretamente"
echo "  ☐ Ações em português: Criado, Atualizado, Deletado"
echo "  ☐ Datas formatadas (dd/mm/yyyy hh:mm)"
echo ""
echo "Se tudo acima passou ✓, sistema está OK!"

# ============================================
# TROUBLESHOOTING RÁPIDO
# ============================================

# Problema: Página não carrega
# Solução:
# 1. Verificar se servidor está rodando: php artisan serve
# 2. Verificar se URL está correta
# 3. Verificar console (F12 > Console) para erros

# Problema: Tabela vazia
# Solução:
# 1. Verificar banco: php artisan tinker → App\Models\ActivityLog::count()
# 2. Se retornar 0, executar migrations novamente

# Problema: Botão "Ver" não funciona
# Solução:
# 1. Abrir console (F12)
# 2. Verificar se há erros JavaScript
# 3. Verificar se rota está correta: php artisan route:list | grep logs.show

# Problema: Filtros não funcionam
# Solução:
# 1. Abrir Network tab (F12)
# 2. Mudar um filtro e verificar se requisição é feita
# 3. Verificar URL da requisição
# 4. Se 404, verificar rota

# ============================================
# COMANDO PARA RECRIAR DADOS DE TESTE
# ============================================
php artisan migrate:refresh --seed

# Isso vai:
# 1. Dropar todas as tabelas
# 2. Executar todas as migrations novamente
# 3. Executar seeders (se existirem)
# 4. Recriar os 14 registros de teste

# CUIDADO: Isso vai deletar todos os dados!

# ============================================
# HELPFUL LINKS
# ============================================

# Documentação do projeto:
# - RESUMO_CORRECOES.md - O que foi corrigido
# - SISTEMA_LOGS_REVISAO_COMPLETA.md - Status completo
# - GUIA_TESTE_INTERFACE.md - 14 testes detalhados
# - CHECKLIST_FINAL.md - Checklist de tudo

# ============================================
# FIM DOS COMANDOS RÁPIDOS
# ============================================
