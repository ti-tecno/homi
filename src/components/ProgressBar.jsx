export default function ProgressBar({ currentStep, totalSteps, onGoStep }) {
  const fill = (currentStep / (totalSteps - 1)) * 100;
  const labels = ['Datos\nPersonales', 'Identificación', 'Estancia &\nOcupantes', 'Vehículo &\nEmergencia', 'Acuerdos &\nFirma'];

  return (
    <div className="progress-wrap">
      <div className="progress-steps">
        <div className="progress-fill" style={{ width: fill + '%' }} />
        {labels.map((label, i) => (
          <div key={i} className="step-dot" onClick={() => onGoStep(i)}>
            <div className={`dot-circle ${i < currentStep ? 'done' : i === currentStep ? 'active' : ''}`}>
              {i < currentStep ? '✓' : `0${i + 1}`}
            </div>
            <div className={`dot-label ${i < currentStep ? 'done' : i === currentStep ? 'active' : ''}`}>
              {label.split('\n').map((line, j) => <span key={j}>{line}{j === 0 && label.includes('\n') ? <br /> : ''}</span>)}
            </div>
          </div>
        ))}
      </div>
    </div>
  );
}
