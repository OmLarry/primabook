<template>
  <div>
    <h1 class="text-2xl font-bold mb-4">Manajemen Post (Berita)</h1>

    <!-- Form Tambah/Update -->
    <div class="border p-4 rounded mb-6">
      <h2 class="text-lg font-semibold mb-2">{{ editing ? 'Edit Post' : 'Tambah Post' }}</h2>
      <form @submit.prevent="submit" class="flex flex-col gap-2">
        <input v-model="form.title" placeholder="Judul" class="border p-2 rounded" />
        <input v-model="form.slug"  placeholder="Slug (otomatis dari judul boleh dikosongkan)" class="border p-2 rounded" />
        <textarea v-model="form.body" rows="6" placeholder="Isi berita (HTML/Text)" class="border p-2 rounded"></textarea>
        <div class="flex items-center gap-2">
          <label><input type="checkbox" v-model="form.is_published" /> Published?</label>
        </div>
        <div class="flex gap-2">
          <button class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700">{{ editing ? 'Update' : 'Simpan' }}</button>
          <button v-if="editing" type="button" @click="cancel" class="p-2 rounded border">Batal</button>
        </div>
      </form>
    </div>

    <!-- Tabel -->
    <h2 class="text-lg font-semibold mb-2">Daftar Post</h2>
    <table class="w-full border text-left">
      <thead class="bg-gray-100">
        <tr>
          <th class="p-2 border">#</th>
          <th class="p-2 border">Judul</th>
          <th class="p-2 border">Slug</th>
          <th class="p-2 border">Published</th>
          <th class="p-2 border">Published At</th>
          <th class="p-2 border text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(p, i) in posts" :key="p.id">
          <td class="p-2 border">{{ i+1 }}</td>
          <td class="p-2 border">{{ p.title }}</td>
          <td class="p-2 border">{{ p.slug }}</td>
          <td class="p-2 border">{{ p.is_published ? 'Ya' : 'Tidak' }}</td>
          <td class="p-2 border">{{ p.published_at ?? '-' }}</td>
          <td class="p-2 border text-center space-x-2">
            <button @click="startEdit(p)" class="bg-yellow-400 px-2 py-1 rounded">Edit</button>
            <button @click="remove(p.id)" class="bg-red-500 text-white px-2 py-1 rounded">Hapus</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref, onMounted, watch } from 'vue'
import { api } from '@/api.js'

const posts = ref([])
const editing = ref(false)
const currentId = ref(null)
const form = ref({
  title: '', slug: '', body: '', is_published: false
})

async function load() {
  const res = await api.get('/admin/posts')
  posts.value = res.data
}

async function submit() {
  const payload = { ...form.value }
  // terbitkan otomatis published_at jika is_published true
  if (payload.is_published && !payload.published_at) payload.published_at = new Date().toISOString()

  if (!editing.value) {
    await api.post('/posts', payload)
    alert('Post dibuat')
  } else {
    await api.put(`/posts/${currentId.value}`, payload)
    alert('Post diupdate')
  }
  cancel()
  load()
}

function startEdit(p) {
  editing.value = true
  currentId.value = p.id
  form.value = {
    title: p.title, slug: p.slug, body: p.body ?? '',
    is_published: !!p.is_published, published_at: p.published_at ?? null
  }
}

function cancel() {
  editing.value = false
  currentId.value = null
  form.value = { title:'', slug:'', body:'', is_published:false }
}

async function remove(id) {
  if (!confirm('Hapus post ini?')) return
  await api.delete(`/posts/${id}`)
  alert('Post dihapus')
  load()
}

watch(() => form.value.title, (t) => {
  if (!editing.value && !form.value.slug && t) {
    form.value.slug = t.toLowerCase().replace(/\s+/g,'-').replace(/[^a-z0-9-]/g,'')
  }
})

onMounted(load)
</script>
