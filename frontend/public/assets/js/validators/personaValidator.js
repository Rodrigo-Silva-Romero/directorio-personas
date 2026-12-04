const LONGITUD_MAXIMA_NOMBRE = 100;
const LONGITUD_MAXIMA_EMAIL = 254;

const PATRON_NOMBRE = /^[\p{L} ]+$/u;
const PATRON_PARTE_LOCAL_EMAIL = /^(?!\.)(?!.*\.\.)(?!.*\.$)[a-z0-9!#$%&'*+\/=?^_`{|}~.-]{1,64}$/i;
const PATRON_DOMINIO_EMAIL = /^(?:[a-z0-9](?:[a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z](?:[a-z0-9-]{0,61}[a-z0-9])?$/i;
const PATRON_TELEFONO = /^09[0-9]{7}$/;

export function validarNombre(nombre) {
  // PHP usa el valor recortado solo para comprobar si el campo está vacío.
  const nombreRecortado = typeof nombre === "string" ? nombre.trim() : nombre;
  if (nombreRecortado == null || nombreRecortado === "") {
    return "El nombre es obligatorio.";
  }

  if (typeof nombre !== "string") {
    return "El campo nombre debe ser una cadena de texto.";
  }

  if ([...nombre].length > LONGITUD_MAXIMA_NOMBRE) {
    return "El nombre no puede superar los 100 caracteres.";
  }

  if (!PATRON_NOMBRE.test(nombre)) {
    return "El nombre solo puede contener letras y espacios.";
  }

  return null;
}

export function validarEmail(email) {
  const emailRecortado = typeof email === "string" ? email.trim() : email;
  if (emailRecortado == null || emailRecortado === "") {
    return "El email es obligatorio.";
  }

  if (typeof email !== "string") {
    return "El campo email debe ser una cadena de texto.";
  }

  if (email.length > LONGITUD_MAXIMA_EMAIL) {
    return "El email no puede superar los 254 caracteres.";
  }

  const [parteLocal, dominio, ...sobrantes] = email.split("@");
  if (
    !dominio ||
    sobrantes.length > 0 ||
    !PATRON_PARTE_LOCAL_EMAIL.test(parteLocal) ||
    !PATRON_DOMINIO_EMAIL.test(dominio)
  ) {
    return "El formato del email no es válido.";
  }

  return null;
}

export function validarTelefono(telefono) {
  if (telefono == null || telefono === "") {
    return null;
  }

  if (typeof telefono !== "string") {
    return "El campo telefono debe ser una cadena de texto o null.";
  }

  if (!PATRON_TELEFONO.test(telefono)) {
    return "El teléfono debe contener exactamente 9 dígitos y comenzar con 09, sin espacios, guiones ni código de país.";
  }

  return null;
}

export function validarPersona(persona) {
  const errores = {};
  const nombre = validarNombre(persona?.nombre);
  const email = validarEmail(persona?.email);
  const telefono = validarTelefono(persona?.telefono);

  if (nombre) errores.nombre = nombre;
  if (email) errores.email = email;
  if (telefono) errores.telefono = telefono;

  return errores;
}
