import {
  AlertTriangle,
  ArrowLeft,
  Check,
  CheckCircle2,
  Clock,
  Copy,
  Eye,
  Flame,
  HelpCircle,
  KeyRound,
  Lock,
  Play,
  ShieldAlert,
  Skull,
  Sparkles,
  Swords,
  Trophy,
  Unlock,
  Users,
  X,
} from 'lucide-react'
import { useCallback, useEffect, useRef, useState } from 'react'
import { Link, useParams } from 'react-router-dom'
import {
  getApiErrorMessage,
  getRoomState,
  sendRoomMessage,
  startRoom,
  submitChallenge,
  unlockChallengeHint,
} from '../api/client'
import BossDualKeyPanel from '../components/room/BossDualKeyPanel'
import CipherWorkbench from '../components/room/CipherWorkbench'
import LogInspector from '../components/room/LogInspector'
import MatrixTable from '../components/room/MatrixTable'
import TeamCommsPanel from '../components/room/TeamCommsPanel'
import { useAuth } from '../context/AuthContext'
import './RoomPage.css'

const BRANCH_META = {
  frontend: {
    label: 'Frontend',
    tagClass: 'room-tag--fe',
    cardClass: 'room-challenge--fe',
    buttonClass: 'btn btn--primary btn--sm',
  },
  backend: {
    label: 'Backend',
    tagClass: 'room-tag--be',
    cardClass: 'room-challenge--be',
    buttonClass: 'btn btn--primary btn--sm',
  },
  boss: {
    label: 'Boss Raid',
    tagClass: 'room-tag--boss',
    cardClass: 'room-challenge--boss',
    buttonClass: 'btn room-btn--boss btn--sm',
  },
}

function formatClock(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

function getBranchMeta(branchCode) {
  return BRANCH_META[branchCode] || BRANCH_META.frontend
}

function RuleIntelCard({ intel, showWorkbench = true }) {
  const data = intel?.data || {}
  const steps = Array.isArray(data.steps) ? data.steps : []
  const example = data.example || null

  return (
    <div className="room-tool-box">
      <div className="room-tool-box__head">
        <div className="room-tool-box__title">
          <KeyRound className="hm-icon" />
          <div>
            <h3>{intel?.title || data.title || 'Quy tắc giải mã cho đồng đội'}</h3>
            {data.source && <div className="room-tool-box__source">{data.source}</div>}
          </div>
        </div>
        {data.algorithm_name && (
          <span className="room-tag room-tag--fe">{data.algorithm_name}</span>
        )}
      </div>

      {(intel?.summary || data.summary) && (
        <p className="room-tool-box__desc">{intel?.summary || data.summary}</p>
      )}

      {steps.length > 0 && (
        <ol className="room-rule-steps">
          {steps.map((step, index) => (
            <li key={`${intel?.challenge_id}-step-${index}`}>{step}</li>
          ))}
        </ol>
      )}

      {example && (
        <div className="room-rule-example">
          <span className="room-rule-example__lbl">Ví dụ minh họa:</span>
          <code>{example.input}</code>
          <span aria-hidden="true">→</span>
          <code className="is-out">{example.output}</code>
        </div>
      )}

      {showWorkbench && (
        <CipherWorkbench
          compact
          title="Bàn thử nghiệm quy tắc (Nhập chuỗi đồng đội gửi để kiểm tra)"
        />
      )}
    </div>
  )
}

export default function RoomPage() {
  const { code } = useParams()
  const { user } = useAuth()

  const [roomState, setRoomState] = useState(null)
  const [loading, setLoading] = useState(true)
  const [fatalError, setFatalError] = useState(null)
  const [syncError, setSyncError] = useState('')
  const [displaySeconds, setDisplaySeconds] = useState(600)

  const [copied, setCopied] = useState(false)
  const [starting, setStarting] = useState(false)
  const [actionError, setActionError] = useState('')

  const [feedback, setFeedback] = useState(null)
  const [penaltyFlash, setPenaltyFlash] = useState(false)
  const [bossHitFlash, setBossHitFlash] = useState(false)

  const [answerInput, setAnswerInput] = useState('')
  const [multiFieldValues, setMultiFieldValues] = useState({})
  const [submitting, setSubmitting] = useState(false)
  const [submitError, setSubmitError] = useState('')
  const [confirmHint, setConfirmHint] = useState(false)
  const [unlockingHint, setUnlockingHint] = useState(false)
  const [inspectedLayerId, setInspectedLayerId] = useState(null)

  const prevWrongAttemptsRef = useRef(null)
  const prevHintCountRef = useRef(null)
  const prevBossHpRef = useRef(null)
  const prevUnlockedIdRef = useRef(null)
  const flashTimerRef = useRef(null)
  const bossFlashTimerRef = useRef(null)
  const zeroPollTriggeredRef = useRef(false)
  const hasRoomDataRef = useRef(false)

  const triggerPenaltyFlash = useCallback(() => {
    setPenaltyFlash(true)
    if (flashTimerRef.current) {
      clearTimeout(flashTimerRef.current)
    }
    flashTimerRef.current = setTimeout(() => {
      setPenaltyFlash(false)
    }, 1250)
  }, [])

  const triggerBossHitFlash = useCallback(() => {
    setBossHitFlash(true)
    if (bossFlashTimerRef.current) {
      clearTimeout(bossFlashTimerRef.current)
    }
    bossFlashTimerRef.current = setTimeout(() => {
      setBossHitFlash(false)
    }, 900)
  }, [])

  const applyRoomPayload = useCallback(
    (payload, { silentPenaltyNotice = false, silentBossNotice = false } = {}) => {
      if (!payload || !payload.room) return

      hasRoomDataRef.current = true
      setRoomState(payload)
      setDisplaySeconds(Math.max(0, Number(payload.room.remaining_seconds) || 0))

      const nextUnlocked = Array.isArray(payload.challenges)
        ? payload.challenges.find((c) => c.status === 'unlocked')?.id ?? null
        : null
      if (prevUnlockedIdRef.current !== null && nextUnlocked !== prevUnlockedIdRef.current) {
        setAnswerInput('')
        setMultiFieldValues({})
        setSubmitError('')
        setConfirmHint(false)
        setInspectedLayerId(null)
      }
      prevUnlockedIdRef.current = nextUnlocked

      const nextWrong = Number(payload.room.wrong_attempts) || 0
      if (prevWrongAttemptsRef.current !== null && nextWrong > prevWrongAttemptsRef.current) {
        triggerPenaltyFlash()
        if (!silentPenaltyNotice) {
          setFeedback({
            type: 'error',
            message: 'Cảnh báo: Đội vừa bị phạt -30s do trả lời chưa chính xác!',
          })
        }
      }
      prevWrongAttemptsRef.current = nextWrong

      const nextHintCount = Array.isArray(payload.challenges)
        ? payload.challenges.filter((c) => c.hint_unlocked).length
        : 0
      if (prevHintCountRef.current !== null && nextHintCount > prevHintCountRef.current) {
        triggerPenaltyFlash()
        if (!silentPenaltyNotice) {
          setFeedback({
            type: 'error',
            message: 'Thông báo: Đội vừa mở khóa gợi ý chiến thuật (-15s)!',
          })
        }
      }
      prevHintCountRef.current = nextHintCount

      const nextHp = Number(payload.room.boss_hp)
      if (
        prevBossHpRef.current !== null &&
        payload.room.status === 'playing' &&
        nextHp < prevBossHpRef.current
      ) {
        triggerBossHitFlash()
        if (!silentBossNotice) {
          setFeedback({
            type: 'success',
            message: `Đồng đội vừa phá lớp khóa! Gatekeeper Phantom còn ${nextHp} HP.`,
          })
        }
      }
      prevBossHpRef.current = nextHp
    },
    [triggerPenaltyFlash, triggerBossHitFlash]
  )

  useEffect(() => {
    return () => {
      if (flashTimerRef.current) clearTimeout(flashTimerRef.current)
      if (bossFlashTimerRef.current) clearTimeout(bossFlashTimerRef.current)
    }
  }, [])

  // Polling 1.5s/lần bằng setTimeout đệ quy + đồng bộ tức thì khi đổi tab/focus
  useEffect(() => {
    let cancelled = false
    let timerId = null
    let inFlight = false

    hasRoomDataRef.current = false
    prevWrongAttemptsRef.current = null
    prevHintCountRef.current = null
    prevBossHpRef.current = null
    prevUnlockedIdRef.current = null
    zeroPollTriggeredRef.current = false

    const scheduleNext = (status) => {
      if (cancelled) return
      if (timerId) clearTimeout(timerId)
      if (status === 'waiting' || status === 'playing') {
        timerId = setTimeout(poll, 1500)
      }
    }

    const poll = async () => {
      if (cancelled || inFlight) return
      inFlight = true
      try {
        const data = await getRoomState(code)
        if (cancelled) return

        applyRoomPayload(data)
        setFatalError(null)
        setSyncError('')
        setLoading(false)
        scheduleNext(data.room.status)
      } catch (err) {
        if (cancelled) return

        const status = err?.response?.status
        if (status === 401) {
          setLoading(false)
          return
        }
        if (status === 403 || status === 404) {
          setFatalError({
            status,
            message: getApiErrorMessage(err, 'Không thể truy cập phòng này.'),
          })
          setLoading(false)
          return
        }

        if (!hasRoomDataRef.current) {
          setFatalError({
            status: status || 500,
            message: getApiErrorMessage(err, 'Không thể kết nối tới máy chủ phòng.'),
          })
          setLoading(false)
          return
        }

        setSyncError(getApiErrorMessage(err, 'Mất kết nối đồng bộ với máy chủ. Đang tự động thử lại...'))
        scheduleNext('playing')
      } finally {
        inFlight = false
      }
    }

    const handleWakeup = () => {
      if (document.visibilityState === 'visible') {
        poll()
      }
    }

    poll()
    window.addEventListener('focus', handleWakeup)
    document.addEventListener('visibilitychange', handleWakeup)

    return () => {
      cancelled = true
      if (timerId) clearTimeout(timerId)
      window.removeEventListener('focus', handleWakeup)
      document.removeEventListener('visibilitychange', handleWakeup)
    }
  }, [code, applyRoomPayload])

  const roomStatus = roomState?.room?.status
  const challenges = roomState?.challenges || []
  const currentUnlocked = challenges.find((c) => c.status === 'unlocked') || null

  // Đếm ngược mượt 1s giữa các nhịp poll khi đang playing
  useEffect(() => {
    if (roomStatus !== 'playing') return undefined

    const intervalId = setInterval(() => {
      setDisplaySeconds((prev) => Math.max(0, prev - 1))
    }, 1000)

    return () => clearInterval(intervalId)
  }, [roomStatus])

  // Khi đồng hồ client chạm 00:00 trong lúc playing, gọi state ngay để chốt failed từ server
  useEffect(() => {
    if (roomStatus !== 'playing') {
      zeroPollTriggeredRef.current = false
      return
    }
    if (displaySeconds > 0) {
      zeroPollTriggeredRef.current = false
      return
    }
    if (zeroPollTriggeredRef.current) return

    zeroPollTriggeredRef.current = true
    getRoomState(code)
      .then((data) => applyRoomPayload(data))
      .catch(() => {})
  }, [roomStatus, displaySeconds, code, applyRoomPayload])

  const handleCopyJoinCode = async () => {
    const joinCode = roomState?.room?.join_code
    if (!joinCode) return
    try {
      await navigator.clipboard.writeText(joinCode)
      setCopied(true)
      setTimeout(() => setCopied(false), 1800)
    } catch {
      try {
        const ta = document.createElement('textarea')
        ta.value = joinCode
        ta.setAttribute('readonly', '')
        ta.style.position = 'fixed'
        ta.style.opacity = '0'
        document.body.appendChild(ta)
        ta.select()
        const ok = document.execCommand('copy')
        document.body.removeChild(ta)
        if (ok) {
          setCopied(true)
          setTimeout(() => setCopied(false), 1800)
        } else {
          setCopied(false)
        }
      } catch {
        setCopied(false)
      }
    }
  }

  const handleStartRoom = async () => {
    setActionError('')
    setStarting(true)
    try {
      const data = await startRoom(code)
      applyRoomPayload(data, { silentBossNotice: true })
    } catch (err) {
      setActionError(getApiErrorMessage(err, 'Không thể bắt đầu trận đấu.'))
    } finally {
      setStarting(false)
    }
  }

  const submitAnswerValue = async (challengeId, rawValue) => {
    const trimmedAnswer = String(rawValue || '').trim()
    if (!trimmedAnswer) {
      setSubmitError('Vui lòng chọn hoặc nhập đầy đủ đáp án trước khi gửi.')
      return
    }

    setSubmitting(true)
    setSubmitError('')

    try {
      const data = await submitChallenge(code, challengeId, trimmedAnswer)
      applyRoomPayload(data, { silentPenaltyNotice: true, silentBossNotice: true })

      if (data.correct) {
        setFeedback({
          type: 'success',
          message: data.message || 'Chính xác! Đã xác thực thành công.',
        })
      } else {
        setSubmitError(data.message || 'Đáp án chưa chính xác! Bị trừ 30 giây.')
        setFeedback({
          type: 'error',
          message: data.message || 'Đáp án chưa chính xác! Bị trừ 30 giây.',
        })
      }
    } catch (err) {
      const payload = err?.response?.data
      if (payload?.room) {
        applyRoomPayload(payload, { silentPenaltyNotice: true, silentBossNotice: true })
      }
      setSubmitError(getApiErrorMessage(err, 'Không thể nộp đáp án lúc này.'))
    } finally {
      setSubmitting(false)
    }
  }

  const handleActiveLayerSubmit = async (e) => {
    e.preventDefault()
    if (!currentUnlocked) return

    if (currentUnlocked.question_type === 'multi_field') {
      const fields = currentUnlocked.workspace_config?.fields || []
      const joinWith = currentUnlocked.workspace_config?.join_with ?? ':'
      const parts = fields.map((f) => String(multiFieldValues[f.key] || '').trim())
      if (parts.some((p) => p === '')) {
        setSubmitError('Vui lòng nhập đầy đủ tất cả thông số cấu hình trước khi gửi.')
        return
      }
      await submitAnswerValue(currentUnlocked.id, parts.join(joinWith))
      return
    }

    await submitAnswerValue(currentUnlocked.id, answerInput)
  }

  const handleUnlockHint = async (challengeId) => {
    setUnlockingHint(true)
    setSubmitError('')
    try {
      const data = await unlockChallengeHint(code, challengeId)
      applyRoomPayload(data, { silentPenaltyNotice: true, silentBossNotice: true })
      setFeedback({
        type: data.hint_unlocked ? 'success' : 'error',
        message: data.message || 'Đã cập nhật trạng thái gợi ý.',
      })
    } catch (err) {
      setSubmitError(getApiErrorMessage(err, 'Không thể mở khóa gợi ý lúc này.'))
    } finally {
      setUnlockingHint(false)
    }
  }

  const handleSendMessage = async ({ type, body }) => {
    try {
      const data = await sendRoomMessage(code, { type, body })
      if (Array.isArray(data?.messages)) {
        setRoomState((prev) => (prev ? { ...prev, messages: data.messages } : prev))
      }
    } catch (err) {
      throw new Error(getApiErrorMessage(err, 'Không gửi được tin nhắn.'))
    }
  }

  if (loading) {
    return (
      <div className="wrap room-center-wrap">
        <div className="auth-loading__pill">
          <span className="auth-loading__dot" aria-hidden="true" />
          <span>Đang đồng bộ dữ liệu phòng {code}...</span>
        </div>
      </div>
    )
  }

  if (fatalError) {
    return (
      <div className="wrap room-center-wrap">
        <div className="hm-panel room-fatal-card">
          <div className="room-fatal-card__ico">
            <ShieldAlert className="hm-icon--xl" />
          </div>
          <div className="room-fatal-card__status">HTTP {fatalError.status}</div>
          <h1>Không thể truy cập phòng</h1>
          <p>{fatalError.message}</p>
          <Link to="/dashboard" className="btn btn--primary">
            <ArrowLeft className="hm-icon" />
            <span>Quay về Dashboard</span>
          </Link>
        </div>
      </div>
    )
  }

  if (!roomState?.room) {
    return null
  }

  const { room, members = [], my_member: myMember, held_intel: heldIntel = [], messages = [] } = roomState
  const myBranch = myMember?.branch_code || 'frontend'
  const myBranchMeta = getBranchMeta(myBranch)
  const isHost = Number(room.host_id) === Number(user?.id)

  // =========================================================================
  // TRẠNG THÁI 1: WAITING (Sảnh chờ)
  // =========================================================================
  if (room.status === 'waiting') {
    const feMember = members.find((m) => m.branch_code === 'frontend')
    const beMember = members.find((m) => m.branch_code === 'backend')
    const isFull = members.length >= (room.required_players || 2)

    return (
      <div className="wrap room-wrap">
        <div className="room-topbar">
          <Link to="/dashboard" className="room-back">
            <ArrowLeft className="hm-icon" />
            <span>Về Dashboard</span>
          </Link>

          <span className="room-status-pill">
            <span className="room-status-pill__dot" aria-hidden="true" />
            <span>
              SẢNH CHỜ ({members.length}/{room.required_players})
            </span>
          </span>
        </div>

        {syncError && (
          <div className="room-feedback room-feedback--error" role="alert">
            <div className="room-feedback__content">
              <AlertTriangle className="hm-icon" />
              <span>{syncError}</span>
            </div>
          </div>
        )}

        <div className="grid grid--top room-lobby-grid">
          <section className="span-7 hm-panel room-card">
            <div className="room-lobby-head">
              <p className="t-label muted">Đội thi đấu</p>
              <h1 className="room-team-title">{room.team_name}</h1>
              <p className="room-lobby-desc">
                Chia sẻ mã mời phòng cho đồng đội để tự động ghép vào nhánh{' '}
                <strong>Backend</strong>. Khi bắt đầu, hệ thống sẽ bốc ngẫu nhiên 1 kịch bản 4 lớp giải mã thực thụ.
              </p>
            </div>

            <div className="room-slots">
              {/* Slot Frontend */}
              <div className={`room-slot${feMember ? '' : ' room-slot--waiting'}`}>
                <div className="room-slot__head">
                  <span className="room-tag room-tag--fe">NHÁNH FRONTEND</span>
                  <span className="room-slot__role">Chủ phòng (Host)</span>
                </div>
                {feMember ? (
                  <div className="room-slot__body">
                    <span className="room-slot__ico">
                      <img src="/assets/icons/react.svg" alt="" />
                    </span>
                    <div className="room-slot__user">
                      <div className="room-slot__name">
                        <span>{feMember.user?.name}</span>
                        {Number(feMember.user_id) === Number(user?.id) && (
                          <span className="room-slot__you">BẠN</span>
                        )}
                      </div>
                      <div className="room-slot__email">{feMember.user?.email}</div>
                    </div>
                  </div>
                ) : (
                  <div className="room-slot__empty">Đang chờ thành viên Frontend...</div>
                )}
              </div>

              {/* Slot Backend */}
              <div className={`room-slot${beMember ? '' : ' room-slot--waiting'}`}>
                <div className="room-slot__head">
                  <span className="room-tag room-tag--be">NHÁNH BACKEND</span>
                  <span className="room-slot__role">Đồng đội</span>
                </div>
                {beMember ? (
                  <div className="room-slot__body">
                    <span className="room-slot__ico">
                      <img src="/assets/icons/laravel.svg" alt="" />
                    </span>
                    <div className="room-slot__user">
                      <div className="room-slot__name">
                        <span>{beMember.user?.name}</span>
                        {Number(beMember.user_id) === Number(user?.id) && (
                          <span className="room-slot__you">BẠN</span>
                        )}
                      </div>
                      <div className="room-slot__email">{beMember.user?.email}</div>
                    </div>
                  </div>
                ) : (
                  <div className="room-slot__empty">
                    <Users className="hm-icon" />
                    <span>Đang chờ đồng đội Backend nhập mã...</span>
                  </div>
                )}
              </div>
            </div>

            {actionError && (
              <div className="auth-alert" role="alert">
                <span className="auth-alert__mark" aria-hidden="true">
                  !
                </span>
                <span>{actionError}</span>
              </div>
            )}

            <div className="room-lobby-foot">
              {isHost ? (
                <>
                  <p className="room-lobby-hint">
                    {isFull
                      ? 'Đã đủ 2/2 thành viên! Bấm Bắt đầu để vào Bàn Tác Chiến 4 lớp giải mã.'
                      : 'Cần đủ 2/2 thành viên (Frontend & Backend) mới có thể bắt đầu.'}
                  </p>
                  <button
                    type="button"
                    disabled={!isFull || starting}
                    onClick={handleStartRoom}
                    className="btn btn--primary"
                  >
                    <Play className="hm-icon" />
                    <span>{starting ? 'Đang khởi chạy...' : 'Bắt đầu đấu Boss 4 lớp'}</span>
                  </button>
                </>
              ) : (
                <div className="room-wait-box">
                  <span className="auth-loading__dot" aria-hidden="true" />
                  <span>
                    Bạn đang ở nhánh <strong>{myBranchMeta.label}</strong>. Đang chờ Chủ phòng bấm Bắt đầu...
                  </span>
                </div>
              )}
            </div>
          </section>

          <aside className="span-5 bg-stage room-invite-stage">
            <div className="hm-panel room-invite-panel">
              <div className="room-code-box">
                <div className="room-code-box__lbl">Mã mời phòng</div>
                <div className="room-code-box__val">{room.join_code}</div>
              </div>

              <button
                type="button"
                onClick={handleCopyJoinCode}
                className="btn btn--secondary btn--sm"
              >
                {copied ? (
                  <>
                    <Check className="hm-icon" />
                    <span>Đã sao chép mã</span>
                  </>
                ) : (
                  <>
                    <Copy className="hm-icon" />
                    <span>Sao chép mã mời</span>
                  </>
                )}
              </button>

              <ul className="rows rows--spec">
                <li>
                  <span className="rows__name">Thời lượng</span>
                  <span className="rows__value">10:00 (600s)</span>
                </li>
                <li>
                  <span className="rows__name">Phạt sai / Gợi ý</span>
                  <span className="rows__value">-30s sai · -15s gợi ý</span>
                </li>
                <li>
                  <span className="rows__name">Cấu trúc Boss</span>
                  <span className="rows__value">4 lớp · Khóa Kép 2 nhánh</span>
                </li>
                <li>
                  <span className="rows__name">Kho bộ đề</span>
                  <span className="rows__value">6 kịch bản ngẫu nhiên</span>
                </li>
              </ul>
            </div>
          </aside>
        </div>
      </div>
    )
  }

  // =========================================================================
  // TRẠNG THÁI 2 & 3: VICTORY / FAILED (Màn hình Kết quả tích hợp)
  // =========================================================================
  if (room.status === 'victory' || room.status === 'failed') {
    const isVictory = room.status === 'victory'
    const solvedCount = challenges.filter((c) => c.status === 'solved').length

    return (
      <div className="wrap room-wrap">
        <section className={`hm-panel room-result-card${isVictory ? '' : ' room-result-card--failed'}`}>
          <div className="room-result-head">
            <div className="room-result-ico">
              {isVictory ? <Trophy className="hm-icon--xl" /> : <Skull className="hm-icon--xl" />}
            </div>
            <div className="room-result-kicker">
              {isVictory ? 'MISSION ACCOMPLISHED' : 'MISSION FAILED — TIME EXPIRED'}
            </div>
            <h1 className="room-result-title">
              {isVictory
                ? 'Chiến thắng! Cả 4 lớp khóa đã bị phá, Gatekeeper Phantom gục ngã!'
                : 'Hết thời gian! Chưa thể phá hết 4 lớp khóa của Gatekeeper Phantom.'}
            </h1>
            <p className="room-result-sub">
              Đội <strong>{room.team_name}</strong> &middot; Mã phòng{' '}
              <span className="room-code-pill">{room.join_code}</span>
              {room.scenario_name ? (
                <>
                  {' '}
                  &middot; Kịch bản <strong>{room.scenario_name}</strong>
                </>
              ) : null}
            </p>
          </div>

          <div className="room-result-stats">
            <div className="room-result-stat">
              <div className="room-result-stat__lbl">Boss Gatekeeper Phantom</div>
              <div
                className={`room-result-stat__val ${
                  isVictory ? 'room-result-stat__val--ok' : 'room-result-stat__val--err'
                }`}
              >
                {room.boss_hp} / {room.boss_max_hp} HP
              </div>
            </div>

            <div className="room-result-stat">
              <div className="room-result-stat__lbl">Thời gian còn lại</div>
              <div
                className={`room-result-stat__val ${
                  isVictory ? 'room-result-stat__val--ok' : 'room-result-stat__val--err'
                }`}
              >
                {formatClock(room.remaining_seconds)}
              </div>
            </div>

            <div className="room-result-stat">
              <div className="room-result-stat__lbl">Tổng số lần trả lời sai</div>
              <div
                className={`room-result-stat__val${
                  room.wrong_attempts > 0 ? ' room-result-stat__val--err' : ''
                }`}
              >
                {room.wrong_attempts} lần
              </div>
            </div>
          </div>

          <div className="room-members-row">
            {members.map((member) => {
              const meta = getBranchMeta(member.branch_code)
              return (
                <div key={member.id} className="room-member-chip">
                  <span className={`room-tag ${meta.tagClass}`}>{meta.label}</span>
                  <span>{member.user?.name}</span>
                </div>
              )
            })}
          </div>

          <div className="room-ledger">
            <h2 className="room-ledger__title">
              Tổng kết {challenges.length} lớp khóa ({solvedCount}/{challenges.length})
            </h2>
            <div className="room-ledger__list">
              {challenges.map((ch) => {
                const meta = getBranchMeta(ch.branch_code)
                const solved = ch.status === 'solved'
                return (
                  <div key={ch.id} className="room-ledger__row">
                    <div className="room-ledger__left">
                      <span className="room-code-pill">Lớp {ch.layer_number || ch.order_index}</span>
                      <span className={`room-tag ${meta.tagClass}`}>{meta.label}</span>
                      <span className="room-ledger__name">{ch.title}</span>
                    </div>

                    <div className="room-ledger__right">
                      <span className="room-ledger__attempts">{ch.attempts} lần thử</span>
                      {solved ? (
                        <span className="room-tag room-tag--success">
                          <CheckCircle2 className="hm-icon--sm" />
                          <span>{ch.solved_by?.name || 'Đã giải'}</span>
                        </span>
                      ) : (
                        <span className="room-tag room-tag--muted">Chưa hoàn thành</span>
                      )}
                    </div>
                  </div>
                )
              })}
            </div>
          </div>

          <div className="room-result-actions">
            <Link to="/dashboard" className="btn btn--primary">
              <Trophy className="hm-icon" />
              <span>{isVictory ? 'Về Dashboard & Xem Bảng xếp hạng' : 'Về Dashboard tạo trận mới'}</span>
            </Link>
          </div>
        </section>
      </div>
    )
  }

  // =========================================================================
  // TRẠNG THÁI 4: PLAYING (Bàn Tác Chiến Tích Hợp 4 lớp bất đối xứng)
  // =========================================================================
  const bossChallenge = challenges.find((c) => c.branch_code === 'boss')
  const isBossUnlocked = bossChallenge?.status === 'unlocked'
  const isMyTurn = Boolean(
    currentUnlocked && (currentUnlocked.branch_code === 'boss' || currentUnlocked.branch_code === myBranch)
  )
  const isUrgent = displaySeconds < 180
  const totalLayers = challenges.length || 4
  const solvedLayers = challenges.filter((c) => c.status === 'solved').length
  const unlockedHintsCount = challenges.filter((c) => c.hint_unlocked).length
  const primaryIntel = heldIntel[0] || null
  const inspectedLayer = challenges.find((c) => c.id === inspectedLayerId && c.status === 'solved') || null
  const activeLayerNumber = currentUnlocked?.layer_number || currentUnlocked?.order_index || 1

  const renderBreakerForm = () => {
    if (!currentUnlocked) return null
    const cfg = currentUnlocked.workspace_config || {}
    const myMeta = getBranchMeta(currentUnlocked.branch_code)
    const fields = Array.isArray(cfg.fields) ? cfg.fields : []
    const isMultiFieldReady =
      currentUnlocked.question_type !== 'multi_field' ||
      (fields.length > 0 && fields.every((f) => String(multiFieldValues[f.key] || '').trim() !== ''))

    return (
      <div className="room-workspace-card">
        <div className="room-workspace__head">
          <div className="room-challenge__meta">
            <span className="room-code-pill">
              Lớp {currentUnlocked.layer_number || currentUnlocked.order_index}/{totalLayers} · {currentUnlocked.code}
            </span>
            <span className={`room-tag ${myMeta.tagClass}`}>{myMeta.label} phá khóa</span>
            <span className="room-challenge__dmg">-{currentUnlocked.damage_hp || 25} HP</span>
            <span className="room-challenge__topic">{currentUnlocked.topic}</span>
          </div>
          <h3 className="room-workspace__title">{currentUnlocked.title}</h3>
        </div>

        <div className="room-prompt">{currentUnlocked.prompt}</div>

        {/* Thẻ triệu chứng cho Lớp 1 MCQ */}
        {currentUnlocked.question_type === 'mcq' && cfg.symptom_card && (
          <div className="room-symptom-card">
            <div className="room-symptom-card__row">
              <span>Endpoint:</span>
              <code>{cfg.symptom_card.endpoint}</code>
            </div>
            <div className="room-symptom-card__row">
              <span>Trạng thái:</span>
              <code className="is-err">{cfg.symptom_card.status}</code>
            </div>
            <div className="room-symptom-card__err">{cfg.symptom_card.browser_error}</div>
          </div>
        )}

        {/* Bản mã + CipherWorkbench cho Lớp 2 */}
        {currentUnlocked.question_type === 'cipher_decode' && (
          <div className="room-cipher-section">
            <div className="room-cipher-card">
              <div className="room-cipher-card__lbl">{cfg.cipher_label || 'Bản mã cần giải'}</div>
              <code className="room-cipher-card__val">{cfg.ciphertext}</code>
              {cfg.expected_format && (
                <div className="room-cipher-card__fmt">Định dạng kỳ vọng: {cfg.expected_format}</div>
              )}
            </div>
            <CipherWorkbench
              key={currentUnlocked.id}
              initialInput={cfg.ciphertext || ''}
              readOnlyInput
              onApplyResult={(val) => {
                setAnswerInput(val)
                if (submitError) setSubmitError('')
              }}
              title="Cipher Workbench (Hỏi quy tắc từ đồng đội rồi thử dịch)"
            />
          </div>
        )}

        {/* Thẻ 3 tiêu chí lọc cho Lớp 3 Multi-Field */}
        {currentUnlocked.question_type === 'multi_field' && Array.isArray(cfg.criteria) && (
          <div className="room-criteria-grid">
            {cfg.criteria.map((cr) => (
              <div key={cr.key} className="room-criteria-chip">
                <span>{cr.label}</span>
                <code>{cr.value}</code>
              </div>
            ))}
          </div>
        )}

        {/* Gợi ý chiến thuật -15s */}
        {currentUnlocked.hint_available && (
          <div className="room-hint-block">
            {currentUnlocked.hint_unlocked && currentUnlocked.hint ? (
              <div className="room-hint-box">
                <Sparkles className="hm-icon" />
                <span>{currentUnlocked.hint}</span>
              </div>
            ) : !confirmHint ? (
              <button
                type="button"
                onClick={() => setConfirmHint(true)}
                className="room-hint-toggle"
              >
                <HelpCircle className="hm-icon" />
                <span>Mở khóa gợi ý chiến thuật (-{currentUnlocked.hint_cost_seconds || 15}s)</span>
              </button>
            ) : (
              <div className="room-hint-confirm">
                <span>
                  Trừ <strong>-{currentUnlocked.hint_cost_seconds || 15}s</strong> đồng hồ?
                </span>
                <div className="room-hint-confirm__btns">
                  <button
                    type="button"
                    disabled={unlockingHint}
                    onClick={() => {
                      setConfirmHint(false)
                      handleUnlockHint(currentUnlocked.id)
                    }}
                    className="btn btn--secondary btn--sm"
                  >
                    {unlockingHint ? 'Đang mở...' : 'Xác nhận -15s'}
                  </button>
                  <button
                    type="button"
                    disabled={unlockingHint}
                    onClick={() => setConfirmHint(false)}
                    className="room-pill-btn"
                  >
                    Hủy
                  </button>
                </div>
              </div>
            )}
          </div>
        )}

        {submitError && (
          <div className="auth-alert" role="alert">
            <span className="auth-alert__mark" aria-hidden="true">!</span>
            <span>{submitError}</span>
          </div>
        )}

        <form onSubmit={handleActiveLayerSubmit} className="room-modal-form" noValidate>
          {currentUnlocked.question_type === 'mcq' && Array.isArray(currentUnlocked.options) ? (
            <div className="room-mcq-list">
              {currentUnlocked.options.map((opt) => {
                const selected = answerInput === opt.key
                return (
                  <label
                    key={opt.key}
                    className={`room-mcq-opt${selected ? ' is-selected' : ''}`}
                  >
                    <input
                      type="radio"
                      name="mcq-answer"
                      value={opt.key}
                      checked={selected}
                      onChange={(e) => {
                        setAnswerInput(e.target.value)
                        if (submitError) setSubmitError('')
                      }}
                    />
                    <div>
                      <span className="room-mcq-opt__key">{opt.key}.</span>
                      <span>{opt.label}</span>
                    </div>
                  </label>
                )
              })}
            </div>
          ) : currentUnlocked.question_type === 'multi_field' ? (
            <div className="room-multifield-grid">
              {fields.map((field) => (
                <div key={field.key} className="field field--full">
                  <label htmlFor={`mf-${field.key}`} className="room-flag-label">
                    <KeyRound className="hm-icon--sm" />
                    <span>{field.label}</span>
                  </label>
                  <input
                    id={`mf-${field.key}`}
                    type="text"
                    value={multiFieldValues[field.key] || ''}
                    onChange={(e) => {
                      setMultiFieldValues((prev) => ({ ...prev, [field.key]: e.target.value }))
                      if (submitError) setSubmitError('')
                    }}
                    placeholder={field.placeholder || 'Nhập giá trị...'}
                    className="room-flag-input"
                  />
                </div>
              ))}
            </div>
          ) : (
            <div className="field field--full">
              <label htmlFor="flag-answer" className="room-flag-label">
                <KeyRound className="hm-icon--sm" />
                <span>Nhập đáp án đã giải mã Lớp {currentUnlocked.layer_number || currentUnlocked.order_index}</span>
              </label>
              <input
                id="flag-answer"
                type="text"
                value={answerInput}
                onChange={(e) => {
                  setAnswerInput(e.target.value)
                  if (submitError) setSubmitError('')
                }}
                placeholder="Nhập kết quả giải mã..."
                className="room-flag-input"
              />
            </div>
          )}

          <div className="room-workspace__foot">
            <span className="room-modal__warn">
              Trả lời sai sẽ trừ <strong>-30s</strong> của cả đội.
            </span>

            <button
              type="submit"
              disabled={
                submitting ||
                (currentUnlocked.question_type === 'multi_field' ? !isMultiFieldReady : !answerInput.trim())
              }
              className="btn btn--primary"
            >
              <Unlock className="hm-icon" />
              <span>{submitting ? 'Đang kiểm tra...' : `Gửi đáp án Lớp ${activeLayerNumber}`}</span>
            </button>
          </div>
        </form>
      </div>
    )
  }

  const renderIntelHolderWorkbench = () => {
    if (!primaryIntel) {
      return (
        <div className="room-intel-empty">
          <Eye className="hm-icon--lg room-intel-empty__ico" />
          <p>Đang chờ dữ kiện của lớp khóa hiện tại từ máy chủ...</p>
        </div>
      )
    }

    const targetMeta = getBranchMeta(primaryIntel.target_branch)

    return (
      <div className="room-holder-wrap">
        <div className="room-holder-banner">
          <span className={`room-tag ${targetMeta.tagClass}`}>
            Trạm hỗ trợ đồng đội {targetMeta.label} · Lớp {primaryIntel.layer_number}
          </span>
          <span>
            Đề bài lớp này ẩn với bạn — hãy dùng công cụ dưới đây để giải mã dữ liệu và trao đổi qua Chat!
          </span>
        </div>

        {primaryIntel.kind === 'log_inspector' ? (
          <LogInspector key={primaryIntel.challenge_id} intel={primaryIntel} />
        ) : primaryIntel.kind === 'cipher_rule' || primaryIntel.kind === 'boss_rule' ? (
          <RuleIntelCard key={primaryIntel.challenge_id} intel={primaryIntel} showWorkbench />
        ) : primaryIntel.kind === 'matrix_table' ? (
          <MatrixTable key={primaryIntel.challenge_id} intel={primaryIntel} />
        ) : (
          <pre className="room-intel-code">{primaryIntel.content}</pre>
        )}
      </div>
    )
  }

  return (
    <div className="wrap room-wrap">
      {/* Thanh trạng thái War Room trên cùng */}
      <section className="hm-panel room-hud">
        <div className="room-hud__left">
          <div className="room-hud__badges">
            <span className="room-code-pill">#{room.join_code}</span>
            {room.scenario_code && (
              <span className="room-tag room-tag--muted">{room.scenario_code}</span>
            )}
            <span className={`room-tag ${myBranchMeta.tagClass}`}>
              Nhánh của bạn: {myBranchMeta.label}
            </span>
            <span className="room-tag room-tag--muted">
              <Users className="hm-icon--sm" />
              {members.length}/{room.required_players}
            </span>
          </div>
          <h1 className="room-hud__title">{room.team_name}</h1>
          {room.scenario_name && (
            <p className="room-hud__scenario">{room.scenario_name}</p>
          )}
        </div>

        <div className="room-hud__right">
          <div className="room-metric">
            <span className="room-metric__lbl">Lớp khóa</span>
            <span className="room-metric__val">
              {solvedLayers}/{totalLayers}
            </span>
          </div>

          <div className="room-metric">
            <span className="room-metric__lbl">Phạt (-30s / -15s)</span>
            <span
              className={`room-metric__val${
                room.wrong_attempts > 0 || unlockedHintsCount > 0 ? ' room-metric__val--err' : ''
              }`}
            >
              {unlockedHintsCount > 0
                ? `${room.wrong_attempts} sai · ${unlockedHintsCount} gợi ý`
                : `${room.wrong_attempts} sai`}
            </span>
          </div>

          <div
            className={`room-timer${
              penaltyFlash ? ' animate-penalty-flash is-urgent' : isUrgent ? ' animate-urgent-pulse is-urgent' : ''
            }`}
          >
            <Clock className="hm-icon--lg" />
            <div>
              <div className="room-timer__lbl">Đồng hồ chung</div>
              <div className="room-timer__val">{formatClock(displaySeconds)}</div>
            </div>
          </div>
        </div>
      </section>

      {/* Banner cảnh báo mất đồng bộ mạng */}
      {syncError && (
        <div className="room-feedback room-feedback--error" role="alert">
          <div className="room-feedback__content">
            <AlertTriangle className="hm-icon" />
            <span>{syncError}</span>
          </div>
        </div>
      )}

      {/* Banner phản hồi kết quả nộp */}
      {feedback && (
        <div
          className={`room-feedback ${
            feedback.type === 'success' ? 'room-feedback--success' : 'room-feedback--error'
          }`}
          role="status"
        >
          <div className="room-feedback__content">
            {feedback.type === 'success' ? (
              <CheckCircle2 className="hm-icon" />
            ) : (
              <AlertTriangle className="hm-icon" />
            )}
            <span>{feedback.message}</span>
          </div>
          <button
            type="button"
            onClick={() => setFeedback(null)}
            className="room-feedback__close"
            aria-label="Đóng thông báo"
          >
            <X className="hm-icon" />
          </button>
        </div>
      )}

      {/* Khung Boss Gatekeeper Phantom + Stepper 4 lớp tương tác */}
      <section className={`room-boss-banner${bossHitFlash ? ' animate-boss-hit' : ''}`}>
        <div className="room-boss-banner__info">
          <div className="room-boss-banner__meta">
            <span className={`room-tag ${isBossUnlocked ? 'room-tag--boss' : 'room-tag--muted'}`}>
              <Flame className="hm-icon--sm" />
              {isBossUnlocked ? 'LỚP 4 ĐÃ MỞ — KHÓA KÉP 2 NHÁNH' : `ĐANG KHÓA TẦNG ${solvedLayers + 1}/${totalLayers}`}
            </span>
            <span>
              {isBossUnlocked
                ? 'Cả Frontend và Backend cùng giải mã và khóa mảnh của nhánh mình để hạ Boss!'
                : 'Phá tuần tự 4 lớp khóa (-25 HP/lớp) với 4 cơ chế giải mã bất đối xứng'}
            </span>
          </div>

          <div className="room-boss-banner__head">
            <h2>
              <Swords className="hm-icon--lg" />
              <span>Gatekeeper Phantom</span>
            </h2>
            <span className="room-boss-banner__hp">
              {room.boss_hp} / {room.boss_max_hp} HP
            </span>
          </div>

          <div className="room-boss-segments" aria-label={`Boss còn ${room.boss_hp} trên ${room.boss_max_hp} HP`}>
            {challenges.map((ch, idx) => {
              const segThreshold = (idx + 1) * (ch.damage_hp || 25)
              const isDepleted = room.boss_hp < segThreshold
              return (
                <div
                  key={ch.id}
                  className={`room-boss-seg${isDepleted ? ' is-depleted' : ''}`}
                />
              )
            })}
          </div>

          <div className="room-stepper">
            {challenges.map((ch) => {
              const meta = getBranchMeta(ch.branch_code)
              const stClass =
                ch.status === 'solved' ? 'is-solved' : ch.status === 'unlocked' ? 'is-active' : 'is-locked'
              const isSolved = ch.status === 'solved'
              const isInspected = inspectedLayerId === ch.id

              return (
                <button
                  key={ch.id}
                  type="button"
                  disabled={!isSolved}
                  onClick={() => isSolved && setInspectedLayerId(isInspected ? null : ch.id)}
                  className={`room-step ${stClass}${isInspected ? ' is-inspected' : ''}`}
                  title={isSolved ? 'Bấm để xem tóm tắt lớp đã phá' : undefined}
                >
                  <span className="room-step__num">
                    Lớp {ch.layer_number || ch.order_index} · {ch.code}
                  </span>
                  <span className="room-step__branch">{meta.label}</span>
                  <span className="room-step__st">
                    {ch.status === 'solved' ? 'Đã phá (xem)' : ch.status === 'unlocked' ? 'Đang mở' : 'Khóa'}
                  </span>
                </button>
              )
            })}
          </div>

          {inspectedLayer && (
            <div className="room-layer-history">
              <div className="room-layer-history__info">
                <CheckCircle2 className="hm-icon--sm" />
                <span>
                  <strong>{inspectedLayer.title}</strong> — Đã phá bởi{' '}
                  <strong>{inspectedLayer.solved_by?.name || 'Thành viên'}</strong> ({inspectedLayer.attempts} lần thử
                  {inspectedLayer.hint_unlocked ? ', đã mở gợi ý -15s' : ''}).
                </span>
              </div>
              <button
                type="button"
                onClick={() => setInspectedLayerId(null)}
                className="room-pill-btn"
              >
                Đóng
              </button>
            </div>
          )}
        </div>
      </section>

      {/* Bàn Tác Chiến Tích Hợp 2 cột song song (KHÔNG có modal che màn hình) */}
      <div className="grid grid--top room-play-grid">
        {/* Cột trái (span-7): Khu tác chiến chính (Form giải đề hoặc Trạm phân tích dữ kiện) */}
        <section className="span-7 hm-panel room-workspace-panel" aria-label="Bàn tác chiến giải mã">
          {!currentUnlocked ? (
            <div className="room-intel-empty">
              <Lock className="hm-icon--lg room-intel-empty__ico" />
              <p>Đang đồng bộ lớp khóa tiếp theo...</p>
            </div>
          ) : currentUnlocked.question_type === 'dual_key_boss' ? (
            <BossDualKeyPanel
              key={currentUnlocked.id}
              challenge={currentUnlocked}
              myBranch={myBranch}
              onSubmitShard={(val) => submitAnswerValue(currentUnlocked.id, val)}
              submitting={submitting}
              submitError={submitError}
              onClearError={() => setSubmitError('')}
              onUnlockHint={handleUnlockHint}
              unlockingHint={unlockingHint}
            />
          ) : isMyTurn ? (
            renderBreakerForm()
          ) : (
            renderIntelHolderWorkbench()
          )}
        </section>

        {/* Cột phải (span-5): Thẻ Dữ kiện/Vai trò + Kênh Chat & Quick Ping */}
        <aside className="span-5 room-comms-col">
          <section className="hm-panel room-intel-panel">
            {currentUnlocked?.question_type === 'dual_key_boss' && primaryIntel ? (
              <div className="room-boss-intel-wrap">
                <div className="room-panel-head">
                  <div className="room-panel-head__ico">
                    <Eye className="hm-icon--lg" />
                  </div>
                  <div>
                    <h2>Quy tắc giữ cho đồng đội</h2>
                    <p>
                      Bạn giữ quy tắc giải mảnh <strong>{myBranch === 'frontend' ? 'Backend' : 'Frontend'}</strong>.
                      Đừng quên gửi cho họ qua Chat!
                    </p>
                  </div>
                </div>
                <RuleIntelCard key={primaryIntel.challenge_id} intel={primaryIntel} showWorkbench />
              </div>
            ) : (
              <div className="room-role-status">
                <div className="room-panel-head">
                  <div className="room-panel-head__ico">
                    <Eye className="hm-icon--lg" />
                  </div>
                  <div>
                    <h2>Nhiệm vụ phối hợp Lớp {activeLayerNumber}</h2>
                    <p>
                      {isMyTurn
                        ? `Bạn là người nhập đáp án Lớp ${activeLayerNumber}. Đồng đội đang vận hành trạm dữ kiện bên phía họ.`
                        : `Đồng đội đang chờ dữ liệu từ trạm phân tích bên trái của bạn để mở Lớp ${activeLayerNumber}.`}
                    </p>
                  </div>
                </div>
                <div className="room-role-checklist">
                  {currentUnlocked?.question_type === 'mcq' && (
                    <p>
                      <strong>Cách phối hợp:</strong>{' '}
                      {isMyTurn
                        ? 'Mô tả lỗi trình duyệt hoặc các phương án A–D cho Backend đối chiếu trong Log Inspector.'
                        : 'Lọc bỏ dòng INFO, ghim dòng CONFIG/ERR bất thường rồi báo kết luận cho Frontend.'}
                    </p>
                  )}
                  {currentUnlocked?.question_type === 'cipher_decode' && (
                    <p>
                      <strong>Cách phối hợp:</strong>{' '}
                      {isMyTurn
                        ? 'Gửi chuỗi bản mã sang Chat để Frontend tra quy tắc (hoặc hỏi thẳng tên thuật toán giải mã).'
                        : 'Xem quy tắc giải mã bên trái và có thể nhập chuỗi Backend gửi vào Bàn thử nghiệm để kiểm tra.'}
                    </p>
                  )}
                  {currentUnlocked?.question_type === 'multi_field' && (
                    <p>
                      <strong>Cách phối hợp:</strong>{' '}
                      {isMyTurn
                        ? 'Gửi cả 3 tiêu chí lọc sang Chat để Backend lọc Ma trận 6 dòng thành 1 dòng duy nhất.'
                        : 'Dùng 3 bộ lọc dropdown trên bảng Ma trận bên trái để tìm đúng 1 dòng khớp cả 3 điều kiện.'}
                    </p>
                  )}
                </div>
              </div>
            )}
          </section>

          <TeamCommsPanel
            messages={messages}
            myUserId={user?.id}
            currentLayer={activeLayerNumber}
            onSendMessage={handleSendMessage}
            disabled={room.status !== 'playing'}
          />
        </aside>
      </div>
    </div>
  )
}
