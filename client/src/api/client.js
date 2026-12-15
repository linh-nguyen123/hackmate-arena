import axios from 'axios'

export const AUTH_UNAUTHORIZED_EVENT = 'hackmate:unauthorized'
const TOKEN_STORAGE_KEY = 'token'

export function getStoredToken() {
  try {
    return sessionStorage.getItem(TOKEN_STORAGE_KEY)
  } catch {
    return null
  }
}

export function setStoredToken(token) {
  try {
    if (token) {
      sessionStorage.setItem(TOKEN_STORAGE_KEY, token)
    } else {
      sessionStorage.removeItem(TOKEN_STORAGE_KEY)
    }
  } catch {
    // Bỏ qua nếu trình duyệt chặn storage
  }
}

export function clearStoredToken() {
  try {
    sessionStorage.removeItem(TOKEN_STORAGE_KEY)
    localStorage.removeItem(TOKEN_STORAGE_KEY)
  } catch {
    // Bỏ qua nếu trình duyệt chặn storage
  }
}

const rawApiUrl = import.meta.env.VITE_API_URL?.trim()
const apiBaseUrl = rawApiUrl ? rawApiUrl.replace(/\/+$/, '') : '/api'

const api = axios.create({
  baseURL: apiBaseUrl,
  timeout: 15000,
  withCredentials: true,
  withXSRFToken: true,
  headers: {
    Accept: 'application/json',
    'Content-Type': 'application/json',
  },
})

api.interceptors.request.use((config) => {
  const token = getStoredToken()
  if (token) {
    config.headers.Authorization = `Bearer ${token}`
  }
  return config
})

api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error?.response?.status === 401) {
      clearStoredToken()
      window.dispatchEvent(new CustomEvent(AUTH_UNAUTHORIZED_EVENT))
    }
    return Promise.reject(error)
  }
)

export function getSafeRedirectTarget(fromLocation, fallback = '/dashboard') {
  if (!fromLocation || typeof fromLocation.pathname !== 'string') {
    return fallback
  }
  const { pathname } = fromLocation
  if (!pathname.startsWith('/') || pathname.startsWith('//')) {
    return fallback
  }
  if (pathname === '/login' || pathname === '/register') {
    return fallback
  }
  const search = typeof fromLocation.search === 'string' ? fromLocation.search : ''
  const hash = typeof fromLocation.hash === 'string' ? fromLocation.hash : ''
  return `${pathname}${search}${hash}`
}

export function getApiFieldErrors(error) {
  return error?.response?.data?.errors || {}
}

const DEFAULT_ERROR_MESSAGE = 'Đã xảy ra lỗi, vui lòng thử lại.'

export function getApiErrorMessage(error, fallback = DEFAULT_ERROR_MESSAGE) {
  if (error?.code === 'ECONNABORTED') {
    return 'Yêu cầu quá thời gian chờ. Vui lòng thử lại.'
  }

  if (!error?.response) {
    return fallback !== DEFAULT_ERROR_MESSAGE
      ? fallback
      : 'Không thể kết nối tới máy chủ. Vui lòng kiểm tra kết nối mạng hoặc trạng thái Backend.'
  }

  const message = error.response.data?.message
  if (typeof message === 'string' && message.trim() !== '') {
    if (message.trim() === 'Unauthenticated.') {
      return 'Phiên đăng nhập đã hết hạn hoặc bạn chưa đăng nhập. Vui lòng đăng nhập lại.'
    }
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

export async function unlockChallengeHint(code, challengeId) {
  const res = await api.post(`/rooms/${encodeURIComponent(code)}/challenges/${challengeId}/hint`)
  return res.data
}

export async function sendRoomMessage(code, { type, body }) {
  const res = await api.post(`/rooms/${encodeURIComponent(code)}/messages`, {
    type,
    body,
  })
  return res.data
}

export default api
