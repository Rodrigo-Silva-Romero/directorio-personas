import { listarPersonas, registrarPersona } from "./services/personaService.js";
import {
  validarEmail,
  validarNombre,
  validarPersona,
  validarTelefono,
} from "./validators/personaValidator.js";
import {
  animarSalidaPagina,
  establecerEstadoDirectorio,
  establecerRegistroEnProceso,
  limpiarErroresFormulario,
  limpiarEstadoExito,
  limpiarFormulario,
  mostrarErrorRegistro,
  mostrarErroresFormulario,
  mostrarEstadoCampo,
  mostrarMensajeFormulario,
  renderizarPaginacion,
  renderizarPersonas,
} from "./views/personaView.js";

const formulario = document.getElementById("registration-form");
const botonRegistro = document.getElementById("register-button");
const paginacion = document.getElementById("pagination");
const botonReintento = document.getElementById("retry-directory");
const buscador = document.getElementById("directory-search");
const selectorOrden = document.getElementById("directory-sort");
const ORDEN_PREDETERMINADO = "recientes";
const campos = {
  nombre: { input: document.getElementById("person-name"), validar: validarNombre },
  email: { input: document.getElementById("person-email"), validar: validarEmail },
  telefono: { input: document.getElementById("person-phone"), validar: validarTelefono },
};
const camposInteractuados = new Set();

let paginaActual = 1;
let totalPaginas = 0;
let cargaActual = null;
let cargaFallida = null;
let temporizadorBusqueda;
let registrando = false;

function leerFiltros() {
  return { busqueda: buscador.value.trim(), orden: selectorOrden.value };
}

async function cargarPagina(pagina, { filtros, signal, cambioPagina = false, idNuevaPersona }) {
  const conservarFoco = cambioPagina && paginacion.contains(document.activeElement);
  if (cambioPagina) {
    await animarSalidaPagina().catch(() => {
      // La navegación continúa aunque falle la transición visual.
    });
  }

  if (signal.aborted) return;
  establecerEstadoDirectorio("loading");
  try {
    const { data } = await listarPersonas(pagina, { ...filtros, signal });
    if (signal.aborted) return;
    const { personas, totalRegistros } = data;
    renderizarPersonas(personas, { idNuevaPersona, cambioPagina });
    establecerEstadoDirectorio(totalRegistros === 0 ? "empty" : "ready", {
      conBusqueda: Boolean(filtros.busqueda),
    });
    renderizarPaginacion(data, {
      cantidadVisible: personas.length,
      cambioPagina,
      enfocarPagina: conservarFoco && document.activeElement === document.body,
    });
    paginaActual = data.paginaActual;
    totalPaginas = data.totalPaginas;
    cargaFallida = null;
  } catch (error) {
    if (signal.aborted) return;
    cargaFallida = { pagina, opciones: { filtros, cambioPagina, idNuevaPersona } };
    establecerEstadoDirectorio("error");
    if (!error.tipo) console.error("No se pudo actualizar el directorio.", error);
  }
}

function solicitarPagina(pagina, { filtros = leerFiltros(), ...opciones } = {}) {
  clearTimeout(temporizadorBusqueda);
  cargaActual?.controlador.abort();
  const controlador = new AbortController();
  const promesa = cargarPagina(pagina, { ...opciones, filtros, signal: controlador.signal }).finally(() => {
    if (cargaActual?.controlador === controlador) cargaActual = null;
  });
  cargaActual = { controlador, promesa };
  return promesa;
}

function validarCampo(campo) {
  const { input, validar } = campos[campo];
  const mensaje = validar(input.value);
  mostrarEstadoCampo(campo, {
    mensaje: mensaje ?? "",
    valido: !mensaje && input.value !== "",
  });
}

async function enviarFormulario(evento) {
  evento.preventDefault();
  if (registrando) return;

  limpiarErroresFormulario();
  const persona = {
    nombre: campos.nombre.input.value,
    email: campos.email.input.value,
    telefono: campos.telefono.input.value,
  };
  const errores = validarPersona(persona);
  const camposConError = Object.keys(errores);
  if (camposConError.length > 0) {
    for (const campo of camposConError) camposInteractuados.add(campo);
    mostrarErroresFormulario(errores);
    campos[camposConError[0]].input.focus();
    return;
  }

  let campoConError;
  registrando = true;
  try {
    for (const { input } of Object.values(campos)) input.readOnly = true;
    establecerRegistroEnProceso(true);
    if (cargaActual) await cargaActual.promesa;

    let respuesta;
    try {
      respuesta = await registrarPersona(persona);
    } catch (error) {
      const esErrorDeCampo = error.tipo === "http" && [409, 422].includes(error.status);
      if (esErrorDeCampo && Object.hasOwn(campos, error.campo)) {
        camposInteractuados.add(error.campo);
        campoConError = campos[error.campo].input;
      }
      mostrarErrorRegistro({
        campo: esErrorDeCampo ? error.campo : null,
        message: error.tipo ? error.message : undefined,
      });
      return;
    }

    try {
      camposInteractuados.clear();
      limpiarFormulario();
      mostrarMensajeFormulario(respuesta.message || "Persona registrada correctamente.", "success");
    } finally {
      // El guardado ya se completó. La actualización del directorio tiene su propio estado de error.
      buscador.value = "";
      selectorOrden.value = ORDEN_PREDETERMINADO;
      await solicitarPagina(1, { idNuevaPersona: respuesta.data.id });
    }
  } finally {
    registrando = false;
    for (const { input } of Object.values(campos)) input.readOnly = false;
    establecerRegistroEnProceso(false);
    campoConError?.focus();
  }
}

async function navegar(evento) {
  const boton = evento.target.closest("button[data-page], button[data-page-action]");
  if (!boton || boton.disabled || cargaActual || registrando) return;

  let pagina = Number(boton.dataset.page);
  if (boton.dataset.pageAction === "previous") pagina = Math.min(paginaActual - 1, totalPaginas);
  if (boton.dataset.pageAction === "next") pagina = paginaActual + 1;
  if (!Number.isInteger(pagina) || pagina < 1 || pagina > totalPaginas || pagina === paginaActual) return;

  await solicitarPagina(pagina, { cambioPagina: true });
}

function inicializar() {
  botonRegistro.type = "submit";
  formulario.addEventListener("submit", enviarFormulario);
  paginacion.addEventListener("click", navegar);
  botonReintento.addEventListener("click", () => {
    if (cargaActual || registrando || !cargaFallida) return;
    const { pagina, opciones } = cargaFallida;
    const filtros = leerFiltros();
    if (filtros.busqueda !== opciones.filtros.busqueda || filtros.orden !== opciones.filtros.orden) return;
    void solicitarPagina(pagina, opciones);
  });
  buscador.addEventListener("input", evento => {
    if (evento.isComposing) return;
    clearTimeout(temporizadorBusqueda);
    cargaActual?.controlador.abort();
    establecerEstadoDirectorio("loading");
    temporizadorBusqueda = setTimeout(() => void solicitarPagina(1), 300);
  });
  selectorOrden.addEventListener("change", () => void solicitarPagina(1));

  for (const [campo, { input }] of Object.entries(campos)) {
    input.addEventListener("blur", () => {
      if (camposInteractuados.has(campo)) return;
      camposInteractuados.add(campo);
      validarCampo(campo);
    });
    input.addEventListener("input", () => {
      limpiarEstadoExito();
      if (camposInteractuados.has(campo)) validarCampo(campo);
    });
  }

  void solicitarPagina(1);
}

inicializar();
