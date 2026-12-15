import { CheckCircle2, Search, Table2 } from 'lucide-react'
import { useMemo, useState } from 'react'

export default function MatrixTable({ intel }) {
  const data = intel?.data || {}
  const columns = useMemo(() => (Array.isArray(data.columns) ? data.columns : []), [data.columns])
  const rows = useMemo(() => (Array.isArray(data.rows) ? data.rows : []), [data.rows])

  const [query, setQuery] = useState('')
  const [colFilters, setColFilters] = useState({})
  const [selectedRowId, setSelectedRowId] = useState(null)

  // Lấy 3 cột tiêu chí đầu tiên làm bộ lọc dropdown nhanh
  const filterableCols = useMemo(() => columns.slice(0, 3), [columns])

  const optionsByCol = useMemo(() => {
    const map = {}
    for (const col of filterableCols) {
      const vals = Array.from(new Set(rows.map((r) => String(r[col.key] ?? '')))).filter(Boolean)
      map[col.key] = vals
    }
    return map
  }, [filterableCols, rows])

  const filteredRows = useMemo(() => {
    const q = query.trim().toLowerCase()
    return rows.filter((row) => {
      for (const col of filterableCols) {
        const expected = colFilters[col.key]
        if (expected && String(row[col.key] ?? '') !== expected) {
          return false
        }
      }
      if (q) {
        const rowText = columns.map((c) => String(row[c.key] ?? '')).join(' ').toLowerCase()
        if (!rowText.includes(q)) return false
      }
      return true
    })
  }, [rows, columns, filterableCols, colFilters, query])

  const handleColFilterChange = (key, val) => {
    setColFilters((prev) => ({ ...prev, [key]: val }))
  }

  const handleReset = () => {
    setQuery('')
    setColFilters({})
    setSelectedRowId(null)
  }

  return (
    <div className="room-tool-box">
      <div className="room-tool-box__head">
        <div className="room-tool-box__title">
          <Table2 className="hm-icon" />
          <div>
            <h3>{intel?.title || data.title || 'Bảng Ma trận Dữ liệu'}</h3>
            {data.source && <div className="room-tool-box__source">{data.source}</div>}
          </div>
        </div>
        <span
          className={`room-tag ${filteredRows.length === 1 ? 'room-tag--success' : 'room-tag--muted'}`}
        >
          {filteredRows.length === 1 ? 'Khớp duy nhất 1 dòng' : `${filteredRows.length}/${rows.length} dòng`}
        </span>
      </div>

      {(intel?.summary || data.summary) && (
        <p className="room-tool-box__desc">{intel?.summary || data.summary}</p>
      )}

      <div className="room-matrix-filters">
        <div className="room-search-wrap">
          <Search className="hm-icon--sm" />
          <input
            type="text"
            value={query}
            onChange={(e) => setQuery(e.target.value)}
            placeholder="Tìm nhanh trong bảng..."
            aria-label="Tìm trong ma trận"
          />
        </div>

        <div className="room-matrix-selects">
          {filterableCols.map((col) => (
            <label key={col.key} className="room-matrix-select">
              <span>{col.label}</span>
              <select
                value={colFilters[col.key] || ''}
                onChange={(e) => handleColFilterChange(col.key, e.target.value)}
              >
                <option value="">Tất cả</option>
                {(optionsByCol[col.key] || []).map((val) => (
                  <option key={val} value={val}>
                    {val}
                  </option>
                ))}
              </select>
            </label>
          ))}
          {(query || Object.values(colFilters).some(Boolean)) && (
            <button type="button" onClick={handleReset} className="room-pill-btn">
              Xóa lọc
            </button>
          )}
        </div>
      </div>

      <div className="room-matrix-scroll">
        <table className="room-matrix-table">
          <thead>
            <tr>
              {columns.map((col) => (
                <th key={col.key}>{col.label}</th>
              ))}
            </tr>
          </thead>
          <tbody>
            {filteredRows.length === 0 ? (
              <tr>
                <td colSpan={Math.max(1, columns.length)} className="room-matrix-empty">
                  Không có bản ghi nào khớp 3 tiêu chí đã chọn.
                </td>
              </tr>
            ) : (
              filteredRows.map((row) => {
                const isSelected = selectedRowId === row.id || filteredRows.length === 1
                return (
                  <tr
                    key={row.id}
                    onClick={() => setSelectedRowId(row.id)}
                    className={isSelected ? 'is-highlighted' : ''}
                  >
                    {columns.map((col, idx) => (
                      <td key={col.key}>
                        {idx === 0 && isSelected && (
                          <CheckCircle2 className="hm-icon--sm room-matrix-check" />
                        )}
                        <code>{row[col.key]}</code>
                      </td>
                    ))}
                  </tr>
                )
              })
            )}
          </tbody>
        </table>
      </div>
    </div>
  )
}
