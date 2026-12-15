import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useLocation, useNavigate } from 'react-router-dom'
import { createRoom, getApiErrorMessage, getLeaderboard, joinRoom } from '../api/client'
import MechanicsInteractive from '../components/MechanicsInteractive'
import { useAuth } from '../context/AuthContext'
import './HomePage.css'

const ARCHITECTURE_DIAGRAM = JSON.stringify({
  layout: 'lanes',
  alt: 'Yêu cầu từ React 19 và Vite đi qua Laravel 13 Sanctum API tới ba luồng xử lý và cơ sở dữ liệu MySQL 8.4.',
  curve: 'curve',
  motion: { pulse: 'none' },
  input: {
    label: 'React 19',
    icon: 'react',
    meta: '2s',
    kindCompact: 'pill',
  },
  core: {
    label: 'Laravel 13',
    icon: 'laravel',
    kindCompact: 'core-pill',
  },
  lanes: [
    {
      label: 'Sanctum',
      icon: 'ui:key-round',
      meta: 'Bearer',
      done: true,
    },
    {
      label: 'Ghép 2/2',
      icon: 'ui:users',
      meta: 'InnoDB',
      done: true,
    },
    {
      label: 'Chấm ải',
      icon: 'ui:shield',
      meta: '-30s',
      done: true,
    },
  ],
  output: {
    label: 'MySQL 8.4',
    icon: 'mysql',
    done: true,
    kindCompact: 'pill',
  },
})

function formatDuration(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

let kitMountedOnce = false

function ArrowIcon() {
  return (
    <svg className="m-arrow" viewBox="0 0 12 12" aria-hidden="true">
      <path className="m-arrow__stem" d="M1 6h8" />
      <path className="m-arrow__head" d="M4.5 2.5 8 6l-3.5 3.5" />
    </svg>
  )
}

export default function HomePage() {
  const navigate = useNavigate()
  const location = useLocation()
  const { user, logout } = useAuth()

  const [teamName, setTeamName] = useState('')
  const [createError, setCreateError] = useState('')
  const [createStatus, setCreateStatus] = useState('')
  const [creating, setCreating] = useState(false)

  const [joinCode, setJoinCode] = useState('')
  const [joinError, setJoinError] = useState('')
  const [joinStatus, setJoinStatus] = useState('')
  const [joining, setJoining] = useState(false)

  const [leaderboard, setLeaderboard] = useState([])
  const [lbLoading, setLbLoading] = useState(true)
  const [lbError, setLbError] = useState('')

  const teamInputRef = useRef(null)
  const joinInputRef = useRef(null)

  const fetchLeaderboard = useCallback(async () => {
    setLbLoading(true)
    setLbError('')
    try {
      const data = await getLeaderboard()
      setLeaderboard(Array.isArray(data.leaderboard) ? data.leaderboard : [])
    } catch (err) {
      setLbError(getApiErrorMessage(err, 'Không thể tải bảng xếp hạng.'))
    } finally {
      setLbLoading(false)
    }
  }, [])

  useEffect(() => {
    let cancelled = false

    getLeaderboard()
      .then((data) => {
        if (cancelled) return
        setLeaderboard(Array.isArray(data.leaderboard) ? data.leaderboard : [])
        setLbError('')
      })
      .catch((err) => {
        if (cancelled) return
        setLbError(getApiErrorMessage(err, 'Không thể tải bảng xếp hạng.'))
      })
      .finally(() => {
        if (!cancelled) {
          setLbLoading(false)
        }
      })

    return () => {
      cancelled = true
    }
  }, [])

  useEffect(() => {
    let active = true

    async function mountKit() {
      try {
        const importPublic = (path) => import(/* @vite-ignore */ `${window.location.origin}${path}`)
        const [sys, mot, lay, dg] = await Promise.all([
          importPublic('/assets/system.js'),
          importPublic('/assets/motion/motion.js'),
          importPublic('/assets/layout/layout.js'),
          importPublic('/assets/diagrams/diagram.js'),
        ])
        if (!active) return

        if (kitMountedOnce) {
          sys.default?.init?.()
          mot.default?.refresh?.()
          lay.default?.init?.()
        } else {
          kitMountedOnce = true
        }
        dg.default?.auto?.(document)
      } catch {
        // Bỏ qua nếu bộ hiệu ứng phụ không khả dụng
      }
    }

    mountKit()
    return () => {
      active = false
    }
  }, [])

  useEffect(() => {
    if (!location.hash) return
    const targetId = location.hash.slice(1)
    const el = document.getElementById(targetId)
    if (el) {
      requestAnimationFrame(() => {
        el.scrollIntoView({ behavior: 'smooth', block: 'start' })
      })
    }
  }, [location.hash])

  useEffect(() => {
    return () => {
      document.body.classList.remove('nav-locked')
    }
  }, [])

  const handleLogout = async () => {
    document.body.classList.remove('nav-locked')
    await logout()
    navigate('/login', { replace: true })
  }

  const handleCreateRoom = async (e) => {
    e.preventDefault()
    setCreateError('')
    setCreateStatus('')

    const trimmed = teamName.trim()
    if (trimmed.length < 2) {
      setCreateError('Tên đội cần có ít nhất 2 ký tự.')
      teamInputRef.current?.focus()
      return
    }

    if (!user) {
      setCreateError('Bạn cần đăng nhập trước khi tạo phòng thi đấu.')
      return
    }

    setCreating(true)
    setCreateStatus('Đang khởi tạo phòng trên máy chủ...')
    try {
      const data = await createRoom(trimmed)
      if (data?.room?.join_code) {
        navigate(`/rooms/${data.room.join_code}`)
      } else {
        setCreateError('Phản hồi từ máy chủ không hợp lệ. Vui lòng thử lại.')
        setCreateStatus('')
      }
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Bạn cần đăng nhập trước khi tạo phòng thi đấu.')
      setCreateError(msg)
      setCreateStatus('')
    } finally {
      setCreating(false)
    }
  }

  const handleJoinRoom = async (e) => {
    e.preventDefault()
    setJoinError('')
    setJoinStatus('')

    const normalized = joinCode.trim().toUpperCase()
    if (!normalized) {
      setJoinError('Nhập mã mời phòng theo định dạng HM-A1B2.')
      joinInputRef.current?.focus()
      return
    }

    if (!user) {
      setJoinError('Bạn cần đăng nhập trước khi tham gia phòng.')
      return
    }

    setJoining(true)
    setJoinStatus('Đang kiểm tra mã mời phòng...')
    try {
      const data = await joinRoom(normalized)
      if (data?.room?.join_code) {
        navigate(`/rooms/${data.room.join_code}`)
      } else {
        setJoinError('Phản hồi từ máy chủ không hợp lệ. Vui lòng thử lại.')
        setJoinStatus('')
      }
    } catch (err) {
      const msg = getApiErrorMessage(err, 'Bạn cần đăng nhập trước khi tham gia phòng.')
      setJoinError(msg)
      setJoinStatus('')
    } finally {
      setJoining(false)
    }
  }

  return (
    <>
      <header className="nav nav--centre">
        <div className="wrap nav__bar">
          <a className="skip-link" href="#top">
            Bỏ qua đến nội dung chính
          </a>
          <a className="nav__logo" href="#top">
            <span className="mark" data-mark="arc" aria-hidden="true" />
            HackMate Arena
          </a>
          <nav className="nav__links" aria-label="Điều hướng chính">
            <div className="nav__item">
              <a className="nav__link" href="#arena">
                Đấu trường
                <svg className="chev" viewBox="0 0 12 12" aria-hidden="true">
                  <path
                    d="M3 4.5l3 3 3-3"
                    fill="none"
                    stroke="currentColor"
                    strokeWidth="1.5"
                    strokeLinecap="round"
                    strokeLinejoin="round"
                  />
                </svg>
              </a>
              <div className="nav__menu">
                <div className="wrap grid">
                  <div className="menu-col span-3">
                    <p className="t-label">Chiến dịch</p>
                    <a href="#arena">
                      Đấu trường theo nhánh
                      <span>Hai khung FE-1 và BE-1 riêng</span>
                    </a>
                    <a href="#mechanics">
                      Cơ chế bất đối xứng
                      <span>Dữ kiện chéo held_intel 2 người</span>
                    </a>
                    <a href="#flow">
                      Nhịp đấu 10 phút
                      <span>Đồng hồ server và phạt -30s</span>
                    </a>
                  </div>
                  <div className="menu-col span-3">
                    <p className="t-label">Hệ thống</p>
                    <a href="#architecture">
                      Kiến trúc 3 tầng
                      <span>React 19, Laravel 13, MySQL 8.4</span>
                    </a>
                    <a href="#leaderboard">
                      Bảng xếp hạng
                      <span>Top 20 đội hoàn thành sớm</span>
                    </a>
                    <a href="#faq">
                      Hỏi đáp luật chơi
                      <span>Điều kiện mở Gatekeeper Phantom</span>
                    </a>
                  </div>
                </div>
              </div>
            </div>
            <div className="nav__item">
              <a className="nav__link" href="#mechanics">
                Cơ chế
              </a>
            </div>
            <div className="nav__item">
              <a className="nav__link" href="#architecture">
                Kiến trúc
              </a>
            </div>
            <div className="nav__item">
              <a className="nav__link" href="#leaderboard">
                Bảng xếp hạng
              </a>
            </div>
            <div className="nav__item">
              <a className="nav__link" href="#faq">
                Hỏi đáp
              </a>
            </div>
          </nav>

          <div className="nav__actions">
            {user ? (
              <>
                <span className="nav__user" title={user.name}>
                  {user.name}
                </span>
                <button type="button" onClick={handleLogout} className="nav__link nav__logout">
                  Đăng xuất
                </button>
                <Link className="btn btn--primary" to="/dashboard">
                  Dashboard
                </Link>
              </>
            ) : (
              <>
                <Link className="nav__link" to="/login">
                  Đăng nhập
                </Link>
                <a className="btn btn--primary" href="#lobby">
                  Mở phòng thi đấu
                </a>
              </>
            )}
          </div>

          <button className="nav__toggle" type="button" aria-expanded="false" aria-label="Mở menu">
            <svg width="18" height="18" viewBox="0 0 18 18" aria-hidden="true">
              <path
                d="M2 5h14M2 13h14"
                stroke="currentColor"
                strokeWidth="1.6"
                strokeLinecap="round"
              />
            </svg>
          </button>
        </div>
      </header>

      <main id="top">
        {/* Screen 1: Hero triptych */}
        <section className="hero hero--triptych" data-enter aria-labelledby="hero-h">
          <div className="wrap">
            <div className="hero-text grid hero__grid">
              <div className="span-3">
                <h1 id="hero-h">Hackathon hợp tác cho đội 2 người</h1>
                <p className="hero__lead">
                  Hai nhánh Frontend và Backend trao đổi dữ kiện chéo trong 10 phút, sai trừ 30 giây, cùng hạ Boss 100 HP.
                </p>
              </div>

              <div
                className="ly-collage span-6 start-4"
                role="img"
                aria-label="Ba màn hình tác chiến của Operation Firewall: danh sách ải FE-1 và BE-1, hộp dữ kiện giữ cho đồng đội và màn hình Boss Gatekeeper Phantom"
              >
                <div className="ly-collage__set is-on">
                  <div
                    className="ly-piece pc-corner-fx"
                    style={{ left: '40%', top: '38%', width: '56%', height: '58%' }}
                    data-fx="fluted-glass"
                    data-fx-seed="11"
                    data-fx-params='{"speed":0}'
                  >
                    <span className="pc-corner-fx__spacer" aria-hidden="true" />
                    <div className="pc-corner-fx__meta">
                      <b>Operation Firewall</b>
                      <span>10:00 · 2P · 100 HP</span>
                    </div>
                  </div>
                  <div className="ly-piece pc-frame" style={{ left: '4%', top: '6%', width: '50%' }}>
                    <div className="pc-head">
                      <h4>Phòng HM-A1B2</h4>
                      <span className="pc-tag">4 lớp khóa</span>
                    </div>
                    <div className="pc-row">
                      <b>Lớp 1 · FE</b>
                      <span>-25 HP</span>
                      <small>Backend giữ manh mối</small>
                    </div>
                    <div className="pc-row">
                      <b>Lớp 2 · BE</b>
                      <span>-25 HP</span>
                      <small>Frontend giữ manh mối</small>
                    </div>
                    <div className="pc-row">
                      <b>Lớp 3-4 · Boss</b>
                      <span>0 HP</span>
                      <small>Mở tuần tự, không nhảy cóc</small>
                    </div>
                  </div>
                  <div className="ly-piece pc-intel" style={{ left: '56%', top: '8%', width: '40%' }}>
                    <span className="lbl">Dữ kiện giữ hộ</span>
                    <code>allowed_origins</code>
                  </div>
                </div>

                <div className="ly-collage__set" aria-hidden="true">
                  <div className="ly-piece pc-boss" style={{ left: '6%', top: '8%', width: '58%' }}>
                    <strong>Gatekeeper Phantom</strong>
                    <div className="pc-hp">
                      <span>Trạng thái BOSS-FINAL</span>
                      <span>100 / 100 HP</span>
                    </div>
                    <div className="pc-shards">
                      <div className="pc-shard">
                        <span>Mảnh Frontend</span>
                        <b>CYBER404</b>
                      </div>
                      <div className="pc-shard">
                        <span>Mảnh Backend</span>
                        <b>LOCK84</b>
                      </div>
                    </div>
                  </div>
                  <div
                    className="ly-piece pc-timer"
                    style={{ left: '40%', top: '54%', width: '56%', height: '42%' }}
                  >
                    <div className="pc-timer__num">09:30</div>
                    <div className="pc-timer__bar">
                      <i />
                    </div>
                    <div className="pc-timer__meta">
                      <span>Đồng bộ ends_at từ server</span>
                      <span>Phạt -30s</span>
                    </div>
                  </div>
                </div>

                <div className="ly-collage__set" aria-hidden="true">
                  <div className="ly-piece pc-frame" style={{ left: '5%', top: '10%', width: '56%' }}>
                    <div className="pc-head">
                      <h4>Bảng xếp hạng</h4>
                      <span className="pc-tag">Top 20</span>
                    </div>
                    <div className="pc-row">
                      <b>#1 · Cyber Falcons</b>
                      <span>07:42</span>
                      <small>0 lần trả lời sai · HM-V001</small>
                    </div>
                    <div className="pc-row">
                      <b>#2 · Null Pointers</b>
                      <span>06:15</span>
                      <small>1 lần trả lời sai · HM-V002</small>
                    </div>
                  </div>
                  <div
                    className="ly-piece pc-corner-fx"
                    style={{ left: '44%', top: '52%', width: '52%', height: '44%' }}
                  >
                    <b>Mở khóa liên hoàn</b>
                    <span>FE-1 + BE-1 → BOSS-FINAL</span>
                  </div>
                </div>
              </div>

              <div className="span-3 start-10 hero__cta">
                {user ? (
                  <Link className="btn btn--primary" to="/dashboard">
                    Vào Dashboard
                    <ArrowIcon />
                  </Link>
                ) : (
                  <a className="btn btn--primary" href="#lobby">
                    Mở phòng thi đấu
                    <ArrowIcon />
                  </a>
                )}
              </div>
            </div>
          </div>
        </section>

        {/* Screen 2: app-frame */}
        <section className="section" id="arena" style={{ '--h': 1 }} aria-labelledby="arena-h">
          <div className="wrap">
            <div className="grid grid--top">
              <div className="span-5">
                <h2 id="arena-h">Đấu trường Operation Firewall theo từng nhánh</h2>
              </div>
              <div className="span-6 start-7 stack-4">
                <p>
                  Mỗi thành viên chỉ thấy câu hỏi của nhánh mình và hộp dữ kiện giữ hộ đồng đội. Máy chủ lọc sẵn danh sách ải đang mở, giấu hoàn toàn đáp án gốc bằng thuộc tính ẩn trên model.
                </p>
                <p>
                  <a className="link" href="#mechanics">
                    Xem cơ chế bất đối xứng
                  </a>
                </p>
              </div>
            </div>

            <div
              className="ui app fill"
              role="img"
              aria-label="Cửa sổ phòng thi đấu Operation Firewall gồm danh sách ải theo nhánh và đoạn mã xác thực Bearer Token"
              data-ui-pause-host
            >
              <div className="app__pane app__pane--list">
                <div
                  className="ui ui-panel ui-win"
                  data-ui="window"
                  data-open="Đang mở"
                  data-work="Đang xử lý"
                  data-done="Đã giải"
                >
                  <div className="ui-win__bar">
                    <span className="ui-dots" aria-hidden="true">
                      <i />
                      <i />
                      <i />
                    </span>
                    <span className="ui-win__crumb">
                      HackMate <i>/</i> <b>HM-A1B2</b>
                    </span>
                    <span className="ui-spacer" />
                    <span className="ui-win__search" aria-hidden="true">
                      <svg className="ui-icon" viewBox="0 0 16 16">
                        <circle cx="7" cy="7" r="4.5" />
                        <path d="m10.5 10.5 3 3" />
                      </svg>
                      <span className="ui-win__ph">Tìm ải</span>
                      <span className="ui-kbd">/</span>
                    </span>
                  </div>
                  <div className="ui-win__body">
                    <nav className="ui-win__side" aria-hidden="true">
                      <span className="ui-win__nav is-on">
                        <svg className="ui-icon" viewBox="0 0 16 16">
                          <path d="M2.5 9h3l1 1.5h3l1-1.5h3" />
                          <path d="M2.5 9 4 3.5h8L13.5 9v3.5h-11z" />
                        </svg>
                        Đang mở<em>2</em>
                      </span>
                      <span className="ui-win__nav">
                        <svg className="ui-icon" viewBox="0 0 16 16">
                          <circle cx="8" cy="6" r="2.5" />
                          <path d="M3.5 13.5c.6-2.3 2.4-3.5 4.5-3.5s3.9 1.2 4.5 3.5" />
                        </svg>
                        Nhánh FE<em>1</em>
                      </span>
                      <span className="ui-win__nav">
                        <svg className="ui-icon" viewBox="0 0 16 16">
                          <circle cx="8" cy="8" r="5.5" />
                          <path d="M8 5v3l2 1.5" />
                        </svg>
                        Nhánh BE<em>1</em>
                      </span>
                      <span className="ui-win__nav">
                        <svg className="ui-icon" viewBox="0 0 16 16">
                          <path d="m3.5 8.4 2.8 2.8 6.2-6.4" />
                        </svg>
                        Đã giải<em>3</em>
                      </span>
                      <span className="ui-win__label">Phiên</span>
                      <span className="ui-win__nav">
                        <span className="ui-win__hash">#</span>FE-1
                      </span>
                      <span className="ui-win__nav">
                        <span className="ui-win__hash">#</span>BE-1
                      </span>
                    </nav>
                    <div className="ui-win__main">
                      <div className="ui-win__cols" aria-hidden="true">
                        <span>Nhánh</span>
                        <span>Hạng mục</span>
                        <span>Trạng thái</span>
                        <span>Nhịp</span>
                      </div>
                      <ul className="ui-win__rows">
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="1">
                            FE
                          </span>
                          <span className="ui-win__who">FE-1 · CORS</span>
                          <span className="ui-win__sub">allowed_origins</span>
                          <span className="ui-win__st" data-st>
                            Đang mở
                          </span>
                          <span className="ui-win__age">09:42</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="3">
                            BE
                          </span>
                          <span className="ui-win__who">BE-1 · Auth</span>
                          <span className="ui-win__sub">client.js token</span>
                          <span className="ui-win__st" data-st>
                            Đang mở
                          </span>
                          <span className="ui-win__age">09:18</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="4">
                            BS
                          </span>
                          <span className="ui-win__who">BOSS-FINAL</span>
                          <span className="ui-win__sub">Phantom 100 HP</span>
                          <span className="ui-win__st is-you" data-st>
                            Chờ 2 ải
                          </span>
                          <span className="ui-win__age">100 HP</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="2">
                            FE
                          </span>
                          <span className="ui-win__who">held_intel FE</span>
                          <span className="ui-win__sub">Mảnh CYBER404</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">2s</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="5">
                            BE
                          </span>
                          <span className="ui-win__who">held_intel BE</span>
                          <span className="ui-win__sub">Mảnh LOCK84</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">2s</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="3">
                            DB
                          </span>
                          <span className="ui-win__who">HM-V001</span>
                          <span className="ui-win__sub">Cyber Falcons</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">07:42</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="1">
                            DB
                          </span>
                          <span className="ui-win__who">HM-V002</span>
                          <span className="ui-win__sub">Null Pointers</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">06:15</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="4">
                            TM
                          </span>
                          <span className="ui-win__who">Server Timer</span>
                          <span className="ui-win__sub">Trừ 30s ends_at</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">-30s</span>
                        </li>
                        <li className="ui-win__row" data-row>
                          <span className="ui-avatar" data-tone="2">
                            TX
                          </span>
                          <span className="ui-win__who">lockForUpdate</span>
                          <span className="ui-win__sub">Khóa 2 thành viên</span>
                          <span className="ui-win__st is-done" data-st>
                            Đã giải
                          </span>
                          <span className="ui-win__age">InnoDB</span>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>

              <div className="app__pane app__pane--open" data-ui-loop>
                <div className="ui ui-panel ui-diff" data-ui="diff-review">
                  <div className="ui-diff__head">
                    <svg className="ui-icon ui-diff__fold" viewBox="0 0 16 16" aria-hidden="true">
                      <path d="m4.5 6.25 3.5 3.5 3.5-3.5" />
                    </svg>
                    <span className="ui-diff__tool" aria-hidden="true">
                      <img src="/assets/icons/javascript.svg" alt="" width={16} height={16} loading="lazy" decoding="async" />
                    </span>
                    <span className="ui-diff__repo">hackmate/client</span>
                    <i className="ui-diff__slash" aria-hidden="true">
                      /
                    </i>
                    <span className="ui-diff__path">
                      <span className="ui-diff__dir">src/api/</span>
                      <b>client.js</b>
                    </span>
                    <span className="ui-spacer" />
                    <span className="ui-diff__stat">
                      <b className="is-add">
                        <span className="ui-diff__was">+5</span>
                        <span className="ui-diff__now">+6</span>
                      </b>
                      <b className="is-del">
                        <span className="ui-diff__was">&minus;2</span>
                        <span className="ui-diff__now">&minus;3</span>
                      </b>
                      <span className="ui-diff__bar" aria-hidden="true">
                        <i className="is-add" />
                        <i className="is-add" />
                        <i className="is-add" />
                        <i className="is-del" />
                        <i className="is-del" />
                      </span>
                    </span>
                  </div>
                  <div className="ui-diff__hunk">
                    <span>@@ -11,14 +11,17 @@</span>{' '}
                    <em className="ui-diff__sig">api.interceptors.request.use(config)</em>
                  </div>
                  <div className="ui-diff__lines">
                    <div className="ui-diff__ln">
                      <i>11</i>
                      <i>11</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> token = localStorage.<span className="f">getItem</span>(
                        <span className="s">&apos;token&apos;</span>);
                      </span>
                    </div>
                    <div className="ui-diff__ln is-del">
                      <i>12</i>
                      <i>-</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">if</span> (token) config.headers[<mark className="ui-diff__w"><span className="s">&apos;X-Auth&apos;</span></mark>] = token;
                      </span>
                    </div>
                    <div className="ui-diff__ln is-add">
                      <i>+</i>
                      <i>12</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">if</span> (token) config.headers.<mark className="ui-diff__w">Authorization</mark> ={' '}
                        <span className="s">{'`Bearer ${token}`'}</span>;
                      </span>
                    </div>
                    <div className="ui-diff__ln is-target" data-diff-target>
                      <i>13</i>
                      <i>13</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> pollMs = <mark className="ui-diff__w"><span className="n">5000</span></mark>;
                      </span>
                    </div>
                    <div className="ui-diff__sug" data-diff-sug>
                      <div className="ui-diff__ln is-add">
                        <i>+</i>
                        <i>13</i>
                        <span className="ui-diff__code" data-i="0">
                          <span className="k">const</span> pollMs = <mark className="ui-diff__w"><span className="n">2000</span></mark>;
                        </span>
                      </div>
                    </div>
                    <div className="ui-diff__thread">
                      <div className="ui-diff__by">
                        <span className="ui-avatar" data-tone="4">
                          BE
                        </span>
                        <span className="ui-diff__name">Minh Tran</span>
                        <span className="ui-diff__time">vừa xong</span>
                        <span className="ui-spacer" />
                        <span className="ui-diff__act" data-diff-act>
                          <button
                            className="ui-btn ui-btn--sm ui-diff__apply"
                            type="button"
                            tabIndex={-1}
                            data-diff-apply
                          >
                            <span className="ui-diff__lbl">Áp dụng sửa đổi</span>
                            <i className="ui-diff__spin" aria-hidden="true" />
                          </button>
                          <span className="ui-chip ui-diff__done">
                            <svg viewBox="0 0 16 16" aria-hidden="true">
                              <path
                                d="m4 8.4 2.6 2.6L12 5.4"
                                fill="none"
                                stroke="currentColor"
                                strokeWidth="1.8"
                                strokeLinecap="round"
                                strokeLinejoin="round"
                              />
                            </svg>
                            Đã cập nhật
                          </span>
                        </span>
                      </div>
                      <div className="ui-diff__msg">
                        Đổi nhịp đồng bộ sang <code>2000</code> ms để khớp phạt -30s trên cả 2 tab.
                      </div>
                    </div>
                    <div className="ui-diff__ln">
                      <i>14</i>
                      <i>14</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">export async function</span> <span className="f">submitChallenge</span>(code, id, answer) {'{'}
                      </span>
                    </div>
                    <div className="ui-diff__ln is-del">
                      <i>15</i>
                      <i>-</i>
                      <span className="ui-diff__code" data-i="1">
                        <span className="ui-diff__ind">  </span>
                        <span className="k">return</span> api.<span className="f">get</span>(<span className="s">{'`/rooms/${code}/state`'}</span>);
                      </span>
                    </div>
                    <div className="ui-diff__ln is-add">
                      <i>+</i>
                      <i>15</i>
                      <span className="ui-diff__code" data-i="1">
                        <span className="ui-diff__ind">  </span>
                        <span className="k">return</span> api.<span className="f">post</span>(
                        <span className="s">{'`/rooms/${code}/challenges/${id}`'}</span>);
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>16</i>
                      <i>16</i>
                      <span className="ui-diff__code" data-i="0">
                        {'}'}
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>17</i>
                      <i>17</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> penaltySeconds = <span className="n">30</span>;
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>18</i>
                      <i>18</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> timeLimitSeconds = <span className="n">600</span>;
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>19</i>
                      <i>19</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> bossMaxHp = <span className="n">100</span>;
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>20</i>
                      <i>20</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">const</span> killCommand = <span className="s">{'`KILL-${feShard}-${beShard}`'}</span>;
                      </span>
                    </div>
                    <div className="ui-diff__ln">
                      <i>21</i>
                      <i>21</i>
                      <span className="ui-diff__code" data-i="0">
                        <span className="k">export default</span> api;
                      </span>
                    </div>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* Screen 3-4: interactive mechanics 2x2 */}
        <MechanicsInteractive />

        {/* Screen 5: Dealt moment (word-highlight) */}
        <section
          className="section statement bg-band"
          id="flow"
          style={{ '--h': 1 }}
          data-moment="word-highlight"
          aria-labelledby="flow-h"
        >
          <div className="wrap">
            <h2 id="flow-h" className="t-label muted">
              Nhịp thi đấu Operation Firewall
            </h2>
            <p className="mo-wh__text">
              Một đội chỉ hạ được Gatekeeper Phantom khi Frontend và Backend trao đổi dữ kiện chéo, phá tuần tự 4 lớp khóa từ 100 HP về 0 HP trong bộ đề ngẫu nhiên không lặp lại.
            </p>
          </div>
        </section>

        {/* Screen 6: Architecture split + diagram */}
        <section
          className="section ground-surface"
          id="architecture"
          style={{ '--h': 1 }}
          aria-labelledby="architecture-h"
        >
          <div className="wrap grid grid--top">
            <div className="span-5 stack-5">
              <h2 id="architecture-h">Kiến trúc 3 tầng giữ đồng hồ chuẩn xác</h2>
              <p>
                Giao diện React 19 thăm dò trạng thái mỗi 1.5 giây qua Axios kèm Bearer Token. Backend Laravel 13 xử lý trong transaction có khóa dòng InnoDB trên MySQL 8.4.
              </p>
              <ul className="rows rows--spec">
                <li>
                  <span className="rows__name">API Backend</span>
                  <span className="rows__value">12 endpoints · 3 Controllers</span>
                </li>
                <li>
                  <span className="rows__name">Cơ sở dữ liệu</span>
                  <span className="rows__value">6 bảng MySQL 8.4</span>
                </li>
                <li>
                  <span className="rows__name">Giới hạn thời gian</span>
                  <span className="rows__value">600s · phạt -30s</span>
                </li>
                <li>
                  <span className="rows__name">Xác thực SPA</span>
                  <span className="rows__value">Sanctum Bearer Token</span>
                </li>
              </ul>
              <p>
                <a className="link" href="#faq">
                  Xem hỏi đáp luật chơi
                </a>
              </p>
            </div>

            <div className="frame frame--diag span-6 start-7" data-visual>
              <div className="dg" data-diagram={ARCHITECTURE_DIAGRAM} />
            </div>
          </div>
        </section>

        {/* Screen 7: Lobby (Create Room & Join Room) */}
        <section className="section" id="lobby" style={{ '--h': 1 }} aria-labelledby="lobby-h">
          <div className="wrap grid grid--top">
            <div className="span-5 stack-4 lobby-col">
              <h2 id="lobby-h">Tạo phòng mới hoặc nhập mã mời</h2>
              <p>Chủ phòng giữ nhánh Frontend; đồng đội nhập mã mời nhận nhánh Backend.</p>

              <div className="lobby-forms">
                <form
                  className="lobby-form"
                  onSubmit={handleCreateRoom}
                  noValidate
                >
                  <div className="field field--full">
                    <label htmlFor="team-name">Tạo phòng nhánh Frontend (tên đội ≥ 2 ký tự)</label>
                    <div className="lobby-row">
                      <input
                        ref={teamInputRef}
                        id="team-name"
                        name="team_name"
                        type="text"
                        autoComplete="name"
                        maxLength={120}
                        value={teamName}
                        onChange={(e) => setTeamName(e.target.value)}
                        placeholder="Cyber Falcons"
                        aria-invalid={Boolean(createError)}
                        aria-describedby="team-name-err"
                      />
                      <button type="submit" disabled={creating} className="btn btn--primary">
                        {creating ? 'Đang tạo...' : 'Tạo phòng'}
                      </button>
                    </div>
                    <p className="field__error" id="team-name-err" hidden={!createError}>
                      {createError}
                    </p>
                  </div>
                  <p className="form__status" role="status">
                    {createStatus}
                  </p>
                </form>

                <form
                  className="lobby-form"
                  onSubmit={handleJoinRoom}
                  noValidate
                >
                  <div className="field field--full">
                    <label htmlFor="join-code">Tham gia nhánh Backend (mã mời HM-A1B2)</label>
                    <div className="lobby-row">
                      <input
                        ref={joinInputRef}
                        id="join-code"
                        name="join_code"
                        type="text"
                        autoComplete="off"
                        maxLength={10}
                        value={joinCode}
                        onChange={(e) => setJoinCode(e.target.value.toUpperCase())}
                        placeholder="HM-A1B2"
                        aria-invalid={Boolean(joinError)}
                        aria-describedby="join-code-err"
                      />
                      <button type="submit" disabled={joining} className="btn btn--secondary">
                        {joining ? 'Đang vào...' : 'Vào phòng'}
                      </button>
                    </div>
                    <p className="field__error" id="join-code-err" hidden={!joinError}>
                      {joinError}
                    </p>
                  </div>
                  <p className="form__status" role="status">
                    {joinStatus}
                  </p>
                </form>
              </div>

              <div className="lobby-meta">
                <span>{user ? `Phiên hiện tại: ${user.name}` : 'Chưa đăng nhập phiên làm việc'}</span>
                {!user && (
                  <div className="lobby-links">
                    <Link className="link" to="/login">
                      Đăng nhập
                    </Link>
                    <Link className="link" to="/register">
                      Đăng ký
                    </Link>
                  </div>
                )}
              </div>
            </div>

            <div
              className="bg-stage lobby-visual span-6 start-7"
              role="img"
              aria-label="Mô phỏng ghép đội 2 người trong sảnh phòng HM-A1B2 cho nhánh Frontend và Backend"
            >
              <div className="ui ui-panel lobby-card-mock">
                <div className="lobby-mock__head">
                  <span className="lobby-mock__code">HM-A1B2</span>
                  <span className="lobby-mock__pill">2/2 Đã sẵn sàng</span>
                </div>
                <div className="lobby-mock__slots">
                  <div className="lobby-mock__slot">
                    <span className="lobby-mock__ico">
                      <img src="/assets/icons/react.svg" alt="" width={18} height={18} loading="lazy" decoding="async" />
                    </span>
                    <div className="lobby-mock__info">
                      <b>Chủ phòng · Nhánh Frontend</b>
                      <span>Mở khóa ải FE-1 &amp; giữ mảnh Backend</span>
                    </div>
                    <span className="lobby-mock__tag">FE</span>
                  </div>
                  <div className="lobby-mock__slot">
                    <span className="lobby-mock__ico">
                      <img src="/assets/icons/laravel.svg" alt="" width={18} height={18} loading="lazy" decoding="async" />
                    </span>
                    <div className="lobby-mock__info">
                      <b>Đồng đội · Nhánh Backend</b>
                      <span>Mở khóa ải BE-1 &amp; giữ mảnh Frontend</span>
                    </div>
                    <span className="lobby-mock__tag">BE</span>
                  </div>
                  <div className="lobby-mock__foot">
                    <img src="/assets/icons/ui-shield.svg" alt="" width={16} height={16} loading="lazy" decoding="async" />
                    <span>lockForUpdate() chặn trùng nhánh khi ghép 2 người</span>
                  </div>
                </div>
              </div>
            </div>
          </div>
        </section>

        {/* Screen 8: Live Leaderboard */}
        <section className="section" id="leaderboard" style={{ '--h': 1 }} aria-labelledby="leaderboard-h">
          <div className="wrap">
            <div className="section-head">
              <h2 id="leaderboard-h">Bảng xếp hạng Operation Firewall</h2>
              <p>Xếp theo thời gian còn lại cao nhất và ít lần trả lời sai nhất.</p>
              <div className="btn-row">
                <button
                  type="button"
                  onClick={fetchLeaderboard}
                  disabled={lbLoading}
                  className="btn btn--secondary"
                >
                  {lbLoading ? 'Đang tải...' : 'Tải lại bảng xếp hạng'}
                </button>
              </div>
            </div>

            {lbLoading && leaderboard.length === 0 ? (
              <div className="grid grid--top lb-split">
                <div className="span-5 stack-4">
                  <p>Đang tải danh sách Top 20 đội hoàn thành chiến dịch từ máy chủ Laravel.</p>
                  <ul className="rows rows--spec lb-rules">
                    <li>
                      <span className="rows__name">Tiêu chí 1</span>
                      <span className="rows__value">Còn lại cao nhất</span>
                    </li>
                    <li>
                      <span className="rows__name">Tiêu chí 2</span>
                      <span className="rows__value">Ít lần sai nhất</span>
                    </li>
                    <li>
                      <span className="rows__name">Phạm vi</span>
                      <span className="rows__value">Top 20 đội victory</span>
                    </li>
                  </ul>
                </div>
                <div
                  className="bg-stage lb-preview-panel span-6 start-7"
                  role="img"
                  aria-label="Khung hiển thị bảng xếp hạng Top 20 đội hoàn thành Operation Firewall"
                >
                  <div className="ui ui-panel lb-mock">
                    <div className="lb-mock__row">
                      <span className="lb-rank lb-rank--top">#1</span>
                      <span className="lb-mock__name">Cyber Falcons</span>
                      <span className="lb-mono">07:42</span>
                    </div>
                    <div className="lb-mock__row">
                      <span className="lb-rank">#2</span>
                      <span className="lb-mock__name">Null Pointers</span>
                      <span className="lb-mono">06:15</span>
                    </div>
                  </div>
                </div>
              </div>
            ) : lbError || leaderboard.length === 0 ? (
              <div className="grid grid--top lb-split">
                <div className="span-5 stack-4">
                  <p>
                    {lbError || 'Chưa có đội nào hoàn thành chiến dịch Operation Firewall.'}
                  </p>
                  <ul className="rows rows--spec lb-rules">
                    <li>
                      <span className="rows__name">Điều kiện ghi danh</span>
                      <span className="rows__value">Hạ Phantom về 0 HP</span>
                    </li>
                    <li>
                      <span className="rows__name">Tiêu chí 1</span>
                      <span className="rows__value">Còn lại cao nhất</span>
                    </li>
                    <li>
                      <span className="rows__name">Tiêu chí 2</span>
                      <span className="rows__value">Ít lần sai nhất</span>
                    </li>
                    <li>
                      <span className="rows__name">Thời gian tối đa</span>
                      <span className="rows__value">10:00 (phạt -30s)</span>
                    </li>
                  </ul>
                </div>
                <div
                  className="bg-stage lb-preview-panel span-6 start-7"
                  role="img"
                  aria-label="Khung hiển thị mẫu thứ hạng Operation Firewall theo thời gian còn lại"
                >
                  <div className="ui ui-panel lb-mock">
                    <div className="lb-mock__head">
                      <span>Hạng</span>
                      <span>Đội thi đấu</span>
                      <span>Còn lại</span>
                    </div>
                    <div className="lb-mock__row">
                      <span className="lb-rank lb-rank--top">#1</span>
                      <span className="lb-mock__name">Cyber Falcons</span>
                      <span className="lb-mono">07:42</span>
                    </div>
                    <div className="lb-mock__row">
                      <span className="lb-rank">#2</span>
                      <span className="lb-mock__name">Null Pointers</span>
                      <span className="lb-mono">06:15</span>
                    </div>
                    <div className="lb-mock__row">
                      <span className="lb-rank">#3</span>
                      <span className="lb-mock__name">Byte Guards</span>
                      <span className="lb-mono">05:08</span>
                    </div>
                  </div>
                </div>
              </div>
            ) : (
              <div className="lb-panel">
                <div className="lb-table-wrap">
                  <table className="lb-table">
                    <thead>
                      <tr>
                        <th>Hạng</th>
                        <th>Đội / Mã phòng</th>
                        <th>Thành viên (FE / BE)</th>
                        <th>Còn lại</th>
                        <th>Số lần sai</th>
                      </tr>
                    </thead>
                    <tbody>
                      {leaderboard.map((row) => (
                        <tr key={row.id}>
                          <td>
                            <span className={`lb-rank ${row.rank === 1 ? 'lb-rank--top' : ''}`}>
                              #{row.rank}
                            </span>
                          </td>
                          <td>
                            <div className="lb-team">{row.team_name}</div>
                            <div className="lb-code">
                              <span>{row.join_code}</span>
                              {row.scenario_code ? <span> · {row.scenario_code}</span> : null}
                            </div>
                          </td>
                          <td>
                            <div className="lb-members">
                              {(row.members || []).map((member) => {
                                const isFe = member.branch_code === 'frontend'
                                const memberName = member.name || member.user?.name || 'Thành viên'
                                return (
                                  <span
                                    key={member.id}
                                    className={`lb-branch ${isFe ? 'lb-branch--fe' : 'lb-branch--be'}`}
                                  >
                                    <b>{isFe ? 'FE' : 'BE'}</b>
                                    <span>{memberName}</span>
                                  </span>
                                )
                              })}
                            </div>
                          </td>
                          <td>
                            <span className="lb-mono">{formatDuration(row.remaining_seconds)}</span>
                          </td>
                          <td>
                            <span className="lb-mono">{row.wrong_attempts}</span>
                          </td>
                        </tr>
                      ))}
                    </tbody>
                  </table>
                </div>
              </div>
            )}
          </div>
        </section>

        {/* Screen 9: FAQ */}
        <section className="section bg-dusk" id="faq" style={{ '--h': 1 }} aria-labelledby="faq-h">
          <div className="wrap grid grid--top">
            <div className="span-5 stack-4">
              <h2 id="faq-h">Hỏi đáp luật chơi và phòng thi đấu</h2>
              <p>Quy tắc áp dụng cho mọi trận Operation Firewall.</p>
              <p>
                <a className="link" href="#lobby">
                  Vào sảnh ghép phòng
                </a>
              </p>
            </div>

            <div className="faq span-6 start-7">
              <div className="faq__item">
                <h3>Cách 2 người vào phòng thi đấu</h3>
                <p>Chủ phòng nhận nhánh Frontend; đồng đội nhập mã nhận nhánh Backend.</p>
              </div>
              <div className="faq__item">
                <h3>Cơ chế held_intel Operation Firewall</h3>
                <p>Manh mối Frontend nằm ở hộp held_intel bên Backend và ngược lại.</p>
              </div>
              <div className="faq__item">
                <h3>Mức phạt -30s khi sai đáp án</h3>
                <p>Mỗi lần nộp sai trừ 30 giây vào ends_at chung trên máy chủ.</p>
              </div>
              <div className="faq__item">
                <h3>Điều kiện mở 4 lớp Gatekeeper Phantom</h3>
                <p>Lớp 1 (FE) → Lớp 2 (BE) → Lớp 3 (FE) → Lớp 4 (Boss Dual-Key) mở tuần tự, mỗi lớp rút 25 HP từ 100 về 0 HP. Mỗi trận nhận ngẫu nhiên 1 trong 6 bộ đề thực tế.</p>
              </div>
            </div>
          </div>
        </section>
      </main>

      <footer className="footer closing footer--dark ground-inverse" id="contact" aria-labelledby="close-h">
        <div className="wrap">
          <div className="closing__cta close--word">
            <div className="section-head--split">
              <div>
                <h2 id="close-h">Mở phòng cho đội 2 người</h2>
                <p className="t-lead">10 phút giải mã liên hoàn. Đồng bộ từ máy chủ mỗi 1.5 giây.</p>
              </div>
              <a className="btn btn--primary" href="#lobby">
                Mở phòng thi đấu
                <ArrowIcon />
              </a>
            </div>
            <p className="close__word" aria-hidden="true">
              HackMate Arena
            </p>
          </div>

          <div className="closing__links">
            <div className="grid">
              <div className="span-4 stack-4">
                <a className="nav__logo" href="#top">
                  <span className="mark" data-mark="arc" aria-hidden="true" />
                  HackMate Arena
                </a>
                <p className="footer__lede">Đấu trường hackathon hợp tác theo nhánh Frontend và Backend.</p>
              </div>
              <div className="span-2 footer__col">
                <h3>Đấu trường</h3>
                <ul>
                  <li>
                    <a href="#arena">Màn hình thi đấu</a>
                  </li>
                  <li>
                    <a href="#flow">Nhịp 10 phút</a>
                  </li>
                </ul>
              </div>
              <div className="span-2 footer__col">
                <h3>Cơ chế</h3>
                <ul>
                  <li>
                    <a href="#mechanics">Dữ kiện chéo</a>
                  </li>
                  <li>
                    <a href="#lobby">Ghép phòng 2/2</a>
                  </li>
                </ul>
              </div>
              <div className="span-2 footer__col">
                <h3>Kiến trúc</h3>
                <ul>
                  <li>
                    <a href="#architecture">Sơ đồ 3 tầng</a>
                  </li>
                  <li>
                    <a href="#leaderboard">Bảng xếp hạng</a>
                  </li>
                </ul>
              </div>
              <div className="span-2 footer__col">
                <h3>Hỏi đáp</h3>
                <ul>
                  <li>
                    <a href="#faq">Luật chơi</a>
                  </li>
                  <li>
                    <Link to="/login">Đăng nhập</Link>
                  </li>
                </ul>
              </div>
            </div>

            <div className="footer__legal">
              <span>
                &copy; 2026 HackMate Arena &nbsp; Operation Firewall v1.1 &nbsp; Product names and logos are trademarks of their owners
              </span>
              <div className="socials" />
            </div>
          </div>
        </div>
      </footer>
    </>
  )
}
