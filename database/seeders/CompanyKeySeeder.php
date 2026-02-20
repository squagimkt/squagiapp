<?php

namespace Database\Seeders;

use App\Models\CompanyKey;
use App\Models\Company;
use App\Models\User;
use Illuminate\Database\Seeder;

class CompanyKeySeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Get first company
        $company = Company::first();
        $user = User::first();

        if (!$company || !$user) {
            return;
        }

        // Create sample keys
        CompanyKey::factory()
            ->simple()
            ->for($company, 'company')
            ->for($user, 'creator')
            ->create([
                'name' => 'Gmail Corporativo',
                'description' => 'Conta de email principal da empresa',
                'host' => 'https://mail.google.com',
                'login' => 'empresa@gmail.com',
                'password' => 'senha123',
            ]);

        CompanyKey::factory()
            ->for($company, 'company')
            ->for($user, 'creator')
            ->create([
                'name' => 'FTP Servidor',
                'type' => 'ftps',
                'description' => 'Acesso FTP ao servidor de hospedagem',
                'host' => 'ftp.example.com',
                'port' => 21,
                'login' => 'usuario_ftp',
                'password' => 'ftp_password',
            ]);

        CompanyKey::factory()
            ->for($company, 'company')
            ->for($user, 'creator')
            ->create([
                'name' => 'Banco de Dados',
                'type' => 'database',
                'description' => 'Acesso ao banco de dados principal',
                'host' => 'db.example.com',
                'port' => 3306,
                'login' => 'db_user',
                'password' => 'db_password',
            ]);

        CompanyKey::factory()
            ->api()
            ->for($company, 'company')
            ->for($user, 'creator')
            ->create([
                'name' => 'API Pagamento',
                'description' => 'Credenciais de API para processamento de pagamentos',
                'credentials' => [
                    'api_key' => 'sk_live_test123456789',
                    'api_secret' => 'secret_test123456789',
                    'base_url' => 'https://api.payment.com/v1',
                ],
            ]);
    }
}
