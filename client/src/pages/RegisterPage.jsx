import { AlertCircle, Lock, Mail, User, UserPlus } from 'lucide-react'
import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { getApiErrorMessage, getApiFieldErrors } from '../api/client'
import { useAuth } from '../context/AuthContext'

export default function RegisterPage() {
  const { register } = useAuth()
  const navigate = useNavigate()

  const [name, setName] = useState('')
  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [passwordConfirmation, setPasswordConfirmation] = useState('')
  const [error, setError] = useState('')
  const [fieldErrors, setFieldErrors] = useState({})
  const [submitting, setSubmitting] = useState(false)

  const handleSubmit = async (e) => {
    e.preventDefault()
    setError('')
    setFieldErrors({})

    if (name.trim().length < 2) {
      setError('Họ tên cần có ít nhất 2 ký tự.')
      return
    }
    if (password.length < 6) {
      setError('Mật khẩu cần có ít nhất 6 ký tự.')
      return
    }
    if (password !== passwordConfirmation) {
      setError('Xác nhận mật khẩu không khớp.')
      return
    }

    setSubmitting(true)
    try {
      await register({
        name: name.trim(),
        email: email.trim(),
        password,
        password_confirmation: passwordConfirmation,
      })
      navigate('/', { replace: true })
    } catch (err) {
      setError(getApiErrorMessage(err, 'Đăng ký không thành công.'))
      setFieldErrors(getApiFieldErrors(err))
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <div className="mx-auto flex min-h-[calc(100vh-4rem)] max-w-md items-center px-4 py-10">
      <div className="w-full rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-2xl shadow-violet-950/20 backdrop-blur sm:p-8">
        <div className="mb-6 text-center">
          <div className="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-xl border border-violet-500/30 bg-violet-500/10 text-violet-400">
            <UserPlus className="h-6 w-6" />
          </div>
          <h1 className="text-2xl font-bold tracking-tight text-white">Tạo tài khoản chiến binh</h1>
          <p className="mt-1 text-sm text-slate-400">
            Tham gia đội hình 2 người trong <span className="font-mono text-violet-400">HackMate Arena</span>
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
            <label htmlFor="reg-name" className="mb-1.5 block text-sm font-medium text-slate-300">
              Họ và tên
            </label>
            <div className="relative">
              <User className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="reg-name"
                type="text"
                autoComplete="name"
                value={name}
                onChange={(e) => setName(e.target.value)}
                placeholder="Nguyễn Văn A"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-violet-400 focus:ring-1 focus:ring-violet-400"
              />
            </div>
            {fieldErrors.name?.[0] && (
              <p className="mt-1 text-xs text-rose-400">{fieldErrors.name[0]}</p>
            )}
          </div>

          <div>
            <label htmlFor="reg-email" className="mb-1.5 block text-sm font-medium text-slate-300">
              Email
            </label>
            <div className="relative">
              <Mail className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="reg-email"
                type="email"
                autoComplete="email"
                value={email}
                onChange={(e) => setEmail(e.target.value)}
                placeholder="dev@hackmate.vn"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-violet-400 focus:ring-1 focus:ring-violet-400"
              />
            </div>
            {fieldErrors.email?.[0] && (
              <p className="mt-1 text-xs text-rose-400">{fieldErrors.email[0]}</p>
            )}
          </div>

          <div>
            <label htmlFor="reg-password" className="mb-1.5 block text-sm font-medium text-slate-300">
              Mật khẩu (tối thiểu 6 ký tự)
            </label>
            <div className="relative">
              <Lock className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="reg-password"
                type="password"
                autoComplete="new-password"
                value={password}
                onChange={(e) => setPassword(e.target.value)}
                placeholder="••••••••"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-violet-400 focus:ring-1 focus:ring-violet-400"
              />
            </div>
            {fieldErrors.password?.[0] && (
              <p className="mt-1 text-xs text-rose-400">{fieldErrors.password[0]}</p>
            )}
          </div>

          <div>
            <label htmlFor="reg-password-confirm" className="mb-1.5 block text-sm font-medium text-slate-300">
              Nhập lại mật khẩu
            </label>
            <div className="relative">
              <Lock className="pointer-events-none absolute top-1/2 left-3 h-4 w-4 -translate-y-1/2 text-slate-500" />
              <input
                id="reg-password-confirm"
                type="password"
                autoComplete="new-password"
                value={passwordConfirmation}
                onChange={(e) => setPasswordConfirmation(e.target.value)}
                placeholder="••••••••"
                className="w-full rounded-lg border border-slate-700 bg-slate-950/90 py-2.5 pr-3 pl-9 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-violet-400 focus:ring-1 focus:ring-violet-400"
              />
            </div>
          </div>

          <button
            type="submit"
            disabled={submitting}
            className="w-full cursor-pointer rounded-lg bg-violet-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-400 disabled:cursor-not-allowed disabled:opacity-60"
          >
            {submitting ? 'Đang khởi tạo tài khoản...' : 'Đăng ký'}
          </button>
        </form>

        <p className="mt-6 text-center text-sm text-slate-400">
          Đã có tài khoản?{' '}
          <Link to="/login" className="font-medium text-cyan-400 hover:text-cyan-300 hover:underline">
            Quay lại đăng nhập
          </Link>
        </p>
      </div>
    </div>
  )
}
