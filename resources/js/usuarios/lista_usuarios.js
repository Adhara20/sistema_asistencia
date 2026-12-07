
import axios from "axios";
import Swal from "sweetalert2";

const BASE = "/sistema_asistencia";
const URL_LISTAR = `${BASE}/app/endpoints/usuarios/lista.php`;
const URL_BAJA = `${BASE}/app/endpoints/usuarios/dar_baja.php`;
const URL_REGISTRAR = `${BASE}/public/usuarios/registrar_usuario.php`;
const URL_VER = `${BASE}/public/usuarios/ver_usuario.php`;       
const URL_EDITAR = `${BASE}/public/usuarios/editar_usuario.php`; 

// Configuración de cada lista:
//  tabla     -> id del contenedor de la tabla en la vista
//  rol       -> valor de ?rol= para el formulario "Agregar usuario"
//  etiqueta  -> palabra que se usa en los textos de accesibilidad (aria-label)
//  columnas  -> campos que devuelve el procedure, en el orden de las columnas.
//               La 1.ª es el identificador (clase dato-identificador) y la 2.ª el nombre (dato-nombre).
//  acciones  -> las registradoras NO tienen "Ver detalles" (regla del PDF).
const TIPOS = {
    empleados: {
        tabla: "tabla-empleados", rol: "Empleado", etiqueta: "empleado",
        columnas: ["codigo_usuario", "nombre_completo", "departamento", "puesto"],
        acciones: ["ver", "editar", "baja"],
    },
    administradores: {
        tabla: "tabla-admins", rol: "Administrador", etiqueta: "administrador",
        columnas: ["codigo_usuario", "nombre_completo", "correo_electronico", "puesto"],
        acciones: ["ver", "editar", "baja"],
    },
    registradoras: {
        tabla: "tabla-registradoras", rol: "Registradora", etiqueta: "registradora",
        columnas: ["codigo_usuario", "nombres"],
        acciones: ["editar", "baja"],
    },
};

const inputBusqueda = document.getElementById("busqueda");
const selectEstado = document.getElementById("filtro-estado");
const selectDepto = document.getElementById("filtro-departamento");
const campoDepto = document.getElementById("campoDepartamento");
const panelFiltros = document.getElementById("panelFiltros");
const btnNuevo = document.getElementById("btnNuevoUsuario");
const csrf = () => document.getElementById("csrf_token").value;

// Pestaña inicial: ?tipo=registradoras (al volver de registrar) o empleados.
const tipoInicial = new URLSearchParams(window.location.search).get("tipo");
let tipoActual = tipoInicial in TIPOS ? tipoInicial : "empleados";

// ---------- Iconos SVG (se crean con createElementNS, sin innerHTML) ----------
const ICONOS = {
    ver: ["M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12Z", "M12 9a3 3 0 1 0 0 6 3 3 0 0 0 0-6Z"],
    editar: ["M12 20h9", "M16.5 3.5a2.1 2.1 0 0 1 3 3L9 17l-4 1 1-4Z"],
    baja: ["M3 6h18M8 6V4h8v2m3 0-1 14H6L5 6m4 4v6m6-6v6"],
};

function crearIcono(rutas) {
    const NS = "http://www.w3.org/2000/svg";
    const svg = document.createElementNS(NS, "svg");
    svg.setAttribute("viewBox", "0 0 24 24");
    svg.setAttribute("aria-hidden", "true");
    for (const d of rutas) {
        const path = document.createElementNS(NS, "path");
        path.setAttribute("d", d);
        svg.appendChild(path);
    }
    return svg;
}

// ---------- Pestañas ----------
function activarPestana(tipo) {
    tipoActual = tipo;

    document.querySelectorAll(".categoria-lista").forEach((boton) => {
        boton.classList.toggle("categoria-activa", boton.dataset.tipo === tipo);
    });
    // Tu diseño oculta las tablas con el atributo "hidden".
    for (const [clave, cfg] of Object.entries(TIPOS)) {
        document.getElementById(cfg.tabla).hidden = clave !== tipo;
    }

    campoDepto.hidden = tipo !== "empleados"; // el departamento solo existe para empleados
    cargarLista();
}

// ---------- Construcción de filas (createElement + textContent, nunca innerHTML) ----------
function celda(texto, clase) {
    const td = document.createElement("td");
    if (clase) td.className = clase;
    td.textContent = texto ?? "";
    return td;
}

function celdaEstatus(estatus) {
    const td = document.createElement("td");
    const etiqueta = document.createElement("span");
    etiqueta.className = "estado-registro " + (estatus === "Activo" ? "estado-activo" : "estado-inactivo");

    const punto = document.createElement("span");
    punto.className = "estado-indicador";
    etiqueta.appendChild(punto);
    etiqueta.appendChild(document.createTextNode(estatus)); // nodo de texto = seguro

    td.appendChild(etiqueta);
    return td;
}

function botonIcono(claseExtra, titulo, ariaLabel, rutas, alClick) {
    const boton = document.createElement("button");
    boton.type = "button";
    boton.className = `boton-icono ${claseExtra}`;
    boton.title = titulo;
    boton.setAttribute("aria-label", ariaLabel);
    boton.appendChild(crearIcono(rutas));
    boton.addEventListener("click", alClick);
    return boton;
}

function celdaAcciones(fila, cfg) {
    const td = document.createElement("td");
    td.className = "celda-acciones";
    const contenedor = document.createElement("div");
    contenedor.className = "acciones-lista";

    const nombre = fila.nombre_completo ?? fila.nombres;
    // El código viaja en la URL: se codifica para que no pueda romper la dirección.
    const codigo = encodeURIComponent(fila.codigo_usuario);

    if (cfg.acciones.includes("ver")) {
        contenedor.appendChild(botonIcono(
            "boton-ver", "Ver detalles", `Ver detalles del ${cfg.etiqueta} ${nombre}`, ICONOS.ver,
            () => { window.location.href = `${URL_VER}?codigo=${codigo}`; }
        ));
    }
    if (cfg.acciones.includes("editar")) {
        contenedor.appendChild(botonIcono(
            "boton-editar", `Editar ${cfg.etiqueta}`, `Editar ${cfg.etiqueta} ${nombre}`, ICONOS.editar,
            () => { window.location.href = `${URL_EDITAR}?codigo=${codigo}`; }
        ));
    }
    // Dar de baja (icono de bote, clase boton-eliminar de tu diseño): solo si sigue Activo.
    if (cfg.acciones.includes("baja") && fila.estatus === "Activo") {
        contenedor.appendChild(botonIcono(
            "boton-eliminar", "Dar de baja", `Dar de baja ${cfg.etiqueta} ${nombre}`, ICONOS.baja,
            () => darBaja(fila.codigo_usuario, nombre)
        ));
    }

    td.appendChild(contenedor);
    return td;
}

function pintarTabla(tipo, filas) {
    const cfg = TIPOS[tipo];
    const tbody = document.querySelector(`#${cfg.tabla} tbody`);
    tbody.replaceChildren(); // vacía la tabla sin usar innerHTML

    if (filas.length === 0) {
        const tr = document.createElement("tr");
        const td = celda("No se encontraron resultados.", "py-6 text-center text-gris");
        td.colSpan = cfg.columnas.length + 2; // columnas + estatus + acciones
        tr.appendChild(td);
        tbody.appendChild(tr);
        return;
    }

    for (const fila of filas) {
        const tr = document.createElement("tr");
        cfg.columnas.forEach((col, i) => {
            const clase = i === 0 ? "dato-identificador" : i === 1 ? "dato-nombre" : "";
            tr.appendChild(celda(fila[col], clase));
        });
        tr.appendChild(celdaEstatus(fila.estatus));
        tr.appendChild(celdaAcciones(fila, cfg));
        tbody.appendChild(tr);
    }
}

// ---------- Cargar lista (index / filtrar) ----------
let ultimaPeticion = 0;

async function cargarLista() {
    // Solo se mandan los criterios con valor; sin criterios el servidor usa la
    // lista por defecto (solo Activos).
    const params = { tipo: tipoActual };
    const busqueda = inputBusqueda.value.trim();
    if (busqueda) params.busqueda = busqueda;
    if (selectEstado.value) params.estatus = selectEstado.value;
    if (tipoActual === "empleados" && selectDepto.value) params.departamento = selectDepto.value;

    // Si se piden varias listas seguidas, solo se pinta la más reciente
    // (una respuesta lenta y vieja no debe pisar a una nueva).
    const numero = ++ultimaPeticion;

    try {
        const respuesta = await axios.get(URL_LISTAR, { params });
        if (numero !== ultimaPeticion) return;
        pintarTabla(tipoActual, respuesta.data.datos);
    } catch (error) {
        if (numero !== ultimaPeticion) return;
        Swal.fire({
            icon: "error",
            title: "No se pudo cargar la lista",
            text: error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.",
            confirmButtonText: "Entendido",
        });
    }
}

// ---------- Contadores de las pestañas ----------
// Cada pestaña muestra cuántos usuarios ACTIVOS hay de ese tipo (no cambia con los
// filtros). Se piden las 3 listas por defecto en paralelo.
async function actualizarContadores() {
    await Promise.all(Object.keys(TIPOS).map(async (tipo) => {
        try {
            const respuesta = await axios.get(URL_LISTAR, { params: { tipo } });
            document.querySelector(`[data-contador="${tipo}"]`).textContent = respuesta.data.datos.length;
        } catch {
            // Si falla, el número queda como estaba; no vale la pena molestar al usuario.
        }
    }));
}

// ---------- Dar de baja ----------
async function darBaja(codigo, nombre) {
    const { isConfirmed } = await Swal.fire({
        icon: "warning",
        title: "¿Dar de baja?",
        text: `Se dará de baja a ${nombre}. Su historial se conserva.`,
        showCancelButton: true,
        confirmButtonText: "Sí, dar de baja",
        cancelButtonText: "Cancelar",
    });
    if (!isConfirmed) return;

    const datos = new FormData();
    datos.append("codigo_usuario", codigo);

    try {
        const respuesta = await axios.post(URL_BAJA, datos, { headers: { "X-CSRF-Token": csrf() } });
        await Swal.fire({ icon: "success", title: "Listo", text: respuesta.data.mensaje, confirmButtonText: "Aceptar" });
        cargarLista();
        actualizarContadores();
    } catch (error) {
        Swal.fire({
            icon: "error",
            title: "No se pudo dar de baja",
            text: error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.",
            confirmButtonText: "Entendido",
        });
    }
}

// ---------- Eventos ----------
document.querySelectorAll(".categoria-lista").forEach((boton) => {
    boton.addEventListener("click", () => activarPestana(boton.dataset.tipo));
});

// "Agregar usuario" abre el formulario YA con el tipo de la pestaña (sin elegirlo a mano).
btnNuevo.addEventListener("click", () => {
    window.location.href = `${URL_REGISTRAR}?rol=${TIPOS[tipoActual].rol}`;
});

// Búsqueda con espera de 300 ms: no consulta en cada tecla, solo cuando dejas de escribir.
let temporizador;
inputBusqueda.addEventListener("input", () => {
    clearTimeout(temporizador);
    temporizador = setTimeout(cargarLista, 300);
});

// Los filtros del panel se aplican con el botón (como en tu diseño).
document.getElementById("btnAplicarFiltros").addEventListener("click", () => {
    panelFiltros.open = false; // cierra el panel desplegable
    cargarLista();
});
document.getElementById("btnLimpiarFiltros").addEventListener("click", () => {
    selectEstado.value = "";
    selectDepto.value = "";
    panelFiltros.open = false;
    cargarLista();
});

// ---------- Inicio ----------
if (new URLSearchParams(window.location.search).get("registro") === "exito") {
    Swal.fire({ icon: "success", title: "Usuario registrado", text: "El usuario se registró correctamente.", confirmButtonText: "Aceptar" });
    // Quita ?registro=exito de la URL para que al recargar no vuelva a salir el mensaje.
    window.history.replaceState({}, "", `${window.location.pathname}?tipo=${tipoActual}`);
}
activarPestana(tipoActual);
actualizarContadores();