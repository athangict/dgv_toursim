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
use Accounts\Model As Accounts;
use Administration\Model As Administration;

class ExecutiveController extends AbstractActionController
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
    protected $_highest_role;// highest user role
    protected $_lowest_role;// loweset user role
	protected $_safedataObj; // safedata controller plugin
	protected $_connection; // database connection
    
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
		
		//$this->_permissionObj =  $this->PermissionPlugin();
		//$this->_permissionObj->permission($this->getEvent());	
	}

    public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title' => 'Dashboard',
				'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
		));
    }
	/**
     *  Executive Action
	 *	view list of group with unassigned guide
	 * 	Assign guide to individual group
     */
	public function executiveAction()
    {	
		$this->init();
		
		$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->get(array('guide_status'=>1));
        return new ViewModel(array(
			'title' 		 => 'Guide Assignment',
			'onGoingGroups'  => $onGoingGroup,
			'transObj'	     => $this->getDefinedTable(Tour\TransactionTable::class),
			'assignguideObj' 	=> $this->getDefinedTable(Tour\AssignguideTable::class), 
			'guidesObj' 	=> $this->getDefinedTable(Tour\GuideTable::class),
			'user_id'			=> $this->_login_id,
			'getAssignGuideGroupIds' 	=> $this->getDefinedTable(Tour\AssignguideTable::class)->getDistinctGID($col = 'app_group_id'),
		));
    }
	/**
     *  Assign Guide Action
     */
	public function aguideAction()
    {
		$this->init();
		
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getpost();
			$guide_type = (!empty($form['type_id']) && is_array($form['type_id'])) ? $form['type_id'] : array('0');
			$type_id = implode(',', $guide_type);
			$from_date = strtotime($form['from_date']);
			$to_date = strtotime($form['to_date']);
			$difference = $to_date - $from_date;
			$days = round($difference / (60 * 60 * 24))+1;
			$data = [
				'app_group_id'	 =>	$this->_id,
				'from_date'	   	 =>	$form['from_date'],
				'to_date'	   	 =>	$form['to_date'],
				'rate'			=> $form['rate'],
				'tm_guide_type_id'  	          => $type_id,
				'no_of_days' 	 =>	$days,
				'app_guide_id' 	 =>	$form['guide'],
				'author' 		 =>	$this->_author,
				'created'		 =>	$this->_created,
				'modified'	     =>	$this->_modified,
			];
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add Guide details");
			endif;
			return $this->redirect()->toRoute('exe', array('action'=>'executive'));
		}
		$viewmodel = new ViewModel([
			'id' 		    => $this->_id, 
			'guidesObj' 	=> $this->getDefinedTable(Tour\GuideTable::class), 
			'gui' => $this->getDefinedTable(Tour\GuidetypeTable::class)->getAll(),
			'groupObj'	    => $this->getDefinedTable(Tour\GroupTable::class),
			'dzo_Obj'	    => $this->getDefinedTable(Administration\DistrictTable::class),
			'activity_Obj'	    => $this->getDefinedTable(Tour\ActivitiesTable::class),
			'groupPrograms' => $this->getDefinedTable(Tour\ProgramTable::class)->get(['app_group_id' => $this->_id]), 
		]); 
		$viewmodel->setTerminal(true);
		return $viewmodel;
	}
	/**
     *   Remove Guide details Action
     */
	public function removeguideAction()
    {	
		$this->init();
		// if($this->getRequest()->isPost())
		// {
			// $form = $this->getRequest()->getpost();
			// $getGuide = $this->getDefinedTable(Tour\AssignguideTable::class)->get(array('id'=>$form['id']));
			// foreach($getGuide as $getGuides);
			// $delData =array(
				// 'id' =>$getGuides['id'],
			// );
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->remove($this->_id);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully removed");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to remove details");
			endif;
			return $this->redirect()->toRoute('exe', array('action'=>'executive'));
		// }
    }
	/**
     *  List of Group with assigned guide Action
     */
	public function guidelistAction()
    {	
		$this->init();
	    
        return new ViewModel(array(
			'title' 		=> 'Guide Assignment',
			'onGoingGroups'  => $this->getDefinedTable(Tour\GroupTable::class)->get(array('guide_status'=>4)),
			'transObj'	     => $this->getDefinedTable(Tour\TransactionTable::class),
			'assignguideObj' 	=> $this->getDefinedTable(Tour\AssignguideTable::class), 
			'guidesObj' 	=> $this->getDefinedTable(Tour\GuideTable::class),
		));
    }
	/**
     *  confirm guide Action
     */
	public function confirmguideAction()
    {	
		$this->init();
		
		// $groupIDs = $this->getDefinedTable(Tour\GroupTable::class)->getColumns(array('guide_status'=>1), 'id');
        $getGroupIds = $this->getDefinedTable(Tour\AssignguideTable::class)->getDistinctGID($col = 'app_group_id');
		//print_r($getGroupIds); exit;
		foreach($getGroupIds as $group){
			$data = array(
				'id' => $group['groupIDs'],
				'guide_status' => 2,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($group['groupIDs'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $group['groupIDs'],
				'description'	=> 'Guide Assigned for Tour Group No <span class="text-info">'.$getTGno.'</span>',
			//	'message'	   	=>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>2,/*'subrole'=>1*/]);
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
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
		}//end foreach
		
		if($result > 0): 
			$this->flashMessenger()->addMessage("success^ Guide assignment confirmed");
			return $this->redirect()->toRoute('exe', array('action'=>'executive'));
		else:
			$this->flashMessenger()->addMessage("error^ Failed to confirm guide assignment");
			return $this->redirect()->toRoute('exe', array('action'=>'executive'));
		endif;
    }
	/**
     *  Notify the File Manager  Action
     */
	public function exenotifyfileAction()
    {	
		$this->init();
			$data = array(
				'id' =>$this->_id,
				'guide_status' =>4,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id,'tg_no');
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
			foreach($this->getDefinedTable(Tour\GroupTable::class)->get($result) as $group);
				foreach($this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)) as $guide):
					$amt=$guide['rate']*$guide['no_of_days'];
				$data1 = array(
					'group_id' => $result,
					'costing_master'		 =>8,
					'unit' 			 =>$group['pax'],
					'amount'			 =>$guide['rate'],
					'no_nights' 			=>$guide['no_of_days'],
					'currency'			 =>2,
					'unit'			 =>1,
					'total'			 =>$amt,
					'grand_tot'			 =>$amt,
					'author' 			 =>$this->_author,
					'created'			 =>$this->_created,
					'modified'	    	 =>$this->_modified,
				   
				);
				$result1 = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data1);
				endforeach;
				
				$this->flashMessenger()->addMessage("success^ Guide confirmed");
				return $this->redirect()->toRoute('exe', array('action'=>'executive'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to confirm guide assignment");
				return $this->redirect()->toRoute('exe', array('action'=>'executive'));
			endif;
    }
	/**
     *  Executive   Action
     */
	public function miscexecutiveAction()
    {	
		$this->init();
	    $misc=$this->getDefinedTable(Tour\GroupTable::class)->get(array('guide_status'=>1,'tm_transaction_id'=>3));

        return new ViewModel(array(
			'title' 		=> 'Guide Assignment',
			'misc'  => $misc,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
		));
    }
	
	/**
     *  Manage Guide  Action
     */
	public function manageguideAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) == 2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$id = $params['0'];
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getPost();
			$year = $form['year'];
			$month = $form['month'];
			
		}else{
			$year  = '';
			$month = '';
		}
		$data = array(
				'year' 		=> $year,
				'month' 	=> $month,
		);
		$guideInfo = $this->getDefinedTable(Tour\AssignguideTable::class)->getDateWise($column='a.created', $year, $month);
		$getFlightId=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id));
		foreach($getFlightId as $getFlightIds);
        return new ViewModel(array(
			'title' 		=> 'Manage Guide',
			'data'			=> $data,
			'id'			=>$this->_id,
			'entry_date'    =>$getFlightIds['entry_date'],
			'exit_date'     =>$getFlightIds['exit_date'],
			'ongoing_group' =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$this->_id)),
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'guide_detail'	=> $this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'guide_obj'	    =>$this->getDefinedTable(Tour\GuideTable::class),
			'guide_type_obj'=>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'g_info'		=>$guideInfo,
			'minYear' 		=> $this->getDefinedTable(Tour\AssignguideTable::class)->getMin('created'),
			'group_obj'     =>$this->getDefinedTable(Tour\GroupTable::class),
			'flight_obj'    =>$this->getDefinedTable(Tour\FlightTable::class),
			'assign_guide'      =>$this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			
			'user_id'	=> $this->_login_id,
			'notifyObj'	=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'	=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'guideStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
		));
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
			//echo '<pre>'; print_r($form); exit;
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($id, 'tg_no');
			//notification
			$notification = [
				'route'			=> 'application',
				'action'		=> 'allnotifications',
				'key'			=> $id,
				'description'	=> $form['description'].' for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	    => $form['msg'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//echo '<pre>'; print_r($notification_result); exit;
			//notifiy
			$fManager = $this->getDefinedTable(Setup\UsersTable::class)->get(['role'=>22]);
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
						if($result >0):
							$this->flashMessenger()->addMessage("success^ Successfully Attached and Notified");
						else:
							$this->flashMessenger()->addMessage("error^ could not notify and attach.");
						endif;
						return $this->redirect()->toRoute('exe', array('action'=>'manageguide', 'id'=>$id));
					}
				} 
		 	}//attac ends here
			
			
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} 
	/**
     *  Manage Miscelleneous Guide  Action
     */
	public function miscmanageguideAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title' 		=> 'Manage Guide',
			'id'			=>$this->_id,
			'onGoingGuide'  =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$this->_id)),
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'guide_detail'	=> $this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'guide_obj'	    =>$this->getDefinedTable(Tour\GuideTable::class),
			'guide_type_obj'=>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'guideStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
		));
    }
	
	/**
     *  Add  ongoing group hotel Action
     */
	public function assignguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$getDays=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'no_of_nights');
			$check=$this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$form['group_id'],'app_guide_id'=>$form['guide']));
		   
			if(sizeof($check)>0 ):
				$this->flashMessenger()->addMessage("error^ Guide already assign please select other guide");
				return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
			else:
				$data = array(
					'app_group_id'	   =>$form['group_id'],
					'from_date'	   	 =>date('Y-m-d',strtotime($form['from_date'])),
					'to_date'	   	 =>date('Y-m-d',strtotime($form['to_date'])),
					'no_of_days' 	   =>$getDays+1,
					'app_guide_id' 	   =>$form['guide'],
					'status' 	       =>$form['status'],
					'author' 		   =>$this->_author,
					'created'		   =>$this->_created,
					'modified'	       =>$this->_modified,
				);
				//echo '<pre>'; print_r($data); exit;
				$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add Guide details");
					return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
				endif;
			endif;
		}
		
		$ViewModel = new ViewModel(array(
			'group_id'	        =>$this->_id,
			'guide'			    =>$this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'assiguide'			=>$this->getDefinedTable(Tour\AssignguideTable::class)->getAll(),
			'guide_type_obj'	=>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'flight_dtl'		=>$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'guideStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'guide_detail'	=> $this->getDefinedTable(Tour\AssignguideTable::class)->get(array('app_group_id'=>$this->_id)),
			'guideStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
/**
     *  Add  ongoing group hotel Action
     */
	public function miscassignguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			
				$data = array(
					'app_group_id'	   =>$form['group_id'],
					'from_date'	   	 =>date('Y-m-d',strtotime($form['from_date'])),
					'to_date'	   	 =>date('Y-m-d',strtotime($form['to_date'])),
					
					'app_guide_id' 	   =>$form['guide'],
					'remarks' 	   	   =>$form['remarks'],
					'author' 		   =>$this->_author,
					'created'		   =>$this->_created,
					'modified'	       =>$this->_modified,
				);
				$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add Guide details");
					return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
				endif;
		}
		$ViewModel = new ViewModel(array(
			'group_id'	     =>$this->_id,
			'guide'			 =>$this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'guide_type_obj' =>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'guideStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Edit  ongoing group hotel Action
     */
	public function misceditguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				$data = array(
					'id'			   =>$form['id'],
					'app_group_id'	   =>$form['group_id'],
					'app_guide_id' 	   =>$form['guide'],
					'remarks' 	   	   =>$form['remarks'],
					'author' 		   =>$this->_author,
					'created'		   =>$this->_created,
					'modified'	       =>$this->_modified,
				);
				
				$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add Guide details");
					return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
				endif;
			
		}
		
		$ViewModel = new ViewModel(array(
			'group_id'	      =>$this->_id,
			
			'guide'			  =>$this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'guide_type_obj'  =>$this->getDefinedTable(Tour\GuidetypeTable::class),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *   Remove Miscelleneous Guide details Action
     */
	
	public function miscremoveguideAction()
	{
		$this->init();
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\AssignguideTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('exe',['action' => 'miscmanageguide', 'id' => $arr[1]]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('exe',['action' => 'miscmanageguide', 'id' => $arr[1]]);
		}
		
	}
	
	/**
     *  Notify the File manager  by Guide Action
     */
	public function miscguidesendfileAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
				'guide_status' =>2,
				
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Guide assigned for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	   =>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>1]);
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
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('exe', array('action'=>'miscmanageguide','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'hotel_data' =>$this->getDefinedTable(Tour\GrouphotelTable::class)->get($this->_id),
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
 *  cancel guide Action
 */
	public function miscguidecancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\AssignguideTable::class)->getColumn($this->_id,'app_group_id');
			
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save(['id'=>$this->_id,'status'=>3]);
			if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>1]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'miscmanageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
				];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('misc',['action' => 'miscoverview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('misc',['action' => 'miscoverview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	/**
     *  return guide Action
     */
	public function miscguidereturnAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\AssignguideTable::class)->getColumn($this->_id,'app_group_id');
			
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save(['id'=>$this->_id,'guide_assign'=>3]);
			if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>1]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'miscmanageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
					];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('misc',['action' => 'miscoverview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('misc',['action' => 'miscoverview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	/**
 *  cancel guide Action :date 15/07/19
 */
	public function guidecancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\AssignguideTable::class)->getColumn($this->_id,'app_group_id');
			
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save(['id'=>$this->_id,'status'=>3]);
			if($result){
				//$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>11]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'manageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>28]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
				];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	/**
     *  return guide Action: date 15/07/19
 
     */
	public function guidereturnAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\AssignguideTable::class)->getColumn($this->_id,'app_group_id');
			
			$result = $this->getDefinedTable(Tour\AssignguideTable::class)->save(['id'=>$this->_id,'guide_assign'=>3]);
			if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>11]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'manageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
					];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	
	/**
     *  Add  ongoing group hotel Action:date 18/07/19***********************************************************************
     */
	public function subassignguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$getDays=$this->getDefinedTable(Tour\SubgroupTable::class)->getColumn($form['subgroupid'],'no_of_nights');
		//echo '<pre>';print_r($form); exit;
				$data = array(
					'app_group_id'	   =>$form['group_id'],
					'app_sub_group_id' =>$form['subgroupid'],
					'from_date'	   	   =>date('Y-m-d',strtotime($form['from_date'])),
					'to_date'	   	   =>date('Y-m-d',strtotime($form['to_date'])),
					'no_of_days' 	   =>$getDays+1,
					'app_guide_id' 	   =>$form['guide'],
					'remarks' 	   	   =>$form['remarks'],
					'author' 		   =>$this->_author,
					'created'		   =>$this->_created,
					'modified'	       =>$this->_modified,
				);
				//echo '<pre>';print_r($data); exit;
				$result = $this->getDefinedTable(Tour\SubgroupguideTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add Guide details");
					return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
				endif;
			
		}
		$subgroupdata = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id'=>$this->_id));
		foreach ($subgroupdata as $subgroupdata ){
			$subgroupid = $subgroupdata['id'];
		}
		$ViewModel = new ViewModel(array(
			'group_id'	      =>$this->_id,
			'subgroupid'      => $subgroupid,
			'guide'			  =>$this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'guide_type_obj'  =>$this->getDefinedTable(Tour\GuidetypeTable::class),
			'subassiguide'	  =>$this->getDefinedTable(Tour\SubgroupguideTable::class)->getAll(),
			'subflight_dtl'	  =>$this->getDefinedTable(Tour\SubgroupflightTable::class)->get(array($subgroupid)),
			
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     * Subgroup delete record Action:date 22/07/19
     */
	public function subremoveguideAction()
	{
		$this->init();
		$app_groupID = $this->getDefinedTable(Tour\SubgroupguideTable::class)->getColumn($this->_id,'app_group_id');
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\SubgroupguideTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('exe',['action' => 'manageguide', 'id' => $app_groupID]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('exe',['action' => 'manageguide', 'id' => $app_groupID]);
		}
		
	}

/**
 *  cancel Subgroup guide Action :date 22/09/19************************************************************************************
 */
	public function subguidecancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_subgroupID = $this->getDefinedTable(Tour\SubgroupguideTable::class)->getColumn($this->_id,'app_sub_group_id');
			$app_groupID = $this->getDefinedTable(Tour\SubgroupguideTable::class)->getColumn($this->_id,'app_group_id');
			
			$result = $this->getDefinedTable(Tour\SubgroupguideTable::class)->save(['id'=>$this->_id,'guide_assign'=>2]);
			if($result){
				$this->getDefinedTable(Tour\SubgroupTable::class)->save(['id'=>$app_subgroupID,'guide_status'=>1]);
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>11]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'manageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
				];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	/**
     *  return Subgroup  guide Action:date 22/09/19************************************************************************************
 
     */
	public function subguidereturnAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_subgroupID = $this->getDefinedTable(Tour\SubgroupguideTable::class)->getColumn($this->_id,'app_sub_group_id');
			$app_groupID = $this->getDefinedTable(Tour\SubgroupguideTable::class)->getColumn($this->_id,'app_group_id');

			$result = $this->getDefinedTable(Tour\SubgroupguideTable::class)->save(['id'=>$this->_id,'guide_assign'=>3]);
			if($result){
				$this->getDefinedTable(Tour\SubgroupTable::class)->save(['id'=>$app_subgroupID,'guide_status'=>1]);
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'guide_status'=>11]);
				$notification = [
					'route'		=> 'exe',
					'action'	=> 'manageguide',
					'key'		=> $app_groupID,
					'description'	=> $form['notify'],
					'created'		=> $this->_created,
				];
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$guide = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>3]);
				foreach($guide as $guides){
					$notify = [
						'notification'	=> $notification_result,
						'user'			=> $guides['id'],
						'type'			=> 1,
						'author' 	    =>$this->_author,
						'created'		=> $this->_created,
					];
					$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
				}
				$this->flashMessenger()->addMessage("success^ Action successful");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			}
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
	/**
     *  Notify the File Manager for Subgroup Action
     */
	public function subexenotifyfileAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
				'guide_status'=>12,
				
			);
			//echo '<pre>'; print_r($data); exit;
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Guide Assigned for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	   =>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//notifiy
			$fManager = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2,'subrole'=>1]);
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
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('exe', array('action'=>'manageguide','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Display guide type Action
     */
	public function categoryAction()
    {	
		$this->init();
		return new ViewModel(array(
			'title'        => 'guide type',
			'guidetype' => $this->getDefinedTable(Tour\GuidetypeTable::class)->getAll(),
		));
    }
	/**
     *  Add guide type Action
     */
	public function addcategoryAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'guide_type'	  =>$form['guide_type'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\GuidetypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('exe', array('action'=>'category'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add category");
				return $this->redirect()->toRoute('exe', array('action'=>'category'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'guidetype' => $this->getDefinedTable(Tour\GuidetypeTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit guide type  Action
    */
	public function editcategoryAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'guide_type'	  =>$form['guide_type'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\GuidetypeTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('exe', array('action'=>'category'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit guide type");
				return $this->redirect()->toRoute('exe', array('action'=>'category'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'guidetype' => $this->getDefinedTable(Tour\GuidetypeTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
  } 
	/**Guide Action**/
	
	public function guideAction()
    {	 
		$this->init();
        return new ViewModel(array(
				'title' => 'Guide Details',
				'gui' => $this->getDefinedTable(Tour\GuideTable::class)->getAll(),
				'gui_obj' => $this->getDefinedTable(Tour\GuidetypeTable::class),
				'qua_obj' => $this->getDefinedTable(Tour\QualificationTable::class),
		));
    }
		/**
     *  Add Driver Action
     */
	public function addguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$guide_type = (!empty($form['type_id']) && is_array($form['type_id'])) ? $form['type_id'] : array('0');
			$type_id = implode(',', $guide_type);
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'fname'		  		  =>$form['fname'],
				'mname' 	 		  =>$form['mname'],
				'lname' 	 		  =>$form['lname'],
				'gender' 			  =>$form['gender'],
				'license'  		      =>$form['license'],
				'contact' 		  	  =>$form['contact'],
				'tm_guide_type_id'  	          => $type_id,
				// 'tm_guide_type_id' 	  =>$form['type_id'],
				'type' 	  			  =>$form['type'],
				'lt' 	  			  =>$form['lt'],
				'status' 	  		  =>$form['status'],
				'author' 	  		  => $this->_author,
			    'created'	  		  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\GuideTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('exe', array('action'=>'guide'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the guide details");
				return $this->redirect()->toRoute('exe', array('action'=>'guide'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'guide' => $this->getDefinedTable(Tour\GuideTable::class)->get($this->_id),
			'gui' => $this->getDefinedTable(Tour\GuidetypeTable::class)->getAll(),
			'qua' => $this->getDefinedTable(Tour\QualificationTable::class)->getAll(),
			'subhead' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>9)),
	   
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit transaction  Action
    */
	public function editguideAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$guide_type = (!empty($form['type_id']) && is_array($form['type_id'])) ? $form['type_id'] : array('0');
			$type_id = implode(',', $guide_type);
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		      =>$form['id'],
				'fname'		  		  =>$form['fname'],
				'mname' 	 		  =>$form['mname'],
				'lname' 	 		  =>$form['lname'],
				'gender' 			  =>$form['gender'],
				'license'  		      =>$form['license'],
				'contact' 		  	  =>$form['contact'],
				//'tm_guide_type_id'  	          => $type_id,
				'tm_guide_type_id' 	  =>$form['type_id'],
				'type' 	  			  =>$form['type'],
				'lt' 	  			  =>$form['lt'],
				'status' 	  		  =>$form['status'],
				'author' 	  		  => $this->_author,
			    'created'	  		  => $this->_created,
			);
			$result = $this->getDefinedTable(Tour\GuideTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('exe', array('action'=>'guide'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit guide");
				return $this->redirect()->toRoute('exe', array('action'=>'guide'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'guide' => $this->getDefinedTable(Tour\GuideTable::class)->get($this->_id),
			'qua' => $this->getDefinedTable(Tour\QualificationTable::class)->getAll(),
			'gui' => $this->getDefinedTable(Tour\GuidetypeTable::class)->getAll(),
			'subheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>9)),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 
}
