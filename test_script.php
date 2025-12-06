echo "=== TESTE DE PAGINAÇÃO ===";
$estimates = App\Models\Estimate::paginate(10);
echo "Total: " . $estimates->total();
echo "Per Page: " . $estimates->perPage();
echo "Current Page: " . $estimates->currentPage();
echo "Last Page: " . $estimates->lastPage();
echo "From: " . $estimates->firstItem();
echo "To: " . $estimates->lastItem();
echo "Items nesta página: " . count($estimates->items());

if ($estimates->lastPage() > 1) {
  $page2 = App\Models\Estimate::paginate(10, ['*'], 'page', 2);
  echo "=== PÁGINA 2 ===";
  echo "Current Page: " . $page2->currentPage();
  echo "From: " . $page2->firstItem();
  echo "To: " . $page2->lastItem();
  echo "Items: " . count($page2->items());
}

echo "=== TESTE DE FILTROS ===";
$statuses = ['pending', 'accepted', 'rejected', 'expired'];
foreach ($statuses as $status) {
  $count = App\Models\Estimate::where('status', $status)->count();
  echo $status . ": " . $count;
}

echo "✓ Todos os testes completados";
