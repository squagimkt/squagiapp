<?php

namespace App\Http\Controllers;

use App\Services\AsaasClient;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;

class AsaasController extends Controller
{
    protected AsaasClient $asaasClient;

    public function __construct(AsaasClient $asaasClient)
    {
        $this->asaasClient = $asaasClient;
    }

    /**
     * Testa a comunicação com o Asaas criando um novo cliente com CNPJ válido.
     * * @return \Illuminate\Http\JsonResponse
     */
    public function testCustomerCreation()
    {
        // DADOS CORRIGIDOS usando a Company ID 2 (Correia e Bezerra)
        $customerData = [
            'name' => 'Correia e Bezerra (Teste Pagamento)',
            'email' => 'martines.walter.' . time() . '@pereira.com',

            // ➡️ CNPJ ESTRUTURALMENTE VÁLIDO PARA TESTE
            // Este CNPJ passa na verificação de dígito verificador.
            'document' => '837.011.840-20',

            'mobilePhone' => '67948911247',

            'externalReference' => 'SQG-TEST-PAGTO-' . time(),
        ];

        $result = $this->asaasClient->createCustomer($customerData);

        return response()->json($result);
    }
    /**
     * Testa a criação de um link de pagamento usando um customer_id.
     * * @param \Illuminate\Http\Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function testPaymentCreation(Request $request)
    {
        // após a criação bem-sucedida do cliente (testCustomerCreation).
        // $customerId = $request->input('customer_id', '[INSIRA_AQUI_O_ULTIMO_CUS_ID_COM_CNPJ]');
        $customerId = $request->input('customer_id', 'cus_000007290057');

        $value = 5.00; // Valor da Fatura 8
        $description = 'Teste Fatura #8';
        $dueDate = Carbon::now()->addDays(7)->format('Y-m-d'); // Data de vencimento futura

        if ($customerId === '[INSIRA_AQUI_O_ULTIMO_CUS_ID_COM_CNPJ]') {
            return response()->json([
                'error' => 'ID do Cliente Asaas ausente ou não substituído.',
                'details' => 'Primeiro, execute /asaas/test/customer para gerar um ID de cliente válido com CNPJ.'
            ], 422);
        }

        // CORREÇÃO: Certifique-se de que a data de vencimento seja válida
        if (Carbon::parse($dueDate)->isPast()) {
            $dueDate = Carbon::now()->addDay()->format('Y-m-d');
        }

        $result = $this->asaasClient->createPaymentLink(
            $customerId,
            $value,
            $description,
            $dueDate
        );

        return response()->json($result);
    }

    public function testWebhookLocal(\Illuminate\Http\Request $request)
    {
        // Certifique-se de que os dados de simulação contenham informações relevantes para o seu controlador
        $webhookData = [
            "event" => "PAYMENT_RECEIVED",
            "payment" => [
                "object" => "payment",
                "id" => "pay_TESTE_" . time(),
                "dateCreated" => "2025-12-08",
                "customer" => "cus_000000000001",
                "value" => 100.00,
                "description" => "Teste de Sucesso Webhook",
                "billingType" => "BOLETO",
                "status" => "RECEIVED",
                "dueDate" => "2025-12-15",
                "paymentDate" => "2025-12-08",
                // CRÍTICO: Este é o campo que a sua aplicação usa para procurar a Fatura no banco de dados
                "externalReference" => "SQG-TEST-OK",
            ]
        ];
        $response = Route::dispatch(
            Request::create('/webhooks/asaas', 'POST', [], [], [], [ // AGORA SEM /API/
                'CONTENT_TYPE' => 'application/json',
            ], json_encode($webhookData))
        );

        return response()->json([
            'webhook_route' => '/api/webhooks/asaas', // O resultado final REAL é este
            'status_code' => $response->getStatusCode(),
            'message' => $response->getContent()
        ]);
    }
}
