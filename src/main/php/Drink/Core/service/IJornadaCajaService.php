<?php
namespace Drink\Core\service;

use Drink\Core\model\JornadaCaja;

use Cose\Crud\service\ICrudService;

use Cose\Security\model\User;

/**
 * interfaz para el servicio de JornadaCaja (apertura / cierre diario de caja)
 *
 * @author Marcos
 * @since 28-11-2026
 */
interface IJornadaCajaService extends ICrudService {

	/**
	 * abre una nueva jornada de caja.
	 * falla si ya hay una jornada abierta.
	 */
	function abrir( $montoInicial, User $user, $observaciones=null );

	/**
	 * cierra la jornada indicando el efectivo contado.
	 * calcula y persiste ingresos, egresos, esperado y diferencia.
	 */
	function cerrar( JornadaCaja $jornada, $montoCierre, User $user, $observaciones=null );

	/**
	 * @return JornadaCaja|null la jornada abierta (sea del día que sea) o null.
	 */
	function getJornadaAbierta();

	/**
	 * @return JornadaCaja|null la última jornada cerrada o null.
	 */
	function getUltimaCerrada();

	/**
	 * resumen de la jornada (si está abierta, calculado hasta ahora):
	 * array( "montoInicial", "ingresos", "egresos", "esperado",
	 *        "conceptos" => array( nombre => array("ingresos","egresos") ),
	 *        "cantidadMovimientos" )
	 */
	function getResumen( JornadaCaja $jornada );

	/**
	 * @return JornadaCaja[] últimas jornadas, de la más nueva a la más vieja.
	 */
	function getUltimas( $cantidad=60 );
}
