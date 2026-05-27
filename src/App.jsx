import { useState, useEffect } from 'react';
import { PROPERTIES } from './data/properties';
import { useFormState } from './hooks/useFormState';
import ProgressBar from './components/ProgressBar';
import PropBanner from './components/PropBanner';
import SecDatosPersonales from './components/sections/SecDatosPersonales';
import SecIdentificacion from './components/sections/SecIdentificacion';
import SecEstancia from './components/sections/SecEstancia';
import SecVehiculo from './components/sections/SecVehiculo';
import SecAcuerdos from './components/sections/SecAcuerdos';
import SuccessScreen from './components/SuccessScreen';

const TOTAL_STEPS = 5;

export default function App() {
  const [currentStep, setCurrentStep] = useState(0);
  const [submitted, setSubmitted] = useState(false);
  const [folio, setFolio] = useState('');
  const { formData, set, counts, setCount, files, setFile, removeFile, errors, addError, setErrors } = useFormState();

  // Lee ?prop= de la URL
  const propId = new URLSearchParams(window.location.search).get('prop')
    || new URLSearchParams(window.location.search).get('propiedad')
    || new URLSearchParams(window.location.search).get('id');
  const prop = propId ? (PROPERTIES[propId] || null) : null;
  const propFound = propId ? !!PROPERTIES[propId] : true;

  // Aplica clase al <body> y <title>
  useEffect(() => {
    document.body.className = prop ? prop.cssClass : 'prop-default';
    document.title = prop ? `MarHost · Registro · ${prop.name}` : 'MarHost · Registro de Huésped';
  }, [prop]);

  const validate = (step) => {
    const newErrors = {};
    if (step === 0) {
      ['nombre', 'apellidoP', 'email', 'telefono', 'direccion', 'ciudad', 'estado'].forEach(f => {
        if (!formData[f]?.trim()) newErrors[f] = f === 'nombre' ? 'Este campo es obligatorio' : 'Requerido';
      });
      if (formData.email && !/^[^\s@]+@[^\s@]+\.[^\s@]+$/.test(formData.email)) newErrors.email = 'Ingresa un correo válido';
      if (!formData.fechaNac) { newErrors.fechaNac = 'Debes ser mayor de 18 años'; }
      else { const age = (new Date() - new Date(formData.fechaNac)) / (365.25 * 24 * 3600 * 1000); if (age < 18) newErrors.fechaNac = 'Debes ser mayor de 18 años'; }
      if (!formData.sexo) newErrors.sexo = 'Selecciona una opción';
      if (!formData.nacionalidad) newErrors.nacionalidad = 'Selecciona una opción';
    }
    if (step === 1) {
      if (!formData.tipoId) newErrors.tipoId = 'Selecciona el tipo de ID';
      if (!formData.numId?.trim()) newErrors.numId = 'Requerido';
      if (!formData.vigenciaId || new Date(formData.vigenciaId) < new Date()) newErrors.vigenciaId = 'La ID debe estar vigente';
      if (!files.fileFront) newErrors.fileFront = 'Sube la fotografía del frente de tu ID';
      if (!files.fileSelfie) newErrors.fileSelfie = 'La selfie con ID es obligatoria';
    }
    if (step === 2) {
      ['checkin', 'checkout', 'horaLlegada', 'motivoVisita'].forEach(f => {
        if (!formData[f]) newErrors[f] = 'Este campo es obligatorio';
      });
    }
    if (step === 3) {
      if (!formData.emergNombre?.trim()) newErrors.emergNombre = 'Requerido';
      if (!formData.emergTel?.trim()) newErrors.emergTel = 'Ingresa un teléfono válido';
      if (!formData.emergParentesco) newErrors.emergParentesco = 'Selecciona el parentesco';
    }
    if (step === 4) {
      const req = ['acuFumar', 'acuRuido', 'acuDanios', 'acuOcupantes', 'acuCancelacion', 'privacidad', 'veracidad'];
      if (!req.every(id => formData[id])) newErrors.acuerdos = 'Debes aceptar todos los acuerdos obligatorios y el aviso de privacidad.';
      if (!formData.firma?.trim()) newErrors.firma = 'La firma electrónica es obligatoria';
    }
    setErrors(newErrors);
    return Object.keys(newErrors).length === 0;
  };

  const goStep = (n) => { if (n < currentStep) { setCurrentStep(n); window.scrollTo({ top: 0, behavior: 'smooth' }); } };
  const nextStep = () => { if (validate(currentStep) && currentStep < TOTAL_STEPS - 1) { setCurrentStep(s => s + 1); window.scrollTo({ top: 0, behavior: 'smooth' }); } };
  const prevStep = () => { if (currentStep > 0) { setCurrentStep(s => s - 1); window.scrollTo({ top: 0, behavior: 'smooth' }); } };

  const submitForm = () => {
    if (!validate(4)) return;
    const prefix = prop ? prop.id.substring(0, 3).toUpperCase() : 'MH';
    setFolio(`${prefix}-2026-${String(Math.floor(Math.random() * 9000) + 1000)}`);
    setSubmitted(true);
    window.scrollTo({ top: 0, behavior: 'smooth' });
  };

  const legalNotice = prop
    ? prop.legal.notice
    : 'Sus datos personales son tratados conforme a la <strong>LFPDPPP</strong> y la <strong>NOM-010-TUR-2001</strong>. · MarHost © 2026';

  const legalBadge = prop
    ? prop.legal.badge
    : '⚖️  LFPDPPP · NOM-010-TUR · Legislación Veracruz';

  const sections = [
    <SecDatosPersonales formData={formData} set={set} errors={errors} />,
    <SecIdentificacion formData={formData} set={set} errors={errors} files={files} setFile={setFile} removeFile={removeFile} prop={prop} />,
    <SecEstancia formData={formData} set={set} errors={errors} counts={counts} setCount={(f, d) => setCount(f, d, prop ? prop.maxPersons : 6)} prop={prop} />,
    <SecVehiculo formData={formData} set={set} errors={errors} prop={prop} />,
    <SecAcuerdos formData={formData} set={set} errors={errors} prop={prop} />,
  ];

  return (
    <div className="page">
      {/* Banner o not-found */}
      {!propFound
        ? <PropBanner prop={null} />
        : prop && <PropBanner prop={prop} />
      }

      {/* Header */}
      <div className="form-header">
        <a className="header-logo">
          <div className="logo-mark">{prop ? prop.emoji : '🌊'}</div>
          <div className="logo-text">Mar<span>Host</span></div>
        </a>
        <h1>Registro de <em>Huésped</em></h1>
        <p>{prop ? prop.ui.headerDesc : 'Completa tu registro para confirmar la reservación. Tus datos están protegidos conforme a la legislación vigente.'}</p>
        <div className="legal-badge">{legalBadge}</div>
      </div>

      {/* Progress */}
      {!submitted && (
        <ProgressBar currentStep={currentStep} totalSteps={TOTAL_STEPS} onGoStep={goStep} />
      )}
      {submitted && (
        <ProgressBar currentStep={TOTAL_STEPS} totalSteps={TOTAL_STEPS} onGoStep={() => {}} />
      )}

      {/* Form card */}
      <div className="form-card">
        {submitted
          ? <SuccessScreen folio={folio} prop={prop} />
          : <>
              {sections[currentStep]}
              <div className="card-footer">
                <span className="step-indicator">Paso {currentStep + 1} de {TOTAL_STEPS}</span>
                <div style={{ display: 'flex', gap: '.8rem', flexWrap: 'wrap' }}>
                  {currentStep > 0 && <button className="btn-back" onClick={prevStep}>← Anterior</button>}
                  {currentStep < TOTAL_STEPS - 1 && <button className="btn-next" onClick={nextStep}>Continuar →</button>}
                  {currentStep === TOTAL_STEPS - 1 && <button className="btn-submit" onClick={submitForm}>✓ &nbsp;Enviar Registro</button>}
                </div>
              </div>
            </>
        }
      </div>

      {/* Legal footer */}
      <div className="legal-notice" dangerouslySetInnerHTML={{ __html: legalNotice }} />
    </div>
  );
}
