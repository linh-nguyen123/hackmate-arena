import { BrowserRouter, Navigate, Route, Routes, useLocation, useParams } from 'react-router-dom'
import { getSafeRedirectTarget } from './api/client'
import Navbar from './components/Navbar'
import ProtectedRoute from './components/ProtectedRoute'
import { AuthProvider, useAuth } from './context/AuthContext'
import DashboardPage from './pages/DashboardPage'
import HomePage from './pages/HomePage'
import LoginPage from './pages/LoginPage'
import RegisterPage from './pages/RegisterPage'
import RoomPage from './pages/RoomPage'
import './pages/AuthPages.css'
import './pages/RoomPage.css'

function RoomRoute() {
  const { code } = useParams()
  return (
    <ProtectedRoute>
      <RoomPage key={code} />
    </ProtectedRoute>
  )
}

function GuestOnlyRoute({ children }) {
  const { user, loading } = useAuth()
  const location = useLocation()

  if (loading) {
    return (
      <div className="auth-loading">
        <div className="auth-loading__pill">
          <span className="auth-loading__dot" aria-hidden="true" />
          <span>Đang kiểm tra trạng thái đăng nhập...</span>
        </div>
      </div>
    )
  }

  if (user) {
    return <Navigate to={getSafeRedirectTarget(location.state?.from)} replace />
  }

  return children
}

function AppRoutes() {
  const location = useLocation()
  const isLanding = location.pathname === '/' || location.pathname === '/index.html'
  const isAuthPage = location.pathname === '/login' || location.pathname === '/register'

  if (isLanding || isAuthPage) {
    return (
      <Routes>
        <Route path="/" element={<HomePage />} />
        <Route path="/index.html" element={<HomePage />} />
        <Route
          path="/login"
          element={
            <GuestOnlyRoute>
              <LoginPage />
            </GuestOnlyRoute>
          }
        />
        <Route
          path="/register"
          element={
            <GuestOnlyRoute>
              <RegisterPage />
            </GuestOnlyRoute>
          }
        />
      </Routes>
    )
  }

  return (
    <div className="room-shell">
      <Navbar />
      <main className="room-main">
        <Routes>
          <Route
            path="/dashboard"
            element={
              <ProtectedRoute>
                <DashboardPage />
              </ProtectedRoute>
            }
          />
          <Route path="/rooms/:code" element={<RoomRoute />} />
          <Route path="*" element={<Navigate to="/" replace />} />
        </Routes>
      </main>
    </div>
  )
}

export default function App() {
  return (
    <BrowserRouter>
      <AuthProvider>
        <AppRoutes />
      </AuthProvider>
    </BrowserRouter>
  )
}
