<?php
/**
 * Bhutanese Programmer @2019
 */
namespace Tour\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Tour\Model As Tour;
use Acl\Model As Acl;
use Cost\Model As Cost; 
use Administration\Model As Administration;
class TransportController extends AbstractActionController
{   
	private $_container;
	protected $_table; 		// database table 
    protected $_user; 		// user detail
    protected $_login_id; 	// logined user id
    protected $_login_role; // logined user role
    protected $_author; 	// logined user id
    protected $_created; 	// current date to be used as created dated
    protected $_modified; 	// current date to be used as modified date
    protected $_config; 	// configuration details
    protected $_dir; 		// default file directory
    protected $_id; 		// route parameter id, usally used by crude
    protected $_auth; 		// checking authentication
    protected $_safedataObj; //safedata controller plugin
    protected $_connection; //Transaction connection
    
	public function __construct(ContainerInterface $container)
    {
        $this->_container = $container;
    }
   /**
	 * Laminas Default TableGateway
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefaultTable($table)
	{
		$this->_table = new TableGateway($table, $this->_container->get('Laminas\Db\Adapter\Adapter'));
		return $this->_table;
	}
	/**
	 * User defined Model
	 * Table name as the parameter
	 * returns obj
	 */
	public function getDefinedTable($table)
    {
        $definedTable = $this->_container->get($table);
        return $definedTable;
    }
    /**
     * initial set up
     * general variables are defined here
     */
	public function init()
	{
		$this->_auth = new AuthenticationService;
		if(!$this->_auth->hasIdentity()):
			$this->flashMessenger()->addMessage('error^ You dont have right to access this page!');
			$this->redirect()->toRoute('auth', array('action' => 'login'));
		endif;
		
		$this->_config = $this->_container->get('Config');
		
		$this->_user = $this->identity();		
		$this->_login_id = $this->_user->id;  
		$this->_login_role = $this->_user->role;  
		$this->_author = $this->_user->id;  
		
		$this->_id = $this->params()->fromRoute('id');
		
	    $this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		//$this->_dir =realpath($fileManagerDir);

		//$this->_safedataObj =  $this->SafeDataPlugin();
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

	}
/**
 *  Display transport details Action
 */
    public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title' => 'Dashboard',
				'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
		));
    }
	/**
 *  Display transport details Action
 */
public function vehicletypeAction()
{	
	$this->init();
	return new ViewModel(array(
			'title' => 'Vehicle Type',
			'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
			'vehicletype' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
	));
}
public function addvehicletypeAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'vec_type'	  =>$form['vec_type'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\VehicleTypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicletype'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add vehicletype");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicletype'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'vehicletype' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit guide type  Action
    */
	public function editvehicletypeAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'vec_type'	  =>$form['vec_type'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\VehicleTypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicletype'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit guide type");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicletype'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'vehicletype' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
  } 

//   owner
public function ownerAction()
{	
	$this->init();
	return new ViewModel(array(
			'title' => 'Vehicle Owner',
			// 'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
			'vect' => $this->getDefinedTable(Tour\VehicleTable::class)->getAll(),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
	));
}
public function addownerAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(

				'name'	  =>$form['name'],
				'phone'	  =>$form['phone'],
				'address'	  =>$form['address'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\VehicleTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'owner'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add owner");
				return $this->redirect()->toRoute('trans', array('action'=>'owner'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'owner' => $this->getDefinedTable(Tour\VehicleTable::class)->get($this->_id),
			'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit guide type  Action
    */
	public function editownerAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		  =>$form['id'],
			    'name'	  =>$form['name'],
				'phone'	  =>$form['phone'],
				'address'	  =>$form['address'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\VehicleTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('trans', array('action'=>'owner'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit guide type");
				return $this->redirect()->toRoute('trans', array('action'=>'owner'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'owner' => $this->getDefinedTable(Tour\VehicleTable::class)->get($this->_id),
			'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
  } 
	/**
     *  Transport ongoing visa  Action
     */
	//public function transportAction()
   // {	
	//	$this->init();
		
	//	$transport=$this->getDefinedTable(Tour\GroupTable::class)->get(array('transport_status'=>1,'tm_transaction_id'=>[1,2]));
		//return new ViewModel(array(
		//	'title' 		=> 'Transport',
		//	'transport'  	=> $transport,
		//	'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			
			
		//));
   // }
   	public function transportAction()
    {	
		$this->init();
		$year = date('Y');
		$month = '-1'; // Default to all months

		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year = $form['year'] ?: $year;
			$month = $form['month'] ?: '-1';
			
		}
		$data = [
			'year' => $year,
			'month' => $month,
			
		];
		 // echo '<pre>'; print_r($data); exit;
		$transport = $this->getDefinedTable(Tour\GroupTable::class)->getDateWise($year, $month);
		$international_transport=$this->getDefinedTable(Tour\GroupTable::class)->get(array('tm_transaction_id'=>[1,2]));
		return new ViewModel(array(
			'title' 		=> 'Transport',
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'transport' =>$international_transport,
			'data' => $data,
			'transport' =>$transport
		));
    }

	/**
     *  Display Driver  Action
     */
	public function driverAction()
    {	
		$this->init();	
        return new ViewModel(array(
			'title'         => 'Activities Detail',
			'driver' => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'qua_obj'    	    => $this->getDefinedTable(Tour\QualificationTable::class),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
		));
    }
	/**
     *  Add transaction Action
     */
	public function adddriverAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'fname'		   =>$form['fname'],
				'mname' 	   =>$form['mname'],
				'lname' 	   =>$form['lname'],
				'gender' 	   =>$form['gender'],
				'contact' 	   =>$form['contact'],
				'email'	  		=>$form['email'],
				'license'   	=>$form['license'],
				'author' 	   => $this->_author,
			    'created'	   => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\DriverTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'driver'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the driver details");
				return $this->redirect()->toRoute('trans', array('action'=>'driver'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'driver' => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'qua' => $this->getDefinedTable(Tour\QualificationTable::class)->getAll(),
	        'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit transaction  Action
    */

	public function editdriverAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   	   =>$form['id'],
				'fname'		   =>$form['fname'],
				'mname' 	   =>$form['mname'],
				'lname' 	   =>$form['lname'],
				'gender' 	   =>$form['gender'],
				'contact' 	   =>$form['contact'],
				'email'	  		=>$form['email'],
				'license'   	=>$form['license'],
				'author' 	   => $this->_author,
			    'created'	   => $this->_created,
			);
			$result = $this->getDefinedTable(Tour\DriverTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('trans', array('action'=>'driver'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit transaction");
				return $this->redirect()->toRoute('trans', array('action'=>'driver'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'driver' => $this->getDefinedTable(Tour\DriverTable::class)->get($this->_id),
			'qua' => $this->getDefinedTable(Tour\QualificationTable::class)->getAll(),
			'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 

	// Vehicle
	public function vehicledetailsAction(){
		$this->init();	
        return new ViewModel(array(
			'title'         => 'Vehicle Detail',
			'vehicledtl' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
			'ownerObj' => $this->getDefinedTable(Tour\VehicleTable::class),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
		));
	}
	
	public function addvehicledetailsAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'name'	  =>$form['name'],
				'hiring_agency'	  =>$form['hiring_agency'],
				'tm_vec_type_id'	  =>$form['type_id'],
				'rate'	  =>$form['rate'],
		
				'capacity'	  =>$form['capacity'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
				 'modified'	  	  => $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\VehicleDetailTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicledetails'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the vehicledetails ");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicledetails'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'vdetail' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
	        'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
			'owner' => $this->getDefinedTable(Tour\VehicleTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit transaction  Action
    */
	public function editvehicledetailsAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   	   =>$form['id'],
				'name'	  =>$form['name'],
				'hiring_agency'	  =>$form['hiring_agency'],
				'tm_vec_type_id'	  =>$form['type_id'],
				
				'rate'	  =>$form['rate'],
				'capacity'	  =>$form['capacity'],
				'author' 	  	  => $this->_author,
				 'modified'	  	  => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\VehicleDetailTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicledetails'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit transaction");
				return $this->redirect()->toRoute('trans', array('action'=>'vehicledetails'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'vdetail' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->get($this->_id),
	        'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
			'owner' => $this->getDefinedTable(Tour\VehicleTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 
	/**
     *  Group Transportation  Action
     

    *  Regular Group Transportation  Action
 */
	public function grouptransportAction()
{	
	$this->init();
	//echo '<pre>'; print_r($form); exit;
	$params = explode("-", $this->_id);
	if(sizeof($params) == 2 ){
		
		$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
		if($flag == "0") {
			$notify = array('id' => $params['1'], 'flag'=>'1');
			   $this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
		}
	}
	$id = $params['0'];
	
	// $getFlightDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
	// foreach($getFlightDetail as $getFlightDetails);
	
	return new ViewModel(array(
		'title'				=>'Group Transport',
		'id'         		=> $this->_id,
		'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
		'trans_detail'	    => $this->getDefinedTable(Tour\TransportTable::class)->get(array('app_group_id'=>$this->_id)),
		'trans_obj' 		=> $this->getDefinedTable(Tour\TransactionTable::class),
		'transport_obj' 		=> $this->getDefinedTable(Tour\TransportTable::class),
		'dri_obj' 	     	=> $this->getDefinedTable(Tour\DriverTable::class),
		'flight' 			=> $this->getDefinedTable(Tour\FlightTable::class)->getAll(),
		'user_id'			=> $this->_login_id,
		'notifyObj'			=> $this->getDefinedTable(Acl\NotifyTable::class),
		'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
		'attachmentObj'		=> $this->getDefinedTable(Acl\AttachmentTable::class),
		'transportStatusObj'=> $this->getDefinedTable(Acl\StatusTable::class),
		'driver'          	=> $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
		'groupObj'	       	=> $this->getDefinedTable(Tour\GroupTable::class),
		'vechnoObj' => $this->getDefinedTable(Tour\VehicleDetailTable::class),
		'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
		'vecObj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
		'vecn' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
		'vecn_obj' => $this->getDefinedTable(Tour\VehicleDetailTable::class),
		'contact' => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
		'driverObj'=> $this->getDefinedTable(Tour\DriverTable::class),
		'rateObj'=> $this->getDefinedTable(Tour\VehicleDetailTable::class)
	));
}	
/**
     *  Add  group transport Action
     */
	public function addgrouptransportAction()
	{	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			// $vec = (!empty($form['vec_type']) && is_array($form['vec_type'])) ? $form['vec_type'] : array('0');
			// $vec_type = implode(',', $vec);
			
					$data2 = array(
						'app_group_id'	      => $this->_id,
						'fdate'	              => $form['fdate'],
						'tdate'               => $form['tdate'],
						'driver'  	          => $form['driver'],
						'dri_type'  	      => $form['dri_type'],
						'contact'  	          => $form['contact'],
						'km'  	      => $form['km'],
						'rate'  	          => $form['rate'],
						'vec_type'  	          => $form['vec_type'],
						'vehicle' 	      => $form['vehicle'],
						'rate_client'   	      => $form['rate_client'],
						'transport_cancel'    => 0,
						'author' 		      => $this->_author,
						'status'              =>1,
						'created'		      => $this->_created,
						'modified'	          => $this->_modified,
					);
				//$data2 = $this->_safedataObj->rteSafe($data2);
				$result = $this->getDefinedTable(Tour\TransportTable::class)->save($data2);
			if($result > 0): 
				//$this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				//$this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
			endif;
			
			return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$this->_id));
		}
		$ViewModel = new ViewModel(array(
			'group_id'	       =>$this->_id,
			'transport_data'   => $this->getDefinedTable(Tour\TransportTable::class)->get($this->_id),
			'driver'          => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'transportStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
			'vecn' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(false);
	    return $ViewModel;
    }

/**
     * Delete Action
     */
	public function delgrouptransportAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
				
			);
			//print_r($data); exit;
			$get_group=$this->getDefinedTable(Tour\TransportTable::class)->getColumn($form['group_id'], 'app_group_id' );
			$id=$this->getDefinedTable(Tour\TransportTable::class)->getColumn($form['group_id'], 'id' );
		
			//$get_indiv_id=$this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($form['group_id'], 'individual_id');
			$paxs_data =array(
				'id' =>$get_group,
				
			);
			$indiv_id = array( 
				'app_group_id' =>$get_group,
			);
		    //echo'<pre>';print_r($indiv_id); exit;
			$result = $this->getDefinedTable(Tour\TransportTable::class)->delete($data);
			
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Succes sfully Deleted");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport', 'id'=>$get_group));
			else: 
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$get_group));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'group_id'   => $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     * Get Reg No Action
     */
	public function getregistrationAction()
	{
		$form = $this->getRequest()->getPost();
		$vehicleID = $form['id'];
		
		$result = $this->getDefinedTable(Tour\DriverTable::class)->getColumn($vehicleID, 'vechicle_no');
		echo json_encode([
			'registration' => $result,
		]);
		exit;
	}
	/**
     *  Edit  Miscelleneous ongoing group hotel Action
     */
		public function editgrouptransportAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$vec = (!empty($form['vec_type']) && is_array($form['vec_type'])) ? $form['vec_type'] : array('0');
			$vec_type = implode(',', $vec);
			$data = array(
				'id'				  =>$form['id'],
				'app_group_id'	      =>$form['group_id'],
				'fdate'	              => $form['fdate'],
				'tdate'               => $form['tdate'],
				'driver'  	          => $form['driver'],
				'dri_type'  	      => $form['dri_type'],
				'contact'  	          => $form['contact'],
				'vec_type'  	          => $vec_type,
				'vehicle' 	      => $form['vehicle'],
				//'status'   	          => $c_status[$i],
				'author' 		      =>$this->_author,
			    'created'		      =>$this->_created,
			    'modified'	          =>$this->_modified,
			    
			);
			//echo '<pre>'; print_r($data); exit;
			$result = $this->getDefinedTable(Tour\TransportTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit hotel details");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'transport_data'	  	 =>$this->getDefinedTable(Tour\TransportTable::class)->get($this->_id),
			'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
			'driver'          => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'vecn' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
			'vehiclee'=> $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(false);
	    return $ViewModel;
    }
	/**
     *  Notify the File Manager about Regular by hotel Action
     */
	public function transnotifyfileAction()
	{	
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$data = array(
				'id' =>$form['group_id'],
				'transport_status'=>2,
				'transport_done'=>1,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Transport Arrangement Done for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	   =>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]);
			foreach($fManager as $fManagers){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $fManagers['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'], 'attach_folder');
				$fileName_real = substr($file['name'], 0, strpos($file['name'], "."));
				$ext = substr(strrchr($file['name'], "."), 1);
				
				if(in_array($ext, $this->_fileExts)){
					if($file['size'] > $this->_maxSize ){
						$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts file size of ".$this->_maxSize."MB or less.");
					}else{
						$a= rand(0,10);
						$b=chr(rand(97,122));
						$c=chr(rand(97,122));
						$d= rand(0,11000);
						$e=chr(rand(97,122));
						$f= rand(0,10);
						$date = date('ym',strtotime(date('Y-m-d')));
						$file_name =  $date.$a.$b.$c.$d.$e.$f.'.' . $ext; //file path of the main picture
						
						if(!is_dir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName)) {						
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777);
						}
						
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name .DIRECTORY_SEPARATOR. $sub_FolderName .DIRECTORY_SEPARATOR. $file_name;
						$resultw = rename($file['tmp_name'],  $upload_path);
						//echo'<pre>';print_r($result);exit;
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $form['group_id'],
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> 6, //file manager
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							$result = $this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
							//$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
						}/* else{
							$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
						} */
					}
				}else{
					$this->flashMessenger()->addMessage("error^ File uploading failed. File format not accepted.");
				}
			}//attac ends here
			
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$form['group_id']));
			endif;
			
		}
		$ViewModel = new ViewModel(array(
			'trans_data' =>$this->getDefinedTable(Tour\TransportTable::class)->get($this->_id),
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
	 *  cancel Transport Action: date 15/07/19
	 */
	public function transportcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\TransportTable::class)->getColumn($this->_id,'app_group_id');
			
			$groupName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			
			$getHotelId= $this->getDefinedTable(Tour\TransportTable::class)->getColumn($this->_id,'driver');
			
			$getFromId= $this->getDefinedTable(Tour\TransportTable::class)->getColumn($this->_id,'fdate');
			$getToId= $this->getDefinedTable(Tour\TransportTable::class)->getColumn($this->_id,'tdate');
			$result1 = $this->getDefinedTable(Tour\TransportTable::class)->save(['id'=>$this->_id,'transport_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\TransportTable::class)->save(['id'=>$this->_id]);
			//if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID, 'transport_status'=>1]);
				
				$notification = [
					'route'			=> 'trans',
					'action'		=> 'grouptransport',
					'key'			=> $app_groupID,
					'description'	=> 'Transport has been cancelled for'.' '.$groupName.' '.'and please change according to instruction in message',
					'message'	    => '[<span class="text-info">for</span>'.' '.'<span class="text-danger">'.$getFromId.'</span>'.' '.'<span class="text-info"> From date to </span> '.' <span class="text-danger">'.$getToId.'</span>'.' '.'<span class="text-info"> To date </span>]'. ' '.'make changes as follow ['.' '.'<span class="text-danger">'.$form['notify'].'</span>'.']',
					'created'		=> $this->_created,
				];
				
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>25]);
				foreach($hotel_reservation as $hotel_reservations){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $hotel_reservations['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
				];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				
				 return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
				
			
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}

	/**
     *  delete record Action
     */
	public function removetransportdtlAction()
	{
		$this->init();
		$app_groupID = $this->getDefinedTable(Tour\TransportTable::class)->getColumn($this->_id,'app_group_id');
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\TransportTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('trans',['action' => 'grouptransport', 'id' => $app_groupID]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('trans',['action' => 'grouptransport', 'id' => $app_groupID]);
		}
		
	}
	/**
     *  Transport ongoing visa  Action
     */
	public function misctransportAction()
    {	
		$this->init();
		
		$transport=$this->getDefinedTable(Tour\GroupTable::class)->get(array('transport_status'=>1,'tm_transaction_id'=>3));

		//echo '<pre>'; print_r($result); exit;
        return new ViewModel(array(
			'title' 		=> 'Transport',
			'transport'  	=> $transport,
			'trans_obj'	   => $this->getDefinedTable(Tour\TransactionTable::class),
		));
    }


	/*
	 * Function to load vehicle details 
	*
	**/
	public function getvehicledtlsAction()
	{
		$this->init();
		$viewModel =  new ViewModel(array(
				'vehicle'   => $this->getDefinedTable(Tour\VehicleTable::class)->get(array('vehicle_type' => $this->_id)),
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/**
	 * @return image | pdf
	 * @usage documents are kept at highly secured non-public locations and this method reads and renders the document over the browser
	 */
	public function renderAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		
		$id = $this->_id;
		$attachment_details = $this->getDefinedTable(Acl\AttachmentTable::class)->get($id);
		foreach ($attachment_details as $dtl):
		    $process = $dtl['process'];
		    $process_id = $dtl['process_id'];
		    $file_folder = $dtl['file_folder'];
		    $attachment_name = $dtl['attachment'];
		    $fileName_real = $dtl['original_filename'];
		endforeach;
		
		$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
		
		$file = $this->_dir . DIRECTORY_SEPARATOR .$folder_name. DIRECTORY_SEPARATOR .$file_folder. DIRECTORY_SEPARATOR .$attachment_name;	
		echo $this->__file($file, $fileName_real);
	
		return;
		
	}
	/*
	 *  Notify from File manager
	*
	**/
 	public function uploadfilesAction()
	{
		$this->init();
		$id = $this->_id;
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'tg_no');
				
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $id,
				'description'	=> $form['description'].' for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	    => $form['msg'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]);
			foreach($fManager as $fManagers){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $fManagers['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'attach_folder');
				
				$fileName_real = substr($file['name'], 0, strpos($file['name'], "."));
				$ext = substr(strrchr($file['name'], "."), 1);
				
				if(in_array($ext, $this->_fileExts)){
					if($file['size'] > $this->_maxSize ){
						$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts file size of ".$this->_maxSize."MB or less.");
					}else{
						$a= rand(0,10);
						$b=chr(rand(97,122));
						$c=chr(rand(97,122));
						$d= rand(0,11000);
						$e=chr(rand(97,122));
						$f= rand(0,10);
						$date = date('ym',strtotime(date('Y-m-d')));
						$file_name =  $date.$a.$b.$c.$d.$e.$f.'.' . $ext; //file path of the main picture
						
						if(!is_dir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName)) {						
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777);
						}
						
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name .DIRECTORY_SEPARATOR. $sub_FolderName .DIRECTORY_SEPARATOR. $file_name;
						
						$resultw = rename($file['tmp_name'],  $upload_path);
						//echo'<pre>';print_r($result);exit;
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $id,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> 6,
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							$result = $this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
							//$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
						}/* else{
							$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
						} */
					}
				} 
		 	}//attac ends here
			
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Attached and Notified");
			else:
				$this->flashMessenger()->addMessage("error^ could not notify and attach.");
			endif;
			return $this->redirect()->toRoute('trans', array('action'=>'grouptransport', 'id'=>$id));
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} 

	
		public function getcontactAction()
		{
	
			$form = $this->getRequest()->getPost();
			$driver_id = $form['driver_id'];
			// $driverid   = $this->getDefinedTable(Tour\DriverTable::class)->get($driver_id);

			foreach($this->getDefinedTable(Tour\DriverTable::class)->get($driver_id) as $drivers){
				$contact=$drivers['contact'];
			}
			echo json_encode(array(
					'contact' => $contact,
			));
			exit;
		}
	
		public function getvehicleAction()
		{	
			$form = $this->getRequest()->getPost();
			$drivertype_id = $form['drivertype_id'];
			$vectypeId=$form['vectypeId'];
			$vec = $this->getDefinedTable(Tour\VehicleDetailTable::class)->get(array('hiring_agency' => $drivertype_id,'tm_vec_type_id'=>$vectypeId));
			$name = "<option value=''></option>";
			foreach($vec as $vecs):
				//. dot is important 
				$name.="<option value='".$vecs['id']."'>".$vecs['name']."</option>";
			endforeach;
			
			echo json_encode(array(
					'vec' => $name,
			));
			exit;
		}
		public function getrateAction()
		{	
			$form = $this->getRequest()->getPost();
			$rateId = $form['rateId'];
			// $driverid   = $this->getDefinedTable(Tour\DriverTable::class)->get($driver_id);

			foreach($this->getDefinedTable(Tour\VehicleDetailTable::class)->get($rateId) as $rates){
				$rate=$rates['rate'];
			}
			echo json_encode(array(
					'rate' => $rate,
			));
			exit;
		}
		
	/*
	public function addgrouptrekAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		      => $form['id'],
					'app_group_id'	      =>$form['group_id'],
					/* 'date'	              => $form['date'],
					'dzongkhag_id'  	  => $form['dzongkhag_id'],
					'camp_id'  	          => $form['camp_id'], */
				/*	'no_of_horses' 	      => $form['no_of_horses'],
					'camp_manager' 	      => $form['camp_manager'],
					'room_arrangement'    => $form['room_arrangement'],
					'treking_equip'   	  => $form['treking_equip'],
					'status'   	          => $form['status'],
					'author' 		      => $this->_author,
					'created'		      => $this->_created,
					'modified'	          => $this->_modified,
				);
			//echo'<pre>';print_r($data); exit;
			/*$result = $this->getDefinedTable(Tour\TrekTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'id'	          => $this->_id,
			'group_trek'     => $this->getDefinedTable(Tour\TrekTable::class)->get($this->_id),
			'campmanager'       => $this->getDefinedTable(Tour\CampmanagerTable::class)->getAll(),
			'trekStatusObj'     => $this->getDefinedTable(Acl\StatusTable::class),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }*/
	/**
     *  Add individual trekking details Action
     */
	public function addindividualtrekAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		    => $form['id'],
					'app_group_id'	    => $form['group_id'],
					'room_cat'	        => $form['room_cat'],
					'room_preference'   => $form['room_preference'],
					'dietary_restric'   => $form['dietary_restric'],
					'health_condition'  => $form['health_condition'],
					'treking_equip'  	=> $form['treking_equip'],
					'trek_remarks'  	=> $form['trek_remarks'],
					'author' 		    => $this->_author,
					'created'		    => $this->_created,
					'modified'	        => $this->_modified,
				);
			//echo'<pre>';print_r($data); exit;
			$result = $this->getDefinedTable(Tour\Individual_hotelTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'id'	          => $this->_id,
			'indiv_trek'     => $this->getDefinedTable(Tour\Individual_hotelTable::class)->get($this->_id),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Notify the File Manager about Regular by hotel Action
     */
	public function treknotifyfileAction()
	{	
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$data = array(
				'id' =>$form['group_id'],
				'trek_status'=>2,
				'trek_done'=>1,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Transport Arrangement Done for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	   =>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]);
			foreach($fManager as $fManagers){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $fManagers['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'], 'attach_folder');
				
				$fileName_real = substr($file['name'], 0, strpos($file['name'], "."));
				$ext = substr(strrchr($file['name'], "."), 1);
				
				if(in_array($ext, $this->_fileExts)){
					if($file['size'] > $this->_maxSize ){
						$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts file size of ".$this->_maxSize."MB or less.");
					}else{
						$a= rand(0,10);
						$b=chr(rand(97,122));
						$c=chr(rand(97,122));
						$d= rand(0,11000);
						$e=chr(rand(97,122));
						$f= rand(0,10);
						$date = date('ym',strtotime(date('Y-m-d')));
						$file_name =  $date.$a.$b.$c.$d.$e.$f.'.' . $ext; //file path of the main picture
						
						if(!is_dir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName)) {						
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0777);
						}
						
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name .DIRECTORY_SEPARATOR. $sub_FolderName .DIRECTORY_SEPARATOR. $file_name;
						
						$resultw = rename($file['tmp_name'],  $upload_path);
						//echo'<pre>';print_r($result);exit;
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $form['group_id'],
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> 6, //file manager
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							$result = $this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
							//$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
						}/* else{
							$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
						} */
					}
				}else{
					$this->flashMessenger()->addMessage("error^ File uploading failed. File format not accepted.");
				}
			}//attac ends here
			
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptrek','id'=>$form['group_id']));
			endif;
			
		}
		$ViewModel = new ViewModel(array(
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
/**
 *  cancel Trek Action
 */
	public function trekcancelAction()

		{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'app_group_id');
			
			$groupName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			$getFromId= $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'date');
			$result1 = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id,'trek_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id]);
			//if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID, 'trek_status'=>1]);
				
				$notification = [
					'route'			=> 'trans',
					'action'		=> 'grouptrek',
					'key'			=> $app_groupID,
					'description'	=> 'Transport has been cancelled for'.' '.$groupName.' '.'and please change according to instruction in message',
					'message'	    => '[<span class="text-info">for</span>'.' '.'<span class="text-danger">'.$getFromId.'</span>'.' '.'<span class="text-info"></span> '.' '.'make changes as follow ['.' '.'<span class="text-danger">'.$form['notify'].'</span>'.']',
					'created'		=> $this->_created,
				];
				
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>30]);
				foreach($hotel_reservation as $hotel_reservations){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $hotel_reservations['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
				];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				
				 return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
				
			
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	
	/**
     *  Confirm  Action
     */
	public function confirmAction()
    {	
		$this->init();
			$data = array(
				'id' =>$this->_id,
				'transport_status' =>4,
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully confirmed transport");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$result));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to confirm transport");
				return $this->redirect()->toRoute('trans', array('action'=>'grouptransport','id'=>$result));
			endif;
    }
}
