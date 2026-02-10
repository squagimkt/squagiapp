# Contributing to Squagi App

Obrigado por considerar contribuir para o Squagi App! 🎉

## Como Contribuir

### Reportando Bugs

1. Verifique se o bug já foi reportado nas [Issues](https://github.com/cesar587c/squagi-laravel/issues)
2. Se não, crie uma nova issue com:
   - Título claro e descritivo
   - Passos para reproduzir o problema
   - Comportamento esperado vs. atual
   - Screenshots (se aplicável)
   - Ambiente (OS, PHP version, Node version)

### Sugerindo Melhorias

1. Crie uma issue com a tag `enhancement`
2. Descreva detalhadamente sua sugestão
3. Explique por que seria útil para o projeto

### Pull Requests

1. Fork o repositório
2. Crie uma branch: `git checkout -b feature/minha-feature`
3. Faça suas alterações seguindo os padrões de código
4. Commit: `git commit -m 'feat: adiciona nova funcionalidade'`
5. Push: `git push origin feature/minha-feature`
6. Abra um Pull Request

## Padrões de Código

### PHP (Laravel)

- Siga o PSR-12
- Use type hints e return types
- Documente métodos públicos
- Escreva testes para novas features

```php
<?php

/**
 * Store a newly created user.
 *
 * @param  StoreUserRequest  $request
 * @return \Illuminate\Http\RedirectResponse
 */
public function store(StoreUserRequest $request): RedirectResponse
{
    // implementação
}
```

### TypeScript/Vue

- Use Composition API
- Defina tipos explícitos
- Use composables para lógica reutilizável
- Componentes em PascalCase

```typescript
// ✅ Bom
const { user, isAdmin } = useAuth();

// ❌ Evite
const user = computed(() => usePage().props.auth.user);
```

### Commits

Use [Conventional Commits](https://www.conventionalcommits.org/):

- `feat:` Nova funcionalidade
- `fix:` Correção de bug
- `docs:` Documentação
- `style:` Formatação
- `refactor:` Refatoração
- `test:` Testes
- `chore:` Manutenção

Exemplo:
```
feat: adiciona validação de telefone no cadastro de usuário
```

## Processo de Code Review

1. Todas as PRs passam por review
2. Testes devem passar
3. Código deve seguir os padrões
4. Documentação deve ser atualizada

## Dúvidas?

Abra uma [Discussion](https://github.com/cesar587c/squagi-laravel/discussions) ou entre em contato!
