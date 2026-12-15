import { useEffect, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { useAuth } from '../context/AuthContext'
import { ArrowIcon } from './AuthLayout'

export default function Navbar() {
  const { user, logout } = useAuth()
  const navigate = useNavigate()
  const location = useLocation()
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

  const handleLogout = async () => {
    setMenuOpen(false)
    await logout()
    navigate('/login', { replace: true })
  }

  return (
    <header className={`nav nav--centre${menuOpen ? ' is-open' : ''}`}>
      <div className="wrap nav__bar">
        <Link className="nav__logo" to="/" onClick={closeMenu}>
          <span className="mark" data-mark="arc" aria-hidden="true" />
          HackMate Arena
        </Link>

        <nav className="nav__links" aria-label="Điều hướng chính">
          <div className="nav__item">
            <Link
              className="nav__link"
              to="/"
              aria-current={location.pathname === '/' ? 'page' : undefined}
              onClick={closeMenu}
            >
              Trang chủ
            </Link>
          </div>
          <div className="nav__item">
            <Link
              className="nav__link"
              to="/dashboard"
              aria-current={location.pathname === '/dashboard' ? 'page' : undefined}
              onClick={closeMenu}
            >
              Dashboard
            </Link>
          </div>
          <div className="nav__item">
            <Link className="nav__link" to="/#mechanics" onClick={closeMenu}>
              Cơ chế 4 lớp
            </Link>
          </div>
          <div className="nav__item">
            <Link className="nav__link" to="/#leaderboard" onClick={closeMenu}>
              Bảng xếp hạng
            </Link>
          </div>
        </nav>

        <div className="nav__actions">
          {user ? (
            <>
              <span className="nav__user" title={user.name}>
                {user.name}
              </span>
              <button
                type="button"
                onClick={handleLogout}
                className="nav__link nav__logout"
              >
                Đăng xuất
              </button>
              <Link className="btn btn--primary" to="/dashboard" onClick={closeMenu}>
                Dashboard
                <ArrowIcon />
              </Link>
            </>
          ) : (
            <>
              <Link
                className="nav__link"
                to="/login"
                aria-current={location.pathname === '/login' ? 'page' : undefined}
                onClick={closeMenu}
              >
                Đăng nhập
              </Link>
              <Link className="btn btn--primary" to="/register" onClick={closeMenu}>
                Đăng ký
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
  )
}
