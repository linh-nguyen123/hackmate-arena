import { Filter, Pin, Search, Terminal } from 'lucide-react'
import { useMemo, useState } from 'react'

const LEVELS = ['ALL', 'ERR', 'WARN', 'CONFIG', 'INFO']

export default function LogInspector({ intel }) {
  const [query, setQuery] = useState('')
  const [levelFilter, setLevelFilter] = useState('ALL')
  const [pinnedIds, setPinnedIds] = useState([])

  const data = intel?.data || {}
  const lines = useMemo(() => (Array.isArray(data.lines) ? data.lines : []), [data.lines])

  const filteredLines = useMemo(() => {
    const q = query.trim().toLowerCase()
    return lines.filter((line) => {
      if (levelFilter !== 'ALL' && line.level !== levelFilter) {
        return false
      }
      if (q && !String(line.text || '').toLowerCase().includes(q) && !String(line.level || '').toLowerCase().includes(q)) {
        return false
      }
      return true
    })
  }, [lines, levelFilter, query])

  const togglePin = (lineId) => {
    setPinnedIds((prev) =>
      prev.includes(lineId) ? prev.filter((id) => id !== lineId) : [...prev, lineId]
    )
  }

  return (
    <div className="room-tool-box">
      <div className="room-tool-box__head">
        <div className="room-tool-box__title">
          <Terminal className="hm-icon" />
          <div>
            <h3>{intel?.title || data.title || 'Trạm phân tích Log hệ thống'}</h3>
            {data.source && <div className="room-tool-box__source">{data.source}</div>}
          </div>
        </div>
        <span className="room-code-pill">
          {filteredLines.length}/{lines.length} dòng
        </span>
      </div>

      {(intel?.summary || data.summary) && (
        <p className="room-tool-box__desc">{intel?.summary || data.summary}</p>
      )}

      <div className="room-tool-controls">
        <div className="room-search-wrap">
          <Search className="hm-icon--sm" />
          <input
            type="text"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Lọc theo từ khóa (vd: origin, 401, deadlock, connect-src)..."
            aria-label="Tìm kiếm trong log"
          />
        </div>

        <div className="room-filter-pills" role="group" aria-label="Lọc mức độ log">
          <Filter className="hm-icon--sm" />
          {LEVELS.map((lvl) => (
            <button
              key={lvl}
              type="button"
              onClick={() => setLevelFilter(lvl)}
              className={`room-pill-btn${levelFilter === lvl ? ' is-active' : ''}`}
            >
              {lvl === 'ALL' ? 'Tất cả' : lvl}
            </button>
          ))}
        </div>
      </div>

      <div className="room-log-list" role="list">
        {filteredLines.length === 0 ? (
          <div className="room-tool-empty">Không có dòng log nào khớp bộ lọc hiện tại.</div>
        ) : (
          filteredLines.map((line) => {
            const isPinned = pinnedIds.includes(line.id)
            const lvl = String(line.level || 'INFO').toUpperCase()
            return (
              <button
                key={line.id}
                type="button"
                onClick={() => togglePin(line.id)}
                className={`room-log-line${isPinned ? ' is-pinned' : ''}`}
                title="Bấm để ghim hoặc bỏ ghim dòng nghi vấn"
              >
                <span className={`room-log-lvl room-log-lvl--${lvl.toLowerCase()}`}>{lvl}</span>
                <code className="room-log-text">{line.text}</code>
                <span className={`room-log-pin${isPinned ? ' is-on' : ''}`}>
                  <Pin className="hm-icon--sm" />
                  <span>{isPinned ? 'Đã ghim' : 'Ghim'}</span>
                </span>
              </button>
            )
          })
        )}
      </div>

      {pinnedIds.length > 0 && (
        <div className="room-tool-foot">
          Đã ghim <strong>{pinnedIds.length}</strong> dòng nghi vấn — hãy đối chiếu và báo cho đồng đội qua kênh Chat!
        </div>
      )}
    </div>
  )
}
