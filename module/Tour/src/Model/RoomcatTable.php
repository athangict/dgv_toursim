<?php
namespace Tour\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\ResultSet\HydratingResultSet;
use Laminas\Db\Adapter\AdapterAwareInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class RoomcatTable extends AbstractTableGateway 
{
	protected $table = 'tm_roomcat'; //tablename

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
		$columns = '';//added new code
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
	public function getTgno($prefix_TR_code)
	{  
		$adapter = $this->adapter;			
		$sql = new Sql($adapter);		
		$select = $sql->select();
		$select->from($this->table);		
		$select->where->like('tg_no', $prefix_TR_code."%");	
			
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		return  $results;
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
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getSum($param,$column)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')')
				))
		       ->where($where);
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		$column = '';
		foreach ($results as $result):
			$column = $result['sum'];
		endforeach;
		
		return $column;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getDateWiseReport($year, $month, $tourgroupnumber,$trans)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
	 	$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date',
					'exit_date',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year));
			   
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		if($tourgroupnumber != '-1'){
			$select->having(array('f.tm_tour_group_no_id' => $tourgroupnumber));	
		}
		if($trans != '-1'){
			$select->having(array('f.tm_transaction_id' => $trans));	
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getFileManagerReport($year, $month, $file)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
	 	$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date',
					'exit_date','application_date',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->join(array('u'=>'sys_users'), 'u.id = f.author', 
						array('id','name','email',
						      'mobile'
						     ));
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		if($file != '-1'){
			$select->having(array('u.id' => $file));	
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
		/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	 public function getFlightReport($year, $month, $tourgroupnumber,$trans/* ,$eflight,$exflight */)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date',
					'exit_date','flight_status','misc_flgt_status','pax',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
				 ->join(array('a'=>'app_flight'), 'f.id = a.app_group_id', 
						array('id', 'app_group_id', 'entry_arrangement','entry_mode','exit_mode','exit_arrangement','entry_fname','exit_fname',
							'entry_sector','exit_sector',
							)) ;
				
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		if($tourgroupnumber != '-1'){
			$select->having(array('f.tm_tour_group_no_id' => $tourgroupnumber));	
		}
		if($trans != '-1'){
			$select->having(array('f.tm_transaction_id' => $trans));	
		}
		$select->having(array('f.flight_status' =>2));
		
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
	 public function getMiscFlightReport($year, $month, $tourgroupnumber,$trans/* ,$eflight,$exflight */)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date',
					'exit_date','flight_status','misc_flgt_status','pax',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
				 ->join(array('e'=>'misc_entry_flgt'), 'f.id = e.app_group_id', 
						array('id', 'app_group_id', 'entry_mode','entry_fname',
							'entry_sector',
							))
				->join(array('x'=>'misc_exit_flgt'), 'f.id = x.app_group_id', 
						array('id', 'app_group_id', 'exit_mode','exit_fname',
							'exit_sector',
							)); 
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		if($tourgroupnumber != '-1'){
			$select->having(array('f.tm_tour_group_no_id' => $tourgroupnumber));	
		}
		if($trans != '-1'){
			$select->having(array('f.tm_transaction_id' => $trans));	
		}
		$select->having(array('f.misc_flgt_status' =>2));
		
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getGreaterThenStartDate($param)
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
				->where->greaterThan('entry_date', date('Y-m-d'));
		$select->where($param);
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getBetweenTwoDate($param)
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
				->where->lessThanOrEqualTo('entry_date', date('Y-m-d'))
				->where->greaterThanOrEqualTo('exit_date', date('Y-m-d'));
		$select->where($param);
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getLessThanDate($param)
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
				->where->notEqualTo('exit_date', '0000-00-00')
				->where->lessThan('exit_date', date('Y-m-d'));
		$select->where($param);
		
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	/**
	 * Return All id not in this condition
	 * @return Array
	 */
	public function getNotIn()
	{  
		$id = 'id NOT IN (1,2,3,4,5,6,7,8,9,10,11,12,13,14,15,16,17,18,19,20)';
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
			   ->where($id);
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString; exit;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	
}
