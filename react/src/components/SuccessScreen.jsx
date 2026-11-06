export default function SuccessScreen({ folio, prop }) {
  const msg = prop ? prop.ui.successMsg : 'Tu información ha sido recibida y verificada. Recibirás un correo de confirmación con los detalles de tu estancia.';
  return (
    <div className="success-screen">
      <div className="success-icon">✅</div>
      <h2>¡Registro <em>completado!</em></h2>
      <p>{msg}</p>
      <div className="folio-badge">FOLIO: {folio}</div>
      <p style={{ fontSize: '.8rem', color: 'var(--muted)', marginBottom: '1.5rem' }}>Guarda este folio. Será solicitado al hacer check-in.</p>
      <button className="btn-next" onClick={() => window.print()}>🖨️ &nbsp;Imprimir comprobante</button>
    </div>
  );
}
