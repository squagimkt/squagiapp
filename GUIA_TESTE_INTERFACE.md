# GUIA DE TESTE - SISTEMA DE REGISTROS DE ATIVIDADE

## ✅ PRÉ-REQUISITOS
- [x] Servidor PHP iniciado: `php artisan serve`
- [x] Banco de dados com 14 registros de teste
- [x] Assets compilados: `npm run build`
- [x] Todos os arquivos em seus lugares

## 🧪 TESTES DE INTERFACE (UI)

### TESTE 1: Carregamento Inicial
**Objetivo:** Verificar se a página carrega corretamente

1. Abrir: `http://localhost:8000/admin/logs`
2. Esperado:
   - [ ] Página carrega sem erros
   - [ ] Tabela mostra 50 registros (ou menos se total < 50)
   - [ ] Cabeçalho "Registros de Atividade" visível
   - [ ] Console do navegador (F12) sem erros
3. Se falhar: Verificar logs em `storage/logs/laravel.log`

---

### TESTE 2: Filtro de Quantidade (perPage)
**Objetivo:** Testar mudança dinâmica de itens por página

1. Localizar dropdown "perPage" (canto superior esquerdo)
2. Selecionar "10"
3. Esperado:
   - [ ] Tabela recarrega imediatamente com 10 itens
   - [ ] URL muda para `?perPage=10`
   - [ ] Paginação aparece (se houver mais de 1 página)
4. Testar com outros valores: 25, 50, 100
5. Se falhar: Verificar console (F12) para erros JavaScript

---

### TESTE 3: Filtro por Tipo de Usuário
**Objetivo:** Testar filtro de user_type

1. Localizar dropdown "Tipo de Usuário" (canto superior direito)
2. Selecionar "Usuário"
3. Esperado:
   - [ ] Tabela recarrega com 2 itens apenas
   - [ ] URL muda para `?user_type=user`
   - [ ] Todos os itens mostram tipo "Usuário"
4. Selecionar "Sistema"
5. Esperado:
   - [ ] Tabela mostra 12 itens
   - [ ] URL muda para `?user_type=system`
6. Selecionar "Tipo de Usuário" (limpar filtro)
7. Esperado:
   - [ ] Tabela volta a mostrar 50 itens (ou total)
   - [ ] URL remove o parâmetro `user_type`

---

### TESTE 4: Filtro por Ação
**Objetivo:** Testar filtro de action

1. Localizar dropdown "Ação"
2. Selecionar "Criado"
3. Esperado:
   - [ ] Tabela recarrega com 8 itens
   - [ ] URL muda para `?action=created`
   - [ ] Todos os itens mostram badge "Criado" (verde)
4. Selecionar "Atualizado"
5. Esperado:
   - [ ] Tabela mostra 4 itens
   - [ ] URL muda para `?action=updated`
   - [ ] Todos mostram badge "Atualizado" (azul)
6. Selecionar "Deletado"
7. Esperado:
   - [ ] Tabela mostra 2 itens
   - [ ] URL muda para `?action=deleted`
   - [ ] Todos mostram badge "Deletado" (vermelho)

---

### TESTE 5: Filtro por Categoria
**Objetivo:** Testar filtro de category

1. Localizar dropdown "Categoria"
2. Selecionar "Usuário"
3. Esperado:
   - [ ] Tabela mostra 14 itens (todos)
   - [ ] URL muda para `?category=user`
4. Selecionar outras categorias disponíveis
5. Se não houver dados, esperado:
   - [ ] Mensagem "Nenhum registro encontrado"

---

### TESTE 6: Pesquisa de Texto
**Objetivo:** Testar filtro de busca com debounce

1. Localizar input de "Pesquisar ação..."
2. Digitar uma palavra (ex: "user", "create", nome de usuário)
3. Aguardar 200ms
4. Esperado:
   - [ ] Tabela recarrega com resultados filtrados
   - [ ] URL muda para `?search=...`
   - [ ] Resultados correspondem ao termo pesquisado
5. Limpar o input (deixar vazio)
6. Esperado:
   - [ ] Tabela volta a mostrar 50 itens (ou total)
   - [ ] URL remove o parâmetro `search`

---

### TESTE 7: Combinação de Filtros
**Objetivo:** Testar múltiplos filtros simultaneamente

1. Selecionar: perPage=10, user_type=user, action=created
2. Esperado:
   - [ ] Tabela mostra apenas registros que correspondem a TODOS os filtros
   - [ ] URL tem: `?perPage=10&user_type=user&action=created`
   - [ ] Tabela atualiza corretamente
3. Adicionar filtro de search: "primeiro"
4. Esperado:
   - [ ] Filtros continuam aplicados
   - [ ] URL adiciona `&search=primeiro`

---

### TESTE 8: Paginação
**Objetivo:** Testar navegação entre páginas mantendo filtros

1. Definir perPage=10 (isso cria 2 páginas com 14 registros)
2. Esperado:
   - [ ] Página 1 mostra 10 itens
   - [ ] Controle de paginação aparece
3. Clicar em página "2"
4. Esperado:
   - [ ] Mostra 4 itens (os restantes)
   - [ ] URL muda para `?perPage=10&page=2`
5. Voltar para página "1"
6. Esperado:
   - [ ] Volta para 10 itens
   - [ ] URL muda para `?perPage=10&page=1`

---

### TESTE 9: Botão "Ver" - Navegação
**Objetivo:** Testar navegação para página de detalhes

1. Em qualquer linha da tabela, localizar botão "Ver" (coluna direita)
2. Clicar no botão "Ver"
3. Esperado:
   - [ ] Página navega para `/admin/logs/{id}` (onde {id} é o ID do registro)
   - [ ] Mostra página de detalhes com informações do registro
   - [ ] Existe botão "Voltar" para retornar à lista
4. Clicar em "Voltar"
5. Esperado:
   - [ ] Volta para a página de logs
   - [ ] **IMPORTANTE:** Deve restaurar os filtros que estavam aplicados anteriormente

---

### TESTE 10: Persistência de Filtros com URL
**Objetivo:** Testar se filtros são restaurados ao voltar pela URL

1. Aplicar filtros: user_type=system, action=updated, perPage=25
2. URL deve ser: `/admin/logs?user_type=system&action=updated&perPage=25`
3. Clicar no botão "Ver" para ir para detalhes
4. Clicar em "Voltar"
5. Esperado:
   - [ ] Volta para `/admin/logs` com os filtros aplicados
   - [ ] Tabela mantém os filtros: 4 itens (updated + system)
   - [ ] perPage mantém em 25

---

### TESTE 11: Responsividade
**Objetivo:** Testar em diferentes tamanhos de tela

1. **Desktop (1920x1080):**
   - [ ] Todas as colunas visíveis
   - [ ] Filtros em uma linha

2. **Tablet (768x1024):**
   - [ ] Filtros em múltiplas linhas
   - [ ] Algumas colunas ocultas (Tipo de Usuário, Data)
   - [ ] Tabela responsiva

3. **Mobile (375x667):**
   - [ ] Tabela scrollável
   - [ ] Filtros em coluna
   - [ ] Botões acessíveis

---

### TESTE 12: Validação de Dados Exibidos
**Objetivo:** Verificar se dados são exibidos corretamente

1. Verificar para cada registro:
   - [ ] Nome do usuário ou "Sistema"
   - [ ] Email do usuário (se aplicável)
   - [ ] Ação em português: "Criado", "Atualizado", "Deletado"
   - [ ] Tipo de usuário: "Usuário", "Sistema", "Webhook"
   - [ ] Descrição da ação
   - [ ] Data no formato correto (dd/mm/yyyy hh:mm)

---

### TESTE 13: Performance
**Objetivo:** Testar tempo de resposta

1. Aplicar filtros rapidamente (mudar perPage, digitar search, selecionar filtros)
2. Esperado:
   - [ ] Resposta em menos de 1 segundo
   - [ ] Sem travamentos
   - [ ] Sem múltiplas requisições (verificar Network tab F12)

---

### TESTE 14: Erros e Edge Cases
**Objetivo:** Testar comportamentos extremos

1. **Sem resultados:**
   - Filtrar por algo que não existe
   - Esperado: [ ] Mensagem "Nenhum registro encontrado"

2. **Caracteres especiais:**
   - Pesquisar por: `' " < > %`
   - Esperado: [ ] Sem erros SQL injection

3. **URL manual:**
   - Acessar: `/admin/logs?perPage=100&user_type=invalid`
   - Esperado: [ ] Valor inválido é ignorado, filtro padrão aplicado

---

## 📊 RESUMO DE TESTES

| Teste | Status | Notas |
|-------|--------|-------|
| 1. Carregamento Inicial | ⬜ |  |
| 2. Filtro perPage | ⬜ |  |
| 3. Filtro user_type | ⬜ |  |
| 4. Filtro action | ⬜ |  |
| 5. Filtro category | ⬜ |  |
| 6. Pesquisa texto | ⬜ |  |
| 7. Combinação filtros | ⬜ |  |
| 8. Paginação | ⬜ |  |
| 9. Botão Ver | ⬜ |  |
| 10. Persistência URL | ⬜ |  |
| 11. Responsividade | ⬜ |  |
| 12. Validação dados | ⬜ |  |
| 13. Performance | ⬜ |  |
| 14. Edge cases | ⬜ |  |

**Legenda:** ⬜ = Não testado | ✅ = Passou | ❌ = Falhou

---

## 🐛 SE ENCONTRAR PROBLEMAS

### Erro na tabela não atualizar:
1. Abrir Console (F12 > Console)
2. Procurar por erros JavaScript
3. Verificar Network tab para ver se requisição foi feita
4. Se 404: Verificar se rota está correta em routes/web.php

### Botão "Ver" não funciona:
1. Verificar se URL muda ao clicar
2. Se não muda: Abrir console e verificar erro
3. Se muda mas página não carrega: Verificar rota show

### Filtros não aplicados:
1. Verificar se `buildQuery()` está sendo chamado
2. Abrir Network tab (F12) e verificar URL da requisição
3. Ver se parâmetros estão sendo enviados corretamente
4. Verificar se controller está recebendo os parâmetros

### Dados incorretos:
1. Verificar banco: `SELECT COUNT(*) FROM activity_logs;`
2. Verificar se ações estão como 'created', 'updated', 'deleted'
3. Verificar se user_type estão como 'user', 'system'

---

## ✨ SUCESSO!

Se todos os 14 testes passarem, o sistema está **100% funcional** e pronto para produção! 🚀
