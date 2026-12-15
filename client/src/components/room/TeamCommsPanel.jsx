import { MessageSquare, Send, Zap } from 'lucide-react'
import { useEffect, useMemo, useRef, useState } from 'react'

function getContextualPings(layerNumber) {
  if (layerNumber === 1) {
    return ['Đang lọc log/config...', 'Đã thấy dòng lỗi gốc!', 'Gửi lại các lựa chọn MCQ giúp mình']
  }
  if (layerNumber === 2) {
    return ['Gửi bản mã qua đây nhé!', 'Cần quy tắc giải mã Lớp 2!', 'Thử kết quả giải mã giúp mình']
  }
  if (layerNumber === 3) {
    return ['Gửi 3 tiêu chí lọc nhé!', 'Đã lọc ra đúng 1 dòng!', 'Kiểm tra lại cổng/mã giúp mình']
  }
  return ['Gửi quy tắc giải mảnh Boss!', 'Mảnh của mình sẵn sàng!', 'Đang đợi bạn khóa mảnh còn lại']
}

function formatMsgTime(iso) {
  if (!iso) return ''
  const d = new Date(iso)
  if (Number.isNaN(d.getTime())) return ''
  return d.toLocaleTimeString('vi-VN', { hour: '2-digit', minute: '2-digit', second: '2-digit' })
}

export default function TeamCommsPanel({
  messages = [],
  myUserId,
  currentLayer = 1,
  onSendMessage,
  disabled = false,
}) {
  const [text, setText] = useState('')
  const [sending, setSending] = useState(false)
  const [errMsg, setErrMsg] = useState('')
  const feedRef = useRef(null)

  const pings = useMemo(() => getContextualPings(currentLayer), [currentLayer])

  useEffect(() => {
    if (feedRef.current) {
      feedRef.current.scrollTop = feedRef.current.scrollHeight
    }
  }, [messages.length])

  const sendPayload = async (type, body) => {
    const trimmed = body.trim()
    if (!trimmed || sending || disabled) return
    setSending(true)
    setErrMsg('')
    try {
      await onSendMessage({ type, body: trimmed })
      if (type === 'chat') {
        setText('')
      }
    } catch (err) {
      const msg = err?.message || (typeof err === 'string' ? err : '')
      setErrMsg(msg || 'Không gửi được tin nhắn.')
    } finally {
      setSending(false)
    }
  }

  const handleSubmit = (e) => {
    e.preventDefault()
    sendPayload('chat', text)
  }

  return (
    <section className="hm-panel room-comms-panel" aria-label="Kênh trao đổi đội">
      <div className="room-comms__head">
        <div className="room-comms__title">
          <MessageSquare className="hm-icon" />
          <h3>Kênh trao đổi &amp; Quick Ping</h3>
        </div>
        <span className="room-tag room-tag--muted">Sync 1.5s</span>
      </div>

      <div className="room-comms__pings" aria-label="Tín hiệu nhanh">
        <Zap className="hm-icon--sm room-comms__ping-ico" />
        {pings.map((pingText) => (
          <button
            key={pingText}
            type="button"
            disabled={sending || disabled}
            onClick={() => sendPayload('ping', pingText)}
            className="room-ping-chip"
          >
            {pingText}
          </button>
        ))}
      </div>

      <div ref={feedRef} className="room-comms__feed" role="log" aria-live="polite">
        {messages.length === 0 ? (
          <div className="room-comms__empty">
            Chưa có trao đổi nào. Hãy dùng nút Quick Ping hoặc nhắn tin trực tiếp để phối hợp giải mã!
          </div>
        ) : (
          messages.map((msg) => {
            const isSystem = msg.type === 'system' || msg.branch_code === 'system'
            const isMine = !isSystem && Number(msg.user_id) === Number(myUserId)
            const branchBadgeClass =
              msg.branch_code === 'frontend'
                ? 'room-tag--fe'
                : msg.branch_code === 'backend'
                  ? 'room-tag--be'
                  : 'room-tag--muted'
            const branchShort =
              msg.branch_code === 'frontend' ? 'FE' : msg.branch_code === 'backend' ? 'BE' : 'SYS'

            if (isSystem) {
              return (
                <div key={msg.id} className="room-msg room-msg--system">
                  <span className="room-msg__sys-dot" aria-hidden="true" />
                  <span className="room-msg__body">{msg.body}</span>
                </div>
              )
            }

            return (
              <div
                key={msg.id}
                className={`room-msg${isMine ? ' is-mine' : ''}${msg.type === 'ping' ? ' is-ping' : ''}`}
              >
                <div className="room-msg__meta">
                  <span className={`room-tag ${branchBadgeClass}`}>{branchShort}</span>
                  <span className="room-msg__sender">{msg.sender_name}</span>
                  {msg.type === 'ping' && <span className="room-msg__ping-tag">PING</span>}
                  <span className="room-msg__time">{formatMsgTime(msg.created_at)}</span>
                </div>
                <div className="room-msg__body">{msg.body}</div>
              </div>
            )
          })
        )}
      </div>

      {errMsg && <div className="room-comms__err">{errMsg}</div>}

      <form onSubmit={handleSubmit} className="room-comms__form">
        <input
          type="text"
          value={text}
          maxLength={300}
          disabled={sending || disabled}
          onChange={(e) => setText(e.target.value)}
          placeholder="Nhắn mã hoặc quy tắc..."
          aria-label="Nhập tin nhắn trao đổi với đồng đội"
        />
        <button
          type="submit"
          disabled={sending || disabled || !text.trim()}
          className="btn btn--primary btn--sm"
          aria-label="Gửi tin nhắn"
        >
          <Send className="hm-icon--sm" />
          <span>Gửi</span>
        </button>
      </form>
    </section>
  )
}
