<template>
  <div class="post-page">
    <div v-if="!post" class="loading">Memuat...</div>

    <article v-else class="post-content">
      <img v-if="post.image_url" :src="post.image_url" class="post-banner" />
      <h1>{{ post.title }}</h1>
      <div class="meta">
        <span>📅 {{ formatDate(post.created_at) }}</span>
      </div>
      <div v-html="post.body" class="body"></div>
    </article>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute } from 'vue-router'
import { api } from '@/api.js'

const post = ref(null)
const route = useRoute()

async function load() {
  try {
    const res = await api.get(`/posts/${route.params.slug}`)
    post.value = res.data
  } catch (err) {
    console.error(err)
  }
}

function formatDate(dateStr) {
  const date = new Date(dateStr)
  return date.toLocaleDateString('id-ID', {
    year: 'numeric',
    month: 'long',
    day: 'numeric'
  })
}

onMounted(load)
</script>

<style scoped>
.post-page {
  max-width: 900px;
  margin: 0 auto;
  background: #fff;
  padding: 24px;
  min-height: 100vh;
}
.post-banner {
  width: 100%;
  height: 300px;
  object-fit: cover;
  border-radius: 12px;
  margin-bottom: 20px;
}
h1 {
  margin-bottom: 8px;
  color: #0f172a;
}
.meta {
  color: #64748b;
  margin-bottom: 16px;
}
.body {
  color: #334155;
  line-height: 1.6;
}
.loading {
  text-align: center;
  padding: 80px;
  color: #64748b;
}
</style>
