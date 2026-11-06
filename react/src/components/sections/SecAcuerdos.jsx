export default function SecAcuerdos({ formData, set, errors, prop }) {
  const acuRuido = prop ? prop.ui.acuRuido : '<strong>🔇 Control de ruido:</strong> No se permiten fiestas o eventos sin autorización. Silencio a partir de las 10:00 pm.';
  const acuDanios = prop ? prop.ui.acuDanios : '<strong>🔑 Depósito de garantía:</strong> El huésped es responsable de daños a instalaciones.';
  const autoridadNombre = prop ? prop.legal.autoridadNombre : 'autoridades turísticas';
  const propInfo = prop
    ? `<strong>${prop.name}</strong> · ${prop.address}<br/>Capacidad máx. ${prop.maxPersons} personas · Check-in ${prop.checkinTime} · Check-out ${prop.checkoutTime}`
    : 'Propiedad · Check-in 3:00 pm · Check-out 12:00 pm';

  const Checkbox = ({ field, children }) => (
    <label className="check-item">
      <input type="checkbox" checked={formData[field]} onChange={e => set(field, e.target.checked)} />
      <span className="check-label">{children}</span>
    </label>
  );

  return (
    <div className="card-section">
      <div className="section-title-bar">
        <div className="section-icon icon-2">📋</div>
        <div className="section-heading">
          <h2>Reglamento y Acuerdos</h2>
          <p>Lee y acepta los términos antes de completar el registro</p>
        </div>
      </div>
      <div className="info-box">
        <span className="info-box-icon">🏠</span>
        <div className="info-box-text" dangerouslySetInnerHTML={{ __html: propInfo }} />
      </div>
      <div className="check-group" style={{ marginBottom: '2rem' }}>
        <Checkbox field="acuFumar"><strong>🚭 No fumadores:</strong> Prohibido fumar dentro del departamento. Cargo adicional de $2,000 MXN por incumplimiento.</Checkbox>
        <label className="check-item">
          <input type="checkbox" checked={formData.acuRuido} onChange={e => set('acuRuido', e.target.checked)} />
          <span className="check-label" dangerouslySetInnerHTML={{ __html: acuRuido }} />
        </label>
        <Checkbox field="acuMascotas"><strong>🐾 Mascotas:</strong> Solo se permiten con autorización previa. Cargo adicional según acuerdo.</Checkbox>
        <label className="check-item">
          <input type="checkbox" checked={formData.acuDanios} onChange={e => set('acuDanios', e.target.checked)} />
          <span className="check-label" dangerouslySetInnerHTML={{ __html: acuDanios }} />
        </label>
        <Checkbox field="acuOcupantes"><strong>👥 Ocupantes declarados:</strong> Solo pernoctarán las personas registradas en este formulario.</Checkbox>
        <Checkbox field="acuCancelacion"><strong>📅 Política de cancelación:</strong> Cancelaciones con menos de 48 horas no son reembolsables. Previas: 80% de reembolso.</Checkbox>
      </div>
      <hr className="divider" />
      <span className="mono-label">Protección de Datos Personales</span>
      <div className="check-group">
        <label className="check-item">
          <input type="checkbox" checked={formData.privacidad} onChange={e => set('privacidad', e.target.checked)} />
          <span className="check-label">
            <strong>Aviso de Privacidad (LFPDPPP) <span style={{ color: 'var(--accent2)' }}>*</span></strong><br />
            He leído y acepto el Aviso de Privacidad. Mis datos serán usados exclusivamente para el registro de hospedaje y reportes obligatorios ante {autoridadNombre}, conforme a la Ley Federal de Protección de Datos Personales en Posesión de los Particulares.
          </span>
        </label>
        <label className="check-item">
          <input type="checkbox" checked={formData.veracidad} onChange={e => set('veracidad', e.target.checked)} />
          <span className="check-label">
            <strong>Declaración de veracidad <span style={{ color: 'var(--accent2)' }}>*</span></strong><br />
            Declaro bajo protesta de decir verdad que la información es correcta y auténtica. Estoy consciente que datos falsos conllevan responsabilidades conforme al Código Penal Federal.
          </span>
        </label>
        <label className="check-item">
          <input type="checkbox" checked={formData.marketing} onChange={e => set('marketing', e.target.checked)} />
          <span className="check-label">Acepto recibir información sobre disponibilidades y promociones del departamento. <span style={{ color: 'var(--muted)', fontSize: '.8rem' }}>(opcional)</span></span>
        </label>
      </div>
      {errors.acuerdos && <div className="field-error" style={{ marginTop: '1rem', fontSize: '.78rem' }}>{errors.acuerdos}</div>}
      <hr className="divider" />
      <div className="field">
        <label>Firma Electrónica — Nombre completo <span className="req">*</span></label>
        <input type="text" className={errors.firma ? 'error' : ''} value={formData.firma} onChange={e => set('firma', e.target.value)} placeholder="Escribe tu nombre completo como firma digital" />
        <span className="field-hint">Al escribir tu nombre confirmas que la información es verídica y aceptas el reglamento.</span>
        {errors.firma && <span className="field-error">{errors.firma}</span>}
      </div>
    </div>
  );
}
