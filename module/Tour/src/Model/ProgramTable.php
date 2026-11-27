<?php
namespace Tour\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\ResultSet\HydratingResultSet;
use Laminas\Db\Adapter\AdapterAwareInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class ProgramTable extends AbstractTableGateway 
{
	protected $table = 'app_program'; //tablename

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
	 * Return id's|columns'value  which is not present in given array
	 * @param Array $param
	 * @param String column
	 * @return Array
	 */
	public function getNotIn($param, $column='id', $where=NULL)
	{
		$param = ( is_array($param) )? $param: array($param);
		$where = (is_array($column)) ? $column: $where;
		$column = (is_array($column)) ? 'id' : $column;
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = new Select();
		$select->from($this->table)
		->columns(array('id'))
		->where->notIn($column, $param);
		if ($where != Null)
		{
			$select->where($where);
		}
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		return $results;
	}
	/**
	 * Return Group Booking status
	 * @return Array
	 */
	public function getConfirm($param)
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
				->where->notEqualTo('booking_status', '8')
				->where->notEqualTo('booking_status', '12');
		$select->where($param);
		
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		//echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}

	/**
	 * Return Group Booking status
	 * @return Array
	 */
	public function getConfirmTrek($param)
	{  
	    $adapter = $this->adapter;
	    $sql = new Sql($adapter);
	    $select = $sql->select();
	    $select->from($this->table)
				->where->notEqualTo('trek_status', '8')
				->where->notEqualTo('trek_status', '12');
		$select->where($param);
		
	    
	    $selectString = $sql->getSqlStringForSqlObject($select);
		echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getHotelReport($year, $month, $dzo, $trans,$hotel,$gname)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
				/* ->where->notEqualTo('exit_date', '0000-00-00')
				->where->lessThan('exit_date', date('Y-m-d')); */
	 	$con = array('id','app_group_id','date','dzongkhag_id','sp_hotel_id','no_of_room','booking_status','author',
					'year' => new Expression('YEAR(f.date)'),
					'month' => new Expression('MONTH(f.date)')); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->join(array('a'=>'app_group'), 'a.id = f.app_group_id', 
						array('id', 'group_name', 'tg_no', 'hotel_status','tm_transaction_id','group_status',
						     ))
			   ->join(array('b'=>'app_group_hotel'), 'f.sp_hotel_id = b.id', 
						array('id','hotel_category','dzongkhag_id', 
						     ));	
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
	
		if($dzo != '-1'){
			$select->having(array('f.dzongkhag_id' => $dzo));	
		}
	    if($trans != '-1'){
			$select->having(array('a.tm_transaction_id' => $trans));	
		}
		if($hotel != '-1'){
			$select->having(array('f.sp_hotel_id' => $hotel));	
		}
		if($gname != '-1'){
			$select->having(array('a.id' => $gname));	
		}
		//$select->having(array('a.group_status' =>0));
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	public function getTrekReport($year, $month, $dzo,$trans,$campmangr,$camp,$gname)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table);
				/* ->where->notEqualTo('date', '0000-00-00')
				->where->lessThan('date', date('Y-m-d')); */
	 	$con = array('id','app_group_id','date','no_of_horses','dzongkhag_id','camp_manager','room_arrangement','author','tm_camp_id','contact_no',
					'year' => new Expression('YEAR(f.date)'),
					'month' => new Expression('MONTH(f.date)')); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
			   ->join(array('a'=>'app_group'), 'a.id = f.app_group_id', 
						array('id', 'group_name', 'tg_no', 'trek_status','tm_transaction_id','group_status',
						     ))
			   ->join(array('b'=>'tm_camp_manager'), 'f.camp_manager = b.id', 
						array('id', 'camp_manager','contact_no',
						     ))
			   ->join(array('c'=>'tm_campsite'), 'f.tm_camp_id = c.id', 
						array('id', 'name','dzongkhag_id',
						     ));								 
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
	
		if($dzo != '-1'){
			$select->having(array('f.dzongkhag_id' => $dzo));	
		}
	    if($trans != '-1'){
			$select->having(array('a.tm_transaction_id' => $trans));	
		}
		if($camp != '-1'){
			$select->having(array('f.tm_camp_id' => $camp));	
		}
		if($campmangr != '-1'){
			$select->having(array('f.camp_manager' => $campmangr));	
		}
		if($gname != '-1'){
			$select->having(array('a.id' => $gname));	
		}
		//$select->having(array('a.group_status' =>0));
		
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/*To Alert*/
	/* public function getCanceldate($param)
	{
		$where = ( is_array($param) )? $param: array('t.id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from(array('t' => $this->table))
		      ->join(array('a'=>'app_group'), 'a.id = t.app_group_id', 
						array('id', 'group_name', 'tg_no', 'hotel_status','tm_transaction_id',
						     ))
		       ->where($where);
		
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results; 
	}*/
	/**
	 * Return All records of table
	 * @return Array
	 */
	public function getprogram()
	{  
	    $adapter = $this->adapter;
		$sql = new Sql($adapter);
	    $select = $sql->select();
		$select->from($this->table)
				->columns(['package_id' => new Expression('distinct(package_id)')]);  
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getCountActivity($data,$param)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from(array('p'=>$this->table))
		->join(array('a'=>'app_group'), 'a.id = p.app_group_id', array( 'application_date'))
				->columns(array(
				'count' => new Expression('COUNT(DISTINCT(p.app_group_id))'),
				'year' => new Expression('YEAR(application_date)')
				))->having(array('year' => $data))
					->where($where);
		$selectString = $sql->getSqlStringForSqlObject($select);
    //echo($selectString);exit;
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['count']) ? $results[0]['count'] : 0;
		
		return $sum;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getCountActivityQuaterly($data,$where = NULL)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		if($data==1){
			$start_date=date('Y').'-01-01';
			$end_date=date('Y').'-03-31';
		}
		else if($data==2){
			$start_date=date('Y').'-04-01';
			$end_date=date('Y').'-06-30';
		}
		else if($data==3){
			$start_date=date('Y').'-07-01';
			$end_date=date('Y').'-09-30';
		}
		else{
			$start_date=date('Y').'-10-01';
			$end_date=date('Y').'-12-31';
		}
		$select->from(array('p'=>$this->table))
		->join(array('a'=>'app_group'), 'a.id = p.app_group_id', array( 'application_date'))
				->columns(array(
				'count' => new Expression('COUNT(DISTINCT(p.app_group_id))')
				))->where->between('application_date', $start_date, $end_date);
				if($where!=NULL){
					$select->where($where);
				}
		$selectString = $sql->getSqlStringForSqlObject($select);
    
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['count']) ? $results[0]['count'] : 0;
		
		return $sum;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getCountActivityMonthly($year,$month,$where = NULL)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from(array('p'=>$this->table))
		->join(array('a'=>'app_group'), 'a.id = p.app_group_id', array( 'application_date'))
				->columns(array(
				'count' => new Expression('COUNT(DISTINCT(p.app_group_id))'),
				'year' => new Expression('YEAR(application_date)'),
				'month' => new Expression('MONTH(application_date)')
				))->having(array('year' => $year,'month'=>$month));
				if($where!=NULL){
					$select->where($where);
				}
		$selectString = $sql->getSqlStringForSqlObject($select);
    
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['count']) ? $results[0]['count'] : 0;
		
		return $sum;
	}
}
