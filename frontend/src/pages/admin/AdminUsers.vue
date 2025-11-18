<template>
  <div>
    <h1>Users</h1>

    <div class="toolbar">
      <input v-model="q" @keyup.enter="load" placeholder="Cari nama/email…" />
      <button @click="openCreate">+ User</button>
    </div>

    <table class="tbl">
      <thead>
        <tr>
          <th>Nama</th><th>Email</th><th>Phone</th><th>Role</th><th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="u in users.data" :key="u.id">
          <td>{{ u.name }}</td>
          <td>{{ u.email }}</td>
          <td>{{ u.phone || '-' }}</td>
          <td>{{ u.role?.name || '-' }}</td>
          <td class="act">
            <button @click="openEdit(u)">Edit</button>
            <button class="danger" @click="remove(u.id)">Hapus</button>
            <button @click="reset(u.id)">Reset PW</button>
          </td>
        </tr>
        <tr v-if="!users.data?.length">
          <td colspan="5" class="empty">Belum ada data</td>
        </tr>
      </tbody>
    </table>

    <!-- Modal -->
    <div v-if="show" class="modal">
      <div class="box">
        <h3>{{ form.id ? 'Edit User' : 'Tambah User' }}</h3>
        <form @submit.prevent="save">
          <input v-model="form.name" placeholder="Nama" required />
          <input v-model="form.email" type="email" placeholder="Email" required />
          <input v-model="form.phone" placeholder="No. Telp" />
          <select v-model="form.role_id" required>
            <option disabled value="">Pilih Role</option>
            <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
          </select>
          <input v-if="!form.id" v-model="form.password" type="password" placeholder="Password (min 6)" required />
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
import { api } from '@/api.js'

const users = ref({ data:[] })
const q = ref('')
const page = ref(1)

const roles = ref([])
const show = ref(false)
const form = ref({ id:'', name:'', email:'', phone:'', role_id:'', password:'' })

async function load() {
  const { data } = await api.get('/admin/users', { params: { q: q.value, page: page.value } })
  users.value = data
}
async function loadRoles() {
  // ambil daftar role admin (butuh permission manage_roles). Jika usermu admin, ini OK.
  const { data } = await api.get('/admin/roles')
  roles.value = data.map(r => ({ id:r.id, name:r.name }))
}
function openCreate() {
  form.value = { id:'', name:'', email:'', phone:'', role_id:'', password:'' }
  show.value = true
}
function openEdit(u) {
  form.value = { id:u.id, name:u.name, email:u.email, phone:u.phone || '', role_id:u.role?.id || '', password:'' }
  show.value = true
}
function close() { show.value = false }

async function save() {
  try {
    if (form.value.id) {
      await api.put(`/admin/users/${form.value.id}`, {
        name: form.value.name,
        email: form.value.email,
        phone: form.value.phone || null,
        role_id: form.value.role_id,
      })
    } else {
      await api.post('/admin/users', {
        name: form.value.name,
        email: form.value.email,
        phone: form.value.phone || null,
        role_id: form.value.role_id,
        password: form.value.password,
      })
    }
    close()
    load()
  } catch (e) {
    alert(e?.response?.data?.message || 'Gagal menyimpan user')
  }
}
async function remove(id) {
  if (!confirm('Hapus user ini?')) return
  await api.delete(`/admin/users/${id}`)
  load()
}
async function reset(id) {
  const pw = prompt('Password baru:')
  if (!pw) return
  await api.post(`/admin/users/${id}/reset-password`, { password: pw })
  alert('Password direset.')
}

onMounted(async () => {
  await Promise.all([load(), loadRoles()])
})
</script>

<style scoped>
.toolbar { display:flex; gap:8px; margin-bottom:12px; }
.toolbar input { flex:1; padding:10px; border:1px solid #cbd5e1; border-radius:10px; }
.toolbar button { padding:10px 12px; border-radius:10px; border:0; background:#2563eb; color:#fff; font-weight:700; }
.tbl { width:100%; border-collapse:collapse; background:#fff; border:1px solid #e5e7eb; border-radius:12px; overflow:hidden; }
thead { background:#f8fafc; }
th, td { padding:10px; border-bottom:1px solid #eef2f7; text-align:left; }
td.act { display:flex; gap:8px; }
button { padding:8px 10px; border-radius:8px; border:1px solid #dbeafe; background:#eef2ff; cursor:pointer; }
button.danger { background:#fee2e2; border-color:#fecaca; }
.empty { text-align:center; color:#64748b; }
.modal { position:fixed; inset:0; background:rgba(0,0,0,.35); display:flex; align-items:center; justify-content:center; }
.box { width:min(520px, 95vw); background:#fff; border-radius:12px; padding:16px; border:1px solid #e5e7eb; }
.box form { display:flex; flex-direction:column; gap:10px; }
.box input, .box select { padding:10px; border:1px solid #cbd5e1; border-radius:10px; }
.row { display:flex; gap:8px; justify-content:flex-end; margin-top:6px; }
.primary { background:#2563eb; color:#fff; border:0; }
</style>