<?php
namespace Drink\Core\criteria;

use Cose\criteria\impl\Criteria;

/**
 * criteria de JornadaCaja
 *
 * @author Marcos
 * @since 28-11-2026
 */
class JornadaCajaCriteria extends Criteria{

	/**
	 * null = todas, true = sólo abiertas, false = sólo cerradas
	 */
	private $abierta;

	private $fechaDesde;

	private $fechaHasta;

	public function getAbierta(){ return $this->abierta; }
	public function setAbierta($abierta){ $this->abierta = $abierta; }

	public function getFechaDesde(){ return $this->fechaDesde; }
	public function setFechaDesde($fechaDesde){ $this->fechaDesde = $fechaDesde; }

	public function getFechaHasta(){ return $this->fechaHasta; }
	public function setFechaHasta($fechaHasta){ $this->fechaHasta = $fechaHasta; }
}
