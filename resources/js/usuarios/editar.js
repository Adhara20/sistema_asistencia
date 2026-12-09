import axios from "axios";
import Swal from "sweetalert2";

const BASE = "/sistema_asistencia";
const URL_EDITAR = `${BASE}/app/endpoints/usuarios/editar.php`;

const form = document.getElementById("formEditarUsuario");

if (form) {
    form.addEventListener("submit", async (event) => {
        event.preventDefault();

        if (!form.reportValidity()) return;

        const datos = new FormData(form);
        const csrf = datos.get("csrf_token");

        const boton = form.querySelector('[type="submit"]');

        if (!boton) return;

        const textoOriginal = boton.textContent;

        boton.disabled = true;
        boton.textContent = "Guardando...";

        try {
            const respuesta = await axios.post(URL_EDITAR, datos, {
                headers: {
                    "X-CSRF-Token": csrf,
                    "Accept": "application/json"
                }
            });

            const resultado = respuesta.data;

            if (!resultado.success) {
                await Swal.fire({
                    icon: "error",
                    title: "No se pudo actualizar",
                    text: resultado.mensaje ?? "Revisa los datos e inténtalo nuevamente.",
                    confirmButtonText: "Entendido"
                });

                return;
            }

            await Swal.fire({
            icon: "success",
            title: "Usuario actualizado",
            text: resultado.mensaje,
            confirmButtonText: "Aceptar"
        });

        // Identificar la pestaña correspondiente.
        const tipoLista = form.dataset.tipoLista;

        // Regresar a la lista de usuarios.
        window.location.href =
            `${BASE}/public/usuarios/lista.php?tipo=${encodeURIComponent(tipoLista)}`;

        } catch (error) {

            Swal.fire({
                icon: "error",
                title: "Error al actualizar",
                text: error.response?.data?.mensaje
                    ?? "No se pudo conectar con el servidor.",
                confirmButtonText: "Entendido"
            });

        } finally {

            boton.disabled = false;
            boton.textContent = textoOriginal;

        }
    });
}