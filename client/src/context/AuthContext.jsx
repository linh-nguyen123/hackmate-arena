import { createContext, useCallback, useContext, useEffect, useMemo, useState } from 'react'
import {
  AUTH_UNAUTHORIZED_EVENT,
  clearStoredToken,
  getMe,
  getStoredToken,
  login as apiLogin,
  logout as apiLogout,
  register as apiRegister,
  setStoredToken,
} from '../api/client'

const AuthContext = createContext(null)

export function AuthProvider({ children }) {
  const [token, setToken] = useState(() => getStoredToken())
  const [user, setUser] = useState(null)
  const [loading, setLoading] = useState(() => Boolean(getStoredToken()))

  useEffect(() => {
    const savedToken = getStoredToken()
    if (!savedToken) {
      return
    }

    let cancelled = false

    getMe()
      .then((data) => {
        if (cancelled) return
        setUser(data.user)
        setToken(savedToken)
      })
      .catch(() => {
        if (cancelled) return
        clearStoredToken()
        setToken(null)
        setUser(null)
      })
      .finally(() => {
        if (!cancelled) {
          setLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [])

  useEffect(() => {
    const handleUnauthorized = () => {
      clearStoredToken()
      setToken(null)
      setUser(null)
      setLoading(false)
    }

    window.addEventListener(AUTH_UNAUTHORIZED_EVENT, handleUnauthorized)
    return () => window.removeEventListener(AUTH_UNAUTHORIZED_EVENT, handleUnauthorized)
  }, [])

  const login = useCallback(async (credentials) => {
    const data = await apiLogin(credentials)
    setStoredToken(data.token)
    setToken(data.token)
    setUser(data.user)
    return data
  }, [])

  const register = useCallback(async (payload) => {
    const data = await apiRegister(payload)
    setStoredToken(data.token)
    setToken(data.token)
    setUser(data.user)
    return data
  }, [])

  const logout = useCallback(async () => {
    try {
      await apiLogout()
    } catch {
      // Bỏ qua lỗi mạng khi thu hồi token; vẫn dọn phiên cục bộ
    } finally {
      clearStoredToken()
      setToken(null)
      setUser(null)
    }
  }, [])

  const value = useMemo(
    () => ({
      user,
      token,
      loading,
      login,
      register,
      logout,
    }),
    [user, token, loading, login, register, logout]
  )

  return <AuthContext.Provider value={value}>{children}</AuthContext.Provider>
}

// oxlint-disable-next-line react/only-export-components
export function useAuth() {
  const ctx = useContext(AuthContext)
  if (!ctx) {
    throw new Error('useAuth must be used within AuthProvider')
  }
  return ctx
}
