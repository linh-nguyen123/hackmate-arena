import { ArrowRightLeft, Check, RotateCcw } from 'lucide-react'
import { useMemo, useState } from 'react'

const MODES = [
  { key: 'caesar', label: 'Caesar' },
  { key: 'base64', label: 'Base64' },
  { key: 'reverse', label: 'Đảo chuỗi' },
  { key: 'hex', label: 'Hex → ASCII' },
]

function applyCaesar(text, shift) {
  const normalized = ((shift % 26) + 26) % 26
  let out = ''
  for (let i = 0; i < text.length; i += 1) {
    const code = text.charCodeAt(i)
    if (code >= 65 && code <= 90) {
      out += String.fromCharCode(((code - 65 + normalized) % 26) + 65)
    } else if (code >= 97 && code <= 122) {
      out += String.fromCharCode(((code - 97 + normalized) % 26) + 97)
    } else {
      out += text[i]
    }
  }
  return out
}

function decodeHex(raw) {
  const cleaned = raw.replace(/\s+/g, '')
  if (cleaned === '') return { ok: true, value: '' }
  if (cleaned.length % 2 !== 0 || !/^[0-9a-fA-F]+$/.test(cleaned)) {
    return { ok: false, error: 'Chuỗi Hex không hợp lệ (cần độ dài chẵn chỉ gồm 0-9, A-F).' }
  }
  let out = ''
  for (let i = 0; i < cleaned.length; i += 2) {
    out += String.fromCharCode(parseInt(cleaned.slice(i, i + 2), 16))
  }
  return { ok: true, value: out }
}

function decodeBase64(raw) {
  const cleaned = raw.trim()
  if (cleaned === '') return { ok: true, value: '' }
  try {
    return { ok: true, value: atob(cleaned) }
  } catch {
    return { ok: false, error: 'Chuỗi Base64 không hợp lệ để giải mã.' }
  }
}

export default function CipherWorkbench({
  initialInput = '',
  readOnlyInput = false,
  onApplyResult = null,
  compact = false,
  title = 'Công cụ giải mã nháp (Cipher Workbench)',
}) {
  const [inputText, setInputText] = useState(initialInput)
  const [mode, setMode] = useState('caesar')
  const [shift, setShift] = useState(-3)
  const [applied, setApplied] = useState(false)

  const effectiveInput = readOnlyInput ? initialInput : inputText

  const decoded = useMemo(() => {
    if (!effectiveInput) return { ok: true, value: '' }
    if (mode === 'caesar') {
      return { ok: true, value: applyCaesar(effectiveInput, shift) }
    }
    if (mode === 'base64') {
      return decodeBase64(effectiveInput)
    }
    if (mode === 'reverse') {
      return { ok: true, value: [...effectiveInput].reverse().join('') }
    }
    return decodeHex(effectiveInput)
  }, [effectiveInput, mode, shift])

  const handleApply = () => {
    if (!onApplyResult || !decoded.ok || !decoded.value) return
    onApplyResult(decoded.value)
    setApplied(true)
    setTimeout(() => setApplied(false), 1400)
  }

  return (
    <div className={`room-workbench${compact ? ' room-workbench--compact' : ''}`}>
      <div className="room-workbench__head">
        <div className="room-workbench__title">
          <ArrowRightLeft className="hm-icon--sm" />
          <span>{title}</span>
        </div>

        <div className="room-filter-pills" role="group" aria-label="Chọn thuật toán giải mã">
          {MODES.map((m) => (
            <button
              key={m.key}
              type="button"
              onClick={() => setMode(m.key)}
              className={`room-pill-btn${mode === m.key ? ' is-active' : ''}`}
            >
              {m.label}
            </button>
          ))}
        </div>
      </div>

      <div className="room-workbench__body">
        <div className="room-workbench__field">
          <label>Chuỗi đầu vào</label>
          <input
            type="text"
            value={effectiveInput}
            readOnly={readOnlyInput}
            onChange={(e) => setInputText(e.target.value)}
            placeholder="Nhập bản mã muốn thử nghiệm..."
            className="room-mono-input"
          />
        </div>

        {mode === 'caesar' && (
          <div className="room-caesar-bar">
            <span className="room-caesar-bar__lbl">Bước dịch (Shift):</span>
            <div className="room-caesar-bar__ctrls">
              <button
                type="button"
                onClick={() => setShift((s) => Math.max(-13, s - 1))}
                className="room-pill-btn"
              >
                -1
              </button>
              <span className="room-code-pill">
                {shift > 0 ? `+${shift}` : shift}
              </span>
              <button
                type="button"
                onClick={() => setShift((s) => Math.min(13, s + 1))}
                className="room-pill-btn"
              >
                +1
              </button>
              <button
                type="button"
                onClick={() => setShift(0)}
                className="room-pill-btn"
                title="Đặt lại về 0"
              >
                <RotateCcw className="hm-icon--sm" />
              </button>
            </div>
          </div>
        )}

        <div className="room-workbench__output">
          <span className="room-workbench__out-lbl">Kết quả nháp:</span>
          {decoded.ok ? (
            <code className="room-workbench__out-val">{decoded.value || '—'}</code>
          ) : (
            <span className="room-workbench__out-err">{decoded.error}</span>
          )}
          {onApplyResult && decoded.ok && decoded.value && (
            <button
              type="button"
              onClick={handleApply}
              className="btn btn--secondary btn--sm"
            >
              {applied ? (
                <>
                  <Check className="hm-icon--sm" />
                  <span>Đã điền</span>
                </>
              ) : (
                <span>Điền vào ô đáp án</span>
              )}
            </button>
          )}
        </div>
      </div>
    </div>
  )
}
