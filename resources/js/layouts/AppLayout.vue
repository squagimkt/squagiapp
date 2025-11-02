<template>
  <div class="min-h-screen flex bg-[#121212]">
    <!-- Header fixo -->
    <header class="fixed top-0 left-0 right-0 h-14 bg-[#121212] border-b border-neutral-800/50 z-50 flex items-center justify-between px-3 sm:px-4">
      <div class="flex items-center gap-3 sm:gap-4">
        <!-- Toggle menu button -->
        <button
          @click="toggleSidebar"
          class="p-1.5 sm:p-2 text-white cursor-pointer"
          aria-label="Toggle menu"
        >
          <div class="menu-icon-container">
            <div :class="['menu-icon', { 'opened': isOpen }]">
              <span></span>
              <span></span>
              <span></span>
            </div>
          </div>
        </button>

        <!-- Logo -->
        <Link href="/dashboard" class="logo-container cursor-pointer">
          <img src="/logobranca.webp" alt="SQUAGI" class="logo h-5 sm:h-6" />
          <img src="/logo.webp" alt="SQUAGI" class="logo-hover h-5 sm:h-6" />
        </Link>
      </div>

      <div class="flex items-center gap-4">
        <!-- Botão de tela cheia -->
        <button
          @click="toggleFullscreen"
          class="hidden md:inline-flex p-2 hover:bg-neutral-800 rounded-lg text-white"
          :title="isFullscreen ? 'Sair da tela cheia' : 'Entrar em tela cheia'"
        >
          <svg
            v-if="!isFullscreen"
            class="w-6 h-6"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
          >
            <path d="M8 3H5a2 2 0 0 0-2 2v3m18 0V5a2 2 0 0 0-2-2h-3m0 18h3a2 2 0 0 0 2-2v-3M3 16v3a2 2 0 0 0 2 2h3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
          <svg
            v-else
            class="w-6 h-6"
            viewBox="0 0 24 24"
            fill="none"
            stroke="currentColor"
          >
            <path d="M8 3v3a2 2 0 0 1-2 2H3m18 0h-3a2 2 0 0 1-2-2V3m0 18v-3a2 2 0 0 1 2-2h3M3 16h3a2 2 0 0 1 2 2v3" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"/>
          </svg>
        </button>
      </div>
    </header>

    <!-- Backdrop overlay for mobile -->
    <div 
      v-if="isOpen" 
      class="fixed inset-0 z-40 md:hidden"
      @click="handleOutsideClick"
    ></div>

    <!-- Sidebar -->
    <aside
      ref="sidebarRef"
      :class="[
        'fixed left-0 top-14 h-[calc(100vh-3.5rem)] transition-all duration-200 ease-in-out z-50',
        'bg-[#121212] border-r border-neutral-800/50 overflow-hidden',
        !isOpen ? '-translate-x-full' : 'translate-x-0',
        isOpen ? 'w-64' : 'w-0'
      ]"
    >
      <div class="flex flex-col h-full">
        <nav class="flex-1 overflow-y-auto py-3 sm:py-4 w-64">
          <div class="px-2 sm:px-3">
            <!-- Companies component (only for user role) -->
            <Suspense v-if="userRole === 'user'" class="mb-3 sm:mb-4">
              <template #default>
                <SidebarCompanies :collapsed="false" />
              </template>
              <template #fallback>
                <div class="text-white text-sm">Carregando empresas...</div>
              </template>
            </Suspense>

            <!-- Dynamic sidebar based on user role -->
            <Suspense>
              <template #default>
                <component
                  :is="currentSidebar"
                  :collapsed="false"
                />
              </template>
              <template #fallback>
                <div class="text-white text-sm">Carregando menu...</div>
              </template>
            </Suspense>

            <!-- Role-specific navigation is handled by each sidebar component -->
          </div>
        </nav>

        <!-- Sidebar footer: user options -->
        <div class="px-2 sm:px-3 py-2 border-t border-neutral-800/20">
          <!-- User button -->
          <div class="relative">
            <button
              @click="toggleUserMenu"
              class="user-profile-btn text-sm sm:text-base"
            >
              <span class="user-profile-btn__name truncate">{{ $page.props.auth?.user?.first_name }} {{ $page.props.auth?.user?.last_name }}</span>
              <span class="user-profile-btn__email truncate text-xs sm:text-sm">{{ $page.props.auth?.user?.email }}</span>
            </button>

            <!-- Menu dropdown handled by sidebar-user component -->
            <sidebar-user v-if="isUserMenuOpen" @close="isUserMenuOpen = false" />
          </div>
        </div>
      </div>
    </aside>

    <!-- Main content area -->
    <div :class="[
      'flex-1 min-w-0 pt-14 transition-all duration-200',
      'w-full max-w-full overflow-x-hidden',
      isOpen ? 'md:ml-64' : 'md:ml-0'
    ]">
      <div class="bg-[#0a0a0a] min-h-[calc(100vh-3.5rem)] p-3 sm:p-4 md:p-8 text-white">
        <slot />
      </div>
    </div>

  </div>
</template>

<script setup lang="ts">
import { ref, computed, onMounted, onUnmounted, defineAsyncComponent, watch } from 'vue'
import { usePage, Link, router } from '@inertiajs/vue3'
import { useToast } from '@/composables/useToast'
// Sidebar nav styles
import '../../css/sidebar-nav.css'

defineOptions({
  name: 'AppLayout'
})

// Watch for Inertia page changes
router.on('before', () => {
  if (window.innerWidth < 768) {
    isOpen.value = false
  }
})

// Load sidebar components asynchronously
const SidebarUser = defineAsyncComponent(() => import('../components/sidebar/sidebar-user.vue'))
const SidebarCompanies = defineAsyncComponent(() => import('../components/sidebar/sidebar-companies.vue'))
const SidebarAdmin = defineAsyncComponent(() => import('../components/sidebar/sidebar-admin.vue'))
const SidebarService = defineAsyncComponent(() => import('../components/sidebar/sidebar-service.vue'))
const SidebarColab = defineAsyncComponent(() => import('../components/sidebar/sidebar-colab.vue'))

// Refs
const isOpen = ref(window?.innerWidth >= 768) // Start open only on desktop
const isFullscreen = ref(false)
const openMobile = ref(false)
const isUserMenuOpen = ref(false)
const sidebarRef = ref<HTMLElement | null>(null)

// Check if we're on mobile
const isMobile = () => window.innerWidth < 768

// Handle click outside sidebar
const handleOutsideClick = (event: MouseEvent) => {
  // Se clicou no botão de toggle, não fecha
  const toggleButton = document.querySelector('[aria-label="Toggle menu"]')
  if (toggleButton?.contains(event.target as Node)) {
    return
  }
  
  // Se clicou dentro do menu, não fecha
  if (sidebarRef.value?.contains(event.target as Node)) {
    return
  }
  
  // Se chegou aqui, clicou fora então fecha
  if (isMobile()) {
    isOpen.value = false
  }
}

// Toggle user menu
const toggleUserMenu = () => {
  isUserMenuOpen.value = !isUserMenuOpen.value
}

// NOTE: popstate handled in onMounted via handleRouteChange to avoid duplicate listeners

// Close user menu when clicking outside
const handleClickOutside = (event: MouseEvent) => {
  const target = event.target as Element
  if (isUserMenuOpen.value && !target.closest('.relative')) {
    isUserMenuOpen.value = false
  }
}

// Add/remove click listener
if (typeof window !== 'undefined') {
  onMounted(() => {
    document.addEventListener('click', handleClickOutside)
  })
  onUnmounted(() => {
    document.removeEventListener('click', handleClickOutside)
  })
}

// Menu items have been moved to role-specific sidebar components

// Computed
const pageTitle = computed(() => {
  const page = usePage()
  const title = (page.props as any).head?.title
  return typeof title === 'string' ? title.split(/\s*[-|]\s*SQUAGI/)[0].trim() : 'Dashboard'
})

const firstName = computed(() => {
  const page = usePage()
  const firstName = (page.props as any).auth?.user?.first_name
  return typeof firstName === 'string' ? firstName : ''
})

const currentPath = computed(() => window.location.pathname)

// Get user role from auth props
const userRole = computed(() => {
  const page = usePage()
  return (page.props as any).auth?.user?.role || ''
})

// Dynamic sidebar component based on user role
const currentSidebar = computed(() => {
  switch (userRole.value) {
    case 'admin':
      return SidebarAdmin
    case 'user':
      return SidebarService
    case 'colab':
      return SidebarColab
    default:
      return null
  }
})

// Centralized flash -> toast handler: show server flash success once from layout
const page = usePage()
const toast = useToast()
// watch flash.success and show toast centrally
watch(() => (page.props as any)?.flash?.success, (val) => {
  if (val) {
    toast.success(val)
  }
})

// Methods
const toggleSidebar = () => {
  // Only toggle if explicitly clicked
  isOpen.value = !isOpen.value
  
  // No mobile, previne scroll do body quando menu está aberto
  if (window.innerWidth < 768) {
    document.body.style.overflow = isOpen.value ? 'hidden' : ''
  }
}

// Ensure menu starts closed on mobile and stays open on desktop
if (typeof window !== 'undefined') {
  isOpen.value = window.innerWidth >= 768
}

const checkFullscreen = () => {
  return document.fullscreenElement !== null
}

// Named fullscreen change handler so we can remove it correctly
const onFullscreenChange = () => {
  isFullscreen.value = checkFullscreen()
  if (!isFullscreen.value) {
    isOpen.value = true // Abre o menu ao sair da tela cheia
  }
}

// Fecha o menu no mobile quando a rota muda
const handleRouteChange = () => {
  if (window.innerWidth < 768 && isOpen.value) {
    isOpen.value = false
    document.body.style.overflow = ''
  }
}

const toggleFullscreen = async () => {
  try {
    if (!checkFullscreen()) {
      await document.documentElement.requestFullscreen()
      isFullscreen.value = true
      isOpen.value = false // Fecha o menu ao entrar em tela cheia
    } else {
      await document.exitFullscreen()
      isFullscreen.value = false
      isOpen.value = true // Abre o menu ao sair da tela cheia
    }
  } catch (err) {
    console.error('Erro ao alternar tela cheia:', err)
  }
}

// Watch fullscreen and route changes
onMounted(() => {
  document.addEventListener('fullscreenchange', onFullscreenChange)

  // Watch for route changes to close mobile menu
  if (typeof window !== 'undefined') {
    window.addEventListener('popstate', handleRouteChange)
  }
})

onUnmounted(() => {
  document.removeEventListener('fullscreenchange', onFullscreenChange)
  
  if (typeof window !== 'undefined') {
    window.removeEventListener('popstate', handleRouteChange)
    document.body.style.overflow = '' // Restaura scroll ao desmontar
  }
})
</script>

<style scoped>
.fade-enter-active, .fade-leave-active { transition: opacity .2s ease }
.fade-enter-from, .fade-leave-to { opacity: 0 }

/* small visual helpers to match the screenshot look */
.bg-gradient-diag {
  background-image: repeating-linear-gradient(135deg, rgba(255,255,255,0.03) 0 6px, transparent 6px 12px);
}

/* Esconde a scrollbar mas mantém a funcionalidade */
.scrollbar-none {
  -ms-overflow-style: none;  /* IE and Edge */
  scrollbar-width: none;  /* Firefox */
}
.scrollbar-none::-webkit-scrollbar {
  display: none;  /* Chrome, Safari and Opera */
}

/* Logo hover effect styles */
.logo-container {
  position: relative;
  display: inline-block;
}

.logo, .logo-hover {
  transition: opacity 0.3s ease;
}

.logo-hover {
  position: absolute;
  top: 0;
  left: 0;
  opacity: 0;
}

/* Only show hover effect on desktop */
@media (min-width: 768px) {
  .logo-container:hover .logo {
    opacity: 0;
  }
  
  .logo-container:hover .logo-hover {
    opacity: 1;
  }
}

/* ensure main content doesn't overflow horizontally */
main { min-height: calc(100vh - 56px) }

/* Menu icon animation styles (three-line indicator) */
.menu-icon-container {
  width: 24px;
  height: 24px;
  display: flex;
  align-items: center;
  justify-content: center;
}

.menu-icon {
  position: relative;
  width: 20px;
  height: 16px;
  display: flex;
  flex-direction: column;
  justify-content: space-between;
}

.menu-icon span {
  display: block;
  height: 2px;
  background-color: currentColor;
  border-radius: 2px;
  transition: width 0.25s ease, opacity 0.25s ease, transform 0.25s ease;
}

/* Closed (compact) state: staggered widths */
.menu-icon:not(.opened) span:first-child {
  width: 50%;
}
.menu-icon:not(.opened) span:nth-child(2) {
  width: 75%;
}
.menu-icon:not(.opened) span:last-child {
  width: 100%;
}

/* Open state: uniform full-width lines */
.menu-icon.opened span {
  width: 100%;
}

</style>
