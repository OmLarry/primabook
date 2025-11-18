<template>
  <div>
    <h1 class="text-2xl font-bold mb-4">Manajemen Banner</h1>

    <!-- Form Tambah -->
    <div class="border p-4 rounded mb-6">
      <h2 class="text-lg font-semibold mb-2">Tambah Banner Baru</h2>
      <form @submit.prevent="addBanner" class="flex flex-col gap-2">
        <input v-model="form.title" placeholder="Judul Banner" class="border p-2 rounded" />
        <input v-model="form.image_url" placeholder="URL Gambar (https://...)" class="border p-2 rounded" />
        <select v-model="form.is_active" class="border p-2 rounded">
          <option :value="1">Aktif</option>
          <option :value="0">Nonaktif</option>
        </select>
        <input v-model="form.sort_order" type="number" placeholder="Urutan (angka)" class="border p-2 rounded" />
        <button class="bg-blue-600 text-white p-2 rounded hover:bg-blue-700">Simpan</button>
      </form>
    </div>

    <!-- Daftar Banner -->
    <h2 class="text-lg font-semibold mb-2">Daftar Banner</h2>
    <table class="w-full border text-left">
      <thead class="bg-gray-100">
        <tr>
          <th class="p-2 border">#</th>
          <th class="p-2 border">Judul</th>
          <th class="p-2 border">Gambar</th>
          <th class="p-2 border">Aktif</th>
          <th class="p-2 border">Urutan</th>
          <th class="p-2 border text-center">Aksi</th>
        </tr>
      </thead>
      <tbody>
        <tr v-for="(banner, index) in banners" :key="banner.id">
          <td class="p-2 border">{{ index + 1 }}</td>
          <td class="p-2 border">{{ banner.title }}</td>
          <td class="p-2 border">
            <img :src="banner.image_url" alt="" class="w-32 rounded shadow" />
          </td>
          <td class="p-2 border">{{ banner.is_active ? 'Ya' : 'Tidak' }}</td>
          <td class="p-2 border">{{ banner.sort_order }}</td>
          <td class="p-2 border text-center">
            <button @click="deleteBanner(banner.id)" class="bg-red-500 text-white px-2 py-1 rounded">Hapus</button>
          </td>
        </tr>
      </tbody>
    </table>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '@/api.js'

const banners = ref([])
const form = ref({
  title: '',
  image_url: '',
  is_active: 1,
  sort_order: 1,
})

async function loadBanners() {
  const res = await api.get('/admin/banners')
  banners.value = res.data
}

async function addBanner() {
  if (!form.value.title || !form.value.image_url) return alert('Lengkapi semua kolom!')
  await api.post('/banners', form.value)
  alert('Banner ditambahkan!')
  form.value = { title: '', image_url: '', is_active: 1, sort_order: 1 }
  loadBanners()
}

async function deleteBanner(id) {
  if (!confirm('Hapus banner ini?')) return
  await api.delete(`/banners/${id}`)
  alert('Banner dihapus!')
  loadBanners()
}

onMounted(loadBanners)
</script>
