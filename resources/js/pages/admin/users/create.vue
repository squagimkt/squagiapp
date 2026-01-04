<template>
	<AppLayout class="min-h-screen bg-[#121212]">
		<Head title="Novo Usuário" />

		<section class="p-4 md:p-6 max-w-2xl">
			<h1 class="text-2xl font-bold text-neutral-100 mb-4">Novo Usuário</h1>

			<form @submit.prevent="submit" class="space-y-4 bg-neutral-900 p-4 rounded">
				<div>
					<label class="block text-sm text-neutral-300">Nome</label>
					<input 
						v-model="form.first_name" 
						class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
						@input="onFirstNameInput"
						@keypress="onlyLetters"
						pattern="[A-Za-zÀ-ÖØ-öø-ÿ]+"
						title="Apenas letras são permitidas"
					/>
					<div v-if="errors.first_name" class="text-sm text-red-500 mt-1">{{ errors.first_name }}</div>
				</div>

				<div>
					<label class="block text-sm text-neutral-300">Sobrenome</label>
					<input 
						v-model="form.last_name" 
						class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
						@input="onLastNameInput"
						@keypress="onlyLetters"
						pattern="[A-Za-zÀ-ÖØ-öø-ÿ]+"
						title="Apenas letras são permitidas"
					/>
					<div v-if="errors.last_name" class="text-sm text-red-500 mt-1">{{ errors.last_name }}</div>
				</div>

				<div>
					<label class="block text-sm text-neutral-300">E-mail</label>
					<input 
						v-model="form.email" 
						type="email" 
						class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
						@input="onEmailInput"
					/>
					<div v-if="errors.email" class="text-sm text-red-500 mt-1">{{ errors.email }}</div>
				</div>

				<div>
					<label class="block text-sm text-neutral-300">WhatsApp</label>
					<input 
						v-model="phoneDisplay" 
						type="tel" 
						class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100" 
						placeholder="(11) 99999-9999"
						@input="onPhoneInput"
					/>
					<div v-if="errors.phone" class="text-sm text-red-500 mt-1">{{ errors.phone }}</div>
				</div>

				<div>
					<CompanyAutocomplete
						label="Empresa"
						placeholder="Digite o ID ou nome da empresa..."
						v-model="selectedCompany"
						@select="onCompanySelect"
					/>
				</div>



				<div v-if="selectedCompany">
					<label class="block text-sm text-neutral-300">Tipo de Membro</label>
					<select 
						v-model="form.companyRole" 
						class="w-full mt-1 p-2 rounded bg-neutral-800 text-neutral-100"
					>
						<option value="member">Membro</option>
						<option value="owner">Proprietário</option>
					</select>
				</div>

				<!-- Notificações -->
				<div class="bg-neutral-800 p-4 rounded">
					<label class="block text-sm text-neutral-300 font-semibold mb-3">Preferências de Notificação</label>
					<p class="text-xs text-neutral-400 mb-3">Selecione pelo menos uma forma de notificação</p>
					
					<div class="space-y-2">
						<label class="flex items-center gap-2 cursor-pointer">
							<input 
								v-model="form.notify_push" 
								type="checkbox" 
								class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
							/>
							<span class="text-sm text-neutral-300">Push</span>
						</label>
						
						<label class="flex items-center gap-2 cursor-pointer">
							<input 
								v-model="form.notify_sms" 
								type="checkbox" 
								class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
							/>
							<span class="text-sm text-neutral-300">SMS</span>
						</label>
						
						<label class="flex items-center gap-2 cursor-pointer">
							<input 
								v-model="form.notify_whatsapp" 
								type="checkbox" 
								class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
							/>
							<span class="text-sm text-neutral-300">WhatsApp</span>
						</label>
						
						<label class="flex items-center gap-2 cursor-pointer">
							<input 
								v-model="form.notify_email" 
								type="checkbox" 
								class="w-4 h-4 rounded bg-neutral-700 border border-neutral-600"
							/>
							<span class="text-sm text-neutral-300">Email</span>
						</label>
					</div>
					
					<div v-if="errors.notify" class="text-sm text-red-500 mt-2">{{ errors.notify }}</div>
				</div>

						<div>
							<label class="block text-sm text-neutral-300">Senha</label>
							<div class="mt-1 flex items-center gap-2">
								<input :type="showPassword ? 'text' : 'password'" v-model="form.password" class="flex-1 p-2 rounded bg-neutral-800 text-neutral-100" />
								<button type="button" @click="toggleShow" class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:cursor-pointer">
									<svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
										<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
										<path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
									</svg>
									<svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
										<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
									</svg>
								</button>
								<button type="button" @click="generatePassword" class="px-3 py-2 bg-blue-600 rounded text-white hover:cursor-pointer">
									<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
										<path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
									</svg>
								</button>
							</div>
						</div>

                <!-- server-driven simple error messages -->
                <div v-if="errorMessages.length" class="mt-4 space-y-2">
                    <div v-for="(m, i) in errorMessages" :key="i" class="text-red-500">
                        {{ m.text }}
                        <a v-if="m.url" :href="m.url" target="_blank" class="underline ml-2 cursor-pointer">(Confira)</a>
                    </div>
                </div>

				<div class="flex gap-2">
					<button type="submit" :disabled="processing" class="px-4 py-2 bg-blue-600 rounded text-white hover:cursor-pointer hover:bg-blue-700 disabled:opacity-50 disabled:cursor-not-allowed">Criar</button>
					<button type="button" @click="cancel" class="px-4 py-2 bg-neutral-700 rounded text-white hover:cursor-pointer hover:bg-neutral-600">Voltar</button>
				</div>

                <!-- Modal: copy access -->
                <div v-if="showCopyModal" class="fixed inset-0 z-50 flex items-center justify-center">
                    <div class="absolute inset-0 bg-black/60"></div>
                    <div class="relative bg-neutral-900 p-6 rounded-lg w-full max-w-md text-white" v-click-outside="onSkipCopy">
                        <h2 class="text-lg font-semibold mb-2">Deseja copiar acessos?</h2>
                        <p class="text-sm text-neutral-300 mb-4">Se você copiar, as credenciais serão adicionadas à sua área de transferência para colar em outro lugar.</p>
                        <div class="mb-4 whitespace-pre-wrap bg-neutral-800 p-3 rounded text-sm font-mono">{{ copyPreview }}</div>
                        <div class="flex gap-2 justify-end">
                            <button @click="onCopyConfirm" class="px-3 py-2 bg-blue-600 rounded hover:cursor-pointer">Copiar</button>
                            <button @click="onSkipCopy" class="px-3 py-2 bg-neutral-700 rounded hover:cursor-pointer">Continuar</button>
                        </div>
                        <div v-if="copiedSuccess" class="text-sm text-green-400 mt-2 text-right">Copiado para a área de transferência.</div>
                    </div>
                </div>
			</form>
		</section>
	</AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import CompanyAutocomplete from '@/components/CompanyAutocomplete.vue'
import { Head } from '@inertiajs/vue3'
import { router } from '@inertiajs/vue3'
import { reactive, ref } from 'vue'
import type { Company } from '@/types'

const form = reactive({
    first_name: '',
    last_name: '',
    email: '',
    phone: '',
    password: '',
    companyRole: 'member' as 'member' | 'owner',
    notify_push: false,
    notify_sms: false,
    notify_whatsapp: true,
    notify_email: false,
})

const selectedCompany = ref<Company | null>(null)

const showPassword = ref(false)
const isGenerating = ref(false)
const processing = ref(false)
const idempotency_key = ref<string>('')

// UUID v4 Generator
function generateUUID(): string {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}
const errors = reactive({
	email: '',
	phone: '',
	first_name: '',
	last_name: '',
	notify: '',
})
const phoneDisplay = ref('')

function capitalize(s: string) {
    if (!s) return ''
    s = s.trim()
    return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase()
}

function onlyLetters(e: KeyboardEvent) {
    // Permite letras, acentos, espaço e teclas de controle (backspace, delete, etc)
    const char = String.fromCharCode(e.keyCode || e.charCode)
    if (!/^[A-Za-zÀ-ÖØ-öø-ÿ\s]$/.test(char)) {
        e.preventDefault()
        return false
    }
}

function isOnlyLetters(str: string) {
    return /^[A-Za-zÀ-ÖØ-öø-ÿ]+$/.test(str)
}

function onFirstNameInput(e: Event) {
    const target = e.target as HTMLInputElement
    const v = target.value.trim()
    if (!v) {
        form.first_name = ''
        errors.first_name = 'O primeiro nome é obrigatório.'
        target.value = ''
        return
    }
    const parts = v.split(/\s+/)
    if (parts.length > 1) {
        errors.first_name = 'Apenas uma palavra é permitida no primeiro nome.'
        return
    }
    if (!isOnlyLetters(parts[0])) {
        errors.first_name = 'O nome deve conter apenas letras.'
        return
    }
    errors.first_name = ''
    const token = capitalize(parts[0])
    target.value = token
    form.first_name = token
}

function onLastNameInput(e: Event) {
    const target = e.target as HTMLInputElement
    const v = target.value.trim()
    if (!v) {
        form.last_name = ''
        errors.last_name = 'O sobrenome é obrigatório.'
        target.value = ''
        return
    }
    const parts = v.split(/\s+/)
    if (parts.length > 1) {
        errors.last_name = 'Apenas uma palavra é permitida no sobrenome.'
        return
    }
    if (!isOnlyLetters(parts[0])) {
        errors.last_name = 'O sobrenome deve conter apenas letras.'
        return
    }
    errors.last_name = ''
    const token = capitalize(parts[0])
    target.value = token
    form.last_name = token
}

function formatPhone(value: string) {
    let cleaned = value.replace(/\D/g, '')
    if (cleaned.length > 11) cleaned = cleaned.slice(0, 11)
    
    return cleaned.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, (_, ddd, part1, part2) =>
        [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')
    )
}

function onPhoneInput(e: Event) {
    const target = e.target as HTMLInputElement
    let digits = (target.value || '').replace(/\D/g, '')
    if (digits.length > 11) digits = digits.slice(0, 11)
    form.phone = digits
    phoneDisplay.value = formatPhone(digits)
    target.value = phoneDisplay.value
    
    // Validação do telefone
    if (digits.length < 10 || digits.length > 11) {
        errors.phone = 'O telefone deve ter entre 10 e 11 dígitos'
    } else {
        errors.phone = ''
    }
}

function validateEmail(email: string) {
    const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/
    return emailRegex.test(email)
}

function onEmailInput() {
    if (!validateEmail(form.email)) {
        errors.email = 'E-mail inválido'
    } else {
        errors.email = ''
    }
}

function toggleShow(){
	showPassword.value = !showPassword.value
}

function generatePassword(){
	isGenerating.value = true
	const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-='
	let pw = ''
	for(let i=0;i<12;i++) pw += chars.charAt(Math.floor(Math.random()*chars.length))
	form.password = pw
	
	setTimeout(() => {
		isGenerating.value = false
	}, 1000)
}

const errorMessages = ref<Array<{text: string; url?: string}>>([])
const showCopyModal = ref(false)
const redirectUrl = ref('')
const copyPreview = ref('')
const copiedSuccess = ref(false)

function onCompanySelect(company: Company) {
    selectedCompany.value = company
    console.log('Empresa selecionada:', company)
}

async function copyToClipboard(text: string) {
    if (navigator.clipboard && navigator.clipboard.writeText) {
        return navigator.clipboard.writeText(text)
    }
    // fallback
    const ta = document.createElement('textarea')
    ta.value = text
    document.body.appendChild(ta)
    ta.select()
    try { document.execCommand('copy') } finally { ta.remove() }
}

async function submit(){
    // Layer 1: Guard clause - block if already processing
    if (processing.value === true) return
    
    errorMessages.value = []
    // Validações front-end
    if (!form.first_name) {
        errors.first_name = 'O primeiro nome é obrigatório'
        return
    }
    if (!form.last_name) {
        errors.last_name = 'O sobrenome é obrigatório'
        return
    }
    if (!form.email) {
        errors.email = 'O e-mail é obrigatório'
        return
    }
    if (!validateEmail(form.email)) {
        errors.email = 'E-mail inválido'
        return
    }
    if (!form.phone || (form.phone.length !== 10 && form.phone.length !== 11)) {
        errors.phone = 'WhatsApp informado é inválido'
        return
    }
    
    // Validação de notificações
    if (!form.notify_push && !form.notify_sms && !form.notify_whatsapp && !form.notify_email) {
        errors.notify = 'Você deve selecionar pelo menos uma forma de notificação'
        return
    }
    
    // Layer 2: Disable immediately
    processing.value = true
    
    // Layer 3: Generate UUID once
    if (!idempotency_key.value) {
        idempotency_key.value = generateUUID()
    }
    
    // Ensure capitalization once more before sending
    form.first_name = capitalize(form.first_name)
    form.last_name = capitalize(form.last_name)

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

    try {
        // Cria o usuário
        const payload = { ...form, idempotency_key: idempotency_key.value }
        const res = await fetch('/admin/users', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify(payload)
        })

        const data = await res.json()
        console.log('Resposta do servidor:', data)

        if (!res.ok) {
            // Layer 4: On error - regenerate key and re-enable
            idempotency_key.value = generateUUID()
            processing.value = false
            
            if (data.errors && data.errors.duplicate) {
                const dup = data.errors.duplicate
                if (dup.both) {
                    errorMessages.value.push({ text: 'Email e WhatsApp já estão sendo utilizados', url: dup.both })
                } else {
                    if (dup.email) errorMessages.value.push({ text: 'O e-mail que você está tentando utilizar já está cadastrado', url: dup.email })
                    if (dup.phone) errorMessages.value.push({ text: 'O WhatsApp que você está tentando utilizar já está cadastrado', url: dup.phone })
                }
                return
            }

            if (data.errors) {
                const firstError = Object.values(data.errors)[0]
                errorMessages.value.push({ text: Array.isArray(firstError) ? firstError[0] : String(firstError) })
            }
            return
        }

    // Usuário criado com sucesso! data.user.id contém o ID
        console.log('✅ Usuário criado:', data.user)

        // Se empresa está selecionada, vincular usuário à empresa
        if (selectedCompany.value && data.user?.id) {
            try {
                console.log('🔗 Vinculando usuário', data.user.id, 'à empresa', selectedCompany.value.id, 'como', form.companyRole);
                await linkUserToCompany(data.user.id, selectedCompany.value.id, form.companyRole);
                console.log('✅ Vínculo criado com sucesso!');
            } catch (linkError) {
                console.error('❌ Erro ao vincular usuário à empresa:', linkError);
                errorMessages.value.push({ text: 'Usuário criado, mas houve erro ao vinculá-lo à empresa' });
            }
        }

        // Exibe modal para copiar credenciais antes de redirecionar
        redirectUrl.value = `/admin/users/${data.user.id}/view`
        copyPreview.value = `SQUAGI\nAcesso: ${window.location.origin}/\nlogin: ${form.email}\nsenha: ${form.password}`
        showCopyModal.value = true

    } catch (error) {
        // Layer 4: On error - regenerate key and re-enable
        idempotency_key.value = generateUUID()
        processing.value = false
        console.error('❌ Erro ao criar usuário:', error)
        errorMessages.value.push({ text: 'Erro ao tentar criar usuário' })
    }
}

async function linkUserToCompany(userId: number, companyId: number, role: 'member' | 'owner' = 'member') {
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    
    const payload = {
        user_id: userId,
        company_id: companyId,
        role: role,
    };
    
    console.log('Enviando payload para quick-link:', payload);
    
    const response = await fetch('/admin/company-users/quick-link', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json'
        },
        body: JSON.stringify(payload)
    })

    if (!response.ok) {
        const data = await response.json()
        console.error('Erro na resposta do quick-link:', data);
        throw new Error(data.message || 'Erro ao vincular usuário à empresa')
    }

    const result = await response.json();
    console.log('Resposta do quick-link:', result);
    return result;
}

function cancel(){
	router.visit('/admin/users')
}

function openDuplicateUser(userId: number) {
    window.open(`/admin/users/${userId}/view`, '_blank')
}

async function onCopyConfirm() {
    const text = copyPreview.value
    try {
        await copyToClipboard(text)
        // show confirmation message in modal, do NOT redirect here
        copiedSuccess.value = true
    } catch (e) {
        // show error message in the modal
        copiedSuccess.value = false
        errorMessages.value.push({ text: 'Não foi possível copiar para a área de transferência.' })
    }
}

function onSkipCopy() {
    showCopyModal.value = false
    window.location.href = redirectUrl.value || '/admin/users'
}
</script>

<style scoped>
.animate-spin-slow {
  animation: spin 1s linear 1;
}

@keyframes spin {
  from {
    transform: rotate(0deg);
  }
  to {
    transform: rotate(180deg);
  }
}
</style>
