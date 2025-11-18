<template>
  <div>
    <h1>Dashboard</h1>
    <div class="grid">
      <div class="card" v-for="m in metrics" :key="m.key">
        <div class="label">{{ m.label }}</div>
        <div class="value">{{ stats[m.key] ?? '-' }}</div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { onMounted, ref } from 'vue'
import { api } from '@/api.js'

const stats = ref({})
const metrics = [
  { key:'users', label:'Users' },
  { key:'items', label:'Items' },
  { key:'options', label:'Options' },
  { key:'banners', label:'Banners' },
  { key:'posts', label:'Posts' },
  { key:'pages', label:'Pages' },
  { key:'bookings', label:'Bookings' },
]

onMounted(async () => {
  try {
    const { data } = await api.get('/admin/stats')
    stats.value = data || {}
  } catch (e) {
    console.error(e)
  }
})
</script>

<style scoped>
.grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(160px,1fr)); gap:12px; }
.card { background:#fff; border:1px solid #e5e7eb; border-radius:12px; padding:14px; }
.label { color:#64748b; font-size:14px; }
.value { font-size:28px; font-weight:800; color:#0f172a; }
</style>
