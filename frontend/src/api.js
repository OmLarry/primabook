// src/api.js
import axios from 'axios'

// Konfigurasi koneksi ke backend Laravel
export const api = axios.create({
  baseURL: 'http://127.0.0.1:8000/api',
})

api.interceptors.request.use((config) => {
  const t = localStorage.getItem('token')
  if (t) config.headers.Authorization = `Bearer ${t}`
  return config
})

// Fungsi ambil jam yang sudah dibooking (untuk disable slot)
export async function getBookedTimes(optionId, date) {
  const res = await api.get(`/options/${optionId}/booked-times`, {
    params: { date },
  })
  return res.data // hasil: ["09:00", "10:00"]
}

// Contoh fungsi lain (opsional untuk tes)
export async function getItems() {
  const res = await api.get('/items')
  return res.data
}
