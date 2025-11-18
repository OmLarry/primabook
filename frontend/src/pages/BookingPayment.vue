<template>
  <div class="container" v-if="loaded">
    <h1>Payment for {{ booking.code }}</h1>

    <div class="card">
      <p><strong>Item:</strong> {{ booking.item?.name || '-' }}</p>
      <p><strong>Option:</strong> {{ booking.option?.name || '-' }}</p>
      <p><strong>Date:</strong> {{ booking.date }}</p>
      <p><strong>Time:</strong> {{ booking.time }}</p>
      <p><strong>Status:</strong> {{ booking.status }}</p>
      <p><strong>Payment status:</strong> {{ booking.payment_status || '-' }}</p>

      <p>
        <strong>Amount (IDR):</strong>
        <input v-model.number="paidAmount" type="number" min="0" />
      </p>

      <p>
        <strong>Bukti Pembayaran (jpg/png)</strong><br/>
        <label class="file-label">
          <input type="file" @change="onFileChange" accept="image/png,image/jpeg" />
          <span v-if="fileName">{{ fileName }}</span>
          <span v-else>Pilih file (jpg/png)</span>
        </label>
        <small class="muted">Ukuran maksimal sesuai konfigurasi server; hanya jpg/png.</small>
      </p>

      <div v-if="booking.payment_receipt">
        <strong>Bukti saat ini:</strong>
        <div><a :href="resolveUrl(booking.payment_receipt)" target="_blank" rel="noopener">Lihat bukti</a></div>
      </div>

      <div class="row">
        <button class="primary"
                @click="doPay"
                :disabled="busy || booking.status === 'paid'">
          <span v-if="busy">Memproses…</span>
          <span v-else>Bayar / Upload Bukti dan Tandai Paid</span>
        </button>

        <button @click="goHome" :disabled="busy">Kembali</button>
      </div>
    </div>
  </div>

  <div v-else class="loading">Memuat booking...</div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api.js'

const route = useRoute()
const router = useRouter()
const code = route.params.code

const booking = ref(null)
const loaded = ref(false)
const busy = ref(false)
const paidAmount = ref(0)

const file = ref(null)
const fileName = ref('')

function onFileChange(e){
  const f = e.target.files?.[0] ?? null
  if (!f) { file.value = null; fileName.value = ''; return }
  // simple client-side check
  if (!['image/jpeg','image/png'].includes(f.type)) {
    alert('Hanya file JPG/PNG yang diperbolehkan.')
    e.target.value = ''
    return
  }
  file.value = f
  fileName.value = f.name
}

function resolveUrl(p){
  if (!p) return p
  if (/^https?:\/\//i.test(p)) return p
  // jika server mengembalikan '/storage/...' atau 'storage/...' => jadikan absolute
  const normalized = p.replace(/^\/+/, '')
  return window.location.origin.replace(/\/$/, '') + '/' + normalized
}

async function load(){
  try {
    const res = await api.get(`/bookings/code/${encodeURIComponent(code)}`)
    booking.value = res.data
    paidAmount.value = booking.value.paid_amount ?? 0
    loaded.value = true
  } catch (e) {
    console.error('load booking error', e)
    alert('Booking tidak ditemukan atau terjadi kesalahan. Kembali ke beranda.')
    router.push('/')
  }
}

async function doPay(){
  if (!booking.value) return
  if (!confirm('Lakukan pembayaran (test) / upload bukti dan tandai booking sebagai PAID?')) return

  const token = localStorage.getItem('token')
  if (!token) {
    alert('Silakan login terlebih dahulu untuk melakukan pembayaran.')
    router.push({ name: 'Login' })
    return
  }

  busy.value = true
  try {
    let res
    if (file.value) {
      const fd = new FormData()
      fd.append('paid_amount', paidAmount.value ?? 0)
      fd.append('payment_method', 'manual-upload')
      fd.append('payment_receipt', file.value) // name backend harus handle 'payment_receipt'
      // gunakan POST ke /bookings/{id}/pay
      res = await api.post(`/bookings/${booking.value.id}/pay`, fd, {
        headers: { 'Content-Type': 'multipart/form-data' }
      })
    } else {
      // JSON fallback
      res = await api.post(`/bookings/${booking.value.id}/pay`, {
        paid_amount: paidAmount.value ?? 0,
        payment_method: 'free-test'
      })
    }

    alert(res.data?.message || 'Pembayaran tercatat.')
    await load()
    // reset file input
    file.value = null
    fileName.value = ''
  } catch (err) {
    console.error('doPay error', err)
    const msg = err?.response?.data?.message || JSON.stringify(err?.response?.data || err.message)
    alert('Gagal memproses pembayaran: ' + msg)
  } finally { busy.value = false }
}

function goHome(){ router.push('/') }

onMounted(load)
</script>

<style scoped>
.container { max-width:720px; margin:20px auto; padding:0 16px; }
.card { background:#fff; padding:16px; border-radius:10px; border:1px solid #e5e7eb; }
.row { display:flex; gap:8px; margin-top:12px; justify-content:flex-end; }
.primary { background:#16a34a; color:#fff; border:0; padding:8px 12px; border-radius:8px; cursor:pointer; }
.loading { color:#475569; padding:12px 0; }
input[type="number"] { padding:8px; border-radius:8px; border:1px solid #cbd5e1; width:200px; }
.file-label { display:inline-block; padding:8px 10px; border:1px dashed #cbd5e1; border-radius:8px; cursor:pointer; }
.muted { color:#6b7280; font-size:13px; }
</style>
