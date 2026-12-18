<?php
 namespace Modelos;
// require_once "conexion.php";
use Conect\Conexion;
use PDO;
class ModeloReportes{

    public static function mdlSumaComprobantes($tabla, $where){

        $stmt = Conexion::conectar()->prepare("SELECT SUM(total) AS total FROM $tabla $where");    
        $stmt->execute();
         return $stmt->fetch();
    }     
    
    public static function mdlReportes(){
        $content =  "<tbody class='body-reporte-ventas'></tbody>";
    return $content;
    }
    public static function mdlReportesCompras(){
        $content =  "<tbody class='body-reporte-compras'></tbody>";
    return $content;
    }

    public static function mdlReporteVentasDashboard($tabla, $fechaInicial, $fechaFinal){
        if($fechaInicial != null){

        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE (anulado = 'n' AND feestado != 2) AND tipocomp != '02' AND fecha_emision BETWEEN '$fechaInicial' AND '$fechaFinal'");    
        $stmt->execute();
         return $stmt->fetchall();  
        
        }else{
            $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE (anulado = 'n' AND feestado != 2) AND tipocomp != '02'");    
        $stmt->execute();
         return $stmt->fetchall();  
        }
    }
     public static function mdlReporteVentasExcel($tabla, $fechaInicial, $fechaFinal){
        if($fechaInicial != null){

        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE  tipocomp != '02' AND fecha_emision BETWEEN '$fechaInicial' AND '$fechaFinal'");    
        $stmt->execute();
         return $stmt->fetchall();  
        
        }else{
            $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE  tipocomp != '02' ");    
        $stmt->execute();
         return $stmt->fetchall();  
        }
    }
     public static function mdlReporteComprasExcel($tabla, $fechaInicial, $fechaFinal){
        if($fechaInicial != null){

        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE   fecha_emision BETWEEN '$fechaInicial' AND '$fechaFinal'");    
        $stmt->execute();
         return $stmt->fetchall();  
        
        }else{
            $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla");    
        $stmt->execute();
         return $stmt->fetchall();  
        }
    }
    public static function mdlReporteVentasNcdExcel($tabla, $fechaInicial, $fechaFinal){
        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE fecha_emision BETWEEN '$fechaInicial' AND '$fechaFinal'");    
        $stmt->execute();
         return $stmt->fetchall();  
    }

    public static function mdlReporteVentasPDF($tabla, $fechaInicial, $fechaFinal, $valor){
            if($fechaInicial != null){

        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE $valor fecha_emision BETWEEN '$fechaInicial' AND '$fechaFinal'");    
        $stmt->execute();
         return $stmt->fetchall();  
        
        }else{
            $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla WHERE");    
        $stmt->execute();
         return $stmt->fetchall();  
        }
    }
   // MOSTRAR NOTAS CD
   public static function mdlMostrarNotasCD($tabla, $item, $valor){
        
    if($item != null){

        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla  WHERE $item = :$item");
        $stmt->bindParam(":".$item, $valor, PDO::PARAM_STR);

        $stmt->execute();
        return $stmt->fetch();

    }else{
        $stmt = Conexion::conectar()->prepare("SELECT * FROM $tabla");
        //$stmt->bindParam(":".$item, $valor, PDO::PARAM_STR);    
        $stmt->execute();
        return $stmt->fetchall();

    }
   

    $stmt->close();
    $stmt = null;
}

    // MP-003 (perfectivo): detalle de ventas para el Excel, con nombre del vendedor (RF04).
    // Consulta preparada: fechas, tipo y vendedor van como parametros (no se concatenan).
    public static function mdlReporteVentasDetalle($fechaInicial, $fechaFinal, $tipocomp, $vendedor){
        $sql = "SELECT v.fecha_emision, v.tipocomp, v.serie_correlativo,
                       COALESCE(NULLIF(c.razon_social, ''), c.nombre) AS cliente,
                       CASE WHEN v.tipocomp = '01' THEN c.ruc ELSE c.documento END AS documento,
                       COALESCE(u.nombre, '') AS vendedor, v.codmoneda, v.subtotal, v.igv, v.total, v.feestado
                FROM venta v
                INNER JOIN clientes c ON v.codcliente = c.id
                LEFT JOIN usuarios u ON v.codvendedor = u.id
                WHERE v.anulado = 'n' AND v.fecha_emision BETWEEN :fi AND :ff";
        $params = [':fi' => $fechaInicial, ':ff' => $fechaFinal];
        if (in_array($tipocomp, ['01', '02', '03'], true)) {
            $sql .= " AND v.tipocomp = :tipo";
            $params[':tipo'] = $tipocomp;
        } else {
            $sql .= " AND v.tipocomp IN ('01', '03')";
        }
        if ((int)$vendedor > 0) {
            $sql .= " AND v.codvendedor = :vendedor";
            $params[':vendedor'] = (int)$vendedor;
        }
        $sql .= " ORDER BY v.fecha_emision, v.id";
        $stmt = Conexion::conectar()->prepare($sql);
        $stmt->execute($params);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
