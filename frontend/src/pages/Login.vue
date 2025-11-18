<template>
  <div class="auth-page">
    <div class="card">
      <h1>Masuk</h1>
      <p class="sub">Akses dashboard & kelola booking Anda</p>

      <form @submit.prevent="submit" class="form">
        <input v-model="email" type="email" placeholder="Email" required />
        <input v-model="password" type="password" placeholder="Password" required />
        <button class="primary">Masuk</button>
      </form>

      <div class="muted">
        Belum punya akun?
        <RouterLink to="/signup" class="link">Daftar sekarang</RouterLink>
      </div>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue'
import { api } from '@/api.js'
import { useRouter, RouterLink } from 'vue-router'
import { setAuth } from '@/auth.js'

const router = useRouter()
const email = ref(''); const password = ref('')

async function submit() {
  try {
    const res = await api.post('/auth/login', { email: email.value, password: password.value })
    // pakai struktur respons dari AuthController (access_token, user)
    const token = res.data.access_token || res.data.token
    const name  = res.data.user?.name
    setAuth(token, name)
    alert('Login berhasil')
    const nextUrl = router.currentRoute.value.query.next || '/'
    router.push(nextUrl)
  } catch (e) {
    console.error(e.response?.data || e)
    alert(e.response?.data?.message || 'Login gagal')
  }
}
</script>

<style scoped>
.auth-page { min-height: 70vh; display:flex; align-items:center; justify-content:center; padding: 24px; }
.card {
  width: min(420px, 95vw); background:#fff; border:1px solid #e5e7eb; border-radius:16px;
  padding:24px; box-shadow: 0 10px 24px rgba(0,0,0,.06);
}
h1 { margin:0 0 6px; color:#0f172a; }
.sub { color:#64748b; margin-bottom:14px; }
.form { display:flex; flex-direction:column; gap:10px; }
input {
  padding:12px; border:1px solid #cbd5e1; border-radius:10px;
  outline: none;
}
input:focus { border-color:#60a5fa; box-shadow:0 0 0 3px rgba(59,130,246,.15); }
.primary {
  background:#2563eb; color:#fff; border:0; padding:12px; border-radius:10px; cursor:pointer; font-weight:700;
}
.muted { color:#64748b; margin-top:12px; text-align:center; }
.link { color:#1d4ed8; font-weight:700; text-decoration:none; }
</style>
