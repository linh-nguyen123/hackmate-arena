import { CheckCircle2, HelpCircle, KeyRound, Lock, ShieldCheck, Sparkles, Swords } from 'lucide-react'
import { useState } from 'react'
import CipherWorkbench from './CipherWorkbench'

export default function BossDualKeyPanel({
  challenge,
  myBranch,
  onSubmitShard,
  submitting,
  submitError,
  onClearError,
  onUnlockHint,
  unlockingHint,
}) {
  const [shardInput, setShardInput] = useState('')
  const [confirmHint, setConfirmHint] = useState(false)

  const branchLocks = challenge?.branch_locks || {
    frontend: { locked: false, user_name: null },
    backend: { locked: false, user_name: null },
  }
  const myLock = branchLocks[myBranch] || { locked: false }
  const myTask = challenge?.workspace_config?.my_task || null
  const myBranchLabel = myBranch === 'frontend' ? 'Frontend' : 'Backend'
  const otherBranchLabel = myBranch === 'frontend' ? 'Backend' : 'Frontend'

  const handleSubmit = (e) => {
    e.preventDefault()
    const trimmed = shardInput.trim()
    if (!trimmed || myLock.locked || submitting) return
    onSubmitShard(trimmed)
  }

  return (
    <div className="room-boss-panel">
      <div className="room-workspace__head">
        <div className="room-challenge__meta">
          <span className="room-code-pill">Lớp {challenge.layer_number || 4} · {challenge.code}</span>
          <span className="room-tag room-tag--boss">Boss Khóa Kép</span>
          <span className="room-challenge__topic">{challenge.topic}</span>
        </div>
        <h3 className="room-workspace__title">{challenge.title}</h3>
      </div>

      <p className="room-prompt">{challenge.prompt}</p>

      {/* Thanh trạng thái Khóa Kép 2 nhánh */}
      <div className="room-dual-locks">
        <div className={`room-dual-lock${branchLocks.frontend?.locked ? ' is-locked' : ''}`}>
          <div className="room-dual-lock__top">
            <span className="room-tag room-tag--fe">Nhánh Frontend</span>
            {branchLocks.frontend?.locked ? (
              <span className="room-dual-lock__badge is-ok">
                <CheckCircle2 className="hm-icon--sm" />
                ĐÃ KHÓA
              </span>
            ) : (
              <span className="room-dual-lock__badge">
                <Lock className="hm-icon--sm" />
                Chờ khóa
              </span>
            )}
          </div>
          <div className="room-dual-lock__meta">
            {branchLocks.frontend?.locked
              ? `Đã xác thực bởi ${branchLocks.frontend.user_name || 'Frontend'}`
              : 'Đang giải mã mảnh Frontend'}
          </div>
        </div>

        <div className={`room-dual-lock${branchLocks.backend?.locked ? ' is-locked' : ''}`}>
          <div className="room-dual-lock__top">
            <span className="room-tag room-tag--be">Nhánh Backend</span>
            {branchLocks.backend?.locked ? (
              <span className="room-dual-lock__badge is-ok">
                <CheckCircle2 className="hm-icon--sm" />
                ĐÃ KHÓA
              </span>
            ) : (
              <span className="room-dual-lock__badge">
                <Lock className="hm-icon--sm" />
                Chờ khóa
              </span>
            )}
          </div>
          <div className="room-dual-lock__meta">
            {branchLocks.backend?.locked
              ? `Đã xác thực bởi ${branchLocks.backend.user_name || 'Backend'}`
              : 'Đang giải mã mảnh Backend'}
          </div>
        </div>
      </div>

      {myLock.locked ? (
        <div className="room-boss-waiting">
          <ShieldCheck className="hm-icon--lg" />
          <div>
            <strong>Nhánh {myBranchLabel} đã khóa mảnh thành công!</strong>
            <p>
              Hãy nhìn sang hộp <strong>Quy tắc hỗ trợ đồng đội</strong> bên phải và trao đổi qua Kênh Chat để giúp{' '}
              <strong>{otherBranchLabel}</strong> giải và khóa nốt mảnh còn lại. Khi cả 2 cùng khóa, Boss sẽ lập tức về 0 HP!
            </p>
          </div>
        </div>
      ) : (
        <div className="room-boss-task">
          {myTask && (
            <div className="room-cipher-card">
              <div className="room-cipher-card__lbl">{myTask.label || `Bản mã mảnh ${myBranchLabel}`}</div>
              <code className="room-cipher-card__val">{myTask.ciphertext}</code>
              {myTask.expected_format && (
                <div className="room-cipher-card__fmt">Định dạng kỳ vọng: {myTask.expected_format}</div>
              )}
            </div>
          )}

          <CipherWorkbench
            compact
            initialInput={myTask?.ciphertext || ''}
            readOnlyInput
            onApplyResult={(val) => {
              setShardInput(val)
              if (submitError && onClearError) onClearError()
            }}
            title={`Giải mã mảnh ${myBranchLabel} (hỏi quy tắc từ ${otherBranchLabel})`}
          />

          {/* Gợi ý chiến thuật -15s */}
          {challenge.hint_available && (
            <div className="room-hint-block">
              {challenge.hint_unlocked && challenge.hint ? (
                <div className="room-hint-box">
                  <Sparkles className="hm-icon" />
                  <span>{challenge.hint}</span>
                </div>
              ) : !confirmHint ? (
                <button
                  type="button"
                  onClick={() => setConfirmHint(true)}
                  className="room-hint-toggle"
                >
                  <HelpCircle className="hm-icon" />
                  <span>Mở khóa gợi ý chiến thuật (-{challenge.hint_cost_seconds || 15}s)</span>
                </button>
              ) : (
                <div className="room-hint-confirm">
                  <span>
                    Trừ <strong>-{challenge.hint_cost_seconds || 15}s</strong> đồng hồ?
                  </span>
                  <div className="room-hint-confirm__btns">
                    <button
                      type="button"
                      disabled={unlockingHint}
                      onClick={() => {
                        setConfirmHint(false)
                        onUnlockHint(challenge.id)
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

          <form onSubmit={handleSubmit} className="room-shard-form" noValidate>
            <div className="field field--full">
              <label htmlFor="boss-shard-input" className="room-flag-label">
                <KeyRound className="hm-icon--sm" />
                <span>Mảnh khóa {myBranchLabel} đã giải mã</span>
              </label>
              <input
                id="boss-shard-input"
                type="text"
                value={shardInput}
                onChange={(e) => {
                  setShardInput(e.target.value)
                  if (submitError && onClearError) onClearError()
                }}
                placeholder={`Nhập mảnh ${myBranchLabel}...`}
                className="room-flag-input"
              />
            </div>

            <div className="room-workspace__foot">
              <span className="room-modal__warn">
                Khóa sai bị trừ <strong>-30s</strong> của cả đội.
              </span>
              <button
                type="submit"
                disabled={submitting || !shardInput.trim()}
                className="btn room-btn--boss"
              >
                <Swords className="hm-icon" />
                <span>{submitting ? 'Đang khóa mảnh...' : `Khóa mảnh ${myBranchLabel}`}</span>
              </button>
            </div>
          </form>
        </div>
      )}
    </div>
  )
}
