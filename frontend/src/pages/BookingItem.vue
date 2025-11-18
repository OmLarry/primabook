<template>
  <div class="booking-page container">
    <h1 class="title">{{ item?.name || 'Memuat...' }}</h1>

    <p v-if="item" class="subtitle">
      Slot tersedia:
      {{ item.slot_start?.substring(0,5) }}–{{ item.slot_end?.substring(0,5) }}
      • Interval: {{ item.slot_interval }} menit
    </p>

    <div class="options">
      <div
        v-for="opt in item?.options || []"
        :key="opt.id"
        class="card"
        :class="{ disabled: opt.status !== 'available' }"
        role="button"
        tabindex="0"
        @click="opt.status === 'available' && goOption(opt.id)"
        @keydown.enter.prevent="opt.status === 'available' && goOption(opt.id)"
        @keydown.space.prevent="opt.status === 'available' && goOption(opt.id)"
        :aria-disabled="opt.status !== 'available' ? 'true' : 'false'"
        :title="opt.status !== 'available' ? ('Tidak tersedia: ' + opt.status) : 'Klik untuk booking'"
      >
        <div class="thumb">
          <img :src="(opt.gallery && opt.gallery[0]) || opt.image_url || placeholder" alt="" />
          <div v-if="opt.status !== 'available'" class="badge-status">
            {{ statusLabel(opt.status) }}
          </div>
        </div>

        <div class="meta">
          <h3>{{ opt.name }}</h3>

          <div v-if="opt.status === 'available'" class="hint-chip">Klik Untuk Booking</div>
          <div v-else class="hint-chip disabled-chip">{{ statusLabel(opt.status) }}</div>

          <!-- show capacity/size if present -->
          <div class="meta-info" v-if="opt.capacity || opt.size_w || opt.size_h">
            <small v-if="opt.capacity">Kapasitas: {{ opt.capacity }} orang</small>
            <small v-if="opt.size_w || opt.size_h"> • Ukuran: {{ opt.size_w ?? 0 }} × {{ opt.size_h ?? 0 }} m</small>
          </div>
        </div>
      </div>
    </div>

    <div v-if="!item" class="loading">Memuat data...</div>
    <div v-else-if="(item.options || []).length === 0" class="empty">Belum ada opsi untuk item ini.</div>
  </div>
</template>

<script setup>
import { ref, watch, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api.js'

const route = useRoute()
const router = useRouter()

const item = ref(null)
const placeholder = 'https://via.placeholder.com/640x360?text=No+Image'

async function load () {
  const slug = route.params.slug
  try {
    const res = await api.get(`/items/${slug}`)
    item.value = res.data
  } catch (err) {
    console.error('Gagal load item:', err)
    item.value = null
  }
}

function goOption (id) {
  const slug = route.params.slug
  // pindah ke route option (ini akan bekerja jika router terdaftar)
  router.push({ path: `/booking/${slug}/option/${id}` })
}

function statusLabel (code) {
  if (!code) return 'Unknown'
  return ({
    'available': 'Tersedia',
    'maintenance': 'Perawatan',
    'unavailable': 'Tidak Tersedia'
  }[code] || code)
}

onMounted(load)
watch(() => route.params.slug, load)
</script>

<style scoped>
/* Biar tidak ketutup header fixed */
.booking-page { padding-top: 84px; } /* sesuaikan dengan tinggi header */

.container { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
.title { font-size: 28px; font-weight: 800; color: #0f172a; }
.subtitle { color: #334155; margin-top: 6px; }

.options {
  margin-top: 18px;
  display: grid;
  grid-template-columns: repeat(auto-fill, minmax(260px, 1fr));
  gap: 14px;
}
.card {
  background: #fff; border: 1px solid #e2e8f0; border-radius: 14px;
  overflow: hidden; cursor: pointer; transition: transform .15s, box-shadow .15s, border-color .15s;
  box-shadow: 0 6px 16px rgba(2,6,23,.04);
  outline: none;
  display: flex; flex-direction: column;
}
.card:hover { transform: translateY(-4px); box-shadow: 0 14px 36px rgba(2,6,23,.10); border-color: #cbd5e1; }
.card:focus-visible { box-shadow: 0 0 0 4px rgba(59,130,246,.15); }

.card.disabled {
  cursor: not-allowed;
  opacity: 0.72;
  transform: none;
  box-shadow: none;
}
.card.disabled:hover { transform: none; box-shadow: none; border-color: #e5e7eb; }

/* thumb + badge */
.thumb { height: 150px; background:#f1f5f9; display:flex; align-items:center; justify-content:center; position:relative; }
.thumb img { width: 100%; height:100%; object-fit:cover; display:block; }

/* status badge pada thumb */
.badge-status {
  position: absolute;
  left: 8px;
  top: 8px;
  background: rgba(0,0,0,0.7);
  color: #fff;
  padding: 6px 10px;
  border-radius: 999px;
  font-weight: 700;
  font-size: 13px;
  text-transform: none;
}

/* meta area */
.meta { padding: 12px; display:flex; flex-direction:column; gap:8px; align-items:center; }
.meta h3 { margin: 0; color:#0f172a; text-align: center; }

/* hint chip (hitam) */
.hint-chip {
  display: inline-block;
  background: rgba(0,0,0,0.85);
  color: #fff;
  font-size: 14px;
  text-align: center;
  padding: 8px 12px;
  border-radius: 10px;
  transition: background .25s ease, transform .12s ease;
  user-select: none;
}
.card:hover .hint-chip { background: rgba(0,0,0,0.65); transform: translateY(-2px); }

/* disabled chip slightly gray */
.disabled-chip {
  background: rgba(31,41,55,0.9);
  opacity: 0.85;
}

/* extra meta info */
.meta-info { display:flex; gap:10px; color:#475569; font-size:13px; justify-content:center; }

/* responsive smaller height */
@media (max-width: 640px) {
  .thumb { height: 120px; }
  .hint-chip { padding: 6px 10px; font-size: 13px; }
}
</style>
