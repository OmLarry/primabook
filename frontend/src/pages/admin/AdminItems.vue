<template>
  <div>
    <h1>Items</h1>

    <div class="toolbar">
      <input v-model="q" @keyup.enter="load" placeholder="Cari nama…" />
      <button @click="openCreate">+ Item</button>
    </div>

    <table class="tbl">
      <thead>
        <tr>
          <th>Gambar</th>
          <th>Nama</th>
          <th>Type</th>
          <th>Capacity</th>
          <th>Size (Meter)</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="it in items.data" :key="it.id">
          <td>
            <div class="thumb">
              <img :src="it.image_url || placeholder" alt="" />
            </div>
          </td>
          <td>{{ it.name }}</td>
          <td><span class="pill">{{ it.type || '-' }}</span></td>
          <td>{{ it.capacity ?? '-' }}</td>
          <td>
            <span v-if="it.size_w || it.size_h">
              {{ it.size_w ?? '0' }} × {{ it.size_h ?? '0' }}
            </span>
            <span v-else>-</span>
          </td>
          <td class="act">
            <button @click="openEdit(it)">Edit</button>
            <button @click="goEditOptions(it.id)">Edit Opsi</button>
            <button class="danger" @click="remove(it.id)">Hapus</button>
          </td>
        </tr>
        <tr v-if="!items.data?.length">
          <td colspan="6" class="empty">Belum ada data</td>
        </tr>
      </tbody>
    </table>

    <div v-if="show" class="modal">
      <div class="box">
        <h3>{{ form.id ? 'Edit Item' : 'Tambah Item' }}</h3>
        <form @submit.prevent="save" enctype="multipart/form-data">
          <input v-model="form.name" placeholder="Nama" required />
          <input v-model="form.slug" placeholder="Slug (opsional)" />

          <!-- file upload + or image_url fallback -->
          <div class="file-row">
            <label class="file-label">
              Upload Gambar (jpg/png) — min 1920×1080
              <input type="file" accept="image/png,image/jpeg" @change="onFileChange" />
            </label>
            <input v-model="form.image_url" placeholder="Atau masukkan Image URL (opsional)" />
          </div>

          <!-- preview -->
          <div v-if="preview" class="preview-wrap">
            <img :src="preview" alt="preview" />
          </div>

          <div class="grid2">
            <select v-model="form.type" required>
              <option disabled value="">Type</option>
              <option>Indoor</option>
              <option>Outdoor</option>
            </select>
            <input v-model.number="form.capacity" type="number" min="0" placeholder="Capacity (orang)" />
          </div>

          <div class="grid2">
            <input v-model.number="form.size_w" type="number" step="0.01" min="0" placeholder="Lebar (meter)" />
            <input v-model.number="form.size_h" type="number" step="0.01" min="0" placeholder="Panjang (meter)" />
          </div>

          <div class="grid3">
            <label>
              Mulai
              <input v-model="form.slot_start" type="time" />
            </label>
            <label>
              Selesai
              <input v-model="form.slot_end" type="time" />
            </label>
            <label>
              Interval (menit)
              <input v-model.number="form.slot_interval" type="number" min="1" />
            </label>
          </div>

          <div class="row">
            <button type="button" @click="close">Batal</button>
            <button type="submit" class="primary">{{ form.id ? 'Simpan' : 'Tambah' }}</button>
          </div>
        </form>
      </div>
    </div>


  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { useRouter } from 'vue-router'
import { api } from '@/api.js'

const router = useRouter()
const items = ref({ data:[] })
const q = ref('')
const page = ref(1)

const show = ref(false)
const file = ref(null)
const fileName = ref('')
const form = ref({
  id:'', name:'', slug:'', image_url:'',
  type:'Indoor', capacity:null, size_w:null, size_h:null,
  slot_start: '', slot_end: '', slot_interval: null
})

const placeholder = 'https://via.placeholder.com/120x80?text=No+Image'

async function load() {
  try {
    const { data } = await api.get('/admin/items', { params: { q: q.value, page: page.value } })
    // backend mengembalikan array; jika pake pagination, sesuaikan
    items.value = Array.isArray(data) ? { data } : data
  } catch (e) {
    console.error(e)
    items.value = { data: [] }
  }
}

function openCreate() {
  clearFileInput()
  form.value = { id:'', name:'', slug:'', image_url:'', type:'Indoor', capacity:null, size_w:null, size_h:null }
  show.value = true
}
function openEdit(it) {
  form.value = {
    id: it.id,
    name: it.name,
    slug: it.slug || '',
    image_url: it.image_url || '',
    type: it.type || 'Indoor',
    capacity: it.capacity ?? null,
    size_w: it.size_w ?? null,
    size_h: it.size_h ?? null,
    slot_start: it.slot_start ?? '',
    slot_end: it.slot_end ?? '',
    slot_interval: it.slot_interval ?? null,
  }
  show.value = true
}
function close(){ show.value = false }

function clearFileInput() {
  file.value = null
  fileName.value = ''
  const fi = document.querySelector('.file-label input[type=file]')
  if (fi) fi.value = ''
}

// client-side file validation: mime, size, min resolution 1920x1080
function onFileChange(e) {
  const f = e.target.files[0]
  if (!f) { clearFileInput(); return }
  if (!['image/png','image/jpeg'].includes(f.type)) {
    alert('Hanya file PNG atau JPG yang diperbolehkan.')
    e.target.value = ''
    return
  }
  if (f.size > 8 * 1024 * 1024) { // 8MB limit (sesuaikan)
    alert('Ukuran file maksimal 8MB.')
    e.target.value = ''
    return
  }

  // check dimensions
  const reader = new FileReader()
  reader.onload = () => {
    const img = new Image()
    img.onload = () => {
      if (img.naturalWidth < 1920 || img.naturalHeight < 1080) {
        alert(`Resolusi minimal 1920×1080 required. File kamu: ${img.naturalWidth}×${img.naturalHeight}`)
        clearFileInput()
        return
      }
      // ok
      file.value = f
      fileName.value = f.name
    }
    img.onerror = () => {
      alert('Gagal membaca file gambar. Gunakan file yang valid.')
      clearFileInput()
    }
    img.src = reader.result
  }
  reader.readAsDataURL(f)
}

async function save() {
  try {
    const fd = new FormData()
    fd.append('name', form.value.name)
    fd.append('slug', form.value.slug || '')
    fd.append('type', form.value.type || '')
    fd.append('capacity', form.value.capacity ?? '')
    fd.append('size_w', form.value.size_w ?? '')
    fd.append('size_h', form.value.size_h ?? '')
    fd.append('slot_start', form.value.slot_start || '')
    fd.append('slot_end', form.value.slot_end || '')
    fd.append('slot_interval', form.value.slot_interval ?? '')

    // file preferred
    if (file.value) {
      fd.append('image', file.value)
    } else if (form.value.image_url) {
      fd.append('image_url', form.value.image_url)
    }

    if (form.value.id) {
      // Laravel accepts POST + _method=PUT for multipart
      fd.append('_method', 'PUT')
      await api.post(`/items/${form.value.id}`, fd)
    } else {
      await api.post('/items', fd)
    }

    alert('Tersimpan.')
    close()
    await load()
  } catch (err) {
    console.error(err)
    const msg = err?.response?.data?.message || err?.response?.data || err.message
    alert('Gagal menyimpan: ' + JSON.stringify(msg))
  }
}

async function remove(id) {
  if (!confirm('Hapus item ini? Opsi di dalamnya akan ikut terhapus.')) return
  try {
    await api.delete(`/items/${id}`)
    load()
  } catch (e) {
    console.error(e)
    alert('Gagal menghapus item.')
  }
}

function goEditOptions(itemId){
    router.push({ name: 'AdminOptions', query: { item_id: item.id } })
}

onMounted(load)
</script>

<style scoped>
.toolbar{ display:flex; gap:8px; margin-bottom:12px; }
.toolbar input{ flex:1; padding:10px; border:1px solid #cbd5e1; border-radius:10px; }
.toolbar button{ padding:10px 12px; border-radius:10px; border:0; background:#2563eb; color:#fff; font-weight:700; }

.tbl{ width:100%; border-collapse:collapse; background:#fff; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; }
thead{ background:#f8fafc; }
th,td{ padding:10px; border-bottom:1px solid #eef2f7; text-align:left; vertical-align:middle; }
td.act{ display:flex; gap:8px; flex-wrap:wrap; }

.thumb{ width:120px; height:80px; border-radius:8px; overflow:hidden; border:1px solid #e5e7eb; background:#f8fafc; display:flex; align-items:center; justify-content:center; }
.thumb img{ width:100%; height:100%; object-fit:cover; display:block; }

button{ padding:8px 10px; border-radius:8px; border:1px solid #2563eb; background:#2563eb; cursor:pointer; }
button.danger{ background:#ff2f2f; border-color:#ff2f2f; }
.empty{ text-align:center; color:#64748b; }

.pill{ background:#eef2ff; color:#1e3a8a; padding:2px 8px; border-radius:999px; font-weight:700; font-size:12px; }

.modal{ position:fixed; inset:0; background:rgba(0,0,0,.35); display:flex; align-items:center; justify-content:center; z-index:50; }
.box{ width:min(560px, 95vw); background:#fff; border-radius:12px; padding:16px; border:1px solid #e5e7eb; }
.box form{ display:flex; flex-direction:column; gap:10px; }
.box input, .box select { padding:10px; border:1px solid #cbd5e1; border-radius:10px; }
.grid2{ display:grid; grid-template-columns: 1fr 1fr; gap:10px; }
.row{ display:flex; gap:8px; justify-content:flex-end; margin-top:6px; }
.primary{ background:#2563eb; color:#fff; border:0; }

.file-label { display:block; padding:10px; border:1px dashed #cbd5e1; border-radius:10px; cursor:pointer; background:#fff; }
.file-label input[type="file"] { display:none; }
.file-info { font-size:14px; color:#334155; }
.muted-or { text-align:center; color:#94a3b8; margin:6px 0; }
</style>
