import { useEffect, useState } from 'react'
import { Link } from 'react-router-dom'
import '../pages/AuthPages.css'

export function ArrowIcon() {
  return (
    <svg className="m-arrow" viewBox="0 0 12 12" aria-hidden="true">
      <path className="m-arrow__stem" d="M1 6h8" />
      <path className="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5" />
    </svg>
  )
}

export default function AuthLayout({
  mode,
  eyebrow,
  title,
  lead,
  children,
  visual,
  visualLabel,
}) {
  const [menuOpen, setMenuOpen] = useState(false)

  useEffect(() => {
    document.body.classList.toggle('nav-locked', menuOpen)
    return () => {
      document.body.classList.remove('nav-locked')
    }
  }, [menuOpen])

  useEffect(() => {
    const onKeyDown = (e) => {
      if (e.key === 'Escape') {
        setMenuOpen(false)
      }
    }
    const mq = window.matchMedia('(min-width: 1024px)')
    const onMediaChange = (e) => {
      if (e.matches) setMenuOpen(false)
    }

    document.addEventListener('keydown', onKeyDown)
    mq.addEventListener('change', onMediaChange)
    return () => {
      document.removeEventListener('keydown', onKeyDown)
      mq.removeEventListener('change', onMediaChange)
    }
  }, [])

  const closeMenu = () => setMenuOpen(false)

  return (
    <div className="auth-page">
      <header className={`nav nav--centre${menuOpen ? ' is-open' : ''}`}>
        <div className="wrap nav__bar">
          <a className="skip-link" href="#top">
            Bỏ qua đến nội dung chính
          </a>
          <Link className="nav__logo" to="/" onClick={closeMenu}>
            <span className="mark" data-mark="arc" aria-hidden="true" />
            HackMate Arena
          </Link>

          <nav className="nav__links" aria-label="Điều hướng chính">
            <div className="nav__item">
              <Link className="nav__link" to="/" onClick={closeMenu}>
                Trang chủ
              </Link>
            </div>
            <div className="nav__item">
              <Link className="nav__link" to="/#arena" onClick={closeMenu}>
                Đấu trường
              </Link>
            </div>
            <div className="nav__item">
              <Link className="nav__link" to="/#mechanics" onClick={closeMenu}>
                Cơ chế
              </Link>
            </div>
            <div className="nav__item">
              <Link className="nav__link" to="/#leaderboard" onClick={closeMenu}>
                Bảng xếp hạng
              </Link>
            </div>
          </nav>

          <div className="nav__actions">
            {mode === 'login' ? (
              <>
                <Link className="nav__link" to="/login" aria-current="page" onClick={closeMenu}>
                  Đăng nhập
                </Link>
                <Link className="btn btn--primary" to="/register" onClick={closeMenu}>
                  Đăng ký
                  <ArrowIcon />
                </Link>
              </>
            ) : (
              <>
                <Link className="nav__link" to="/register" aria-current="page" onClick={closeMenu}>
                  Đăng ký
                </Link>
                <Link className="btn btn--primary" to="/login" onClick={closeMenu}>
                  Đăng nhập
                  <ArrowIcon />
                </Link>
              </>
            )}
          </div>

          <button
            className="nav__toggle"
            type="button"
            aria-expanded={menuOpen}
            aria-label={menuOpen ? 'Đóng menu' : 'Mở menu'}
            onClick={() => setMenuOpen((prev) => !prev)}
          >
            <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
              {menuOpen ? (
                <path
                  d="M4 4l10 10M14 4L4 14"
                  stroke="currentColor"
                  strokeWidth="1.6"
                  strokeLinecap="round"
                />
              ) : (
                <path
                  d="M2 5h14M2 13h14"
                  stroke="currentColor"
                  strokeWidth="1.6"
                  strokeLinecap="round"
                />
              )}
            </svg>
          </button>
        </div>
      </header>

      <main className="auth-main" id="top">
        <section className="section auth-section" aria-labelledby="auth-h">
          <div className="wrap grid grid--top auth-grid">
            <div className="span-5 auth-form-col">
              <div className="auth-head">
                <p className="t-label muted">{eyebrow}</p>
                <h1 id="auth-h" className="auth-title">
                  {title}
                </h1>
                <p className="auth-lead">{lead}</p>
              </div>
              {children}
            </div>

            <div
              className="bg-stage auth-stage span-6 start-7"
              role="img"
              aria-label={visualLabel}
            >
              {visual}
            </div>
          </div>
        </section>
      </main>

      <footer className="auth-footer">
        <div className="wrap auth-footer__inner">
          <span>&copy; 2026 HackMate Arena &middot; 4-Layer Asymmetric Co-op</span>
          <Link className="link" to="/">
            Quay về trang chủ
          </Link>
        </div>
      </footer>
    </div>
  )
}
