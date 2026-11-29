import { afterEach, beforeEach, describe, test, expect, vi } from "vitest";

function crearFormularioDisponibilidad({
  incluirFormulario = true,
  incluirInterruptor = true,
  incluirBoton = true,
  estaActivo = false,
} = {}) {
  if (!incluirFormulario) {
    document.body.innerHTML = '<h2 id="availability-status-heading"></h2>';
    return null;
  }

  const textoEstado = estaActivo
    ? "Activo · visible en el mapa"
    : "Inactivo · oculto en el mapa";
  const textoNota = estaActivo
    ? "Los compradores ya pueden verte en el mapa."
    : "Los compradores ya no te ven en el mapa. Tus publicaciones se conservan.";

  document.body.innerHTML = `
    <h2 id="availability-status-heading">${estaActivo ? "Estado actual: Activo" : "Estado actual: Inactivo"}</h2>
    <form data-availability-form>
      ${incluirInterruptor ? `
        <input
          id="estadoDisponibilidad"
          type="checkbox"
          role="switch"
          aria-checked="${estaActivo ? "true" : "false"}"
          ${estaActivo ? "checked" : ""}>
        <span id="availability-switch-label">${textoEstado}</span>
      ` : ""}
      <p class="availability-note">${textoNota}</p>
      ${incluirBoton ? '<button data-availability-submit type="submit">Guardar estado</button>' : ""}
    </form>
  `;

  const formulario = document.querySelector("[data-availability-form]");
  const enviarFormulario = vi.fn();
  Object.defineProperty(formulario, "requestSubmit", {
    configurable: true,
    value: enviarFormulario,
  });

  return {
    formulario,
    interruptor: document.querySelector("#estadoDisponibilidad"),
    etiqueta: document.querySelector("#availability-switch-label"),
    tituloEstado: document.querySelector("#availability-status-heading"),
    notaEstado: document.querySelector(".availability-note"),
    botonRespaldo: document.querySelector("[data-availability-submit]"),
    enviarFormulario,
  };
}

describe("estado-disponibilidad.js (HU-04)", () => {
  beforeEach(() => {
    document.body.innerHTML = "";
    vi.resetModules();
  });

  afterEach(() => {
    document.body.innerHTML = "";
    vi.resetModules();
    vi.restoreAllMocks();
    vi.unstubAllGlobals();
  });

  test("al cambiar a inactivo, actualiza la etiqueta, aria-checked y envía el formulario", async () => {
    // Arrange (preparación)
    const elementos = crearFormularioDisponibilidad({ estaActivo: true });
    await import("../../estado-disponibilidad.js");
    elementos.interruptor.checked = false;
    const evento = new Event("change");

    // Act (ejecución)
    elementos.interruptor.dispatchEvent(evento);

    // Assert (verificación)
    expect(elementos.etiqueta.textContent).toBe("Inactivo · oculto en el mapa");
    expect(elementos.interruptor.getAttribute("aria-checked")).toBe("false");
    expect(elementos.tituloEstado.textContent).toBe("Estado actual: Inactivo");
    expect(elementos.notaEstado.textContent).toBe(
      "Los compradores ya no te ven en el mapa. Tus publicaciones se conservan.",
    );
    expect(elementos.enviarFormulario).toHaveBeenCalledTimes(1);
  });

  test("al cambiar a activo, actualiza la etiqueta, aria-checked y envía el formulario", async () => {
    // Arrange (preparación)
    const elementos = crearFormularioDisponibilidad();
    await import("../../estado-disponibilidad.js");
    elementos.interruptor.checked = true;
    const evento = new Event("change");

    // Act (ejecución)
    elementos.interruptor.dispatchEvent(evento);

    // Assert (verificación)
    expect(elementos.etiqueta.textContent).toBe("Activo · visible en el mapa");
    expect(elementos.interruptor.getAttribute("aria-checked")).toBe("true");
    expect(elementos.tituloEstado.textContent).toBe("Estado actual: Activo");
    expect(elementos.notaEstado.textContent).toBe("Los compradores ya pueden verte en el mapa.");
    expect(elementos.enviarFormulario).toHaveBeenCalledTimes(1);
  });

  test("oculta el botón de respaldo al inicializar JavaScript", async () => {
    // Arrange (preparación)
    const elementos = crearFormularioDisponibilidad();
    expect(elementos.botonRespaldo.hidden).toBe(false);

    // Act (ejecución)
    await import("../../estado-disponibilidad.js");

    // Assert (verificación)
    expect(elementos.botonRespaldo.hidden).toBe(true);
  });

  test.each([
    ["inactivo", false, "Inactivo · oculto en el mapa"],
    ["activo", true, "Activo · visible en el mapa"],
  ])("con el estado inicial %s, conserva la etiqueta correspondiente", async (estado, estaActivo, textoEsperado) => {
    // Arrange (preparación)
    const elementos = crearFormularioDisponibilidad({ estaActivo });

    // Act (ejecución)
    await import("../../estado-disponibilidad.js");

    // Assert (verificación)
    expect(elementos.interruptor.checked).toBe(estaActivo);
    expect(elementos.interruptor.getAttribute("aria-checked")).toBe(estaActivo ? "true" : "false");
    expect(elementos.etiqueta.textContent).toBe(textoEsperado);
  });

  test("no falla ni altera el respaldo si falta el interruptor", async () => {
    // Arrange (preparación)
    const elementos = crearFormularioDisponibilidad({ incluirInterruptor: false });

    // Act (ejecución)
    await expect(import("../../estado-disponibilidad.js")).resolves.toBeDefined();

    // Assert (verificación)
    expect(elementos.botonRespaldo.hidden).toBe(false);
    expect(elementos.enviarFormulario).not.toHaveBeenCalled();
  });

  test("no falla cuando falta el formulario de disponibilidad", async () => {
    // Arrange (preparación)
    crearFormularioDisponibilidad({ incluirFormulario: false });

    // Act (ejecución)
    const importacion = import("../../estado-disponibilidad.js");

    // Assert (verificación)
    await expect(importacion).resolves.toBeDefined();
  });
});
