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
class TouristController extends AbstractActionController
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
	protected $_permission; // permission plugin
	protected $_safedataObj; // safedata controller plugin
	protected $_connection; // database connection
	protected $_lowest_role; // lowest role of system
	protected $_highest_role; // highest role of system
	protected $_permissionObj; // permission plugin
	
    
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
		
		if(!isset($this->_config)) {
			$this->_config = $this->_container->get('Config');
		}
		if(!isset($this->_user)) {
		    $this->_user = $this->identity();
		}
		if(!isset($this->_login_id)){
			$this->_login_id = $this->_user->id; 
		}
		if(!isset($this->_login_role)){
			$this->_login_role = $this->_user->role; 
		}
		if(!isset($this->_highest_role)){
			$this->_highest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMax($column='id'); 	
		}
		if(!isset($this->_lowest_role)){
			$this->_lowest_role = $this->getDefinedTable(Acl\RolesTable::class)->getMin($column='id'); 
		}
		if(!isset($this->_author)){
			$this->_author = $this->_user->id; 
		}
		
		$this->_id = $this->params()->fromRoute('id');
		
		$this->_created = date('Y-m-d H:i:s');
		$this->_modified = date('Y-m-d H:i:s');
		
		$this->_safedataObj = $this->safedata();
		$this->_connection = $this->_container->get('Laminas\Db\Adapter\Adapter')->getDriver()->getConnection();

		$this->_permissionObj =  $this->PermissionPlugin();
		$this->_permission = $this->_permissionObj->permission($this->getEvent());
	}
	
	/**
     *  Display group details Action
     */
	public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'      => 'Index Action',
		));
    }
	/**
     *  Display regular arriving group Action
     */
	public function tourgroupAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title'       => 'Tour Group No',
				'Tourgroup' => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
		));
    }
	public function addtourgroupAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'name'			=>$form['tg_name'],
				'status' 		=>$form['status'],
				'author' 		=> $this->_author,
			    'created'		=> $this->_created,
			    'modified'	    => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TourgroupnoTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'tourgroup'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the tg no");
				return $this->redirect()->toRoute('tour', array('action'=>'tourgroup'));
			endif;
		}
		
       $ViewModel = new ViewModel();
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit tour group serial name Action
     */
	public function edittourgroupAction()
    {	
		$this->init();
		//print_r($this->_id);exit;
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id'		  =>$form['id'],
				'name'		  =>$form['tg_name'],
				'status'	  =>$form['status'],
				'description' =>$form['desc'],
				'author' 	  => $this->_author,
			    'created'	  => $this->_created,
			    'modified'	  => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TourgroupnoTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('tour', array('action'=>'tourgroup'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit the tg no");
				return $this->redirect()->toRoute('tour', array('action'=>'tourgroup'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'groupno' => $this->getDefinedTable(Tour\TourgroupnoTable::class)->get($this->_id),
	   
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Display tourist type  Action
     */
	public function touristtypeAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'        => 'Tourist Type Details',
			'touristtype' => $this->getDefinedTable(Tour\TouristtypeTable::class)->getAll(),
		));
    }
	public function addtouristtypeAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'type'			=>$form['t_type'],
				'description' 	=>$form['desc'],
				'status' 		=>$form['status'],
				'author' 	    => $this->_author,
			    'created'	    => $this->_created,
			   'modified'	    => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TouristtypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'touristtype'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the tourist type");
				return $this->redirect()->toRoute('tour', array('action'=>'touristtype'));
			endif;
		}
		
       $ViewModel = new ViewModel();
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit tourist type  Action
     */
	public function edittouristtypeAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id'		  =>$form['id'],
				'type'		  =>$form['t_type'],
				'status'	  =>$form['status'],
				'description' =>$form['desc'],
				'author' 	  => $this->_author,
			    'created'	  => $this->_created,
			    'modified'	  => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TouristtypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('tour', array('action'=>'touristtype'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit the tg no");
				return $this->redirect()->toRoute('tour', array('action'=>'touristtype'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'tourist_type' => $this->getDefinedTable(Tour\TouristtypeTable::class)->get($this->_id),
	   
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Display transaction  type Action
     *  transaction are regional, international, miscellaneous and consultant
     */
	public function transactionAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'        => 'Transaction Details',
			'transaction' => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
		));
    }
	public function addtransactionAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'transaction'	=>$form['trans'],
				'description' 	=>$form['desc'],
				'status' 		=>$form['status'],
				'author' 	    => $this->_author,
			    'created'	    => $this->_created,
			   'modified'	    => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TransactionTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'transaction'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the transaction");
				return $this->redirect()->toRoute('tour', array('action'=>'transaction'));
			endif;
		}
		
       $ViewModel = new ViewModel();
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit transaction  Action
     */
	public function edittransactionAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id'		  =>$form['id'],
				'transaction' =>$form['trans'],
				'status'	  =>$form['status'],
				'description' =>$form['desc'],
				'author' 	  => $this->_author,
			    'created'	  => $this->_created,
			    'modified'	  => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\TransactionTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('tour', array('action'=>'transaction'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit transaction");
				return $this->redirect()->toRoute('tour', array('action'=>'transaction'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'transaction' => $this->getDefinedTable(Tour\TransactionTable::class)->get($this->_id),
	   
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	public function agentAction()
    {	
		$this->init();
		
		$results = $this->getDefinedTable(Tour\AgentTable::class)->getAll();
		$paginator = new \Zend\Paginator\Paginator(new \Zend\Paginator\Adapter\ArrayAdapter($results));
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(20);
		$paginator->setPageRange(8);
		
        return new ViewModel(array(
				'title' => 'Agent Details',
				'paginator' => $paginator,
				'countryObj'   =>$this->getDefinedTable(Administration\CountryTable::class),
			
		));
    }
		/**
     *  Add Agent Action
     */
	public function addagentAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'aname'		  		  =>$form['aname'],
				'country' 			=>$form['country'],
				'c_person' 	 	 	 =>$form['c_person'],
				'phone' 	 	 	 =>$form['phone'],
				'email' 	 	 	 =>$form['email'],
				'partnership' 	 	 =>$form['partnership'],
				'author' 	  		  => $this->_author,
			    'created'	  		  => $this->_created,
				'modified'	  		  => $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\AgentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'agent'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the agent details");
				return $this->redirect()->toRoute('tour', array('action'=>'agent'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'agent' => $this->getDefinedTable(Tour\AgentTable::class)->get($this->_id),
			'country'         =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit Agent  Action
    */
	public function editagentAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		      =>$this->_id,
				'aname'		  		  =>$form['aname'],
				'country' 	 	 	 =>$form['country'],
				'c_person' 	 	 	 =>$form['c_person'],
				'phone' 	 	 	 =>$form['phone'],
				'email' 	 	 	 =>$form['email'],
				'partnership' 	 	 =>$form['partnership'],
				'author' 	  		  => $this->_author,
				'modified'	  		  => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\AgentTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('tour', array('action'=>'agent'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit agent");
				return $this->redirect()->toRoute('tour', array('action'=>'agent'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'agent' => $this->getDefinedTable(Tour\AgentTable::class)->get($this->_id),
			'countrys'         =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(), 
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 

	public function regularAction()
    {	
		$this->init();
		
		$group_data = $this->getDefinedTable(Tour\GroupTable::class)->getGreaterThenStartDate(['tm_transaction_id'=>[1,2,3]]);
		$group_data2 = $this->getDefinedTable(Tour\GroupTable::class)->get(array('status'=>[1,2]));
		//$group_data3 = array_merge($group_data, $group_data2);
		
        return new ViewModel(array(
			'title'      => 'Arriving Group',
			'group_data' => $group_data2,
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Administration\UsersTable::class),
			'groupObj'   => $this->getDefinedTable(Tour\GroupTable::class),
			
		));
    }
	/**
     *  Display ongoing group details Action
     */
	public function ongoingAction()
    {	
		$this->init();
		
		$group_data = $this->getDefinedTable(Tour\GroupTable::class)->getBetweenTwoDate(['tm_transaction_id'=>[1,2,3]]);
		$paginator = new \Zend\Paginator\Paginator(new \Zend\Paginator\Adapter\ArrayAdapter($group_data));
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(25);
		$paginator->setPageRange(8);
        return new ViewModel(array(
			'title'      => 'Ongoing Group',
			'group_data' => $paginator,
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Administration\UsersTable::class),
			'groupObj' => $this->getDefinedTable(Tour\GroupTable::class),
		));
    }
	/**
     *  Display exit group details Action
     */
	public function exitgroupAction()
    {	
		$this->init();
		$group_data = $this->getDefinedTable(Tour\GroupTable::class)->getLessThanDate(['tm_transaction_id'=>[1,2,3]]);
		$paginator = new \Zend\Paginator\Paginator(new \Zend\Paginator\Adapter\ArrayAdapter($group_data));
		 /* $subgroupdata=$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id));
		 print_r($subgroupdata); exit; */
			
		$page = 1;
		if ($this->params()->fromRoute('page')) $page = $this->params()->fromRoute('page');
		$paginator->setCurrentPageNumber((int)$page);
		$paginator->setItemCountPerPage(25);
		$paginator->setPageRange(3);
        return new ViewModel(array(
			'title'      => 'Exit Group',
			'group_data' => $paginator,
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Administration\UsersTable::class),
			'groupObj'   => $this->getDefinedTable(Tour\GroupTable::class),
		    'getParentId'=> $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id,'parent'),

		));
    }
	/**
     *  Display miscellaneous group details Action
     */
	public function miscellaneousAction()
    {	
		$this->init();
		
        return new ViewModel(array(
			'title'      => 'Miscellaneous Arriving Group',
			'group_data' => $this->getDefinedTable(Tour\GroupTable::class)->getGreaterThenStartDate(['tm_transaction_id'=>3]),
			'group_data' =>$miscGroup,
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Acl\UsersTable::class),
		));
    }
	/**
     *  Display miscellaneous ongoing group details Action
     */
	public function misongoingAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'      => 'Miscellaneous Ongoing Group',
			'group_data' => $this->getDefinedTable(Tour\GroupTable::class)->getBetweenTwoDate(['tm_transaction_id'=>3]),
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Acl\UsersTable::class),
		));
    }
	/**
     *  Display miscellaneous group details Action
     */
	public function misexitgroupAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'      => 'Miscellaneous Exit Group',
			'group_data' => $this->getDefinedTable(Tour\GroupTable::class)->getLessThanDate(['tm_transaction_id'=>3]),
			'tg_obj'     => $this->getDefinedTable(Tour\TourgroupnoTable::class),
			'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
			'user_obj'   => $this->getDefinedTable(Acl\UsersTable::class),
		));
    }
	/**
     *  Add  group details Action
     */
	public function addgroupAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$tg_name = $this->getDefinedTable(Tour\TourgroupnoTable::class)->getColumn($form['tg_no'],'name');
			
			$year = date('Y', strtotime($form['application_date']));
			$years= substr($year, 2);
			$tmpTgNo=$tg_name."-".$years."-";
			$results = $this->getDefinedTable(Tour\GroupTable::class)->getTgno($tmpTgNo);
			$tg_no_list = array();
			$length=strlen($tg_name) +4;
			
			foreach($results as $result):
				array_push($tg_no_list, substr($result['tg_no'], $length)); 
			endforeach;
			if(sizeof($tg_no_list) == 0):
				$next_serial = 1;
			else:
				$next_serial = max($tg_no_list) + 1;
			endif;
			$tg_no = $tg_name.'-'.$years.'-'.$next_serial;
			$tg_folder = $tg_name.'_'.$years.'_'.$next_serial;
			
			$data = array(
				'application_date'	 	=> $form['application_date'],
				 'group_name' 		 	=> $form['gname'],
				'tm_tour_group_no_id'	=> $form['tg_no'],
				'tg_no'				 	=> $tg_no,
				'attach_folder'			=> $tg_folder,
				'tm_transaction_id'  	=> $form['trans'],
				'tm_tourist_type_id' 	=> $form['ttype'],
				'tourist_source' 	 	=> $form['tsource'],
				'agent' 			 	=> $form['agent_name'],
				'status' 			 	=> 2,
				'max_step' 			 	=> 1,
				'author' 			 	=> $this->_author,
			    'created'			 	=> $this->_created,
			    'modified'	    	 	=> $this->_modified,
			);
			$data   = $this->_safedataObj->rteSafe($data);
            $this->_connection->beginTransaction();
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result):
				$activity_data = [
						'process'      =>'1',
						'process_id'   => $form['tg_no'],
						'status'       => '2',
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
				];
				$activity_data = $this->_safedataObj->rteSafe($activity_data);
				$activity_result = $this->getDefinedTable(Acl\ActivityLogTable::class)->save($activity_data);
				if($result > 0):
					 $this->_connection->commit(); // commit transaction on success
					//if($form['trans'] !=3): 
						$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('tour', array('action'=>'pax','id'=>$result));	
					//else:
						//return $this->redirect()->toRoute('misc', array('action'=>'miscservice','id'=>$result));
				//	endif;
				else:
					 $this->_connection->rollback(); // rollback transaction on failure
					$this->flashMessenger()->addMessage("error^ Failed to add group");
					return $this->redirect()->toRoute('tour', array('action'=>'regular'));
				endif;
			else:
				$this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add activity log");
				return $this->redirect()->toRoute('tour', array('action'=>'ongoing'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'tg_data'	   => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
			'country' 	   => $this->getDefinedTable(Administration\CountryTable::class)->getAll(),
			'tourist_type' => $this->getDefinedTable(Tour\TouristtypeTable::class)->getAll(),
			'transaction'  => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'agent'  	   => $this->getDefinedTable(Tour\AgentTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Edit  group details Action
    **/
	public function editgroupAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$tg_name = $this->getDefinedTable(Tour\TourgroupnoTable::class)->getColumn($form['tg_no'],'name');
			
			$year = date('Y', strtotime($form['application_date']));
			$years= substr($year, 2);
			$tmpTgNo=$tg_name."-".$years."-";
			$results = $this->getDefinedTable(Tour\GroupTable::class)->getTgno($tmpTgNo);
			$tg_no_list = array();
			$length=strlen($tg_name) +4;
			
			foreach($results as $result):
				array_push($tg_no_list, substr($result['tg_no'], $length)); 
			endforeach;
			if(sizeof($tg_no_list) == 0):
				$next_serial = 1;
			else:
				$next_serial = max($tg_no_list) + 1;
			endif;
			$tg_no =$tg_name.'-'.$years.'-'.$next_serial;
			$data = array(
				'id'				 =>$form['id'],
				'application_date'	 =>$form['application_date'],
				
				'tm_tour_group_no_id'=>$form['tg_no'],
				'tg_no'				 =>$tg_no,
				'tm_transaction_id'  =>$form['trans'],
				'tm_tourist_type_id' =>$form['ttype'],
				'tourist_source' 	 =>$form['tsource'],
				'agent' 			 =>$form['agent_name'],
				'status' 			 =>2,
				'author' 			 =>$this->_author,
			    'created'			 =>$this->_created,
			    'modified'	    	 =>$this->_modified,
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('tour', array('action'=>'regular'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit group");
				return $this->redirect()->toRoute('tour', array('action'=>'regular'));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'group_data'   => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'tg_data'      => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
			'country' 	   => $this->getDefinedTable(Administration\CountryTable::class)->getAll(),
			'tourist_type' => $this->getDefinedTable(Tour\TouristtypeTable::class)->getAll(),
			'transaction'  => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'agent'        => $this->getDefinedTable(Tour\AgentTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *    Pax details Action
     */
	public function paxAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id' 		  =>$this->_id,
					'pax' 		  =>$form['nopax'],
					'pax_remarks' =>$form['remark'],
				);
			$data = $this->_safedataObj->rteSafe($data);
			$this->_connection->beginTransaction(); //***Transaction begins
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$activity_data = [
						'process'      =>'2',
						'process_id'   => '6',
						'status'       => '2',
						//'group_id'	   => $result, 
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
				];
				$activity_data = $this->_safedataObj->rteSafe($activity_data);
				$activity_result = $this->getDefinedTable(Acl\ActivityLogTable::class)->save($activity_data);
				$this->_connection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				$this->_connection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add details");
			endif;
			return $this->redirect()->toRoute('tour', array('action'=>'pax','id'=>$this->_id));
		}
		
		$data=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
        return new ViewModel(array(
			'title'     		=> 'Pax Details',
			'id'         		=> $this->_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'individual_data'   => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=> $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
		));
    }
	
	/**
     *    Flight details Action
     */
	public function flightAction()
    {	
		$this->init();
		$getMaxStep = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
		if($getMaxStep <= 2):
			$data=array(
				'id'       =>$this->_id,
				'max_step' =>2,
			);
			$update_steper=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
		endif;
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$entryDate = $form['edate'];
			$exitDate  = $form['exdate'];
			
			$entryday = date('d', strtotime($form['edate']));
			$entrymonth = date('m', strtotime($form['edate']));
			$entrylastDateOfMonth = date("t", strtotime($entryDate));
			
			$exitday = date('d', strtotime($form['exdate']));
			$exitmonth = date('m', strtotime($form['exdate'])); 
			
			//echo $form['entryclass']. '-' .$form['exitclass']; exit;
			$entryClass = ($form['entryclass'] != '')?$form['entryclass']:'economy';
			$exitClass = ($form['exitclass'] != '')?$form['exitclass']:'economy';
			
			if($entrymonth == $exitmonth){
				$noOfNights = $exitday - $entryday; 

			}elseif($exitmonth > $entrymonth)
			{
				$checkMonth = $exitmonth - $entrymonth;
				switch($checkMonth)
				{
					case "1":
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$noOfNights = $entryMonth +$exitMonth; 
					break;
					case "2":
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$convertMonth = strtotime(date("d-m-Y", strtotime($entryDate)) . " +1 month");
						$nextMonth = date("d-m-Y",$convertMonth);
						$lastDateOfSecondMonth = date("t", strtotime($nextMonth));						
						$noOfNights = $entryMonth + $lastDateOfSecondMonth+$exitMonth ;  
					break;
					default:
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$convertMonth = strtotime(date("d-m-Y", strtotime($entryDate)) . " +1 month");
						$nextMonth = date("d-m-Y",$convertMonth); 
						$lastDateOfSecondMonth = date("t", strtotime($nextMonth));	
						$convertthirdMonth = strtotime(date("d-m-Y", strtotime($nextMonth)) . " +1 month");
						$thirdMonth = date("d-m-Y",$convertthirdMonth);
						$lastDateOfThirdMonth = date("t", strtotime($thirdMonth));
						$noOfNights = $entryMonth + $lastDateOfSecondMonth+ $lastDateOfThirdMonth+$exitMonth ;
				}
					
			}
				
			$checkID=$this->getDefinedTable(Tour\FlightTable::class)->getColumn(array('app_group_id'=>$this->_id), 'id');
			if($checkID):
				$data = array(
					'id'				    => $checkID,
					'app_group_id'			=> $this->_id,
					'entry_date'			=> date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  			=> date('Y-m-d', strtotime($form['exdate'])),
					'remarks'				=> $form['remarks'],
					'author' 			    => $this->_author,
					'created'			    => $this->_created,
					'modified'	    	    => $this->_modified,
				);
				$data = $this->_safedataObj->rteSafe($data);
			else:
				$data = array(
					'app_group_id'			=> $this->_id,
					'entry_date'			=> date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  			=> date('Y-m-d', strtotime($form['exdate'])),
					'remarks'				=> $form['remarks'],
					'author' 			    => $this->_author,
					'created'			    => $this->_created,
					'modified'	    	    => $this->_modified,
				);
				$data = $this->_safedataObj->rteSafe($data);
			endif;
				$this->_connection->beginTransaction(); //***Transaction begins
				$getTG=$this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$this->_id));
				foreach($getTG as $getTgs);
				$activity_data = [
						'process'      =>'3',
						'process_id'   => $getTgs['tm_tour_group_no_id'],
						'status'       => '2',
						//'group_id'	   => $this->_id, 
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
				];
				$activity_data = $this->_safedataObj->rteSafe($activity_data);
				$activity_result = $this->getDefinedTable(Acl\ActivityLogTable::class)->save($activity_data);
				$update_data =array(
					'id'           =>$this->_id,
					'no_of_nights' =>$noOfNights,
				);
				$update_date=array(
					'id'           =>$this->_id,
					'entry_date'	=>date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  	=>date('Y-m-d', strtotime($form['exdate'])),
					'flight_remarks'		=> $form['remarks'],
				);
				$result = $this->getDefinedTable(Tour\FlightTable::class)->save($data);
				$result2 = $this->getDefinedTable(Tour\GroupTable::class)->save($update_date);
				
				$flightDetail = $this->getDefinedTable(Tour\FlightTable::class)->get(array('id'=>$result));
				foreach($flightDetail as $flightDetails);
				if($flightDetails['entry_arrangement'] >0):
					$update_fedata =array(
						'id'        =>$flightDetails['id'],
						'entry_res' =>1,
					);
					$updateFlightEntry= $this->getDefinedTable(Tour\FlightTable::class)->save($update_fedata);
				endif;
				if($flightDetails['exit_arrangement'] >0):
					$update_fexdata =array(
						'id'       =>$flightDetails['id'],
						'exit_res' =>1,
					);
					$updateFlightExit= $this->getDefinedTable(Tour\FlightTable::class)->save($update_fexdata);
				endif;
				$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($update_data);
				if($result > 0): 
					$this->_connection->commit();//***Transaction Commits
					$this->flashMessenger()->addMessage("success^ Successfully Added");
				else:
					$this->_connection->rollback();//***Transaction Rolback
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				return $this->redirect()->toRoute('tour', array('action'=>'flight','id'=>$this->_id));
			
		} 
		
        return new ViewModel(array(
			'title'     		=>'Flight Details',
			'id'         		=>$this->_id,
			'group_data' 		=>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'flight_data'  		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=>$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
		));
    }
	/**
     *    Add Special Arrangement Action
	      
     */
	public function addsplarrangementAction()
    {	
		$this->init();
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			
			$data = array(			     
					'app_group_id' => $this->_id,
					'activity' 		=>$form['activity'],
					'place' 		=>$form['place'],
					'date'          => date('Y-m-d', strtotime($form['date'])),
					'contact'       =>$form['contact'],
					'author' 		=> $this->_author,
					'created'		=> $this->_created,
					'modified'	    => $this->_modified,
			);	
			$data = $this->_safedataObj->rteSafe($data);			
			$result = $this->getDefinedTable(Tour\Special_arrangemntTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add details");
			endif;
			return $this->redirect()->toRoute('tour', array('action'=>'overview','id' => $this->_id));
		}
		
	   $ViewModel = new ViewModel(array(
		'id' 		=> $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     * Edit Special Arrangement
     */
	public function editsplarrangementAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		   => $form['id'],
					'app_group_id'	   => $form['group_id'],
					'activity' 		   =>$form['activity'],
					'place' 		   =>$form['place'],
					'date'             =>date('Y-m-d', strtotime($form['date'])),
					'contact'          =>$form['contact'],
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
				);		
			$result = $this->getDefinedTable(Tour\Special_arrangemntTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'id'	          => $this->_id,
			'specialarr_data' => $this->getDefinedTable(Tour\Special_arrangemntTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }

	/*
	 * Function to load entry sector for both Air and Land
	*
	**/
	public function getentrysectorAction()
	{
		$form = $this->getRequest()->getPost();
		$mode = $form['emode'];
		
		$entry_sector = $this->getDefinedTable(Tour\EntrysectorTable::class)->get(array('mode' => $mode));
		//print_r($entry_sector); 
		$result = "<option value=''></option>";
		foreach($entry_sector as $es){
			$result .= "<option value='". $es['id'] ."'>". $es['sector'] ."</option>";
		}
		
		echo json_encode([
			'sector' => $result,
		]);
		exit;
	}
	/*
	 * Function to load entry sector for both Air and Land
	*
	**/
	public function getexitsectorAction()
	{
		$form = $this->getRequest()->getPost();
		$exmode = $form['exmode'];
		
		$exit_sector = $this->getDefinedTable(Tour\ExitsectorTable::class)->get(array('mode' => $exmode));
		
		$result = "<option value=''></option>";
		foreach($exit_sector as $es){
			$result .= "<option value='". $es['id'] ."'>". $es['sector'] ."</option>";
		}
		
		echo json_encode([
			'exsector' => $result,
		]);
		exit;
	}

	
	/**
     *    Program details Action
     */
	
	 public function programAction()
	 {	
		 $this->init();
		 
		 $getMaxStep = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
		 if($getMaxStep <=3):
			 $data=array(
				 'id'       =>$this->_id,
				 'max_step' =>3,
			 );
			 $update_steper=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
		 endif;
		 $userData = [
			 'user_id'	=> $this->_login_id,
			 'user_role'	=> $this->_login_role,
		 //'user_subrole'	=> $this->_login_subrole,
			 'admin_role'	=> $this->_highest_role,
		 ];
		 return new ViewModel(array(
			 'title'     		=> 'Program Details',
			 'id'         		=> $this->_id,
			 'userData'			=> $userData,
			 'userObj'			=> $this->getDefinedTable(Administration\UsersTable::class),
			 'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			 'program_data'  	=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			 'maxstep'    		=> $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			 'nationality_obj'   => $this->getDefinedTable(Tour\NationalityTable::class),
			 'entry_sector_obj'  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			 'exit_sector_obj'   => $this->getDefinedTable(Tour\ExitsectorTable::class),
			 'flight_data' 		=> $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			 'package_obj'       => $this->getDefinedTable(Tour\PackageTable::class),
			 'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			 'activitiesObj' 	=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			 'dzoObj' 			=> $this->getDefinedTable(Administration\DistrictTable::class),
			 'SubActivityObj'    => $this->getDefinedTable(Tour\SubActivityTable::class),
			 'hotelObj' 		 	=> $this->getDefinedTable(Tour\HotelTable::class),
			 'csiteObj' 		 	=> $this->getDefinedTable(Tour\CampsiteTable::class),
			 'parksObj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			 'Activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			 'Activity' 			=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			 'itinerary' 	 	=> $this->getDefinedTable(Tour\SubActivity_programTable::class)->get(array('app_group_id'=>$this->_id)),
			 'dzo_obj'=> $this->getDefinedTable(Administration\DistrictTable::class),
			 'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			 'package'		    	=> $this->getDefinedTable(Tour\PackageTable::class),
			 'sub_obj' => $this->getDefinedTable(Tour\SubActivityTable::class),
			 'itineraryObj' => $this->getDefinedTable(Tour\ItineraryTable::class),
			 'itineraryDObj' => $this->getDefinedTable(Tour\ItineraryDtlsTable::class),
		 ));
	 }
	/*
	 * Function to get packages activities
	*
	**/
	public function getpackageAction()
	{
		$form = $this->getRequest()->getPost();
		$t_type = $form['tour_ty'];
		
		$nightsPlusOne = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'], 'no_of_nights') + 1;
		if($form['remarkVal'] == 1){
			$package = $this->getDefinedTable(Tour\PackageTable::class)->get(array('tm_activity_type_id' => $t_type, 'remark' => 1, 'no_of_days' => $nightsPlusOne));
		}else{//0
			$package = $this->getDefinedTable(Tour\PackageTable::class)->get(array('tm_activity_type_id' => $t_type, 'remark' => 0, 'no_of_days' => $nightsPlusOne, 'author' => $form['userID']));
		}
		$result = "<option value=''></option>";
		foreach($package as $packg){
			$result .= "<option value='". $packg['id'] ."'>". $packg['name'].' / '. $packg['no_of_days'] ." Days"."</option>";
		}
		echo json_encode([
			'packages' => $result
		]);
		exit;
	}
	
	/*
	 * Function to retrieve program from itinerary
	*	Also to add and edit from program interface
	*/
	public function addprogramAction()
    {	
		$this->init();
		$id=$this->_id;
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				$package=$this->getDefinedTable(Tour\PackageTable::class)->getColumn(array('package'=>$form['pack']),'id');
				$getItineraryData = $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$package));
				$non=$this->getDefinedTable(Tour\GroupTable::class)->getCOlumn($this->_id,'no_of_nights');
				$non+=1;
				$count=0;
				if(sizeof($getItineraryData)>=$non){
					//print_r("itinerary more");
					foreach($getItineraryData as $getItineraryDatas):
						$count++;
						if($count<=$non){
							$data = array(
								'app_group_id'		=> $id,
								'package'			=> $form['pack'],
								'activity'	 		=> $getItineraryDatas['tm_activities_id'],
								'act_name'	 		=> $getItineraryDatas['act_name'],
								'remarks'	 		=> $getItineraryDatas['remarks'],
								'itinerary'			=> $getItineraryDatas['id'],
								'dzongkhag'	 		=> $getItineraryDatas['dzongkhag'],
								'author' 			=> $this->_author,
								'created'			=> $this->_created,
								'modified'			=> $this->_modified,
							);
							$data = $this->_safedataObj->rteSafe($data);
							//echo '<pre>';print_r($data);
							 $result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
						}
						else{
							break;
						}
					endforeach;
				}
				elseif(sizeof($getItineraryData)<$non){
					//print_r("itinearay less");
					foreach($getItineraryData as $getItineraryDatas):
							$data = array(
								'app_group_id'		=> $id,
								'package'			=> $form['pack'],
								'activity'	 		=> $getItineraryDatas['tm_activities_id'],
								'act_name'	 		=> $getItineraryDatas['act_name'],
								'remarks'	 		=> $getItineraryDatas['remarks'],
								'itinerary'			=> $getItineraryDatas['id'],
								'dzongkhag'	 		=> $getItineraryDatas['dzongkhag'],
								'author' 			=> $this->_author,
								'created'			=> $this->_created,
								'modified'			=> $this->_modified,
							);
							$data = $this->_safedataObj->rteSafe($data);
							  $result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
					endforeach;
					for($i=0;$i<($non-sizeof($getItineraryData));$i++){
						$data = array(
							'app_group_id'		=> $id,
							'package'			=> $form['pack'],
							'activity'	 		=> 1,
							'act_name'	 		=> "",
							'remarks'	 		=> "",
							'itinerary'			=> 0,
							'dzongkhag'	 		=> 1,
							'author' 			=> $this->_author,
							'created'			=> $this->_created,
							'modified'			=> $this->_modified,
						);
						$data = $this->_safedataObj->rteSafe($data);
						  $result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
					}

				}
				$getTG = $this->getDefinedTable(Tour\GroupTable::class)->get(['id'=>$this->_id]);
				foreach($getTG as $getTGs);
				$group_data = [
						'id'      =>$this->_id,
						'package_id'   => $form['pack'],
			
						'modified'     => $this->_modified,  
				];
				$group_result = $this->getDefinedTable(Tour\GroupTable::class)->save($group_data);
				if($result > 0):
					//$this->_dbconnection->commit();//***Transaction Commits				
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					
				else:
					//$this->_dbconnection->rollback();//***Transaction Rolback
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$this->_id));
		
		}
			
		 $ViewModel = new ViewModel(array(
			'group_id'		=>$this->_id,
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activity' => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'subActivity' =>$this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
			'package' => $this->getDefinedTable(Tour\PackageNameTable::class)->getAll(),
			'dzo' 			    =>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzoObj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'Activity_type_obj' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			// 'activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'dzongkhags' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'id'=>$id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/*
	 * Function to retrieve program from itinerary
	*	Also to add and edit from program interface
	*/
		public function editprogramAction()
    {	
		$this->init();
		if($this->getRequest()->isPost()) 
		{
			$form = $this->getRequest()->getpost();
				$place = (sizeof($form['place'])<1)?array('0'):$form['place'];
				$place = implode(',',$place);
				//print_r($this->_id);exit;
				$activityOrdered = $form['activity_ordered'] ?? '';

			if ($activityOrdered === '') {
				// Get old activity value from DB if nothing new submitted
				$existingProgram = $this->getDefinedTable(Tour\ProgramTable::class)->get(['id' => $this->_id]);
				foreach ($existingProgram as $prog) {
					$activityOrdered = $prog['activity'];
				}
			}
			$data = array(
							'id'		=> $this->_id,
							'date'			=> $form['date'],
							'activity'	 		=> $activityOrdered,
							'act_name'	 		=> $form['act_name'],
							'remarks'	 		=> $form['remarks'],
							'dzongkhag'	 		=> $place,
							'modified'			=> $this->_modified,
						);
							//echo'<pre>';print_r($data2);exit;
							//$data2 = $this->_safedataObj->rteSafe($data);
							//print_r($data2 );exit;
						$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);

				$getTG = $this->getDefinedTable(Tour\GroupTable::class)->get(['id'=>$this->_id]);
				foreach($getTG as $getTGs);
				$group_data = [
						'id'      =>$form['group'],
						'package_id'   => $form['pack'],
			
						'modified'     => $this->_modified,  
				];
				
				$group_result = $this->getDefinedTable(Tour\GroupTable::class)->save($group_data);
				if($result > 0):
					//$this->_dbconnection->commit();//***Transaction Commits				
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					
				else:
					//$this->_dbconnection->rollback();//***Transaction Rolback
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$form['group']));
		
		}
			
		$ViewModel = new ViewModel(array(
			'title'	=> 'Edit Program',
			'group_id'		=>$this->_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			
			 'program_data'  	=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('id'=>$this->_id)),
			 'nationality_obj'   => $this->getDefinedTable(Tour\NationalityTable::class),
			 'entry_sector_obj'  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			 'exit_sector_obj'   => $this->getDefinedTable(Tour\ExitsectorTable::class),
			 'flight_data' 		=> $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			 'package_obj'       => $this->getDefinedTable(Tour\PackageTable::class),
			 'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			 'activitiesObj' 	=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			 'dzoObj' 			=> $this->getDefinedTable(Administration\DistrictTable::class),
			 'SubActivityObj'    => $this->getDefinedTable(Tour\SubActivityTable::class),
			 'hotelObj' 		 	=> $this->getDefinedTable(Tour\HotelTable::class),
			 'csiteObj' 		 	=> $this->getDefinedTable(Tour\CampsiteTable::class),
			 'parksObj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			 'Activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			 'Activity' 			=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			 'itinerary' 	 	=> $this->getDefinedTable(Tour\SubActivity_programTable::class)->get(array('app_group_id'=>$this->_id)),
			 'dzo_obj'=> $this->getDefinedTable(Administration\DistrictTable::class),
			 'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			 'package'		    	=> $this->getDefinedTable(Tour\PackageTable::class),
			 'sub_obj' => $this->getDefinedTable(Tour\SubActivityTable::class),
			 'itineraryObj' => $this->getDefinedTable(Tour\ItineraryTable::class),
			 'itineraryDObj' => $this->getDefinedTable(Tour\ItineraryDtlsTable::class),
			 'dzong'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			 'Activities'=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			));
			$ViewModel->setTerminal(True);
			return $ViewModel;
		}
/**
 *  Add  ongoing group hotel Action
*/
	public function addprogramhotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
						
		{
			$form = $this->getRequest()->getpost();
		
			//echo '<pre>'; print_r($form); exit;
			$id = $this->_id;
			$hoteldtlsID = $form['$form'];
			$fromDate = $form['date'];
			$dzoID = $form['dzongkhagId'];
			//$packID = $form['packId'];
			//$no_of_nights = $form['nights'];
			$hotelID = $form['hotelId'];
			$rooms = $form['room'];
			$roomcat = $form['roomcat'];
			$roomprefernce = $form['roompreference'];
			$mealPlan = $form['meal'];
			$bookingSataus = $form['booking'];
			$canceldate = $form['cancel_date'];
			$paydetails = $form['pay_details'];
			$remarks = $form['remarks'];
		
			$activityTypes = $form['activitytype'];
			$activities = $form['activity'];
			$campSites = $form['csite'];
			$parks = $form['park'];
			
			$no_of_horses   = $form['no_of_horses'];
			$camp_manager   = $form['campmanager'];
			$roomarrg       = $form['roomarrg'];
			//$status         = $form['status'];
			
						
			
			$delete_rows = $this->getDefinedTable(Tour\ProgramTable::class)->getNotIn($hoteldtlsID, array('app_group_id' => $id));
			$dtl_id = 0;
			for($i=0; $i<sizeof($fromDate); $i++){
				
				if($dtl_id != $hoteldtlsID[$i]):
				
					$dtl_id = $hoteldtlsID[$i];
					$data2 = array(
							'id' 			 		=> $hoteldtlsID[$i],
							'app_group_id'	 		=> $id,
							'date'	   	    		=> $fromDate[$i],
							'dzongkhag_id' 	 		=> $dzoID[$i],
							//'package_id' 	 		=> $packID[$i],
							//'no_of_nights' 	 	=> $no_of_nights[$i],
							'sp_hotel_id'	 		=> $hotelID[$i],
							'no_of_room'  	 		=> $rooms[$i],
							'room_cat'  	 		=> $roomcat[$i],
							'room_preference'		=> $roomprefernce[$i],
							'meal'           		=> $mealPlan[$i],
							'remarks'        		=> $remarks[$i],
							
							'tm_activity_type_id'	=> $activityTypes[$i],
							'tm_activities_id'	 	=> $activities[$i],
							'tm_camp_id' 			=> $campSites[$i],
							'tm_park_id' 			=> $parks[$i],
							
							'no_of_horses' 	     	=> $no_of_horses[$i],
							'camp_manager' 	      	=> $camp_manager[$i],
							'room_arrangement'    	=> $roomarrg[$i],
							//'trek_status'   	  	=> $status[$i],
							'author' 		 		=> $this->_author,
							'created'	     		=> $this->_created,
							'modified'	     		=> $this->_modified,
							
					
					);

				else:
					$data2 = array(
							'app_group_id'	 		=> $id,
							'date'	   	    		=> $fromDate[$i],
							'dzongkhag_id' 		 	=> $dzoID[$i],
							//'package_id' 	 		=> $packID[$i],
							//'no_of_nights' 	 		=> $no_of_nights[$i],
							'sp_hotel_id'	 		=> $hotelID[$i],
							'no_of_room'  	 		=> $rooms[$i],
							'room_cat'  	 		=> $roomcat[$i],
							'room_preference'		=> $roomprefernce[$i],
							'meal'           		=> $mealPlan[$i],
							'remarks'        		=> $remarks[$i],
							
							'tm_activity_type_id'	=> $activityTypes[$i],
							'tm_activities_id'	 	=> $activities[$i],
							'tm_camp_id' 			=> $campSites[$i],
							'tm_park_id' 			=> $parks[$i],
							
							'no_of_horses' 	      	=> $no_of_horses[$i],
							'camp_manager' 	      	=> $camp_manager[$i],
							'room_arrangement'   	=> $roomarrg[$i],
							//'trek_status'   	  	=> $status[$i],
							'author' 		 		=> $this->_author,
							'created'	     		=> $this->_created,
							'modified'	     		=> $this->_modified,
							
							
									
					);
					//echo'<pre>';print_r($data2); exit;
				endif;
				//$data2 = $this->_safedataObj->rteSafe($data2);
				$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data2);
			}// end for loop
			foreach($delete_rows as $delete_row):
				//echo $delete_row['id']; exit;
				$this->getDefinedTable(Tour\ProgramTable::class)->remove($delete_row['id']);
			endforeach;
		    $getTransno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'tm_transaction_id');
			if($result > 0): 
				//$this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				//$this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
			endif;
			return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$id));
				
		}
		$maxID = $this->getDefinedTable(Tour\ProgramTable::class)->getMax(array('app_group_id'=>$this->_id), 'id');
		if($maxID){
			$date = $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($maxID, 'to_date');
		}else{	
			$date = $this->getDefinedTable(Tour\FlightTable::class)->getColumn(array('app_group_id'=>$this->_id), 'entry_date');
		}
		$ViewModel = new ViewModel(array(
			'group_id'	=>$this->_id,
			'date'	  	=>$date,
			'package_id'=>$date,
			'program'	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'dzo'		=>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotelStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/*
	 * Function to retrieve program from Custom itinerary
	*
	**/
	public function addcustomprogramAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			if($form['group_id']){//if added from itinerary
				$id = $form['group_id'];
				$getItineraryData = $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$form['pack']));
				foreach($getItineraryData as $getItineraryDatas):
					$data = array(
						'app_group_id'		=> $id,
						'package'		    => $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$getItineraryDatas['tm_activity_type_id']],'name'),
						'tm_activity_type'	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($getItineraryDatas['tm_activity_type_id'],'name'),
						'tm_activities'	 	=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($getItineraryDatas['tm_activities_id'],'name'),
						'dzongkhag'	 		=> $this->getDefinedTable(Administration\DistrictTable::class)->getColumn($getItineraryDatas['dzongkhag'],'name'),
						'tm_camp' 			=> $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($getItineraryDatas['tm_camp_id'],'name'),
						'tm_park' 			=> $this->getDefinedTable(Tour\ParkTable::class)->getColumn($getItineraryDatas['tm_park_id'],'name'),
						'package_id'		=> $form['pack'],
						'tm_activity_type_id'	=> $getItineraryDatas['tm_activity_type_id'],
						'tm_activities_id'	 	=> $getItineraryDatas['tm_activities_id'],
						'dzongkhag_id'	 		=> $getItineraryDatas['dzongkhag'],
						'tm_camp_id' 			=> $getItineraryDatas['tm_camp_id'],
						'tm_park_id' 			=> $getItineraryDatas['tm_park_id'],
						'author' 			=> $this->_author,
						'created'			=> $this->_created,
					);
					$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
				endforeach;
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$id));
			}
		
		}
		 $ViewModel = new ViewModel(array(
			'group_id'		=>$this->_id,
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'package' => $this->getDefinedTable(Tour\PackageTable::class)->getAll(),
			'user_id'		=> $this->_login_id,
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *  Save custom package by users Action
     */
	public function custompackageAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = [
				'tm_activity_type_id' => $form['tour_type'],
				'name'			=> $form['package'],
				'no_of_days' 	=> $form['nos_days'],
				'remark' 		=> '1',
				'author' 		=> $this->_author,
				'created' 		=> $this->_created,
			];
			$result = $this->getDefinedTable(Tour\PackageTable::class)->save($data);
			
			$groupPrograms = $this->getDefinedTable(Tour\ProgramTable::class)->get(['app_group_id' => $form['group_id']]);
			foreach($groupPrograms as $gpro){
				$itineraryData = [
					'app_package_id' 	=> $result,
					'tm_activity_type_id' => $gpro['tm_activity_type_id'],//$form['tour_type'],
					'tm_activities_id' 	=> $gpro['tm_activities_id'],
					'dzongkhag' 	=> $gpro['dzongkhag_id'],
					'tm_camp_id' 	=> $gpro['tm_camp_id'],
					'tm_park_id' 	=> $gpro['tm_park_id'],
					'author' 		=> $gpro['author'],
					'created' 		=> $gpro['created'],
				];
				
				$this->getDefinedTable(Tour\ItineraryTable::class)->save($itineraryData);
			}
			
			if($result):
				$this->flashMessenger()->addMessage("success^ Successfully Saved Package");
				return $this->redirect()->toRoute('tour', array('action'=>'program', 'id'=>$form['group_id']));
			else:	
				$this->flashMessenger()->addMessage("error^ Failed to save package");
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$form['group_id']));
			endif;
		}
		
		$ViewModel = new ViewModel(array(
			'group_id'		=> $this->_id,
			'activity_types' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	
	/*
	 * Function to load campsite
	*
	**/
	public function getcampsiteAction()
	{
		$form = $this->getRequest()->getPost();
		$dzoID = $form['dzo_id'];
		
		$campsite = $this->getDefinedTable(Tour\CampsiteTable::class)->get(array('dzongkhag_id' => $dzoID));
		
		$result = "<option value=''></option>";
		foreach ($campsite as $campsites):
			$result .= "<option value='" . $campsites['id'] . "'>" . $campsites['name'] . "</option>";
		endforeach;
		
		echo json_encode([
			'campsite' => $result
		]);
		exit;
	}
	/*
	 * Function to load campsite
	*
	**/
	public function getparkAction()
	{
		$form = $this->getRequest()->getPost();
		$dzoID = $form['dzo_id'];
			
		$parks = $this->getDefinedTable(Tour\ParkTable::class)->get(array('dzongkhag_id' => $dzoID));
		 
		$result = "<option value=''></option>";
		foreach ($parks as $pk):
			$result .= "<option value='" . $pk['id'] . "'>" . $pk['name'] . "</option>";
		endforeach;
		
		echo json_encode([
			'park' => $result
		]);
		exit;
	}/*
	 * Function to get hotel based on dzo
	*
	**/
	public function gethotelAction()
	{
		$form = $this->getRequest()->getPost();
		$dzoID = $form['dzo_id'];
			
		$hotel = $this->getDefinedTable(Tour\HotelTable::class)->get(array('dzongkhag_id' => $dzoID));
		 
		$result = "<option value=''></option>";
		foreach ($hotel as $htl):
			$result .= "<option value='" . $htl['id'] . "'>" . $htl['hotel_name'] . "</option>";
		endforeach;
		
		echo json_encode([
			'hotel' => $result
		]);
		exit;
	}
	/*
	 * Function to load campsite
	*
	**/
	public function getsubactivityAction()
	{
		$form = $this->getRequest()->getPost();
		$activity = $form['activity_id'];
		
		$subact = $this->getDefinedTable(Tour\SubActivityTable::class)->get(array('activity_id' => $activity));
		
		$result = "<option value=''></option>";
		foreach ($subact as $subacts):
			$result .= "<option value='" . $subacts['id'] . "'>" . $subacts['name'] . "</option>";
		endforeach;
		
		echo json_encode([
			'sub_act' => $result
		]);
		exit;
	}
	/**
     *   Add sub group  Action:
     */
	public function addsubgroupAction()
    {	
		$this->init();
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			/* if($form['pax'] ==0 or $form['pax'] > $form['ppax'] ):
				$this->flashMessenger()->addMessage("error^ Failed to add sub group");
				return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['groupid']));
			endif; */
			foreach($this->getDefinedTable(Tour\GroupTable::class)->get($form['groupid']) as $groupDtls);
			$data = array(
				'tg_no'		    	=> $form['tg_no'],
				'tm_tour_group_no_id'	=> $groupDtls['tm_tour_group_no_id'],
				'attach_folder'		 	=> $groupDtls['attach_folder'],
				'tm_transaction_id'	 	=> $groupDtls['tm_transaction_id'],
				'tm_tourist_type_id' 	=> $groupDtls['tm_tourist_type_id'],
				'tourist_source'	 	=> $groupDtls['tourist_source'],
				'agent'		    	 	=> $groupDtls['agent'],
				
				'status'		=> '1',
				'application_date'		=> date('Y-m-d'),
				'group_name' 	=> $form['sgname'],
				'pax'		    => $form['pax'],
				'parent'		=> $form['groupid'],
				'subgroup'		=> '1', //yes
				'author' 		=> $this->_author,
				'created'		=> $this->_created,
			);

			$update = array(
				'id'               	=> $form['groupid'],
				'sub_group_status' 	=> 1,
				'modified'	    	=>$this->_modified,
			);

			$result  = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($update);
			if($result > 0):
				$this->flashMessenger()->addMessage("success^ Sub group added");
				return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['groupid']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add Sub group ");
				return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['groupid']));
			endif;

		}
        $ViewModel = new ViewModel(array(
			'id'             => $this->_id,
			'groupDetail'   => $this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$this->_id)),
			'trans_obj'     => $this->getDefinedTable(Tour\TransactionTable::class),
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	public function overviewAction()
    {	
		$this->init();
		$getMaxStep = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
		if($getMaxStep <=3):
			$data=array(
				'id'       =>$this->_id,
				'status'   =>2,
				'max_step' =>4,
			);
			$update_steper=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
		endif;
		$getFlightId=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
		foreach($getFlightId as $getFlightIds);
		
		$Entrydata =array();
		$Exitdata =array();
		/* if($getFlightIds['entry_mode']==0 And $getFlightIds['entry_arrangement']==0):	
			$getEntryDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
			foreach($getEntryDetail as $getEntryDetails);
			$Entrydatas =array(
				'id'    =>$getEntryDetails['id'],
				'edate' =>$getEntryDetails['entry_date'],
			);
			array_push($Entrydata,$Entrydatas);
		else:
			$getEntryDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
			foreach($getEntryDetail as $getEntryDetails);
			$Entrydatas =array(
				'id'    =>$getEntryDetails['id'],
				'edate' =>$getEntryDetails['entry_date'],
			);
			array_push($Entrydata,$Entrydatas);
		endif;
		if($getFlightIds['exit_mode']==0 And $getFlightIds['exit_arrangement']==0):
			$getExitDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
			foreach($getExitDetail as $getExitDetails);
			$Exitdatas =array(
				'id'     =>$getExitDetails['id'],
				'exdate' =>$getExitDetails['exit_date'],
			);
			array_push($Exitdata,$Exitdatas);
		else:
			$getExitDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
			foreach($getExitDetail as $getExitDetails);
			$Exitdatas =array(
				'id' =>$getExitDetails['id'],
				'exdate' =>$getExitDetails['exit_date'],
			);
			array_push($Exitdata,$Exitdatas);
		endif; */
		$userData = [
			'user_id'	=> $this->_login_id,
			'user_role'	=> $this->_login_role,
		//'user_subrole'	=> $this->_login_subrole,
			'admin_role'	=> $this->_highest_role,
		];
        return new ViewModel(array(
			'title'     		=>'Overview Details',
			'id'         		=>$this->_id,
			'userData'         	=>$userData,
			'group_data' 		=>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'trans_obj' 		=>$this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  =>$this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=>$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			'flight_data' 		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'package_obj'       =>$this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' =>$this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'activitiesObj' 	=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzoObj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'sp_hotel_obj' 	    =>$this->getDefinedTable(Tour\HotelTable::class),
			'hotel_obj' 	    =>$this->getDefinedTable(Tour\ProgramTable::class),
			'individual_data_obj'=>$this->getDefinedTable(Tour\IndividualTable::class),
			'individual_data'   =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'hotel_detail'      =>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'flight_detail'     =>$this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'entry'    		    =>$Entrydata,
			'exit'     			=>$Exitdata,
			'assign_guide'      =>$this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'assign_guide_obj'  =>$this->getDefinedTable(Tour\AssignguideTable::class),
			'guide_obj'         =>$this->getDefinedTable(Tour\GuideTable::class),
			'guide_type_obj'    =>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'transport'         =>$this->getDefinedTable(Tour\TransportTable::class)->get(array('app_group_id'=>$this->_id)),
			'transport_obj' 	=>$this->getDefinedTable(Tour\TransportTable::class),
			'veh_obj' 			=>$this->getDefinedTable(Tour\VehicleTable::class),
			'dri_obj' 			=>$this->getDefinedTable(Tour\DriverTable::class),
			'subgroupdata'      =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
			'flightObj'         =>$this->getDefinedTable(Tour\FlightTable::class),
			'role'              =>$this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]),
			'hotel'		        =>$this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'hotelcat_obj'	    =>$this->getDefinedTable(Tour\HotelcatTable::class),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzo' 			    =>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotelStatusObj'    => $this->getDefinedTable(Acl\StatusTable::class),
			'user_id'	  		=> $this->_login_id,
			'notifyObj'			=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'		=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'programObj'  		=>$this->getDefinedTable(Tour\ProgramTable::class),
			'groupObj' 			=>$this->getDefinedTable(Tour\GroupTable::class),
			'csiteObj' 		 	=> $this->getDefinedTable(Tour\CampsiteTable::class),
			'campmanagerObj' 	=> $this->getDefinedTable(Tour\CampmanagerTable::class),
			'parksObj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			'indiv_flight'	    => $this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'flightnoObj'       =>$this->getDefinedTable(Tour\FlightNoTable::class),
			'flightfareObj'     =>$this->getDefinedTable(Tour\FlightfareTable::class),
			'domes_flight'	   	=> $this->getDefinedTable(Tour\Individual_domesflightTable::class)->get(array('app_group_id'=>$this->_id)),
			'roomcat'		    =>$this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'roomcatObj'		=>$this->getDefinedTable(Tour\RoomcatTable::class),
			'statusObj'			=>$this->getDefinedTable(Acl\StatusTable::class),
			'trek_detail' 		=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'hotel_indiv_detail'=> $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'special_arr_detail'=> $this->getDefinedTable(Tour\Special_arrangemntTable::class)->get(array('app_group_id'=>$this->_id)),
			'trek_indiv_detail' => $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
			// 'vect' => $this->getDefinedTable(Tour\VehicleTypeTable::class)->getAll(),
			// 'vecn' => $this->getDefinedTable(Tour\VehicleDetailTable::class)->getAll(),
			'vecn_obj' => $this->getDefinedTable(Tour\VehicleDetailTable::class),
			'fliightstatusObj' => $this->getDefinedTable(Tour\FlightStatusTable::class),
		));
    }
	/*
	 *  Notify from File manager
	*
	**/
	public function processnotifyAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		$param = explode('-', $this->_id);
		$groupID = $param[0]; //
		$inchargeManager = $param[1]; //notified to 
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'tg_no');
            $getParentId = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'parent');
			$group_data=$this->getDefinedTable(Tour\GroupTable::class)->get($groupID);
			switch($inchargeManager){
				case 1: //Hotel manager
					$data = ['id' => $groupID, 'hotel_status' => 1];
					//notification datas
					$route = 'hotel';
					$action = 'manageongoing';
					$desc = 'Reserve Hotel for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					//notify datas
					$role = 24; /*$subrole = 3;*/
					break;
				case 2: //Flight manager
					$data = ['id' => $groupID, 'flight_status' => 1];
					$route = 'flight';
					$action = 'manageflight';
					$desc = 'Reserve Flight for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 23; /*$subrole = 2;*/
					break;
				case 3: //Executive manager
					$data = ['id' => $groupID, 'guide_status' => 1];
			        $route = 'exe';
					$action = 'manageguide';
					$desc = 'Assign Guide for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 28; /*$subrole = 7*/;
					break;
				case 4: //Transport manager
					$data = ['id' => $groupID, 'transport_status' => 1];
					$route = 'trans';
					$action = 'grouptransport';
					$desc = 'Reserve Transport for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 25; /*$subrole = 4;*/
					break;
				case 5: //Visa manager
					$data = ['id' => $groupID, 'visa_status' => 1];
					$route = 'visa';
					$action = 'managevisa';
					$desc = 'Apply Visa for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 27;/* $subrole = 6;*/
					break;
				case 7: //Trek manager
					$data = ['id' => $groupID, 'trek_status' => 1];
					$route = 'trans';
					$action = 'grouptrek';
					$desc = 'Arrange Trek for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 30;/* $subrole = 6;*/
					break;
				case 8://all users
					$data = ['id' => $groupID, 'hotel_status' => 1,'flight_status' => 1,'transport_status' => 1,'guide_status' => 1,'visa_status' => 1,'trek_status' => 1];
					//notification datas
					$route = ['hotel','flight','trans','exe','visa'];
					$action = ['manageongoing','manageflight','grouptransport','manageguide','managevisa','grouptrek'];
					$desc = 'Arrange for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					//notify datas
					$role = [23,24,25,26,27,28,30];/*$subrole = 3;*/
			}
			//notification
			$notification = [
				'route'		    => $route,
				'action'	    => $action,
				'key'		    => $groupID,
				'description'	=> $desc,
				'message'	    => $form['msg'],
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//if(empty($role)): $role==99;endif;
			$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=> $role]);
			foreach($hotel_reservation as $hotel_reservations){
				$notify = [
					'notification'	=>$notification_result,
					'user'			=>$hotel_reservations['id'],
					'type'			=>1,
					'author' 	    =>$this->_author,
					'created'		=>$this->_created,
				];
				//echo'<pre>';print_r($notify); exit;
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'attach_folder');
				//echo'<pre>';print_r($file); exit;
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
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750);
						} 
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $groupID,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> implode(',', $form['attachTo']),
									'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);								
						}
				 	}
				} 
			}/*attachment ends here */
			foreach($group_data as $group_datas);
			if($result > 0):
				if($group_datas['parent']!=0):
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$groupID));
				else:
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$groupID));
				endif; 
			else:
				$this->flashMessenger()->addMessage("error^ could not notified");
			endif;
			
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $groupID,
			'filesManager' => $inchargeManager,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} 
	/*NOTIFY ALL*/
		public function processnotifyallAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		$param = explode('-', $this->_id);
		$groupID = $param[0]; //
		$inchargeManager = $param[1]; //notified to 
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'tg_no');
            $getParentId = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'parent');
			$group_data=$this->getDefinedTable(Tour\GroupTable::class)->get($groupID);
			switch($inchargeManager){
				case 8: //Hotel manager
						$data = ['id' => $groupID, 'hotel_status' => 1,'flight_status' => 1,'transport_status' => 1,'guide_status' => 1,'visa_status' => 1,'trek_status' => 1];
				break;
				case 8: //Flight manager
						$data = ['id' => $groupID, 'hotel_status' => 1,'flight_status' => 1,'transport_status' => 1,'guide_status' => 1,'visa_status' => 1,'trek_status' => 1];
				break;
				
			}
	
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'attach_folder');
				//echo'<pre>';print_r($file); exit;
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
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750);
						} 
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $groupID,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'message' 	    => $form['message'],
									'attach_to' 	=> implode(',', $form['attachTo']),
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);								
						}
				 	}
				} 
			}/*attachment ends here */
			foreach($group_data as $group_datas );
			if($result > 0):
				if($group_datas['parent']!=0):
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$groupID));
				else:
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$groupID));
				endif; 
			else:
				$this->flashMessenger()->addMessage("error^ could not notified");
			endif;
			
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $groupID,
			'filesManager' => $inchargeManager,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} 
	/*
	 * Function to retrieve program from Custom itinerary, for sub group
	*
	**/
	public function addsubcustomprogramAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			if($form['group_id']){//if added from itinerary
				$id = $form['group_id'];
				$getItineraryData = $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$form['pack']));
				foreach($getItineraryData as $getItineraryDatas):
					$data = array(
						'app_group_id'		=> $id,
						'package'		    => $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$getItineraryDatas['tm_activity_type_id']],'name'),
						'tm_activity_type'	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($getItineraryDatas['tm_activity_type_id'],'name'),
						'tm_activities'	 	=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($getItineraryDatas['tm_activities_id'],'name'),
						'dzongkhag'	 		=> $this->getDefinedTable(Administration\DistrictTable::class)->getColumn($getItineraryDatas['dzongkhag'],'name'),
						'tm_camp' 			=> $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($getItineraryDatas['tm_camp_id'],'name'),
						'tm_park' 			=> $this->getDefinedTable(Tour\ParkTable::class)->getColumn($getItineraryDatas['tm_park_id'],'name'),
						'package_id'		=> $form['pack'],
						'tm_activity_type_id'	=> $getItineraryDatas['tm_activity_type_id'],
						'tm_activities_id'	 	=> $getItineraryDatas['tm_activities_id'],
						'dzongkhag_id'	 		=> $getItineraryDatas['dzongkhag'],
						'tm_camp_id' 			=> $getItineraryDatas['tm_camp_id'],
						'tm_park_id' 			=> $getItineraryDatas['tm_park_id'],
						'author' 			=> $this->_author,
						'created'			=> $this->_created,
					);
					$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
				endforeach;
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				$groupID = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'parent');
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$groupID));
			}
		
		}
		 $ViewModel = new ViewModel(array(
			'group_id'		=>$this->_id,
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'user_id'		=> $this->_login_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/*
	 * Subgroup Notify Flight reservation
	*
	**/
	public function subnotifyflightAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'flight',
				'action'	    => 'manageflight',
				'key'		    => $form['group_id'],
				'description'	=> 'Reserve Flight for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>2]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupflightTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'            =>$getSubflightIds['id'],
				'reservation'    =>1,
				
				'flight_status'    =>1,
				'flight_msg'	=>$form['msg'],
			);
			$data = array(
				'id'            =>$form['group_id'],
				'flight_status' =>1,
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupflightTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified to hotel reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
			'id' => $this->_id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	
	/*
	 * Subgroup Notify Hotel reservation date:18/07/19*******************************************
	*
	**/
	public function subnotifyhotelAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>';print_r($form); exit;
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'hotel',
				'action'	    => 'manageongoing',
				'key'		    => $form['group_id'],
				'description'	=> 'Reserve Hotel for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			//echo '<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>3]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'           	    =>$getSubflightIds['id'],
				'hotel_status'    =>1,
				
			);
			//echo '<pre>';print_r($dataa); exit;
			$data = array(
				'id'            =>$form['group_id'],
				'hotel_status'  =>1,
				'hotel_msg'	    =>$form['msg'],
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified to hotel reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
		//	'id' => $this->_id,
		'group_id' 	 => $this->_id,	
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	
	/*
	 * Subgroup Notify Hotel reservation date:19/07/19*******************************************
	*
	**/
	public function subnotifyexeAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>';print_r($form); exit;
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'exe',
				'action'	    => 'manageguide',
				'key'		    => $form['group_id'],
				'description'	=> 'Assign Guide for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			//echo '<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3,'subrole'=>7]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'           	    =>$getSubflightIds['id'],
				'guide_status'      =>1,
				
			);
			//echo '<pre>';print_r($dataa); exit;
			$data = array(
				'id'            =>$form['group_id'],
				'guide_status'  =>11,
				'guide_msg'	    =>$form['msg'],
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified to hotel reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
		//	'id' => $this->_id,
		'group_id' 	 => $this->_id,	
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
		/**
	 *  Notify Subgroup Transport Action:date 18/09/19*********************************************************************************
	 *
	
	**/
	public function subnotifytransportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>';print_r($form); exit;
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'trans',
				'action'	    => 'grouptransport',
				'key'		    => $form['group_id'],
				'description'	=> 'Assign Guide for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			//echo '<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>4]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'           	    =>$getSubflightIds['id'],
				'trans_status'      =>1,
				
			);
			//echo '<pre>';print_r($dataa); exit;
			$data = array(
				'id'            =>$form['group_id'],
				'transport_status'  =>11,
				'transport_msg'	    =>$form['msg'],
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not be notified to transport reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
		//	'id' => $this->_id,
		'group_id' 	 => $this->_id,	
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/*
	 * Subgroup Notify Visa reservation date:19/07/19*******************************************
	*
	**/
	public function subnotifyvisaAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>';print_r($form); exit;
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'visa',
				'action'	    => 'manageinter',
				'key'		    => $form['group_id'],
				'description'	=> 'Assign Guide for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			//echo '<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>6]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'           	    =>$getSubflightIds['id'],
				'visa_status'       =>1,
				
			);
			//echo '<pre>';print_r($dataa); exit;
			$data = array(
				'id'            =>$form['group_id'],
				'visa_status'   =>11,
				'visa_msg'	    =>$form['msg'],
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified to hotel reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
		//	'id' => $this->_id,
		'group_id' 	 => $this->_id,	
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
		/*
	 * Subgroup Notify Visa reservation date:19/07/19*******************************************
	*
	**/
	public function subnotifyvisaregAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>';print_r($form); exit;
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			//notification
			$notification = [
				'route'		    => 'visa',
				'action'	    => 'manageregional',
				'key'		    => $form['group_id'],
				'description'	=> 'Assign Guide for Sub group '.'<span class="text-danger">'.$getSubgroupIds['sub_group_name'].'</span>'.', Tour Group No <span class="text-info">'.$getSubgroupIds['tg_no'].'</span>',
				'created'		=> $this->_created,
			];
			//echo '<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$flight_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>6]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			
			$getSubflightId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubflightId as $getSubflightIds);
			$dataa = array(
				'id'           	    =>$getSubflightIds['id'],
				'visa_status'       =>1,
				
			);
			//echo '<pre>';print_r($dataa); exit;
			$data = array(
				'id'            =>$form['group_id'],
				'visa_status'   =>11,
				'visa_msg'	    =>$form['msg'],
			);
			$resultt=$this->getDefinedTable(Tour\SubgroupTable::class)->save($dataa);
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified to hotel reservation");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
		//	'id' => $this->_id,
		'group_id' 	 => $this->_id,	
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/*
	 *Cancel  Group Action
	*
	**/
	public function cancelgroupAction()
	{
		$this->init();
		$data = array(
				'id' =>$this->_id,
				'group_status' =>1,
			);
			//echo '<pre>'; print_r($data); exit;
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully cancelled");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ could not  cancel the  group");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$this->_id));
			endif;
		
		return new ViewModel(array(
			'id' => $this->_id,
		));
	}
	
	/**
     *   Restore  Group Action
     */
	public function restoregroupAction()
	{
		$this->init();
		$data = array(
				'id' =>$this->_id,
				'group_status' =>0,
			);
			//echo '<pre>'; print_r($data); exit;
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully cancelled");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ could not  cancel the  group");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$this->_id));
			endif;
		
		return new ViewModel(array(
			'id' => $this->_id,
		));
	 }
	
	/**
	 * @return image | pdf
	 * @usage documents are kept at highly secured non-public locations and this method reads and renders the document over the browser
	 */
	 /* modified by pema selden*/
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
		//print_r($attachment_details); exit;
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
	/**
	 * mime and load file
	 */
	protected function __file($file, $name)
	{
		// file exists
		if ( !(file_exists($file) && is_readable($file)) ):
		header("HTTP/1.0 404 Not Found");
		echo "<h3>Error 404 | File Not Found</h3><hr />";
		echo basename($file);	
		return;
		endif;

	 	// mime
		$path = pathinfo($file);
		$ext = $path['extension']; 
	   switch ($path['extension']):
		case 'png':case 'PNG':
		case 'jpg':case 'JPG':
		case 'jpeg':case 'JPEG':
		case 'gif':
		case 'mp4':
			       $header = 'image/png';
		break;
	
		case 'pdf':
					$header = 'application/pdf';
					break;
	
		case 'xls':
		case 'xlsx':
					$header = 'application/octet-stream';
					break;
	
		case 'doc':
		case 'docx':
					$header = 'application/word';
					break;
	
		case 'txt':
					$header = 'text/plain';
					break;
			endswitch;
	     
			header('Content-Type: '.$header);
			header('Content-Disposition: attachment; filename="' . $name .'.'.$ext. '"');
			readfile($file);
			
		 /*   $response = new \Zend\Http\Response();	   
		  
			// set the HTTP headers
		    $response->getHeaders()->addHeaderLine('Content-Transfer-Encoding', 'binary');
	        $response->getHeaders()->addHeaderLine('Content-Type', $header);			
			$response->getHeaders()->addHeaderLine('Content-Length', mb_strlen($file));  
			// load the file to send into the body
		
		    $response->setContent($file);
		   return $response; */
	}
	/**
	 *removing a licence
	 **/
	public function removeAction()
	{
		$this->init();

		$id = $this->params()->fromRoute('id');
		$attachment_details = $this->getDefinedTable(Acl\AttachmentTable::class)->get($id);
		if(sizeof($attachment_details) > 0 ):
			foreach ($attachment_details as $dtl);
			//if($dtl['author'] != $this->_login_id || ){	//if user is not application author
			//	$ViewModel = new ViewModel();
			//	$ViewModel->setTemplate('error/404.phtml');
			//	return $ViewModel;
			//}else{
				$process = $dtl['process'];
				$process_id = $dtl['process_id'];
				$file_folder = $dtl['file_folder'];
				$attachment_name = $dtl['attachment'];
				$description = $dtl['description'];	
				//$file_count = $this->getDefinedTable(AttachmentTable::class)->getCount('id',array('process'=>$process,'process_id'=>$process_id));
				
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn($process, $column='file_folder');
				$file_link = $this->_dir . DIRECTORY_SEPARATOR .$folder_name. DIRECTORY_SEPARATOR .$file_folder;
				$physical_count = count(scandir($file_link)) - 2;
				$fileName = $this->_dir . DIRECTORY_SEPARATOR .$folder_name. DIRECTORY_SEPARATOR .$file_folder. DIRECTORY_SEPARATOR .$attachment_name;
				
				if ( (file_exists($fileName) && is_readable($fileName))):
					if( !@is_dir($fileName) ):
						@unlink($fileName);
					endif;			   
				endif;
				
				if($physical_count == 1 && $file_count == 1):
					rmdir($file_link);
				endif;
				
				$this->getDefinedTable(Acl\AttachmentTable::class)->remove($id);
				$this->flashMessenger()->addMessage("success^ Attachment successfully removed.");
			//}
		else:
		   $this->flashMessenger()->addMessage("error^ Attachment not able to remove.");
		endif;
		
		$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
		return $this->redirect()->toUrl($redirectUrl);	
	}
	/*
	 *  Notify from File manager with attach
	*/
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
			
			$attachList = $form['attachTo'];
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'group_name');
			for($i=0;$i<sizeof($attachList);$i++){
				switch($attachList[$i]){
					case 1: //Hotel manager
						//notification datas
						$route = 'hotel';
						$action = 'manageongoing';
						//notify datas
						$role = 24;
						break;
					case 2: //Flight manager
						$route = 'flight';
						$action = 'manageflight';
						$role = 23; 
						break;
					case 3: //Executive manager
						$route = 'exe';
						$action = 'manageguide';
						$role = 28; 
						break;
					case 4: //Transport manager
						$route = 'trans';
						$action = 'grouptransport';
						$role = 25; 
						break;
					case 5: //Visa manager
						$route = 'visa';
						$action = 'managevisa';
						$role = 27; 
						break;
					case 7: //Visa manager
						$route = 'trans';
						$action = 'grouptrek';
						$role = 30; 
						break;
				}
				//notification
				$notification = [
					'route'		    => $route,
					'action'	    => $action,
					'key'		    => $id,
					'description'	=> $form['description'].' for Tour Group No. <span class="text-info">'.$getTGno.'</span>',
					'message'	    => $form['msg'],
					'created'		=> $this->_created,
				];
				//echo'<pre>';print_r($notification); exit;
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notify
				$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=> $role]);
				foreach($hotel_reservation as $hotel_reservations){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $hotel_reservations['id'],
						'type'			=> 1,
						'author' 	    => $this->_author,
						'created'		=> $this->_created,
					];
					//echo'<pre>';print_r($notify); exit;
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
			} 
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'attach_folder');
				//echo'<pre>';print_r($sub_FolderName); exit;
				$fileName_real = substr($file['name'], 0, strpos($file['name'], "."));
				$ext = substr(strrchr($file['name'], "."), 1);
				
				if(in_array($ext, $this->_fileExts)){
					if($file['size'] > $this->_maxSize ){
						$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts file size of ".$this->_maxSizeMB."MB or less.");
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

						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						
						//echo $resultw; exit;
						//echo'<pre>';print_r($attachments); exit;
						if($resultw){
													
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $id,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> implode(',', $form['attachTo']),
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$result = $this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
							$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
						} else{
							$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
						} 
					}
				}
			}//attac ends here//
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Attached Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$id));
			else:
				$this->flashMessenger()->addMessage("error^ could not notify and attach.");
			endif;
		}
		$viewModel =  new ViewModel(array(
			'id' => $id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/**
     *  Add itinerary details Action
     */
	public function addsubactprogrmAction()
	{	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$sub_activity         = implode(',',$form['sub_activity']);
			$data = array(
				'id'	    			=>$form['package_id'],
				'app_group_id'	    	=>$form['group_id'],
				'date'					=>date('Y-m-d', strtotime($form['date'])),
				'tm_activity_type_id'	=>$form['atype'],
				'tm_activities_id'	 	=>$form['activity'],
				'sub_activity_name'	    =>$sub_activity,
				'author' 			    =>$this->_author,
				'created'			    =>$this->_created,
				'modified'	    	    =>$this->_modified,
			);
			//echo'<pre>';print_r($data); exit;
		//	$getPackageId=$this->getDefinedTable(Tour\Sub_ItineraryTable::class)->getColumn($form['package_id'], 'app_package_id' );
			$result = $this->getDefinedTable(Tour\SubActivity_programTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully edited");
				return $this->redirect()->toRoute('tour', array('action'=>'program', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('tour', array('action'=>'program', 'id'=>$form['group_id']));
			endif;
		
		}
		 $ViewModel = new ViewModel(array(
		    'package_id'	 =>$this->_id,
			'Activity_type'  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activities'     => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'dzo' 			 => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'subactivity'    => $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
			'subObj'         => $this->getDefinedTable(Tour\SubActivityTable::class),
			'itinerary' 	 => $this->getDefinedTable(Tour\SubActivity_programTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *  Add itinerary details Action
     
	public function addsubactprogrmAction()
	{	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$sub_activity         = implode(',',$form['sub_activity']);
			$data = array(
				'id'	    			=>$form['package_id'],
				'app_group_id'	    	=>$form['group_id'],
				//'date'					=>date('Y-m-d', strtotime($form['date'])),
				'tm_activity_type_id'	=>$form['atype'],
				'tm_activities_id'	 	=>$form['activity'], 
				'sub_activity_name'	    =>$sub_activity,
				'author' 			    =>$this->_author,
				'created'			    =>$this->_created,
				'modified'	    	    =>$this->_modified,
			);
			//echo'<pre>';print_r($data); exit;
		//	$getPackageId=$this->getDefinedTable(Tour\Sub_ItineraryTable::class)->getColumn($form['package_id'], 'app_package_id' );
			$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully edited");
				return $this->redirect()->toRoute('tour', array('action'=>'program', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('tour', array('action'=>'program', 'id'=>$form['group_id']));
			endif;
		
		}
		 $ViewModel = new ViewModel(array(
		    'package_id'	 =>$this->_id,
			'Activity_type'  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activities'     => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'dzo' 			 => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'subactivity'    => $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
			'subObj'         => $this->getDefinedTable(Tour\SubActivityTable::class),
			'itinerary' 	 => $this->getDefinedTable(Tour\ProgramTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/*
	*Delete Subactivity Program
	*/
	public function deletesubactprogrmAction()
	{
	
		$this->init();
		
		$data = $this->_id;
		//echo '<pre>'; print_r($data); exit;
		$this->getDefinedTable(Tour\SubActivity_programTable::class)->remove($data);
	    $this->flashMessenger()->addMessage("success^ Successfully Deleted");
		
		$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
		return $this->redirect()->toUrl($redirectUrl);	
	}
	/**
     *    Subgroup details Action
     */
	public function subgroupAction()
    {	
		$this->init();
	   $ViewModel = new ViewModel(array(
			'title'     		=> 'Subgroup Details',
			'id'         		=> $this->_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'subgroupdata'      =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
		
		));
		$ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *    Guest Information Sheet Action
     */
	public function guestinfosheetAction()
    {	
		$this->init();
		$getMaxStep = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
		if($getMaxStep <=3):
			$data=array(
				'id'       =>$this->_id,
				'status'   =>2,
				'max_step' =>4,
			);
			$update_steper=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
		endif;
		$getFlightId=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
		foreach($getFlightId as $getFlightIds);
		
		$Entrydata =array();
		$Exitdata =array();
		$userData = [
			'user_id'	=> $this->_login_id,
			'user_role'	=> $this->_login_role,
			// 'user_subrole'	=> $this->_login_subrole,
			'admin_role'	=> $this->_highest_role,
		];
		// $sub_group =$this->getDefinedTable(Tour\GroupTable::class)->get(array($this->_id,'parent'=>$getFlightIds)); yaezer comment 
		// foreach ($sub_group as $sub_groups); yaezer comment
		//    $sub_flight=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$sub_groups['id']));
		//    $Alldetails=$this->getDefinedTable(Tour\GroupTable::class)->getSubgroupDetails(['parent' =>$sub_groups['id']]);
		// echo'<pre>';print_r($Alldetails);exit;
       return new ViewModel(array(
			'title'     		=>'Overview Details',
			'id'         		=>$this->_id,
			'userData'         	=>$userData,
			'group_data' 		=>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'trans_obj' 		=>$this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  =>$this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=>$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			'flight_data' 		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'package_obj'       =>$this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' =>$this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'activitiesObj' 	=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzoObj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'sp_hotel_obj' 	    =>$this->getDefinedTable(Tour\HotelTable::class),
			'hotel_obj' 	    =>$this->getDefinedTable(Tour\ProgramTable::class),
			'individual_data_obj'=>$this->getDefinedTable(Tour\IndividualTable::class),
			'individual_data'   =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'hotel_detail'      =>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'flight_detail'     =>$this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'entry'    		    =>$Entrydata,
			'exit'     			=>$Exitdata,
			'assign_guide'      =>$this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'assign_guide_obj'  =>$this->getDefinedTable(Tour\AssignguideTable::class),
			'guide_obj'         =>$this->getDefinedTable(Tour\GuideTable::class),
			'guide_type_obj'    =>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'transport'         =>$this->getDefinedTable(Tour\TransportTable::class)->get(array('app_group_id'=>$this->_id)),
			'transport_obj' 	=>$this->getDefinedTable(Tour\TransportTable::class),
			'veh_obj' 			=>$this->getDefinedTable(Tour\VehicleTable::class),
			'dri_obj' 			=>$this->getDefinedTable(Tour\DriverTable::class),
			'subgroupdata'      =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
			'flightObj'         =>$this->getDefinedTable(Tour\FlightTable::class),
			'role'              =>$this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]),
			'hotel'		        =>$this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'hotelcat_obj'	    =>$this->getDefinedTable(Tour\HotelcatTable::class),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzo' 			    =>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'sp_hotel_obj' 	    =>$this->getDefinedTable(Tour\HotelTable::class),
			'hotelStatusObj'    => $this->getDefinedTable(Acl\StatusTable::class),
			'user_id'	  		=> $this->_login_id,
			'notifyObj'			=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'		=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'programObj'  		=>$this->getDefinedTable(Tour\ProgramTable::class),
			'groupObj' 			=>$this->getDefinedTable(Tour\GroupTable::class),
			'csiteObj' 		 	=> $this->getDefinedTable(Tour\CampsiteTable::class),
			'campmanagerObj' 	=> $this->getDefinedTable(Tour\CampmanagerTable::class),
			'parksObj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			'indiv_flight'	    => $this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'flightnoObj'       =>$this->getDefinedTable(Tour\FlightNoTable::class),
			'flightfareObj'     =>$this->getDefinedTable(Tour\FlightfareTable::class),
			'domes_flight'	   	=> $this->getDefinedTable(Tour\Individual_domesflightTable::class)->get(array('app_group_id'=>$this->_id)),
			'roomcat'		    =>$this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'roomcatObj'		=>$this->getDefinedTable(Tour\RoomcatTable::class),
			'statusObj'			=>$this->getDefinedTable(Acl\StatusTable::class),
			'trek_detail' 		=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'hotel_indiv_detail'=> $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'trek_indiv_detail' => $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'spl_arr_detail'	=> $this->getDefinedTable(Tour\Special_arrangemntTable::class)->get(array('app_group_id'=>$this->_id)),
			'guide_detail'		=> $this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'prog_data_obj'     => $this->getDefinedTable(Tour\PackageNameTable::class),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
			// 'sub_group'			=>$sub_group, yaezer comment 
			// 'sub_flight'		=>$sub_flight,
			// 'Alldetails'		=>$Alldetails,
		
		
		));
    }
	
/************************************************************************SUBGROUP***************************************************************************/
	
	/**
     *    Subgroup Over view  Action
     */
	public function suboverviewAction()
    {	
		$this->init();
		$Entrydata =array();
		$Exitdata =array();
		$userData = [
			'user_id'	=> $this->_login_id,
			'user_role'	=> $this->_login_role,
			// 'user_subrole'	=> $this->_login_subrole,
			'admin_role'	=> $this->_highest_role,
		];
		// echo'<pre>';print_r($userData);
		$parent_id=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id,'parent');
		 return new ViewModel(array(
			'title'     		=>'Overview Details',
			'id'         		=>$this->_id,
			'userData'         	=>$userData,
			'group_data' 		=>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'trans_obj' 		=>$this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  =>$this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=>$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			'Parflight_data' 		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$parent_id)),
			'flight_data' 		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'package_obj'       =>$this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' =>$this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'activitiesObj' 	=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			
			'dzoObj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'sp_hotel_obj' 	    =>$this->getDefinedTable(Tour\HotelTable::class),
			'hotel_obj' 	    =>$this->getDefinedTable(Tour\ProgramTable::class),
			'individual_data_obj'=>$this->getDefinedTable(Tour\IndividualTable::class),
			'individual_data'   =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'Parhotel_detail'   =>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$parent_id)),
			'hotel_detail'      =>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'flight_detail'     =>$this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'entry'    		    =>$Entrydata,
			'exit'     			=>$Exitdata,
			'assign_guide'      =>$this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'assign_guide_obj'  =>$this->getDefinedTable(Tour\AssignguideTable::class),
			'guide_obj'         =>$this->getDefinedTable(Tour\GuideTable::class),
			'guide_type_obj'    =>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'transport'         =>$this->getDefinedTable(Tour\TransportTable::class)->get(array('app_group_id'=>$this->_id)),
			'transport_obj' 	=>$this->getDefinedTable(Tour\TransportTable::class),
			'veh_obj' 			=>$this->getDefinedTable(Tour\VehicleTable::class),
			'dri_obj' 			=>$this->getDefinedTable(Tour\DriverTable::class),
			'subgroupdata'      =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
			'flightObj'         =>$this->getDefinedTable(Tour\FlightTable::class),
			'role'              =>$this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>22]),
			'hotel'		        =>$this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'hotelcat_obj'	    =>$this->getDefinedTable(Tour\HotelcatTable::class),
			'dzo_obj' 			=>$this->getDefinedTable(Administration\DistrictTable::class),
			'dzo' 			    =>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'sp_hotel_obj' 	    =>$this->getDefinedTable(Tour\HotelTable::class),
			'hotelStatusObj'    => $this->getDefinedTable(Acl\StatusTable::class),
			'user_id'	  		=> $this->_login_id,
			'notifyObj'			=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'		=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'programObj'  		=>$this->getDefinedTable(Tour\ProgramTable::class),
			'groupObj' 			=>$this->getDefinedTable(Tour\GroupTable::class),
			'csiteObj' 		 	=> $this->getDefinedTable(Tour\CampsiteTable::class),
			'parksObj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			'indiv_flight'	    => $this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)),
			'flightnoObj'       =>$this->getDefinedTable(Tour\FlightNoTable::class),
			'flightfareObj'     =>$this->getDefinedTable(Tour\FlightfareTable::class),
			'domes_flight'	   	=> $this->getDefinedTable(Tour\Individual_domesflightTable::class)->get(array('app_group_id'=>$this->_id)),
			'roomcat'		    =>$this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'roomcatObj'		=>$this->getDefinedTable(Tour\RoomcatTable::class),
			'statusObj'		    =>$this->getDefinedTable(Acl\StatusTable::class),
			'trek_detail' 		=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'hotel_indiv_detail'=> $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'trek_indiv_detail'=> $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$this->_id)),
			'itinerary' 	 	=> $this->getDefinedTable(Tour\SubActivity_programTable::class)->get(array('app_group_id'=>$this->_id)),
			'Activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activity' 			=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'SubActivityObj'    => $this->getDefinedTable(Tour\SubActivityTable::class),
			'special_arr_detail'=> $this->getDefinedTable(Tour\Special_arrangemntTable::class)->get(array('app_group_id'=>$this->_id)),
			'campmanagerObj' 	=> $this->getDefinedTable(Tour\CampmanagerTable::class),
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			
	
		));
    }
	/**
     *  Add  Subgroup Flight  Action
     */ 
	public function addsubflightAction()
    {	
		$this->init();
		$getMaxStep = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step');
		if($getMaxStep <= 2):
			$data=array(
				'id'       =>$this->_id,
				'max_step' =>2,
			);
			$update_steper=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
		endif;
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$entryDate = $form['edate'];
			$exitDate  = $form['exdate'];
			
			$entryday = date('d', strtotime($form['edate']));
			$entrymonth = date('m', strtotime($form['edate']));
			$entrylastDateOfMonth = date("t", strtotime($entryDate));
			
			$exitday = date('d', strtotime($form['exdate']));
			$exitmonth = date('m', strtotime($form['exdate'])); 
			
			//echo $form['entryclass']. '-' .$form['exitclass']; exit;
			$entryClass = ($form['entryclass'] != '')?$form['entryclass']:'economy';
			$exitClass = ($form['exitclass'] != '')?$form['exitclass']:'economy';
			
			if($entrymonth == $exitmonth){
				$noOfNights = $exitday - $entryday; 

			}elseif($exitmonth > $entrymonth)
			{
				$checkMonth = $exitmonth - $entrymonth;
				switch($checkMonth)
				{
					case "1":
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$noOfNights = $entryMonth +$exitMonth; 
					break;
					case "2":
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$convertMonth = strtotime(date("d-m-Y", strtotime($entryDate)) . " +1 month");
						$nextMonth = date("d-m-Y",$convertMonth);
						$lastDateOfSecondMonth = date("t", strtotime($nextMonth));						
						$noOfNights = $entryMonth + $lastDateOfSecondMonth+$exitMonth ;  
					break;
					default:
						$entryMonth =$entrylastDateOfMonth -$entryday;
						$exitMonth =$exitday;
						$convertMonth = strtotime(date("d-m-Y", strtotime($entryDate)) . " +1 month");
						$nextMonth = date("d-m-Y",$convertMonth); 
						$lastDateOfSecondMonth = date("t", strtotime($nextMonth));	
						$convertthirdMonth = strtotime(date("d-m-Y", strtotime($nextMonth)) . " +1 month");
						$thirdMonth = date("d-m-Y",$convertthirdMonth);
						$lastDateOfThirdMonth = date("t", strtotime($thirdMonth));
						$noOfNights = $entryMonth + $lastDateOfSecondMonth+ $lastDateOfThirdMonth+$exitMonth ;
				}
					
			}
				
			$checkID=$this->getDefinedTable(Tour\FlightTable::class)->getColumn(array('app_group_id'=>$this->_id), 'id');
			if($checkID):
				$data = array(
					'id'				    => $checkID,
					'app_group_id'			=> $this->_id,
					'entry_date'			=> date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  			=> date('Y-m-d', strtotime($form['exdate'])),
					'author' 			    => $this->_author,
					'created'			    => $this->_created,
					'modified'	    	    => $this->_modified,
				);
				$data = $this->_safedataObj->rteSafe($data);
			else:
				$data = array(
					'app_group_id'			=> $this->_id,
					'entry_date'			=> date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  			=> date('Y-m-d', strtotime($form['exdate'])),
					'author' 			    => $this->_author,
					'created'			    => $this->_created,
					'modified'	    	    => $this->_modified,
				);
				$data = $this->_safedataObj->rteSafe($data);
			endif;
				$this->_connection->beginTransaction(); //***Transaction begins
				$getTG=$this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$this->_id));
				foreach($getTG as $getTgs);
				$activity_data = [
						'process'      =>'3',
						'process_id'   => $getTgs['tm_tour_group_no_id'],
						'status'       => '2',
						//'group_id'	   => $this->_id, 
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
				];
				$activity_data = $this->_safedataObj->rteSafe($activity_data);
				$activity_result = $this->getDefinedTable(Acl\ActivityLogTable::class)->save($activity_data);
				$update_data =array(
					'id'           =>$this->_id,
					'no_of_nights' =>$noOfNights,
				);
				$update_date=array(
					'id'           =>$this->_id,
					'entry_date'	=>date('Y-m-d', strtotime($form['edate'])),
					'exit_date'  	=>date('Y-m-d', strtotime($form['exdate'])),
				);
				$result = $this->getDefinedTable(Tour\FlightTable::class)->save($data);
				$result2 = $this->getDefinedTable(Tour\GroupTable::class)->save($update_date);
				
				$flightDetail = $this->getDefinedTable(Tour\FlightTable::class)->get(array('id'=>$result));
				foreach($flightDetail as $flightDetails);
				if($flightDetails['entry_arrangement'] >0):
					$update_fedata =array(
						'id'        =>$flightDetails['id'],
						'entry_res' =>1,
					);
					$updateFlightEntry= $this->getDefinedTable(Tour\FlightTable::class)->save($update_fedata);
				endif;
				if($flightDetails['exit_arrangement'] >0):
					$update_fexdata =array(
						'id'       =>$flightDetails['id'],
						'exit_res' =>1,
					);
					$updateFlightExit= $this->getDefinedTable(Tour\FlightTable::class)->save($update_fexdata);
				endif;
				$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($update_data);
				if($result > 0): 
					$this->_connection->commit();//***Transaction Commits
					$this->flashMessenger()->addMessage("success^ Successfully Added");
				else:
					$this->_connection->rollback();//***Transaction Rolback
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id'=>$this->_id));
			
		}
		
        return new ViewModel(array(
			'title'     		=>'Flight Details',
			'id'         		=>$this->_id,
			'group_data' 		=>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'flight_data'  		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'maxstep'    		=>$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'max_step'),
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
		));
    }
	/**
     *  Add Subgroup Subactivity details Action
     */
	public function addsubgrpsubactprogrmAction()
	{	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$sub_activity         = implode(',',$form['sub_activity']);
			$data = array(
				'id'	    			=>$form['package_id'],
				'app_group_id'	    	=>$form['group_id'],
				'date'					=>date('Y-m-d', strtotime($form['date'])),
				'tm_activity_type_id'	=>$form['atype'],
				'tm_activities_id'	 	=>$form['activity'],
				'sub_activity_name'	    =>$sub_activity,
				'author' 			    =>$this->_author,
				'created'			    =>$this->_created,
				'modified'	    	    =>$this->_modified,
			);
			//echo'<pre>';print_r($data); exit;
		//	$getPackageId=$this->getDefinedTable(Tour\Sub_ItineraryTable::class)->getColumn($form['package_id'], 'app_package_id' );
			$result = $this->getDefinedTable(Tour\SubActivity_programTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully edited");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$form['group_id']));
			endif;
		
		}
		 $ViewModel = new ViewModel(array(
		    'package_id'	=>$this->_id,
			'Activity_type'  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activities'     => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'dzo' 			 => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'subactivity'  => $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
			'itinerary' 	 => $this->getDefinedTable(Tour\SubActivity_programTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/*
	*Delete Subgroup Subactivity Program
	*/
	public function deletesubgrpsubactprogrmAction()
	{
	
		$this->init();
		
		$data = $this->_id;
		//echo '<pre>'; print_r($data); exit;
		$this->getDefinedTable(Tour\SubActivity_programTable::class)->remove($data);
	    $this->flashMessenger()->addMessage("success^ Successfully Deleted");
		
		$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
		return $this->redirect()->toUrl($redirectUrl);	
	}
	/**
 *  Add  Ongoing Subgroup Hotel Action
*/
	public function addsubprogramhotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
						
		{
			$form = $this->getRequest()->getpost();
		
			//echo '<pre>'; print_r($form); exit;
			$id = $this->_id;
			$hoteldtlsID = $form['$form'];
			$fromDate = $form['date'];
			$dzoID = $form['dzongkhagId'];
			//$packID = $form['packId'];
			//$no_of_nights = $form['nights'];
			$hotelID = $form['hotelId'];
			$rooms = $form['room'];
			$roomcat = $form['roomcat'];
			$roomprefernce = $form['roompreference'];
			$mealPlan = $form['meal'];
			$bookingSataus = $form['booking'];
			$canceldate = $form['cancel_date'];
			$paydetails = $form['pay_details'];
			$remarks = $form['remarks'];
		
			$activityTypes = $form['activitytype'];
			$activities = $form['activity'];
			$campSites = $form['csite'];
			$parks = $form['park'];
			
			$no_of_horses   = $form['no_of_horses'];
			$camp_manager   = $form['campmanager'];
			$roomarrg       = $form['roomarrg'];
			//$status         = $form['status'];
			
						
			
			$delete_rows = $this->getDefinedTable(Tour\ProgramTable::class)->getNotIn($hoteldtlsID, array('app_group_id' => $id));
			$dtl_id = 0;
			for($i=0; $i<sizeof($fromDate); $i++){
				
				if($dtl_id != $hoteldtlsID[$i]):
				
					$dtl_id = $hoteldtlsID[$i];
					$data2 = array(
							'id' 			 		=> $hoteldtlsID[$i],
							'app_group_id'	 		=> $id,
							'date'	   	    		=> $fromDate[$i],
							'dzongkhag_id' 	 		=> $dzoID[$i],
							//'package_id' 	 		=> $packID[$i],
							//'no_of_nights' 	 	=> $no_of_nights[$i],
							'sp_hotel_id'	 		=> $hotelID[$i],
							'no_of_room'  	 		=> $rooms[$i],
							'room_cat'  	 		=> $roomcat[$i],
							'room_preference'		=> $roomprefernce[$i],
							'meal'           		=> $mealPlan[$i],
							'remarks'        		=> $remarks[$i],
							
							'tm_activity_type_id'	=> $activityTypes[$i],
							'tm_activities_id'	 	=> $activities[$i],
							'tm_camp_id' 			=> $campSites[$i],
							'tm_park_id' 			=> $parks[$i],
							
							'no_of_horses' 	     	=> $no_of_horses[$i],
							'camp_manager' 	      	=> $camp_manager[$i],
							'room_arrangement'    	=> $roomarrg[$i],
							//'trek_status'   	  	=> $status[$i],
							'author' 		 		=> $this->_author,
							'created'	     		=> $this->_created,
							'modified'	     		=> $this->_modified,
							
					
					);

				else:
					$data2 = array(
							'app_group_id'	 		=> $id,
							'date'	   	    		=> $fromDate[$i],
							'dzongkhag_id' 		 	=> $dzoID[$i],
							//'package_id' 	 		=> $packID[$i],
							//'no_of_nights' 	 		=> $no_of_nights[$i],
							'sp_hotel_id'	 		=> $hotelID[$i],
							'no_of_room'  	 		=> $rooms[$i],
							'room_cat'  	 		=> $roomcat[$i],
							'room_preference'		=> $roomprefernce[$i],
							'meal'           		=> $mealPlan[$i],
							'remarks'        		=> $remarks[$i],
							
							'tm_activity_type_id'	=> $activityTypes[$i],
							'tm_activities_id'	 	=> $activities[$i],
							'tm_camp_id' 			=> $campSites[$i],
							'tm_park_id' 			=> $parks[$i],
							
							'no_of_horses' 	      	=> $no_of_horses[$i],
							'camp_manager' 	      	=> $camp_manager[$i],
							'room_arrangement'   	=> $roomarrg[$i],
							//'trek_status'   	  	=> $status[$i],
							'author' 		 		=> $this->_author,
							'created'	     		=> $this->_created,
							'modified'	     		=> $this->_modified,
							
							
									
					);
					//echo'<pre>';print_r($data2); exit;
				endif;
				//$data2 = $this->_safedataObj->rteSafe($data2);
				$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data2);
			}// end for loop
			foreach($delete_rows as $delete_row):
				//echo $delete_row['id']; exit;
				$this->getDefinedTable(Tour\ProgramTable::class)->remove($delete_row['id']);
			endforeach;
		    $getTransno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'tm_transaction_id');
			if($result > 0): 
				//$this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				//$this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
			endif;
			return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id'=>$id));
				
		}
		$maxID = $this->getDefinedTable(Tour\ProgramTable::class)->getMax(array('app_group_id'=>$this->_id), 'id');
		if($maxID){
			$date = $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($maxID, 'to_date');
		}else{	
			$date = $this->getDefinedTable(Tour\FlightTable::class)->getColumn(array('app_group_id'=>$this->_id), 'entry_date');
		}
		$ViewModel = new ViewModel(array(
			'group_id'	=>$this->_id,
			'date'	  	=>$date,
			'package_id'=>$date,
			'program'	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'dzo'		=>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotelStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/*
	 *  Notify from File manager on Subgroup
	*
	**/
	public function subprocessnotifyAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		$param = explode('-', $this->_id);
		$groupID = $param[0]; //
		$inchargeManager = $param[1]; //notified to 
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'tg_no');
            $getParentId = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'parent');
			$group_data=$this->getDefinedTable(Tour\GroupTable::class)->get($groupID);
			switch($inchargeManager){
				case 1: //Hotel manager
					$data = ['id' => $groupID, 'hotel_status' => 1];
					//notification datas
					$route = 'hotel';
					$action = 'manageongoing';
					$desc = 'Reserve Hotel for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					//notify datas
					$role = 24; /*$subrole = 3;*/
					break;
				case 2: //Flight manager
					$data = ['id' => $groupID, 'flight_status' => 1];
					$route = 'flight';
					$action = 'manageflight';
					$desc = 'Reserve Flight for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 23; /*$subrole = 2;*/
					break;
				case 3: //Executive manager
					$data = ['id' => $groupID, 'guide_status' => 1];
			        //	$route = 'exe';
					//$action = 'manageguide';
					//$desc = 'Assign Guide for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					//$role = 3; $subrole = 7;
					break;
				case 4: //Transport manager
					$data = ['id' => $groupID, 'transport_status' => 1];
					$route = 'trans';
					$action = 'grouptransport';
					$desc = 'Reserve Transport for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 25; /*$subrole = 4;*/
					break;
				case 5: //Visa manager
					$data = ['id' => $groupID, 'visa_status' => 1];
					$route = 'visa';
					$action = 'managevisa';
					$desc = 'Apply Visa for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 27;/* $subrole = 6;*/
					break;
				case 7: //Trek manager
					$data = ['id' => $groupID, 'trek_status' => 1];
					$route = 'trans';
					$action = 'grouptrek';
					$desc = 'Arrange Trek for Tour Group No. <span class="text-info">'.$getTGno.'</span>';
					$role = 30;/* $subrole = 6;*/
					break;
			}
			//notification
			$notification = [
				'route'		    => $route,
				'action'	    => $action,
				'key'		    => $groupID,
				'description'	=> $desc,
				'message'	    => $form['msg'],
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification); exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=> $role]);
			foreach($hotel_reservation as $hotel_reservations){
				$notify = [
					'notification'	=>$notification_result,
					'user'			=>$hotel_reservations['id'],
					'type'			=>1,
					'author' 	    =>$this->_author,
					'created'		=>$this->_created,
				];
				//echo'<pre>';print_r($notify); exit;
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'attach_folder');
				//echo'<pre>';print_r($file); exit;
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
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750);
						} 
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $groupID,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> implode(',', $form['attachTo']),
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);								
						}
				 	}
				} 
			}/*attachment ends here */
			foreach($group_data as $group_datas );
			if($result > 0):
				if($group_datas['parent']!=0):
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$groupID));
				else:
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$groupID));
				endif; 
			else:
				$this->flashMessenger()->addMessage("error^ could not notified");
			endif;
			
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $groupID,
			'filesManager' => $inchargeManager,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} 
	/*
	 *  Notify from File manager with attach-Subgroup
	*/
	public function subuploadfilesAction()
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
			
			$attachList = $form['attachTo'];
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'group_name');
			for($i=0;$i<sizeof($attachList);$i++){
				switch($attachList[$i]){
					case 1: //Hotel manager
						//notification datas
						$route = 'hotel';
						$action = 'manageongoing';
						//notify datas
						$role = 24;
						break;
					case 2: //Flight manager
						$route = 'flight';
						$action = 'manageflight';
						$role = 23; 
						break;
					case 3: //Executive manager
						$route = 'exe';
						$action = 'manageguide';
						$role = 28; 
						break;
					case 4: //Transport manager
						$route = 'trans';
						$action = 'grouptransport';
						$role = 25; 
						break;
					case 5: //Visa manager
						$route = 'visa';
						$action = 'managevisa';
						$role = 27; 
						break;
				}
				//notification
				$notification = [
					'route'		    => $route,
					'action'	    => $action,
					'key'		    => $id,
					'description'	=> $form['description'].' for Tour Group No. <span class="text-info">'.$getTGno.'</span>',
					'message'	    => $form['msg'],
					'created'		=> $this->_created,
				];
				//echo'<pre>';print_r($notification); exit;
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notify
				$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=> $role]);
				foreach($hotel_reservation as $hotel_reservations){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $hotel_reservations['id'],
						'type'			=> 1,
						'author' 	    => $this->_author,
						'created'		=> $this->_created,
					];
					//echo'<pre>';print_r($notify); exit;
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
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
						$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts file size of ".$this->_maxSizeMB."MB or less.");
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
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750);
						}
						
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $id,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'attach_to' 	=> implode(',', $form['attachTo']),
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$result = $this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);						
							//$this->flashMessenger()->addMessage("success^ File successfully uploaded.");						
						}/* else{
							$this->flashMessenger()->addMessage("error^ File uploading failed. Please check file size or file type.");
						} */
					}
				}
			}//attac ends here
			
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Attached Notified");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$id));
			else:
				$this->flashMessenger()->addMessage("error^ could not notify and attach.");
			endif;
			
			
		}
		$viewModel =  new ViewModel(array(
			'id' => $id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}

	/*
	 * Function to retrieve program from itinerary, for sub group
	*	Also to add and edit from program interface
	**/
	public function addsubprogramAction()
    {	

		$this->init();
			//echo 'ello'; eixt;
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				
				if($form['group_id']){//if added from itinerary
					//$this->_dbconnection->beginTransaction(); //***Transaction begins
					$id = $form['group_id'];
					$getItineraryData = $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$form['pack']));
					foreach($getItineraryData as $getItineraryDatas):
						$data = array(
							'app_group_id'			=> $id,
							'package'		    	=> $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$getItineraryDatas['tm_activity_type_id']],'name'),
							'tm_activity_type'		=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($getItineraryDatas['tm_activity_type_id'],'name'),
							'tm_activities'	 		=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($getItineraryDatas['tm_activities_id'],'name'),
							'dzongkhag'	 			=> $this->getDefinedTable(Administration\DistrictTable::class),
						
							'tm_camp' 				=> $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($getItineraryDatas['tm_camp_id'],'name'),
							'tm_park' 				=> $this->getDefinedTable(Tour\ParkTable::class)->getColumn($getItineraryDatas['tm_park_id'],'name'),
							'package_id'			=> $form['pack'],
							'tm_activity_type_id'	=> $getItineraryDatas['tm_activity_type_id'],
							'tm_activities_id'	 	=> $getItineraryDatas['tm_activities_id'],
							'dzongkhag_id'	 		=> $getItineraryDatas['dzongkhag'],
							'tm_camp_id' 			=> $getItineraryDatas['tm_camp_id'],
							'tm_park_id' 			=> $getItineraryDatas['tm_park_id'],
							'author' 				=> $this->_author,
							'created'				=> $this->_created,
							'modified'				=> $this->_modified,
						);
						$data = $this->_safedataObj->rteSafe($data);
						$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data);
					endforeach;
				}else{// saving from interface
					$id = $this->_id;
					$dates = $form['date'];
					$activityTypes = $form['activitytype'];
					$activities = $form['activity'];
					$dzongkhags = $form['dzong'];
					$campSites = $form['csite'];
					$parks = $form['park'];
					$programids = $form['programids'];
					//echo "<pre>"; print_r($programids); exit;
					$delete_rows = $this->getDefinedTable(Tour\ProgramTable::class)->getNotIn($programids, array('app_group_id' => $id));
				//echo "<pre>"; print_r($deletehotel_rows); exit;
					$dtl_id = 0;
					for($i=0; $i<sizeof($activityTypes); $i++):
						
						if($programids[$i]):
						
							//$dtl_id = $programids[$i]; $dtl_id != 
							$data2 = array(
									'id' 					=> $programids[$i],
									'app_group_id'			=> $id,
									'package'		    	=> $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$activityTypes[$i]],'name'),
									'tm_activity_type'		=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($activityTypes[$i],'name'),
									'tm_activities'	 		=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($activities[$i],'name'),
									'dzongkhag'	 			=> $this->getDefinedTable(Administration\DistrictTable::class),
									'tm_camp' 				=> $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($campSites[$i],'name'),
									'tm_park' 				=> $this->getDefinedTable(Tour\ParkTable::class)->getColumn($parks[$i],'name'),
									'package_id'			=> $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$activityTypes[$i]],'id'),
									'tm_activity_type_id'	=> $activityTypes[$i],
									'tm_activities_id'	 	=> $activities[$i],
									'dzongkhag_id'	 		=> $dzongkhags[$i],
									'tm_camp_id' 			=> $campSites[$i],
									'tm_park_id' 			=> $parks[$i],
									'date' 					=> $dates[$i],
									'author'				=> $this->_author,
									'created'				=> $this->_created,
									'modified'				=> $this->_modified,
							);
							$data2 = $this->_safedataObj->rteSafe($data2);
						else:
							$data2 = array(
								'app_group_id'			=> $id,
								'package'		   	    => $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$activityTypes[$i]],'name'),
								'tm_activity_type'		=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($activityTypes[$i],'name'),
								'tm_activities'	 		=> $this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($activities[$i],'name'),
								'dzongkhag'	 			=> $this->getDefinedTable(Administration\DistrictTable::class),
								'tm_camp' 				=> $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($campSites[$i],'name'),
								'tm_park' 				=> $this->getDefinedTable(Tour\ParkTable::class)->getColumn($parks[$i],'name'),
								'package_id'			=> $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$activityTypes[$i]],'id'),
								'tm_activity_type_id'	=> $activityTypes[$i],
								'tm_activities_id'	 	=> $activities[$i],
								'dzongkhag_id'	 		=> $dzongkhags[$i],
								'tm_camp_id' 			=> $campSites[$i],
								'tm_park_id' 			=> $parks[$i],
								'date' 					=> $dates[$i],
								'author' 				=> $this->_author,
								'created'				=> $this->_created,
								'modified'				=> $this->_modified,
							);
							$data2 = $this->_safedataObj->rteSafe($data2);
						endif;
						$result = $this->getDefinedTable(Tour\ProgramTable::class)->save($data2);
						$data3 = array(
								'app_group_id'			=> $id,
								'program_id'			=> $result,
								'date' 					=> $dates[$i],
								'tm_activity_type_id'	=> $activityTypes[$i],
								'tm_activities_id'	 	=> $activities[$i],
								'author' 				=> $this->_author,
								'created'				=> $this->_created,
							);
							//echo'<pre>';print_r($data4);exit;
						$result2 = $this->getDefinedTable(Tour\SubActivity_programTable::class)->save($data3);
						$data4 = array(
								'id'			=> $id,
								'package_id'	=> $this->getDefinedTable(Tour\PackageTable::class)->getColumn(['tm_activity_type_id'=>$activityTypes[$i]],'id'),
						);
							$result2 = $this->getDefinedTable(Tour\GroupTable::class)->save($data4);
					endfor;
						foreach($delete_rows as $delete_row):
						$this->getDefinedTable(Tour\ProgramTable::class)->remove($delete_row['id']);
					endforeach;
				
				}
				$getTG = $this->getDefinedTable(Tour\GroupTable::class)->get(['id'=>$id]);
				foreach($getTG as $getTGs);
				$activity_data = [
						'process'      =>'4',
						'process_id'   => $getTGs['tm_tour_group_no_id'],
						'status'       => '2',
						//'group_id'	   => $id, 
						'author'	   => $this->_author,
						'created'      => $this->_created,
						'modified'     => $this->_modified,  
				];
				$activity_data = $this->_safedataObj->rteSafe($activity_data);
				$activity_result = $this->getDefinedTable(Acl\ActivityLogTable::class)->save($activity_data);
				if($result > 0):
					//$this->_dbconnection->commit();//***Transaction Commits				
					$this->flashMessenger()->addMessage("success^ Successfully Added");
			return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id'=>$id));
			else:
					//$this->_dbconnection->rollback();//***Transaction Rolback
					$this->flashMessenger()->addMessage("error^ Failed to add details");
				endif;
		}
		 $ViewModel = new ViewModel(array(
			'group_id'		=>$this->_id,
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activity' => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'package' => $this->getDefinedTable(Tour\PackageTable::class)->getAll(),
			'dzoObj' 			=> $this->getDefinedTable(Administration\DistrictTable::class),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *    Add Subgroup Special Arrangement Action
	      
     */
	public function addsubgrpsplarrangementAction()
    {	
		$this->init();
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			
			$data = array(			     
					'app_group_id' => $this->_id,
					'activity' 		=>$form['activity'],
					'place' 		=>$form['place'],
					'date'          => date('Y-m-d', strtotime($form['date'])),
					'contact'       =>$form['contact'],
					'author' 		=> $this->_author,
					'created'		=> $this->_created,
					'modified'	    => $this->_modified,
			);	
			$data = $this->_safedataObj->rteSafe($data);			
			$result = $this->getDefinedTable(Tour\Special_arrangemntTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add details");
			endif;
			return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id' => $this->_id));
		}
		
	   $ViewModel = new ViewModel(array(
		'id' 		=> $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Edit Subgroup Special Arrangement
     */
	public function editsubgrpsplarrangementAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		   => $form['id'],
					'app_group_id'	   => $form['group_id'],
					'activity' 		   =>$form['activity'],
					'place' 		   =>$form['place'],
					'date'             =>date('Y-m-d', strtotime($form['date'])),
					'contact'          =>$form['contact'],
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
				);		
			$result = $this->getDefinedTable(Tour\Special_arrangemntTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'id'	          => $this->_id,
			'specialarr_data' => $this->getDefinedTable(Tour\Special_arrangemntTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
		
		/*
	 *Cancel  Group Action
	*
	**/
	public function cancelsubgroupAction()
	{
		$this->init();
		$data = array(
				'id' =>$this->_id,
				'group_status' =>1,
			);
			//echo '<pre>'; print_r($data); exit;
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully cancelled");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ could not  cancel the  group");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$this->_id));
			endif;
		
		return new ViewModel(array(
			'id' => $this->_id,
		));
	}
	
	/**
     *   Restore  Group Action
     */
	public function restoresubgroupAction()
    {
		$this->init();
		$data = array(
				'id' =>$this->_id,
				'group_status' =>0,
			);
			
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully cancelled");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ could not  cancel the  group");
				return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$this->_id));
			endif;
		
		return new ViewModel(array(
			'id' => $this->_id,
		));
	}
	/*NOTIFY ALL Subgroup*/
		public function subprocessnotifyallAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		$param = explode('-', $this->_id);
		$groupID = $param[0]; //
		$inchargeManager = $param[1]; //notified to 
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'tg_no');
            $getParentId = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'parent');
			$group_data=$this->getDefinedTable(Tour\GroupTable::class)->get($groupID);
			switch($inchargeManager){
				case 8: //Hotel manager
						$data = ['id' => $groupID, 'hotel_status' => 1,'flight_status' => 1,'transport_status' => 1,'guide_status' => 1,'visa_status' => 1,'trek_status' => 1];
				break;
				case 8: //Flight manager
						$data = ['id' => $groupID, 'hotel_status' => 1,'flight_status' => 1,'transport_status' => 1,'guide_status' => 1,'visa_status' => 1,'trek_status' => 1];
				break;
				
			}
	
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			
			//attachment save
			$file = $form['image-file'];
			if($file['size'] != 0){
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(60, $column='file_folder');
				$sub_FolderName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($groupID, 'attach_folder');
				//echo'<pre>';print_r($file); exit;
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
							mkdir($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750, true);
							chmod($this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName, 0750);
						} 
						$upload_path = $this->_dir . DIRECTORY_SEPARATOR . $folder_name . DIRECTORY_SEPARATOR . $sub_FolderName . DIRECTORY_SEPARATOR . $file_name;
						//echo $upload_path; exit;
						$resultw = rename($file['tmp_name'],  $upload_path);
						if($resultw){						
							$attachments = array(
									'process'     	=> 60,
									'process_id'  	=> $groupID,
									'file_folder'	=> $sub_FolderName,
									'original_filename'	=> $fileName_real,
									'attachment'  	=> $file_name,
									'description' 	=> $form['description'],
									'message' 	    => $form['message'],
									'attach_to' 	=> implode(',', $form['attachTo']),
								//	'file_type' 	=> $form['filetype'],
									'author'      	=> $this->_author,
									'created'     	=> $this->_created,
							);
							//echo'<pre>';print_r($attachments); exit;
							$this->getDefinedTable(Acl\AttachmentTable::class)->save($attachments);								
						}
				 	}
				} 
			}/*attachment ends here */
			foreach($group_data as $group_datas );
			if($result > 0):
				if($group_datas['parent']!=0):
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'suboverview', 'id'=>$groupID));
				else:
					$this->flashMessenger()->addMessage("success^ Successfully Notified");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$groupID));
				endif; 
			else:
				$this->flashMessenger()->addMessage("error^ could not notified");
			endif;
			
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $groupID,
			'filesManager' => $inchargeManager,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/**
     *  Confirm  Action
     */
	public function confirmAction()
    {	
		$this->init();
			$data = array(
				'id' =>$this->_id,
				'program_status' =>4,
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$total=0;
				$total_c=0;
				foreach($this->getDefinedTable(Tour\TransportTable::class)->get(array('app_group_id'=>$this->_id)) as $trans):
					$amt=$trans['rate'];
					$amt_c=$trans['rate_client'];
					$total+=$amt;
					$total_c+=$amt_c;
				endforeach;
				//print_r($total);exit;
				foreach($this->getDefinedTable(Tour\GroupTable::class)->get($result) as $group);
				$rate=$total/($group['pax']*$group['no_of_nights']);
				$rate_c=$total_c/($group['pax']*$group['no_of_nights']);
				$data1 = array(
					'group_id' => $result,
					'costing_master'		 =>7,
					'unit' 			 =>$group['pax'],
					'amount'			 =>$rate,
					'no_nights' 			=>$group['no_of_nights'],
					'currency'			 =>2,
					'total'			 =>$total,
					'amount_p'		=>$rate_c,
					'status' 		 =>2,
					'author' 			 =>$this->_author,
					'created'			 =>$this->_created,
					'modified'	    	 =>$this->_modified,
				   
				);
				$result1 = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data1);
				$this->flashMessenger()->addMessage("success^ Guide confirmed");
				return $this->redirect()->toRoute('trans', array('action'=>'executive'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to confirm guide assignment");
				return $this->redirect()->toRoute('trans', array('action'=>'executive'));
			endif;
    }
/**
     *  Confirm  Action
     */
	public function confirmprogramAction()
    {	
		$this->init();
			$data = array(
				'id' =>$this->_id,
				'program_status' =>4,
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Program confirmed");
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to confirm Program");
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$this->_id));
			endif;
    }
}