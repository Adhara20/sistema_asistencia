import axios from "axios";
const URL_CERRAR = "/sistema_asistencia/app/endpoints/auth/cerrar_sesion.php";
const URL_LOGIN = "/sistema_asistencia/public/login.php";

const boton = document.getElementById("btnCerrarSesion");

if (boton) {
  boton.addEventListener("click", async (event) => {
    event.preventDefault();

    if (boton.dataset.procesando === "true") return;
    boton.dataset.procesando = "true";

    try {
      const respuesta = await axios.post(URL_CERRAR, null, {
        headers: {
          "X-CSRF-Token": boton.dataset.csrf,
        },
      });

      if (respuesta.data.success) {
        window.location.replace(URL_LOGIN);
        return;
      }

      alert(respuesta.data.mensaje || "No se pudo cerrar la sesión.");
    } catch (error) {
      console.error("Error al cerrar sesión:", error);

      if (error.response) {
        console.error("Código HTTP:", error.response.status);
        console.error("Respuesta del servidor:", error.response.data);

        alert(
          `Error ${error.response.status}: ` +
            (error.response.data?.mensaje || "Error del servidor."),
        );
      } else if (error.request) {
        console.error("No se recibió respuesta del servidor.");
        alert("No se recibió respuesta del servidor. Revisa la ruta.");
      } else {
        console.error("Error de configuración:", error.message);
        alert("Error al preparar la petición: " + error.message);
      }
    } finally {
      boton.dataset.procesando = "false";
    }
  });
}
