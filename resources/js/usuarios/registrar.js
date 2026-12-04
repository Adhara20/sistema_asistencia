import axios from "axios";
import Swal from "sweetalert2";
// Encontrar el formulario mediante su ID y guardarlo en una cosntante
// MMM--CAMBIAR ID-MMM
const formulario = document.querySelector("#formRegistroUsuario");

//MMM-- ESTO ES SOLO PARA FORMULARIOS--MM
formulario.addEventListener("submit", async (event) => {
  // Evita que el navegador envíe el formulario tradicionalmente.
  event.preventDefault();

  // Obtiene los datos de los campos del formulario.
  const datos = new FormData(formulario);
  // MMM--AJUSTAR PARAMETRO

  // MMM--AJJSTEN EL TRY PARA AJUSTARLO A SUS FUNCIONES
  try {
    const token = formulario.querySelector('[name="csrf_token"]').value;
    // Envía los datos al endpoint PHP: /app/endpoints/
    const respuesta = await axios.post(
      "/sistema_asistencia/app/endpoints/usuarios/registrar.php",
      datos,
      {
        headers: {
          "X-CSRF-Token": token,
        },
      },
    );

    // MMMM-- ES TEMPORAL, PUEDEN USARLO PARA TESTEAR
    // Muestra el mensaje devuelto por PHP.
    alert(respuesta.data.mensaje);

    // Si el registro fue exitoso, podemos redirigir a la lista.
    if (respuesta.data.success) {
      // Lo activaremos cuando conectemos la lista de usuarios.
      console.log("Usuario registrado correctamente.");
      window.location.href =
        "/sistema_asistencia/public/usuarios/lista.php?registro=exito";
      // ?registro=exito -> Mandar el mensaje de exito a la otra vista
    }
  } catch (error) {
    const mensaje =
      error.response?.data?.mensaje ?? "No se pudo conectar con el servidor.";

    // Limpiar el campo de contraseña:
    formulario.querySelector('[name="password"]').value = "";
    // Para mensaje de error
    Swal.fire({
      icon: "error",
      title: "No se pudo registrar",
      text: mensaje,
      confirmButtonText: "Entendido",
    });

    console.error(error);
  }
});
