<?php
require_once("../../vendor/autoload.php");
// MPR-003 (preventivo): el reporte solo responde con una sesion iniciada (RF03)
if (session_status() !== PHP_SESSION_ACTIVE) { session_start(); }
if (!isset($_SESSION['iniciarSesion']) || $_SESSION['iniciarSesion'] != 'ok') {
  http_response_code(401);
  exit;
}
use Conect\Conexion;
use Controladores\ControladorClientes;
use Controladores\ControladorNotaCredito;
use Controladores\ControladorNotaDebito;
use Controladores\ControladorCategorias;
use Controladores\ControladorEnvioSunat;
use Controladores\ControladorResumenDiario;
use Controladores\ControladorEmpresa;
use Controladores\ControladorSunat;
use Controladores\ControladorReportes;


class DataTablesReportes{

  // DATA_TABLE CLIENTES LISTAR CLIENTES
  public  function dtaReportes(){

 $action = (isset($_REQUEST['action'])&& $_REQUEST['action'] !=NULL)?$_REQUEST['action']:'';
 if($action == 'ajax'){
    // escaping, additionally removing everything that could be (html/javascript-) code
    // MPR-003 (preventivo): filtros validados y consultas preparadas (RF03).
    // Antes cada filtro se concatenaba en el SQL y la busqueda repetia todas las
    // condiciones dentro de cada OR, lo que impedia usar los indices de fecha.
    $aFecha = function ($texto) {
      $d = DateTime::createFromFormat('d/m/Y', (string)$texto);
      return $d ? $d->format('Y-m-d') : date('Y-m-d');
    };
    $fechaInicial = $aFecha($_GET['fechaini'] ?? '');
    $fechaFinal = $aFecha($_GET['fechafin'] ?? '');

    $tipocomp = in_array($_GET['tipocomp'] ?? '', ['00', '01', '02', '03', '07', '08'], true) ? $_GET['tipocomp'] : '00';
    $searchR = trim((string)($_GET['searchR'] ?? ''));
    $selectnum = in_array((int)($_GET['selectnum'] ?? 5), [5, 10, 20, 50, 100], true) ? (int)$_GET['selectnum'] : 5;
    $vendedor = (int)($_GET['vendedor'] ?? 0);

    $esNota = ($tipocomp == '07' || $tipocomp == '08');
    $sTable = $tipocomp == '07' ? 'nota_credito' : ($tipocomp == '08' ? 'nota_debito' : 'venta');
    $sTable2 = 'clientes';

    $condiciones = ["t.fecha_emision BETWEEN :fi AND :ff"];
    $params = [':fi' => $fechaInicial, ':ff' => $fechaFinal];
    if ($esNota) {
      $condiciones[] = "t.tipocomp = :tipo";
      $params[':tipo'] = $tipocomp;
    } else {
      $condiciones[] = "t.anulado = 'n'";
      if ($tipocomp == '00') {
        $condiciones[] = "t.tipocomp IN ('01', '03')";
      } else {
        $condiciones[] = "t.tipocomp = :tipo";
        $params[':tipo'] = $tipocomp;
      }
      if ($searchR != '') {
        $condiciones[] = "t.id_nc IS NULL"; // mismo comportamiento que antes al buscar
      }
      // MP-003 (perfectivo): filtro por vendedor
      if ($vendedor > 0) {
        $condiciones[] = "t.codvendedor = :vendedor";
        $params[':vendedor'] = $vendedor;
      }
    }
    if ($searchR != '') {
      $condiciones[] = "(c.nombre LIKE :q1 OR CONCAT(t.serie, '-', t.correlativo) LIKE :q2 OR c.ruc LIKE :q3 OR c.documento LIKE :q4)";
      foreach ([':q1', ':q2', ':q3', ':q4'] as $q) { $params[$q] = '%' . $searchR . '%'; }
    }
    $sWhere = 'WHERE ' . implode(' AND ', $condiciones);

    // MP-003: nombre del vendedor en lugar de su codigo (RF04)
    $nombresVendedores = [];
    foreach (Conexion::conectar()->query("SELECT id, nombre FROM usuarios") as $u) {
      $nombresVendedores[(int)$u['id']] = $u['nombre'];
    }

    //pagination variables
    $page = max(1, (int)($_REQUEST['page'] ?? 1));
    include_once 'pagination-reportes.php';
    $per_page = $selectnum;
    $adjacents  = 4;
    $offset = ($page - 1) * $per_page;

    $pdo = Conexion::conectar();
    $conteo = $pdo->prepare("SELECT count(*) AS numrows FROM $sTable t INNER JOIN $sTable2 c ON t.codcliente = c.id $sWhere");
    $conteo->execute($params);
    $totalRegistros = $conteo->fetch()['numrows'];
    $tpages = ceil($totalRegistros/$per_page);
    $reload = './index.php';

    if ($esNota) {
      $registros = $pdo->prepare("SELECT t.id, c.nombre, t.igv, t.fecha_emision, t.tipocomp, t.serie, t.codmoneda, t.correlativo, t.total, c.razon_social, t.tipocomp_ref, t.seriecorrelativo_ref, c.ruc, c.documento FROM $sTable t INNER JOIN $sTable2 c ON t.codcliente = c.id $sWhere ORDER BY t.id DESC LIMIT $offset, $per_page");
    } else {
      $registros = $pdo->prepare("SELECT t.id, c.nombre, t.igv, t.fecha_emision, t.tipocomp, t.serie, t.codmoneda, t.correlativo, t.subtotal, t.total, t.serie_correlativo, t.id_nc, t.id_nd, t.codvendedor, c.razon_social, c.ruc, c.documento FROM $sTable t INNER JOIN $sTable2 c ON t.codcliente = c.id $sWhere ORDER BY t.id DESC LIMIT $offset, $per_page");
    }
    $registros->execute($params);

   $registros=$registros->fetchall();     
       
      if($totalRegistros > 0){   

             foreach($registros as $key => $value):
              

                   

              if($value['codmoneda'] == 'PEN'){
                $moneda = "S/ ";
              }else{
                $moneda = "UD$ ";
              }
           echo  "<tr class='id".$value['id']."'>
               <td> ".(++$key)."</td>
               <td>".date_format(date_create($value['fecha_emision']), 'd/m/Y')."</td>";
               $nombreVendedor = isset($value['codvendedor']) ? ($nombresVendedores[(int)$value['codvendedor']] ?? '—') : '—';
               echo "<td class='vendedor'>".htmlspecialchars($nombreVendedor)."</td>";

               if($tipocomp == '07'){
                  
                   
                  echo "<td>".$value['serie'].'-'.$value['correlativo']." AFECTADO N° ".$value['seriecorrelativo_ref']."</td>";
               }
               else if($tipocomp == '08'){
                 
                  echo "<td>".$value['serie'].'-'.$value['correlativo']." AFECTADO N° ".$value['seriecorrelativo_ref']."</td>";
               }else{ 
                 if($value['id_nc'] !=  null ){
                    $item = "id";
                   $valor = $value['id_nc'];
                   $notaC = ControladorNotaCredito::ctrMostrarNotaCredito($item, $valor);
                   $comprobante_afectado = $value['serie_correlativo']."<br/> AFECTADA - NOTA DE CRÉDITO N°: ".$notaC['serie']."-".$notaC['correlativo']; 
                   echo "<td>".$comprobante_afectado."</td>";
                 }
                 else if($value['id_nd'] !=  null ){
                    $item = "id";
                   $valor = $value['id_nd'];
                   $notaD = ControladorNotaDebito::ctrMostrarNotaDebito($item, $valor);
                   $comprobante_afectado = $value['serie_correlativo']."<br/> AFECTADA - NOTA DE DÉBITO N°: ".$notaD['serie']."-".$notaD['correlativo']; 
                   echo "<td>".$comprobante_afectado."</td>";
                 }
                
                 else{
                     
                    $serie_correlativo_BF = $value['serie_correlativo'];
                    echo "<td>".$serie_correlativo_BF."</td>";
                 }
               }
               
              
              
               if($tipocomp == '01' || $value['tipocomp_ref'] == '01'){                
                   
                  echo "<td> ".$value['razon_social']."<br>R.U.C. ".$value['ruc']."</td>";
                 
                               
               }
               if($tipocomp == '03' || $value['tipocomp_ref'] == '03'){

              echo "<td> ".$value['nombre']."<br>D.N.I. ".$value['documento']."</td>";

               }
               if($tipocomp == '02' || $value['tipocomp_ref'] == '02'){

              echo "<td> ".$value['nombre']."<br>D.N.I. ".$value['documento']."</td>";

               }
               if($tipocomp == '00' || $value['tipocomp_ref'] == '03' || $value['tipocomp_ref'] == '01'){
                  if($value['tipocomp'] == '03'){
              echo "<td> ".$value['nombre']."<br>D.N.I. ".$value['documento']."</td>";
                  }
                  if($value['tipocomp'] == '01'){
                    echo "<td> ".$value['razon_social']."<br>R.U.C. ".$value['ruc']."</td>";
                  }
               }
              
             echo "<td> ".$moneda. number_format($value['igv'],2)."</td>
               <td> ".$moneda. number_format($value['total'],2)."</td>";      
               
               
              echo'<td>
               
               <div class="contenedor-print-comprobantes">';
               if($tipocomp == '07'){
                echo '<input type="hidden" id="tipocomp" name="tipocomp" value="07">';
               }
               else if($tipocomp == '08'){
                echo '<input type="hidden" id="tipocomp" name="tipocomp" value="08">';
               }
               else{
                 echo '<input type="hidden" id="tipocomp" name="tipocomp" value="">';
               }
               
              echo '<input type="radio" class="a4'.$value['id'].'" id="a4" name="a4" value="A4">
              <input type="radio" class="tk'.$value['id'].'" id="tk" name="a4" value="TK">
              <input type="hidden" id="idCo" name="idCo" value="'.$value['id'].'">
               <button class="printA4"  id="printA4" idComp="'.$value['id'].'" data-toggle="modal" data-target="#modalImprimir" ></button>
               <button class="printT" id="printT" idComp="'.$value['id'].'" data-toggle="modal" data-target="#modalImprimir"></button>
               </form>
               
               </div>
               
               </td>


               <td>
               <div class="contenedor-print-comprobantes">

               <button class="s-success"></button>

               </div>
               
               </td>
               <td class="eliminarnota'.$value['id'].'">

               <div class="contenedor-print-comprobantes">';
               
               if($tipocomp == '07'){
                echo '<input type="hidden" id="tipocomp" name="tipocomp" value="07">';
               }
               else if($tipocomp == '08'){
                echo '<input type="hidden" id="tipocomp" name="tipocomp" value="08">';
               }
               else{
                 echo '<input type="hidden" id="tipocomp" name="tipocomp" value="">';
               }
               echo '<button class="senda4" idComp="'.$value['id'].'"></button>';

               if($tipocomp == '02' && $value['total'] > 0){

                 echo '<button  class="anular-nota" idComp="'.$value['id'].'"><i class="fas fa-trash-alt fa-lg"></i></button>';
               } if($tipocomp == '02' && $value['total'] == 0){
                 echo '<button  class="anulada-nota" idComp="'.$value['id'].'"><i class="fas fa-times-circle fa-lg"></i></button>';
               }
               
               echo '</div>
               
               </td>
                                
             </tr>';
             $totaligv+= $value['igv'];
             $total += $value['total'];
              
             endforeach;
             
             echo "<tr>
                      <td colspan='4'></td>
                      <td colspan=''>".$moneda. number_format($totaligv,2)."</td>
                      <td colspan=''>".$moneda. number_format($total,2)."</td>
                  </tr>";

            // widgets-----------
              $tabla = 'venta'; 
              $tipoc = '01';      
               $facturas = ControladorReportes::ctrSumaFacturas($tabla, $tipoc, $fechaInicial, $fechaFinal);
              
                 $totalf = $moneda. number_format($facturas['total'],2);
               
                

                   echo "<script>
                      $('.t-f').html(`{$totalf}`);
                      </script>";

              $tabla = 'venta'; 
              $tipoc = '02';      
               $notaventas = ControladorReportes::ctrSumaFacturas($tabla, $tipoc, $fechaInicial, $fechaFinal);
                $totalnv = $moneda. number_format($notaventas['total'],2);

                   echo "<script>
                      $('.t-nv').html(`{$totalnv}`);
                      </script>";
              
              $tabla = 'venta'; 
              $tipoc = '03';
                   
               $boletas = ControladorReportes::ctrSumaFacturas($tabla, $tipoc, $fechaInicial, $fechaFinal);
                $totalb = $moneda. number_format($boletas['total'],2);

                   echo "<script>
                      $('.t-b').html(`{$totalb}`);
                      </script>";

              $tabla = 'nota_credito'; 
              $tipoc = '07';      
               $notac = ControladorReportes::ctrSumaNotas($tabla, $tipoc, $fechaInicial, $fechaFinal);
                $totalnc = $moneda. number_format($notac['total'],2);
                
                   echo "<script>
                      $('.t-nc').html(`{$totalnc}`);
                      </script>";

              $tabla = 'nota_debito'; 
              $tipoc = '08';      
               $notad = ControladorReportes::ctrSumaNotas($tabla, $tipoc, $fechaInicial, $fechaFinal);
                $totalnd = $moneda. number_format($notad['total'],2);
                
                    
                   echo "<script>
                      $('.t-nd').html(`{$totalnd}`);
                      </script>";

              $sub_total = ($boletas['total']+$facturas['total']+$notad['total']+$notaventas['total']);
                  $totalneto = $moneda. number_format($sub_total - $notac['total'],2);
                    echo "<script>
                    $('.t-neto').html(`{$totalneto}`);
                    </script>";
              // fin widgets ---------------
                  
                   $paginador = new PaginacionR();
                   $paginador = $paginador->paginarComprobantes($reload, $page, $tpages, $adjacents);  

              echo"<tr>                
              <td colspan='10' style='text-align:center;'>".$paginador."</td>
             </tr>";

            }else{
             

              echo"<tr>   

              <td colspan='10' style='text-align:center;'> <div class='result-report'></div></td>
             </tr>";
            
              echo "<script>
                  $('.result-report').html(`<i class='fas fa-times'></i> NO SE HA ENCONTRADO RESULTADOS`).fadeIn(500, function(){
                    $('.result-report').delay(5000).fadeOut(500);
                  });                        
               </script>";

               echo "<script>
               $('.t-nc, .t-f, .t-b, .t-nv').html(`S/ 0.00`);
               </script>";
            }
          }
        }



  }
    


       if(isset($_REQUEST['reportes'])){
         if($_REQUEST['reportes'] == "reportes"){
        $dataReportes = new DataTablesReportes();
        $dataReportes->dtaReportes();
       }
      }
     