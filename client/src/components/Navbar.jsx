import { LogOut, Shield, User } from 'lucide-react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'

export default function Navbar() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()

  const handleLogout = async () => {
    await logout()
    navigate('/login', { replace: true })
  }

  return (
    <header className="sticky top-0 z-40 border-b border-slate-800/90 bg-slate-950/90 backdrop-blur">
      <div className="mx-auto flex max-w-6xl items-center justify-between gap-3 px-4 py-3 sm:px-6">
        <Link to="/" className="group flex min-w-0 items-center gap-2.5 sm:gap-3">
          <div className="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border border-cyan-500/40 bg-cyan-500/10 text-cyan-400 transition group-hover:border-cyan-400 group-hover:bg-cyan-500/20">
            <Shield className="h-5 w-5" />
          </div>
          <div className="flex min-w-0 flex-col">
            <div className="flex items-center gap-2">
              <span className="truncate text-base font-bold tracking-tight text-slate-100 sm:text-lg">
                HackMate Arena
              </span>
              <span className="hidden rounded border border-cyan-500/30 bg-cyan-500/10 px-1.5 py-0.5 font-mono text-[10px] font-semibold tracking-wider text-cyan-400 sm:inline-block">
                OPERATION FIREWALL
              </span>
            </div>
            <span className="hidden text-[11px] text-slate-400 sm:block">
              Co-op Hackathon Escape &amp; Boss Raid
            </span>
          </div>
        </Link>

        <nav className="flex shrink-0 items-center gap-2 sm:gap-3">
          {user ? (
            <>
              <div className="flex items-center gap-2 rounded-lg border border-slate-800 bg-slate-900/80 px-2.5 py-1.5 text-sm text-slate-200 sm:px-3">
                <User className="h-4 w-4 shrink-0 text-cyan-400" />
                <span className="max-w-[110px] truncate font-medium sm:max-w-[200px]">
                  {user.name}
                </span>
              </div>
              <button
                type="button"
                onClick={handleLogout}
                className="inline-flex shrink-0 cursor-pointer items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-900 px-2.5 py-1.5 text-sm font-medium whitespace-nowrap text-slate-300 transition hover:border-rose-500/50 hover:bg-rose-500/10 hover:text-rose-300 sm:px-3"
              >
                <LogOut className="h-4 w-4" />
                <span className="hidden sm:inline">Đăng xuất</span>
              </button>
            </>
          ) : (
            <>
              <Link
                to="/login"
                className={`rounded-lg px-2.5 py-1.5 text-xs font-medium whitespace-nowrap transition sm:px-3 sm:text-sm ${
                  location.pathname === '/login'
                    ? 'border border-cyan-500/50 bg-cyan-500/15 text-cyan-300'
                    : 'text-slate-300 hover:bg-slate-900 hover:text-white'
                }`}
              >
                Đăng nhập
              </Link>
              <Link
                to="/register"
                className={`rounded-lg px-2.5 py-1.5 text-xs font-medium whitespace-nowrap transition sm:px-3 sm:text-sm ${
                  location.pathname === '/register'
                    ? 'border border-violet-500/50 bg-violet-500/15 text-violet-300'
                    : 'border border-slate-700 bg-slate-900 text-slate-200 hover:border-slate-600 hover:bg-slate-800'
                }`}
              >
                Đăng ký
              </Link>
            </>
          )}
        </nav>
      </div>
    </header>
  )
}
