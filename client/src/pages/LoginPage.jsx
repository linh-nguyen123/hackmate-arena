import { AlertCircle, Lock, Mail, Terminal, Zap } from 'lucide-react'
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { getApiErrorMessage } from '../api/client'
import { useAuth } from '../context/AuthContext'

export default function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)

  const submitCredentials = async (targetEmail, targetPassword) => {
    setError('')
    setSubmitting(true)
    try {
      await login({ email: targetEmail.trim(), password: targetPassword })
      navigate('/', { replace: true })
    } catch (err) {
      setError(getApiErrorMessage(err, 'Đăng nhập thất bại. Vui lòng kiểm tra lại thông tin.'))
    } finally {
      setSubmitting(false)
    }
  }

  const handleSubmit = (e) => {
    e.preventDefault()
    if (!email.trim() || !password) {
      setError('Vui lòng nhập đầy đủ email và mật khẩu.')
      return
    }
    submitCredentials(email, password)
  }

  const handleDemoLogin = (demoEmail) => {
    const demoPassword = 'password'
    setEmail(demoEmail)
    setPassword(demoPassword)
    submitCredentials(demoEmail, demoPassword)
  }

  return (
    <div className="mx-auto flex min-h-[calc(100vh-4rem)] max-w-md items-center px-4 py-10">
      <div className="w-full rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-2xl shadow-cyan-950/20 backdrop-blur sm:p-8">
        <div className="mb-6 text-center">
          <div className="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-xl border border-cyan-500/30 bg-cyan-500/10 text-cyan-400">
            <Terminal className="h-6 w-6" />
          </div>
          <h1 className="text-2xl font-bold tracking-tight text-white">Đăng nhập War Room</h1>
          <p className="mt-1 text-sm text-slate-400">
            Truy cập phòng tác chiến Co-op <span className="font-mono text-cyan-400">Operation Firewall</span>
          </p>
        </div>

        {error && (
          <div className="mb-5 flex items-start gap-2.5 rounded-lg border border-rose-500/40 bg-rose-500/10 px-3.5 py-2.5 text-sm text-rose-300">
            <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-400" />
            <span>{error}</span>
          </div>
        )}

        <form onSubmit={handleSubmit} className="space-y-4">
          <div>
            <label htmlFor="login-email" className="mb-1.5 block text-sm font-medium text-slate-300">
              Email
            </label>
            <div className="relative">
              <Mail className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="login-email"
                type="email"
                autoComplete="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="fe@hackmate.vn"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400"
              />
            </div>
          </div>

          <div>
            <label htmlFor="login-password" className="mb-1.5 block text-sm font-medium text-slate-300">
              Mật khẩu
            </label>
            <div className="relative">
              <Lock className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="login-password"
                type="password"
                autoComplete="current-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full cursor-pointer rounded-lg bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {submitting ? 'Đang xác thực...' : 'Đăng nhập'}
          </button>
        </form>

        <div className="mt-6 border-t border-slate-800 pt-5">
          <div className="mb-3 flex items-center justify-between text-xs text-slate-400">
            <span className="inline-flex items-center gap-1.5 font-medium text-slate-300">
              <Zap className="h-3.5 w-3.5 text-amber-400" />
              Đăng nhập nhanh Demo (2 Tab)
            </span>
            <span className="font-mono text-[11px] text-slate-500">pass: password</span>
          </div>

          <div className="grid grid-cols-1 gap-2.5 sm:grid-cols-2">
            <button
              type="button"
              disabled={submitting}
              onClick={() => handleDemoLogin('fe@hackmate.vn')}
              className="flex cursor-pointer flex-col items-start rounded-lg border border-cyan-500/40 bg-cyan-500/10 px-3 py-2 text-left transition hover:border-cyan-400 hover:bg-cyan-500/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span className="text-xs font-bold tracking-wide text-cyan-300">DEMO FRONTEND</span>
              <span className="font-mono text-[11px] text-slate-300">fe@hackmate.vn</span>
            </button>

            <button
              type="button"
              disabled={submitting}
              onClick={() => handleDemoLogin('be@hackmate.vn')}
              className="flex cursor-pointer flex-col items-start rounded-lg border border-violet-500/40 bg-violet-500/10 px-3 py-2 text-left transition hover:border-violet-400 hover:bg-violet-500/20 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span className="text-xs font-bold tracking-wide text-violet-300">DEMO BACKEND</span>
              <span className="font-mono text-[11px] text-slate-300">be@hackmate.vn</span>
            </button>
          </div>
        </div>

        <p className="mt-6 text-center text-sm text-slate-400">
          Chưa có tài khoản?{' '}
          <Link to="/register" className="font-medium text-cyan-400 hover:text-cyan-300 hover:underline">
            Đăng ký ngay
          </Link>
        </p>
      </div>
    </div>
  )
}
