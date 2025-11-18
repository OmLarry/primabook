
import { reactive } from 'vue'

export const auth = reactive({
  token: localStorage.getItem('token') || null,
  username: localStorage.getItem('username') || null,
})

export function setAuth(token, username) {
  if (token) localStorage.setItem('token', token)
  if (username) localStorage.setItem('username', username)
  auth.token = token
  auth.username = username
}

export function clearAuth() {
  localStorage.removeItem('token')
  localStorage.removeItem('username')
  auth.token = null
  auth.username = null
}

export function isLoggedIn() {
  return !!auth.token
}
