export default function SecEstancia({ formData, set, errors, counts, setCount, prop }) {
  const maxPersons = prop ? prop.maxPersons : 6;

  return (
    <div className="card-section">
      <div className="section-title-bar">
        <div className="section-icon icon-1">📅</div>
        <div className="section-heading">
          <h2>Estancia y Ocupantes</h2>
          <p>{prop ? prop.ui.sec2Desc : 'Detalles de tu visita'}</p>
        </div>
      </div>
      <div className="form-grid">
        <div className="field">
          <label>Check-in <span className="req">*</span></label>
          <input type="date" className={errors.checkin ? 'error' : ''} value={formData.checkin} onChange={e => set('checkin', e.target.value)} />
          {errors.checkin && <span className="field-error">{errors.checkin}</span>}
        </div>
        <div className="field">
          <label>Check-out <span className="req">*</span></label>
          <input type="date" className={errors.checkout ? 'error' : ''} value={formData.checkout} onChange={e => set('checkout', e.target.value)} />
          {errors.checkout && <span className="field-error">{errors.checkout}</span>}
        </div>
        <div className="field">
          <label>Hora estimada de llegada <span className="req">*</span></label>
          <select className={errors.horaLlegada ? 'error' : ''} value={formData.horaLlegada} onChange={e => set('horaLlegada', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Antes de las 12:00 pm</option><option>12:00 pm – 3:00 pm</option>
            <option>3:00 pm – 6:00 pm</option><option>6:00 pm – 9:00 pm</option>
            <option>Después de las 9:00 pm</option>
          </select>
          {errors.horaLlegada && <span className="field-error">{errors.horaLlegada}</span>}
        </div>
        <div className="field">
          <label>Motivo de visita <span className="req">*</span></label>
          <select className={errors.motivoVisita ? 'error' : ''} value={formData.motivoVisita} onChange={e => set('motivoVisita', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Vacaciones / Turismo</option><option>Trabajo / Negocios</option>
            <option>Visita familiar</option><option>Evento social</option>
            <option>Congreso / Conferencia</option><option>Luna de miel / Aniversario</option>
            <option>Otro</option>
          </select>
          {errors.motivoVisita && <span className="field-error">{errors.motivoVisita}</span>}
        </div>
      </div>
      <hr className="divider" />
      <div className="sub-header">
        <div className="section-icon icon-1" style={{ width: 36, height: 36, fontSize: '1rem' }}>👥</div>
        <div>
          <h3>Número de Ocupantes</h3>
          <p className="field-hint">{prop ? prop.ui.capacidadHint : 'Capacidad máxima del departamento'}</p>
        </div>
      </div>
      <div className="form-grid">
        {[
          { field: 'adultos', label: 'Adultos (18+ años)', sublabel: 'adulto(s)', req: true },
          { field: 'menores', label: 'Menores (0–17 años)', sublabel: 'menor(es)' },
          { field: 'mascotas', label: 'Mascotas', sublabel: 'mascota(s)', tip: 'previo acuerdo' },
        ].map(({ field, label, sublabel, req, tip }) => (
          <div className="field" key={field}>
            <label>{label} {req && <span className="req">*</span>} {tip && <span className="tip">{tip}</span>}</label>
            <div className="counter-field">
              <button className="counter-btn" onClick={() => setCount(field, -1, maxPersons)}>−</button>
              <span className="counter-val">{counts[field]}</span>
              <span className="counter-label">{sublabel}</span>
              <button className="counter-btn" onClick={() => setCount(field, 1, maxPersons)}>+</button>
            </div>
          </div>
        ))}
        <div className="field">
          <label>Total personas</label>
          <div className="counter-field" style={{ justifyContent: 'center', borderColor: 'rgba(255,255,255,.1)' }}>
            <span className="counter-val" style={{ fontSize: '1.5rem', color: 'var(--accent1)' }}>{counts.adultos + counts.menores}</span>
            <span className="counter-label">de {maxPersons} máx.</span>
          </div>
        </div>
      </div>
      <hr className="divider" />
      <span className="mono-label">Acompañante principal (si aplica)</span>
      <div className="form-grid">
        <div className="field">
          <label>Nombre del acompañante</label>
          <input type="text" value={formData.acompNombre} onChange={e => set('acompNombre', e.target.value)} placeholder="Nombre completo" />
        </div>
        <div className="field">
          <label>Relación con el titular</label>
          <select value={formData.acompRelacion} onChange={e => set('acompRelacion', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Cónyuge / Pareja</option><option>Familiar</option><option>Amigo/a</option><option>Colega</option><option>Otro</option>
          </select>
        </div>
        <div className="field">
          <label>Teléfono</label>
          <input type="tel" value={formData.acompTel} onChange={e => set('acompTel', e.target.value)} placeholder="+52 000 000 0000" />
        </div>
        <div className="field">
          <label>Número de ID</label>
          <input type="text" value={formData.acompId} onChange={e => set('acompId', e.target.value)} placeholder="Número de identificación" />
        </div>
      </div>
    </div>
  );
}
