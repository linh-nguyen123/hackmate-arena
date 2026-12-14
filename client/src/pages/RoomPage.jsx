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
  Radio,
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
import { getApiErrorMessage, getRoomState, startRoom, submitChallenge } from '../api/client'
import { useAuth } from '../context/AuthContext'

const BRANCH_META = {
  frontend: {
    label: 'Frontend',
    badgeClass: 'border-cyan-500/40 bg-cyan-500/15 text-cyan-300',
    borderClass: 'border-cyan-500/50',
    accentText: 'text-cyan-400',
    buttonClass: 'bg-cyan-500 text-slate-950 hover:bg-cyan-400',
  },
  backend: {
    label: 'Backend',
    badgeClass: 'border-violet-500/40 bg-violet-500/15 text-violet-300',
    borderClass: 'border-violet-500/50',
    accentText: 'text-violet-400',
    buttonClass: 'bg-violet-500 text-white hover:bg-violet-400',
  },
  boss: {
    label: 'Boss Raid',
    badgeClass: 'border-rose-500/50 bg-rose-500/15 text-rose-300',
    borderClass: 'border-rose-500/60',
    accentText: 'text-rose-400',
    buttonClass: 'bg-rose-500 text-white hover:bg-rose-400',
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

export default function RoomPage() {
  const { code } = useParams()
  const { user } = useAuth()

  const [roomState, setRoomState] = useState(null)
  const [loading, setLoading] = useState(true)
  const [fatalError, setFatalError] = useState(null)
  const [displaySeconds, setDisplaySeconds] = useState(600)

  const [copied, setCopied] = useState(false)
  const [starting, setStarting] = useState(false)
  const [actionError, setActionError] = useState('')

  const [feedback, setFeedback] = useState(null)
  const [penaltyFlash, setPenaltyFlash] = useState(false)

  const [selectedChallengeId, setSelectedChallengeId] = useState(null)
  const [answerInput, setAnswerInput] = useState('')
  const [showHint, setShowHint] = useState(false)
  const [submitting, setSubmitting] = useState(false)
  const [modalError, setModalError] = useState('')

  const prevWrongAttemptsRef = useRef(null)
  const flashTimerRef = useRef(null)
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

  const applyRoomPayload = useCallback(
    (payload, { silentPenaltyNotice = false } = {}) => {
      if (!payload || !payload.room) return

      hasRoomDataRef.current = true
      setRoomState(payload)
      setDisplaySeconds(Math.max(0, Number(payload.room.remaining_seconds) || 0))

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
    },
    [triggerPenaltyFlash]
  )

  useEffect(() => {
    return () => {
      if (flashTimerRef.current) {
        clearTimeout(flashTimerRef.current)
      }
    }
  }, [])

  // Polling 2 giây/lần bằng setTimeout đệ quy, tự dừng khi victory/failed hoặc lỗi 403/404
  useEffect(() => {
    let cancelled = false
    let timerId = null

    hasRoomDataRef.current = false
    prevWrongAttemptsRef.current = null
    zeroPollTriggeredRef.current = false

    const poll = async () => {
      try {
        const data = await getRoomState(code)
        if (cancelled) return

        applyRoomPayload(data)
        setFatalError(null)
        setLoading(false)

        if (data.room.status === 'waiting' || data.room.status === 'playing') {
          timerId = setTimeout(poll, 2000)
        }
      } catch (err) {
        if (cancelled) return

        const status = err?.response?.status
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

        timerId = setTimeout(poll, 2000)
      }
    }

    poll()

    return () => {
      cancelled = true
      if (timerId) {
        clearTimeout(timerId)
      }
    }
  }, [code, applyRoomPayload])

  const roomStatus = roomState?.room?.status

  // Đếm ngược mượt 1s giữa các nhịp poll 2s khi đang playing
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

  // Chỉ mở modal khi phòng đang playing và ải vẫn ở trạng thái unlocked
  const challenges = roomState?.challenges || []
  const activeChallenge =
    roomStatus === 'playing'
      ? challenges.find((c) => c.id === selectedChallengeId && c.status === 'unlocked') || null
      : null

  const handleCopyJoinCode = async () => {
    const joinCode = roomState?.room?.join_code
    if (!joinCode) return
    try {
      await navigator.clipboard.writeText(joinCode)
      setCopied(true)
      setTimeout(() => setCopied(false), 1800)
    } catch {
      setCopied(false)
    }
  }

  const handleStartRoom = async () => {
    setActionError('')
    setStarting(true)
    try {
      const data = await startRoom(code)
      applyRoomPayload(data)
    } catch (err) {
      setActionError(getApiErrorMessage(err, 'Không thể bắt đầu trận đấu.'))
    } finally {
      setStarting(false)
    }
  }

  const openChallengeModal = (challenge) => {
    setSelectedChallengeId(challenge.id)
    setAnswerInput('')
    setShowHint(false)
    setModalError('')
  }

  const closeChallengeModal = () => {
    if (submitting) return
    setSelectedChallengeId(null)
    setModalError('')
  }

  const handleSubmitChallenge = async (e) => {
    e.preventDefault()
    if (!activeChallenge) return

    const trimmedAnswer = answerInput.trim()
    if (!trimmedAnswer) {
      setModalError('Vui lòng chọn hoặc nhập đáp án trước khi gửi.')
      return
    }

    setSubmitting(true)
    setModalError('')

    try {
      const data = await submitChallenge(code, activeChallenge.id, trimmedAnswer)
      applyRoomPayload(data, { silentPenaltyNotice: true })

      if (data.correct) {
        setSelectedChallengeId(null)
        setFeedback({
          type: 'success',
          message: data.message || `Chính xác! Đã giải xong ${activeChallenge.code}.`,
        })
      } else {
        setModalError(data.message || 'Đáp án chưa chính xác! Bị trừ 30 giây.')
        setFeedback({
          type: 'error',
          message: data.message || 'Đáp án chưa chính xác! Bị trừ 30 giây.',
        })
      }
    } catch (err) {
      const payload = err?.response?.data
      if (payload?.room) {
        applyRoomPayload(payload, { silentPenaltyNotice: true })
      }
      setModalError(getApiErrorMessage(err, 'Không thể nộp đáp án lúc này.'))
    } finally {
      setSubmitting(false)
    }
  }

  if (loading) {
    return (
      <div className="flex min-h-[70vh] items-center justify-center px-4">
        <div className="flex items-center gap-3 rounded-xl border border-slate-800 bg-slate-900/80 px-6 py-4 text-sm text-slate-300">
          <span className="h-3 w-3 animate-ping rounded-full bg-cyan-400" />
          <span className="font-mono">Đang đồng bộ dữ liệu phòng {code}...</span>
        </div>
      </div>
    )
  }

  if (fatalError) {
    return (
      <div className="mx-auto flex min-h-[70vh] max-w-lg items-center px-4">
        <div className="w-full rounded-2xl border border-rose-500/40 bg-slate-900/90 p-6 text-center shadow-2xl">
          <div className="mx-auto mb-3 inline-flex h-12 w-12 items-center justify-center rounded-xl border border-rose-500/40 bg-rose-500/10 text-rose-400">
            <ShieldAlert className="h-6 w-6" />
          </div>
          <div className="font-mono text-xs font-bold tracking-wider text-rose-400 uppercase">
            HTTP {fatalError.status}
          </div>
          <h1 className="mt-1 text-xl font-bold text-white">Không thể truy cập phòng</h1>
          <p className="mt-2 text-sm text-slate-300">{fatalError.message}</p>
          <Link
            to="/"
            className="mt-6 inline-flex items-center gap-2 rounded-lg bg-slate-800 px-4 py-2.5 text-sm font-semibold text-slate-100 transition hover:bg-slate-700"
          >
            <ArrowLeft className="h-4 w-4" />
            <span>Quay về Trang chủ</span>
          </Link>
        </div>
      </div>
    )
  }

  if (!roomState?.room) {
    return null
  }

  const { room, members = [], my_member: myMember, held_intel: heldIntel = [] } = roomState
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
      <div className="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6">
        <div className="flex flex-wrap items-center justify-between gap-3">
          <Link
            to="/"
            className="inline-flex items-center gap-1.5 text-sm text-slate-400 transition hover:text-cyan-400"
          >
            <ArrowLeft className="h-4 w-4" />
            <span>Về sảnh chính</span>
          </Link>

          <span className="inline-flex items-center gap-2 rounded-full border border-amber-500/40 bg-amber-500/10 px-3 py-1 font-mono text-xs font-semibold text-amber-300">
            <Radio className="h-3.5 w-3.5 animate-pulse" />
            <span>SẢNH CHỜ ({members.length}/{room.required_players})</span>
          </span>
        </div>

        {/* Box thông tin đội + Mã mời */}
        <section className="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 sm:p-8">
          <div className="flex flex-col justify-between gap-6 md:flex-row md:items-center">
            <div>
              <div className="text-xs font-semibold tracking-wider text-slate-400 uppercase">
                Đội thi đấu
              </div>
              <h1 className="mt-1 text-2xl font-bold text-white sm:text-3xl">{room.team_name}</h1>
              <p className="mt-2 text-sm text-slate-400">
                Chia sẻ mã mời bên cạnh cho đồng đội để tự động ghép vào nhánh{' '}
                <span className="font-semibold text-violet-400">Backend</span>.
              </p>
            </div>

            <div className="rounded-xl border border-cyan-500/40 bg-slate-950/90 p-4 text-center md:min-w-[230px]">
              <div className="text-[11px] font-semibold tracking-wider text-slate-400 uppercase">
                Mã mời phòng
              </div>
              <div className="mt-1 font-mono text-3xl font-extrabold tracking-widest text-cyan-400">
                {room.join_code}
              </div>
              <button
                type="button"
                onClick={handleCopyJoinCode}
                className="mt-3 inline-flex w-full cursor-pointer items-center justify-center gap-1.5 rounded-lg border border-slate-700 bg-slate-900 px-3 py-1.5 text-xs font-medium text-slate-200 transition hover:border-cyan-500/50 hover:text-cyan-300"
              >
                {copied ? (
                  <>
                    <Check className="h-3.5 w-3.5 text-emerald-400" />
                    <span className="text-emerald-300">Đã sao chép mã</span>
                  </>
                ) : (
                  <>
                    <Copy className="h-3.5 w-3.5" />
                    <span>Sao chép mã mời</span>
                  </>
                )}
              </button>
            </div>
          </div>

          {/* 2 Slot thành viên */}
          <div className="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-2">
            {/* Slot Frontend */}
            <div className="rounded-xl border border-cyan-500/40 bg-cyan-500/5 p-5">
              <div className="mb-3 flex items-center justify-between">
                <span className="rounded border border-cyan-500/40 bg-cyan-500/15 px-2.5 py-0.5 font-mono text-xs font-bold text-cyan-300">
                  NHÁNH FRONTEND
                </span>
                <span className="text-xs font-medium text-slate-400">Chủ phòng (Host)</span>
              </div>
              {feMember ? (
                <div>
                  <div className="flex items-center gap-2 text-lg font-bold text-white">
                    <span>{feMember.user?.name}</span>
                    {Number(feMember.user_id) === Number(user?.id) && (
                      <span className="rounded bg-cyan-500/20 px-1.5 py-0.5 font-mono text-[10px] text-cyan-300">
                        BẠN
                      </span>
                    )}
                  </div>
                  <div className="mt-1 font-mono text-xs text-slate-400">{feMember.user?.email}</div>
                </div>
              ) : (
                <div className="text-sm text-slate-400">Đang chờ thành viên Frontend...</div>
              )}
            </div>

            {/* Slot Backend */}
            <div
              className={`rounded-xl border p-5 ${
                beMember
                  ? 'border-violet-500/40 bg-violet-500/5'
                  : 'border-dashed border-slate-700 bg-slate-950/50'
              }`}
            >
              <div className="mb-3 flex items-center justify-between">
                <span className="rounded border border-violet-500/40 bg-violet-500/15 px-2.5 py-0.5 font-mono text-xs font-bold text-violet-300">
                  NHÁNH BACKEND
                </span>
                <span className="text-xs font-medium text-slate-400">Đồng đội</span>
              </div>
              {beMember ? (
                <div>
                  <div className="flex items-center gap-2 text-lg font-bold text-white">
                    <span>{beMember.user?.name}</span>
                    {Number(beMember.user_id) === Number(user?.id) && (
                      <span className="rounded bg-violet-500/20 px-1.5 py-0.5 font-mono text-[10px] text-violet-300">
                        BẠN
                      </span>
                    )}
                  </div>
                  <div className="mt-1 font-mono text-xs text-slate-400">{beMember.user?.email}</div>
                </div>
              ) : (
                <div className="flex items-center gap-2.5 py-2 text-sm text-slate-400">
                  <Users className="h-4 w-4 animate-pulse text-violet-400" />
                  <span>Đang chờ đồng đội Backend nhập mã tham gia...</span>
                </div>
              )}
            </div>
          </div>

          {actionError && (
            <div className="mt-5 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-2.5 text-sm text-rose-300">
              {actionError}
            </div>
          )}

          {/* Hành động Start */}
          <div className="mt-6 border-t border-slate-800 pt-6">
            {isHost ? (
              <div className="flex flex-col items-center justify-between gap-4 sm:flex-row">
                <div className="text-sm text-slate-400">
                  {isFull
                    ? 'Đã đủ 2/2 thành viên! Sẵn sàng kích hoạt chiến dịch Operation Firewall.'
                    : 'Cần đủ 2/2 thành viên (Frontend & Backend) mới có thể bắt đầu.'}
                </div>
                <button
                  type="button"
                  disabled={!isFull || starting}
                  onClick={handleStartRoom}
                  className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-xl bg-emerald-500 px-6 py-3 text-sm font-bold text-slate-950 transition hover:bg-emerald-400 disabled:cursor-not-allowed disabled:bg-slate-800 disabled:text-slate-500 sm:w-auto"
                >
                  <Play className="h-4 w-4 fill-current" />
                  <span>{starting ? 'Đang khởi chạy...' : 'Bắt đầu Operation Firewall'}</span>
                </button>
              </div>
            ) : (
              <div className="flex items-center justify-center gap-2 rounded-xl border border-slate-800 bg-slate-950/70 px-4 py-3 text-sm text-slate-300">
                <span className="h-2.5 w-2.5 animate-ping rounded-full bg-violet-400" />
                <span>
                  Bạn đang ở nhánh <strong className="text-violet-300">Backend</strong>. Đang chờ Chủ
                  phòng bấm Bắt đầu...
                </span>
              </div>
            )}
          </div>
        </section>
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
      <div className="mx-auto max-w-4xl space-y-6 px-4 py-8 sm:px-6">
        <section
          className={`rounded-2xl border p-6 sm:p-8 ${
            isVictory
              ? 'border-emerald-500/40 bg-emerald-950/20 shadow-2xl shadow-emerald-950/20'
              : 'border-rose-500/40 bg-rose-950/20 shadow-2xl shadow-rose-950/20'
          }`}
        >
          <div className="text-center">
            <div
              className={`mx-auto mb-4 inline-flex h-16 w-16 items-center justify-center rounded-2xl border ${
                isVictory
                  ? 'border-emerald-400/50 bg-emerald-500/15 text-emerald-400'
                  : 'border-rose-400/50 bg-rose-500/15 text-rose-400'
              }`}
            >
              {isVictory ? <Trophy className="h-8 w-8" /> : <Skull className="h-8 w-8" />}
            </div>

            <div
              className={`font-mono text-xs font-bold tracking-widest uppercase ${
                isVictory ? 'text-emerald-400' : 'text-rose-400'
              }`}
            >
              {isVictory ? 'MISSION ACCOMPLISHED' : 'MISSION FAILED — TIME EXPIRED'}
            </div>

            <h1 className="mt-2 text-2xl font-extrabold text-white sm:text-3xl">
              {isVictory
                ? 'Chiến thắng! Gatekeeper Phantom đã bị hạ gục!'
                : 'Hết thời gian! Tường lửa chưa được khôi phục.'}
            </h1>

            <p className="mt-2 text-sm text-slate-300">
              Đội <span className="font-semibold text-white">{room.team_name}</span> · Mã phòng{' '}
              <span className="font-mono whitespace-nowrap text-cyan-400">{room.join_code}</span>
            </p>
          </div>

          {/* 3 chỉ số tổng kết */}
          <div className="mt-8 grid grid-cols-1 gap-4 sm:grid-cols-3">
            <div className="rounded-xl border border-slate-800 bg-slate-950/80 p-4 text-center">
              <div className="text-xs text-slate-400">Boss Gatekeeper Phantom</div>
              <div
                className={`mt-1 font-mono text-2xl font-bold ${
                  isVictory ? 'text-emerald-400' : 'text-rose-400'
                }`}
              >
                {room.boss_hp} / {room.boss_max_hp} HP
              </div>
            </div>

            <div className="rounded-xl border border-slate-800 bg-slate-950/80 p-4 text-center">
              <div className="text-xs text-slate-400">Thời gian còn lại</div>
              <div
                className={`mt-1 font-mono text-2xl font-bold ${
                  isVictory ? 'text-emerald-400' : 'text-rose-400'
                }`}
              >
                {formatClock(room.remaining_seconds)}
              </div>
            </div>

            <div className="rounded-xl border border-slate-800 bg-slate-950/80 p-4 text-center">
              <div className="text-xs text-slate-400">Tổng số lần trả lời sai</div>
              <div
                className={`mt-1 font-mono text-2xl font-bold ${
                  room.wrong_attempts > 0 ? 'text-rose-400' : 'text-slate-100'
                }`}
              >
                {room.wrong_attempts} lần
              </div>
            </div>
          </div>

          {/* Thành viên đội */}
          <div className="mt-6 flex flex-wrap items-center justify-center gap-3">
            {members.map((member) => {
              const meta = getBranchMeta(member.branch_code)
              return (
                <div
                  key={member.id}
                  className={`inline-flex items-center gap-2 rounded-lg border px-3 py-1.5 text-sm ${meta.badgeClass}`}
                >
                  <span className="font-mono text-xs font-bold uppercase">{meta.label}</span>
                  <span>·</span>
                  <span className="font-medium text-white">{member.user?.name}</span>
                </div>
              )
            })}
          </div>

          {/* Bảng tổng kết 3 ải */}
          <div className="mt-8 rounded-xl border border-slate-800 bg-slate-950/80 p-4 sm:p-5">
            <div className="mb-3 flex items-center justify-between">
              <h2 className="text-sm font-bold tracking-wider text-slate-300 uppercase">
                Tổng kết tiến độ 3 ải ({solvedCount}/{challenges.length})
              </h2>
            </div>

            <div className="divide-y divide-slate-800/80">
              {challenges.map((ch) => {
                const meta = getBranchMeta(ch.branch_code)
                const solved = ch.status === 'solved'
                return (
                  <div
                    key={ch.id}
                    className="flex flex-col justify-between gap-2 py-3 sm:flex-row sm:items-center"
                  >
                    <div className="flex items-center gap-3">
                      <span className="font-mono text-xs font-bold text-slate-300">{ch.code}</span>
                      <span
                        className={`rounded border px-2 py-0.5 font-mono text-[10px] font-bold uppercase ${meta.badgeClass}`}
                      >
                        {meta.label}
                      </span>
                      <span className="text-sm font-medium text-white">{ch.title}</span>
                    </div>

                    <div className="flex items-center gap-3 text-xs">
                      <span className="font-mono text-slate-400">{ch.attempts} lần thử</span>
                      {solved ? (
                        <span className="inline-flex items-center gap-1 rounded-md border border-emerald-500/40 bg-emerald-500/10 px-2.5 py-0.5 font-medium text-emerald-300">
                          <CheckCircle2 className="h-3.5 w-3.5" />
                          <span>{ch.solved_by?.name || 'Đã giải'}</span>
                        </span>
                      ) : (
                        <span className="inline-flex items-center gap-1 rounded-md border border-slate-700 bg-slate-800 px-2.5 py-0.5 text-slate-400">
                          Chưa hoàn thành
                        </span>
                      )}
                    </div>
                  </div>
                )
              })}
            </div>
          </div>

          <div className="mt-8 flex justify-center">
            <Link
              to="/"
              className="inline-flex items-center gap-2 rounded-xl bg-cyan-500 px-6 py-3 text-sm font-bold text-slate-950 transition hover:bg-cyan-400"
            >
              <Trophy className="h-4 w-4" />
              <span>{isVictory ? 'Về Trang chủ & Xem Bảng xếp hạng' : 'Về Trang chủ'}</span>
            </Link>
          </div>
        </section>
      </div>
    )
  }

  // =========================================================================
  // TRẠNG THÁI 4: PLAYING (Đấu trường 3 ải Operation Firewall)
  // =========================================================================
  const bossChallenge = challenges.find((c) => c.branch_code === 'boss')
  const isBossUnlocked = bossChallenge?.status === 'unlocked'
  const isUrgent = displaySeconds < 180
  const bossHpPercent = Math.max(
    0,
    Math.min(100, Math.round(((room.boss_hp || 0) / (room.boss_max_hp || 100)) * 100))
  )

  return (
    <div className="mx-auto max-w-6xl space-y-6 px-4 py-6 sm:px-6">
      {/* Thanh trạng thái War Room trên cùng */}
      <section className="rounded-2xl border border-slate-800 bg-slate-900/85 p-4 sm:p-5">
        <div className="flex flex-col justify-between gap-4 lg:flex-row lg:items-center">
          <div className="space-y-1.5">
            <div className="flex flex-wrap items-center gap-2">
              <span className="font-mono text-xs font-semibold text-slate-400">
                #{room.join_code}
              </span>
              <span
                className={`rounded border px-2 py-0.5 font-mono text-xs font-bold uppercase ${myBranchMeta.badgeClass}`}
              >
                Nhánh của bạn: {myBranchMeta.label}
              </span>
              <span className="inline-flex items-center gap-1 rounded border border-slate-700 bg-slate-950 px-2 py-0.5 font-mono text-xs text-slate-300">
                <Users className="h-3 w-3 text-emerald-400" />
                {members.length}/{room.required_players}
              </span>
            </div>
            <h1 className="text-xl font-bold text-white sm:text-2xl">{room.team_name}</h1>
          </div>

          <div className="flex flex-wrap items-center gap-3">
            {/* Bộ đếm sai */}
            <div className="rounded-xl border border-slate-800 bg-slate-950/90 px-4 py-2 text-center">
              <div className="text-[11px] font-medium text-slate-400">Sai (-30s/lần)</div>
              <div
                className={`font-mono text-lg font-bold ${
                  room.wrong_attempts > 0 ? 'text-rose-400' : 'text-slate-200'
                }`}
              >
                {room.wrong_attempts}
              </div>
            </div>

            {/* Đồng hồ đếm ngược chung */}
            <div
              className={`flex items-center gap-3 rounded-xl border px-4 py-2 transition ${
                penaltyFlash
                  ? 'animate-penalty-flash border-rose-500 bg-rose-950/60 text-rose-300'
                  : isUrgent
                    ? 'animate-urgent-pulse border-rose-500/60 bg-rose-950/40 text-rose-400'
                    : 'border-cyan-500/40 bg-slate-950/90 text-cyan-300'
              }`}
            >
              <Clock className="h-5 w-5 shrink-0" />
              <div>
                <div className="text-[10px] font-semibold tracking-wider uppercase opacity-80">
                  Đồng hồ chung
                </div>
                <div className="font-mono text-2xl font-extrabold tracking-wider sm:text-3xl">
                  {formatClock(displaySeconds)}
                </div>
              </div>
            </div>
          </div>
        </div>
      </section>

      {/* Banner phản hồi kết quả nộp */}
      {feedback && (
        <div
          className={`flex items-center justify-between gap-3 rounded-xl border px-4 py-3 text-sm ${
            feedback.type === 'success'
              ? 'border-emerald-500/40 bg-emerald-500/10 text-emerald-200'
              : 'border-rose-500/50 bg-rose-500/15 text-rose-200'
          }`}
        >
          <div className="flex items-center gap-2.5">
            {feedback.type === 'success' ? (
              <CheckCircle2 className="h-5 w-5 shrink-0 text-emerald-400" />
            ) : (
              <AlertTriangle className="h-5 w-5 shrink-0 text-rose-400" />
            )}
            <span className="font-medium">{feedback.message}</span>
          </div>
          <button
            type="button"
            onClick={() => setFeedback(null)}
            className="cursor-pointer rounded p-1 text-slate-400 hover:bg-slate-800 hover:text-white"
            aria-label="Đóng thông báo"
          >
            <X className="h-4 w-4" />
          </button>
        </div>
      )}

      {/* Khung Boss Gatekeeper Phantom khi BOSS-FINAL đã mở khóa */}
      {isBossUnlocked && (
        <section className="rounded-2xl border border-rose-500/60 bg-gradient-to-r from-rose-950/50 via-slate-900/90 to-rose-950/40 p-5 shadow-lg shadow-rose-950/30">
          <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
            <div className="flex-1 space-y-2.5">
              <div className="flex flex-wrap items-center gap-2">
                <span className="inline-flex items-center gap-1.5 rounded border border-rose-500/50 bg-rose-500/20 px-2.5 py-0.5 font-mono text-xs font-bold text-rose-300">
                  <Flame className="h-3.5 w-3.5" />
                  BOSS FINAL UNLOCKED
                </span>
                <span className="text-xs text-rose-200/80">
                  Cả Frontend &amp; Backend đều có thể nhập đòn kết liễu
                </span>
              </div>

              <div className="flex items-baseline justify-between gap-4">
                <h2 className="flex items-center gap-2 text-xl font-extrabold text-white">
                  <Swords className="h-5 w-5 text-rose-400" />
                  <span>Gatekeeper Phantom</span>
                </h2>
                <span className="font-mono text-sm font-bold text-rose-300">
                  {room.boss_hp} / {room.boss_max_hp} HP
                </span>
              </div>

              <div className="h-3 w-full overflow-hidden rounded-full border border-rose-500/40 bg-slate-950">
                <div
                  className="h-full bg-gradient-to-r from-rose-600 to-rose-400 transition-all duration-500"
                  style={{ width: `${bossHpPercent}%` }}
                />
              </div>
            </div>

            <button
              type="button"
              onClick={() => openChallengeModal(bossChallenge)}
              className="inline-flex cursor-pointer items-center justify-center gap-2 rounded-xl bg-rose-500 px-5 py-3 text-sm font-bold text-white shadow-lg shadow-rose-950/50 transition hover:bg-rose-400 md:shrink-0"
            >
              <Swords className="h-4 w-4" />
              <span>Nhập mã kết liễu Boss</span>
            </button>
          </div>
        </section>
      )}

      {/* Bố cục chính 2 cột: Hộp Dữ kiện (trái) + Bản đồ 3 ải (phải) */}
      <div className="grid grid-cols-1 gap-6 lg:grid-cols-12">
        {/* Hộp Dữ kiện giữ cho đồng đội (held_intel) */}
        <section className="lg:col-span-5">
          <div className="rounded-2xl border border-amber-500/30 bg-slate-900/85 p-5">
            <div className="mb-4 flex items-start gap-3">
              <div className="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-amber-500/40 bg-amber-500/10 text-amber-400">
                <Eye className="h-5 w-5" />
              </div>
              <div>
                <h2 className="text-base font-bold text-white">Dữ kiện giữ cho đồng đội</h2>
                <p className="mt-0.5 text-xs text-slate-400">
                  Chỉ màn hình của bạn thấy nội dung này. Hãy đọc/trao đổi cho đồng đội giải ải!
                </p>
              </div>
            </div>

            {heldIntel.length === 0 ? (
              <div className="rounded-xl border border-dashed border-slate-800 bg-slate-950/60 p-4 text-center text-xs text-slate-400">
                Hiện chưa có manh mối chéo nào đang mở cần chuyển tiếp.
              </div>
            ) : (
              <div className="space-y-3.5">
                {heldIntel.map((item) => {
                  const targetMeta = getBranchMeta(item.target_branch)
                  return (
                    <div
                      key={item.challenge_id}
                      className="rounded-xl border border-slate-800 bg-slate-950/90 p-3.5"
                    >
                      <div className="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <span className="font-mono text-xs font-bold text-amber-300">
                          Cho ải {item.challenge_code}
                        </span>
                        <span
                          className={`rounded border px-2 py-0.5 font-mono text-[10px] font-bold uppercase ${targetMeta.badgeClass}`}
                        >
                          Đích: {targetMeta.label}
                        </span>
                      </div>
                      <div className="mb-2 text-xs font-medium text-slate-300">
                        {item.challenge_title}
                      </div>
                      <pre className="overflow-x-auto rounded-lg border border-slate-800/90 bg-slate-900/80 p-3 font-mono text-xs leading-relaxed whitespace-pre-wrap text-cyan-200">
                        {item.content}
                      </pre>
                    </div>
                  )
                })}
              </div>
            )}
          </div>
        </section>

        {/* Bản đồ 3 ải (FE-1, BE-1, BOSS-FINAL) */}
        <section className="space-y-4 lg:col-span-7">
          <div className="flex items-center justify-between">
            <h2 className="text-base font-bold text-white">Bản đồ 3 ải Operation Firewall</h2>
            <span className="font-mono text-xs text-slate-400">
              Hoàn thành: {challenges.filter((c) => c.status === 'solved').length}/{challenges.length}
            </span>
          </div>

          <div className="space-y-4">
            {challenges.map((ch) => {
              const meta = getBranchMeta(ch.branch_code)
              const isLocked = ch.status === 'locked'
              const isSolved = ch.status === 'solved'
              const canSolve = ch.branch_code === 'boss' || ch.branch_code === myBranch

              return (
                <div
                  key={ch.id}
                  className={`rounded-2xl border p-5 transition ${
                    isSolved
                      ? 'border-emerald-500/40 bg-emerald-950/15'
                      : isLocked
                        ? 'border-slate-800 bg-slate-900/40 opacity-75'
                        : `${meta.borderClass} bg-slate-900/85 shadow-lg`
                  }`}
                >
                  <div className="flex flex-col justify-between gap-4 sm:flex-row sm:items-start">
                    <div className="space-y-2">
                      <div className="flex flex-wrap items-center gap-2">
                        <span className="rounded bg-slate-950 px-2 py-0.5 font-mono text-xs font-bold text-slate-200">
                          {ch.code}
                        </span>
                        <span
                          className={`rounded border px-2 py-0.5 font-mono text-[10px] font-bold uppercase ${meta.badgeClass}`}
                        >
                          {meta.label}
                        </span>
                        <span className="text-xs text-slate-400">{ch.topic}</span>
                      </div>

                      <h3 className="text-lg font-bold text-white">{ch.title}</h3>

                      {isLocked && ch.prerequisite_codes?.length > 0 && (
                        <div className="inline-flex items-center gap-1.5 rounded-md border border-slate-700 bg-slate-950 px-2.5 py-1 text-xs text-slate-400">
                          <Lock className="h-3.5 w-3.5 text-slate-500" />
                          <span>
                            Cần giải xong:{' '}
                            <strong className="font-mono text-slate-200">
                              {ch.prerequisite_codes.join(' & ')}
                            </strong>
                          </span>
                        </div>
                      )}

                      {isSolved && (
                        <div className="flex flex-wrap items-center gap-2 text-xs text-emerald-300">
                          <CheckCircle2 className="h-4 w-4 text-emerald-400" />
                          <span>
                            Đã giải bởi <strong>{ch.solved_by?.name || 'Thành viên'}</strong>
                          </span>
                          <span className="font-mono text-slate-400">
                            · {ch.attempts} lần thử
                          </span>
                        </div>
                      )}
                    </div>

                    <div className="shrink-0">
                      {isLocked ? (
                        <span className="inline-flex items-center gap-1.5 rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 font-mono text-xs font-semibold text-slate-400">
                          <Lock className="h-3.5 w-3.5" />
                          Đang khóa
                        </span>
                      ) : isSolved ? (
                        <span className="inline-flex items-center gap-1.5 rounded-lg border border-emerald-500/40 bg-emerald-500/10 px-3 py-2 font-mono text-xs font-semibold text-emerald-300">
                          <CheckCircle2 className="h-3.5 w-3.5" />
                          Hoàn thành
                        </span>
                      ) : canSolve ? (
                        <button
                          type="button"
                          onClick={() => openChallengeModal(ch)}
                          className={`inline-flex cursor-pointer items-center gap-2 rounded-xl px-4 py-2.5 text-sm font-bold transition ${meta.buttonClass}`}
                        >
                          {ch.branch_code === 'boss' ? (
                            <>
                              <Swords className="h-4 w-4" />
                              <span>Hạ Boss</span>
                            </>
                          ) : (
                            <>
                              <Unlock className="h-4 w-4" />
                              <span>Mở giải đề</span>
                            </>
                          )}
                        </button>
                      ) : (
                        <div className="rounded-lg border border-slate-700 bg-slate-950 px-3 py-2 text-xs text-slate-400">
                          Ải của đồng đội{' '}
                          <span className={`font-semibold ${meta.accentText}`}>{meta.label}</span>
                        </div>
                      )}
                    </div>
                  </div>
                </div>
              )
            })}
          </div>
        </section>
      </div>

      {/* Modal giải đề */}
      {activeChallenge && (
        <div
          className="fixed inset-0 z-50 flex items-center justify-center bg-slate-950/80 p-4 backdrop-blur-sm"
          role="dialog"
          aria-modal="true"
        >
          <div className="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-2xl border border-slate-700 bg-slate-900 p-6 shadow-2xl">
            <div className="mb-4 flex items-start justify-between gap-4">
              <div>
                <div className="flex flex-wrap items-center gap-2">
                  <span className="rounded bg-slate-950 px-2 py-0.5 font-mono text-xs font-bold text-slate-200">
                    {activeChallenge.code}
                  </span>
                  <span
                    className={`rounded border px-2 py-0.5 font-mono text-[10px] font-bold uppercase ${
                      getBranchMeta(activeChallenge.branch_code).badgeClass
                    }`}
                  >
                    {getBranchMeta(activeChallenge.branch_code).label}
                  </span>
                  <span className="text-xs text-slate-400">{activeChallenge.topic}</span>
                </div>
                <h2 className="mt-2 text-xl font-bold text-white">{activeChallenge.title}</h2>
              </div>

              <button
                type="button"
                onClick={closeChallengeModal}
                disabled={submitting}
                className="cursor-pointer rounded-lg p-1.5 text-slate-400 transition hover:bg-slate-800 hover:text-white"
                aria-label="Đóng cửa sổ"
              >
                <X className="h-5 w-5" />
              </button>
            </div>

            <div className="rounded-xl border border-slate-800 bg-slate-950/90 p-4 text-sm leading-relaxed whitespace-pre-wrap text-slate-200">
              {activeChallenge.prompt}
            </div>

            {/* Gợi ý miễn phí */}
            {activeChallenge.hint && (
              <div className="mt-4">
                <button
                  type="button"
                  onClick={() => setShowHint((v) => !v)}
                  className="inline-flex cursor-pointer items-center gap-1.5 text-xs font-semibold text-amber-300 hover:text-amber-200"
                >
                  <HelpCircle className="h-4 w-4" />
                  <span>{showHint ? 'Ẩn gợi ý miễn phí' : 'Xem gợi ý miễn phí'}</span>
                </button>
                {showHint && (
                  <div className="mt-2 flex items-start gap-2 rounded-lg border border-amber-500/30 bg-amber-500/10 px-3.5 py-2.5 text-xs text-amber-200">
                    <Sparkles className="mt-0.5 h-4 w-4 shrink-0 text-amber-400" />
                    <span>{activeChallenge.hint}</span>
                  </div>
                )}
              </div>
            )}

            {modalError && (
              <div className="mt-4 flex items-start gap-2 rounded-lg border border-rose-500/50 bg-rose-500/15 px-3.5 py-2.5 text-sm text-rose-200">
                <AlertTriangle className="mt-0.5 h-4 w-4 shrink-0 text-rose-400" />
                <span>{modalError}</span>
              </div>
            )}

            <form onSubmit={handleSubmitChallenge} className="mt-5 space-y-4">
              {activeChallenge.question_type === 'mcq' && Array.isArray(activeChallenge.options) ? (
                <div className="space-y-2.5">
                  {activeChallenge.options.map((opt) => {
                    const selected = answerInput === opt.key
                    return (
                      <label
                        key={opt.key}
                        className={`flex cursor-pointer items-start gap-3 rounded-xl border p-3.5 text-sm transition ${
                          selected
                            ? 'border-cyan-400 bg-cyan-500/15 text-white'
                            : 'border-slate-800 bg-slate-950/70 text-slate-300 hover:border-slate-700'
                        }`}
                      >
                        <input
                          type="radio"
                          name="mcq-answer"
                          value={opt.key}
                          checked={selected}
                          onChange={(e) => setAnswerInput(e.target.value)}
                          className="mt-1 accent-cyan-400"
                        />
                        <div>
                          <span className="mr-2 font-mono font-bold text-cyan-400">{opt.key}.</span>
                          <span>{opt.label}</span>
                        </div>
                      </label>
                    )
                  })}
                </div>
              ) : (
                <div>
                  <label
                    htmlFor="flag-answer"
                    className="mb-1.5 flex items-center gap-1.5 text-xs font-semibold tracking-wider text-slate-400 uppercase"
                  >
                    <KeyRound className="h-3.5 w-3.5 text-cyan-400" />
                    <span>Nhập đáp án / Flag</span>
                  </label>
                  <input
                    id="flag-answer"
                    type="text"
                    autoFocus
                    value={answerInput}
                    onChange={(e) => setAnswerInput(e.target.value)}
                    placeholder="Nhập chuỗi đáp án..."
                    className="w-full rounded-xl border border-slate-700 bg-slate-950 px-4 py-3 font-mono text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400"
                  />
                </div>
              )}

              <div className="flex flex-wrap items-center justify-between gap-3 border-t border-slate-800 pt-4">
                <span className="text-xs text-slate-400">
                  Trả lời sai sẽ trừ <strong className="font-mono text-rose-400">-30s</strong> của cả
                  đội.
                </span>

                <div className="flex items-center gap-2.5">
                  <button
                    type="button"
                    disabled={submitting}
                    onClick={closeChallengeModal}
                    className="cursor-pointer rounded-lg border border-slate-700 bg-slate-800 px-4 py-2 text-sm font-medium text-slate-200 transition hover:bg-slate-700"
                  >
                    Hủy
                  </button>
                  <button
                    type="submit"
                    disabled={submitting || !answerInput.trim()}
                    className={`cursor-pointer rounded-lg px-5 py-2 text-sm font-bold transition disabled:cursor-not-allowed disabled:opacity-50 ${
                      getBranchMeta(activeChallenge.branch_code).buttonClass
                    }`}
                  >
                    {submitting ? 'Đang kiểm tra...' : 'Gửi đáp án'}
                  </button>
                </div>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  )
}
