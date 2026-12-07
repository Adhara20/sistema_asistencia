import axios from "axios";
import Swal from "sweetalert2";

const URL_LOGIN = "/sistema_asistencia/app/endpoints/auth/login.php";
const URL_LOGIN_GOOGLE = "/sistema_asistencia/app/endpoints/auth/login_google.php";

// A dónde ir según el rol que devuelve el servidor. AJUSTA las rutas a las reales.
const DESTINOS = {
    Administrador: "/sistema_asistencia/public/admin/dashboard_admin.php",
    Empleado: "/sistema_asistencia/public/empleado/dashboard_empleado.php",
    // Pantalla de la registradora (donde los empleados marcan entrada/salida).
    Registradora: "/sistema_asistencia/public/registradora/registrar_asistencia.php",
};

const formulario = document.getElementById("formLogin");
const token = () => formulario.querySelector('[name="csrf_token"]').value;

// Muestra el error que mande el servidor (viene en error.response.data.mensaje).
function mostrarError(error, titulo) {
    Swal.fire({
        icon: "error",
        title: titulo,
        text: error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.",
        confirmButtonText: "Entendido",
    });
}

function irAlInicio(rol) {
    window.location.href = DESTINOS[rol] ?? DESTINOS.Empleado;
}

// ---------- Login con número de empleado ----------
formulario.addEventListener("submit", async (event) => {
    event.preventDefault();

    const boton = formulario.querySelector('button[type="submit"]');
    boton.disabled = true;

    try {
        const respuesta = await axios.post(URL_LOGIN, new FormData(formulario), {
            headers: { "X-CSRF-Token": token() },
        });
        irAlInicio(respuesta.data.rol);
    } catch (error) {
        mostrarError(error, "No se pudo iniciar sesión");
        boton.disabled = false; // solo se reactiva si falló (si salió bien, ya se redirige)
    }
});

// ---------- Login con Google ----------
// Google llama a esta función cuando el usuario elige su cuenta.
// response.credential es el ID token (JWT) que el SERVIDOR verificará.
async function alRecibirCredencialGoogle(response) {
    const datos = new FormData();
    datos.append("credential", response.credential);

    try {
        const respuesta = await axios.post(URL_LOGIN_GOOGLE, datos, {
            headers: { "X-CSRF-Token": token() },
        });
        irAlInicio(respuesta.data.rol);
    } catch (error) {
        mostrarError(error, "No se pudo iniciar sesión con Google");
    }
}

// Esperamos a 'load' porque el script de Google se carga async.
window.addEventListener("load", () => {
    const contenedor = document.getElementById("botonGoogle");

    if (typeof google === "undefined") {
        console.error("No se cargó la librería de Google (¿sin internet o bloqueada?).");
        return;
    }

    google.accounts.id.initialize({
        client_id: contenedor.dataset.clientId,
        callback: alRecibirCredencialGoogle,
    });
    google.accounts.id.renderButton(contenedor, {
        theme: "outline",
        size: "large",
        text: "signin_with",
        // La tarjeta admin mide ~256px de contenido (max-w-sm menos p-16). Google
        // acepta de 200 a 400. Es fijo porque la tarjeta empieza oculta (ancho 0).
        width: 250,
    });
});