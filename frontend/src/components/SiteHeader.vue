<template>
  <header
    class="site-header"
    :class="{ scrolled, transparent: isTransparent && !scrolled }"
  >
    <div class="container">
      <!-- LOGO -->
      <a :href="logoHref" class="logo" :title="logoTitle">
        <img :src="logoSrc" alt="Logo" />
      </a>

      <!-- NAV -->
      <nav class="nav">
        <RouterLink to="/" class="btn">Home</RouterLink>

        <!-- DROPDOWN: RUANG TERSEDIA -->
        <div class="user-menu" @mouseenter="openDropdown" @mouseleave="closeDropdown">
          <button class="btn" @click="toggleDropdown">Ruang Tersedia ▾</button>

          <transition name="fade">
            <div
              v-show="openItems"
              :class="['menu', { open: openItems }]"
              @mouseenter="cancelClose"
              @mouseleave="closeDropdown"
            >
              <button
                v-for="it in items"
                :key="it.id"
                class="menu-item"
                @click="goItem(it.slug)"
              >
                {{ it.name }}
              </button>
              <div v-if="!items.length" class="menu-empty">Belum ada item</div>
            </div>
          </transition>
        </div>

        <RouterLink to="/news" class="btn">News</RouterLink>
        <RouterLink to="/about" class="btn">Tentang Kami</RouterLink>

        <!-- USER MENU -->
        <div class="user-menu" @mouseenter="openUserMenu" @mouseleave="closeUserMenu">
          <button
            class="btn user-btn"
            :class="{ login: !loggedIn }"
            @click="!loggedIn ? goLogin() : null"
          >
            {{ loggedIn ? (username || 'Akun') : 'Login' }}
            <span v-if="loggedIn">▾</span>
          </button>

          <transition name="fade">
            <div
              v-show="openUser && loggedIn"
              :class="['menu', { open: openUser }]"
              @mouseenter="cancelCloseUserMenu"
              @mouseleave="closeUserMenu"
            >
              <button class="menu-item" @click="logout">Logout</button>
            </div>
          </transition>
        </div>
      </nav>
    </div>
  </header>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount, watch } from 'vue'
import { RouterLink, useRouter, useRoute } from 'vue-router'
import { api } from '@/api.js'

const router = useRouter()
const route = useRoute()

// Logo dinamis
const logoHref = ref(localStorage.getItem('logoHref') || '/')
const logoSrc = ref(localStorage.getItem('logoSrc') || '/vite.svg')
const logoTitle = ref(localStorage.getItem('logoTitle') || 'PrimaBook')

// State
const items = ref([])
const openItems = ref(false)
const openUser = ref(false)
const username = ref(localStorage.getItem('username') || null)
const loggedIn = ref(!!localStorage.getItem('token'))
const scrolled = ref(false)
const isTransparent = ref(false)

// Auth sync
function syncUser() {
  username.value = localStorage.getItem('username') || null
  loggedIn.value = !!localStorage.getItem('token')
}

// Header scroll
function handleScroll() {
  scrolled.value = window.scrollY > 50
}

// Recompute transparansi khusus halaman home
function recomputeTransparent() {
  isTransparent.value = route.path === '/'
}

// Logout
async function logout() {
  try { await api.post('/auth/logout') } catch {}
  localStorage.removeItem('token')
  localStorage.removeItem('username')
  syncUser()
  router.push('/')
}

// Navigasi item
function goItem(slug) {
  openItems.value = false
  if (!loggedIn.value) router.push('/signup')
  else router.push(`/booking/${slug}`)
}
function goLogin() {
  router.push('/login')
}

// Load items
async function loadItems() {
  try {
    const res = await api.get('/items')
    items.value = res.data || []
  } catch {
    items.value = []
  }
}

// Dropdown Ruang Tersedia
let closeTimeout = null
function openDropdown() {
  clearTimeout(closeTimeout)
  openItems.value = true
}
function closeDropdown() {
  closeTimeout = setTimeout(() => (openItems.value = false), 200)
}
function cancelClose() {
  clearTimeout(closeTimeout)
}
function toggleDropdown() {
  openItems.value = !openItems.value
}

// Dropdown User
let userCloseTimeout = null
function openUserMenu() {
  clearTimeout(userCloseTimeout)
  openUser.value = true
}
function closeUserMenu() {
  userCloseTimeout = setTimeout(() => (openUser.value = false), 200)
}
function cancelCloseUserMenu() {
  clearTimeout(userCloseTimeout)
}

// Lifecycle
onMounted(() => {
  loadItems()
  syncUser()
  window.addEventListener('storage', syncUser)
  window.addEventListener('scroll', handleScroll)
  recomputeTransparent() // penting saat refresh
})

onBeforeUnmount(() => {
  window.removeEventListener('storage', syncUser)
  window.removeEventListener('scroll', handleScroll)
})

// Reaktif saat pindah halaman
watch(() => route.path, () => {
  recomputeTransparent()
})
</script>

<style scoped>
/* ===================== */
/*  BASIC HEADER LAYOUT  */
/* ===================== */
.site-header {
  position: fixed;
  top: 0; left: 0; width: 100%;
  height: 72px;
  display: flex; align-items: center;
  z-index: 1000;
  overflow: visible;
  /* Default (halaman non-home, termasuk saat refresh) */
  background: rgba(255, 255, 255, 0.9);
  color: #111827;
  box-shadow: 0 4px 16px rgba(0,0,0,0.08);
  backdrop-filter: saturate(160%) blur(6px);
  transition: background .4s ease, box-shadow .4s ease, backdrop-filter .4s ease, color .2s ease;
}

/* Transparent (khusus home, sebelum scroll) */
.site-header.transparent {
  background: rgba(31, 30, 30, 0.5); /* abu-abu 50% */
  backdrop-filter: saturate(100%) blur(6px);
  box-shadow: none;
}
.site-header.transparent .btn,
.site-header.transparent .menu-item,
.site-header.transparent .user-btn {
  color: #fff;
}
.site-header.transparent .btn:hover {
  background: rgba(255, 255, 255, 0.15);
}

/* Saat scroll (mode solid) */
.site-header.scrolled {
  background: rgba(255, 255, 255, 0.9);
  color: #111827;
  box-shadow: 0 4px 16px rgba(0, 0, 0, 0.08);
  backdrop-filter: saturate(160%) blur(6px);
}

/* ===================== */
/*    NAVIGATION AREA    */
/* ===================== */
.container {
  max-width: 1200px;
  margin: 0 auto;
  padding: 0 16px;
  height: 100%;
  display: flex; align-items: center; justify-content: space-between;
}
.logo img { height: 38px; display: block; }

.nav { display: flex; align-items: center; gap: 10px; margin-left: auto; }

.btn {
  background: transparent;
  border: 1px solid transparent;
  padding: 8px 12px;
  border-radius: 8px;
  color: #0f172a;
  text-decoration: none;
  cursor: pointer;
  transition: all 0.25s ease;
}
.btn:hover { background: #e8f0ff; border-color: #dbeafe; }

/* Tombol login biru (saat belum login) */
.user-btn.login { color: #2563eb; font-weight: 600; }

/* ===================== */
/*        MENUS          */
/* ===================== */
/* --- Dropdown & User Menu Shared Styles --- */
.dropdown,
.user-menu {
  position: relative;
}

/* Default dropdown background: seperti user-menu */
.menu {
  position: absolute;
  top: 110%;
  left: 0;
  min-width: 220px;
  border-radius: 10px;
  border: 1px solid rgba(0,0,0,0.06);
  box-shadow: 0 10px 24px rgba(0,0,0,0.1);
  padding: 6px;
  opacity: 0;
  transform: translateY(-6px);
  pointer-events: none;
  transition: opacity .25s ease, transform .25s ease, background-color .25s ease;
  background: rgba(255,255,255,0.9);              /* sama dengan user-menu */
  color: #0f172a;
  backdrop-filter: saturate(140%) blur(6px);
  z-index: 2000;
}

.menu.open {
  opacity: 1;
  transform: translateY(0);
  pointer-events: auto;
}

/* Transparent mode dropdown (HOME) sama dengan user-menu */
.site-header.transparent .menu {
  background: rgba(17, 24, 39, 0.88);
  border-color: rgba(255, 255, 255, 0.12);
  color: #fff;
}
.site-header.transparent .menu .menu-item {
  color: #fff;
}
.site-header.transparent .menu .menu-item:hover {
  background: rgba(255, 255, 255, 0.08);
}

/* Saat scroll (solid mode) */
.site-header.scrolled .menu {
  background: rgba(255, 255, 255, 0.9);
  color: #0f172a;
  border-color: rgba(0, 0, 0, 0.06);
}

.menu-item {
  display: block; width: 100%; text-align: left; cursor: pointer;
  background: transparent; border: 0; padding: 10px 12px; border-radius: 8px;
  color: inherit; transition: background 0.25s ease;
}
.menu-item:hover { background: #f1f5f9; }
.menu-empty { padding: 10px 12px; color: #64748b; font-size: 14px; }

/* Animasi */
.fade-enter-active, .fade-leave-active { transition: opacity .25s ease, transform .25s ease; }
.fade-enter-from, .fade-leave-to { opacity: 0; transform: translateY(-6px); }

/* ===================== */
/*       RESPONSIVE      */
/* ===================== */
@media (max-width: 720px) {
  .container { flex-wrap: wrap; gap: 10px; }
  .btn { padding: 8px 10px; }
}
</style>
