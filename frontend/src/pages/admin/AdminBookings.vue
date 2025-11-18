<template>
  <div class="container">
    <h1 class="title">Booking Manager</h1>

    <div class="filters">
      <input v-model="q" @keyup.enter="load" placeholder="Cari code / user / email..." />
      <select v-model="status" @change="load">
        <option value="">Semua Status</option>
        <option value="pending">Pending</option>
        <option value="paid">Paid</option>
        <option value="failed">Failed</option>
      </select>

      <select v-model="itemId" @change="onItemChange">
        <option value="">Semua Item</option>
        <option v-for="it in items" :key="it.id" :value="it.id">{{ it.name }}</option>
      </select>

      <select v-model="optionId" @change="load">
        <option value="">Semua Opsi</option>
        <option v-for="op in options" :key="op.id" :value="op.id">{{ op.name }}</option>
      </select>

      <input type="date" v-model="date" @change="load" />
      <select v-model="sort" @change="load">
        <option value="desc">Terbaru</option>
        <option value="asc">Terlama</option>
      </select>

      <button @click="resetFilters">Reset</button>
      <button @click="exportCsv">Export CSV</button>
    </div>

    <table class="tbl">
      <thead>
        <tr>
          <th>Code</th>
          <th>User</th>
          <th>Email</th>
          <th>Item / Opsi</th>
          <th>Date</th>
          <th>Time</th>
          <th>Status</th>
          <th>Paid</th>
          <th>Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="b in bookings.data" :key="b.id">
          <td>{{ b.code }}</td>
          <td>{{ b.user?.name || '-' }}</td>
          <td>{{ b.user?.email || '-' }}</td>
          <td>{{ b.item?.name }} / {{ b.option?.name }}</td>
          <td>{{ b.date }}</td>
          <td>{{ b.time }}</td>
          <td>{{ b.status }}</td>
          <td>{{ b.paid_amount ?? '-' }}</td>
          <td class="act">
            <button @click="openEdit(b)">Edit</button>
            <button @click="markPaid(b.id)" :disabled="b.status === 'paid'">Mark Paid</button>
            <button @click="markFailed(b.id)" :disabled="b.status === 'failed'">Mark Failed</button>
            <button class="danger" @click="remove(b.id)">Hapus</button>
          </td>
        </tr>
        <tr v-if="!bookings.data?.length">
          <td colspan="9" class="empty">Belum ada data</td>
        </tr>
      </tbody>
    </table>

    <div class="pagination" v-if="bookings.meta">
      <button @click="page=page-1; load()" :disabled="!bookings.meta.prev_page_url">Prev</button>
      <span>Page {{ bookings.meta.current_page }} / {{ bookings.meta.last_page }}</span>
      <button @click="page=page+1; load()" :disabled="!bookings.meta.next_page_url">Next</button>
    </div>

    <!-- Edit Modal -->
    <div v-if="showEdit" class="modal">
      <div class="box">
        <h3>Edit Booking</h3>
        <label>Notes</label>
        <textarea v-model="editForm.notes" rows="4"></textarea>
        <label>Paid amount</label>
        <input v-model.number="editForm.paid_amount" type="number" min="0" />
        <div class="row">
          <button @click="closeEdit">Batal</button>
          <button @click="saveEdit" class="primary">Simpan</button>
        </div>
      </div>
    </div>

  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '@/api.js'

const bookings = ref({ data: [] })
const items = ref([])
const options = ref([])

const q = ref('')
const status = ref('')
const itemId = ref('')
const optionId = ref('')
const date = ref('')
const sort = ref('desc')
const page = ref(1)
const perPage = ref(15)

const showEdit = ref(false)
const editForm = ref({ id:null, notes:'', paid_amount:null })

async function loadItems() {
  try {
    const res = await api.get('/admin/items')
    items.value = res.data
  } catch (e) { items.value = [] }
}

async function loadOptionsForItem(item_id) {
  try {
    if (!item_id) { options.value = []; return }
    const res = await api.get('/admin/options', { params: { item_id } })
    // backend /admin/options should accept item_id filter; if not, backend returns all and we'll filter clientside
    options.value = res.data
  } catch (e) { options.value = [] }
}

async function load() {
  try {
    const params = {
      q: q.value, status: status.value, item_id: itemId.value,
      option_id: optionId.value, date: date.value, sort: sort.value,
      per_page: perPage.value, page: page.value
    }
    const res = await api.get('/admin/bookings', { params })
    bookings.value = res.data
  } catch (err) {
    console.error(err)
    alert('Gagal memuat booking. Periksa console.')
  }
}

function onItemChange() {
  loadOptionsForItem(itemId.value)
  optionId.value = ''
  load()
}

function resetFilters(){
  q.value = ''; status.value=''; itemId.value=''; optionId.value=''; date.value=''; sort.value='desc'; page.value=1
  load()
}

function exportCsv(){
  const params = new URLSearchParams({
    q: q.value, status: status.value, item_id: itemId.value, option_id: optionId.value,
    date: date.value
  }).toString()
  // open in new tab -> calls backend export endpoint
  window.open(`/api/admin/bookings/export?${params}`, '_blank')
}

async function markPaid(id){
  if (!confirm('Tandai booking ini sebagai PAID?')) return
  try {
    const res = await api.post(`/admin/bookings/${id}/mark-paid`, {})
    alert(res.data.message || 'Marked paid')
    load()
  } catch (e) { alert('Gagal mark paid') }
}

async function markFailed(id){
  if (!confirm('Tandai booking ini sebagai FAILED?')) return
  try {
    const res = await api.post(`/admin/bookings/${id}/mark-failed`, {})
    alert(res.data.message || 'Marked failed')
    load()
  } catch (e) { alert('Gagal mark failed') }
}

function openEdit(b){
  editForm.value = { id: b.id, notes: b.notes ?? '', paid_amount: b.paid_amount ?? null }
  showEdit.value = true
}
function closeEdit(){ showEdit.value = false }

async function saveEdit(){
  try {
    await api.put(`/admin/bookings/${editForm.value.id}`, {
      notes: editForm.value.notes,
      paid_amount: editForm.value.paid_amount
    })
    alert('Disimpan')
    closeEdit()
    load()
  } catch (e) { alert('Gagal menyimpan') }
}

async function remove(id){
  if (!confirm('Hapus booking ini?')) return
  try {
    await api.delete(`/admin/bookings/${id}`)
    load()
  } catch (e) { alert('Gagal hapus') }
}

onMounted(async () => {
  await Promise.all([loadItems(), loadOptionsForItem(null)])
  await load()
})
</script>

<style scoped>
.container{
  max-width:2400px;
  margin:24px auto;
  padding:0 16px;
}

/* FILTER BAR */
.filters{
  display:flex;
  gap:8px;
  flex-wrap:wrap;
  align-items:center;
  margin-bottom:12px;
}
.filters input,
.filters select{
  padding:10px;
  border:1px solid #cbd5e1;
  border-radius:10px;
}
.filters button{
  padding:10px 12px;
  border-radius:10px;
  border:0;
  background:#2563eb;
  color:#fff;
  font-weight:700;
}

/* TABLE */
.tbl{
  width:100%;
  border-collapse:collapse;
  background:#fff;
  border:1px solid #e5e7eb;
  border-radius:12px;
  overflow:hidden;
}
thead{
  background:#f8fafc;
}
th, td{
  padding:10px;
  border-bottom:1px solid #eef2f7;
  text-align:left;
  vertical-align:middle;
}

/* ACTION BUTTONS */
td.act{
  display:flex;
  gap:8px;
  flex-wrap:wrap; /* <-- tombol tidak bertumpuk vertikal */
}
td.act button{
  padding:8px 10px;
  border-radius:8px;
  border:1px solid #dbeafe;
  background:#2563eb;
  cursor:pointer;
}
td.act button.danger{
  background:#ff2f2f;
  border-color:#fecaca;
}

/* EMPTY ROW */
.empty{
  text-align:center;
  color:#64748b;
  padding:12px 0;
}

/* PAGINATION */
.pagination{
  margin-top:16px;
  display:flex;
  gap:8px;
  align-items:center;
}
.pagination button{
  padding:8px 12px;
  border-radius:8px;
  border:1px solid #dbeafe;
  background:#5078ff;
}

/* MODAL */
.modal{
  position:fixed;
  inset:0;
  background:rgba(0,0,0,.35);
  display:flex;
  align-items:center;
  justify-content:center;
  z-index:50;
}
.box{
  width:min(560px, 95vw);
  background:#fff;
  border-radius:12px;
  padding:16px;
  border:1px solid #e5e7eb;
}
.box textarea,
.box input{
  width:100%;
  padding:10px;
  border:1px solid #cbd5e1;
  border-radius:10px;
}
.row{
  display:flex;
  gap:8px;
  justify-content:flex-end;
  margin-top:6px;
}
.primary{
  background:#2563eb;
  color:#fff;
  border:0;
}
</style>

