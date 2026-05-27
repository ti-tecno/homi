export default function PropBanner({ prop }) {
  if (!prop) return (
    <div className="prop-not-found">
      <span style={{ fontSize: '1.4rem' }}>⚠️</span>
      <p><strong>Propiedad no encontrada.</strong> El enlace que recibiste no incluye una propiedad válida. Por favor contacta al arrendador para obtener el link correcto.</p>
    </div>
  );

  return (
    <div className="prop-banner">
      <div className="prop-banner-left">
        <div className="prop-pill">{prop.city}</div>
        <div>
          <div className="prop-name-banner">{prop.name}</div>
          <div className="prop-address-banner">{prop.address}</div>
        </div>
      </div>
      <div className="prop-badge-right">{prop.state} · Máx. {prop.maxPersons} pers.</div>
    </div>
  );
}
