<?php
namespace Tour\Model;

use Laminas\Db\Adapter\Adapter;
use Laminas\Db\TableGateway\AbstractTableGateway;
use Laminas\Db\ResultSet\HydratingResultSet;
use Laminas\Db\Adapter\AdapterAwareInterface;
use Laminas\Db\Sql\Select;
use Laminas\Db\Sql\Sql;
use Laminas\Db\Sql\Expression;

class GroupTable extends AbstractTableGateway 
{
	protected $table = 'app_group'; //tablename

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
		//echo $selectString;
	    $results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
	    return $results;
	}
	
	/**
	 * Return records of given condition array | given id
	 * @param Int $id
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
		$columns='';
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
	 * Return max value of the column
	 * @param Array $where
	 * @param String $column
	 * @return String | Int
	 */
	public function getMax($column, $where = NULL)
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
	 	$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date','group_status',
					'exit_date','pax','no_of_nights','agent','author',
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
		$select->where(array('f.group_status' =>0));
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	public function getDateWise($year, $month)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
	 	$con = array('id','group_name','application_date','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date','group_status',
					'exit_date','pax','no_of_nights','agent','status',' visa_status','flight_status','hotel_status','transport_status','guide_status','author',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year));
			   
		if($month != '-1'){
			$select->having(array('month' => $month));	
		}
		$select->having(array('f.group_status' =>0));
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
	 	$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date','group_status',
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
		$select->having(array('f.group_status' =>0));
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	 public function getFlightReport($year, $month, $tourgroupnumber,$trans,$gname)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_transaction_id','tm_tourist_type_id','entry_date',
					'exit_date','flight_status','misc_flgt_status','pax','group_status',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
				 ->join(array('a'=>'app_indiv_flight'), 'f.id = a.app_group_id', 
						array('id', 'app_group_id','individual_id','entry_arrangement','entry_mode','exit_mode','exit_arrangement','entry_fname','exit_fname',
							'entry_sector','exit_sector','efare_type','exfare_type','entry_fare_cost','exit_fare_cost','exit_res','entry_res','ttl','entry_class',
							'exit_class',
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
		if($gname != '-1'){
			$select->having(array('f.id' => $gname));	
		}
		if($gname != '-1'){
			$select->having(array('f.id' => $gname));	
		}
		$select->having(array('f.group_status' =>0));
	    $selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/**
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	 public function getDomesFlightReport($year, $month, $tourgroupnumber,$trans/* ,$eflight,$exflight */)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_tourist_type_id',
					'flight_status','pax','group_status',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)') ); 
		$select->from(array('f'=>$this->table))
			   ->columns($con)->having(array('year' => $year))
				 ->join(array('a'=>'app_indiv_domesflight'), 'f.id = a.app_group_id', 
						array('id', 'app_group_id','individual_id','entry_arrangement','entry_mode','exit_mode','exit_arrangement','entry_fname','exit_fname',
							'entry_sector','exit_sector','efare_type','exfare_type','entry_fare_cost','exit_fare_cost','exit_res','entry_res','ttl','entry_class',
							'exit_class','entry_date','exit_date',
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
		$select->having(array('f.group_status' =>0));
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
	 * Return records of given year and month
	 * @param Int $id
	 * @return Array
	 */
	 public function getSubgroupDetails($param)
	{
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$con = array('id','group_name','tm_tour_group_no_id','tm_transaction_id','tg_no','tm_tourist_type_id',
					'flight_status','pax','entry_date','parent',
					'year' => new Expression('YEAR(f.entry_date)'),
					'month' => new Expression('MONTH(f.entry_date)')); 
		$select->from(array('f'=>$this->table))
			 //  ->columns($con)->having(array('year' => $year))
				
				
				->join(array('b'=>'app_indiv_flight'), 'f.id = b.app_group_id', 
						array('id', 'app_group_id','individual_id','entry_arrangement','entry_mode','exit_mode','exit_arrangement','entry_fname','exit_fname',
							'entry_sector','exit_sector','efare_type','exfare_type','entry_fare_cost','exit_fare_cost','exit_res','entry_res','ttl','entry_class',
							'exit_class',
							)) ;
				
		$selectString = $sql->getSqlStringForSqlObject($select);
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	/*To Alert*/
	public function getCanceldate($param)
	{
		$where = (is_array($param) )? $param: array('t.id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from(array('t' => $this->table))
		      ->join(array('a'=>'app_program'), 'a.app_group_id = t.id', 
						array('id', 'app_group_id','cancel_date',
						     ));
		    //  ->where($where);
		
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
	public function getSumofPax($data,$column,$where = NULL)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')'),
				'year' => new Expression('YEAR(application_date)')
				))->having(array('year' => $data));
				if($where!=NULL){
					$select->where($where);
				}
				
		$select->where(array('group_status'=>0));

		$selectString = $sql->getSqlStringForSqlObject($select);
    
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['sum']) ? $results[0]['sum'] : 0;
		
		return $sum;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getSumofPax1($data,$column,$param)
	{
		$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')'),
				'year' => new Expression('YEAR(application_date)')
				))->having(array('year' => $data))
					->where($where);
		$select->where(array('group_status'=>0));

		$selectString = $sql->getSqlStringForSqlObject($select);
    
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['sum']) ? $results[0]['sum'] : 0;
		
		return $sum;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getSumofPaxQuaterly($data,$column,$where = NULL)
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
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')')
				))->where->between('entry_date', $start_date, $end_date);
				if($where!=NULL){
					$select->where($where);
				}
		$select->where(array('group_status'=>0));

		$selectString = $sql->getSqlStringForSqlObject($select);
    
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		
		// Extract the sum result, if exists
		$sum = isset($results[0]['sum']) ? $results[0]['sum'] : 0;
		
		return $sum;
	}
	/**
	 * Return sum of given column and condition array | given id
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getSumofPaxMonthly($year,$month,$column)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')'),
				'year' => new Expression('YEAR(entry_date)'),
				'month' => new Expression('MONTH(entry_date)')
				))
				->group(array(new Expression('YEAR(entry_date)'),
            new Expression('MONTH(entry_date)')))
				->having(array('year' => $year,'month'=>$month));
				$select->where(array('group_status'=>0));
				
		$selectString = $sql->getSqlStringForSqlObject($select);
		
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		foreach($results as $row);
		
		// Extract the sum result, if exists
		$sum = isset($row['sum']) ? $row['sum'] : 0;
		//echo '<pre>';print_r($sum);exit;
		return $sum;
	}
	/**
	 * Return group 
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getArrivalGroup($date)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
			->where->greaterThan('entry_date',$date);
		$select->order('entry_date ASC');
		$selectString = $sql->getSqlStringForSqlObject($select);
		
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
	
	public function getSumofPaxArrival($date,$column)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')'),
				))
				->where->greaterThan('entry_date',$date);;
				$select->where(array('group_status'=>0));
				
		$selectString = $sql->getSqlStringForSqlObject($select);
		
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		foreach($results as $row);
		
		// Extract the sum result, if exists
		$sum = isset($row['sum']) ? $row['sum'] : 0;
		//echo '<pre>';print_r($sum);exit;
		return $sum;
	}
	public function getSumofPaxArrived($date,$column)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from($this->table)
				->columns(array(
				'sum' => new Expression('SUM('.$column.')'),
				))
				->where->lessThan('entry_date',$date);;
				$select->where(array('group_status'=>0));
				
		$selectString = $sql->getSqlStringForSqlObject($select);
		
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		foreach($results as $row);
		
		// Extract the sum result, if exists
		$sum = isset($row['sum']) ? $row['sum'] : 0;
		//echo '<pre>';print_r($sum);exit;
		return $sum;
	}
	/**
	 * Return group  
	 * @param Int $id
	 * @param String $column
	 * @return String | Int
	 */
	public function getGroupReport($data)
	{
		//$where = ( is_array($param) )? $param: array('id' => $param);
		$adapter = $this->adapter;
		$sql = new Sql($adapter);
		$select = $sql->select();
		$select->from(array('g'=>$this->table))
			->join(array('c'=>'costing_details'),'g.id=c.group_id')
			->where->between('entry_date', $data['start_date'], $data['end_date']);
		if($data['tourgroup']!='-1'){
			$select->where(array('tm_tour_group_no_id'=>$data['tourgroup']));
		}
		$selectString = $sql->getSqlStringForSqlObject($select);
		
		// Execute the query
		$results = $adapter->query($selectString, $adapter::QUERY_MODE_EXECUTE)->toArray();
		return $results;
	}
}
