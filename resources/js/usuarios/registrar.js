// Si ya cargas Axios y SweetAlert2 globalmente (CDN), quita estos dos imports.
import axios from "axios";
import Swal from "sweetalert2";

const URL_ENDPOINT = "/sistema_asistencia/app/endpoints/usuarios/registrar.php";
// Ajusta al nombre real de tu lista.
const URL_LISTA = "/sistema_asistencia/public/usuarios/lista_usuarios.php";

const formulario = document.getElementById("formRegistroUsuario");

formulario.addEventListener("submit", async (event) => {
    // Evita que el navegador envíe el formulario de forma tradicional (recarga).
    event.preventDefault();

    // Se desactiva el botón mientras se envía para evitar doble clic = doble registro.
    const boton = formulario.querySelector('button[type="submit"]');
    boton.disabled = true;

    // FormData recoge todos los campos del formulario (incluye rol y csrf_token).
    // PHP lo recibe en $_POST, por eso el endpoint no necesita parsear nada.
    const datos = new FormData(formulario);
    const token = formulario.querySelector('[name="csrf_token"]').value;

    try {
        // El token va en el header X-CSRF-Token (en PHP: $_SERVER['HTTP_X_CSRF_TOKEN']).
        const respuesta = await axios.post(URL_ENDPOINT, datos, {
            headers: { "X-CSRF-Token": token },
        });

        await Swal.fire({
            icon: "success",
            title: "Registro exitoso",
            text: respuesta.data.mensaje,
            confirmButtonText: "Aceptar",
        });

        // Volvemos a la pestaña del tipo de usuario que se acaba de registrar.
        const tipos = { Empleado: "empleados", Administrador: "administradores", Registradora: "registradoras" };
        const rol = formulario.querySelector('[name="rol"]').value;
        window.location.href = URL_LISTA + "?tipo=" + (tipos[rol] ?? "empleados") + "&registro=exito";
    } catch (error) {
        // Axios manda aquí cualquier 4xx/5xx. El mensaje del servidor viene en
        // error.response.data.mensaje; si no hubo respuesta (servidor caído) se usa el genérico.
        const mensaje =
            error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.";

        Swal.fire({
            icon: "error",
            title: "No se pudo registrar",
            text: mensaje,
            confirmButtonText: "Entendido",
        });
    } finally {
        // En éxito ya se redirigió; en error el usuario puede corregir y reintentar.
        boton.disabled = false;
    }
});