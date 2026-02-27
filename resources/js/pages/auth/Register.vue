<script setup lang="ts">
import { Head, Link, usePage, router } from '@inertiajs/vue3'
import { ref, onMounted } from 'vue'

const first_name = ref('')
const last_name = ref('')
const email = ref('')
const phone = ref('')
const phoneDisplay = ref('')
const password = ref('')
const password_confirmation = ref('')
const message = ref('')
const isValidating = ref(false)
const firstNameError = ref('')
const lastNameError = ref('')
const phoneError = ref('')
const appVersion = ref('')

const formatPhone = (value: string) => {
    let cleaned = value.replace(/\D/g, '');
    if (cleaned.length > 11) cleaned = cleaned.slice(0, 11);

    if (cleaned.length <= 10) {
        return cleaned.replace(/^(\d{0,2})(\d{0,4})(\d{0,4}).*/, (_, ddd, part1, part2) =>
            [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')
        );
    } else {
        return cleaned.replace(/^(\d{0,2})(\d{0,5})(\d{0,4}).*/, (_, ddd, part1, part2) =>
            [ddd && `(${ddd}`, ddd && part1 ? `) ${part1}` : part1, part2 && `-${part2}`].filter(Boolean).join('')
        );
    }
};

const onPhoneInput = (e: Event) => {
    const target = e.target as HTMLInputElement;
    // raw input
    const raw = target.value || ''
    // keep only digits
    let digits = raw.replace(/\D/g, '')
    // truncate to max 11 digits
    if (digits.length > 11) digits = digits.slice(0, 11)
    // store digits-only value for backend
    phone.value = digits
    // format for display
    const formatted = formatPhone(digits)
    phoneDisplay.value = formatted
    // update actual input value shown
    target.value = formatted
    // clear error if now valid length
    if (phone.value.length >= 10) {
        phoneError.value = ''
    }
};

const capitalize = (s: string) => {
    if (!s) return ''
    s = s.trim()
    return s.charAt(0).toUpperCase() + s.slice(1).toLowerCase()
}

const onFirstNameInput = (e: Event) => {
    const target = e.target as HTMLInputElement
    const v = target.value.trim()
    if (!v) {
        first_name.value = ''
        firstNameError.value = 'O primeiro nome é obrigatório.'
        target.value = ''
        return
    }
    const parts = v.split(/\s+/)
    if (parts.length > 1) {
        // keep only first token but show error to inform user
        firstNameError.value = 'Apenas uma palavra é permitida no primeiro nome.'
    } else {
        firstNameError.value = ''
    }
    const token = capitalize(parts[0])
    target.value = token
    first_name.value = token
}

const onLastNameInput = (e: Event) => {
    const target = e.target as HTMLInputElement
    const v = target.value.trim()
    if (!v) {
        last_name.value = ''
        lastNameError.value = 'O sobrenome é obrigatório.'
        target.value = ''
        return
    }
    const parts = v.split(/\s+/)
    if (parts.length > 1) {
        lastNameError.value = 'Apenas uma palavra é permitida no sobrenome.'
    } else {
        lastNameError.value = ''
    }
    const token = capitalize(parts[0])
    target.value = token
    last_name.value = token
}

onMounted(() => {
    const page = usePage()
    appVersion.value = (page.props as any).app_version || '0.0.0'
    if ((page.props as any).auth?.user) {
        router.visit('/dashboard')
    }
})

async function submit(e: Event) {
    e.preventDefault()
    message.value = ''
    // front-end validations for names
    if (!first_name.value) {
        firstNameError.value = 'O primeiro nome é obrigatório.'
    }
    if (!last_name.value) {
        lastNameError.value = 'O sobrenome é obrigatório.'
    }
    // ensure phone digits are synced from display (fallback)
    const digitsFromDisplay = (phoneDisplay.value || '').replace(/\D/g, '')
    if (digitsFromDisplay) {
        phone.value = digitsFromDisplay.slice(0, 11)
        // update formatted display just in case
        phoneDisplay.value = formatPhone(phone.value)
    }

    // phone must be exactly 10 or 11 digits
    if (!phone.value || (phone.value.length !== 10 && phone.value.length !== 11)) {
        phoneError.value = 'WhatsApp informado é inválido.'
        message.value = 'Corrija os campos indicados.'
        return
    }
    if (firstNameError.value || lastNameError.value) {
        message.value = 'Corrija os campos indicados.'
        return
    }
    // ensure capitalization once more before sending
    first_name.value = capitalize(first_name.value)
    last_name.value = capitalize(last_name.value)
    // normalize email to lowercase
    if (email.value) {
        email.value = email.value.trim().toLowerCase()
    }
    const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''

    const res = await fetch('/register', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
            'X-CSRF-TOKEN': token,
            'Accept': 'application/json'
        },
        credentials: 'same-origin',
        body: JSON.stringify({
            first_name: first_name.value,
            last_name: last_name.value,
            email: email.value,
            phone: phone.value,
            password: password.value,
            password_confirmation: password_confirmation.value,
            role: 'user',
            status: true
        })
    })

    if (res.redirected) {
        window.location.href = res.url
        return
    }

    if (!res.ok) {
        try {
            const data = await res.json()
                const emailUnique = data.errors.email && data.errors.email.includes('validation.unique');
                const phoneUnique = data.errors.phone && data.errors.phone.includes('validation.unique');
                const emailRequired = data.errors.email && data.errors.email.includes('validation.required');
                const phoneRequired = data.errors.phone && data.errors.phone.includes('validation.required');

                if (emailUnique && phoneUnique) {
                    message.value = 'E-mail e WhatsApp já cadastrados.';
                } else if (emailUnique) {
                    message.value = 'E-mail já cadastrado.';
                } else if (phoneUnique) {
                    message.value = 'WhatsApp já cadastrado.';
                } else if (emailRequired && phoneRequired) {
                    message.value = 'E-mail e WhatsApp são obrigatórios.';
                } else if (emailRequired) {
                    message.value = 'O e-mail é obrigatório.';
                } else if (phoneRequired) {
                    message.value = 'O WhatsApp é obrigatório.';
                } else {
                    // Exibe o primeiro erro encontrado
                    const firstError = Object.values(data.errors)[0];
                    message.value = Array.isArray(firstError) ? firstError[0] : firstError;
                }
        } catch {
            message.value = 'Erro ao tentar registrar'
        }
    }
}
</script>

<template>
    <div class="flex flex-col md:flex-row justify-center items-center min-h-screen relative bg-[#0a0a0a]">
        <!-- Esquerda: logo + frase -->
        <div class="w-full md:w-1/2 flex flex-col justify-center items-center md:items-start px-8 md:px-20 mb-10 md:mb-0">
            <img src="/logobranca.webp" alt="SQUAGI" class="max-w-[250px] mb-4" />
            <p class="hidden md:block text-lg font-semibold leading-snug max-w-md text-center md:text-left text-white">
                Cadastre-se agora e aproveite nossos serviços para alavancar seu negócio.
            </p>
        </div>

        <!-- Direita: formulário -->
        <div class="w-full md:w-1/3 flex justify-center px-4 md:px-0">
            <div class="bg-black/0 md:bg-black/40 p-8 rounded-xl shadow-lg w-full max-w-sm">
                <Head title="Cadastro" />

                <form @submit="submit" class="flex flex-col gap-4" novalidate>
                    <div class="text-lg font-semibold text-white mb-4">
                        Cadastro
                    </div>

                    <!-- Primeiro Nome -->
                    <div class="grid gap-1">
                        <input
                            v-model="first_name"
                            type="text"
                            placeholder="Primeiro nome"
                            required
                            autofocus
                            autocomplete="given-name"
                            class="custom-input"
                            @input="onFirstNameInput"
                        />
                        <div v-if="firstNameError" class="text-red-500 text-sm">{{ firstNameError }}</div>
                    </div>
                    
                    <!-- Sobrenome -->
                    <div class="grid gap-1">
                        <input
                            v-model="last_name"
                            type="text"
                            placeholder="Sobrenome"
                            required
                            autocomplete="family-name"
                            class="custom-input"
                            @input="onLastNameInput"
                        />
                        <div v-if="lastNameError" class="text-red-500 text-sm">{{ lastNameError }}</div>
                    </div>

                    <!-- Email -->
                    <div class="grid gap-1">
                        <input
                            v-model="email"
                            type="email"
                            placeholder="Email"
                            required
                            autocomplete="email"
                            class="custom-input"
                        />
                    </div>

                    <!-- Telefone -->
                    <div class="grid gap-1">
                        <input
                            v-model="phoneDisplay"
                            type="tel"
                            placeholder="(11) 99999-9999"
                            required
                            autocomplete="tel"
                            inputmode="numeric"
                            class="custom-input"
                            @input="onPhoneInput"
                        />
                        <div v-if="phoneError" class="text-red-500 text-sm">{{ phoneError }}</div>
                    </div>

                    <!-- Senha -->
                    <div class="grid gap-1">
                        <input
                            v-model="password"
                            type="password"
                            placeholder="Senha (mín. 8 caracteres)"
                            required
                            autocomplete="new-password"
                            class="custom-input"
                        />
                    </div>

                    <!-- Confirmação de Senha -->
                    <div class="grid gap-1">
                        <input
                            v-model="password_confirmation"
                            type="password"
                            placeholder="Confirme a senha"
                            required
                            autocomplete="new-password"
                            class="custom-input"
                        />
                    </div>

                    <!-- Mensagem de erro -->
                    <div v-if="message" class="text-red-500 text-sm">{{ message }}</div>

                    <!-- Botão -->
                    <button
                        type="submit"
                        class="w-full bg-green-600 hover:bg-green-700 text-white rounded-md py-2 mt-2"
                        :class="{'cursor-not-allowed opacity-50': isValidating}"
                        :disabled="isValidating"
                    >
                        {{ isValidating ? 'Validando...' : 'CADASTRE-SE' }}
                    </button>

                    <div class="text-center text-sm text-white mt-2">
                        Tem uma conta?
                        <Link href="/login" class="text-white hover:text-gray-300 no-underline">
                            Conecte-se
                        </Link>
                    </div>
                </form>
            </div>
        </div>

        <!-- Versão -->
        <p class="absolute bottom-2 right-4 text-sm text-gray-500">Versão: {{ appVersion }}</p>
    </div>
</template>

<style scoped>
.custom-input {
    background-color: #fff !important;
    color: #000 !important;
    border: 1px solid #ccc !important;
    border-radius: 6px;
    padding: 8px 12px;
    outline: none !important;
    width: 100%;
    font-size: 14px;
}

.custom-input::placeholder {
    color: #000 !important;
    opacity: 0.6;
}

/* Links */
a {
    color: #ffffff !important;
    text-decoration: none !important;
    font-weight: 500;
    font-size: 14px;
    transition: color 0.3s ease;
}

a:hover {
    text-decoration: underline;
}

/* Transparência no mobile */
@media (max-width: 768px) {
    .bg-black\/0 {
        background-color: transparent !important;
    }
}
</style>
