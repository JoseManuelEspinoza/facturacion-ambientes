<?php
/* =============================================
   Fase 4 (Grupo 2): INTERRUPTORES DE FUNCIONALIDAD
   Encender o apagar modulos en produccion sin volver a desplegar.
============================================= */
use Controladores\ControladorFlags;
?>
<div class="content-wrapper panel-medio-principal">
<?php if (!ControladorFlags::ctrPuedeAdministrar()) { ?>
  <section class="container-fluid panel-medio">
    <div class="box alert-dangers text-center">
      <div><h3>Área restringida, solo el administrador puede tener acceso</h3></div>
      <div class="img-restringido"></div>
    </div>
  </section>
<?php } else { ?>
<div style="padding:5px"></div>
<section class="container-fluid">
  <section class="content-header dashboard-header">
    <div class="box container-fluid" style="border:0px; margin:0px; padding:0px;">
      <div class="col-lg-12 col-xs-12" style="border:0px; margin:0px; padding:0px; border-radius:10px;">
        <div class="col-md-4 hidden-sm hidden-xs">
          <button class=""><i class="fa fa-toggle-on"></i> Funcionalidades</button>
        </div>
      </div>
    </div>
  </section>
</section>
<section class="container-fluid panel-medio">
  <div class="box rounded">
    <div class="box-body">
      <p>Apagar una funcionalidad la oculta del menú y bloquea su uso al instante, sin volver a desplegar. Los datos no se borran.</p>
      <table class="table table-bordered" id="tablaFlags">
        <thead><tr><th>Funcionalidad</th><th>Descripción</th><th>Estado</th><th>Último cambio</th></tr></thead>
        <tbody>
        <?php foreach (ControladorFlags::todos() as $flag) { $on = (int)$flag['activo'] === 1; ?>
          <tr data-clave="<?php echo htmlspecialchars($flag['clave']); ?>">
            <td><?php echo htmlspecialchars($flag['clave']); ?></td>
            <td><?php echo htmlspecialchars($flag['descripcion']); ?></td>
            <td>
              <button type="button" class="btn btn-sm btnFlag <?php echo $on ? 'btn-success' : 'btn-default'; ?>"
                data-activo="<?php echo $on ? '1' : '0'; ?>"><?php echo $on ? 'Encendida' : 'Apagada'; ?></button>
            </td>
            <td class="cambio"><?php echo $flag['actualizado'] ? htmlspecialchars($flag['actualizado'] . ' por ' . $flag['actualizado_por']) : '—'; ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
  </div>
</section>
<?php } ?>
</div>
