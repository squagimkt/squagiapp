<?php
// Direct connection to test the route
$conn = new PDO('mysql:host=localhost;dbname=squagi', 'root', '');

// Check the actual data
$result = $conn->query("SELECT s.*, c.name as company_name FROM services s LEFT JOIN companies c ON s.company_id = c.id")->fetchAll(PDO::FETCH_ASSOC);

echo "Services in DB:\n";
echo json_encode($result, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n\n";

// Check companies
$companies = $conn->query("SELECT id, name FROM companies ORDER BY name")->fetchAll(PDO::FETCH_ASSOC);
echo "Companies:\n";
echo json_encode($companies, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) . "\n";
?>
