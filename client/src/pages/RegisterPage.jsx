import { useState } from 'react'
import { Link, useNavigate } from 'react-router-dom'
import { getApiErrorMessage, getApiFieldErrors } from '../api/client'
import AuthLayout, { ArrowIcon } from '../components/AuthLayout'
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
    if (submitting) return
    setError('')
    setFieldErrors({})

    const trimmedName = name.trim()
    const trimmedEmail = email.trim()
    const nextFieldErrors = {}

    if (trimmedName.length < 2) {
      nextFieldErrors.name = ['Họ tên cần có ít nhất 2 ký tự.']
    }
    if (!trimmedEmail) {
      nextFieldErrors.email = ['Vui lòng nhập địa chỉ email.']
    } else if (!/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(trimmedEmail)) {
      nextFieldErrors.email = ['Địa chỉ email không đúng định dạng.']
    }
    if (password.length < 6) {
      nextFieldErrors.password = ['Mật khẩu cần có ít nhất 6 ký tự.']
    }
    if (password !== passwordConfirmation) {
      nextFieldErrors.password_confirmation = ['Xác nhận mật khẩu không khớp.']
    }

    if (Object.keys(nextFieldErrors).length > 0) {
      const firstError = Object.values(nextFieldErrors)[0][0]
      setFieldErrors(nextFieldErrors)
      setError(firstError)
      return
    }

    setSubmitting(true)
    try {
      await register({
        name: trimmedName,
        email: trimmedEmail,
        password,
        password_confirmation: passwordConfirmation,
      })
      navigate('/dashboard', { replace: true })
    } catch (err) {
      const apiFieldErrors = getApiFieldErrors(err)
      setFieldErrors(apiFieldErrors)
      if (!err?.response) {
        setError(
          'Không thể kết nối tới máy chủ API (/api → http://127.0.0.1:5000). Vui lòng khởi động Laravel backend và MySQL (npm run dev).'
        )
      } else if (Object.keys(apiFieldErrors).length > 0) {
        setError('Vui lòng kiểm tra lại thông tin bị lỗi ở các trường bên dưới.')
      } else {
        setError(getApiErrorMessage(err, 'Đăng ký không thành công.'))
      }
    } finally {
      setSubmitting(false)
    }
  }

  return (
    <AuthLayout
      mode="register"
      eyebrow="Khởi tạo hồ sơ đội thi"
      title="Tạo tài khoản chiến binh"
      lead={
        <>
          Tham gia đội hình 2 người trong <code>HackMate Arena</code> để giải mã 4 lớp khóa bất đối xứng.
        </>
      }
      visualLabel="Mô phỏng quy trình ghép đội 2 người và mở khóa 4 lớp liên hoàn trong HackMate Arena"
      visual={
        <div className="hm-panel auth-panel-mock">
          <div className="auth-panel__head">
            <span className="auth-panel__code">TEAM · 2/2 CO-OP</span>
            <span className="auth-panel__pill">Sanctum API</span>
          </div>

          <div className="auth-panel__slots">
            <div className="auth-panel__slot">
              <span className="auth-panel__ico">
                <img src="/assets/icons/ui-users.svg" alt="" />
              </span>
              <div className="auth-panel__info">
                <b>Ghép đội bất đối xứng</b>
                <span>Tạo phòng giữ FE hoặc nhập mã nhận BE</span>
              </div>
              <span className="auth-panel__tag auth-panel__tag--accent">2P</span>
            </div>

            <div className="auth-panel__slot">
              <span className="auth-panel__ico">
                <img src="/assets/icons/ui-key-round.svg" alt="" />
              </span>
              <div className="auth-panel__info">
                <b>Mở tuần tự 4 lớp khóa</b>
                <span>Lớp 1 FE → Lớp 2 BE → Lớp 3 FE → Lớp 4 Boss</span>
              </div>
              <span className="auth-panel__tag">4 LAYERS</span>
            </div>

            <div className="auth-panel__slot">
              <span className="auth-panel__ico">
                <img src="/assets/icons/ui-clock.svg" alt="" />
              </span>
              <div className="auth-panel__info">
                <b>Đồng hồ server 10 phút</b>
                <span>Trừ 30s vào ends_at khi nộp đáp án sai</span>
              </div>
              <span className="auth-panel__tag">-30s</span>
            </div>
          </div>

          <div className="auth-panel-dark">
            <div className="auth-panel-dark__head">
              <strong>Tài khoản mới</strong>
              <span>POST /api/register</span>
            </div>
            <div className="auth-panel-dark__code">
              <span>Cấp token theo từng tab</span>
              <span>HTTP 201 · Sanctum</span>
            </div>
          </div>

          <div className="auth-panel__foot">
            <img src="/assets/icons/ui-shield.svg" alt="" />
            <span>Đăng ký xong chuyển thẳng tới Dashboard để mở hoặc vào phòng thi đấu.</span>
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
          <label htmlFor="reg-name">Họ và tên</label>
          <input
            id="reg-name"
            name="name"
            type="text"
            autoComplete="name"
            value={name}
            onChange={(e) => setName(e.target.value)}
            placeholder="Nguyễn Văn A"
            aria-invalid={Boolean(fieldErrors.name?.[0])}
            aria-describedby={fieldErrors.name?.[0] ? 'reg-name-err' : undefined}
          />
          {fieldErrors.name?.[0] && (
            <p className="field__error" id="reg-name-err">
              {fieldErrors.name[0]}
            </p>
          )}
        </div>

        <div className="field field--full">
          <label htmlFor="reg-email">Email</label>
          <input
            id="reg-email"
            name="email"
            type="email"
            autoComplete="email"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            placeholder="dev@hackmate.vn"
            aria-invalid={Boolean(fieldErrors.email?.[0])}
            aria-describedby={fieldErrors.email?.[0] ? 'reg-email-err' : undefined}
          />
          {fieldErrors.email?.[0] && (
            <p className="field__error" id="reg-email-err">
              {fieldErrors.email[0]}
            </p>
          )}
        </div>

        <div className="field field--full">
          <label htmlFor="reg-password">Mật khẩu (tối thiểu 6 ký tự)</label>
          <input
            id="reg-password"
            name="password"
            type="password"
            autoComplete="new-password"
            value={password}
            onChange={(e) => setPassword(e.target.value)}
            placeholder="••••••••"
            aria-invalid={Boolean(fieldErrors.password?.[0])}
            aria-describedby={fieldErrors.password?.[0] ? 'reg-password-err' : undefined}
          />
          {fieldErrors.password?.[0] && (
            <p className="field__error" id="reg-password-err">
              {fieldErrors.password[0]}
            </p>
          )}
        </div>

        <div className="field field--full">
          <label htmlFor="reg-password-confirm">Nhập lại mật khẩu</label>
          <input
            id="reg-password-confirm"
            name="password_confirmation"
            type="password"
            autoComplete="new-password"
            value={passwordConfirmation}
            onChange={(e) => setPasswordConfirmation(e.target.value)}
            placeholder="••••••••"
            aria-invalid={Boolean(fieldErrors.password_confirmation?.[0]) || (Boolean(error) && password !== passwordConfirmation)}
            aria-describedby={fieldErrors.password_confirmation?.[0] ? 'reg-password-confirm-err' : undefined}
          />
          {fieldErrors.password_confirmation?.[0] && (
            <p className="field__error" id="reg-password-confirm-err">
              {fieldErrors.password_confirmation[0]}
            </p>
          )}
        </div>

        <button type="submit" disabled={submitting} className="btn btn--primary auth-submit">
          {submitting ? 'Đang khởi tạo tài khoản...' : 'Đăng ký'}
          <ArrowIcon />
        </button>
      </form>

      <div className="auth-switch">
        <span>Đã có tài khoản?</span>
        <Link to="/login" className="link">
          Quay lại đăng nhập
        </Link>
      </div>
    </AuthLayout>
  )
}
