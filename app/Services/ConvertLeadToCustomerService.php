<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Estimate;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class ConvertLeadToCustomerService
{
    /**
     * Converte um Lead em Cliente (User + Company) quando fatura é paga
     * 
     * @param Lead $lead
     * @return bool
     */
    public function convert(Lead $lead): bool
    {
        try {
            return DB::transaction(function () use ($lead) {
                if (!$lead->email || !$lead->first_name) {
                    Log::warning("Lead {$lead->id} não possui email ou first_name. Conversão cancelada.");
                    return false;
                }

                // 1️⃣ Criar novo User
                $user = User::create([
                    'first_name' => substr($lead->first_name, 0, 50), // Limitar a 50 caracteres
                    'last_name' => substr($lead->last_name ?? 'Cliente', 0, 50), // Limitar a 50 caracteres
                    'email' => $lead->email,
                    'phone' => substr($lead->whatsapp ?? '00000000000', 0, 20), // Limitar e fornecer valor padrão
                    'role' => 'user', // Usar 'user' em vez de 'owner'
                    'status' => true,
                    'password' => bcrypt(Str::random(16)), // Senha aleatória - usuário precisará resetar
                ]);

                // 2️⃣ Criar nova Company
                $company = Company::create([
                    'name' => $lead->company_name ?? "{$lead->first_name} " . ($lead->last_name ?? 'Cliente'),
                    'email' => $lead->company_email ?? $lead->email,
                    'phone' => $lead->company_phone ?? $lead->whatsapp ?? '',
                    'document' => $lead->company_document ?? '',
                    'niche' => $lead->company_niche ?? 'Não definido',
                    'country' => $lead->company_country ?? 'BR',
                    'state' => $lead->company_state ?? '',
                    'city' => $lead->company_city ?? '',
                    'website' => '',
                    'status' => 1,
                ]);

                // 3️⃣ Vincular User à Company
                CompanyUser::create([
                    'user_id' => $user->id,
                    'company_id' => $company->id,
                    'role' => 'owner',
                    'status' => true,
                ]);

                // 4️⃣ Vincular Estimates do Lead à Company
                $estimatesUpdated = Estimate::where('lead_id', $lead->id)
                    ->update([
                        'company_id' => $company->id,
                    ]);

                // 5️⃣ Vincular Invoices do Lead à Company
                $invoicesUpdated = Invoice::where('lead_id', $lead->id)
                    ->update([
                        'company_id' => $company->id,
                    ]);

                // 6️⃣ Atualizar Lead com a referência de Company
                $lead->update([
                    'company_id' => $company->id,
                    'full_data_filled' => true, // Marcar como convertido
                ]);

                Log::info("Lead {$lead->id} convertido com sucesso em Cliente. User: {$user->id}, Company: {$company->id}, Estimates atualizados: {$estimatesUpdated}, Invoices atualizadas: {$invoicesUpdated}");

                return true;
            });
        } catch (\Exception $e) {
            Log::error("Erro ao converter Lead {$lead->id} em Cliente: " . $e->getMessage(), [
                'exception' => $e
            ]);
            return false;
        }
    }

    /**
     * Verifica se um Lead pode ser convertido
     * 
     * @param Lead $lead
     * @return array ['can_convert' => bool, 'reason' => string]
     */
    public function canConvert(Lead $lead): array
    {
        if (!$lead->email) {
            return ['can_convert' => false, 'reason' => 'Lead não possui email'];
        }

        if (!$lead->first_name) {
            return ['can_convert' => false, 'reason' => 'Lead não possui nome'];
        }

        // Verificar se email já existe em users ou companies
        if (User::whereRaw('LOWER(email) = ?', [strtolower($lead->email)])->exists()) {
            return ['can_convert' => false, 'reason' => 'Email já está registrado em usuários'];
        }

        if (Company::whereRaw('LOWER(email) = ?', [strtolower($lead->email)])->exists()) {
            return ['can_convert' => false, 'reason' => 'Email já está registrado em empresas'];
        }

        return ['can_convert' => true, 'reason' => 'Lead pode ser convertido'];
    }
}
