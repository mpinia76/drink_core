<?php
namespace Drink\Core\dao\impl;

use Drink\Core\dao\IJornadaCajaDAO;

use Drink\Core\model\JornadaCaja;

use Cose\Crud\dao\impl\CrudDAO;

use Cose\criteria\ICriteria;

use Doctrine\ORM\QueryBuilder;

/**
 * dao para JornadaCaja
 *
 * @author Marcos
 * @since 28-11-2026
 */
class JornadaCajaDoctrineDAO extends CrudDAO implements IJornadaCajaDAO{

	protected function getClazz(){
		return get_class( new JornadaCaja() );
	}

	protected function getQueryBuilder(ICriteria $criteria){

		$queryBuilder = $this->getEntityManager()->createQueryBuilder();

		$queryBuilder->select(array('j'))
	   				->from( $this->getClazz(), "j");

		return $queryBuilder;
	}

	protected function getQueryCountBuilder(ICriteria $criteria){

		$queryBuilder = $this->getEntityManager()->createQueryBuilder();

		$queryBuilder->select('count(j.oid)')
	   				->from( $this->getClazz(), "j");

		return $queryBuilder;
	}

	protected function enhanceQueryBuild(QueryBuilder $queryBuilder, ICriteria $criteria){

		$abierta = $criteria->getAbierta();
		if( $abierta === true ){
			$queryBuilder->andWhere( "j.horaCierre IS NULL" );
		}elseif( $abierta === false ){
			$queryBuilder->andWhere( "j.horaCierre IS NOT NULL" );
		}

		$fechaDesde = $criteria->getFechaDesde();
		if( !empty($fechaDesde) ){
			$queryBuilder->andWhere( "j.fecha >= :fechaDesde" );
			$queryBuilder->setParameter( "fechaDesde", $fechaDesde->format("Y-m-d") );
		}

		$fechaHasta = $criteria->getFechaHasta();
		if( !empty($fechaHasta) ){
			$queryBuilder->andWhere( "j.fecha <= :fechaHasta" );
			$queryBuilder->setParameter( "fechaHasta", $fechaHasta->format("Y-m-d") );
		}
	}

	protected function getFieldName($name){
		return "j.$name";
	}
}
