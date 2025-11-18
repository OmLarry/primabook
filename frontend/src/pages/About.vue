<template>
  <div class="page">
    <div v-if="!page" class="loading">Memuat...</div>

    <section v-else class="page-content">
      <header class="page-header">
        <h1>{{ page.title || 'Tentang Kami' }}</h1>
      </header>

      <article class="page-body" v-html="page.body"></article>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '@/api.js'

const page = ref(null)

async function load() {
  try {
    const res = await api.get('/pages/about')
    page.value = res.data
  } catch (err) {
    console.error('Gagal memuat halaman:', err)
  }
}

onMounted(load)
</script>

<style scoped>
.page {
  background: #fff;
  min-height: 100vh;
  padding: 32px 16px;
  max-width: 900px;
  margin: 0 auto;
}
.page-header {
  text-align: center;
  margin-bottom: 24px;
}
.page-header h1 {
  color: #0f172a;
  font-size: 32px;
  font-weight: 800;
}
.page-body {
  color: #334155;
  line-height: 1.8;
  font-size: 17px;
}
.loading {
  text-align: center;
  color: #64748b;
  padding: 80px 0;
}
</style>
