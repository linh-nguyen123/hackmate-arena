import axios from 'axios'

export const AUTH_UNAUTHORIZED_EVENT = 'hackmate:unauthorized'

const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL || 'http://localhost:5000/api',
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = localStorage.getItem('token')
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      localStorage.removeItem('token')
      window.dispatchEvent(new CustomEvent(AUTH_UNAUTHORIZED_EVENT))
    }
    return Promise.reject(error)
  }
)

export function getApiFieldErrors(error) {
  return error?.response?.data?.errors || {}
}

export function getApiErrorMessage(error, fallback = 'Đã xảy ra lỗi, vui lòng thử lại.') {
  const message = error?.response?.data?.message
  if (typeof message === 'string' && message.trim() !== '') {
    return message
  }

  const fieldErrors = getApiFieldErrors(error)
  const firstKey = Object.keys(fieldErrors)[0]
  if (firstKey && Array.isArray(fieldErrors[firstKey]) && fieldErrors[firstKey][0]) {
    return fieldErrors[firstKey][0]
  }

  return fallback
}

export async function register({ name, email, password, password_confirmation }) {
  const res = await api.post('/register', {
    name,
    email,
    password,
    password_confirmation,
  })
  return res.data
}

export async function login({ email, password }) {
  const res = await api.post('/login', { email, password })
  return res.data
}

export async function logout() {
  const res = await api.post('/logout')
  return res.data
}

export async function getMe() {
  const res = await api.get('/me')
  return res.data
}

export async function getLeaderboard() {
  const res = await api.get('/leaderboard')
  return res.data
}

export async function createRoom(teamName) {
  const res = await api.post('/rooms', { team_name: teamName })
  return res.data
}

export async function joinRoom(joinCode) {
  const res = await api.post('/rooms/join', { join_code: joinCode })
  return res.data
}

export async function startRoom(code) {
  const res = await api.post(`/rooms/${encodeURIComponent(code)}/start`)
  return res.data
}

export async function getRoomState(code) {
  const res = await api.get(`/rooms/${encodeURIComponent(code)}/state`)
  return res.data
}

export async function submitChallenge(code, challengeId, answer) {
  const res = await api.post(`/rooms/${encodeURIComponent(code)}/challenges/${challengeId}/submit`, {
    answer,
  })
  return res.data
}

export default api
