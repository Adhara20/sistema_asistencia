document.addEventListener("DOMContentLoaded", () => {
  const FILAS_POR_PAGINA = 4;
  const tabla = document.querySelector(".lista-tabla tbody");
  const btnAnterior = document.getElementById("btn-pag-anterior");
  const btnSiguiente = document.getElementById("btn-pag-siguiente");
  const lblActual = document.getElementById("pag-actual");
  const lblTotal = document.getElementById("pag-total");

  if (!tabla || !btnAnterior || !btnSiguiente || !lblActual || !lblTotal) {
    return;
  }

  // Ignoramos la fila vacía de "No hay semestres registrados" si existe
  const filas = Array.from(tabla.querySelectorAll("tr")).filter(
    (tr) => !tr.querySelector("td[colspan]")
  );

  if (filas.length === 0) {
    lblActual.textContent = "1";
    lblTotal.textContent = "1";
    btnAnterior.disabled = true;
    btnSiguiente.disabled = true;
    return;
  }

  const totalPaginas = Math.max(1, Math.ceil(filas.length / FILAS_POR_PAGINA));
  let paginaActual = 1;

  function actualizarVista() {
    const inicio = (paginaActual - 1) * FILAS_POR_PAGINA;
    const fin = inicio + FILAS_POR_PAGINA;

    filas.forEach((fila, indice) => {
      fila.style.display = indice >= inicio && indice < fin ? "" : "none";
    });

    lblActual.textContent = String(paginaActual);
    lblTotal.textContent = String(totalPaginas);

    btnAnterior.disabled = paginaActual <= 1;
    btnSiguiente.disabled = paginaActual >= totalPaginas;
  }

  btnAnterior.addEventListener("click", () => {
    if (paginaActual > 1) {
      paginaActual--;
      actualizarVista();
    }
  });

  btnSiguiente.addEventListener("click", () => {
    if (paginaActual < totalPaginas) {
      paginaActual++;
      actualizarVista();
    }
  });

  actualizarVista();
});