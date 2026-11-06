export default function SecIdentificacion({ formData, set, errors, files, setFile, removeFile, prop }) {
  const secDesc = prop
    ? `Requerido por NOM-010-TUR y regulaciones de hospedaje en ${prop.city}`
    : 'Requerido por normativa de hospedaje';
  const legalText = prop
    ? prop.legal.idInfoBody
    : 'La <strong>Ley General de Turismo (Art. 61)</strong> y la <strong>NOM-010-TUR-2001</strong> obligan a los prestadores de servicios de hospedaje a registrar la identidad de sus huéspedes.';

  const FileUpload = ({ field, icon, title, sub, formats, accept, capture }) => {
    const file = files[field];
    return (
      <>
        <div className={`file-upload${file ? ' has-file' : ''}`}>
          <input type="file" accept={accept} capture={capture}
            onChange={e => e.target.files[0] && setFile(field, e.target.files[0])} />
          <span className="upload-icon">{icon}</span>
          <div className="upload-title">{title}</div>
          <div className="upload-sub">{sub}</div>
          <div className="upload-formats">{formats}</div>
        </div>
        {file && (
          <div className="file-preview">
            <span>{file.name}</span>
            <button className="file-remove" onClick={() => removeFile(field)}>✕</button>
          </div>
        )}
      </>
    );
  };

  return (
    <div className="card-section">
      <div className="section-title-bar">
        <div className="section-icon icon-2">🪪</div>
        <div className="section-heading">
          <h2>Identificación Oficial</h2>
          <p>{secDesc}</p>
        </div>
      </div>
      <div className="info-box">
        <span className="info-box-icon">⚖️</span>
        <div className="info-box-text" dangerouslySetInnerHTML={{ __html: legalText }} />
      </div>
      <div className="form-grid">
        <div className="field">
          <label>Tipo de Identificación <span className="req">*</span></label>
          <select className={errors.tipoId ? 'error' : ''} value={formData.tipoId} onChange={e => set('tipoId', e.target.value)}>
            <option value="">— Selecciona —</option>
            <option>INE / IFE</option><option>Pasaporte Mexicano</option>
            <option>Pasaporte Extranjero</option><option>Cédula Profesional</option>
            <option>Cartilla Militar</option><option>Forma Migratoria</option>
          </select>
          {errors.tipoId && <span className="field-error">{errors.tipoId}</span>}
        </div>
        <div className="field">
          <label>Número de Identificación <span className="req">*</span></label>
          <input type="text" className={errors.numId ? 'error' : ''} value={formData.numId} onChange={e => set('numId', e.target.value)} placeholder="Ej. ROML890312..." />
          {errors.numId && <span className="field-error">{errors.numId}</span>}
        </div>
        <div className="field">
          <label>Vigencia (Fecha Vencimiento) <span className="req">*</span></label>
          <input type="date" className={errors.vigenciaId ? 'error' : ''} value={formData.vigenciaId} onChange={e => set('vigenciaId', e.target.value)} />
          {errors.vigenciaId && <span className="field-error">{errors.vigenciaId}</span>}
        </div>
        <div className="field">
          <label>CURP <span className="tip">solo mexicanos</span></label>
          <input type="text" value={formData.curp} onChange={e => set('curp', e.target.value.toUpperCase())} placeholder="AAAA000000AAAAAA00" maxLength={18} style={{ textTransform: 'uppercase' }} />
          <span className="field-hint">18 caracteres alfanuméricos</span>
        </div>
        <div className="field span-2">
          <label>Foto Frontal de ID <span className="req">*</span></label>
          <FileUpload field="fileFront" icon="📷" title="Parte frontal de tu identificación" sub="Arrastra o toca para seleccionar" formats="JPG · PNG · HEIC · PDF · Máx. 10MB" accept="image/*,.pdf" />
          {errors.fileFront && <span className="field-error">{errors.fileFront}</span>}
        </div>
        <div className="field span-2">
          <label>Foto Trasera de ID <span className="tip">si aplica</span></label>
          <FileUpload field="fileBack" icon="🔄" title="Parte trasera (opcional para pasaporte)" sub="Arrastra o toca para seleccionar" formats="JPG · PNG · HEIC · PDF · Máx. 10MB" accept="image/*,.pdf" />
        </div>
        <div className="field span-2">
          <label>Selfie con Identificación <span className="req">*</span> <span className="tip">estándar Airbnb / Vrbo</span></label>
          <FileUpload field="fileSelfie" icon="🤳" title="Selfie sosteniendo tu identificación" sub="Requerido por Airbnb y plataformas de renta vacacional" formats="JPG · PNG · HEIC · Máx. 10MB" accept="image/*" capture="user" />
          {errors.fileSelfie && <span className="field-error">{errors.fileSelfie}</span>}
        </div>
      </div>
    </div>
  );
}
