<?php

namespace App\Services;

use App\Models\Lead;
use App\Models\User;
use App\Models\Company;
use App\Models\CompanyUser;
use App\Models\Estimate;
use App\Models\Invoice;
use App\Models\LeadStage;
use App\Events\LeadConverted;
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

                // Generate unique phone if not provided
                $phone = $lead->phone;
                if (!$phone) {
                    // Generate a unique phone number based on lead ID
                    $phone = '99999' . str_pad($lead->id, 9, '0', STR_PAD_LEFT);
                }
                $phone = substr($phone, 0, 20); // Limitar a 20 caracteres

                // 1️⃣ Criar novo User
                $user = User::create([
                    'first_name' => substr($lead->first_name, 0, 50), // Limitar a 50 caracteres
                    'last_name' => substr($lead->last_name ?? 'Cliente', 0, 50), // Limitar a 50 caracteres
                    'email' => $lead->email,
                    'phone' => $phone,
                    'role' => 'user', // Usar 'user' em vez de 'owner'
                    'status' => true,
                    'password' => bcrypt(Str::random(16)), // Senha aleatória - usuário precisará resetar
                ]);

                // 2️⃣ Criar nova Company
                $company = Company::create([
                    'name' => $lead->company_name ?? "{$lead->first_name} " . ($lead->last_name ?? 'Cliente'),
                    'email' => $lead->company_email ?? $lead->email,
                    'phone' => $lead->company_phone ?? $lead->phone ?? '',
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

                // 5.5️⃣ Cancelar orçamentos e faturas conforme as regras de conversão
                $this->cancelEstimatesAndInvoices($company->id);

                // 6️⃣ Atualizar Lead com a referência de Company
                // Also change stage to "Cliente"
                $clienteStage = LeadStage::where('name', 'Cliente')->first();
                $lead->update([
                    'company_id' => $company->id,
                    'converted' => true, // Marcar como convertido
                    'stage_id' => $clienteStage?->id, // Alterar para etapa Cliente
                ]);

                Log::info("Lead {$lead->id} convertido com sucesso em Cliente. User: {$user->id}, Company: {$company->id}, Estimates atualizados: {$estimatesUpdated}, Invoices atualizadas: {$invoicesUpdated}");

                // 7️⃣ Disparar evento LeadConverted para ativar listeners
                // Este evento ativa o HandleLeadConversion listener que deleta lembretes pendentes
                LeadConverted::dispatch($lead);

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
     * Cancela orçamentos e faturas quando um lead é convertido para cliente
     * 
     * Regras:
     * 1. Se houver uma fatura PAGA, manter apenas o orçamento que gerou essa fatura
     * 2. Cancelar ALL orçamentos com status 'pending' ou 'accepted' EXCETO o da fatura paga
     * 3. Cancelar todas as outras faturas com status diferente de 'paid'
     * 
     * @param int $companyId
     * @return void
     */
    private function cancelEstimatesAndInvoices(int $companyId): void
    {
        try {
            // 1️⃣ Procurar fatura paga
            $paidInvoice = Invoice::where('company_id', $companyId)
                ->where('status', 'paid')
                ->first();

            if ($paidInvoice) {
                // Se houver fatura paga, obter seu estimate relacionado
                $paidEstimate = Estimate::where('invoice_id', $paidInvoice->id)->first();

                // Cancelar TODOS os orçamentos com status 'pending' ou 'accepted' EXCETO o da fatura paga
                $cancelledEstimates = Estimate::where('company_id', $companyId)
                    ->whereIn('status', ['pending', 'accepted'])
                    ->when($paidEstimate, function ($query) use ($paidEstimate) {
                        $query->where('id', '!=', $paidEstimate->id);
                    })
                    ->update(['status' => 'canceled']);

                Log::info("Lead convertido: {$cancelledEstimates} orçamentos (pendentes/aceitos) foram cancelados. Apenas o orçamento vinculado à fatura paga foi mantido: {$paidInvoice->id}");
            } else {
                // Se NÃO houver fatura paga, cancelar TODOS os orçamentos com status 'pending' ou 'accepted'
                $cancelledEstimates = Estimate::where('company_id', $companyId)
                    ->whereIn('status', ['pending', 'accepted'])
                    ->update(['status' => 'canceled']);

                Log::info("Lead convertido: {$cancelledEstimates} orçamentos (pendentes/aceitos) foram cancelados (sem fatura paga)");
            }

            // 2️⃣ Cancelar todas as faturas com status diferente de 'paid'
            $cancelledInvoices = Invoice::where('company_id', $companyId)
                ->where('status', '!=', 'paid')
                ->where('status', '!=', 'canceled') // Não cancelar 2 vezes
                ->update(['status' => 'canceled']);

            Log::info("Lead convertido: {$cancelledInvoices} faturas não pagas foram canceladas");
        } catch (\Exception $e) {
            Log::error("Erro ao cancelar orçamentos e faturas na conversão: " . $e->getMessage());
        }
    }

    /**
     * Verifica se um Lead pode ser convertido
     * 
     * @param Lead $lead
     * @return array{can_convert: bool, reason: string}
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
