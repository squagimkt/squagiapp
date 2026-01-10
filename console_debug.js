// ============================================================
// COLA ESTE SCRIPT INTEIRO NO CONSOLE DO NAVEGADOR (F12)
// ============================================================

console.log('🔍 INICIANDO DIAGNÓSTICO DE REDE...\n');

// Teste 1: Verificar se está logado
console.log('1️⃣ Verificando se está logado...');
fetch('/api/user')
  .then(r => r.json())
  .then(user => {
    if (user && user.email) {
      console.log('✅ Logado como:', user.email);
      console.log('   ID:', user.id);
    } else {
      console.log('❌ Erro ao buscar usuário:', user);
    }
  })
  .catch(e => console.error('❌ Erro:', e));

// Teste 2: Testar Financial Statement API
console.log('\n2️⃣ Testando /api/financial/statement...');
fetch('/api/financial/statement', {
  method: 'GET',
  headers: {
    'Accept': 'application/json',
    'Content-Type': 'application/json',
  },
  credentials: 'include'
})
  .then(response => {
    console.log('Status HTTP:', response.status);
    console.log('OK?', response.ok);
    console.log('Headers:', {
      'Content-Type': response.headers.get('Content-Type'),
      'Content-Length': response.headers.get('Content-Length'),
    });
    return response.json();
  })
  .then(data => {
    console.log('✅ Data received:');
    console.log('  - Total:', data.total);
    console.log('  - Items:', data.data?.length);
    console.log('  - Current page:', data.current_page);
    if (data.data && data.data.length > 0) {
      console.log('  - First item:', data.data[0]);
    }
  })
  .catch(error => {
    console.error('❌ Error:', error.message);
    console.error('Full error:', error);
  });

// Teste 3: Verificar cookies
console.log('\n3️⃣ Verificando Cookies:');
if (document.cookie) {
  console.log('✅ Cookies presentes:', document.cookie.substring(0, 100) + '...');
} else {
  console.log('⚠️ Nenhum cookie encontrado');
}

console.log('\n⏳ Aguarde os resultados (pode levar alguns segundos)...');
