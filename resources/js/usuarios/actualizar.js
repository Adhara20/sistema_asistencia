import axios from "axios";
import Swal from "sweetalert2";

const BASE = "/sistema_asistencia";

const URL_ACTUALIZAR =
    `${BASE}/app/endpoints/usuarios/actualizar_password.php`;

const form = document.getElementById("formActualizarPassword");

if (form) {

    form.addEventListener("submit", async (event) => {

        event.preventDefault();

        if (!form.reportValidity()) return;

        const datos = new FormData(form);

        const csrf = datos.get("csrf_token");

        const nueva = String(datos.get("password_nueva") ?? "");
        const confirmar = String(datos.get("password_confirmar") ?? "");

        if (nueva !== confirmar) {

            await Swal.fire({
                icon: "warning",
                title: "Contraseñas diferentes",
                text: "La nueva contraseña y su confirmación no coinciden.",
                confirmButtonText: "Entendido"
            });

            return;
        }

        const boton = form.querySelector('[type="submit"]');

        if (!boton) return;

        const textoOriginal = boton.textContent;

        boton.disabled = true;
        boton.textContent = "Actualizando...";

        try {

            const respuesta = await axios.post(URL_ACTUALIZAR, datos, {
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
                title: "Contraseña actualizada",
                text: resultado.mensaje,
                confirmButtonText: "Aceptar"
            });

            form.reset();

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