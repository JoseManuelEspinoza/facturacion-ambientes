// Fase 4 (Grupo 2): interruptores de funcionalidad
$(document).on('click', '.btnFlag', function () {
  var boton = $(this);
  var nuevo = boton.data('activo') == '1' ? '0' : '1';
  $.ajax({
    url: 'ajax/flags.ajax.php',
    method: 'POST',
    dataType: 'json',
    data: { clave: boton.closest('tr').data('clave'), activo: nuevo },
    success: function (r) {
      Swal.fire({ icon: r.ok ? 'success' : 'error', title: r.mensaje }).then(function () {
        if (r.ok) window.location = 'funcionalidades';
      });
    },
    error: function (xhr) {
      Swal.fire({ icon: 'error', title: 'No se pudo cambiar', text: (xhr.responseJSON || {}).mensaje || '' });
    },
  });
});
