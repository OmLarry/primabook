<template>
  <div class="admin-options-page">
    <h1>Manajemen Opsi Item</h1>

    <div class="toolbar">
      <label>
        Pilih Item
        <select v-model="selectedItemId" @change="onItemChange">
          <option value="">— Pilih Item —</option>
          <option v-for="it in items" :key="it.id" :value="it.id">{{ it.name }}</option>
        </select>
      </label>

      <div style="margin-left:auto; display:flex; gap:8px;">
        <button @click="refresh">Refresh</button>
        <button class="primary" @click="openCreate" :disabled="!selectedItemId">
          + Opsi
        </button>
      </div>
    </div>

    <div v-if="!selectedItemId" class="hint">
      Pilih item dulu untuk lihat / tambah opsi. (Atau buka lewat <code>?item_id=...</code>.)
    </div>

    <table v-if="selectedItemId" class="tbl">
      <thead>
        <tr>
          <th>#</th>
          <th>Item</th>
          <th>Nama Opsi</th>
          <th>Status</th>
          <th class="center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(opt, i) in options" :key="opt.id">
          <td>{{ i + 1 }}</td>
          <td>{{ opt.item?.name }}</td>
          <td>{{ opt.name }}</td>
          <td>{{ statusLabel(opt.status) }}</td>
          <td class="center">
            <button @click="editOption(opt)">Edit</button>
            <button class="danger" @click="deleteOption(opt.id)">Hapus</button>
          </td>
        </tr>

        <tr v-if="options.length === 0">
          <td colspan="5" class="empty">Belum ada opsi untuk item ini.</td>
        </tr>
      </tbody>
    </table>

    <!-- Modal Add/Edit -->
    <div v-if="show" class="modal">
      <div class="box">
        <h3>{{ form.id ? 'Edit Opsi' : 'Tambah Opsi' }}</h3>
        <form @submit.prevent="save">
          <input v-model="form.name" placeholder="Nama Opsi" required />

          <div class="grid2">
            <select v-model="form.status" required>
              <option value="available">Tersedia</option>
              <option value="maintenance">Perawatan</option>
              <option value="unavailable">Tidak Tersedia</option>
            </select>
            <input v-model.number="form.capacity" type="number" min="0" placeholder="Kapasitas (orang)" />
          </div>

          <div class="grid2">
            <input v-model.number="form.size_w" type="number" step="0.01" min="0" placeholder="Lebar (m)" />
            <input v-model.number="form.size_h" type="number" step="0.01" min="0" placeholder="Panjang (m)" />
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
import { ref, onMounted, watch } from 'vue'
import { useRoute, useRouter } from 'vue-router'
import { api } from '@/api.js'

const route = useRoute()
const router = useRouter()

const items = ref([])
const options = ref([])
const selectedItemId = ref(route.query.item_id || '')
const show = ref(false)
const form = ref({ id:'', item_id:'', name:'', status:'available', capacity: null, size_w: null, size_h: null })

async function loadItems() {
  try {
    const res = await api.get('/items') // publik: returns items shown in menu; jika admin endpoint berbeda gunakan /admin/items
    // jika API mengembalikan array, set items
    items.value = Array.isArray(res.data) ? res.data : res.data.data || []
    // jika selectedItemId belum dipilih, coba set dari query jika valid
    if (route.query.item_id && !selectedItemId.value) selectedItemId.value = route.query.item_id
  } catch (e) {
    console.error('loadItems', e)
    items.value = []
  }
}

async function loadOptions() {
  if (!selectedItemId.value) {
    options.value = []
    return
  }
  try {
    // gunakan filter item_id di query
    const res = await api.get('/admin/options', { params: { item_id: selectedItemId.value } })
    // jika API mengembalikan paginasi, ambil data; toleran terhadap format
    options.value = res.data?.data ?? res.data ?? []
  } catch (e) {
    console.error('loadOptions', e)
    options.value = []
  }
}

function onItemChange() {
  // update URL query tanpa reload penuh
  router.replace({ path: router.currentRoute.value.path, query: { item_id: selectedItemId.value } })
  loadOptions()
}

function openCreate() {
  form.value = { id:'', item_id: selectedItemId.value, name:'', status:'available', capacity:null, size_w:null, size_h:null }
  show.value = true
}

function editOption(opt) {
  form.value = { id: opt.id, item_id: selectedItemId.value, name: opt.name, status: opt.status || 'available', capacity: opt.capacity ?? null, size_w: opt.size_w ?? null, size_h: opt.size_h ?? null }
  show.value = true
}

function close() { show.value = false }

async function save() {
  try {
    const payload = {
      item_id: selectedItemId.value,
      name: form.value.name,
      status: form.value.status,
      capacity: form.value.capacity,
      size_w: form.value.size_w,
      size_h: form.value.size_h
    }

    if (form.value.id) {
      await api.put(`/admin/options/${form.value.id}`, payload)
    } else {
      await api.post('/admin/options', payload)
    }

    show.value = false
    await loadOptions()
  } catch (e) {
    console.error('save option', e)
    alert(e?.response?.data?.message || 'Gagal menyimpan opsi')
  }
}

async function deleteOption(id) {
  if (!confirm('Hapus opsi ini?')) return
  try {
    await api.delete(`/admin/options/${id}`)
    await loadOptions()
  } catch (e) {
    console.error('deleteOption', e)
    alert('Gagal menghapus opsi')
  }
}

function statusLabel(code) {
  return ({ 'available': 'Tersedia', 'maintenance': 'Perawatan', 'unavailable': 'Tidak Tersedia' }[code] || code || '-')
}

function refresh() {
  loadItems()
  loadOptions()
}

onMounted(async () => {
  await loadItems()
  // if route has item_id and it's valid, set and load options
  if (route.query.item_id) {
    selectedItemId.value = route.query.item_id
  }
  await loadOptions()
})

// watch query changes from navigation
watch(() => route.query.item_id, (v) => {
  selectedItemId.value = v || ''
  loadOptions()
})
</script>

<style scoped>
.toolbar { display:flex; gap:8px; align-items:center; margin-bottom:12px; }
.toolbar select { padding:8px; border-radius:8px; border:1px solid #cbd5e1; }
.primary { background:#2563eb; color:#fff; padding:8px 12px; border-radius:8px; border:0; }
.tbl { width:100%; border-collapse:collapse; margin-top:12px; }
thead { background:#f8fafc; }
th,td { padding:10px; border-bottom:1px solid #eef2f7; text-align:left; }
.center { text-align:center; }
button { padding:6px 10px; border-radius:8px; border:1px solid #dbeafe; background:#eef2ff; cursor:pointer; }
button.danger { background:#fee2e2; border-color:#fecaca; }
.empty { text-align:center; color:#64748b; }
.hint { color:#475569; margin:12px 0; }
.modal { position:fixed; inset:0; background:rgba(0,0,0,.35); display:flex; align-items:center; justify-content:center; z-index:50; }
.box { width:min(520px, 95vw); background:#fff; border-radius:12px; padding:16px; border:1px solid #e5e7eb; }
.box form { display:flex; flex-direction:column; gap:10px; }
.box input, .box select { padding:10px; border:1px solid #cbd5e1; border-radius:8px; width:100%; }
.grid2 { display:grid; grid-template-columns: 1fr 1fr; gap:8px; }
.row { display:flex; gap:8px; justify-content:flex-end; margin-top:6px; }
</style>
