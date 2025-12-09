# AI Coding Agent Instructions for `squagi-laravel`

## Project Overview
This project is a Laravel-based backend application. It integrates with external services like Asaas for payment processing and follows Laravel conventions with some project-specific patterns. The codebase is structured to support modularity and maintainability.

### Key Components
- **Controllers**: Handle HTTP requests and delegate logic to services (e.g., `AsaasController`).
- **Services**: Encapsulate business logic and external API interactions (e.g., `AsaasClient`).
- **Models**: Represent database entities and relationships.
- **Requests**: Centralized validation logic using Laravel Form Requests.

### External Dependencies
- **Asaas API**: Used for customer and payment management. Example usage can be found in `AsaasController`.
- **Composer Packages**: Managed via `composer.json`.
- **Node.js Modules**: Managed via `package.json` for frontend assets.

## Developer Workflows

### Build and Serve
- Install dependencies: `composer install` and `npm install`
- Build assets: `npm run dev` (for development) or `npm run build` (for production)
- Start the server: `php artisan serve`

### Testing
- Run PHPUnit tests: `php artisan test`
- Test specific files: `php artisan test --filter=TestClassName`

### Debugging
- Use `dd()` or `dump()` for debugging variables.
- Log messages using Laravel's `Log` facade.

## Project-Specific Conventions

### Validation
- Use Form Requests for validation. Example:
  ```php
  public function rules(): array
  {
      return [
          'first_name' => ['required', 'string', 'max:255'],
          'email' => ['nullable', 'email', 'unique:users'],
          'password' => ['required', 'string', 'min:6'],
      ];
  }
  ```

### API Integration
- Use service classes for external API calls. Example:
  ```php
  $result = $this->asaasClient->createPayment($paymentData);
  ```

### Error Handling
- Return JSON responses for errors in API endpoints. Example:
  ```php
  return response()->json(['error' => 'Message'], 422);
  ```

## Key Files and Directories
- `app/Http/Controllers/`: Contains controllers like `AsaasController`.
- `app/Services/`: Contains service classes like `AsaasClient`.
- `routes/web.php`: Defines web routes.
- `routes/api.php`: Defines API routes.
- `tests/`: Contains test cases.

## Notes for AI Agents
- Follow Laravel conventions unless specified otherwise.
- Ensure API calls are mocked in tests to avoid hitting real endpoints.
- Maintain PSR-12 coding standards.
- Document any new patterns introduced in the codebase.

---

Feel free to update this file as the project evolves.