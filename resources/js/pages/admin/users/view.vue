<template>
	<AppLayout>
		<Head :title="`Editar: ${user?.first_name || ''}`" />

		<section class="p-4 md:p-6 max-w-2xl">
			<h1 class="text-2xl font-bold text-neutral-100 mb-4">Usuário</h1>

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
					<div class="relative">
						<input 
							v-model="form.email" 
							type="email" 
							class="w-full mt-1 p-2 pr-10 rounded bg-neutral-800 text-neutral-100" 
							@input="onEmailInput"
						/>
						<button 
							v-if="form.email"
							type="button"
							@click="copyToClipboard(form.email, 'E-mail')"
							class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
							title="Copiar e-mail"
						>
							<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
								<path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
							</svg>
						</button>
					</div>
					<div v-if="errors.email" class="text-sm text-red-500 mt-1">{{ errors.email }}</div>
				</div>

				<div>
					<label class="block text-sm text-neutral-300">WhatsApp</label>
					<div class="relative">
						<input 
							v-model="phoneDisplay" 
							type="tel" 
							class="w-full mt-1 p-2 pr-10 rounded bg-neutral-800 text-neutral-100" 
							placeholder="(11) 99999-9999"
							@input="onPhoneInput"
						/>
						<button 
							v-if="form.phone"
							type="button"
							@click="copyToClipboard(phoneDisplay, 'WhatsApp')"
							class="absolute right-2 top-1/2 -translate-y-1/2 p-1 text-neutral-400 hover:text-neutral-100 transition-colors"
							title="Copiar WhatsApp"
						>
							<svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
								<path stroke-linecap="round" stroke-linejoin="round" d="M15.666 3.888A2.25 2.25 0 0 0 13.5 2.25h-3c-1.03 0-1.9.693-2.166 1.638m7.332 0c.055.194.084.4.084.612v0a.75.75 0 0 1-.75.75H9a.75.75 0 0 1-.75-.75v0c0-.212.03-.418.084-.612m7.332 0c.646.049 1.288.11 1.927.184 1.1.128 1.907 1.077 1.907 2.185V19.5a2.25 2.25 0 0 1-2.25 2.25H6.75A2.25 2.25 0 0 1 4.5 19.5V6.257c0-1.108.806-2.057 1.907-2.185a48.208 48.208 0 0 1 1.927-.184" />
							</svg>
						</button>
					</div>
					<div v-if="errors.phone" class="text-sm text-red-500 mt-1">{{ errors.phone }}</div>
				</div>


						<div>
							<label class="block text-sm text-neutral-300">Senha (deixe em branco para manter)</label>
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

                <div class="flex items-center justify-between gap-2">
                    <div class="flex gap-2">
                        <button type="submit" class="px-4 py-2 bg-blue-600 rounded text-white hover:cursor-pointer hover:bg-blue-700">Salvar</button>
                    </div>
					<div class="text-sm text-neutral-400">
						<span v-if="user?.created_at">Criado: {{ createdAtText }}</span>
					</div>
				</div>

                <!-- server-driven simple error messages -->
                <div v-if="errorMessages.length" class="mt-4 space-y-2">
                    <div v-for="(m, i) in errorMessages" :key="i" class="text-red-500">
                        {{ m.text }}
                        <a v-if="m.url" :href="m.url" target="_blank" class="underline ml-2 cursor-pointer">(Confira)</a>
                    </div>
                </div>
			</form>

            <!-- Bloco: Empresas do usuário -->
            <section class="mt-6 rounded">
                <div class="flex items-center justify-between mb-3">
                    <h2 class="text-lg font-semibold text-white">Empresas</h2>
                    <button @click="openLinkModal" class="px-3 py-2 bg-white text-black rounded border cursor-pointer">Vincular</button>
                </div>

                <div class="hidden sm:block overflow-hidden rounded-md border border-neutral-700">
                    <table class="min-w-full divide-y divide-neutral-700">
                        <thead class="bg-neutral-800 text-neutral-200">
                            <tr>
                                <th class="px-4 py-3 text-left">Empresa</th>
                                <th class="px-4 py-3 text-left">Cargo</th>
                                <th class="px-4 py-3 text-left">Ações</th>
                            </tr>
                        </thead>
                        <tbody class="bg-neutral-900 text-neutral-100 divide-y divide-neutral-800">
                            <tr v-for="cu in companies" :key="cu.id" class="hover:bg-neutral-800">
                                <td class="px-4 py-3">
                                    <a :href="`/admin/companies/${cu.company.id}/view`" class="cursor-pointer">
                                        {{ cu.company.name }}
                                    </a>
                                </td>
                                <td class="px-4 py-3">{{ getRoleDisplay(cu.role) }}</td>
                                <td class="px-4 py-3">
                                    <button @click.stop="toggleActions(cu, $event)" class="three-dots-btn px-2 py-1 rounded text-neutral-200 cursor-pointer" aria-label="menu">
                                        <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                            <circle cx="10" cy="4" r="1.8" />
                                            <circle cx="10" cy="10" r="1.8" />
                                            <circle cx="10" cy="16" r="1.8" />
                                        </svg>
                                    </button>
                                </td>
                            </tr>
                            <tr v-if="!companies.length">
                                <td colspan="3" class="px-4 py-4 text-neutral-400">Nenhuma empresa vinculada.</td>
                            </tr>
                        </tbody>
                    </table>
                </div>

                <!-- Mobile list -->
                <div class="sm:hidden space-y-3">
                    <div v-for="cu in companies" :key="cu.id" class="p-4 bg-neutral-900 rounded-lg border border-neutral-800">
                        <div class="flex items-start justify-between">
                            <div>
                                <div class="text-sm text-neutral-300">Empresa</div>
                                <div class="text-neutral-100 font-medium">
                                    <a :href="`/admin/companies/${cu.company.id}/view`" class="cursor-pointer">
                                        {{ cu.company.name }}
                                    </a>
                                </div>
                                <div class="mt-2 text-sm text-neutral-300">Cargo</div>
                                <div class="text-neutral-100">{{ getRoleDisplay(cu.role) }}</div>
                            </div>
                            <button @click.stop="toggleActions(cu, $event)" class="three-dots-btn px-2 py-1 rounded text-neutral-200 cursor-pointer" aria-label="menu">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                                    <circle cx="10" cy="4" r="1.8" />
                                    <circle cx="10" cy="10" r="1.8" />
                                    <circle cx="10" cy="16" r="1.8" />
                                </svg>
                            </button>
                        </div>
                    </div>
                </div>
            </section>

            <!-- Dropdown global de ações -->
            <div v-if="activeCu" @click.stop v-click-outside="() => { activeCu = null; dropdownStyle = {}; }" class="fixed z-[100] bg-neutral-800 rounded shadow-xl border border-neutral-700 py-1 min-w-[140px]" :style="dropdownStyle">
                <button @click="openEditModal()" class="w-full px-4 py-2 text-left text-neutral-100 hover:bg-neutral-700 cursor-pointer">Editar</button>
                <button @click="unlink(activeCu)" class="w-full px-4 py-2 text-left text-red-400 hover:bg-neutral-700 cursor-pointer">Desvincular</button>
            </div>

            <!-- Modal Vincular/Editar -->
            <div v-if="openModal" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50">
                <div class="w-full max-w-lg bg-neutral-900 p-4 rounded" v-click-outside="closeModal">
                    <div class="flex items-center justify-between mb-3">
                        <div class="text-lg font-bold">{{ editMode ? 'Editar vínculo' : 'Vincular a empresa' }}</div>
                        <button @click="closeModal" aria-label="Fechar" class="text-neutral-400 hover:text-white p-1 rounded">✕</button>
                    </div>

                    <!-- Edit Mode -->
                    <div v-if="editMode && editingCu" class="p-4 border border-neutral-800 rounded mb-4">
                        <div class="text-neutral-100 mb-2">{{ editingCu.company.name }}</div>
                        <div class="flex items-center gap-2">
                            <select v-model="editingRole" class="p-2 bg-neutral-800 text-neutral-100 rounded">
                                <option value="member">Membro</option>
                                <option value="owner">Proprietário/Sócio</option>
                            </select>
                            <button @click="saveEdit" class="px-3 py-2 bg-green-600 rounded text-white">Salvar</button>
                        </div>
                    </div>

                    <!-- Link Mode -->
                    <div v-else>
                        <div class="mb-3">
                            <label class="block text-neutral-400 mb-1">Empresa</label>
                            <CompanyAutocomplete :modelValue="selectedCompany" @update:modelValue="v => selectedCompany = v" />
                        </div>
                        <div class="mb-3">
                            <label class="block text-neutral-400 mb-1">Tipo de membro</label>
                            <select v-model="linkRole" required class="w-full p-2 bg-neutral-800 text-neutral-100 rounded">
                                <option value="member">Membro</option>
                                <option value="owner">Proprietário/Sócio</option>
                            </select>
                        </div>
                        <div class="flex justify-end">
                            <button @click="confirmLink" :disabled="!selectedCompany" class="px-4 py-2 bg-green-600 hover:bg-green-700 text-white rounded cursor-pointer disabled:opacity-50">Vincular</button>
                        </div>
                    </div>
                </div>
            </div>
		</section>
	</AppLayout>
</template>

<script setup lang="ts">
import AppLayout from '@/layouts/AppLayout.vue'
import { Head, usePage } from '@inertiajs/vue3'
import { reactive, ref, computed } from 'vue'
import { useToast } from 'vue-toastification'
import CompanyAutocomplete from '@/components/CompanyAutocomplete.vue'

const page = usePage()
const user = (page.props as any).user || null
const toast = useToast()

async function copyToClipboard(text: string, fieldName: string) {
	try {
		let textToCopy = text
		
		// Se for WhatsApp, remove caracteres especiais e adiciona +55
		if (fieldName === 'WhatsApp') {
			textToCopy = '+55' + text.replace(/\D/g, '')
		}
		
		await navigator.clipboard.writeText(textToCopy)
		toast.success(`${fieldName} copiado com sucesso!`)
	} catch (err) {
		toast.error('Erro ao copiar')
	}
}

const form = reactive({
	first_name: user?.first_name || '',
	last_name: user?.last_name || '',
	email: user?.email || '',
    phone: user?.phone || '',
	password: '',
	notify_push: user?.notify_push ?? false,
	notify_sms: user?.notify_sms ?? false,
	notify_whatsapp: user?.notify_whatsapp ?? true,
	notify_email: user?.notify_email ?? false,
})

const showPassword = ref(false)
const isGenerating = ref(false)
const errors = reactive({
	email: '',
	phone: '',
	first_name: '',
	last_name: '',
	notify: '',
})
const phoneDisplay = ref(formatPhone(form.phone))

function formatDateBRFromISO(input: string): string {
    if (!input) return ''
    const m = input.match(/^(\d{4})-(\d{2})-(\d{2})/)
    if (m) return `${m[3]}/${m[2]}/${m[1]}`
    const d = new Date(input)
    if (isNaN(d.getTime())) return ''
    const dd = String(d.getDate()).padStart(2, '0')
    const mm = String(d.getMonth() + 1).padStart(2, '0')
    const yyyy = d.getFullYear()
    return `${dd}/${mm}/${yyyy}`
}

const createdAtText = computed(() => {
    const dt = (user as any)?.created_at
    return dt ? formatDateBRFromISO(String(dt)) : ''
})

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

// Companies block state
const companies = ref<Array<{id:number; role:'member'|'owner'; company:{id:number; name:string}}>>([])
const meta = reactive({ current_page: 1, last_page: 1, per_page: 10, total: 0, from: 0, to: 0 })
const activeCu = ref<any | null>(null)
const dropdownStyle = ref<Record<string, string>>({})

const openModal = ref(false)
const editMode = ref(false)
const editingCu = ref<any | null>(null)
const editingRole = ref<'member'|'owner'>('member')

const selectedCompany = ref<any | null>(null)
const linkRole = ref<'member'|'owner'>('member')

function getRoleDisplay(role: string) {
    if (role === 'member') return 'Membro'
    if (role === 'owner') return 'Proprietário'
    return role
}

function openLinkModal(){
    selectedCompany.value = null
    linkRole.value = 'member'
    editMode.value = false
    openModal.value = true
}

function closeModal(){
    openModal.value = false
    editingCu.value = null
    activeCu.value = null
}

function toggleActions(cu: any, event: MouseEvent){
    if (activeCu.value && activeCu.value.id === cu.id){
        activeCu.value = null
        dropdownStyle.value = {}
        return
    }
    activeCu.value = cu
    const rect = (event.currentTarget as HTMLElement)?.getBoundingClientRect()
    const dropdownWidth = 140
    dropdownStyle.value = {
        top: `${rect.bottom + 4}px`,
        left: `${rect.right - dropdownWidth}px`
    }
}

async function loadCompanies(pageNum = 1){
    if (!user) return
    try{
        const res = await fetch(`/admin/users/${user.id}/companies/json?page=${pageNum}&perPage=10`)
        const data = await res.json()
        companies.value = data.data || []
        Object.assign(meta, data.meta || {})
    }catch(e){
        console.error(e)
    }
}

async function confirmLink(){
    if (!user || !selectedCompany.value) return
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const payload = { user_id: user.id, company_id: selectedCompany.value.id, role: linkRole.value }
    const res = await fetch('/admin/company-users/quick-link', {
        method: 'POST',
        headers: { 'Content-Type':'application/json', 'Accept':'application/json', 'X-CSRF-TOKEN': token },
        body: JSON.stringify(payload)
    })
    if (res.ok){
        closeModal()
        await loadCompanies(meta.current_page)
    } else {
        const data = await res.json().catch(()=>null)
        toast.error(data?.message || 'Erro ao vincular')
    }
}

function openEditModal(){
    if (!activeCu.value) return
    editingCu.value = activeCu.value
    editingRole.value = (activeCu.value.role as 'member'|'owner')
    editMode.value = true
    openModal.value = true
}

async function saveEdit(){
    if (!editingCu.value) return
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/companies/${editingCu.value.company.id}/users/${editingCu.value.id}`,{
        method:'PATCH',
        headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':token},
        body: JSON.stringify({ role: editingRole.value })
    })
    if (res.ok){
        closeModal()
        await loadCompanies(meta.current_page)
    } else {
        const data = await res.json().catch(()=>null)
        toast.error(data?.message || 'Erro ao atualizar')
    }
}

async function unlink(cu: any){
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
    const res = await fetch(`/admin/companies/${cu.company.id}/users/${cu.id}`,{
        method:'DELETE',
        headers:{'Accept':'application/json','X-CSRF-TOKEN':token}
    })
    if (res.ok){
        activeCu.value = null
        await loadCompanies(meta.current_page)
    } else {
        const data = await res.json().catch(()=>null)
        toast.error(data?.message || 'Erro ao desvincular')
    }
}

async function submit(){
    if (!user) return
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

    // Ensure capitalization once more before sending
    form.first_name = capitalize(form.first_name)
    form.last_name = capitalize(form.last_name)

    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

    try {
        const res = await fetch(`/admin/users/${user.id}`, {
            method: 'PATCH',
            headers: {
                'Content-Type': 'application/json',
                'X-CSRF-TOKEN': token,
                'Accept': 'application/json'
            },
            body: JSON.stringify(form)
        })

        if (res.redirected) {
            window.location.href = res.url
            return
        }

        if (!res.ok) {
            const data = await res.json()
            console.log('Resposta do servidor:', data)

            if (data.errors && data.errors.duplicate) {
                const dup = data.errors.duplicate
                // dup may have 'both' or 'email'/'phone'
                if (dup.both) {
                    errorMessages.value.push({ text: 'Email e WhatsApp já estão sendo utilizados', url: dup.both })
                } else {
                    if (dup.email) errorMessages.value.push({ text: 'O e-mail que você está tentando utilizar já está cadastrado', url: dup.email })
                    if (dup.phone) errorMessages.value.push({ text: 'O WhatsApp que você está tentando utilizar já está cadastrado', url: dup.phone })
                }
                return
            }

            if (data.errors) {
                // Handle notify error specifically
                if (data.errors.notify) {
                    errors.notify = Array.isArray(data.errors.notify) ? data.errors.notify[0] : String(data.errors.notify)
                    return
                }
                
                const firstError = Object.values(data.errors)[0]
                errorMessages.value.push({ text: Array.isArray(firstError) ? firstError[0] : String(firstError) })
            }
        } else {
            // Success - show success toast and stay on page
            toast.success('Usuário atualizado com sucesso!')
            // Limpar mensagens de erro
            errorMessages.value = []
            errors.first_name = ''
            errors.last_name = ''
            errors.email = ''
            errors.phone = ''
            errors.notify = ''
        }
    } catch (error) {
        errorMessages.value.push({ text: 'Erro ao tentar atualizar usuário' })
    }
}

// init
loadCompanies()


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
