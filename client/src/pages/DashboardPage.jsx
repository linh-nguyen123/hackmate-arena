import { Layers, Plus, RefreshCw, Shield, Trophy, Users } from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { createRoom, getApiErrorMessage, getLeaderboard, joinRoom } from '../api/client'
import { ArrowIcon } from '../components/AuthLayout'
import { useAuth } from '../context/AuthContext'
import './DashboardPage.css'

function formatDuration(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

const LAYERS_PREVIEW = [
  {
    step: 'Lớp 1',
    owner: 'Frontend giải · Backend giữ manh mối',
    hp: '100 → 75 HP',
    branch: 'fe',
  },
  {
    step: 'Lớp 2',
    owner: 'Backend giải · Frontend giữ manh mối',
    hp: '75 → 50 HP',
    branch: 'be',
  },
  {
    step: 'Lớp 3',
    owner: 'Frontend giải · Backend giữ manh mối',
    hp: '50 → 25 HP',
    branch: 'fe',
  },
  {
    step: 'Lớp 4 (Boss)',
    owner: 'Ghép 2 mảnh khóa FE + BE hạ Phantom',
    hp: '25 → 0 HP',
    branch: 'boss',
  },
]

export default function DashboardPage() {
  const { user } = useAuth()
  const navigate = useNavigate()

  const [teamName, setTeamName] = useState('')
  const [createError, setCreateError] = useState('')
  const [creating, setCreating] = useState(false)

  const [joinCode, setJoinCode] = useState('')
  const [joinError, setJoinError] = useState('')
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

  const handleCreateRoom = async (e) => {
    e.preventDefault()
    setCreateError('')
    const trimmed = teamName.trim()
    if (trimmed.length < 2) {
      setCreateError('Tên đội cần có ít nhất 2 ký tự.')
      teamInputRef.current?.focus()
      return
    }

    setCreating(true)
    try {
      const data = await createRoom(trimmed)
      if (data?.room?.join_code) {
        navigate(`/rooms/${data.room.join_code}`)
      } else {
        setCreateError('Phản hồi từ máy chủ không hợp lệ. Vui lòng thử lại.')
      }
    } catch (err) {
      setCreateError(getApiErrorMessage(err, 'Không thể tạo phòng thi đấu.'))
    } finally {
      setCreating(false)
    }
  }

  const handleJoinRoom = async (e) => {
    e.preventDefault()
    setJoinError('')
    const normalized = joinCode.trim().toUpperCase()
    if (!normalized) {
      setJoinError('Vui lòng nhập mã mời phòng (ví dụ: HM-A1B2).')
      joinInputRef.current?.focus()
      return
    }

    setJoining(true)
    try {
      const data = await joinRoom(normalized)
      if (data?.room?.join_code) {
        navigate(`/rooms/${data.room.join_code}`)
      } else {
        setJoinError('Phản hồi từ máy chủ không hợp lệ. Vui lòng thử lại.')
      }
    } catch (err) {
      setJoinError(getApiErrorMessage(err, 'Không thể tham gia phòng với mã này.'))
    } finally {
      setJoining(false)
    }
  }

  return (
    <div className="wrap dash-wrap">
      {/* Header HUD */}
      <section className="hm-panel dash-hero">
        <div className="dash-hero__left">
          <p className="t-label muted">War Room Dashboard</p>
          <h1 className="dash-hero__title">Xin chào, {user?.name || 'Chiến binh'}</h1>
          <p className="dash-hero__lead">
            Mở phòng mới (nhận nhánh <strong>Frontend</strong>) hoặc nhập mã mời đồng đội (nhận nhánh{' '}
            <strong>Backend</strong>). Mỗi trận hệ thống phát ngẫu nhiên 1 trong 6 bộ đề thực tế, không lặp đội liền trước.
          </p>
        </div>

        <div className="dash-hero__stats">
          <div className="dash-stat">
            <span className="dash-stat__lbl">Kho kịch bản</span>
            <span className="dash-stat__val">6 bộ đề</span>
          </div>
          <div className="dash-stat">
            <span className="dash-stat__lbl">Cơ chế Boss</span>
            <span className="dash-stat__val">4 lớp · -25 HP</span>
          </div>
          <div className="dash-stat">
            <span className="dash-stat__lbl">Đồng hồ chung</span>
            <span className="dash-stat__val">10:00 · -30s</span>
          </div>
        </div>
      </section>

      {/* Create / Join + 4-Layer Briefing */}
      <div className="grid grid--top dash-grid">
        <div className="span-6 dash-forms-col">
          {/* Card Tạo phòng */}
          <section className="hm-panel dash-card">
            <div className="dash-card__head">
              <span className="dash-card__ico dash-card__ico--fe">
                <Plus className="hm-icon" />
              </span>
              <div>
                <h2>Tạo phòng thi đấu mới</h2>
                <p>Chủ phòng giữ nhánh Frontend và nhận mã mời HM-XXXX cho đồng đội.</p>
              </div>
            </div>

            <form className="dash-form" onSubmit={handleCreateRoom} noValidate>
              <div className="field field--full">
                <label htmlFor="dash-team-name">Tên đội thi đấu (tối thiểu 2 ký tự)</label>
                <div className="dash-row">
                  <input
                    ref={teamInputRef}
                    id="dash-team-name"
                    type="text"
                    maxLength={120}
                    value={teamName}
                    onChange={(e) => setTeamName(e.target.value)}
                    placeholder="Cyber Falcons"
                    aria-invalid={Boolean(createError)}
                  />
                  <button type="submit" disabled={creating} className="btn btn--primary">
                    <span>{creating ? 'Đang tạo...' : 'Tạo phòng'}</span>
                    <ArrowIcon />
                  </button>
                </div>
                {createError && <p className="field__error">{createError}</p>}
              </div>
            </form>
          </section>

          {/* Card Tham gia phòng */}
          <section className="hm-panel dash-card">
            <div className="dash-card__head">
              <span className="dash-card__ico dash-card__ico--be">
                <Users className="hm-icon" />
              </span>
              <div>
                <h2>Tham gia phòng bằng mã mời</h2>
                <p>Nhập mã phòng từ chủ phòng để tự động ghép vào nhánh Backend.</p>
              </div>
            </div>

            <form className="dash-form" onSubmit={handleJoinRoom} noValidate>
              <div className="field field--full">
                <label htmlFor="dash-join-code">Mã mời phòng (ví dụ: HM-A1B2)</label>
                <div className="dash-row">
                  <input
                    ref={joinInputRef}
                    id="dash-join-code"
                    type="text"
                    maxLength={10}
                    value={joinCode}
                    onChange={(e) => setJoinCode(e.target.value.toUpperCase())}
                    placeholder="HM-A1B2"
                    className="dash-code-input"
                    aria-invalid={Boolean(joinError)}
                  />
                  <button type="submit" disabled={joining} className="btn btn--secondary">
                    {joining ? 'Đang vào...' : 'Vào phòng'}
                  </button>
                </div>
                {joinError && <p className="field__error">{joinError}</p>}
              </div>
            </form>
          </section>
        </div>

        {/* Briefing 4 lớp khóa bất đối xứng */}
        <aside className="span-6 bg-stage dash-stage">
          <div className="hm-panel dash-briefing">
            <div className="dash-briefing__head">
              <div className="dash-briefing__title">
                <Layers className="hm-icon" />
                <span>Luồng 4 lớp khóa bất đối xứng</span>
              </div>
              <span className="dash-briefing__pill">Gatekeeper Phantom</span>
            </div>

            <div className="dash-layers">
              {LAYERS_PREVIEW.map((layer) => (
                <div key={layer.step} className="dash-layer-row">
                  <span className={`room-tag room-tag--${layer.branch}`}>{layer.step}</span>
                  <span className="dash-layer-row__desc">{layer.owner}</span>
                  <span className="dash-layer-row__hp">{layer.hp}</span>
                </div>
              ))}
            </div>

            <div className="dash-briefing__foot">
              <Shield className="hm-icon" />
              <span>
                Đáp án và đề bài nhánh bên kia được ẩn hoàn toàn trên máy chủ; hai bên buộc phải đọc dữ kiện chéo cho nhau.
              </span>
            </div>
          </div>
        </aside>
      </div>

      {/* Live Leaderboard */}
      <section className="hm-panel dash-lb">
        <div className="dash-lb__head">
          <div className="dash-lb__title">
            <Trophy className="hm-icon--lg" />
            <div>
              <h2>Bảng xếp hạng đội chiến thắng</h2>
              <p>Xếp hạng theo thời gian còn lại cao nhất và ít lần trả lời sai nhất.</p>
            </div>
          </div>

          <button
            type="button"
            onClick={fetchLeaderboard}
            disabled={lbLoading}
            className="btn btn--secondary btn--sm"
          >
            <RefreshCw className={`hm-icon--sm${lbLoading ? ' animate-spin' : ''}`} />
            <span>{lbLoading ? 'Đang tải...' : 'Làm mới BXH'}</span>
          </button>
        </div>

        {lbError ? (
          <div className="auth-alert" role="alert">
            <span className="auth-alert__mark" aria-hidden="true">!</span>
            <span>{lbError}</span>
          </div>
        ) : leaderboard.length === 0 ? (
          <div className="room-intel-empty">
            {lbLoading ? 'Đang tải dữ liệu bảng xếp hạng...' : 'Chưa có đội nào hoàn thành chiến dịch.'}
          </div>
        ) : (
          <div className="lb-table-wrap">
            <table className="lb-table">
              <thead>
                <tr>
                  <th>Hạng</th>
                  <th>Đội / Kịch bản</th>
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
                        <span className="lb-code__part">{row.join_code}</span>
                        {row.scenario_code ? (
                          <span className="lb-code__part">· {row.scenario_code}</span>
                        ) : null}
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
        )}
      </section>
    </div>
  )
}
