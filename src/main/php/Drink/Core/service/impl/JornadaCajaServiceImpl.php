<?php
namespace Drink\Core\service\impl;

use Drink\Core\utils\DrinkUtils;

use Drink\Core\service\ServiceFactory;

use Drink\Core\model\JornadaCaja;

use Drink\Core\criteria\JornadaCajaCriteria;

use Drink\Core\criteria\MovimientoCajaCriteria;

use Drink\Core\service\IJornadaCajaService;

use Drink\Core\dao\DAOFactory;

use Cose\Crud\service\impl\CrudService;

use Cose\Security\model\User;

use Cose\exception\ServiceException;

/**
 * servicio para JornadaCaja (apertura / cierre diario de la caja compartida)
 *
 * @author Marcos
 * @since 28-11-2026
 */
class JornadaCajaServiceImpl extends CrudService implements IJornadaCajaService {

	protected function getDAO(){
		return DAOFactory::getJornadaCajaDAO();
	}

	function validateOnAdd( $entity ){

		$monto = $entity->getMontoInicial();
		if( !is_numeric($monto) || $monto < 0 )
			throw new ServiceException("jornadaCaja.montoInicial.invalido");

		//caja compartida: una sola abierta a la vez.
		$abierta = $this->getJornadaAbierta();
		if( $abierta != null && $abierta->getOid() != $entity->getOid() )
			throw new ServiceException("jornadaCaja.ya_abierta");
	}

	function validateOnUpdate( $entity ){

		$monto = $entity->getMontoInicial();
		if( !is_numeric($monto) || $monto < 0 )
			throw new ServiceException("jornadaCaja.montoInicial.invalido");
	}

	function validateOnDelete( $oid ){}


	public function abrir( $montoInicial, User $user, $observaciones=null ){

		$ahora = new \Datetime();

		$jornada = new JornadaCaja();
		$jornada->setFecha( new \Datetime( $ahora->format("Y-m-d") ) );
		$jornada->setHoraApertura( $ahora );
		$jornada->setMontoInicial( $montoInicial );
		$jornada->setUserApertura( $user );
		$jornada->setObservacionesApertura( $observaciones );

		try{
			$caja = DrinkUtils::getCajaDeafault();
			$jornada->setSaldoSistemaApertura( $caja->getSaldo() );
		}catch(\Exception $e){
			//es informativo, no bloquea la apertura.
		}

		$this->add( $jornada );

		return $jornada;
	}


	public function cerrar( JornadaCaja $jornada, $montoCierre, User $user, $observaciones=null ){

		if( !$jornada->isAbierta() )
			throw new ServiceException("jornadaCaja.ya_cerrada");

		if( !is_numeric($montoCierre) || $montoCierre < 0 )
			throw new ServiceException("jornadaCaja.montoCierre.invalido");

		$ahora = new \Datetime();

		$resumen = $this->calcularResumen( $jornada, $ahora );

		$jornada->setHoraCierre( $ahora );
		$jornada->setMontoCierre( $montoCierre );
		$jornada->setUserCierre( $user );
		$jornada->setObservacionesCierre( $observaciones );
		$jornada->setIngresos( $resumen["ingresos"] );
		$jornada->setEgresos( $resumen["egresos"] );
		$jornada->setMontoEsperado( $resumen["esperado"] );
		$jornada->setDiferencia( round( $montoCierre - $resumen["esperado"], 2) );

		$this->update( $jornada );

		return $jornada;
	}


	public function getJornadaAbierta(){

		$criteria = new JornadaCajaCriteria();
		$criteria->setAbierta( true );
		$criteria->addOrder("horaApertura", "DESC");
		$criteria->setMaxResult( 1 );

		$jornadas = $this->getList( $criteria );

		return (count($jornadas) > 0) ? $jornadas[0] : null;
	}


	public function getUltimaCerrada(){

		$criteria = new JornadaCajaCriteria();
		$criteria->setAbierta( false );
		$criteria->addOrder("horaCierre", "DESC");
		$criteria->setMaxResult( 1 );

		$jornadas = $this->getList( $criteria );

		return (count($jornadas) > 0) ? $jornadas[0] : null;
	}


	public function getUltimas( $cantidad=60 ){

		$criteria = new JornadaCajaCriteria();
		$criteria->addOrder("horaApertura", "DESC");
		$criteria->setMaxResult( $cantidad );

		return $this->getList( $criteria );
	}


	public function getResumen( JornadaCaja $jornada ){

		$hasta = $jornada->isAbierta() ? new \Datetime() : $jornada->getHoraCierre();

		return $this->calcularResumen( $jornada, $hasta );
	}


	/**
	 * suma los movimientos de la caja (efectivo) entre la apertura y $hasta.
	 * haber = ingreso, debe = egreso (mismo criterio que MovimientoCajaService::getTotales).
	 */
	protected function calcularResumen( JornadaCaja $jornada, \Datetime $hasta ){

		$desde = $jornada->getHoraApertura();

		$criteria = new MovimientoCajaCriteria();
		$criteria->setCuenta( DrinkUtils::getCajaDeafault() );
		//el DAO compara por día ("Y-m-d"), el filtro fino por hora lo hacemos acá.
		$criteria->setFechaDesde( new \Datetime( $desde->format("Y-m-d") ) );

		$movimientos = ServiceFactory::getMovimientoCajaService()->getList( $criteria );

		$ingresos = 0;
		$egresos = 0;
		$cantidad = 0;
		$conceptos = array();

		foreach ($movimientos as $movimiento) {

			$fecha = $movimiento->getFecha();
			if( $fecha < $desde || $fecha > $hasta )
				continue;

			$haber = floatval( $movimiento->getHaber() );
			$debe = floatval( $movimiento->getDebe() );

			$ingresos += $haber;
			$egresos += $debe;
			$cantidad++;

			$concepto = $movimiento->getConcepto();
			$nombre = empty($concepto) ? "Otros" : $concepto->__toString();
			if( !array_key_exists($nombre, $conceptos) )
				$conceptos[$nombre] = array("ingresos"=>0, "egresos"=>0);
			$conceptos[$nombre]["ingresos"] += $haber;
			$conceptos[$nombre]["egresos"] += $debe;
		}

		$montoInicial = floatval( $jornada->getMontoInicial() );

		return array(
			"montoInicial" => $montoInicial,
			"ingresos" => round($ingresos, 2),
			"egresos" => round($egresos, 2),
			"esperado" => round($montoInicial + $ingresos - $egresos, 2),
			"conceptos" => $conceptos,
			"cantidadMovimientos" => $cantidad
		);
	}
}
