<?php

namespace App\Services;

use App\Models\ColabPayment;
use App\Models\ColabUserPaymentSetting;
use App\Models\ExpenseColabSetting;
use App\Models\Service;
use Illuminate\Support\Facades\Log;

class ColabPaymentService
{
    /**
     * Create a payment for a collaborator when a service is approved
     * 
     * Verifies against duplicates using service_id + user_id combination
     * Allows multiple collaborators per service, but prevents duplicate payments
     * 
     * @param int $userId - ID do designer/colaborador
     * @param int $serviceId - ID do serviço (logo ou arte)
     * @param string $serviceType - Tipo de serviço (e.g., 'logo_development', 'feed', 'story', etc)
     * @return ColabPayment|null - O pagamento criado ou null se já existia
     */
    public function createPayment($userId, $serviceId, $serviceType)
    {
        try {
            // Proteção contra duplicatas: verificar se já existe pagamento
            // com mesmo service_id E user_id
            $existingPayment = ColabPayment::where('service_id', $serviceId)
                ->where('user_id', $userId)
                ->first();

            if ($existingPayment) {
                Log::info('ColabPaymentService: Payment already exists', [
                    'user_id' => $userId,
                    'service_id' => $serviceId,
                    'existing_payment_id' => $existingPayment->id,
                ]);
                return null;
            }

            // Buscar o serviço para obter detalhes adicionais
            $service = Service::find($serviceId);
            if (!$service) {
                Log::error('ColabPaymentService: Service not found', [
                    'service_id' => $serviceId,
                ]);
                throw new \Exception("Service with ID {$serviceId} not found");
            }

            // Calcular o valor da comissão (passando o serviço completo para acesso aos detalhes)
            $value = $this->calculateCommission($userId, $serviceType, $service);

            // Criar o novo pagamento
            $payment = ColabPayment::create([
                'user_id' => $userId,
                'service_id' => $serviceId,
                'value' => $value,
                'status' => 'pending',
            ]);

            Log::info('ColabPaymentService: Payment created successfully', [
                'user_id' => $userId,
                'service_id' => $serviceId,
                'service_type' => $serviceType,
                'value' => $value,
                'payment_id' => $payment->id,
            ]);

            return $payment;
        } catch (\Throwable $e) {
            Log::error('ColabPaymentService: Error creating payment', [
                'user_id' => $userId,
                'service_id' => $serviceId,
                'service_type' => $serviceType,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);
            throw $e;
        }
    }

    /**
     * Calculate commission based on user's individual settings or global settings
     * 
     * Priority:
     * 1. Check for individual ColabUserPaymentSetting
     * 2. If not found, use global ExpenseColabSetting
     * 
     * Special handling for 'custom' type:
     * - Multiplies the commission value by service_arts.art_quantity (defaults to 1)
     * 
     * @param int $userId - ID do designer/colaborador
     * @param string $serviceType - Tipo de serviço (e.g., 'logo_development', 'feed', etc)
     * @param Service $service - O serviço completo para obter detalhes adicionais
     * @return float|int - Valor da comissão
     */
    private function calculateCommission($userId, $serviceType, Service $service)
    {
        // Mapear serviceType para o campo correspondente na tabela
        $fieldMap = [
            // Logo types
            'logo_development' => 'logo_development',
            'development' => 'logo_development',
            'logo_vectorization' => 'logo_vectorization',
            'vectorization' => 'logo_vectorization',
            
            // Art types
            'feed' => 'art_feed',
            'art_feed' => 'art_feed',
            'story' => 'art_story',
            'art_story' => 'art_story',
            'feed_story' => 'art_feed_story',
            'art_feed_story' => 'art_feed_story',
            'custom' => 'art_custom',
            'art_custom' => 'art_custom',
        ];

        // Get the field name
        $fieldName = $fieldMap[$serviceType] ?? null;

        if (!$fieldName) {
            Log::warning('ColabPaymentService: Unknown service type', [
                'service_type' => $serviceType,
            ]);
            return 0;
        }

        // Try to get individual user settings
        $userSettings = ColabUserPaymentSetting::where('user_id', $userId)->first();

        if ($userSettings && $userSettings->{$fieldName} > 0) {
            $baseValue = (float) $userSettings->{$fieldName};
            Log::info('ColabPaymentService: Using individual user settings', [
                'user_id' => $userId,
                'service_type' => $serviceType,
                'field' => $fieldName,
                'base_value' => $baseValue,
            ]);
        } else {
            // Fall back to global settings
            $globalSettings = ExpenseColabSetting::first();

            if ($globalSettings && $globalSettings->{$fieldName} > 0) {
                $baseValue = (float) $globalSettings->{$fieldName};
                Log::info('ColabPaymentService: Using global settings', [
                    'user_id' => $userId,
                    'service_type' => $serviceType,
                    'field' => $fieldName,
                    'base_value' => $baseValue,
                ]);
            } else {
                Log::warning('ColabPaymentService: No commission value found', [
                    'user_id' => $userId,
                    'service_type' => $serviceType,
                    'field' => $fieldName,
                ]);
                return 0;
            }
        }

        // Special handling for custom arts: multiply by art_quantity
        if (in_array($serviceType, ['custom', 'art_custom'])) {
            $artDetails = $service->artDetails;
            if ($artDetails) {
                $quantity = $artDetails->art_quantity ?? 1;
                $finalValue = $baseValue * $quantity;
                
                Log::info('ColabPaymentService: Custom art calculation', [
                    'user_id' => $userId,
                    'service_id' => $service->id,
                    'base_value' => $baseValue,
                    'quantity' => $quantity,
                    'final_value' => $finalValue,
                ]);
                
                return $finalValue;
            }
        }

        return $baseValue;
    }
}
