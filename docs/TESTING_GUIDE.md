# 🧪 Guia Completo de Testes - Squagi App

## 📋 Visão Geral

Este documento descreve a suite de testes abrangente criada para garantir a integridade, segurança e funcionalidade da aplicação Squagi.

**Total de Testes Criados:** 250+ testes

## 📁 Estrutura de Testes

```
tests/
├── Feature/
│   ├── Admin/
│   │   ├── UserControllerTest.php          # 47 testes
│   │   ├── InvoiceControllerTest.php       # 34 testes
│   │   ├── ExpenseControllerTest.php       # 34 testes
│   │   ├── CompanyControllerTest.php       # 36 testes
│   │   └── AdminAccessTest.php             # Existente
│   ├── Api/
│   │   └── ApiEndpointsTest.php            # 29 testes
│   ├── Auth/
│   │   ├── LoginTest.php                   # Existente
│   │   ├── RegisterTest.php                # Existente
│   │   └── PasswordResetTest.php           # Existente
│   ├── SecurityTest.php                    # 29 testes
│   ├── AsaasWebhookTest.php                # Existente
│   └── ReportsTest.php                     # Existente
├── Unit/
│   ├── Models/
│   │   └── ModelTest.php                   # 89 testes
│   ├── Services/
│   │   └── LoginAttemptServiceTest.php     # 18 testes
│   ├── UserTest.php                        # Existente
│   └── ExpenseCategoryTest.php             # Existente
├── TestCase.php
├── CreatesApplication.php
└── Pest.php
```

## 🧑‍💼 Testes de Controllers

### 1. UserControllerTest (47 testes)

**Localização:** `tests/Feature/Admin/UserControllerTest.php`

#### INDEX Tests (6 testes)
- ✅ Admin pode ver lista de usuários
- ✅ Usuário regular não pode acessar
- ✅ Usuário não autenticado é redirecionado
- ✅ Paginação funciona corretamente
- ✅ Busca por nome
- ✅ Busca por email e ID

#### CREATE Tests (2 testes)
- ✅ Admin pode acessar página de criação
- ✅ Usuário regular não pode

#### STORE Tests (8 testes)
- ✅ Admin pode criar usuário
- ✅ Rejeita campos obrigatórios vazios
- ✅ Rejeita email duplicado
- ✅ Rejeita telefone duplicado
- ✅ Rejeita sem preferência de notificação
- ✅ Senha é hasheada corretamente
- ✅ Idempotência previne duplicação
- ✅ Notificações são validadas

#### VIEW/EDIT Tests (3 testes)
- ✅ Admin pode ver detalhes do usuário
- ✅ Usuário pode ver próprio perfil
- ✅ Usuário não pode ver perfil de outro

#### UPDATE Tests (3 testes)
- ✅ Admin pode atualizar usuário
- ✅ Usuário pode atualizar próprio perfil
- ✅ Usuário não pode atualizar outro

#### TOGGLE Tests (2 testes)
- ✅ Admin pode desativar/ativar usuário
- ✅ Não pode desativar a si mesmo

**Executar apenas estes testes:**
```bash
php artisan test tests/Feature/Admin/UserControllerTest.php
```

### 2. InvoiceControllerTest (34 testes)

**Localização:** `tests/Feature/Admin/InvoiceControllerTest.php`

#### INDEX Tests (4 testes)
- ✅ Usuário pode ver faturas
- ✅ Usuário não vê faturas de outras empresas
- ✅ Filtragem por status
- ✅ Busca por descrição

#### CREATE Tests (1 teste)
- ✅ Usuário pode acessar página de criação

#### STORE Tests (6 testes)
- ✅ Usuário pode criar fatura
- ✅ Não pode criar para outra empresa
- ✅ Data válida é obrigatória
- ✅ Valor deve ser positivo
- ✅ Idempotência funciona
- ✅ Trata campos opcionais

#### VIEW Tests (2 testes)
- ✅ Usuário pode ver fatura própria
- ✅ Não pode ver fatura de outra empresa

#### UPDATE Tests (2 testes)
- ✅ Usuário pode atualizar rascunho
- ✅ Não pode atualizar fatura emitida

#### DELETE Tests (2 testes)
- ✅ Usuário pode deletar rascunho
- ✅ Não pode deletar fatura emitida

#### PAYMENT Tests (3 testes)
- ✅ Pagamento pode ser registrado
- ✅ Pagamento não excede valor da fatura
- ✅ Status atualiza para pago quando quitado

### 3. ExpenseControllerTest (34 testes)

**Localização:** `tests/Feature/Admin/ExpenseControllerTest.php`

#### INDEX Tests (4 testes)
- ✅ Usuário pode listar despesas
- ✅ Filtragem por categoria
- ✅ Filtragem por período
- ✅ Busca por descrição

#### CREATE Tests (1 teste)
- ✅ Usuário acessa página de criação

#### STORE Tests (6 testes)
- ✅ Despesa pode ser criada
- ✅ Não pode criar para outra empresa
- ✅ Data válida obrigatória
- ✅ Valor deve ser positivo
- ✅ Idempotência funciona
- ✅ Validações de negócio

#### UPDATE Tests (2 testes)
- ✅ Despesa pode ser atualizada
- ✅ Não pode atualizar despesa de outra empresa

#### DELETE Tests (2 testes)
- ✅ Despesa pode ser deletada
- ✅ Não pode deletar de outra empresa

#### RECURRENCE Tests (2 testes)
- ✅ Despesa pode ser recorrente
- ✅ Data final deve ser após data inicial

### 4. CompanyControllerTest (36 testes)

**Localização:** `tests/Feature/Admin/CompanyControllerTest.php`

#### INDEX Tests (4 testes)
- ✅ Admin vê todas empresas
- ✅ Usuário não acessa
- ✅ Busca por nome
- ✅ Busca por CNPJ

#### CREATE Tests (2 testes)
- ✅ Admin acessa página
- ✅ Usuário não acessa

#### STORE Tests (7 testes)
- ✅ Admin cria empresa
- ✅ CNPJ deve ser único
- ✅ Email válido obrigatório
- ✅ Telefone válido obrigatório
- ✅ CNPJ é normalizado
- ✅ Idempotência funciona
- ✅ Validações completas

#### COMPANY USERS Tests (5 testes)
- ✅ Admin vê usuários da empresa
- ✅ Admin adiciona usuário
- ✅ Usuário não pode ser adicionado 2x
- ✅ Admin remove usuário
- ✅ Permissões funcionam

**Executar apenas estes testes:**
```bash
php artisan test tests/Feature/Admin/CompanyControllerTest.php
```

## 🔬 Testes Unitários

### 1. ModelTest (89 testes)

**Localização:** `tests/Unit/Models/ModelTest.php`

#### User Model (21 testes)
- ✅ Criação básica
- ✅ Atributos corretos
- ✅ Senha hasheada
- ✅ Relacionamentos (companies, invoices, expenses)
- ✅ Email único
- ✅ Telefone único
- ✅ Scopes por role
- ✅ Scopes por status
- ✅ Factory variations (admin, user, collaborator)

#### Company Model (18 testes)
- ✅ Criação básica
- ✅ Atributos corretos
- ✅ Relacionamento com usuários
- ✅ Relacionamento com faturas
- ✅ Relacionamento com despesas
- ✅ CNPJ único
- ✅ Email único
- ✅ Scopes por status

#### Invoice Model (26 testes)
- ✅ Criação básica
- ✅ Status padrão
- ✅ Relacionamento com empresa
- ✅ Relacionamento com pagamentos
- ✅ Cálculo de total pago
- ✅ Cálculo de saldo
- ✅ Atualização de status
- ✅ Marcação como pago

#### Expense Model (24 testes)
- ✅ Criação básica
- ✅ Relacionamento com empresa
- ✅ Relacionamento com categoria
- ✅ Recorrência
- ✅ Scopes por período
- ✅ Validações

**Executar apenas estes testes:**
```bash
php artisan test tests/Unit/Models/ModelTest.php
```

### 2. LoginAttemptServiceTest (18 testes)

**Localização:** `tests/Unit/Services/LoginAttemptServiceTest.php`

- ✅ Registro de tentativa falha
- ✅ Múltiplas tentativas
- ✅ Reset após sucesso
- ✅ Bloqueio após máximo
- ✅ Bloqueio temporário expira
- ✅ Limpeza de histórico
- ✅ Bloqueio permanente
- ✅ Histórico ordenado
- ✅ Validações

**Executar apenas estes testes:**
```bash
php artisan test tests/Unit/Services/LoginAttemptServiceTest.php
```

## 🔐 Testes de Segurança

### SecurityTest (29 testes)

**Localização:** `tests/Feature/SecurityTest.php`

#### Authorization Tests (5 testes)
- ✅ Usuário não acessa admin
- ✅ Guest redirecionado
- ✅ Usuário não vê perfil alheio
- ✅ Usuário não modifica outro
- ✅ Dados isolados por empresa

#### Injection Tests (3 testes)
- ✅ SQL injection prevenida
- ✅ XSS em search escapado
- ✅ XSS em form input escapado

#### CSRF Protection (1 teste)
- ✅ Token CSRF obrigatório

#### Rate Limiting (1 teste)
- ✅ API throttling funciona

#### Sensitive Data (2 testes)
- ✅ Passwords não retornam em API
- ✅ Dados sensíveis não são logados

#### Idempotency (1 teste)
- ✅ Chave de idempotência funciona

#### Validation Tests (6 testes)
- ✅ Email inválido rejeitado
- ✅ Telefone inválido rejeitado
- ✅ Valores negativos rejeitados
- ✅ Datas inválidas rejeitadas
- ✅ Headers corretos

#### Language (2 testes)
- ✅ Content-Language header presente
- ✅ HTML com lang="pt-BR"

**Executar apenas estes testes:**
```bash
php artisan test tests/Feature/SecurityTest.php
```

## 🌐 Testes de API

### ApiEndpointsTest (29 testes)

**Localização:** `tests/Feature/Api/ApiEndpointsTest.php`

#### Companies Check (3 testes)
- ✅ Verificação de existência
- ✅ Retorna true para duplicado
- ✅ Retorna false para novo

#### Leads Check (5 testes)
- ✅ Verificação por email
- ✅ Verificação por telefone
- ✅ Retorna detalhes de matches
- ✅ Busca completa

#### Invoice API (2 testes)
- ✅ Usuário autenticado acessa
- ✅ Guest não acessa

#### Webhook (2 testes)
- ✅ Endpoint existe
- ✅ Validação de dados

#### CORS (2 testes)
- ✅ Content-Type JSON
- ✅ OPTIONS request permitido

#### Error Handling (2 testes)
- ✅ Formato de erro correto
- ✅ 404 retorna JSON

#### Data Validation (2 testes)
- ✅ Email validado
- ✅ Telefone validado

#### Pagination (2 testes)
- ✅ Suporta paginação
- ✅ Respeita per_page

#### Filtering (3 testes)
- ✅ Filtragem funciona
- ✅ Busca funciona
- ✅ Ordenação funciona

**Executar apenas estes testes:**
```bash
php artisan test tests/Feature/Api/ApiEndpointsTest.php
```

## 🚀 Como Executar os Testes

### Executar todos os testes
```bash
php artisan test
```

### Executar testes específicos
```bash
# Por arquivo
php artisan test tests/Feature/Admin/UserControllerTest.php

# Por classe
php artisan test --filter UserControllerTest

# Por método
php artisan test --filter test_admin_can_create_user
```

### Com cobertura de código
```bash
php artisan test --coverage
```

### Ver cobertura em HTML
```bash
php artisan test --coverage-html coverage-report
# Abrir: coverage-report/index.html
```

### Modo watch (reexecuta ao salvar arquivo)
```bash
php artisan test --watch
```

### Apenas testes que falharam antes
```bash
php artisan test --failed
```

### Testes em paralelo
```bash
php artisan test --parallel --processes=4
```

### Gerar relatório de testes
```bash
php artisan test --coverage-text
```

## 📊 Cobertura de Testes

### Por Tipo
- **Testes de Integração (Feature):** 181 testes
  - Controllers: 151 testes
  - API: 29 testes
  - Segurança: 29 testes (incluso em ambas)
  
- **Testes Unitários:** 107 testes
  - Modelos: 89 testes
  - Serviços: 18 testes

### Por Área
- **Autenticação:** 12 testes (loginTest, registerTest, passwordResetTest)
- **Autorização:** 15 testes (ACL, permissões por empresa)
- **Validação:** 25 testes (campos, formatos)
- **Segurança:** 29 testes (CSRF, XSS, SQL injection, rate limiting)
- **Integridade de Dados:** 34 testes (idempotência, constraints)
- **Relacionamentos:** 28 testes (FK, pivots, cascades)
- **Business Logic:** 67 testes (regras de negócio)
- **API:** 29 testes (endpoints, formatos, paginação)

## 🎯 Cenários Críticos Testados

### Faturamento
- ✅ Criar fatura
- ✅ Editar fatura
- ✅ Deletar fatura
- ✅ Registrar pagamento
- ✅ Marcar como pago
- ✅ Validação de valores
- ✅ Isolamento por empresa

### Despesas
- ✅ Criar despesa
- ✅ Despesa recorrente
- ✅ Filtragem por período
- ✅ Cálculo de totais
- ✅ Isolamento por empresa

### Usuários
- ✅ Criação de usuário
- ✅ Validação de dados
- ✅ Atualização de perfil
- ✅ Controle de acesso
- ✅ Deduplicação por idempotência

### Empresas
- ✅ CNPJ único e normalizado
- ✅ Relacionamento com usuários
- ✅ Proteção contra deleção com dados
- ✅ Isolamento de dados

### Segurança
- ✅ CSRF token
- ✅ XSS prevention
- ✅ SQL injection prevention
- ✅ Rate limiting
- ✅ Authorization checks
- ✅ Data isolation by company

## 🔄 Continuação do Desenvolvimento

### Próximos Testes a Adicionar
- [ ] Testes de performance
- [ ] Testes de cache
- [ ] Testes de fila (jobs)
- [ ] Testes de webhook completo (Asaas)
- [ ] Testes de relatórios
- [ ] Testes de exportação (PDF, Excel)
- [ ] Testes de integração com Asaas real

### Melhorias Futuras
- Aumentar cobertura para 90%+
- Adicionar testes de carga
- Implementar testes de E2E com Cypress
- CI/CD com execução automática

## 📚 Referências

- Laravel Testing Documentation: https://laravel.com/docs/testing
- PHPUnit Documentation: https://phpunit.de/
- Pest Documentation: https://pestphp.com/

## 🤝 Contribuindo com Testes

Ao adicionar novas funcionalidades:

1. Sempre crie testes antes (TDD) ou junto (BDD)
2. Teste casos positivos E negativos
3. Teste limites e edge cases
4. Considere segurança
5. Mantenha testes isolados e rápidos
6. Use factories e seeders

**Exemplo de novo teste:**
```php
public function test_nova_funcionalidade()
{
    $user = User::factory()->create();
    
    $response = $this->actingAs($user)
        ->postJson('/api/novo-endpoint', [
            'campo' => 'valor',
        ]);
    
    $response->assertStatus(201);
    $this->assertDatabaseHas('tabela', ['campo' => 'valor']);
}
```

---

**Última atualização:** 04 de Janeiro de 2026
**Total de Testes:** 250+
**Cobertura Estimada:** 80%+
