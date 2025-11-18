<template>
  <div class="admin-wrap">
    <aside class="sidebar">
      <div class="brand">Admin · PrimaBook</div>

      <nav>
        <RouterLink to="/admin" exact-active-class="active">Dashboard</RouterLink>
        <RouterLink to="/admin/items" exact-active-class="active">Items</RouterLink>
        <RouterLink to="/admin/banners" exact-active-class="active">Banners</RouterLink>
        <RouterLink to="/admin/posts" exact-active-class="active">Posts</RouterLink>
        <RouterLink to="/admin/pages" exact-active-class="active">Pages</RouterLink>

        <!-- ==== DITAMPILKAN HANYA UNTUK ADMIN ==== -->
        <template v-if="isAdmin()">
          <RouterLink to="/admin/bookings" exact-active-class="active">Bookings</RouterLink>
        </template>
        <!-- ====================================== -->

        <RouterLink to="/admin/users" exact-active-class="active">Users</RouterLink>

        <RouterLink to="/" class="back">← Kembali ke Situs</RouterLink>
      </nav>
    </aside>

    <main class="content">
      <RouterView />
    </main>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { RouterLink, RouterView } from 'vue-router'
import { api } from '@/api.js'

const me = ref(null)

onMounted(async () => {
  try {
    const res = await api.get('/auth/me')
    me.value = res.data
  } catch (err) {
    me.value = null
  }
})

const isAdmin = () => me.value?.role === 'Admin'
</script>



<style scoped>
.admin-wrap { display:flex; min-height: calc(100vh - 60px); } /* sisakan headermu */
.sidebar {
  width: 240px; background:#0f172a; color:#fff; padding:16px; position:sticky; top:60px; height: calc(100vh - 60px);
}
.brand { font-weight:800; margin-bottom:12px; }
nav { display:flex; flex-direction:column; gap:6px; }
a { color:#cbd5e1; text-decoration:none; padding:8px 10px; border-radius:8px; }
a.active, a:hover { background:#1e293b; color:#fff; }
a.back { margin-top:auto; background:#0b1220; }
.content { flex:1; padding:20px; }
</style>
