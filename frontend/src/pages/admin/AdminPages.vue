<template>
  <div>
    <h1 class="text-2xl font-bold mb-4">Manajemen Halaman Statis</h1>

    <!-- Form tambah/edit -->
    <div class="border p-4 rounded mb-6">
      <h2 class="text-lg font-semibold mb-2">{{ editing ? 'Edit Halaman' : 'Tambah Halaman' }}</h2>
      <form @submit.prevent="submit" class="flex flex-col gap-2">
        <input v-model="form.key_slug" placeholder="Key (contoh: tentang-kami)" class="border p-2 rounded" />
        <input v-model="form.title" placeholder="Judul Halaman" class="border p-2 rounded" />
        <textarea v-model="form.body" rows="6" placeholder="Isi halaman (HTML/Text)" class="border p-2 rounded"></textarea>
        <div class="flex gap-2">
          <button class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700">{{ editing ? 'Update' : 'Simpan' }}</button>
          <button v-if="editing" type="button" @click="cancel" class="border p-2 rounded">Batal</button>
        </div>
      </form>
    </div>

    <!-- Daftar halaman -->
    <h2 class="text-lg font-semibold mb-2">Daftar Halaman</h2>
    <table class="w-full border text-left">
      <thead class="bg-gray-100">
        <tr>
          <th class="p-2 border">#</th>
          <th class="p-2 border">Key</th>
          <th class="p-2 border">Judul</th>
          <th class="p-2 border">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(p, i) in pages" :key="p.id">
          <td class="p-2 border">{{ i + 1 }}</td>
          <td class="p-2 border">{{ p.key_slug }}</td>
          <td class="p-2 border">{{ p.title }}</td>
          <td class="p-2 border space-x-2">
            <button @click="startEdit(p)" class="bg-yellow-400 px-2 py-1 rounded">Edit</button>
            <button @click="remove(p.id)" class="bg-red-500 text-white px-2 py-1 rounded">Hapus</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '@/api.js'

const pages = ref([])
const editing = ref(false)
const currentId = ref(null)
const form = ref({ key_slug: '', title: '', body: '' })

async function load() {
  const res = await api.get('/admin/pages')
  pages.value = res.data
}

async function submit() {
  if (!form.value.title || !form.value.key_slug) return alert('Key dan Judul wajib diisi')

  if (!editing.value) {
    await api.post('/pages', form.value)
    alert('Halaman ditambahkan')
  } else {
    await api.put(`/pages/${currentId.value}`, form.value)
    alert('Halaman diperbarui')
  }
  cancel()
  load()
}

function startEdit(p) {
  editing.value = true
  currentId.value = p.id
  form.value = { ...p }
}

function cancel() {
  editing.value = false
  currentId.value = null
  form.value = { key_slug: '', title: '', body: '' }
}

async function remove(id) {
  if (!confirm('Yakin hapus halaman ini?')) return
  await api.delete(`/pages/${id}`)
  alert('Halaman dihapus')
  load()
}

onMounted(load)
</script>
