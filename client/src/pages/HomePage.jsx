import {
  AlertCircle,
  ArrowRight,
  Clock,
  LogIn,
  PlusCircle,
  RefreshCw,
  ShieldAlert,
  Trophy,
  Users,
} from 'lucide-react'
import { useCallback, useEffect, useState } from 'react'
import { useNavigate } from 'react-router-dom'
import { createRoom, getApiErrorMessage, getLeaderboard, joinRoom } from '../api/client'

function formatDuration(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

export default function HomePage() {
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
      return
    }

    setCreating(true)
    try {
      const data = await createRoom(trimmed)
      navigate(`/rooms/${data.room.join_code}`)
    } catch (err) {
      setCreateError(getApiErrorMessage(err, 'Không thể tạo phòng mới.'))
    } finally {
      setCreating(false)
    }
  }

  const handleJoinRoom = async (e) => {
    e.preventDefault()
    setJoinError('')

    const normalized = joinCode.trim().toUpperCase()
    if (!normalized) {
      setJoinError('Vui lòng nhập mã mời phòng (vd: HM-XXXX).')
      return
    }

    setJoining(true)
    try {
      const data = await joinRoom(normalized)
      navigate(`/rooms/${data.room.join_code}`)
    } catch (err) {
      setJoinError(getApiErrorMessage(err, 'Không thể tham gia phòng.'))
    } finally {
      setJoining(false)
    }
  }

  return (
    <div className="mx-auto max-w-6xl space-y-8 px-4 py-8 sm:px-6">
      {/* Header giới thiệu ngắn */}
      <section className="rounded-2xl border border-slate-800 bg-slate-900/75 p-6 backdrop-blur">
        <div className="flex flex-col justify-between gap-4 md:flex-row md:items-center">
          <div>
            <div className="mb-2 inline-flex items-center gap-2 rounded-full border border-cyan-500/30 bg-cyan-500/10 px-3 py-1 font-mono text-xs font-semibold text-cyan-300">
              <span>SCENARIO: OPERATION FIREWALL</span>
            </div>
            <h1 className="text-2xl font-bold tracking-tight text-white sm:text-3xl">
              Sảnh Tác Chiến Co-op 2 Người
            </h1>
            <p className="mt-1.5 max-w-2xl text-sm text-slate-400">
              Trao đổi dữ kiện bất đối xứng giữa nhánh{' '}
              <span className="font-semibold text-cyan-400">Frontend</span> và{' '}
              <span className="font-semibold text-violet-400">Backend</span> trong{' '}
              <span className="font-mono text-slate-200">10:00</span> (trả lời sai phạt{' '}
              <span className="font-mono text-rose-400">-30s</span>) để mở khóa và hạ gục Boss{' '}
              <span className="font-semibold text-rose-400">Gatekeeper Phantom</span>.
            </p>
          </div>

          <div className="grid grid-cols-3 gap-2.5 text-center sm:shrink-0">
            <div className="rounded-xl border border-slate-800 bg-slate-950/80 px-3 py-2.5">
              <div className="font-mono text-lg font-bold text-cyan-400">2P</div>
              <div className="text-[11px] text-slate-400">FE + BE</div>
            </div>
            <div className="rounded-xl border border-slate-800 bg-slate-950/80 px-3 py-2.5">
              <div className="font-mono text-lg font-bold text-slate-100">10:00</div>
              <div className="text-[11px] text-slate-400">Giới hạn</div>
            </div>
            <div className="rounded-xl border border-slate-800 bg-slate-950/80 px-3 py-2.5">
              <div className="font-mono text-lg font-bold text-rose-400">-30s</div>
              <div className="text-[11px] text-slate-400">Mỗi lần sai</div>
            </div>
          </div>
        </div>
      </section>

      {/* Tạo phòng & Tham gia phòng */}
      <section className="grid grid-cols-1 gap-6 md:grid-cols-2">
        {/* Tạo phòng */}
        <div className="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-lg shadow-cyan-950/10">
          <div className="mb-4 flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-xl border border-cyan-500/40 bg-cyan-500/10 text-cyan-400">
              <PlusCircle className="h-5 w-5" />
            </div>
            <div>
              <h2 className="text-lg font-bold text-white">Tạo phòng mới</h2>
              <p className="text-xs text-slate-400">
                Chủ phòng tự động nhận nhánh{' '}
                <span className="font-semibold text-cyan-400">Frontend</span>
              </p>
            </div>
          </div>

          {createError && (
            <div className="mb-4 flex items-start gap-2 rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-sm text-rose-300">
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-400" />
              <span>{createError}</span>
            </div>
          )}

          <form onSubmit={handleCreateRoom} className="space-y-4">
            <div>
              <label htmlFor="team-name" className="mb-1.5 block text-sm font-medium text-slate-300">
                Tên đội thi đấu
              </label>
              <input
                id="team-name"
                type="text"
                maxLength={120}
                value={teamName}
                onChange={(e) => setTeamName(e.target.value)}
                placeholder="VD: Cyber Falcons"
                className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2.5 text-sm text-slate-100 placeholder-slate-500 outline-none transition focus:border-cyan-400 focus:ring-1 focus:ring-cyan-400"
              />
            </div>

            <button
              type="submit"
              disabled={creating}
              className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-cyan-500 px-4 py-2.5 text-sm font-semibold text-slate-950 transition hover:bg-cyan-400 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span>{creating ? 'Đang khởi tạo phòng...' : 'Tạo phòng & Nhận mã mời'}</span>
              <ArrowRight className="h-4 w-4" />
            </button>
          </form>
        </div>

        {/* Tham gia phòng */}
        <div className="rounded-2xl border border-slate-800 bg-slate-900/80 p-6 shadow-lg shadow-violet-950/10">
          <div className="mb-4 flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-xl border border-violet-500/40 bg-violet-500/10 text-violet-400">
              <LogIn className="h-5 w-5" />
            </div>
            <div>
              <h2 className="text-lg font-bold text-white">Tham gia phòng</h2>
              <p className="text-xs text-slate-400">
                Đồng đội vào sau tự động nhận nhánh{' '}
                <span className="font-semibold text-violet-400">Backend</span>
              </p>
            </div>
          </div>

          {joinError && (
            <div className="mb-4 flex items-start gap-2 rounded-lg border border-rose-500/40 bg-rose-500/10 px-3 py-2 text-sm text-rose-300">
              <AlertCircle className="mt-0.5 h-4 w-4 shrink-0 text-rose-400" />
              <span>{joinError}</span>
            </div>
          )}

          <form onSubmit={handleJoinRoom} className="space-y-4">
            <div>
              <label htmlFor="join-code" className="mb-1.5 block text-sm font-medium text-slate-300">
                Mã mời phòng
              </label>
              <input
                id="join-code"
                type="text"
                maxLength={10}
                value={joinCode}
                onChange={(e) => setJoinCode(e.target.value.toUpperCase())}
                placeholder="VD: HM-A1B2"
                className="w-full rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2.5 font-mono text-sm tracking-wider text-slate-100 uppercase placeholder-slate-500 outline-none transition focus:border-violet-400 focus:ring-1 focus:ring-violet-400"
              />
            </div>

            <button
              type="submit"
              disabled={joining}
              className="inline-flex w-full cursor-pointer items-center justify-center gap-2 rounded-lg bg-violet-500 px-4 py-2.5 text-sm font-semibold text-white transition hover:bg-violet-400 disabled:cursor-not-allowed disabled:opacity-60"
            >
              <span>{joining ? 'Đang kiểm tra mã phòng...' : 'Vào phòng tác chiến'}</span>
              <ArrowRight className="h-4 w-4" />
            </button>
          </form>
        </div>
      </section>

      {/* Bảng xếp hạng */}
      <section className="rounded-2xl border border-slate-800 bg-slate-900/80 p-6">
        <div className="mb-5 flex flex-wrap items-center justify-between gap-3">
          <div className="flex items-center gap-3">
            <div className="flex h-10 w-10 items-center justify-center rounded-xl border border-emerald-500/30 bg-emerald-500/10 text-emerald-400">
              <Trophy className="h-5 w-5" />
            </div>
            <div>
              <h2 className="text-lg font-bold text-white">Bảng xếp hạng Operation Firewall</h2>
              <p className="text-xs text-slate-400">
                Xếp theo thời gian còn lại cao nhất và ít lần trả lời sai nhất
              </p>
            </div>
          </div>

          <button
            type="button"
            onClick={fetchLeaderboard}
            disabled={lbLoading}
            className="inline-flex cursor-pointer items-center gap-2 rounded-lg border border-slate-700 bg-slate-950 px-3.5 py-2 text-xs font-semibold text-slate-200 transition hover:border-cyan-500/50 hover:text-cyan-300 disabled:opacity-60"
          >
            <RefreshCw className={`h-3.5 w-3.5 ${lbLoading ? 'animate-spin text-cyan-400' : ''}`} />
            <span>Làm mới BXH</span>
          </button>
        </div>

        {lbError && (
          <div className="mb-4 flex items-center gap-2 rounded-lg border border-rose-500/40 bg-rose-500/10 px-4 py-3 text-sm text-rose-300">
            <AlertCircle className="h-4 w-4 shrink-0 text-rose-400" />
            <span>{lbError}</span>
          </div>
        )}

        {lbLoading && leaderboard.length === 0 ? (
          <div className="py-10 text-center font-mono text-sm text-slate-400">
            Đang tải bảng xếp hạng...
          </div>
        ) : leaderboard.length === 0 ? (
          <div className="rounded-xl border border-dashed border-slate-800 bg-slate-950/50 py-10 text-center text-sm text-slate-400">
            Chưa có đội nào hoàn thành chiến dịch Operation Firewall. Hãy là đội đầu tiên!
          </div>
        ) : (
          <div className="overflow-x-auto">
            <table className="w-full border-collapse text-left text-sm">
              <thead>
                <tr className="border-b border-slate-800 text-xs font-semibold tracking-wider text-slate-400 uppercase">
                  <th className="py-3 pr-4">Hạng</th>
                  <th className="py-3 pr-4">Đội / Mã phòng</th>
                  <th className="py-3 pr-4">Thành viên (FE / BE)</th>
                  <th className="py-3 pr-4 text-right">Còn lại</th>
                  <th className="py-3 text-right">Số lần sai</th>
                </tr>
              </thead>
              <tbody className="divide-y divide-slate-800/70">
                {leaderboard.map((row) => {
                  const rankColor =
                    row.rank === 1
                      ? 'border-amber-400/50 bg-amber-400/15 text-amber-300'
                      : row.rank === 2
                        ? 'border-slate-400/40 bg-slate-400/10 text-slate-200'
                        : row.rank === 3
                          ? 'border-orange-500/40 bg-orange-500/10 text-orange-300'
                          : 'border-slate-700 bg-slate-800/60 text-slate-400'

                  return (
                    <tr key={row.id} className="transition hover:bg-slate-800/35">
                      <td className="py-3.5 pr-4">
                        <span
                          className={`inline-flex min-w-[2.25rem] items-center justify-center rounded-md border px-2 py-0.5 font-mono text-xs font-bold ${rankColor}`}
                        >
                          #{row.rank}
                        </span>
                      </td>
                      <td className="py-3.5 pr-4">
                        <div className="font-semibold text-white">{row.team_name}</div>
                        <div className="font-mono text-xs text-slate-400">{row.join_code}</div>
                      </td>
                      <td className="py-3.5 pr-4">
                        <div className="flex flex-wrap gap-1.5">
                          {(row.members || []).map((member) => {
                            const isFe = member.branch_code === 'frontend'
                            const memberName = member.name || member.user?.name || 'Thành viên'
                            return (
                              <span
                                key={member.id}
                                className={`inline-flex items-center gap-1.5 rounded-md border px-2 py-0.5 text-xs ${
                                  isFe
                                    ? 'border-cyan-500/30 bg-cyan-500/10 text-cyan-300'
                                    : 'border-violet-500/30 bg-violet-500/10 text-violet-300'
                                }`}
                              >
                                <Users className="h-3 w-3 opacity-80" />
                                <span className="font-mono text-[10px] font-bold uppercase">
                                  {isFe ? 'FE' : 'BE'}
                                </span>
                                <span>{memberName}</span>
                              </span>
                            )
                          })}
                        </div>
                      </td>
                      <td className="py-3.5 pr-4 text-right">
                        <span className="inline-flex items-center gap-1 font-mono font-bold text-emerald-400">
                          <Clock className="h-3.5 w-3.5" />
                          {formatDuration(row.remaining_seconds)}
                        </span>
                      </td>
                      <td className="py-3.5 text-right">
                        <span
                          className={`inline-flex items-center gap-1 font-mono font-semibold ${
                            row.wrong_attempts > 0 ? 'text-rose-400' : 'text-slate-400'
                          }`}
                        >
                          {row.wrong_attempts > 0 && <ShieldAlert className="h-3.5 w-3.5" />}
                          {row.wrong_attempts}
                        </span>
                      </td>
                    </tr>
                  )
                })}
              </tbody>
            </table>
          </div>
        )}
      </section>
    </div>
  )
}
