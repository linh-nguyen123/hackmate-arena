import { Navigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

export default function ProtectedRoute({ children }) {
  const { user, loading } = useAuth()

  if (loading) {
    return (
      <div className="flex min-h-[60vh] items-center justify-center px-4">
        <div className="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/80 px-5 py-3 text-sm text-slate-300">
          <span className="h-2.5 w-2.5 animate-ping rounded-full bg-cyan-400" />
          <span className="font-mono">Đang xác thực phiên làm việc...</span>
        </div>
      </div>
    )
  }

  if (!user) {
    return <Navigate to="/login" replace />
  }

  return children
}
