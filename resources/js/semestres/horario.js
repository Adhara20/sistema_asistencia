import axios from "axios";
import Swal from "sweetalert2";

const ENDPOINT_OBTENER_HORARIO =
  "/sistema_asistencia/app/endpoints/semestres/horario.php";
const ENDPOINT_ACTUALIZAR_HORARIO =
  "/sistema_asistencia/app/endpoints/semestres/actualizar_horario.php";

let estadoHorario = {
  idSemestre: null,
  idHorario: null,
  horaEntrada: "",
  horaSalida: "",
};

function normalizarHoraInput(valor) {
  if (!valor) return "";
  return String(valor).trim().slice(0, 5);
}

function mostrarAlerta(mensaje, tipo = "info") {
  if (!mensaje) return;

  const configuracion = {
    exito: {
      icon: "success",
      title: "Listo",
    },
    error: {
      icon: "error",
      title: "Error",
    },
    aviso: {
      icon: "warning",
      title: "Atención",
    },
    info: {
      icon: "info",
      title: "Información",
    },
  };

  const { icon, title } = configuracion[tipo] ?? configuracion.info;

  return Swal.fire({
    icon,
    title,
    text: mensaje,
    confirmButtonText: "Aceptar",
  });
}

export async function cargarHorarioActual() {
  const inputEntrada = document.getElementById("hora_entrada");
  const inputSalida = document.getElementById("hora_salida");

  if (!inputEntrada || !inputSalida) return;

  try {
    const { data } = await axios.get(ENDPOINT_OBTENER_HORARIO);

    if (data?.success && data.horario) {
      const entrada = normalizarHoraInput(data.horario.hora_entrada);
      const salida = normalizarHoraInput(data.horario.hora_salida);

      estadoHorario = {
        idSemestre: data.horario.id_semestre ?? null,
        idHorario: data.horario.id_horario ?? null,
        horaEntrada: entrada,
        horaSalida: salida,
      };

      inputEntrada.value = entrada;
      inputSalida.value = salida;
    } else if (data?.success && !data.horario) {
      estadoHorario = {
        idSemestre: data.id_semestre ?? null,
        idHorario: null,
        horaEntrada: "",
        horaSalida: "",
      };

      inputEntrada.value = "";
      inputSalida.value = "";

      if (data?.mensaje) {
        console.info(data.mensaje);
      }
    } else {
      estadoHorario = {
        idSemestre: null,
        idHorario: null,
        horaEntrada: "",
        horaSalida: "",
      };

      inputEntrada.value = "";
      inputSalida.value = "";

      if (data?.mensaje) {
        console.info(data.mensaje);
      }
    }
  } catch (error) {
    estadoHorario = {
      idSemestre: null,
      idHorario: null,
      horaEntrada: "",
      horaSalida: "",
    };

    inputEntrada.value = "";
    inputSalida.value = "";

    const mensaje =
      error.response?.data?.mensaje || "No se pudo cargar el horario actual.";
    console.info(mensaje, error);
  }
}

export async function guardarHorarioActual(event) {
  event.preventDefault();

  const inputEntrada = document.getElementById("hora_entrada");
  const inputSalida = document.getElementById("hora_salida");

  const horaEntrada = inputEntrada?.value?.trim() ?? "";
  const horaSalida = inputSalida?.value?.trim() ?? "";

  if (!horaEntrada || !horaSalida) {
    const msg = "Completa la hora de entrada y la hora de salida.";
    await mostrarAlerta(msg, "aviso");
    console.warn(msg);
    return;
  }

  if (horaSalida <= horaEntrada) {
    const msg = "La hora de salida debe ser posterior a la hora de entrada.";
    await mostrarAlerta(msg, "aviso");
    console.warn(msg);
    return;
  }

  try {
    const { data } = await axios.post(ENDPOINT_ACTUALIZAR_HORARIO, {
      hora_entrada: horaEntrada,
      hora_salida: horaSalida,
    });

    if (data?.success) {
      estadoHorario = {
        ...estadoHorario,
        horaEntrada,
        horaSalida,
      };
      const msg = data.mensaje || "Horario actualizado correctamente.";
      await mostrarAlerta(msg, "exito");
      console.log(msg);
      await cargarHorarioActual();
    } else {
      const msg = data?.mensaje || "No se pudo guardar el horario.";
      await mostrarAlerta(msg, "error");
      console.warn(msg);
    }
  } catch (error) {
    const mensaje =
      error.response?.data?.mensaje || "Error al guardar el horario.";
    await mostrarAlerta(mensaje, "error");
    console.error(mensaje, error);
  }
}

async function restaurarValoresIniciales() {
  const inputEntrada = document.getElementById("hora_entrada");
  const inputSalida = document.getElementById("hora_salida");

  if (inputEntrada) inputEntrada.value = estadoHorario.horaEntrada;
  if (inputSalida) inputSalida.value = estadoHorario.horaSalida;

  await mostrarAlerta("Se restauraron las horas del horario actual.", "info");
}

document.addEventListener("DOMContentLoaded", () => {
  cargarHorarioActual();

  const form =
    document.getElementById("form-horario") ??
    document.getElementById("hora_entrada")?.closest("form");

  form?.addEventListener("submit", guardarHorarioActual);

  const btnCancelar = document.getElementById("btn-cancelar-horario");
  btnCancelar?.addEventListener("click", restaurarValoresIniciales);
});