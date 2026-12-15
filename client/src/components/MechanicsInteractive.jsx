import { useState } from 'react'

const INTEL_PRESETS = {
  frontend: [
    {
      id: 'l1',
      chip: 'Lớp 1 · CORS',
      q: 'Bên Backend thấy config/cors.php cấu hình gì bị lỗi vậy?',
      a: "Manh mối Lớp 1 (từ BE): allowed_origins đang là '*' trong khi supports_credentials bật true.",
      src: 'FW-L1 · held_intel.backend',
    },
    {
      id: 'l3',
      chip: 'Lớp 3 · Tunnel',
      q: 'Mã X-Tunnel-Gate trong log Nginx bên Backend là gì?',
      a: 'Manh mối Lớp 3 (từ BE): log nginx-ingress ghi X-Tunnel-Gate: PROXY-5409.',
      src: 'FW-L3 · held_intel.backend',
    },
    {
      id: 'l4',
      chip: 'Lớp 4 · Mảnh Boss',
      q: 'Mình giữ mảnh FE, bên Backend giữ mảnh nào của Lớp 4?',
      a: 'Manh mối Lớp 4 (từ BE): mảnh Backend là LOCK84. Ghép KILL-<FE>-LOCK84 để kết liễu!',
      src: 'FW-L4 · held_intel.backend',
    },
  ],
  backend: [
    {
      id: 'l2',
      chip: 'Lớp 2 · Header',
      q: 'Bên Frontend đang gửi Bearer token qua HTTP header nào?',
      a: 'Manh mối Lớp 2 (từ FE): interceptor gắn config.headers.Authorization = Bearer <token>.',
      src: 'FW-L2 · held_intel.frontend',
    },
    {
      id: 'l4',
      chip: 'Lớp 4 · Mảnh Boss',
      q: 'Mình giữ mảnh BE, bên Frontend giữ mảnh nào của Lớp 4?',
      a: 'Manh mối Lớp 4 (từ FE): mảnh Frontend là CYBER404. Ghép KILL-CYBER404-<BE>!',
      src: 'FW-L4 · held_intel.frontend',
    },
  ],
}

const PIPELINE_LAYERS = [
  {
    layer: 1,
    code: 'Lớp 1 · FE',
    clue: 'cors.php (-25 HP)',
    icon: '/assets/icons/react.svg',
    owner: 'Frontend',
  },
  {
    layer: 2,
    code: 'Lớp 2 · BE',
    clue: 'Bearer (-25 HP)',
    icon: '/assets/icons/laravel.svg',
    owner: 'Backend',
  },
  {
    layer: 3,
    code: 'Lớp 3 · FE',
    clue: 'Tunnel (-25 HP)',
    icon: '/assets/icons/react.svg',
    owner: 'Frontend',
  },
  {
    layer: 4,
    code: 'Lớp 4 · BOSS',
    clue: 'Dual-Key (-25 HP)',
    icon: '/assets/icons/mysql.svg',
    owner: 'FE + BE',
  },
]

const SECURITY_RULES = [
  { key: 'hidden', label: 'Ẩn đáp án JSON', sub: 'Model $hidden · correct_answer' },
  { key: 'lock', label: 'Khóa dòng vào phòng', sub: 'lockForUpdate()' },
  { key: 'branch', label: 'Chặn giải hộ nhánh', sub: 'HTTP 403 sai branch_code' },
  { key: 'seq', label: 'Khóa tuần tự 4 lớp', sub: 'HTTP 422 chống nhảy cóc' },
]

function formatClock(totalSeconds) {
  const safe = Math.max(0, Number(totalSeconds) || 0)
  const mins = Math.floor(safe / 60)
  const secs = safe % 60
  return `${String(mins).padStart(2, '0')}:${String(secs).padStart(2, '0')}`
}

function resolveReply(perspective, rawText) {
  const q = rawText.toLowerCase()
  const presets = INTEL_PRESETS[perspective]
  if (q.includes('cors') || q.includes('lớp 1') || q.includes('origin')) {
    return INTEL_PRESETS.frontend[0]
  }
  if (q.includes('header') || q.includes('token') || q.includes('auth') || q.includes('lớp 2')) {
    return INTEL_PRESETS.backend[0]
  }
  if (q.includes('tunnel') || q.includes('proxy') || q.includes('lớp 3')) {
    return INTEL_PRESETS.frontend[1]
  }
  if (q.includes('boss') || q.includes('kill') || q.includes('mảnh') || q.includes('lớp 4')) {
    return presets[presets.length - 1]
  }
  return presets[0]
}

export default function MechanicsInteractive() {
  // Card 1: Asymmetric held_intel chat
  const [perspective, setPerspective] = useState('frontend')
  const [chatInput, setChatInput] = useState('')
  const [chatLog, setChatLog] = useState([
    {
      id: 'init',
      q: INTEL_PRESETS.frontend[0].q,
      a: INTEL_PRESETS.frontend[0].a,
      src: INTEL_PRESETS.frontend[0].src,
    },
  ])

  // Card 2: 4-Layer Sequential Pipeline
  const [solvedLayers, setSolvedLayers] = useState(2)
  const [skipWarn, setSkipWarn] = useState('')

  // Card 3: Shared Timer & -30s Penalty Simulator
  const [simSeconds, setSimSeconds] = useState(540)
  const [simWrong, setSimWrong] = useState(2)
  const [penaltyPulse, setPenaltyPulse] = useState(false)

  // Card 4: Security Switches
  const [switches, setSwitches] = useState({
    hidden: true,
    lock: true,
    branch: true,
    seq: true,
  })
  const [lastToggled, setLastToggled] = useState(null)

  const handleSwitchPerspective = (next) => {
    setPerspective(next)
    const first = INTEL_PRESETS[next][0]
    setChatLog([{ id: `${next}-0`, q: first.q, a: first.a, src: first.src }])
  }

  const pushPreset = (preset) => {
    setChatLog((prev) => [
      ...prev.slice(-3),
      { id: `${Date.now()}-${preset.id}`, q: preset.q, a: preset.a, src: preset.src },
    ])
  }

  const handleChatSubmit = (e) => {
    e.preventDefault()
    const trimmed = chatInput.trim()
    if (!trimmed) return
    const matched = resolveReply(perspective, trimmed)
    setChatLog((prev) => [
      ...prev.slice(-3),
      { id: `${Date.now()}`, q: trimmed, a: matched.a, src: matched.src },
    ])
    setChatInput('')
  }

  const bossHp = Math.max(0, 100 - solvedLayers * 25)
  const isBossCleared = solvedLayers >= PIPELINE_LAYERS.length

  const handleAdvancePipeline = () => {
    setSkipWarn('')
    if (isBossCleared) {
      setSolvedLayers(0)
      return
    }
    setSolvedLayers((prev) => Math.min(PIPELINE_LAYERS.length, prev + 1))
  }

  const handleClickLayer = (layerNumber) => {
    if (layerNumber === solvedLayers + 1) {
      setSkipWarn('')
      setSolvedLayers(layerNumber)
      return
    }
    if (layerNumber <= solvedLayers) {
      setSkipWarn(`Lớp ${layerNumber} đã phá xong. Hãy tiếp tục Lớp ${solvedLayers + 1}!`)
      return
    }
    setSkipWarn(`Bị khóa (HTTP 422): Phải phá Lớp ${solvedLayers + 1} trước, không thể nhảy cóc!`)
  }

  const handleApplyPenalty = () => {
    setSimSeconds((prev) => Math.max(0, prev - 30))
    setSimWrong((prev) => prev + 1)
    setPenaltyPulse(true)
    setTimeout(() => setPenaltyPulse(false), 650)
  }

  const handleResetPenalty = () => {
    setSimSeconds(600)
    setSimWrong(0)
    setPenaltyPulse(false)
  }

  const activeSwitchCount = Object.values(switches).filter(Boolean).length

  const handleToggleSwitch = (key) => {
    setSwitches((prev) => ({ ...prev, [key]: !prev[key] }))
    setLastToggled(key)
  }

  return (
    <section className="section g2" id="mechanics" aria-labelledby="mechanics-h">
      <div className="wrap">
        <div className="group">
          <div className="section-head">
            <h2 id="mechanics-h">
              Cơ chế giải mã bất đối xứng.{' '}
              <span className="muted">Bốn lớp khóa buộc hai nhánh phối hợp trực tiếp.</span>
            </h2>
          </div>

          <div className="grid">
            {/* Card 1: Interactive Asymmetric Intel Channel */}
            <article className="card card--row card--open span-6">
              <h3>Trao đổi dữ kiện nhánh held_intel</h3>
              <p>
                Đề bài của nhánh Frontend nằm trong hộp held_intel bên màn hình Backend và ngược lại.
              </p>
              <div
                className="panel"
                data-fx="silk-folds"
                data-fx-seed="21"
                data-fx-params='{"speed":0}'
              >
                <div className="stage">
                  <div className="at-rise fit mech-slot mech-slot--chat">
                    <div className="ui ui-panel ui-chat">
                      <div className="ui-head">
                        <span className="ui-agent" aria-hidden="true" />
                        <div className="ui-title">Kênh held_intel</div>
                        <span className="ui-spacer" />
                        <div className="mech-role-tabs" role="group" aria-label="Chọn góc nhìn nhánh">
                          <button
                            type="button"
                            onClick={() => handleSwitchPerspective('frontend')}
                            className={`mech-role-btn${perspective === 'frontend' ? ' is-on' : ''}`}
                          >
                            FE hỏi
                          </button>
                          <button
                            type="button"
                            onClick={() => handleSwitchPerspective('backend')}
                            className={`mech-role-btn${perspective === 'backend' ? ' is-on' : ''}`}
                          >
                            BE hỏi
                          </button>
                        </div>
                      </div>

                      <div className="ui-chat__body mech-chat__body">
                        <div className="mech-chat__chips">
                          {INTEL_PRESETS[perspective].map((preset) => (
                            <button
                              key={preset.id}
                              type="button"
                              onClick={() => pushPreset(preset)}
                              className="mech-chip-btn"
                            >
                              {preset.chip}
                            </button>
                          ))}
                        </div>

                        {chatLog.map((entry) => (
                          <div key={entry.id} className="mech-chat__pair">
                            <div className="ui-msg ui-msg--me">
                              <span className="ui-msg__text">{entry.q}</span>
                            </div>
                            <div className="ui-msg ui-msg--bot">
                              <span className="ui-agent ui-msg__av" aria-hidden="true" />
                              <span className="ui-msg__col">
                                <span className="ui-chat__answer">{entry.a}</span>
                                <span className="ui-chat__srcs">
                                  <span className="ui-chat__src">
                                    <svg className="ui-icon" viewBox="0 0 16 16" aria-hidden="true">
                                      <path d="M4 2.5h5l3 3v8H4z" />
                                      <path d="M9 2.5v3h3" />
                                    </svg>
                                    {entry.src}
                                  </span>
                                </span>
                              </span>
                            </div>
                          </div>
                        ))}
                      </div>

                      <form className="ui-chat__input mech-chat__form" onSubmit={handleChatSubmit}>
                        <input
                          type="text"
                          value={chatInput}
                          onChange={(e) => setChatInput(e.target.value)}
                          placeholder="Hỏi đồng đội (cors, header, tunnel, boss)..."
                          className="mech-chat__input"
                          aria-label="Hỏi dữ kiện đồng đội"
                        />
                        <button type="submit" className="ui-chat__send" aria-label="Gửi câu hỏi">
                          <svg viewBox="0 0 16 16" width="14" height="14" aria-hidden="true">
                            <path
                              d="M8 13V3.5M3.8 7.5 8 3.3l4.2 4.2"
                              fill="none"
                              stroke="currentColor"
                              strokeWidth="1.7"
                              strokeLinecap="round"
                              strokeLinejoin="round"
                            />
                          </svg>
                        </button>
                      </form>
                    </div>
                  </div>
                </div>
              </div>
            </article>

            {/* Card 2: Interactive 4-Layer Sequential Lock Pipeline */}
            <article className="card card--row card--open span-6">
              <h3>Mở tuần tự 4 lớp khóa hạ Gatekeeper Phantom</h3>
              <p>
                Hai nhánh giải Log Inspector, Cipher Workbench, Ma trận dữ liệu và Khóa Kép Boss (100 → 75 → 50 → 25 → 0 HP).
              </p>
              <div
                className="panel"
                data-fx="silk-folds"
                data-fx-seed="37"
                data-fx-params='{"speed":0}'
              >
                <div className="stage">
                  <div className="at-rise fit mech-slot mech-slot--pipe">
                    <div className={`ui ui-panel ui-pipe${isBossCleared ? ' is-passed' : ''}`}>
                      <div className="ui-pipe__head">
                        <svg className="ui-icon ui-pipe__branch" viewBox="0 0 16 16" aria-hidden="true">
                          <circle cx="4.5" cy="3.5" r="1.5" />
                          <circle cx="4.5" cy="12.5" r="1.5" />
                          <circle cx="11.5" cy="5" r="1.5" />
                          <path d="M4.5 5v6M11.5 6.5c0 2.6-2.2 3.6-5.6 4.6" />
                        </svg>
                        <span className="ui-pipe__repo">phantom</span>
                        <i className="ui-pipe__slash">/</i>
                        <code className="ui-pipe__ref">4-layers</code>
                        <span className="ui-spacer" />
                        <span className="ui-pipe__total">
                          <span>{bossHp}/100 HP</span>
                        </span>
                        <span className="ui-chip ui-chip--ink ui-chip--live ui-pipe__chip">
                          {isBossCleared ? 'Đã hạ' : `${solvedLayers}/4 lớp`}
                        </span>
                      </div>

                      <div className="ui-pipe__commit">
                        <span className="ui-avatar" data-tone="4">
                          {isBossCleared ? 'OK' : `L${solvedLayers + 1}`}
                        </span>
                        <span className="ui-pipe__msg">
                          {skipWarn ? (
                            <span className="mech-pipe__warn">{skipWarn}</span>
                          ) : isBossCleared ? (
                            'Toàn bộ 4 lớp đã mở — Boss 0 HP!'
                          ) : (
                            `Đang mở Lớp ${solvedLayers + 1} (${PIPELINE_LAYERS[solvedLayers].owner})`
                          )}
                        </span>
                        <button
                          type="button"
                          onClick={handleAdvancePipeline}
                          className="ui-btn ui-btn--ghost ui-btn--sm ui-pipe__btn"
                        >
                          {isBossCleared ? 'Chơi lại' : 'Phá lớp kế'}
                        </button>
                      </div>

                      <ol className="ui-pipe__steps">
                        {PIPELINE_LAYERS.map((item) => {
                          const isDone = item.layer <= solvedLayers
                          const isRun = item.layer === solvedLayers + 1
                          return (
                            <li
                              key={item.layer}
                              className={`ui-pipe__step mech-pipe__step${isDone ? ' is-done' : isRun ? ' is-run' : ''}`}
                              style={isRun ? { '--k': '0.65' } : undefined}
                              onClick={() => handleClickLayer(item.layer)}
                              role="button"
                              tabIndex={0}
                              onKeyDown={(e) => {
                                if (e.key === 'Enter' || e.key === ' ') {
                                  e.preventDefault()
                                  handleClickLayer(item.layer)
                                }
                              }}
                            >
                              <span className="ui-pipe__ico">
                                <svg viewBox="0 0 16 16" aria-hidden="true">
                                  <path d="m4.5 8.2 2.3 2.3 4.7-5" />
                                </svg>
                              </span>
                              <span className="ui-pipe__name">
                                <span className="ui-pipe__tool" aria-hidden="true">
                                  <img src={item.icon} alt="" width={16} height={16} loading="lazy" decoding="async" />
                                </span>
                                <span className="ui-pipe__nm">{item.code}</span>
                              </span>
                              <code className="ui-pipe__cmd">{item.clue}</code>
                              <span className="ui-pipe__time">
                                {isDone ? 'Đã phá' : isRun ? 'Đang mở' : 'Khóa'}
                              </span>
                              <span className="ui-pipe__bar">
                                <i />
                              </span>
                            </li>
                          )
                        })}
                      </ol>
                    </div>
                  </div>
                </div>
              </div>
            </article>
          </div>
        </div>

        <div className="group">
          <div className="grid">
            {/* Card 3: Interactive -30s Penalty & -15s Hint Sync */}
            <article className="card card--row card--open span-6">
              <h3>Đồng bộ đồng hồ, phạt -30s &amp; gợi ý -15s</h3>
              <p>
                Nộp sai trừ -30s, mở gợi ý chiến thuật trừ -15s vào mốc ends_at và đồng bộ Kênh Chat / Quick Ping mỗi 1.5s.
              </p>
              <div
                className="panel"
                data-fx="silk-folds"
                data-fx-seed="53"
                data-fx-params='{"speed":0}'
              >
                <div className="stage">
                  <div className="at-rise fit mech-slot mech-slot--notify">
                    <div className="ui ui-notify">
                      <ul className="ui-notify__list">
                        <li className={`ui-note${penaltyPulse ? ' mech-note--flash' : ''}`}>
                          <span className="ui-agent ui-note__av" aria-hidden="true" />
                          <span className="ui-note__text">
                            <span className="ui-note__title">
                              Phạt -30s cho cả đội
                            </span>
                            <span className="ui-note__body">
                              Còn {formatClock(simSeconds)} trên ends_at &middot; Sai {simWrong} lần
                            </span>
                          </span>
                          <div className="mech-note__btns">
                            <button
                              type="button"
                              onClick={handleApplyPenalty}
                              disabled={simSeconds === 0}
                              className="ui-btn ui-btn--sm ui-note__btn"
                            >
                              Nộp sai -30s
                            </button>
                            {simWrong > 0 && (
                              <button
                                type="button"
                                onClick={handleResetPenalty}
                                className="ui-btn ui-btn--ghost ui-btn--sm"
                              >
                                Reset
                              </button>
                            )}
                          </div>
                        </li>

                        <li className="ui-note">
                          <span className="ui-avatar ui-note__av" data-tone="4">
                            BE
                          </span>
                          <span className="ui-note__text">
                            <span className="ui-note__title">
                              Chuỗi 4 lớp (-25 HP/lớp)<time>live</time>
                            </span>
                            <span className="ui-note__body">
                              100 → 75 → 50 → 25 → 0 HP theo từng tầng
                            </span>
                          </span>
                        </li>

                        <li className="ui-note">
                          <span className="ui-note__ico">
                            <svg className="ui-icon" viewBox="0 0 16 16" aria-hidden="true">
                              <path d="m3.5 8.4 2.8 2.8 6.2-6.4" />
                            </svg>
                          </span>
                          <span className="ui-note__text">
                            <span className="ui-note__title">
                              Poll đồng bộ 1.5 giây<time>sync</time>
                            </span>
                            <span className="ui-note__body">Chung mốc giờ ends_at từ server</span>
                          </span>
                        </li>
                      </ul>
                    </div>
                  </div>
                </div>
              </div>
            </article>

            {/* Card 4: Interactive Anti-Cheat Security Switches */}
            <article className="card card--row card--open span-6">
              <h3>Chặn soi đáp án &amp; khóa kép Boss 2 nhánh</h3>
              <p>
                Ẩn correct_answer, intel_map, gợi ý chưa mở và buộc cả Frontend lẫn Backend khóa đúng mảnh Boss mới thắng.
              </p>
              <div
                className="panel"
                data-fx="silk-folds"
                data-fx-seed="71"
                data-fx-params='{"speed":0}'
              >
                <div className="stage">
                  <div className="at-rise fit mech-slot mech-slot--toggles">
                    <div className="ui ui-panel ui-toggles">
                      <div className="ui-head">
                        <svg className="ui-icon ui-toggles__ico" viewBox="0 0 16 16" aria-hidden="true">
                          <path d="M8 1.8 13 4v3.6c0 3-2.1 5.4-5 6.6-2.9-1.2-5-3.6-5-6.6V4z" />
                          <path d="m5.8 8 1.6 1.6 3-3.2" />
                        </svg>
                        <div className="ui-title">Bảo vệ dữ liệu</div>
                        <span className="ui-spacer" />
                        <div className="ui-meta">
                          {activeSwitchCount}/{SECURITY_RULES.length} bật
                        </div>
                      </div>

                      <ul className="ui-toggles__list">
                        {SECURITY_RULES.map((rule) => {
                          const isOn = switches[rule.key]
                          const isActive = lastToggled === rule.key
                          return (
                            <li
                              key={rule.key}
                              className={`ui-tg${isActive ? ' is-active' : ''}`}
                            >
                              <span className="ui-tg__text">
                                <span className="ui-tg__label">{rule.label}</span>
                                <span className="ui-tg__sub">{rule.sub}</span>
                              </span>
                              <button
                                className={`ui-switch${isOn ? ' is-on' : ''}`}
                                type="button"
                                role="switch"
                                aria-checked={isOn}
                                aria-label={rule.label}
                                onClick={() => handleToggleSwitch(rule.key)}
                              >
                                <i />
                              </button>
                            </li>
                          )
                        })}
                      </ul>
                    </div>
                  </div>
                </div>
              </div>
            </article>
          </div>
        </div>
      </div>
    </section>
  )
}
