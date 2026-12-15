import { useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { getApiErrorMessage, getSafeRedirectTarget } from '../api/client'
import AuthLayout, { ArrowIcon } from '../components/AuthLayout'
import { useAuth } from '../context/AuthContext'

const DEMO_PASSWORD = import.meta.env.VITE_DEMO_PASSWORD || 'password'

const DEMO_ACCOUNTS = [
  {
    email: 'fe@hackmate.vn',
    password: DEMO_PASSWORD,
    name: 'Nguyễn Minh Khôi',
    tag: 'ĐỘI 1 · FRONTEND',
    variant: 'fe',
  },
  {
    email: 'be@hackmate.vn',
    password: DEMO_PASSWORD,
    name: 'Lê Quang Huy',
    tag: 'ĐỘI 1 · BACKEND',
    variant: 'be',
  },
  {
    email: 'anh.pham@hackmate.vn',
    password: DEMO_PASSWORD,
    name: 'Phạm Ngọc Ánh',
    tag: 'ĐỘI 2 · FRONTEND',
    variant: 'fe',
  },
  {
    email: 'nam.vo@hackmate.vn',
    password: DEMO_PASSWORD,
    name: 'Võ Hoàng Nam',
    tag: 'ĐỘI 2 · BACKEND',
    variant: 'be',
  },
]

export default function LoginPage() {
  const { login } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()

  const [email, setEmail] = useState('')
  const [password, setPassword] = useState('')
  const [error, setError] = useState('')
  const [submitting, setSubmitting] = useState(false)
  const [activeDemo, setActiveDemo] = useState('')

  const redirectTarget = getSafeRedirectTarget(location.state?.from)

  const submitCredentials = async (targetEmail, targetPassword, demoKey = '') => {
    if (submitting) return
    setError('')
    setSubmitting(true)
    setActiveDemo(demoKey)
    try {
      await login({ email: targetEmail.trim(), password: targetPassword })
      navigate(redirectTarget, { replace: true })
    } catch (err) {
      if (!err?.response) {
        setError(
          'Không thể kết nối tới máy chủ API (/api → http://127.0.0.1:5000). Vui lòng khởi động Laravel backend và MySQL (npm run dev).'
        )
      } else {
        setError(getApiErrorMessage(err, 'Đăng nhập thất bại. Vui lòng kiểm tra lại thông tin.'))
      }
    } finally {
      setSubmitting(false)
      setActiveDemo('')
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

  const handleDemoLogin = (account) => {
    setEmail(account.email)
    setPassword(account.password)
    submitCredentials(account.email, account.password, account.email)
  }

  const emailInvalid = Boolean(error) && !email.trim()
  const passwordInvalid = Boolean(error) && !password

  return (
    <AuthLayout
      mode="login"
      eyebrow="Xác thực phiên tác chiến"
      title="Đăng nhập War Room"
      lead={
        <>
          Truy cập bảng điều khiển và phòng thi đấu Co-op <code>4 lớp khóa</code> cùng đồng đội.
        </>
      }
      visualLabel="Mô phỏng phiên đăng nhập hai nhánh Frontend và Backend trong phòng tác chiến Gatekeeper Phantom"
      visual={
        <div className="hm-panel auth-panel-mock">
          <div className="auth-panel__head">
            <span className="auth-panel__code">AUTH · SANCTUM</span>
            <span className="auth-panel__pill">Per-Tab Token</span>
          </div>

          <div className="auth-panel__slots">
            <div className="auth-panel__slot">
              <span className="auth-panel__ico">
                <img src="/assets/icons/react.svg" alt="" />
              </span>
              <div className="auth-panel__info">
                <b>Nguyễn Minh Khôi · Frontend</b>
                <span>fe@hackmate.vn · Lớp 1 &amp; 3</span>
              </div>
              <span className="auth-panel__tag auth-panel__tag--accent">FE</span>
            </div>

            <div className="auth-panel__slot">
              <span className="auth-panel__ico">
                <img src="/assets/icons/laravel.svg" alt="" />
              </span>
              <div className="auth-panel__info">
                <b>Lê Quang Huy · Backend</b>
                <span>be@hackmate.vn · Lớp 2 &amp; Boss</span>
              </div>
              <span className="auth-panel__tag">BE</span>
            </div>
          </div>

          <div className="auth-panel-dark">
            <div className="auth-panel-dark__head">
              <strong>Gatekeeper Phantom</strong>
              <span>100 → 75 → 50 → 25 → 0 HP</span>
            </div>
            <div className="auth-panel-dark__code">
              <span>POST /api/login</span>
              <span>6 bộ đề ngẫu nhiên</span>
            </div>
          </div>

          <div className="auth-panel__foot">
            <img src="/assets/icons/ui-shield.svg" alt="" />
            <span>Mở 2 tab trình duyệt bình thường, mỗi tab tự giữ phiên Demo FE / BE độc lập.</span>
          </div>
        </div>
      }
    >
      {error && (
        <div className="auth-alert" role="alert">
          <span className="auth-alert__mark" aria-hidden="true">
            !
          </span>
          <span>{error}</span>
        </div>
      )}

      <form onSubmit={handleSubmit} className="form auth-form" noValidate>
        <div className="field field--full">
          <label htmlFor="login-email">Email</label>
          <input
            id="login-email"
            name="email"
            type="email"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="fe@hackmate.vn"
            aria-invalid={emailInvalid}
          />
        </div>

        <div className="field field--full">
          <label htmlFor="login-password">Mật khẩu</label>
          <input
            id="login-password"
            name="password"
            type="password"
            autoComplete="current-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="••••••••"
            aria-invalid={passwordInvalid}
          />
        </div>

        <button type="submit" disabled={submitting} className="btn btn--primary auth-submit">
          {submitting && !activeDemo ? 'Đang xác thực...' : 'Đăng nhập'}
          <ArrowIcon />
        </button>
      </form>

      <div className="auth-demo">
        <div className="auth-demo__head">
          <span className="auth-demo__label">Đăng nhập nhanh Demo Account</span>
          <span className="auth-demo__pass">pass: {DEMO_PASSWORD}</span>
        </div>

        <div className="auth-demo__grid">
          {DEMO_ACCOUNTS.map((account) => {
            const isActive = activeDemo === account.email
            return (
              <button
                key={account.email}
                type="button"
                disabled={submitting}
                onClick={() => handleDemoLogin(account)}
                className={`auth-demo__btn auth-demo__btn--${account.variant}`}
              >
                <div className="auth-demo__top">
                  <span className={`auth-demo__tag auth-demo__tag--${account.variant}`}>
                    {account.tag}
                  </span>
                </div>
                <span className="auth-demo__name">
                  {isActive ? 'Đang đăng nhập...' : account.name}
                </span>
                <span className="auth-demo__email">{account.email}</span>
              </button>
            )
          })}
        </div>
      </div>

      <div className="auth-switch">
        <span>Chưa có tài khoản?</span>
        <Link to="/register" className="link">
          Đăng ký ngay
        </Link>
      </div>
    </AuthLayout>
  )
}
