import { useState } from 'react';

export function useFormState() {
  const [formData, setFormData] = useState({
    nombre: '', apellidoP: '', apellidoM: '', fechaNac: '', sexo: '', nacionalidad: '',
    email: '', telefono: '', telefonoAlt: '', direccion: '', ciudad: '', estado: '', cp: '', ocupacion: '',
    tipoId: '', numId: '', vigenciaId: '', curp: '',
    checkin: '', checkout: '', horaLlegada: '', motivoVisita: '',
    acompNombre: '', acompRelacion: '', acompTel: '', acompId: '',
    tieneVehiculo: 'no', vehiculoMarca: '', vehiculoModelo: '', vehiculoColor: '',
    vehiculoAnio: '', vehiculoPlacas: '', vehiculoEstado: '',
    emergNombre: '', emergParentesco: '', emergTel: '', emergCiudad: '',
    acuFumar: false, acuRuido: false, acuMascotas: false, acuDanios: false,
    acuOcupantes: false, acuCancelacion: false, privacidad: false, veracidad: false, marketing: false,
    firma: ''
  });

  const [counts, setCounts] = useState({ adultos: 1, menores: 0, mascotas: 0 });
  const [files, setFiles] = useState({ fileFront: null, fileBack: null, fileSelfie: null });
  const [errors, setErrors] = useState({});

  const set = (field, value) => {
    setFormData(prev => ({ ...prev, [field]: value }));
    if (errors[field]) setErrors(prev => { const e = { ...prev }; delete e[field]; return e; });
  };

  const setCount = (field, delta, maxPersons) => {
    setCounts(prev => {
      const nv = Math.max(0, prev[field] + delta);
      if (field === 'adultos' && nv < 1) return prev;
      const total = (field === 'adultos' ? nv : prev.adultos) + (field === 'menores' ? nv : prev.menores);
      if (total > maxPersons) { alert(`Capacidad máxima: ${maxPersons} personas`); return prev; }
      return { ...prev, [field]: nv };
    });
  };

  const setFile = (field, file) => setFiles(prev => ({ ...prev, [field]: file }));
  const removeFile = (field) => setFiles(prev => ({ ...prev, [field]: null }));

  const addError = (field, msg) => setErrors(prev => ({ ...prev, [field]: msg }));
  const clearErrors = () => setErrors({});

  return { formData, set, counts, setCount, files, setFile, removeFile, errors, addError, clearErrors, setErrors };
}
