<template>
  <div class="home-page">
    <!-- FULLSCREEN HERO BANNER -->
    <section class="hero-banner" v-if="banners.length">
      <div
        class="hero-bg"
        :style="{ backgroundImage: `url(${banners[current].image_url})` }"
      ></div>

      <div class="hero-dark-overlay"></div>
      <div class="hero-overlay">
        <h1>{{ banners[current].title || 'Selamat Datang di PrimaBook' }}</h1>
        <p>Booking fasilitas olahraga & gedung secara online.</p>
        <button @click="scrollToItems" class="btn-cta">Mulai Booking</button>
      </div>
      <!-- Navigasi Banner -->
      <button class="nav left" @click="prev">&#10094;</button>
      <button class="nav right" @click="next">&#10095;</button>
    </section>

    <!-- SECTION LIST ITEM -->
    <section id="items" class="preview-list">
      <h2 class="section-title">Ruang Tersedia</h2>

      <article
        v-for="it in items"
        :key="it.id"
        class="preview-card"
        :style="bgStyle(it.image_url)"
        @click="goItem(it.slug)"
      >
        <div class="overlay"></div>
        <div class="inner">
          <h3 class="title">{{ it.name }}</h3>
          <button class="cta">Booking Sekarang!</button>
        </div>
      </article>

      <div v-if="!items.length" class="empty">Belum ada item yang ditampilkan.</div>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue'
import { api } from '@/api.js'
import { useRouter } from 'vue-router'
const router = useRouter()

const banners = ref([])
const current = ref(0)
const items = ref([])
let timer = null

function bgStyle(url) {
  const fallback = 'https://via.placeholder.com/1600x500?text=PrimaBook+Item'
  const img = (url && url.trim()) ? url : fallback
  return {
    backgroundImage: `url("${img}")`,
    backgroundSize: 'cover',
    backgroundPosition: 'center',
    backgroundRepeat: 'no-repeat'
  }
}

function goItem(slug) {
  const isLoggedIn = !!localStorage.getItem('token')
  if (!isLoggedIn) router.push('/signup')
  else router.push(`/booking/${slug}`)
}

async function load() {
  const [bRes, iRes] = await Promise.all([
    api.get('/banners'),
    api.get('/items')
  ])
  banners.value = bRes.data || []
  items.value = iRes.data || []
}

function next() {
  if (!banners.value.length) return
  current.value = (current.value + 1) % banners.value.length
}
function prev() {
  if (!banners.value.length) return
  current.value = (current.value - 1 + banners.value.length) % banners.value.length
}

function scrollToItems() {
  document.getElementById('items')?.scrollIntoView({ behavior: 'smooth' })
}

onMounted(async () => {
  await load()
  timer = setInterval(next, 5000)
})
onBeforeUnmount(() => timer && clearInterval(timer))
</script>

<style scoped>
.home-page {
  background: #fff;
  color: #0f172a;
  min-height: 100vh;
  overflow-x: hidden;
}

/* 🌄 Fullscreen Hero ala Petronas */
.hero-banner {
  position: relative;
  height: 100vh;
  overflow: hidden;
  display: flex;
  align-items: center;
  justify-content: center;
}

/* Gambar background */
.hero-bg {
  position: absolute;
  inset: 0;
  background-size: cover;
  background-position: center;
  background-repeat: no-repeat;
  z-index: 1;
  transform: scale(1.05);
  transition: transform 5s ease;
}
.hero-banner:hover .hero-bg {
  transform: scale(1.1);
}

/* 🔥 Overlay hitam lembut (10%) di atas gambar */
.hero-dark-overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.346); /* 10% */
  z-index: 2; /* di atas gambar, di bawah teks */
}

/* Teks & tombol di atas overlay */
.hero-overlay {
  position: relative;
  z-index: 3; /* pastikan di atas overlay */
  color: #fff;
  text-align: center;
  text-shadow: 0 3px 10px rgba(0, 0, 0, 0.6);
  max-width: 700px;
  padding: 0 16px;
  opacity: 0;
  transform: translateY(30px);
  animation: fadeUp 1.2s ease forwards;
  animation-delay: 0.3s;
}

@keyframes fadeUp {
  to {
    opacity: 1;
    transform: translateY(0);
  }
}
.hero-overlay h1 {
  font-family: var(--font-secondary);
  color: #ffffff;
  margin-top: 0;
}
.hero-overlay p {
  font-size: 1.2rem;
  margin-bottom: 1.2em;
}
.btn-cta {
  background: #1e3a8a;
  border: none;
  padding: 0.9em 2em;
  border-radius: 50px;
  color: white;
  font-weight: 600;
  font-size: 1.1rem;
  cursor: pointer;
  transition: background 0.3s, transform 0.3s;
}
.btn-cta:hover {
  background: #2e4cb8;
  transform: translateY(-3px);
}
.nav {
  position: absolute;
  top: 50%;
  transform: translateY(-50%);
  background: rgba(255, 255, 255, 0);
  border: none;
  width: 40px;
  height: 40px;
  border-radius: 50%;
  font-size: 22px;
  cursor: pointer;
  z-index: 3;
  display: grid;
  place-items: center;
}
.nav.left {
  left: 20px;
}
.nav.right {
  right: 20px;
}

/* 🪄 Item Cards */
.preview-list {
  max-width: 1200px;
  margin: 80px auto;
  padding: 0 16px 60px;
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.section-title {
  text-align: center;
  font-size: 2rem;
  font-weight: 700;
  color: #0f172a;
  margin-bottom: 20px;
}
.preview-card {
  position: relative;
  height: 180px;
  border-radius: 16px;
  overflow: hidden;
  cursor: pointer;
  background-size: cover;
  background-position: center;
  box-shadow: 0 10px 24px rgba(0, 0, 0, 0.08);
  transition: transform 0.25s ease, box-shadow 0.25s ease;
}
.preview-card:hover {
  transform: translateY(-3px);
  box-shadow: 0 14px 30px rgba(0, 0, 0, 0.12);
}
.preview-card .overlay {
  position: absolute;
  inset: 0;
  background: rgba(0, 0, 0, 0.35);
  transition: background 0.25s;
}
.preview-card:hover .overlay {
  background: rgba(0, 0, 0, 0.2);
}
.preview-card .inner {
  position: absolute;
  inset: 0;
  display: flex;
  flex-direction: column;
  align-items: center;
  justify-content: center;
  color: white;
  gap: 10px;
  text-align: center;
}
.preview-card .title {
  font-family: var(--font-secondary);
  color: #ffffff;
   margin-top: 0;
  text-shadow: 0 2px 8px rgba(255, 255, 255, 0.411);
}
.preview-card .cta {
  background: #fff;
  color: #1e3a8a;
  border: none;
  padding: 10px 16px;
  border-radius: 8px;
  font-weight: 700;
  cursor: pointer;
  box-shadow: 0 6px 18px rgba(255, 255, 255, 0.25);
  transition: transform 0.2s ease;
}
.preview-card .cta:hover {
  transform: translateY(-2px);
}
.empty {
  text-align: center;
  color: #64748b;
  padding: 20px;
}

@media (max-width: 640px) {
  .preview-card {
    height: 140px;
  }
  .preview-card .title {
    font-size: 1.3rem;
  }
}
</style>
