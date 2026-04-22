function validar(event) {
    const nombre = document.getElementById("Nombre");
    const ape = document.getElementById("Apellido");
    const di = document.getElementById("Direccion");
    const co = document.getElementById("Correo");
    const tel = document.getElementById("Telefono");
    const mensaje = document.getElementById("mensaje");

    if (nombre.value === "" || ape.value === "" || di.value === "" || co.value === "" || tel.value === "") {
        event.preventDefault();
        mensaje.textContent = "Por favor llenar todos los campos";
        mensaje.className = "Error";
        return false;
    }

    mensaje.textContent = "Nuestros asistentes verificaran sus datos para validar su peticion";
    mensaje.className = "Correcto";
    return true;
}

const params = new URLSearchParams(window.location.search);
const mensaje = document.getElementById("mensaje");
const status = params.get("status");

if (status === "ok") {
    mensaje.textContent = "Solicitud guardada correctamente en la base de datos";
    mensaje.className = "Correcto";
}

if (status === "error") {
    mensaje.textContent = "No se pudo guardar la solicitud. Verifica los datos e intenta de nuevo";
    mensaje.className = "Error";
}