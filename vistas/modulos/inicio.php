
<div class="content-wrapper panel-medio-principal">

<div style="padding:5px"></div>
<section class="container-fluid">
<section class="content-header dashboard-header">
     
     <div class="box container-fluid" style="border:0px; margin:0px; padding:0px;">
  <div class="col-lg-12 col-xs-12" style="border:0px; margin:0px; padding:0px; border-radius:10px;">

  <div class="col-md-3 hidden-sm hidden-xs">
  <button class=""><i class="fas fa-bars"></i> Dashboard</button>
</div>
<div class="col-lg-9 col-md-12 col-sm-12 btns-dash">
  <a href="crear-factura" class="btn pull-right" style="margin-left:10px"><i class="fas fa-file-invoice"></i> Emitir factura</a>
  <a href="crear-boleta" class="btn pull-right"><i class="fas fa-file-invoice"> </i> Emitir boleta</a>
</div>
</div>
   </div> 
    </section>
</section>

<?php
/* =============================================
   MP-001 (perfectivo): ALERTA DE STOCK MINIMO
   Solo visible para el perfil Administrador (RNF02)
============================================= */
if (isset($_SESSION['perfil']) && $_SESSION['perfil'] == 'Administrador') {
  $productosStockBajo = \Controladores\ControladorProductos::ctrProductosStockBajo();
  if (!empty($productosStockBajo)) {
?>
<section class="container-fluid">
  <div class="alert alert-warning" id="alertaStockBajo" style="margin:10px 0 0 0;">
    <h4><i class="fas fa-exclamation-triangle"></i> Productos con stock bajo: <?php echo count($productosStockBajo); ?></h4>
    <p>Estos productos tienen un stock igual o menor a su mínimo. Haga el pedido de reposición.</p>
    <div class="table-responsive" style="max-height:220px; overflow-y:auto;">
      <table class="table table-condensed" style="background:transparent; margin:0;">
        <thead><tr><th>Producto</th><th>Stock actual</th><th>Stock mínimo</th></tr></thead>
        <tbody>
        <?php foreach ($productosStockBajo as $producto) { ?>
          <tr>
            <td><?php echo htmlspecialchars($producto['descripcion']); ?></td>
            <td><?php echo (int)$producto['stock']; ?></td>
            <td><?php echo (int)$producto['stock_minimo']; ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
    <a href="productos" class="btn btn-sm btn-default" style="margin-top:8px;">Ir a productos</a>
  </div>
</section>
<?php
  }
}
?>



<?php
/* =============================================
   MC-002 (correctivo): COMPROBANTES PENDIENTES DE ENVIO A SUNAT
   Aviso visible en el panel principal para todos los perfiles (RF01),
   con la opcion de reenviarlos todos desde un solo lugar (RF02).
   Solo se listan los 20 mas recientes para no ralentizar el panel (RNF01).
============================================= */
$totalPendientes = (int)(\Controladores\ControladorVentas::ctrComprobantesNoEnviados()[0] ?? 0);
if ($totalPendientes > 0) {
  $pendientesSunat = \Controladores\ControladorVentas::ctrComprobantesPendientes(20);
?>
<section class="container-fluid">
  <div class="alert alert-danger" id="alertaComprobantesPendientes" data-total="<?php echo $totalPendientes; ?>" style="margin:10px 0 0 0;">
    <h4><i class="fas fa-paper-plane"></i> Comprobantes pendientes de envío a SUNAT: <span id="totalPendientes"><?php echo $totalPendientes; ?></span></h4>
    <p>Estos comprobantes no fueron validados por SUNAT. Reenvíelos para que tengan validez tributaria.</p>
    <div class="table-responsive" style="max-height:220px; overflow-y:auto;">
      <table class="table table-condensed" style="background:transparent; margin:0;">
        <thead><tr><th>Comprobante</th><th>Tipo</th><th>Emisión</th><th>Total</th><th>Estado</th></tr></thead>
        <tbody>
        <?php foreach ($pendientesSunat as $c) { ?>
          <tr data-id="<?php echo (int)$c['id']; ?>">
            <td><?php echo htmlspecialchars($c['serie_correlativo']); ?></td>
            <td><?php echo $c['tipocomp'] == '01' ? 'Factura' : 'Boleta'; ?></td>
            <td><?php echo htmlspecialchars((string)$c['fecha_emision']); ?></td>
            <td><?php echo number_format((float)$c['total'], 2); ?></td>
            <td><?php echo $c['feestado'] == '3' ? 'Error al enviar' : 'No enviado'; ?></td>
          </tr>
        <?php } ?>
        </tbody>
      </table>
    </div>
    <?php if ($totalPendientes > count($pendientesSunat)) { ?>
      <p style="margin-top:6px;">Se muestran los <?php echo count($pendientesSunat); ?> más recientes.</p>
    <?php } ?>
    <button type="button" class="btn btn-sm btn-default" id="reenviarPendientes" style="margin-top:8px;">
      <i class="fas fa-redo"></i> Reenviar todos
    </button>
    <span id="progresoReenvio" style="margin-left:10px;"></span>
  </div>
</section>
<?php } ?>

<!-- <section class="content"> -->
      <section class="container-fluid panel-medio">
          <!-- BOX INI -->
          <div class="box rounded "style="margin:0px; padding:0px;">

                <div class="box-header box-header-calendar">
                 
              <!-- row fechas -->
         <div class="row fechas-reportes ini-calendar-hide">
            <div class="col-md-3">
                <div class="input-group">
              <span class="input-group-addon"><i class="fas fa-calendar-alt"></i></span>
              <input type="text" class="fechareportes" id="fechaInicial" name="fechaInicial" placeholder="Fecha Inicial..." style="width:100%" value="<?php echo date("d/m/Y"); ?>">
               </div>
           </div>
          <div class="col-md-3">
                <div class="input-group">
              <span class="input-group-addon"><i class="fas fa-calendar-alt"></i></span>
              <input type="text" class="fechareportes" id="fechaFinal" name="fechaFinal" placeholder="Fecha Final..." style="width:100%" value="<?php echo date("d/m/Y"); ?>"">
               </div>
             </div>
          </div>
          <!-- fin row fechas -->

                         
              <div class="box-tools pull-right" style="position: relative">
               <?php 
               $fecha1 = date('Y-m').'-01';
               $fecha2 = date('Y-m-d');
              $datetime1 = new DateTime($fecha1);
              $datetime2 = new DateTime($fecha2);
              $interval = $datetime1->diff($datetime2);
              $diferencia = $interval->format('%a');
               $fecha_actual = date("d-m-Y");
                  $hoy =  date("d/m/Y");; 
                  $ayer =  date("d/m/Y",strtotime($fecha_actual."- 1 days")); 
                  $semana =  date("d/m/Y",strtotime($fecha_actual."- 1 week")); 
                  $mes =  date("d/m/Y",strtotime($fecha_actual."- $diferencia days")); 
                  $ano =  date("d/m/Y",strtotime($fecha_actual."- 1 year")); 
               ?>
                <div class="btn-group">
                  <button type="button" class="btn btn-primary dropdown-toggle btn-calendar" data-toggle="dropdown">
                  <i class="far fa-calendar-alt"></i> Hoy</button>
                  <ul class="dropdown-menu calendar-reports" role="menu">
                    <li><a href="#" class="exit-c" ini="<?php echo $hoy; ?>" fin="<?php echo $hoy; ?>">Hoy</a></li>
                    <li><a href="#" class="exit-c" ini="<?php echo $ayer; ?>" fin="<?php echo $ayer; ?>">Ayer</a></li>
                    <li><a href="#" class="exit-c" ini="<?php echo $semana; ?>"fin="<?php echo $hoy; ?>">Hace una semana</a></li>
                    <li><a href="#" class="exit-c" ini="<?php echo $mes; ?>"fin="<?php echo $hoy; ?>">Este mes</a></li>
                    <li><a href="#" class="exit-c" ini="<?php echo $ano; ?>"fin="<?php echo $hoy; ?>">Hace una año</a></li>
                    <li class="divider"></li>
                    <li><a href="#" ini="<?php echo $hoy; ?>" fin="<?php echo $hoy; ?>" class="personalizado" >Personalizado</a></li>
                  </ul>
                </div>
                
              </div>
            </div>
            <!-- /.box-header -->
            <div class="box-body" style="margin:0px; padding:0px;">   

            <div class="container-fluid widgets-ini">
              <!-- carga dede javascript reportes.js -->

            </div>
            <!-- DONUT CHART -->
            <div class="box" style="border-top:0px solid #fff">
             
            <div class="col-md-6 col-xs-12" style="margin:0px; padding:0px;">
                        <!-- AREA CHART -->
          <div class="box box-primary">
            <div class="box-header with-border">
              
              <h3 class="box-title"><i class="fas fa-chart-line"></i> GRÁFICO DE VENTAS</h3>

             
            </div>
            <div class="box-body chart-responsive chart-responsive-ventas">
              <!-- <div class="chart" id="revenue-chart" style="height: 300px;"></div> -->
            </div>
            <!-- /.box-body -->
          </div>
          <!-- /.box -->
            </div>
            <div class="col-md-6 col-xs-12" style="z-index: 10000 !important;">
        
                <?php 
                include "vistas/modulos/dashboard-mas-vendidos.php";
                ?>
             
            </div>
            </div>
          <!-- /.box -->
        
             

            </div>

            </div>
            <!-- BOX FIN -->
            <!-- /.box-footer -->
          </section>
          
            </div>

