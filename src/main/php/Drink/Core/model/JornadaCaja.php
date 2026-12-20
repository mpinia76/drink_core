<?php

namespace Drink\Core\model;

use Cose\model\impl\Entity;

use Cose\Security\model\User;

/**
 * JornadaCaja
 *
 * Representa la apertura y el cierre diario de la caja (efectivo).
 *
 * Los movimientos siguen registrándose en la caja de siempre
 * (DrinkUtils::DRINK_CAJA_DEFAULT); la jornada sólo marca la ventana
 * de tiempo [horaApertura, horaCierre] y guarda lo contado al abrir y
 * al cerrar, para poder hacer el arqueo:
 *
 *   esperado   = montoInicial + ingresos - egresos (de la caja en la ventana)
 *   diferencia = montoCierre - esperado
 *
 * Sólo puede haber una jornada abierta a la vez (caja compartida).
 *
 * @Entity @Table(name="drink_jornada_caja")
 *
 * @author Marcos
 * @since 28-11-2026
 */
class JornadaCaja extends Entity{

	/**
	 * día de la jornada (el de la apertura).
	 * @Column(type="date")
	 * @var \Datetime
	 */
	private $fecha;

	/**
	 * @Column(type="datetime")
	 * @var \Datetime
	 */
	private $horaApertura;

	/**
	 * efectivo contado al abrir.
	 * @Column(type="float")
	 * @var float
	 */
	private $montoInicial;

	/**
	 * saldo que tenía la caja en el sistema al momento de abrir (informativo).
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $saldoSistemaApertura;

	/**
	 * @ManyToOne(targetEntity="Cose\Security\model\User",cascade={"detach"})
	 * @JoinColumn(name="userApertura_oid", referencedColumnName="oid")
	 **/
	private $userApertura;

	/**
	 * @Column(type="datetime", nullable=true)
	 * @var \Datetime
	 */
	private $horaCierre;

	/**
	 * efectivo contado al cerrar.
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $montoCierre;

	/**
	 * ingresos de la caja durante la jornada (se guarda al cerrar).
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $ingresos;

	/**
	 * egresos de la caja durante la jornada (se guarda al cerrar).
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $egresos;

	/**
	 * montoInicial + ingresos - egresos (se guarda al cerrar).
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $montoEsperado;

	/**
	 * montoCierre - montoEsperado (se guarda al cerrar).
	 * @Column(type="float", nullable=true)
	 * @var float
	 */
	private $diferencia;

	/**
	 * @ManyToOne(targetEntity="Cose\Security\model\User",cascade={"detach"})
	 * @JoinColumn(name="userCierre_oid", referencedColumnName="oid", nullable=true)
	 **/
	private $userCierre;

	/**
	 * @Column(type="string", nullable=true)
	 * @var string
	 */
	private $observacionesApertura;

	/**
	 * @Column(type="string", nullable=true)
	 * @var string
	 */
	private $observacionesCierre;


	public function __construct(){
	}

	public function __toString(){
		$fecha = $this->getFecha();
		return "Jornada de caja " . (empty($fecha)?"":$fecha->format("d/m/Y"));
	}

	public function isAbierta(){
		$cierre = $this->getHoraCierre();
		return empty($cierre);
	}

	public function isCerrada(){
		return !$this->isAbierta();
	}

	public function getFecha(){ return $this->fecha; }
	public function setFecha($fecha){ $this->fecha = $fecha; }

	public function getHoraApertura(){ return $this->horaApertura; }
	public function setHoraApertura($horaApertura){ $this->horaApertura = $horaApertura; }

	public function getMontoInicial(){ return $this->montoInicial; }
	public function setMontoInicial($montoInicial){ $this->montoInicial = $montoInicial; }

	public function getSaldoSistemaApertura(){ return $this->saldoSistemaApertura; }
	public function setSaldoSistemaApertura($saldoSistemaApertura){ $this->saldoSistemaApertura = $saldoSistemaApertura; }

	public function getUserApertura(){ return $this->userApertura; }
	public function setUserApertura($userApertura){ $this->userApertura = $userApertura; }

	public function getHoraCierre(){ return $this->horaCierre; }
	public function setHoraCierre($horaCierre){ $this->horaCierre = $horaCierre; }

	public function getMontoCierre(){ return $this->montoCierre; }
	public function setMontoCierre($montoCierre){ $this->montoCierre = $montoCierre; }

	public function getIngresos(){ return $this->ingresos; }
	public function setIngresos($ingresos){ $this->ingresos = $ingresos; }

	public function getEgresos(){ return $this->egresos; }
	public function setEgresos($egresos){ $this->egresos = $egresos; }

	public function getMontoEsperado(){ return $this->montoEsperado; }
	public function setMontoEsperado($montoEsperado){ $this->montoEsperado = $montoEsperado; }

	public function getDiferencia(){ return $this->diferencia; }
	public function setDiferencia($diferencia){ $this->diferencia = $diferencia; }

	public function getUserCierre(){ return $this->userCierre; }
	public function setUserCierre($userCierre){ $this->userCierre = $userCierre; }

	public function getObservacionesApertura(){ return $this->observacionesApertura; }
	public function setObservacionesApertura($observacionesApertura){ $this->observacionesApertura = $observacionesApertura; }

	public function getObservacionesCierre(){ return $this->observacionesCierre; }
	public function setObservacionesCierre($observacionesCierre){ $this->observacionesCierre = $observacionesCierre; }
}
?>
