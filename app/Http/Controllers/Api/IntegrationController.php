<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ApiToken;
use App\Models\Lead;
use App\Models\LeadStage;
use App\Models\LeadSource;
use App\Models\Note;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class IntegrationController extends Controller
{
    /**
     * Get all API tokens for the authenticated user
     */
    public function getTokens(Request $request): JsonResponse
    {
        Log::info('IntegrationController::getTokens called', [
            'user_id' => $request->user()?->id
        ]);

        $tokens = $request->user()
            ->apiTokens()
            ->select(['id', 'title', 'token', 'last_used_at', 'created_at'])
            ->orderBy('created_at', 'desc')
            ->get();

        return response()->json($tokens);
    }

    /**
     * Create a new API token for the authenticated user
     */
    public function createToken(Request $request): JsonResponse
    {
        Log::info('IntegrationController::createToken called', [
            'user_id' => $request->user()?->id,
            'request_data' => $request->all()
        ]);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:255'],
        ]);

        Log::info('Validation passed', ['validated' => $validated]);

        $token = new ApiToken([
            'title' => $validated['title'],
            'token' => ApiToken::generateToken(),
        ]);

        Log::info('Token created before save', [
            'title' => $token->title,
            'token' => substr($token->token, 0, 20) . '...'
        ]);

        $request->user()->apiTokens()->save($token);

        Log::info('Token saved successfully', ['token_id' => $token->id]);

        return response()->json($token, 201);
    }

    /**
     * Delete an API token
     */
    public function deleteToken(Request $request, ApiToken $token): JsonResponse
    {
        // Verificar se o token pertence ao usuário autenticado
        if ($token->user_id !== $request->user()->id) {
            return response()->json(['message' => 'Não autorizado'], 403);
        }

        $token->delete();

        return response()->json(['message' => 'Token removido com sucesso']);
    }

    /**
     * Update last_used_at of a token when it's used
     */
    public function updateTokenUsage(ApiToken $token): JsonResponse
    {
        $token->update(['last_used_at' => now()]);
        return response()->json(['message' => 'Token atualizado']);
    }

    /**
     * Create a new lead via API token or update existing
     * 
     * If a lead with the same email or phone already exists, it will be updated
     * with the new notes and request_cost information.
     * 
     * Request body:
     * {
     *   "name": "João",
     *   "last_name": "Silva",
     *   "email": "joao@example.com",
     *   "phone": "+55 11 999999999",
     *   "sources": "API",
     *   "notes": "Lead from integration",
     *   "request_cost": 10.00
     * }
     */
    public function createLead(Request $request): JsonResponse
    {
        Log::info('IntegrationController::createLead called via API token', [
            'user_id' => $request->user()?->id,
            'request_data' => $request->except(['email', 'phone']) // Don't log sensitive data
        ]);

        try {
            // Validate request
            $validated = $request->validate([
                'name' => ['required', 'string', 'min:2', 'max:255'],
                'last_name' => ['nullable', 'string', 'max:255'],
                'email' => ['nullable', 'email', 'max:255'],
                'phone' => ['nullable', 'string', 'max:20'],
                'source_id' => ['nullable', 'integer', 'exists:lead_sources,id'],
                'notes' => ['nullable', 'string'],
                'request_cost' => ['nullable', 'numeric', 'min:0'],
            ]);

            // Validate that at least email or phone is provided
            if (empty($validated['email']) && empty($validated['phone'])) {
                return response()->json([
                    'error' => 'At least one of email or phone is required.'
                ], 422);
            }

            // Check if lead already exists by email or phone
            $existingLead = Lead::query()
                ->where(function ($query) use ($validated) {
                    if (!empty($validated['email'])) {
                        $query->orWhere('email', $validated['email']);
                    }
                    if (!empty($validated['phone'])) {
                        $query->orWhere('phone', $validated['phone']);
                    }
                })
                ->first();

            // If lead exists, update it with new notes and request_cost
            if ($existingLead) {
                Log::info('Lead already exists, updating with new information', [
                    'lead_id' => $existingLead->id,
                    'email' => $validated['email'] ?? null,
                    'phone' => $validated['phone'] ?? null
                ]);

                // Build note content
                $noteContent = '';
                if (!empty($validated['notes'])) {
                    $noteContent = $validated['notes'];
                }

                // Add request_cost information to note if provided
                if (!empty($validated['request_cost'])) {
                    if (!empty($noteContent)) {
                        $noteContent .= "\n\n";
                    }
                    $noteContent .= "Custo adicional por este lead: R\$ " . number_format($validated['request_cost'], 2, ',', '.');
                }

                // Create/add note if there's content
                if (!empty($noteContent)) {
                    $note = Note::create([
                        'lead_id' => $existingLead->id,
                        'user_id' => $request->user()->id,
                        'description' => $noteContent,
                    ]);

                    Log::info('Note added to existing lead', [
                        'lead_id' => $existingLead->id,
                        'note_id' => $note->id
                    ]);
                }

                // Update token usage
                $token = ApiToken::where('token', $request->bearerToken())->first();
                if ($token) {
                    $token->update(['last_used_at' => now()]);
                }

                return response()->json([
                    'id' => $existingLead->id,
                    'name' => $existingLead->first_name,
                    'last_name' => $existingLead->last_name,
                    'email' => $existingLead->email,
                    'phone' => $existingLead->phone,
                    'stage' => $existingLead->stage->name ?? 'Lead',
                    'source' => $existingLead->source->name ?? 'API',
                    'updated_at' => $existingLead->updated_at,
                    'message' => 'Lead atualizado com sucesso'
                ], 200);
            }

            // Process name and last_name for new lead
            $firstName = $validated['name'];
            $lastName = $validated['last_name'] ?? null;

            // If last_name is not provided and name contains two words, split it
            if (empty($lastName) && str_contains($firstName, ' ')) {
                $nameParts = explode(' ', trim($firstName));
                $firstName = $this->capitalizeWords($nameParts[0]);
                $lastName = $this->capitalizeWords($nameParts[1]);
            } else {
                $firstName = $this->capitalizeWords($firstName);
                $lastName = $lastName ? $this->capitalizeWords($lastName) : '';
            }

            // Get or create Lead stage (default for API leads)
            $leadStage = LeadStage::where('name', 'Lead')->first();
            if (!$leadStage) {
                Log::warning('Lead stage not found, creating default');
                $leadStage = LeadStage::create(['name' => 'Lead', 'position' => 1]);
            }

            // Determine which source to use (provided source_id or default API source)
            $sourceId = $validated['source_id'] ?? null;
            if (!$sourceId) {
                // Get or create API lead source as default
                $apiSource = LeadSource::where('name', 'API')->first();
                if (!$apiSource) {
                    Log::info('API source not found, creating');
                    $apiSource = LeadSource::create(['name' => 'API']);
                }
                $sourceId = $apiSource->id;
            }

            // Create the lead
            $leadData = [
                'first_name' => $firstName,
                'last_name' => $lastName,
                'email' => $validated['email'] ?? null,
                'phone' => $validated['phone'] ?? null,
                'stage_id' => $leadStage->id,
                'source_id' => $sourceId,
                'lead_cost' => $validated['request_cost'] ?? null,
            ];

            $lead = Lead::create($leadData);

            Log::info('Lead created successfully via API token', [
                'lead_id' => $lead->id,
                'user_id' => $request->user()->id
            ]);

            // Create associated note if provided
            if (!empty($validated['notes'])) {
                $noteContent = $validated['notes'];

                // Add request_cost information to note if provided
                if (!empty($validated['request_cost'])) {
                    $noteContent .= "\n\nCusto adicional por este lead: R\$ " . number_format($validated['request_cost'], 2, ',', '.');
                }

                $note = Note::create([
                    'lead_id' => $lead->id,
                    'user_id' => $request->user()->id,
                    'description' => $noteContent,
                ]);

                Log::info('Note created for lead', [
                    'lead_id' => $lead->id,
                    'note_id' => $note->id
                ]);
            }

            // Update token usage
            $token = ApiToken::where('token', $request->bearerToken())->first();
            if ($token) {
                $token->update(['last_used_at' => now()]);
            }

            return response()->json([
                'id' => $lead->id,
                'name' => $lead->first_name,
                'last_name' => $lead->last_name,
                'email' => $lead->email,
                'phone' => $lead->phone,
                'stage' => $lead->stage->name ?? 'Lead',
                'source' => $lead->source->name ?? 'API',
                'created_at' => $lead->created_at,
                'message' => 'Lead criado com sucesso'
            ], 200);

        } catch (\Illuminate\Validation\ValidationException $e) {
            Log::warning('Validation failed for lead creation', [
                'errors' => $e->errors()
            ]);
            return response()->json([
                'error' => 'Validation failed',
                'messages' => $e->errors()
            ], 422);
        } catch (\Exception $e) {
            Log::error('Error creating lead via API token', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            // Don't expose internal error details in production
            $message = config('app.debug') ? $e->getMessage() : 'An error occurred while processing your request.';
            
            return response()->json([
                'error' => 'Failed to create lead',
                'message' => $message
            ], 500);
        }
    }

    /**
     * Capitalize first letter of each word
     */
    private function capitalizeWords(string $text): string
    {
        // Convert to lowercase first
        $text = strtolower(trim($text));
        
        // Capitalize first letter of each word
        return ucwords($text);
    }
}
