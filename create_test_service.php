<?php
// Connect directly to MySQL
$conn = new PDO('mysql:host=localhost;dbname=squagi', 'root', '');

// Get first company
$company = $conn->query("SELECT id, name FROM companies LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$user = $conn->query("SELECT id FROM users WHERE role = 'admin' LIMIT 1")->fetch(PDO::FETCH_ASSOC);

if (!$company || !$user) {
    echo "Error: Company or admin user not found\n";
    exit(1);
}

// Create service
$stmt = $conn->prepare("INSERT INTO services (company_id, user_id, collaborator_id, type, status, credits_spent, created_at, updated_at) VALUES (?, ?, NULL, 'logo', 'pending', 0, NOW(), NOW())");
$stmt->execute([$company['id'], $user['id']]);
$service_id = $conn->lastInsertId();

// Create logo details
$stmt = $conn->prepare("INSERT INTO service_logos (
    service_id, status, priority, logo_elements, products_description, long_term_goals, 
    logo_reason, desired_feelings, main_competitors, competitors_differentials, 
    target_audience, preferred_style, preferred_colors, colors_to_avoid, 
    inspiring_logos, inspiring_logos_observations, typography_style, reference_file_path,
    created_at, updated_at
) VALUES (?, 'pending', 'low', ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, NULL, NOW(), NOW())");

$stmt->execute([
    $service_id,
    'Marca elegante e moderna',
    'Empresa de software',
    'Crescimento internacional',
    'Renovação de marca',
    'Confiança e inovação',
    'Empresa X, Empresa Y',
    'Criar identidade única',
    'Empresas B2B',
    'Minimalista',
    'Azul, branco, preto',
    'Rosa, amarelo',
    'Apple, Google',
    'Simplicidade e clareza',
    'Moderna e limpa'
]);

echo "Test service created successfully!\n";
echo "Service ID: {$service_id}\n";
echo "Company: {$company['name']}\n";
?>



