<template>
  <div class="container" v-if="loaded">
    <h1 class="title">{{ option?.name }}</h1>
    <p class="subtitle">Item: {{ item?.name }}</p>

    <!-- Gallery / Carousel -->
    <div class="gallery" v-if="images.length">
      <div class="frame">
        <img :src="images[current]" alt="" />
        <button class="nav left"  @click="prev" aria-label="Previous image">&#10094;</button>
        <button class="nav right" @click="next" aria-label="Next image">&#10095;</button>
      </div>

      <div class="thumbs" role="list">
        <button
          v-for="(src, i) in images"
          :key="i"
          class="thumb-btn"
          :class="{ active: i === current }"
          @click="current = i"
          :aria-pressed="i === current"
        >
          <img :src="src" alt="" />
        </button>
      </div>
    </div>

    <!-- Slot & Booking -->
    <div class="panel">
      <h3>Pilih Tanggal & Jam</h3>

      <div class="row">
        <label for="date">Tanggal</label>
        <input id="date" type="date" v-model="date" @change="refreshBooked" />
        <div class="spacer"></div>
        <div v-if="loadingBooked" class="small-muted">Memuat slot...</div>
      </div>

      <div class="times" v-if="times.length">
        <button
          v-for="t in times"
          :key="t"
          type="button"
          class="cell"
          :class="slotClass(t)"
          :disabled="isBooked(t) || busy"
          @click="selectTime(t)"
          @keydown.enter.prevent="selectTime(t)"
          @keydown.space.prevent="selectTime(t)"
        >
          <span class="time-label">{{ t }}</span>
          <small v-if="isBooked(t)" class="badge badge-booked">Terisi</small>
          <small v-else-if="t === time" class="badge badge-selected">Dipilih</small>
        </button>
      </div>

      <div v-else class="empty">Tidak ada slot tersedia.</div>

      <div class="actions">
        <button class="primary" :disabled="!date || !time || busy" @click="submitBooking">
          <span v-if="busy" class="loader"></span>
          Booking Sekarang
        </button>

        <button class="secondary" @click="resetSelection" :disabled="!time || busy">Batal Pilih</button>

        <div class="hint" v-if="booked.length">Terisi: {{ booked.join(', ') }}</div>
      </div>
    </div>
  </div>

  <div v-else class="loading">Memuat data...</div>
</template>

<script setup>
import { ref, computed, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api, getBookedTimes } from '@/api.js'

// state
const route = useRoute()
const router = useRouter()
const loaded = ref(false)
const option = ref(null)
const item = ref(null)

const images = ref([])
const current = ref(0)

const date = ref('')
const time = ref('')
const booked = ref([]) // ["09:00","10:00",...]
const loadingBooked = ref(false)
const busy = ref(false) // booking spinner

// generate time slots based on item.slot_start, slot_end, slot_interval
const times = computed(() => {
  if (!item.value) return []
  const start = (item.value.slot_start || '08:00').slice(0,5)
  const end   = (item.value.slot_end   || '22:00').slice(0,5)
  const step  = Number(item.value.slot_interval || 60)
  return makeSlots(start, end, step)
})

function makeSlots(start, end, step) {
  const pad = n => String(n).padStart(2, '0')
  const [sh, sm] = start.split(':').map(Number)
  const [eh, em] = end.split(':').map(Number)
  const out = []
  for (let m = sh*60 + sm; m <= eh*60 + em - step; m += step) {
    out.push(`${pad(Math.floor(m/60))}:${pad(m % 60)}`)
  }
  return out
}

// helpers for image URL normalization (relative -> absolute)
function resolveUrl(p) {
  if (!p) return p
  if (/^https?:\/\//i.test(p)) return p
  // remove duplicate /storage/storage
  const normalized = p.replace(/^\/+/, '')
  // if storage path already contains 'storage/', ok. else keep as-is for browser to resolve
  if (normalized.startsWith('storage/')) return ensureAbsolute('/' + normalized)
  return ensureAbsolute('/' + normalized)
}
function ensureAbsolute(path) {
  // if running on dev server with different host, use backend origin when path already absolute path
  // keep simple: if path begins with 'http' just return, else build using window.location.origin
  if (/^https?:\/\//i.test(path)) return path
  return window.location.origin.replace(/\/$/, '') + path
}

// load option + item
async function load() {
  const { slug, id } = route.params
  try {
    const optRes = await api.get(`/options/${id}`)
    option.value = optRes.data

    // gallery might be array of paths or comma-separated — normalize to array of absolute urls
    let gallery = []
    if (option.value.gallery) {
      if (Array.isArray(option.value.gallery)) gallery = option.value.gallery
      else {
        try { gallery = JSON.parse(option.value.gallery) } catch { gallery = String(option.value.gallery).split(',').map(s=>s.trim()) }
      }
    }
    images.value = (gallery.length ? gallery : [option.value.image_url || option.value.thumbnail || ''])
      .map(resolveUrl)
      .filter(Boolean)

    // load item by slug
    const itemRes = await api.get(`/items/${slug}`)
    item.value = itemRes.data

    loaded.value = true
  } catch (err) {
    console.error(err)
    alert('Gagal memuat data opsi / item. Cek console.')
    // optional: redirect back
    // router.push('/')
  }
}

// booking helpers
function isBooked(t) {
  return booked.value.includes(t)
}
function slotClass(t) {
  if (isBooked(t)) return 'booked'
  if (t === time.value) return 'selected'
  return 'available'
}
function selectTime(t) {
  if (busy.value) return
  if (isBooked(t)) return // cannot select booked
  time.value = time.value === t ? '' : t
}

// refresh booked times from API
async function refreshBooked() {
  if (!date.value) {
    booked.value = []
    return
  }
  loadingBooked.value = true
  try {
    // getBookedTimes helper from api.js returns array
    const res = await getBookedTimes(option.value.id, date.value)
    // ensure format HH:MM
    booked.value = (res || []).map(s => String(s).slice(0,5))
    // if currently selected time got booked meanwhile, clear it
    if (booked.value.includes(time.value)) time.value = ''
  } catch (err) {
    console.error('refreshBooked err', err)
    booked.value = []
  } finally {
    loadingBooked.value = false
  }
}

async function submitBooking() {
  if (!date.value || !time.value) {
    return alert('Pilih tanggal & jam dulu.')
  }

  const token = localStorage.getItem('token')
  if (!token) {
    // kamu bisa redirect ke login dan kembali ke halaman ini setelah login:
    // router.push({ name: 'Login', query: { redirect: route.fullPath } })
    return alert('Silakan login / signup terlebih dahulu.')
  }

  busy.value = true
  try {
    const payload = {
      option_id: option.value.id,
      item_id: item.value?.id,
      date: date.value,   // YYYY-MM-DD
      time: time.value    // HH:MM
    }

    const res = await api.post('/bookings', payload)

    // kemungkinan lokasi code di response:
    // - res.data.code
    // - res.data.booking.code
    // - res.data.booking.id (fallback kalau code tidak tersedia)
    const code =
      res?.data?.code
      || res?.data?.booking?.code
      || res?.data?.data?.booking?.code
      || ''

    if (code) {
      // sukses: langsung ke halaman payment
      router.push({ name: 'BookingPayment', params: { code } })
      return
    }

    // kalau booking tersimpan tetapi tidak ada code di response,
    // tampilkan info dan redirect ke halaman option supaya user bisa ulang/cari info
    const bookingId = res?.data?.booking?.id || res?.data?.id || null
    if (bookingId) {
      alert('Booking dibuat tetapi kode booking tidak tersedia. Kamu akan dikembalikan ke halaman opsi.')
      // kembali ke halaman option
      router.push({ name: 'BookingOption', params: { slug: route.params.slug, id: option.value.id } })
      return
    }

    // jika tidak ada indikasi booking di response, anggap gagal
    throw new Error('Response booking tidak berisi kode atau id.')
  } catch (err) {
    console.error('submitBooking err', err)

    // jika backend kirim pesan error tampilkan
    const msg = err?.response?.data?.message
      || err?.response?.data
      || err?.message
      || 'Terjadi kesalahan. Silakan coba lagi.'

    // tampilkan pesan singkat
    alert('Gagal booking: ' + (typeof msg === 'string' ? msg : JSON.stringify(msg)))

    // redirect balik ke halaman option (agar user bisa ulang)
    try {
      router.push({ name: 'BookingOption', params: { slug: route.params.slug, id: option.value.id } })
    } catch (pushErr) {
      // fallback: pindah ke home kalau route bermasalah
      console.error('redirect error', pushErr)
      router.push({ name: 'Home' })
    }
  } finally {
    busy.value = false
  }
}

function resetSelection() {
  time.value = ''
}

// carousel nav
function prev() { current.value = (current.value - 1 + images.value.length) % images.value.length }
function next() { current.value = (current.value + 1) % images.value.length }

// load on mount
onMounted(load)
</script>

<style scoped>
.container { max-width: 1100px; margin: 24px auto; padding: 0 16px; }
.title { font-size: 28px; font-weight: 800; color:#0f172a; margin:0; }
.subtitle { color:#334155; margin-top:8px; }

/* gallery */
.gallery { margin:16px 0 22px; }
.frame { position:relative; border-radius:14px; overflow:hidden; height:320px; background:#e2e8f0; box-shadow:0 8px 22px rgba(2,6,23,.08); }
.frame img { width:100%; height:100%; object-fit:cover; display:block; }
.nav { position:absolute; top:50%; transform:translateY(-50%); width:40px; height:40px; border:0; border-radius:999px; background:rgba(255,255,255,.85); cursor:pointer; font-size:18px; display:flex; align-items:center; justify-content:center; }
.nav.left{ left:10px } .nav.right{ right:10px }

.thumbs { display:flex; gap:8px; margin-top:8px; overflow:auto; padding-bottom:4px; }
.thumb-btn { border:0; background:transparent; padding:0; border-radius:8px; cursor:pointer; opacity:.85; }
.thumb-btn img { width:88px; height:60px; object-fit:cover; border-radius:8px; display:block; }
.thumb-btn.active { opacity:1; outline:2px solid #2563eb; transform:scale(1.02); }

/* panel */
.panel { margin-top:12px; background:#fff; border:1px solid #e2e8f0; border-radius:14px; padding:16px; }
.row { display:flex; align-items:center; gap:10px; margin:10px 0 16px; flex-wrap:wrap; }
.row label { min-width:60px; color:#334155; font-weight:600; }
.row input[type="date"] { padding:8px 10px; border-radius:8px; border:1px solid #cbd5e1; }

/* times grid */
.times { display:grid; gap:8px; margin-top:8px; grid-template-columns:repeat(auto-fill, minmax(90px,1fr)); }
.cell { border:1px solid #cbd5e1; background:#f8fafc; padding:10px; border-radius:10px; cursor:pointer; text-align:center; display:flex; flex-direction:column; gap:6px; align-items:center; justify-content:center; min-height:56px; transition: transform .08s ease, box-shadow .08s ease; }
.cell:hover { transform: translateY(-2px); box-shadow: 0 6px 18px rgba(2,6,23,.06); }

/* state colors */
.cell.available { background: rgba(59,130,246,.08); border-color: rgba(59,130,246,.25); color: #0f172a; } /* light blue */
.cell.booked { background:#fee2e2; border-color:#fca5a5; color:#991b1b; cursor:not-allowed; opacity:0.95; }
.cell.selected { background: #dcfce7; border-color:#86efac; color:#065f46; font-weight:700; }

/* badges */
.badge { font-size:11px; padding:4px 8px; border-radius:999px; color:#fff; }
.badge-booked { background:#ef4444; }
.badge-selected { background:#10b981; }

/* actions */
.actions { margin-top:12px; display:flex; align-items:center; gap:12px; flex-wrap:wrap; }
.primary { background:#2563eb; color:#fff; border:0; border-radius:10px; padding:10px 14px; cursor:pointer; display:inline-flex; align-items:center; gap:8px; }
.primary:disabled { background:#94a3b8; cursor:not-allowed; }
.secondary { background:#ee3737; border:1px solid #d32d2d; padding:8px 12px; border-radius:8px; cursor:pointer; }
.hint { color:#64748b; font-size:14px; }

/* loader tiny */
.loader { width:14px; height:14px; border:2px solid rgba(255,255,255,.6); border-top-color:#fff; border-radius:50%; display:inline-block; animation: spin .9s linear infinite; }
@keyframes spin { to { transform: rotate(360deg); } }

/* misc */
.empty { color:#475569; padding:12px 0; }
.loading { padding:16px; color:#475569; }
.small-muted { color:#6b7280; font-size:13px; }
.spacer { flex:1 }

/* responsive */
@media (max-width:560px) {
  .frame { height:220px }
  .thumb-btn img { width:68px; height:48px }
  .times { grid-template-columns:repeat(auto-fill, minmax(80px,1fr)); }
}
</style>
