const URL_CERRAR = "/sistema_asistencia/app/endpoints/auth/cerrar_sesion.php";
const URL_LOGIN = "/sistema_asistencia/public/login.php";

// En el sidebar/header: <button id="btnCerrarSesion" data-csrf="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
const boton = document.getElementById("btnCerrarSesion");

if (boton) {
    boton.addEventListener("click", async () => {
        try {
            await axios.post(URL_CERRAR, null, {
                headers: { "X-CSRF-Token": boton.dataset.csrf },
            });
        } finally {
            // Aunque falle la petición, mandamos al login.
            window.location.href = URL_LOGIN;
        }
    });
}
