export default function SecVehiculo({ formData, set, errors, prop }) {
  const vehiculoInfo = prop
    ? prop.ui.vehiculoInfo
    : 'El registro vehicular puede ser requerido para el acceso al estacionamiento del inmueble.';

  return (
    <div className="card-section">
      <div className="section-title-bar">
        <div className="section-icon icon-2">🚗</div>
        <div className="section-heading">
          <h2>Vehículo y Emergencia</h2>
          <p>{prop ? prop.ui.sec3Desc : 'Registro vehicular y contacto de emergencia'}</p>
        </div>
      </div>
      <div className="info-box blue">
        <span className="info-box-icon">ℹ️</span>
        <div className="info-box-text" dangerouslySetInnerHTML={{ __html: vehiculoInfo }} />
      </div>
      <div className="form-grid">
        <div className="field span-2">
          <label>¿Llega en vehículo propio?</label>
          <div className="radio-group" style={{ flexDirection: 'row', gap: '2rem' }}>
            <label className="radio-item">
              <input type="radio" name="tieneVehiculo" value="si" checked={formData.tieneVehiculo === 'si'} onChange={() => set('tieneVehiculo', 'si')} />
              <span className="radio-label"><strong>Sí</strong></span>
            </label>
            <label className="radio-item">
              <input type="radio" name="tieneVehiculo" value="no" checked={formData.tieneVehiculo === 'no'} onChange={() => set('tieneVehiculo', 'no')} />
              <span className="radio-label"><strong>No</strong></span>
            </label>
          </div>
        </div>
        {formData.tieneVehiculo === 'si' && (
          <div style={{ gridColumn: '1 / -1' }}>
            <div className="form-grid">
              <div className="field"><label>Marca</label><input type="text" value={formData.vehiculoMarca} onChange={e => set('vehiculoMarca', e.target.value)} placeholder="Ej. Nissan" /></div>
              <div className="field"><label>Modelo</label><input type="text" value={formData.vehiculoModelo} onChange={e => set('vehiculoModelo', e.target.value)} placeholder="Ej. Versa" /></div>
              <div className="field"><label>Color</label><input type="text" value={formData.vehiculoColor} onChange={e => set('vehiculoColor', e.target.value)} placeholder="Ej. Blanco" /></div>
              <div className="field"><label>Año</label><input type="number" value={formData.vehiculoAnio} onChange={e => set('vehiculoAnio', e.target.value)} placeholder="Ej. 2020" min="1990" max="2026" /></div>
              <div className="field"><label>Placas <span className="req">*</span></label><input type="text" value={formData.vehiculoPlacas} onChange={e => set('vehiculoPlacas', e.target.value.toUpperCase())} placeholder="ABC-123-D" style={{ textTransform: 'uppercase' }} /></div>
              <div className="field">
                <label>Estado de Placas</label>
                <select value={formData.vehiculoEstado} onChange={e => set('vehiculoEstado', e.target.value)}>
                  <option value="">— Selecciona —</option>
                  <option>Veracruz</option><option>CDMX</option><option>Jalisco</option>
                  <option>Nuevo León</option><option>Puebla</option><option>Otro estado</option><option>Extranjero</option>
                </select>
              </div>
            </div>
          </div>
        )}
      </div>
      <hr className="divider" />
      <div className="sub-header">
        <div className="section-icon icon-1" style={{ width: 36, height: 36, fontSize: '1rem' }}>🆘</div>
        <div>
          <h3>Contacto de Emergencia</h3>
          <p className="field-hint">Requerido por normativa de hospedaje en México</p>
        </div>
      </div>
      <div className="form-grid">
        <div className="field">
          <label>Nombre completo <span className="req">*</span></label>
          <input type="text" className={errors.emergNombre ? 'error' : ''} value={formData.emergNombre} onChange={e => set('emergNombre', e.target.value)} placeholder="Nombre del contacto" />
          {errors.emergNombre && <span className="field-error">{errors.emergNombre}</span>}
        </div>
        <div className="field">
          <label>Parentesco <span className="req">*</span></label>
          <select className={errors.emergParentesco ? 'error' : ''} value={formData.emergParentesco} onChange={e => set('emergParentesco', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Padre / Madre</option><option>Cónyuge / Pareja</option><option>Hermano/a</option>
            <option>Hijo/a</option><option>Otro familiar</option><option>Amigo/a</option>
          </select>
          {errors.emergParentesco && <span className="field-error">{errors.emergParentesco}</span>}
        </div>
        <div className="field">
          <label>Teléfono <span className="req">*</span></label>
          <input type="tel" className={errors.emergTel ? 'error' : ''} value={formData.emergTel} onChange={e => set('emergTel', e.target.value)} placeholder="+52 000 000 0000" />
          {errors.emergTel && <span className="field-error">{errors.emergTel}</span>}
        </div>
        <div className="field">
          <label>Ciudad del contacto</label>
          <input type="text" value={formData.emergCiudad} onChange={e => set('emergCiudad', e.target.value)} placeholder="Ej. Monterrey, NL" />
        </div>
      </div>
    </div>
  );
}
