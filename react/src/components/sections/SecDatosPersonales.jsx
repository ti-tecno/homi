export default function SecDatosPersonales({ formData, set, errors }) {
  return (
    <div className="card-section">
      <div className="section-title-bar">
        <div className="section-icon icon-1">👤</div>
        <div className="section-heading">
          <h2>Datos Personales</h2>
          <p>Información del huésped titular de la reservación</p>
        </div>
      </div>
      <div className="form-grid">
        <div className="field">
          <label>Nombre(s) <span className="req">*</span></label>
          <input type="text" className={errors.nombre ? 'error' : ''} value={formData.nombre} onChange={e => set('nombre', e.target.value)} placeholder="Ej. María Fernanda" />
          {errors.nombre && <span className="field-error">{errors.nombre}</span>}
        </div>
        <div className="field">
          <label>Apellido Paterno <span className="req">*</span></label>
          <input type="text" className={errors.apellidoP ? 'error' : ''} value={formData.apellidoP} onChange={e => set('apellidoP', e.target.value)} placeholder="Ej. Rodríguez" />
          {errors.apellidoP && <span className="field-error">{errors.apellidoP}</span>}
        </div>
        <div className="field">
          <label>Apellido Materno</label>
          <input type="text" value={formData.apellidoM} onChange={e => set('apellidoM', e.target.value)} placeholder="Ej. López" />
        </div>
        <div className="field">
          <label>Fecha de Nacimiento <span className="req">*</span></label>
          <input type="date" className={errors.fechaNac ? 'error' : ''} value={formData.fechaNac} onChange={e => set('fechaNac', e.target.value)} />
          <span className="field-hint">Debes ser mayor de 18 años</span>
          {errors.fechaNac && <span className="field-error">{errors.fechaNac}</span>}
        </div>
        <div className="field">
          <label>Sexo <span className="req">*</span></label>
          <select className={errors.sexo ? 'error' : ''} value={formData.sexo} onChange={e => set('sexo', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Femenino</option><option>Masculino</option>
            <option>No binario</option><option>Prefiero no decir</option>
          </select>
          {errors.sexo && <span className="field-error">{errors.sexo}</span>}
        </div>
        <div className="field">
          <label>Nacionalidad <span className="req">*</span></label>
          <select className={errors.nacionalidad ? 'error' : ''} value={formData.nacionalidad} onChange={e => set('nacionalidad', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>Mexicana</option><option>Estadounidense</option>
            <option>Canadiense</option><option>Española</option><option>Otra</option>
          </select>
          {errors.nacionalidad && <span className="field-error">{errors.nacionalidad}</span>}
        </div>
        <div className="field span-2">
          <label>Correo Electrónico <span className="req">*</span></label>
          <input type="email" className={errors.email ? 'error' : ''} value={formData.email} onChange={e => set('email', e.target.value)} placeholder="correo@ejemplo.com" />
          {errors.email && <span className="field-error">{errors.email}</span>}
        </div>
        <div className="field">
          <label>Teléfono Celular <span className="req">*</span> <span className="tip">incluye LADA</span></label>
          <input type="tel" className={errors.telefono ? 'error' : ''} value={formData.telefono} onChange={e => set('telefono', e.target.value)} placeholder="+52 000 000 0000" />
          {errors.telefono && <span className="field-error">{errors.telefono}</span>}
        </div>
        <div className="field">
          <label>WhatsApp / Teléfono Alternativo</label>
          <input type="tel" value={formData.telefonoAlt} onChange={e => set('telefonoAlt', e.target.value)} placeholder="+52 000 000 0000" />
        </div>
        <div className="field span-2">
          <label>Dirección de Residencia <span className="req">*</span></label>
          <input type="text" className={errors.direccion ? 'error' : ''} value={formData.direccion} onChange={e => set('direccion', e.target.value)} placeholder="Calle, Número, Colonia" />
          {errors.direccion && <span className="field-error">{errors.direccion}</span>}
        </div>
        <div className="field">
          <label>Ciudad <span className="req">*</span></label>
          <input type="text" className={errors.ciudad ? 'error' : ''} value={formData.ciudad} onChange={e => set('ciudad', e.target.value)} placeholder="Ciudad de origen" />
          {errors.ciudad && <span className="field-error">{errors.ciudad}</span>}
        </div>
        <div className="field">
          <label>Estado / País <span className="req">*</span></label>
          <input type="text" className={errors.estado ? 'error' : ''} value={formData.estado} onChange={e => set('estado', e.target.value)} placeholder="Ej. Nuevo León" />
          {errors.estado && <span className="field-error">{errors.estado}</span>}
        </div>
        <div className="field">
          <label>Código Postal</label>
          <input type="text" value={formData.cp} onChange={e => set('cp', e.target.value)} placeholder="00000" maxLength={5} />
        </div>
        <div className="field">
          <label>Ocupación / Profesión</label>
          <input type="text" value={formData.ocupacion} onChange={e => set('ocupacion', e.target.value)} placeholder="Ej. Docente, Ingeniero..." />
        </div>
      </div>
    </div>
  );
}
