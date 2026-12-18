/* MC-002 (correctivo): "Reenviar todos" los comprobantes pendientes de envio a SUNAT.
 * Pide al servidor la lista completa de pendientes y los reenvia uno por uno con el
 * mismo endpoint que usa el boton individual del listado de ventas (envio-sunat.ajax.php).
 * Uno por uno (y no en paralelo) para no saturar el servicio de SUNAT. */
$(document).on("click", "#reenviarPendientes", async function () {
  const $boton = $(this);
  const $progreso = $("#progresoReenvio");
  $boton.prop("disabled", true);

  let ids = [];
  try {
    ids = await $.post("ajax/envio-sunat.ajax.php", { pendientes: 1 });
  } catch (e) {
    $boton.prop("disabled", false);
    Swal.fire({ icon: "error", title: "No se pudo obtener la lista de pendientes" });
    return;
  }

  let enviados = 0;
  let fallidos = 0;
  for (let i = 0; i < ids.length; i++) {
    $progreso.text(`Enviando ${i + 1} de ${ids.length}...`);
    try {
      await $.post("ajax/envio-sunat.ajax.php", { idVenta: ids[i] });
      enviados++;
    } catch (e) {
      fallidos++;
    }
  }

  $progreso.text("");
  await Swal.fire({
    icon: fallidos ? "warning" : "success",
    title: "Reenvío terminado",
    html: `<span id="resumenReenvio">${ids.length} comprobantes procesados: ${enviados} procesados por el servidor, ${fallidos} con error de conexión.</span>`,
    confirmButtonText: "Aceptar",
  });
  window.location.reload();
});
