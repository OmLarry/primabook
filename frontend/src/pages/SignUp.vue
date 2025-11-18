<template>
  <div class="auth-page">
    <div class="card">
      <h1>Daftar</h1>
      <p class="sub">Buat akun untuk mulai booking</p>

      <form @submit.prevent="submit" class="form">
        <input v-model="name"  placeholder="Nama" required />
        <input v-model="email" type="email" placeholder="Email" required />
        <input v-model="phone" placeholder="No. Telp" />
        <input v-model="password" type="password" placeholder="Password (min 6)" required />

        <!-- Dropdown Role (wajib pilih) -->
        <select v-model="role_id" required>
          <option disabled value="">Pilih Role</option>
          <option v-for="r in roles" :key="r.id" :value="r.id">{{ r.name }}</option>
        </select>

        <button class="primary" :disabled="submitting">
          {{ submitting ? 'Memproses…' : 'Buat Akun' }}
        </button>
      </form>

      <div class="muted">
        Sudah punya akun?
        <RouterLink to="/login" class="link">Masuk di sini</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref, onMounted } from 'vue'
import { api } from '@/api.js'
import { useRouter, RouterLink } from 'vue-router'
import { setAuth } from '@/auth.js'

const router = useRouter()

// form state
const name = ref('')
const email = ref('')
const phone = ref('')
const password = ref('')
const role_id = ref('')

// roles buat dropdown
const roles = ref([])
const submitting = ref(false)

onMounted(async () => {
  try {
    const { data } = await api.get('/roles/signup-options')
    roles.value = data || []
  } catch (e) {
    console.error('Gagal memuat roles:', e?.response?.data || e)
    roles.value = []
    alert('Gagal memuat daftar role. Coba refresh halaman.')
  }
})

async function submit() {
  if (!role_id.value) {
    alert('Silakan pilih role terlebih dahulu.')
    return
  }
  submitting.value = true
  try {
    const res = await api.post('/auth/register', {
      name: name.value,
      email: email.value,
      phone: phone.value || null,
      password: password.value,
      role_id: role_id.value,
    })

    // Backend kita mengembalikan { token, user: { name, ... } }
    const token = res.data.token || res.data.access_token
    const username = res.data.user?.name

    if (!token) {
      throw new Error('Token tidak diterima dari server')
    }

    setAuth(token, username)
    alert('Registrasi berhasil! Selamat datang, ' + (username || 'pengguna'))
    router.push('/')
  } catch (e) {
    console.error(e?.response?.data || e)
    const msg =
      e?.response?.data?.message
      || (e?.response?.data?.errors && Object.values(e.response.data.errors).flat().join('\n'))
      || 'Registrasi gagal, periksa input Anda!'
    alert(msg)
  } finally {
    submitting.value = false
  }
}
</script>

<style scoped>
.auth-page {
  min-height: 70vh;
  display: flex;
  align-items: center;
  justify-content: center;
  padding: 24px;
}
.card {
  width: min(420px, 95vw);
  background: #fff;
  border: 1px solid #e5e7eb;
  border-radius: 16px;
  padding: 24px;
  box-shadow: 0 10px 24px rgba(0,0,0,.06);
}
h1 { margin: 0 0 6px; color: #0f172a; }
.sub { color: #64748b; margin-bottom: 14px; }
.form { display: flex; flex-direction: column; gap: 10px; }
input, select {
  padding: 12px;
  border: 1px solid #cbd5e1;
  border-radius: 10px;
  outline: none;
  background: #fff;
  color: #0f172a;
}
input:focus, select:focus {
  border-color: #60a5fa;
  box-shadow: 0 0 0 3px rgba(59,130,246,.15);
}
.primary {
  background: #2563eb;
  color: #fff;
  border: 0;
  padding: 12px;
  border-radius: 10px;
  cursor: pointer;
  font-weight: 700;
}
.primary:disabled {
  opacity: .7;
  cursor: wait;
}
.muted { color: #64748b; margin-top: 12px; text-align: center; }
.link { color: #1d4ed8; font-weight: 700; text-decoration: none; }
</style>
