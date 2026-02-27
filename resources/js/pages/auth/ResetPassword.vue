<script setup lang="ts">
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'

const email = ref('')
const password = ref('')
const passwordConfirmation = ref('')
const token = ref('')
const message = ref('')
const processing = ref(false)
const appVersion = ref('')

onMounted(() => {
	const params = new URLSearchParams(window.location.search)
	token.value = params.get('token') || ''
	// e-mail pode vir na query (padrão Laravel) ou ser solicitado ao usuário
	email.value = (params.get('email') || '').toLowerCase()

	// Redirect logged-in users away from auth pages
	const page = usePage()
	appVersion.value = (page.props as any).app_version || '0.0.0'
	if ((page.props as any).auth?.user) {
		router.visit('/dashboard')
	}
})

async function submit(e: Event) {
	e.preventDefault()
	message.value = ''
	processing.value = true

	try {
		const tokenMeta = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
		const payload = {
			token: token.value,
			email: (email.value || '').toLowerCase(),
			password: password.value,
			password_confirmation: passwordConfirmation.value,
		}

		const res = await fetch('/reset-password', {
			method: 'POST',
			headers: {
				'Content-Type': 'application/json',
				'X-CSRF-TOKEN': tokenMeta,
				'Accept': 'application/json'
			},
			credentials: 'same-origin',
			body: JSON.stringify(payload)
		})

	let json: any = null
	try { json = await res.json() } catch (err) { /* ignore */ }

		if (res.ok) {
			// redirecionar para login ou mostrar mensagem amigável
			// muitos setups do Laravel retornam redirect, aqui unificamos
			window.location.href = '/login'
			return
		}

		if (res.status === 422) {
			// validação falhou ou e-mail/token inválido
			if (json && typeof json === 'object') {
				// Laravel retorna errors: { field: [..] } ou message
				const js = json as any
				let firstError: string | null = js.message || null
				if (!firstError && js.errors && typeof js.errors === 'object') {
					for (const k in js.errors) {
						const val = (js.errors as any)[k]
						if (Array.isArray(val) && val.length) { firstError = String(val[0]); break }
					}
				}
				message.value = firstError || 'Erro de validação. Verifique os campos.'
			} else {
				message.value = 'Erro de validação. Verifique os campos.'
			}
		} else {
			if (json && typeof json === 'object') {
				const js = json as any
				message.value = (js.message || js.error) || 'Erro ao redefinir senha.'
			} else {
				message.value = 'Erro ao redefinir senha.'
			}
		}

	} finally {
		processing.value = false
	}
}
</script>

<template>
	<div class="flex flex-col md:flex-row justify-center items-center min-h-screen relative bg-[#0a0a0a]">
		<div class="w-full md:w-1/2 flex flex-col justify-center items-center md:items-start px-8 md:px-20 mb-10 md:mb-0">
			<img src="/logobranca.webp" alt="SQUAGI" class="max-w-[250px] mb-4" />
			<p class="hidden md:block text-lg font-semibold leading-snug max-w-md text-center md:text-left text-white">
				🔐 Sua segurança é a nossa prioridade!
			</p>
		</div>

		<div class="w-full md:w-1/3 flex justify-center px-4 md:px-0">
			<div class="bg-black/0 md:bg-black/40 p-8 rounded-xl shadow-lg w-full max-w-sm text-white">
				<Head title="Redefinir senha" />

				<div v-if="message" class="mb-4 text-center text-sm font-medium text-red-400">
					{{ message }}
				</div>

				<form @submit="submit" class="flex flex-col gap-6">
					<div class="grid gap-4">
						<div class="grid gap-1">
							<label for="password" class="text-lg font-semibold text-white block mb-1">Nova senha</label>
							<input
								id="password"
								v-model="password"
								type="password"
								name="password"
								required
								placeholder="Digite nova senha"
								class="bg-white text-black placeholder-gray-500 border-gray-300 focus:border-gray-500 focus:ring-0 rounded-md p-2"
							/>
						</div>

						<div class="grid gap-1">
							<label for="password_confirmation" class="text-lg font-semibold text-white block mb-1">Confirmar senha</label>
							<input
								id="password_confirmation"
								v-model="passwordConfirmation"
								type="password"
								name="password_confirmation"
								required
								placeholder="Confirme a nova senha"
								class="bg-white text-black placeholder-gray-500 border-gray-300 focus:border-gray-500 focus:ring-0 rounded-md p-2"
							/>
						</div>

						<button
							type="submit"
							class="w-full bg-blue-600 hover:bg-blue-700 text-white rounded-md py-2 mt-2 cursor-pointer"
							:class="{'opacity-50 cursor-not-allowed': processing}"
							:disabled="processing"
						>
							<span v-if="processing" class="inline-block animate-spin mr-2">⌛</span>
							Redefinir senha
						</button>

						<hr class="border-t border-gray-300 opacity-50" />

						<div class="text-center text-sm text-white">
							<Link href="/login" class="text-white hover:text-gray-300 no-underline">Voltar ao login</Link>
						</div>
					</div>
				</form>
			</div>
		</div>

		<p class="absolute bottom-2 right-4 text-sm text-gray-500">Versão: {{ appVersion }}</p>
	</div>
</template>

<style scoped>
a,
a[href*="register"],
a[href*="login"],
a[href*="forgot-password"] {
	color: #ffffff !important;
	text-decoration: none !important;
	font-weight: 500;
	font-size: 14px;
	transition: color 0.3s ease;
}

a:hover { text-decoration: underline }

input[type="email"], input[type="password"] {
	background-color: #fff !important;
	color: #000 !important;
	border: 1px solid #ccc !important;
	border-radius: 6px;
	padding: 8px 12px;
	outline: none !important;
	width: 100%;
	font-size: 14px;
}

input::placeholder { color: #000 !important; opacity: 0.6 }

@media (max-width: 768px) {
	.bg-black\/0 { background-color: transparent !important }
}
</style>

