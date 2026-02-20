<template>
  <AppLayout>
    <Head title="Criar Credencial" />

    <CompanyLayout :company="company" current="keys">
      <section class="px-4 md:px-6 pt-0 pb-4 md:pb-6">
        <div class="flex items-center gap-2 mb-5">
          <h1 class="text-lg font-semibold text-white">Credencial</h1>
        </div>

        <form @submit.prevent="submit" class="max-w-2xl bg-neutral-900 border border-neutral-800 rounded p-6 space-y-4">
          <!-- Tipo -->
          <div>
            <label class="block">
              <span class="text-sm text-neutral-300 font-medium">Tipo de Credencial *</span>
              <select
                v-model="form.type"
                @change="onTypeChange"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                required
              >
                <option value="">Selecione um tipo...</option>
                <option value="simple">Simples</option>
                <option value="ftps">FTPS</option>
                <option value="ssh">SSH</option>
                <option value="smtp">SMTP</option>
                <option value="api">API</option>
                <option value="database">Banco de Dados</option>
              </select>
              <span v-if="form.errors.type" class="text-xs text-red-400 mt-1">{{ form.errors.type }}</span>
            </label>
          </div>

          <!-- Campos dinâmicos por tipo -->
          <div v-if="form.type" class="space-y-4 pt-4 border-t border-neutral-700">
            <!-- SIMPLE: URL, Login, Password -->
            <template v-if="form.type === 'simple'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">URL *</span>
                  <input
                    v-model="form.host"
                    type="url"
                    placeholder="https://app.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Email *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario@example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <div class="mt-1 flex items-center gap-2">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="••••••••"
                      class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                    />
                    <button
                      type="button"
                      @click="toggleShow"
                      class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:bg-neutral-600 transition-colors"
                      title="Mostrar/Ocultar senha"
                    >
                      <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      @click="generatePassword"
                      class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 transition-colors"
                      title="Gerar senha aleatória"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                    </button>
                  </div>
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1 block">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- FTPS: Host, Port, Login, Password -->
            <template v-if="form.type === 'ftps'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="ftp.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="21"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <div class="mt-1 flex items-center gap-2">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="••••••••"
                      class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                    />
                    <button
                      type="button"
                      @click="toggleShow"
                      class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:bg-neutral-600 transition-colors"
                      title="Mostrar/Ocultar senha"
                    >
                      <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      @click="generatePassword"
                      class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 transition-colors"
                      title="Gerar senha aleatória"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                    </button>
                  </div>
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1 block">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- SSH: Host, Port, Login, Password -->
            <template v-if="form.type === 'ssh'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="ssh.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="22"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <div class="mt-1 flex items-center gap-2">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="••••••••"
                      class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                    />
                    <button
                      type="button"
                      @click="toggleShow"
                      class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:bg-neutral-600 transition-colors"
                      title="Mostrar/Ocultar senha"
                    >
                      <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      @click="generatePassword"
                      class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 transition-colors"
                      title="Gerar senha aleatória"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                    </button>
                  </div>
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1 block">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- SMTP: Host, Port, Login, Password -->
            <template v-if="form.type === 'smtp'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="smtp.gmail.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="587"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Login / Email *</span>
                  <input
                    v-model="form.login"
                    type="email"
                    placeholder="email@example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <div class="mt-1 flex items-center gap-2">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="••••••••"
                      class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                    />
                    <button
                      type="button"
                      @click="toggleShow"
                      class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:bg-neutral-600 transition-colors"
                      title="Mostrar/Ocultar senha"
                    >
                      <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      @click="generatePassword"
                      class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 transition-colors"
                      title="Gerar senha aleatória"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                    </button>
                  </div>
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1 block">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- DATABASE: Host, Port, Login, Password -->
            <template v-if="form.type === 'database'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Host *</span>
                  <input
                    v-model="form.host"
                    type="text"
                    placeholder="db.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Porta *</span>
                  <input
                    v-model="form.port"
                    type="number"
                    placeholder="3306"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.port" class="text-xs text-red-400 mt-1">{{ form.errors.port }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Usuário *</span>
                  <input
                    v-model="form.login"
                    type="text"
                    placeholder="usuario"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.login" class="text-xs text-red-400 mt-1">{{ form.errors.login }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">Senha *</span>
                  <div class="mt-1 flex items-center gap-2">
                    <input
                      :type="showPassword ? 'text' : 'password'"
                      v-model="form.password"
                      placeholder="••••••••"
                      class="flex-1 px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                    />
                    <button
                      type="button"
                      @click="toggleShow"
                      class="px-3 py-2 bg-neutral-700 rounded text-neutral-100 hover:bg-neutral-600 transition-colors"
                      title="Mostrar/Ocultar senha"
                    >
                      <svg v-if="!showPassword" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" />
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />
                      </svg>
                      <svg v-else xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" class="h-5 w-5 transition-opacity duration-300">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.894 7.894L21 21m-3.228-3.228-3.65-3.65m0 0a3 3 0 1 0-4.243-4.243m4.242 4.242L9.88 9.88" />
                      </svg>
                    </button>
                    <button
                      type="button"
                      @click="generatePassword"
                      class="px-3 py-2 bg-blue-600 rounded text-white hover:bg-blue-700 transition-colors"
                      title="Gerar senha aleatória"
                    >
                      <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor" :class="['h-5 w-5', {'animate-spin-slow': isGenerating}]">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M16.023 9.348h4.992v-.001M2.985 19.644v-4.992m0 0h4.992m-4.993 0 3.181 3.183a8.25 8.25 0 0 0 13.803-3.7M4.031 9.865a8.25 8.25 0 0 1 13.803-3.7l3.181 3.182m0-4.991v4.99" />
                      </svg>
                    </button>
                  </div>
                  <span v-if="form.errors.password" class="text-xs text-red-400 mt-1 block">{{ form.errors.password }}</span>
                </label>
              </div>
            </template>

            <!-- API: Credentials JSON -->
            <template v-if="form.type === 'api'">
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">URL Base da API *</span>
                  <input
                    v-model="form.host"
                    type="url"
                    placeholder="https://api.example.com"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors.host" class="text-xs text-red-400 mt-1">{{ form.errors.host }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">API Key *</span>
                  <input
                    v-model="form.credentials.api_key"
                    type="password"
                    placeholder="sk_live_xxxxx"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors['credentials.api_key']" class="text-xs text-red-400 mt-1">{{ form.errors['credentials.api_key'] }}</span>
                </label>
              </div>
              <div>
                <label class="block">
                  <span class="text-sm text-neutral-300 font-medium">API Secret *</span>
                  <input
                    v-model="form.credentials.api_secret"
                    type="password"
                    placeholder="••••••••"
                    class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
                  />
                  <span v-if="form.errors['credentials.api_secret']" class="text-xs text-red-400 mt-1">{{ form.errors['credentials.api_secret'] }}</span>
                </label>
              </div>
            </template>
          </div>

          <!-- Descrição (por último) -->
          <div class="pt-4 border-t border-neutral-700">
            <label class="block">
              <span class="text-sm text-neutral-300 font-medium">Descrição (Observação)</span>
              <textarea
                v-model="form.description"
                placeholder="Ex: Conta de email do administrativo"
                rows="3"
                class="mt-1 w-full px-3 py-2 bg-neutral-800 border border-neutral-700 rounded text-white placeholder-neutral-500 focus:border-blue-500 focus:ring-1 focus:ring-blue-500 transition"
              />
              <span v-if="form.errors.description" class="text-xs text-red-400 mt-1">{{ form.errors.description }}</span>
            </label>
          </div>

          <!-- Buttons -->
          <div class="flex gap-3 pt-4 border-t border-neutral-700">
            <button
              type="submit"
              :disabled="form.processing"
              class="px-4 py-2 bg-blue-600 hover:bg-blue-700 disabled:bg-neutral-700 text-white rounded transition-colors"
            >
              {{ form.processing ? 'Salvando...' : 'Salvar Credencial' }}
            </button>
            <Link
              :href="`/admin/companies/${company.id}/keys`"
              class="px-4 py-2 bg-neutral-800 hover:bg-neutral-700 text-white rounded transition-colors"
            >
              Cancelar
            </Link>
          </div>
        </form>
      </section>
    </CompanyLayout>
  </AppLayout>
</template>

<script setup>
import { defineProps, ref } from 'vue'
import AppLayout from '@/Layouts/AppLayout.vue'
import CompanyLayout from '@/components/CompanyLayout.vue'
import { Link, Head } from '@inertiajs/vue3'
import { useForm } from '@inertiajs/vue3'
import { useToast } from 'vue-toastification'

const props = defineProps({
  company: Object,
})

const toast = useToast()
const idempotency_key = ref('')
const showPassword = ref(false)
const isGenerating = ref(false)

const form = useForm({
  type: 'simple',
  description: '',
  host: '',
  port: '',
  login: '',
  password: '',
  credentials: {
    api_key: '',
    api_secret: '',
  },
  idempotency_key: '',
})

const generateUUID = () => {
  return 'xxxxxxxx-xxxx-4xxx-yxxx-xxxxxxxxxxxx'.replace(/[xy]/g, c => {
    const r = (Math.random() * 16) | 0
    return ((c === 'x' ? r : (r & 0x3) | 0x8).toString(16))
  })
}

const toggleShow = () => {
  showPassword.value = !showPassword.value
}

const generatePassword = () => {
  isGenerating.value = true
  const chars = 'abcdefghijklmnopqrstuvwxyzABCDEFGHIJKLMNOPQRSTUVWXYZ0123456789!@#$%^&*()_+-='
  let pw = ''
  for (let i = 0; i < 12; i++) pw += chars.charAt(Math.floor(Math.random() * chars.length))
  form.password = pw
  toast.success('Senha gerada com sucesso!')
  
  setTimeout(() => {
    isGenerating.value = false
  }, 1000)
}

const onTypeChange = () => {
  // Limpar campos ao trocar tipo
  form.host = ''
  form.port = ''
  form.login = ''
  form.password = ''
  form.credentials = {
    api_key: '',
    api_secret: '',
  }
}

const submit = () => {
  // Generate idempotency key if not already set
  if (!idempotency_key.value) {
    idempotency_key.value = generateUUID()
  }
  
  // Include idempotency_key in form data
  form.idempotency_key = idempotency_key.value
  
  form.post(`/admin/companies/${props.company.id}/keys`, {
    onSuccess: () => {
      toast.success('Credencial criada com sucesso!')
    },
    onError: () => {
      toast.error('Erro ao criar a credencial')
    },
  })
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
