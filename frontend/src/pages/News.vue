<template>
  <div class="news-page">
    <header class="news-header">
      <h1>📰 Berita & Informasi</h1>
      <p>Dapatkan update terbaru seputar kegiatan dan fasilitas kami</p>
    </header>

    <section class="news-list">
      <article v-for="post in posts" :key="post.id" class="news-card" @click="goPost(post.slug)">
        <img :src="post.image_url || placeholder" alt="" class="news-thumb" />
        <div class="news-info">
          <h2>{{ post.title }}</h2>
          <p>{{ post.excerpt }}</p>
          <span class="readmore">Baca selengkapnya →</span>
        </div>
      </article>

      <div v-if="!posts.length" class="empty">Belum ada berita ditampilkan</div>
    </section>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api.js'

const posts = ref([])
const placeholder = 'https://via.placeholder.com/600x300?text=No+Image'
const router = useRouter()

async function load() {
  try {
    const res = await api.get('/posts')
    posts.value = res.data || []
  } catch (err) {
    console.error(err)
  }
}

function goPost(slug) {
  router.push(`/news/${slug}`)
}

onMounted(load)
</script>

<style scoped>
.news-page {
  background: #fff;
  min-height: 100vh;
  padding: 24px;
  max-width: 1000px;
  margin: 0 auto;
}
.news-header {
  text-align: center;
  margin-bottom: 24px;
}
.news-list {
  display: flex;
  flex-direction: column;
  gap: 20px;
}
.news-card {
  display: flex;
  gap: 16px;
  border-radius: 10px;
  overflow: hidden;
  background: #f8fafc;
  cursor: pointer;
  transition: box-shadow .25s ease, transform .25s ease;
}
.news-card:hover {
  box-shadow: 0 8px 24px rgba(0,0,0,.08);
  transform: translateY(-2px);
}
.news-thumb {
  width: 200px;
  height: 120px;
  object-fit: cover;
  flex-shrink: 0;
}
.news-info {
  padding: 12px;
  flex: 1;
}
.news-info h2 {
  margin: 0 0 8px;
  font-size: 20px;
  color: #0f172a;
}
.news-info p {
  margin: 0;
  color: #475569;
}
.readmore {
  display: inline-block;
  margin-top: 8px;
  font-weight: 600;
  color: #1d4ed8;
}
.empty {
  text-align: center;
  color: #64748b;
  padding: 20px 0;
}
@media (max-width: 640px) {
  .news-card {
    flex-direction: column;
  }
  .news-thumb {
    width: 100%;
    height: 180px;
  }
}
</style>
