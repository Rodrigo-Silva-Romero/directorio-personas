const ENDPOINT = "/api/personas.php";

class PersonaApiError extends Error {
  constructor(message, { tipo, status = null, respuesta = null, cause } = {}) {
    super(message, { cause });
    this.name = "PersonaApiError";
    this.tipo = tipo;
    this.status = status;
    this.campo = respuesta?.campo ?? null;
    this.respuesta = respuesta;
  }
}

async function solicitarJson(url, opciones) {
  let response;

  try {
    response = await fetch(url, opciones);
  } catch (cause) {
    throw new PersonaApiError("Error de conexión. Por favor, inténtalo nuevamente.", {
      tipo: "conexion",
      cause,
    });
  }

  let respuesta;

  try {
    respuesta = await response.json();
  } catch (cause) {
    throw new PersonaApiError("No se pudo leer la respuesta JSON de la API.", {
      tipo: "respuesta",
      status: response.status,
      cause,
    });
  }

  if (!response.ok) {
    const message = typeof respuesta?.message === "string"
      ? respuesta.message
      : `La API respondió con el estado HTTP ${response.status}.`;

    throw new PersonaApiError(message, {
      tipo: "http",
      status: response.status,
      respuesta,
    });
  }

  const data = respuesta?.data;
  if (respuesta?.success !== true || !data || typeof data !== "object" || Array.isArray(data)) {
    throw new PersonaApiError("La API devolvió una respuesta inesperada.", {
      tipo: "respuesta",
      status: response.status,
      respuesta,
    });
  }

  return respuesta;
}

export async function listarPersonas(pagina = 1, { busqueda = "", orden, signal } = {}) {
  const parametros = new URLSearchParams({ pagina });
  if (busqueda) parametros.set("busqueda", busqueda);
  if (orden !== undefined) parametros.set("orden", orden);
  return solicitarJson(`${ENDPOINT}?${parametros}`, { method: "GET", signal });
}

export async function registrarPersona(persona) {
  return solicitarJson(ENDPOINT, {
    method: "POST",
    headers: { "Content-Type": "application/json" },
    body: JSON.stringify(persona),
  });
}
