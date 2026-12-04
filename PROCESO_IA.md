# Proceso de desarrollo asistido por IA

## 1. Herramientas utilizadas

- **ChatGPT:** elaboración de prompts y consultas puntuales durante la revisión del código.
- **Codex:** generación de código y correcciones específicas a partir de las instrucciones proporcionadas.

## 2. Metodología de trabajo

Una vez definida la arquitectura, las tecnologías y la estructura del proyecto, fui estableciendo las tareas a implementar.

Utilicé ChatGPT para redactar los prompts a partir de mis indicaciones. Luego de revisarlos, los enviaba a Codex para generar el código correspondiente.

Opté por utilizar prompts específicos, evitando solicitar demasiadas tareas en una misma instrucción. De esta manera, podía revisar cada implementación, comprender el código generado y realizar las correcciones necesarias antes de continuar.

## 3. Prompts utilizados

A continuación, se presentan tres ejemplos resumidos de los prompts utilizados durante el desarrollo.

### Prompt 1 — Estructura del proyecto

Crea la estructura de carpetas y archivos indicada:

- Backend: Controllers, Services, DataAccess, Domain y Config.
- Frontend: HTML, CSS y módulos JavaScript separados en servicios, validaciones y vistas.
- Carpetas adicionales para la base de datos, Docker y pruebas.

Respeta la estructura proporcionada. Crea únicamente las carpetas y archivos vacíos, sin implementar código ni instalar dependencias.

### Prompt 2 — Backend: lógica de negocio

Implementa la clase PersonaService.php utilizando PHP 8.4.

- Implementa el registro y listado paginado de personas.
- Valida el nombre, email y teléfono mediante expresiones regulares.
- Comprueba la existencia de emails y teléfonos duplicados utilizando PersonaRepository.
- Utiliza excepciones personalizadas para informar errores.
- Mantén un máximo de ocho registros por página.
- Utiliza inyección de dependencias mediante el constructor.

No incluyas consultas SQL ni lógica HTTP. Modifica únicamente PersonaService.php.

### Prompt 3 — Frontend: integración de módulos

Implementa app.js utilizando JavaScript puro y los módulos existentes de comunicación con la API, validación y presentación.

- Gestiona los eventos del formulario y la paginación.
- Registra personas y actualiza el listado sin recargar la página.
- Gestiona los mensajes de error y confirmación.
- Conserva los datos ingresados cuando falle un registro.
- Evita envíos simultáneos del formulario.

Reutiliza las funciones existentes, respeta la separación de responsabilidades y conserva el diseño aprobado.

## 4. Propuestas corregidas

**Separación de responsabilidades:** Codex implementó el tratamiento de los errores específicos de MySQL dentro de PersonaService. Decidí trasladarlo a PersonaRepository para evitar que la lógica de negocio dependiera de códigos de error propios de la base de datos.

**Validaciones:** detecté que la expresión regular del email permitía puntos consecutivos y puntos al inicio o al final de la parte anterior al @. También detecté que el uso de trim() en la validación del teléfono permitía aceptar cadenas compuestas únicamente por espacios. Ambas implementaciones fueron corregidas para respetar los requisitos de la prueba.

## 5. Aprendizajes

La prueba me permitió adquirir experiencia práctica con PHP y PDO, ya que habitualmente trabajo con C# y .NET.

También pude aplicar mis conocimientos de arquitectura en capas a un lenguaje diferente.
