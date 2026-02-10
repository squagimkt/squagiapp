// Cole este script no Console do navegador (F12 > Console)
// Ele vai verificar o que está acontecendo

console.log('🔍 Iniciando diagnóstico...\n');

// 1. Verificar se está logado
console.log('1️⃣ Verificando autenticação:');
fetch('/api/user', { method: 'GET' })
  .then(r => r.json())
  .then(user => {
    console.log('✅ User autenticado:', user);
  })
  .catch(e => console.error('❌ Erro ao verificar user:', e));

// 2. Testar endpoint de financial statement
console.log('\n2️⃣ Testando endpoint /api/financial/statement:');
fetch('/api/financial/statement?per_page=25&page=1', {
  method: 'GET',
  headers: {
    'Content-Type': 'application/json',
    'Accept': 'application/json'
  },
  credentials: 'include' // Important: include cookies
})
  .then(response => {
    console.log('📊 Response Status:', response.status);
    console.log('📊 Response Headers:', {
      'content-type': response.headers.get('content-type'),
      'content-length': response.headers.get('content-length')
    });
    return response.json();
  })
  .then(data => {
    console.log('✅ Response Data:', data);
    console.log('   Total records:', data.total);
    console.log('   Data count:', data.data?.length);
    if (data.data?.length > 0) {
      console.log('   First record:', data.data[0]);
    }
  })
  .catch(error => {
    console.error('❌ Error:', error);
  });

// 3. Verificar cookies
console.log('\n3️⃣ Verificando Cookies:');
console.log('Cookies:', document.cookie);

// 4. Verificar localStorage
console.log('\n4️⃣ Verificando LocalStorage:');
console.log('LocalStorage:', JSON.stringify(localStorage));

console.log('\n⏳ Aguarde os resultados acima (pode levar alguns segundos)...');
