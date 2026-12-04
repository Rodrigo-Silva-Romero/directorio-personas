const MAXIMO_REGISTROS = 8;
const DURACION_EXITO = 3000;
let temporizadorExito;
const CAMPOS = {
  nombre: ["person-name", "name-feedback"],
  email: ["person-email", "email-feedback"],
  telefono: ["person-phone", "phone-feedback"],
};
const formatoFecha = new Intl.DateTimeFormat("es-UY", {
  day: "numeric",
  month: "short",
  year: "numeric",
  timeZone: "America/Montevideo",
});

function crearElemento(etiqueta, clases, texto) {
  const elemento = document.createElement(etiqueta);
  if (clases) elemento.className = clases;
  if (texto !== undefined) elemento.textContent = texto;
  return elemento;
}

function crearDato(clase, etiqueta, valor) {
  const contenedor = crearElemento("div", `person-detail ${clase}`);
  contenedor.append(crearElemento("span", "detail-label", etiqueta), valor);
  return contenedor;
}

function crearFecha(fechaRegistro) {
  const fecha = new Date(fechaRegistro ?? NaN);
  if (!Number.isFinite(fecha.getTime())) {
    const sinFecha = crearElemento("span", "", "—");
    sinFecha.setAttribute("aria-label", "Sin fecha de registro");
    return sinFecha;
  }

  const texto = formatoFecha.format(fecha).replace(".", "");
  const elemento = crearElemento("time", "", texto);
  elemento.dateTime = fecha.toISOString();
  return elemento;
}

function crearRegistro(persona, esNueva) {
  const fila = crearElemento("li", "directory-grid person-row");
  if (esNueva) fila.classList.add("is-new");

  const palabras = persona.nombre.trim().split(/\s+/u);
  const iniciales = palabras.slice(0, 2).map(palabra => [...palabra][0] ?? "")
    .join("").toLocaleUpperCase("es-UY");
  const avatar = crearElemento("span", "avatar", iniciales);
  avatar.setAttribute("aria-hidden", "true");

  const email = crearDato("email", "Email", crearElemento("span", "", persona.email));
  const identidad = crearElemento("div", "person-identity");
  identidad.append(crearElemento("strong", "", persona.nombre), email);
  const nombre = crearElemento("div", "person-name");
  nombre.append(avatar, identidad);

  const numero = crearElemento("span", "", persona.telefono || "—");
  if (!persona.telefono) {
    numero.setAttribute("aria-label", "Sin teléfono");
  }

  fila.append(
    nombre,
    crearDato("phone", "Teléfono", numero),
    crearDato("date", "Fecha de registro", crearFecha(persona.fechaRegistro))
  );
  return fila;
}

export function renderizarPersonas(personas, { idNuevaPersona, cambioPagina = false } = {}) {
  const listado = document.getElementById("people-list");
  const filas = personas.slice(0, MAXIMO_REGISTROS).map(persona =>
    crearRegistro(persona, idNuevaPersona != null && persona.id === idNuevaPersona)
  );

  listado.classList.remove("is-page-leaving");
  listado.classList.toggle("is-page-entering", cambioPagina);
  listado.replaceChildren(...filas);
}

function crearBotonPagina(pagina, actual, cambioPagina) {
  const boton = crearElemento("button", "btn page-button", String(pagina));
  boton.type = "button";
  boton.dataset.page = String(pagina);
  boton.setAttribute("aria-label", `Página ${pagina}`);
  if (actual) {
    boton.setAttribute("aria-current", "page");
    boton.classList.add("current-page");
    if (cambioPagina) boton.classList.add("is-page-entering");
  }
  return boton;
}

export function renderizarPaginacion(
  { paginaActual, registrosPorPagina, totalRegistros, totalPaginas },
  { cantidadVisible, cambioPagina = false, enfocarPagina = false } = {}
) {
  const nav = document.getElementById("pagination");
  const teniaFoco = nav.contains(document.activeElement);
  const anterior = nav.querySelector('[data-page-action="previous"]');
  const siguiente = nav.querySelector('[data-page-action="next"]');
  anterior.disabled = totalPaginas === 0 || paginaActual <= 1;
  siguiente.disabled = paginaActual >= totalPaginas;

  const mostrarTodas = totalPaginas <= 5;
  const paginasVisibles = mostrarTodas
    ? Array.from({ length: totalPaginas }, (_, indice) => indice + 1)
    : [...new Set([1, paginaActual - 1, paginaActual, paginaActual + 1, totalPaginas])]
      .filter(pagina => pagina >= 1 && pagina <= totalPaginas)
      .sort((a, b) => a - b);
  const controles = [anterior];
  let paginaPrevia = 0;
  for (const pagina of paginasVisibles) {
    if (paginaPrevia > 0 && pagina - paginaPrevia > 1) {
      const separador = crearElemento("span", "align-self-center", "…");
      separador.setAttribute("aria-hidden", "true");
      controles.push(separador);
    }
    controles.push(crearBotonPagina(pagina, pagina === paginaActual, cambioPagina));
    paginaPrevia = pagina;
  }
  controles.push(siguiente);

  nav.replaceChildren(...controles);
  if (enfocarPagina || teniaFoco) {
    const destinoFoco = nav.querySelector('[aria-current="page"]')
      ?? nav.querySelector("button:not(:disabled)");
    destinoFoco?.focus({ preventScroll: true });
  }

  const desplazamiento = (paginaActual - 1) * registrosPorPagina;
  const disponibles = Math.max(0, totalRegistros - desplazamiento);
  const visibles = Math.min(cantidadVisible ?? registrosPorPagina, disponibles, MAXIMO_REGISTROS);
  const rango = visibles > 0 ? `${desplazamiento + 1}–${desplazamiento + visibles}` : "0";
  document.getElementById("page-summary").replaceChildren(
    crearElemento("strong", "", rango),
    ` de ${totalRegistros} ${totalRegistros === 1 ? "registro" : "registros"}`
  );
  document.getElementById("people-total").textContent = totalRegistros;
}

export function establecerEstadoDirectorio(estado, { conBusqueda = false } = {}) {
  const directorio = document.getElementById("directory");
  if (estado === "empty") {
    directorio.querySelector(".state-empty strong").textContent = conBusqueda
      ? "No se encontraron resultados"
      : "El directorio está vacío";
    directorio.querySelector(".state-empty p").textContent = conBusqueda
      ? "Prueba con otro nombre o email."
      : "Los registros aparecerán cuando añadas una persona.";
  }
  directorio.dataset.state = estado;
  directorio.setAttribute("aria-busy", String(estado === "loading"));
  document.getElementById("retry-directory").hidden = estado !== "error";
}

export async function animarSalidaPagina() {
  const listado = document.getElementById("people-list");
  listado.classList.remove("is-page-entering");
  listado.classList.add("is-page-leaving");

  try {
    const salida = listado.getAnimations?.().find(animacion => animacion.animationName === "page-out");
    await salida?.finished;
  } catch {
    // La transición es opcional y un fallo visual no debe detener la actualización.
  } finally {
    listado.classList.remove("is-page-leaving");
  }
}

export function mostrarEstadoCampo(campo, { mensaje = "", valido = false } = {}) {
  if (!Object.hasOwn(CAMPOS, campo)) return;

  const [idInput, idFeedback] = CAMPOS[campo];
  const input = document.getElementById(idInput);
  const invalido = Boolean(mensaje);
  input.classList.toggle("is-invalid", invalido);
  input.classList.toggle("is-valid", !invalido && valido);
  if (invalido || valido) {
    input.setAttribute("aria-invalid", String(invalido));
  } else {
    input.removeAttribute("aria-invalid");
  }

  document.getElementById(idFeedback).textContent = mensaje;
}

export function mostrarErroresFormulario(errores) {
  for (const campo of Object.keys(CAMPOS)) {
    mostrarEstadoCampo(campo, { mensaje: errores[campo] });
  }
}

export function mostrarMensajeFormulario(mensaje = "", tipo) {
  clearTimeout(temporizadorExito);
  const formulario = document.getElementById("registration-form");
  const estado = document.getElementById("registration-status");
  formulario.classList.remove("is-success");
  estado.classList.toggle("is-error", Boolean(mensaje) && tipo === "error");
  estado.textContent = mensaje;

  if (mensaje && tipo === "success") {
    // Aplica la retirada de la clase antes de reactivar la misma animación.
    void formulario.offsetWidth;
    formulario.classList.add("is-success");
    temporizadorExito = setTimeout(limpiarEstadoExito, DURACION_EXITO);
  }
}

export function limpiarEstadoExito() {
  if (document.getElementById("registration-form").classList.contains("is-success")) {
    mostrarMensajeFormulario();
  }
}

export function mostrarErrorRegistro({ campo, message }) {
  if (Object.hasOwn(CAMPOS, campo) && message) {
    mostrarMensajeFormulario();
    mostrarEstadoCampo(campo, { mensaje: message });
  } else {
    mostrarMensajeFormulario(message || "No se pudo registrar la persona. Inténtalo nuevamente.", "error");
  }
}

export function limpiarErroresFormulario() {
  mostrarErroresFormulario({});
  mostrarMensajeFormulario();
}

export function limpiarFormulario() {
  document.getElementById("registration-form").reset();
  limpiarErroresFormulario();
}

export function establecerRegistroEnProceso(enProceso) {
  const boton = document.getElementById("register-button");
  if (enProceso) limpiarEstadoExito();
  boton.disabled = enProceso;
  boton.setAttribute("aria-busy", String(enProceso));
}
