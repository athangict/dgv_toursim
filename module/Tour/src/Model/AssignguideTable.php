<?php
namespace Tour\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\ResultSet\HydratingResultSet;
use Laminas\Db\Adapter\AdapterAwareInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class AssignguideTable extends AbstractTableGateway 
{
	protected $table = 'app_assign_guide'; //tablename

	public function __construct(Adapter $adapter)
    {
        $this->adapter = $adapter;
    }	

	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getAll()
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table);
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	
	/**
	 * Return records of given condition array | given id
	 * @param Int | Array $param
	 * @return Array
	 */
	public function get($param)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
			   ->where($where);
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	
	/**
	 * Return column value of given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getColumn($param, $column)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$fetch = array($column);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns($fetch);
		$select->where($where);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
		   $columns =  $result[$column];
		endforeach;
		 
		return $columns;
	}
	
	/**
	 * Save record
	 * @param String $array
	 * @return Int
	 */
	public function save($data)
	{
	    if ( !is_array($data) ) $data = $data->toArray();
	    $id = isset($data['id']) ? (int)$data['id'] : 0;
	    
	    if ( $id > 0 )
	    {
	    	$result = ($this->update($data, array('id'=>$id)))?$id:0;
	    } else {
	        $this->insert($data);
	    	$result = $this->getLastInsertValue(); 
	    }	    	    
	    return $result;	     
	}

	/**
     *  Delete a record
     *  @param int $id
     *  @return true | false
     */
	public function remove($id)
	{
		return $this->delete(array('id' => $id));
	}

   /**
	 * Return max value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getMax($column, $where=NULL)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'max' => new Expression('MAX('.$column.')')
		));
		
		if($where!=NULL){
			$select->where($where);
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
		  $column =  $result['max'];
		endforeach;	
		return $column;
	}
	
	/**
	 * Return Min value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getMin($column, $where = NULL)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'min' => new Expression('MIN('.$column.')')
		));
		if($where!=NULL){
			$select->where($where);
		}
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		foreach ($results as $result):
			$column =  $result['min'];
		endforeach;
	
		return $column;
	}
	
	
	
	/**
	 * Return records of given condition array
	 * @param Int $column
	 * @param Int $param
	 * @return Array
	 */
	public function getMaxRow($column,$param)
	{
		$where = ( is_array($param) )? $param: array('q.id' => $param);
		$adapter = $this->adapter;
		
		$sub0 = new Select($this->table);
		$sub0->columns(array(
				$column => new Expression('MAX('.$column.')')
		));
		//$sub0 = $sub0->toArray();
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->where($where)
				->where($column);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	
	/**
	 * Return records of given condition array
	 * @param Int $column
	 * @param Int $param
	 * @return Array
	 */
	public function getMinRow($column,$param)
	{
		$where = ( is_array($param) )? $param: array('q.id' => $param);
		$adapter = $this->adapter;
	
		$sub0 = new Select($this->table);
		$sub0->columns(array(
				$column => new Expression('MIN('.$column.')')
		));
		//$sub0 = $sub0->toArray();
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
		->where($where)
		->where($column);
	
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	* check particular row is present in the table 
	* with given column and its value
	* MODIFIED FOR FROM VALIDATION (REMOTE VALIDATOR) 
	**/
	public function checkAvailability($column, $value)
		{
		$column = $column; $value = $value;
		$resultSet = $this->select(function(Select $select) use ($column, $value){
		$select->where(array($column => $value));
		});

		$resultSet = $resultSet->toArray();
		return (sizeof($resultSet)>0)?FALSE:TRUE;
		}
			/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getGuideReportaa($year, $month, $guide, $trans)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
	 	$con = array('id','app_group_id','app_guide_id','from_date','to_date','status','no_of_days','author',
					'year' => new Expression('YEAR(f.from_date)'),
					'month' => new Expression('MONTH(f.from_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->join(array('g'=>'app_group'), 'g.id = f.app_group_id', 
						array('id', 'group_name', 'tg_no', 'guide_status','tm_transaction_id','pax','group_status'
						     ))
			   ->join(array('c'=>'app_guide'), 'c.id = f.app_guide_id', 
						array('id', 'fname', 'mname', 'lname','gender', 'license',
								 'contact', 'tm_guide_type_id'
						     ));
		
							
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		
		$select->having(array('g.guide_status' =>1));	
		if($guide != '-1'){
			$select->having(array('f.app_guide_id' => $guide));	
		}
		if($trans != '-1'){
			$select->having(array('g.tm_transaction_id' => $trans));	
		}
		
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
		/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 * Miscelleneous
	 */
	public function getGuideReport($year, $month, $guide, $trans,$gname)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
	 	$con = array('id','app_group_id','app_guide_id','from_date','to_date','status','no_of_days','author',
					'year' => new Expression('YEAR(f.from_date)'),
					'month' => new Expression('MONTH(f.from_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->join(array('g'=>'app_group'), 'g.id = f.app_group_id', 
						array('id', 'group_name', 'tg_no', 'guide_status','tm_transaction_id','pax','group_status',
						     ))
			   ->join(array('c'=>'app_guide'), 'c.id = f.app_guide_id', 
						array('id', 'fname', 'mname', 'lname','gender', 'license',
								 'contact',  'tm_guide_type_id'
						     ));
		
							
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		
		$select->having(array('g.guide_status' =>1,'g.group_status'=>0));	
		if($guide != '-1'){
			$select->having(array('f.app_guide_id' => $guide));	
		}
		if($trans != '-1'){
			$select->having(array('g.tm_transaction_id' => $trans));	
		}
		if($gname != '-1'){
			$select->having(array('g.id' => $gname));	
		}
		
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return Min value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getDistinctGID($column)
	{
		$adapter = $this->adapter;
		
		$sub0 = new Select();
		$sub0->from(array('ba'=>'app_group'));
		$sub0->columns(['id' => 'id']);
		$sub0->where(['ba.guide_status' => 1]);
		
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
		$select->columns(array(
				'groupIDs' => new Expression('DISTINCT('.$column.')')
		));
		$select->where->in('app_group_id', $sub0);
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	
		return $results;
	}
	/**
	* check particular row is present in the table 
	* with given column and its value
	* 
	*/
	public function isPresent($column, $value)
	{
		$column = $column; $value = $value;
		$resultSet = $this->select(function(Select $select) use ($column, $value){
			$select->where(array($column => $value));
		});
		
		$resultSet = $resultSet->toArray();
		
		return (sizeof($resultSet)>0)? TRUE:FALSE;
	} 
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getDateWise($column, $year, $month)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array(
					'id','app_group_id','app_guide_id','remarks','author',
					'year' => new Expression('YEAR('.$column.')'),
					'month' => new Expression('MONTH('.$column.')'),
			   );
		$select->from(array('a'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->order(array('id DESC'));
		//$select->where($where);
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString; exit;
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return sum
	 * @param Int $column
	 * @param Int $param
	 * @return Array
	 */
	public function getSum($column,$param)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
			->columns(array(
				'column' => new Expression('SUM('.$column.')')
		))
		->where($param);
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		$columns='';
		foreach ($results as $result):
		   $columns =  $result['column'];
		endforeach;
		return $columns;
	}
}
