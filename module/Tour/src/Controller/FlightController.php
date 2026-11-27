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
use Cost\Model As Cost;
use Acl\Model As Acl;
use Administration\Model As Administration;

class FlightController extends AbstractActionController 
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
 *  Display Flight details Action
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
     *  Flight Reservation  Action
     */
	//public function flightresAction()
   // {	
	//	$this->init();
		
		//$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->getAll();
     //   return new ViewModel(array(
	//		'title' 		=> 'Flight Reservation',
		//	'onGoingGroup'  => $onGoingGroup,
		//	'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
	//		'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
	//	));
   // }
   public function flightresAction()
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
		$onGoingGroup = $this->getDefinedTable(Tour\GroupTable::class)->getDateWise($year, $month);
		$international_flight=$this->getDefinedTable(Tour\GroupTable::class)->get(array('flight_status'=>1,'tm_transaction_id'=>[1,2]));

		//echo '<pre>'; print_r($result); exit;
        return new ViewModel(array(
			'title' 		=> 'Flight Reservation',
			'onGoingGroup'  => $international_flight,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
			// 'visa'  => $international_visa,
			// 'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'data' => $data,
			'onGoingGroup' =>$onGoingGroup
		));
    }
	/**
     *  Manage Ongoing Flight Reservation  Action
     */
	public function manageflightAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) ==2 )
		{
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id= $params['0'];
		$getFlightId=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
		foreach($getFlightId as $getFlightIds);
		
		$Entrydata =array();
		$Exitdata =array();
		/* if($getFlightIds['entry_mode']==0 And $getFlightIds['entry_arrangement']==0):	
			$getEntryDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
			foreach($getEntryDetail as $getEntryDetails);
			$Entrydatas =array(
				'id'    => $getEntryDetails['id'],
				'edate' => $getEntryDetails['entry_date'],
				'emode' => $getEntryDetails['entry_mode'],
				'earrg' => $getEntryDetails['entry_arrangement'],
				'esect' => $getEntryDetails['entry_sector'],
				'eres'  => $getEntryDetails['entry_res'],
				);
			array_push($Entrydata,$Entrydatas);
		//	print_r($Entrydatas);exit;
		else:
			$getEntryDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
			foreach($getEntryDetail as $getEntryDetails);
			$Entrydatas =array(
				'id'    => $getEntryDetails['id'],
				'edate' => $getEntryDetails['entry_date'],
				'emode' => $getEntryDetails['entry_mode'],
				'earrg' => $getEntryDetails['entry_arrangement'],
				'esect' => $getEntryDetails['entry_sector'],
				'eres'  => $getEntryDetails['entry_res'],
				);
			array_push($Entrydata,$Entrydatas);
		endif;
		if($getFlightIds['exit_mode']==0 And $getFlightIds['exit_arrangement']==0):
			$getExitDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
			foreach($getExitDetail as $getExitDetails);
			$Exitdatas =array(
				'id'     => $getExitDetails['id'],
				'exdate' => $getExitDetails['exit_date'],
				'exmode' => $getExitDetails['exit_mode'],
				'exarrg' => $getExitDetails['exit_arrangement'],
				'exsect' => $getExitDetails['exit_sector'],
				'exres'  => $getExitDetails['exit_res'],
				);
			array_push($Exitdata,$Exitdatas);
		else:
			$getExitDetail=$this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
			foreach($getExitDetail as $getExitDetails);
			$Exitdatas =array(
				'id'     => $getExitDetails['id'],
				'exdate' => $getExitDetails['exit_date'],
				'exmode' => $getExitDetails['exit_mode'],
				'exarrg' => $getExitDetails['exit_arrangement'],
				'exsect' => $getExitDetails['exit_sector'],
				'exres'  => $getExitDetails['exit_res'],
				);
			array_push($Exitdata,$Exitdatas);
		endif; */
	   return new ViewModel(array(
			'title' 		   => 'Flight Reservation',
			'id'			   => $this->_id,
			'onGoingFlight'    => $this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$group_id)),
			'trans_obj'	       => $this->getDefinedTable(Tour\TransactionTable::class),
			'flight'		   => $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id)),
			'indiv_flight'	   => $this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$group_id)),
			'flight_obj' 	   => $this->getDefinedTable(Tour\Individual_flightTable::class),
			'entry_sector_obj' => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'  => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'flightname_obj'   => $this->getDefinedTable(Tour\FlightnameTable::class),
			'entry_date'       => $getFlightIds['entry_date'],
			'exit_date'        => $getFlightIds['exit_date'],
			'entry'            => $Entrydata,
			'exit'             => $Exitdata,
			'flightStatusObj' => $this->getDefinedTable(Tour\FlightStatusTable::class),
			'individual_data'  =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$group_id)),
			'individualObj'    =>$this->getDefinedTable(Tour\IndividualTable::class),
			'flightnoObj'        =>$this->getDefinedTable(Tour\FlightNoTable::class),
			'flightfareObj'        =>$this->getDefinedTable(Tour\FlightfareTable::class),
			'nationality_obj'  => $this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'      => $this->getDefinedTable(Administration\CountryTable::class),
			'group_obj'        => $this->getDefinedTable(Tour\GroupTable::class),
			'user_id'		   => $this->_login_id,
			'notifyObj'		   => $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'  => $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'	   => $this->getDefinedTable(Acl\AttachmentTable::class),
			'groupObj'	       => $this->getDefinedTable(Tour\GroupTable::class),
			'flightnameObj'	   => $this->getDefinedTable(Tour\FlightnameTable::class),
			'domes_flight'	   => $this->getDefinedTable(Tour\Individual_domesflightTable::class)->get(array('app_group_id'=>$group_id)),
			'flightSecObj'    => $this->getDefinedTable(Tour\FlightNoTable::class),
			'exit_sector_obj'   => $this->getDefinedTable(Tour\EntrysectorTable::class),
			
		));
    }
	
	
	/**
     *  Add  subgroup  exit flight Action
     */
	public function addsubgroupflightAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$getSubFlight= $this->getDefinedTable(Tour\SubgroupflightTable::class)->get(array('app_group_id'=>$form['groupid']));
			foreach($getSubFlight as $getSubFlights);
			$data = array(
				'id'	  		   => $getSubFlights['id'],
				'flight_name'	   => $form['fname'],
		        'to_date'	       =>date('Y-m-d', strtotime($form['to_date'])),
			//	'f_exittime'	   =>date('H:i:sa', strtotime($form['ftime'])),
				'exflight_no'	   => $form['flight_no'],
				'reservation'	   => $form['res'],
				'remarks'     	   => $form['remarks'],
				'flight_status'    => 1,
			    'modified'	       => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\SubgroupflightTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['groupid']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add flight details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['groupid']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'group_id'	     => $this->_id,
			'flight_name'	 => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
			'subflight'	 => $this->getDefinedTable(Tour\SubgroupflightTable::class)->getAll(),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	
	/**
     *  Notify the File manager  by hotel Action
     */
	public function flightnotifyfileAction()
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
				'id'               => $form['group_id'],
				'flight_status'    => 2,
				'flight_done'      => 1,
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		    => 'application',
				'action'	    => 'allnotifications',
				'key'		    => $form['group_id'],
				'description'	=> 'Flight Reservation Done for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	    => $form['notify'],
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
					'author' 	    => $this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			//attachment save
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
				}
			}//attac ends here
			
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'group_id' 	 => $this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	
/**
 *  cancel  flight Action
 */
	public function flightcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($this->_id,'app_group_id');
			$result1 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save(['id'=>$this->_id,'entry_cancel'=>1,]);
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save(['id'=>$this->_id,'exit_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'flight_status'=>1,]);
			$group_name= $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$notification = [
				'route'		    => 'flight',
				'action'	    => 'manageflight',
				'key'		    => $app_groupID,
				'description'	=> 'Flight for group'.' '.'<span class="text-info">'.$group_name.'</span>'.' '.'have been return and  please change according to instruction in message box',
				'message'	    => '<span class="text-info">[Please make changes as ]</span>'.' '.'<span class="text-danger">'.$form['notify'].'</span>',
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification);exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//notifiy
			$flight_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>23]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notify);exit;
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
 *  cancel domestic flight Action
 */
	public function domesflightcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->getColumn($this->_id,'app_group_id');
			$result1 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save(['id'=>$this->_id,'entry_cancel'=>1,]);
			$result2 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save(['id'=>$this->_id,'exit_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'flight_status'=>1,]);
			$group_name= $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$notification = [
				'route'		    => 'flight',
				'action'	    => 'manageflight',
				'key'		    => $app_groupID,
				'description'	=> 'Flight for group'.' '.'<span class="text-info">'.$group_name.'</span>'.' '.'have been return and  please change according to instruction in message box',
				'message'	    => '<span class="text-info">[Please make changes as ]</span>'.' '.'<span class="text-danger">'.$form['notify'].'</span>',
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification);exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//notifiy
			$flight_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>23]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notify);exit;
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
		//	echo '<pre>'; print_r($form); exit;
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
			$this->_dbconnection->beginTransaction(); //***Transaction begins here***//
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
				$this->_dbconnection->commit(); 
				$this->flashMessenger()->addMessage("success^ Successfully Attached and Notified");
			else:
				$this->_dbconnection->rollback(); 
				$this->flashMessenger()->addMessage("error^ could not notify and attach.");
			endif;
			return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$id));
		}
		
		$viewModel =  new ViewModel(array(
			'id' => $id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/**
     *  Add  ongoing flight Action
     */
	public function addongoingflightAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		   => $form['flight_id'],
					'app_group_id'	   => $form['group_id'],
					'entry_mode'	   => $form['emode'],
					'entry_fname'	   => $form['fname'],
					'eflight_no'	   =>$form['eflight_no'],
					'eflight_sector'	   =>$form['eflight_sector'], 
					'exflight_sector'	   =>$form['exflight_sector'],
					'entry_res'	   	   => $form['eres'],
					'entry_class'	   => $form['entryclass'],
					'efare_type'	   => $form['entryfare'],
					'entry_fare_cost'  => $form['entry_fare_cost'],
					'entry_sector'	   => $form['entry_sector'],
					'entry_arrangement'=> $form['earrang'],
					// 'eflight_details'  => $form['eflight_details'],
					'exit_mode'	       => $form['exmode'],
					'exit_fname'	   => $form['ex_fname'],
					'exflight_no'	   =>$form['exflight_no'],
					'exit_res'	   	   => $form['exres'],
					'exit_class'	   => $form['entryclass'],
					'exfare_type'	   => $form['exitfare'],
					'exit_fare_cost'   => $form['exit_fare_cost'],
					'exit_sector'      => $form['exsector'],
					'exit_arrangement' => $form['exarrang'],
					// 'exflight_details' => $form['exflight_details'],
					'remarks' 		   => $form['remarks'],
					'entry_date' => $form['entry_date'],
					'exit_date' => $form['exit_date'],
					'entry_cancel'	   => 0,
					'exit_cancel'	   => 0,
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
				);
				//echo '<pre>';print_r($data);exit;
			$result = $this->getDefinedTable(Tour\Individual_flightTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'flight_id'	      => $this->_id,
			'flight_name'	  => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
			'flight_no'	  => $this->getDefinedTable(Tour\FlightNoTable::class)->getAll(),
			'fare_type'	  => $this->getDefinedTable(Tour\FlightfareTable::class)->getAll(),
			'flight'		  => $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'indiv_flight'=> $this->getDefinedTable(Tour\Individual_flightTable::class)->get($this->_id),
			'flightStatusObj' => $this->getDefinedTable(Tour\FlightStatusTable::class),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Add  domestic flight Action
     */
	public function adddomesticflightAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		   => $form['flight_id'],
					'app_group_id'	   => $form['group_id'],
					'entry_mode'	   => $form['emode'],
					'entry_fname'	   => $form['fname'],
					'entry_date'	   => $form['entry_date'],
					'eflight_no'	   =>$form['eflight_no'],
					'entry_res'	   	   => $form['eres'],
					'entry_class'	   => $form['entryclass'],
					'efare_type'	   => $form['entryfare'],
					'entry_fare_cost'  => $form['entry_fare_cost'],
					'entry_sector'	   => $form['esector'],
					'entry_arrangement'	=> $form['earrang'],
					'eflight_details'  => $form['eflight_details'],
					'exit_mode'	       => $form['exmode'],
					'exit_fname'	   => $form['fname'],
					'exit_date'	       => $form['exit_date'],
					'exflight_no'	   =>$form['exflight_no'],
					'exit_res'	   	   => $form['exres'],
					'exit_class'	   => $form['entryclass'],
					'exfare_type'	   => $form['exitfare'],
					'exit_fare_cost'   => $form['exit_fare_cost'],
					'exit_sector'      => $form['exsector'],
					'exit_arrangement' => $form['exarrang'],
					'exflight_details'  => $form['exflight_details'],
					'remarks' 		   => $form['remarks'],
					'ttl'              =>$form['ttl'],
					'entry_cancel'	   => 0,
					'exit_cancel'	   => 0,
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
				);
				//echo'<pre>';print_r($data); exit;
			$result = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'flight_id'	      => $this->_id,
			'flight_name'	  => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
			'flight'		  => $this->getDefinedTable(Tour\FlightTable::class)->get($this->_id),
			'indiv_flight'    => $this->getDefinedTable(Tour\Individual_domesflightTable::class)->get($this->_id),
			'flightStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'flight_no'	  => $this->getDefinedTable(Tour\FlightNoTable::class)->getAll(),
			'fare_type'	  => $this->getDefinedTable(Tour\FlightfareTable::class)->getAll(),
			'entry_sector_obj'  =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/*
	*Add individual by flight
	*/
	public function addindividualAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$d1 =  date('Y-m-d', strtotime($form['issue_date']));
			$d2 =  date('Y-m-d', strtotime($form['expiry_date']));
			//$month =$d1->diff($d2)->m . " Months";
			//$year =$d1->diff($d2)->y . " Years";
			//$days =$d1->diff($d2)->d . " days";
	
			//if($month<6 || $year<0):
				$data = array(
									'app_group_id'			=>$form['group_id'],
									'fname'	 				=>$form['fname'],
									'mname' 		 		=>$form['mname'],
									'lname'					=>$form['lname'],
									'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
									'plc_of_birth' 			=>$form['plc_of_birth'],
									'nationality_birth' 	=>$form['nationality_birth'],
									'gender' 			    =>$form['gender'],
									'passport' 	     		=>$form['passport'],
									'country_of_issue' 	    =>$form['country_of_issue'],
									'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
									'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
									//'visit_bhutan' 			=>$form['visit_bhutan'],
									'document_type' 		=>$form['document_type'],
									'city' 		            =>$form['city'],
									//'pro_image'			    =>$file_name,
									'author' 			    =>$this->_author,
									'created'			    =>$this->_created,
									'modified'	    	    =>$this->_modified,
				);
					$result = $this->getDefinedTable(Tour\IndividualTable::class)->save($data);
				$data2 = array(
								'app_group_id'			=>$form['group_id'],
								'individual_id'	 		=>$result,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
						);
				$data3 = array(
								'indiv_id'	 	        =>$result,
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								//'visit_bhutan' 			=>$form['visit_bhutan'],
								'document_type' 		=>$form['document_type'],
								'city' 		            =>$form['city'],
								//'pro_image'			    =>$file_name,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
						);
				$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save($data2);
				$result3 = $this->getDefinedTable(Tour\Individual_hotelTable::class)->save($data2);
				$result4 = $this->getDefinedTable(Tour\General_individualTable::class)->save($data3);
				$result5 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save($data2);
		/*	else:
				 $this->flashMessenger()->addMessage("Sorry^ Visa has expired");
				 return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$form['group_id']));	
			endif; */
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$form['group_id']));	
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to add details");
			    	return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
				}			
			
		}
	
		
		$ViewModel = new ViewModel(array(
					'title'           => 'Upload Image',
					'group_id'	      =>$this->_id,
					'individual_data' =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
					'nationality'     =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
					'country'         =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(),	
					'esector'         =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
					'exsector'        =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),
				));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	
    }
	/*
	 *  Miscelleneous Flight Reservation  Action
     */
	public function miscflightresAction()
    {	
		$this->init();
	
		$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->get(array('flight_status'=>1,'tm_transaction_id'=>3));
        return new ViewModel(array(
			'title' 		=> 'Flight Reservation',
			'onGoingHotel'  => $onGoingGroup,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
		));
    }
	
	/*
	*View Individual by Flight officer
	*/
		public function viewindividualAction()
    {	
		$this->init();
		
			$subGroupID = $this->getDefinedTable(Tour\GroupTable::class)->getColumn(['id' => $this->_id],'parent');
			// echo print($subGroupID); exit;
		 return new ViewModel(array(
			'title'				=>'Visa',
			'id'			    =>$this->_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'trans_obj' 		=> $this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'nationality_obj'   => $this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'       => $this->getDefinedTable(Administration\CountryTable::class),
			'entry_sector_obj'  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'flight_data' 		=> $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$this->_id)),
			'package_obj'       => $this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzo_obj' 			=> $this->getDefinedTable(Tour\DzongkhagTable::class),
			'individual_data'   => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'individual_dataParent'   => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$subGroupID)),
			//'subgroupdata'      =>$this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
			'user_id'	=> $this->_login_id,
			'notifyObj'	=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'	=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'groupObj'	       => $this->getDefinedTable(Tour\GroupTable::class),
			
			'trans_obj' 		=> $this->getDefinedTable(Tour\TransactionTable::class),
			'transport_obj' 		=> $this->getDefinedTable(Tour\TransportTable::class),
			'vec_obj' 	     	=> $this->getDefinedTable(Tour\VehicleTable::class),
			'dri_obj' 	     	=> $this->getDefinedTable(Tour\DriverTable::class),
			'flight' 			=> $this->getDefinedTable(Tour\FlightTable::class)->getAll(),
			'driver'          	=> $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			
		));
    }
	/**
     *  Edit  individual details Action
   */
	public function editindividualAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$trans_type_id=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tm_transaction_id');
			$data = array(
								'id'					=>$form['id'],
							   'app_group_id'			=>$form['group_id'],
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'document_type' 		=>$form['document_type'],
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			//echo '<pre>'; print_r($paxs_data); exit;
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['group_id']));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'individual_data'    => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'nationality_data'   =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'			 =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(),
			'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
			'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),	
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	

	/**
     *  Delete  individual details Action
     */
	public function delindividualAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
				
			);
			//print_r($data); exit;
			$get_group=$this->getDefinedTable(Tour\IndividualTable::class)->getColumn($form['group_id'], 'app_group_id' );
			$id=$this->getDefinedTable(Tour\IndividualTable::class)->getColumn($form['group_id'], 'id' );
			$get_paxs=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($get_group, 'pax' );
			//$get_indiv_id=$this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($form['group_id'], 'individual_id');
			$paxs_data =array(
				'id' =>$get_group,
				'pax' =>$get_paxs - 1,
			);
			$indiv_id = array(
				'app_group_id' =>$get_group,
				'individual_id' =>$form['group_id'],
				//'entry_date' =>$get_indiv_id,
				
			);
			//echo'<pre>';print_r($indiv_id); exit;
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->delete($data);
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->delete($indiv_id);
			$result3 = $this->getDefinedTable(Tour\Individual_hotelTable::class)->delete($indiv_id);
			$result5 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->delete($indiv_id);
			$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($paxs_data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Deleted");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$get_group));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$get_group));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'group_id'   => $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *    Individual details Action
     */
	public function individualviewAction()
   {	
		$this->init();
       $ViewModel = new ViewModel(array(
			'title'     		=> 'Individual Details',
			'id' => $this->_id,
			//'individual_data'  => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'individual_data'  => $this->getDefinedTable(Tour\IndividualTable::class)->getAll(),
			//'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get(array('tm_tour_group_no_id'=>$this->_id)),
			'nationality_obj'  =>$this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'      =>$this->getDefinedTable(Administration\CountryTable::class),
			'esec_obj'      =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsec_obj'      =>$this->getDefinedTable(Tour\ExitsectorTable::class),
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Check Domestic Flight Action
     */
	public function domesflightavailAction()
	 {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
							'id'					=>$form['id'],
							'domesflgt_status'	 	=>1,
								
			);
			//echo '<pre>'; print_r($data); exit;
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$form['id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['id']));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'domesflight'    => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Remove Domestic Flight Action
     */
	public function domesflightremoveAction()
	 {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
							'id'					=>$form['id'],
							'domesflgt_status'	 	=>0,
								
			);
			//echo '<pre>'; print_r($data); exit;
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight', 'id'=>$form['id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$form['id']));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'domesflight'    => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	
	
/********************************************************************SUBGROUP*********************************************************************************/
/**
 *  cancel  flight Action
 */
	public function subflightcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($this->_id,'app_group_id');
			$result1 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save(['id'=>$this->_id,'entry_cancel'=>1,]);
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save(['id'=>$this->_id,'exit_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'flight_status'=>1,]);
			$group_name= $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$notification = [
				'route'		    => 'flight',
				'action'	    => 'manageflight',
				'key'		    => $app_groupID,
				'description'	=> 'Flight for group'.' '.'<span class="text-info">'.$group_name.'</span>'.' '.'have been return and  please change according to instruction in message box',
				'message'	    => '<span class="text-info">[Please make changes as ]</span>'.' '.'<span class="text-danger">'.$form['notify'].'</span>',
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification);exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//notifiy
			$flight_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>23]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notify);exit;
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('tour',['action' => 'suboverview', 'id' => $app_groupID]);
			
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
/**
 *  cancel domestic flight Action
 */
	public function subdomesflightcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->getColumn($this->_id,'app_group_id');
			$result1 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save(['id'=>$this->_id,'entry_cancel'=>1,]);
			$result2 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save(['id'=>$this->_id,'exit_cancel'=>1,]);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID,'flight_status'=>1,]);
			$group_name= $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$notification = [
				'route'		    => 'flight',
				'action'	    => 'manageflight',
				'key'		    => $app_groupID,
				'description'	=> 'Flight for group'.' '.'<span class="text-info">'.$group_name.'</span>'.' '.'have been return and  please change according to instruction in message box',
				'message'	    => '<span class="text-info">[Please make changes as ]</span>'.' '.'<span class="text-danger">'.$form['notify'].'</span>',
				'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notification);exit;
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			//notifiy
			$flight_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>23]);
			foreach($flight_reservation as $flight_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $flight_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
			];
			//echo'<pre>';print_r($notify);exit;
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('tour',['action' => 'suboverview', 'id' => $app_groupID]);
			
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
/**
     *  Add  individual details to Subgroup Action
   */
	public function addsubgrpindivdualAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
								'app_group_id' 			=> $this->_id,
								'fname'	 				=>$form['fname'],
							    'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'city' 			        =>$form['city'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'document_type' 		=>$form['document_type'], 
								'document_type' 		=>$form['document_type'], 
								'pro_image' 		    =>$form['image-file'], 
								'indiv_id_subgrp' 	    =>$form['indiv_id_subgrp'], 
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			//echo '<pre>'; print_r($data); exit;
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->save($data);
		
			$data2 = array(
							'app_group_id'			=>$this->_id,
							'individual_id'	 		=>$result,
							'created'			    =>$this->_created,
							'modified'	    	    =>$this->_modified,
					);
				//echo '<pre>'; print_r($data2); exit;
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->save($data2);
			$result3 = $this->getDefinedTable(Tour\Individual_hotelTable::class)->save($data2);
			$result5 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->save($data2);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('flight', array('action'=>'viewindividual', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'viewindividual','id'=>$this->_id));
			endif;
		}
		$parent_id =$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'parent');
		  $ViewModel = new ViewModel(array(
			'id' 		=> $this->_id,
			'individual_data'    => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'nationality_data'   =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'			 =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(),
			'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
			'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),	
			'driver'          	 => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'individual'         => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$parent_id)),
			'indiv_obj'         => $this->getDefinedTable(Tour\IndividualTable::class),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }

/*
	 * Function to load dob
	*
	**/
	public function getindividualAction()
	{
		$form = $this->getRequest()->getPost();
		$dzoID =$form['id'];
		
		$individual = $this->getDefinedTable(Tour\IndividualTable::class)->get(array('id' => $dzoID));
		// $indiv_obj=$this->getDefinedTable(Administration\CountryTable::class);
		$fname = "<option value=''></option>";
		$mname = "<option value=''></option>";
		$lname = "<option value=''></option>";
		$passport = "<option value=''></option>";
		$dob = "<option value=''></option>";
		$birth = "<option value=''></option>";
		$gender = "<option value=''></option>";
		$city = "<option value=''></option>";
		$plc_of_birth = "<option value=''></option>";
		$country_of_issue = "<option value=''></option>";
		$issue_date = "<option value=''></option>";
		$expiry_date = "<option value=''></option>";
		$document_type = "<option value=''></option>";
		$visit_bhutan = "<option value=''></option>";
		$uploadfile = "<option value=''></option>";
		foreach ($individual as $individuals):
			$fname .= "<option value='" . $individuals['fname'] ."'selected>". $individuals['fname'] . "</option>";
			$mname .= "<option value='" . $individuals['mname'] ."'selected>". $individuals['mname'] . "</option>";
			$lname .= "<option value='" . $individuals['lname'] ."'selected>". $individuals['lname'] . "</option>";
			$passport .= "<option value='" . $individuals['passport'] ."'selected>". $individuals['passport'] . "</option>";
			$dob .= "<option value='" . $individuals['dob'] ."'selected>".$individuals['dob'] . "</option>";
			$birth .= "<option value='" . $individuals['nationality_birth'] ."'selected>". $individuals['nationality_birth'] . "</option>";
			$gender .= "<option value='" . $individuals['gender'] ."'selected>". $individuals['gender'] . "</option>";
			$city .= "<option value='" . $individuals['city'] ."'selected>". $individuals['city'] . "</option>";
			$plc_of_birth .= "<option value='" . $individuals['plc_of_birth'] ."'selected>". $individuals['plc_of_birth'] . "</option>";
			$country_of_issue .= "<option value='" . $individuals['country_of_issue'] ."'selected>". $individuals['country_of_issue'] . "</option>";
			$issue_date .= "<option value='" . $individuals['issue_date'] ."'selected>".$individuals['issue_date'] . "</option>";
			$expiry_date .= "<option value='" . $individuals['expiry_date']."'selected>". $individuals['expiry_date'] . "</option>";
			$document_type .= "<option value='" . $individuals['document_type']."'selected>". $individuals['document_type'] . "</option>";
			$visit_bhutan .= "<option value='" . $individuals['visit_bhutan'] ."'selected>". $individuals['visit_bhutan'] . "</option>";
			$uploadfile .= "<option value='" . $individuals['pro_image'] ."'selected>". $individuals['pro_image'] . "</option>"; 
		endforeach;
		//print_R($birth);exit;
		echo json_encode([
			'fname' => $fname,
			'mname' => $mname,
			'lname' => $lname,
			'passport' => $passport,
			 'dob' => $dob,
			'birth' => $birth, 
			'gender' => $gender, 
			'city' => $city, 
			'plc_of_birth' => $plc_of_birth, 
			'country_of_issue' => $country_of_issue, 
			'issue_date' => $issue_date, 
			'expiry_date' => $expiry_date, 
			'document_type' => $document_type, 
			'visit_bhutan' => $visit_bhutan, 
			'uploadfile' => $uploadfile, 
		]);
		exit;
	}
/**
     *  Delete  individual details Action
     */
	public function subdelindividualAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			
		$form = $this->getRequest()->getpost();
		//echo  $form; exit;
			$data = array(
				'id' =>$form['group_id'],
				
			);
			//print_r($data); exit;
			$get_group=$this->getDefinedTable(Tour\IndividualTable::class)->getColumn($form['group_id'], 'app_group_id' );
			$id=$this->getDefinedTable(Tour\IndividualTable::class)->getColumn($form['group_id'], 'id' );
			$get_paxs=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($get_group, 'pax' );
			//$get_indiv_id=$this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($form['group_id'], 'individual_id');
			$paxs_data =array(
				'id' =>$get_group,
				'pax' =>$get_paxs - 1,
			);
			$indiv_id = array(
				'app_group_id' =>$get_group,
				'individual_id' =>$form['group_id'],
				//'entry_date' =>$get_indiv_id,
				
			);
			//echo'<pre>';print_r($indiv_id); exit;
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->delete($data);
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->delete($indiv_id);
			$result3 = $this->getDefinedTable(Tour\Individual_hotelTable::class)->delete($indiv_id);
			$result5 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->delete($indiv_id);
			$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($paxs_data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Deleted");
				return $this->redirect()->toRoute('flight', array('action'=>'viewindividual', 'id'=>$get_group));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('flight', array('action'=>'viewindividual','id'=>$get_group));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'id' => $this->_id,
			'name' => $this->getDefinedTable(Tour\IndividualTable::class)->getColumn($this->_id, 'fname'),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Display Flight Names  Action
     */
	public function flightnameAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'=> 'Flight Name Detail',
			'flightname' => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
		));
    }
	/**
     *  Add Flight name Action
     */
	public function addflightAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'flight_name'	  =>$form['flight_name'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\FlightnameTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('flight', array('action'=>'flightname'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add flight name");
				return $this->redirect()->toRoute('flight', array('action'=>'flightname'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'flight_name' => $this->getDefinedTable(Tour\FlightnameTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit guide type  Action
    */
	public function editflightAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'flight_name'	  =>$form['flight_name'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\FlightnameTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('flight', array('action'=>'flightname'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit flight name");
				return $this->redirect()->toRoute('flight', array('action'=>'flightname'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'flight_name' => $this->getDefinedTable(Tour\FlightnameTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
  } 
/**
     *  add flight fare
     */
	public function addflightfareAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'flight_fare' 	      => $form['flight_fare'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\FlightfareTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('flight', array('action'=>'flightfare'));
		}
		$ViewModel = new ViewModel(array(	
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	/**
     *  edit flight fare
     */
	public function editflightfareAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'				  => $form['id'],
				'flight_fare' 	      => $form['flight_fare'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\FlightfareTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully edited");
				}
			else{
					$this->flashMessenger()->addMessage("error^ failed to edit");
				}			
			return $this->redirect()->toRoute('flight', array('action'=>'flightfare'));
		}
		$ViewModel = new ViewModel(array(
			'edit_flightfare' => $this->getDefinedTable(Tour\FlightfareTable::class)->get($this->_id),
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	// sector 
	public function sectorAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'            => 'Flight No',
			'flightno' => $this->getDefinedTable(Tour\FlightNoTable::class)->getAll(),
		));
    }
	/**
     *  add flight no
     */
	public function addsectorAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'flight_no' 	      => $form['flight_no'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\FlightNoTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('flight', array('action'=>'sector'));
		}
		$ViewModel = new ViewModel(array(	
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	/**
     *  edit flight no
     */
	public function editsectorAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'				  => $form['id'],
				'flight_no' 	      => $form['flight_no'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			$result = $this->getDefinedTable(Tour\FlightNoTable::class)->save($data);
			if ($result > 0) :
				$this->flashMessenger()->addMessage("success^ Successfully edited");
				return $this->redirect()->toRoute('flight', array('action'=>'sector'));
			 else :
				$this->flashMessenger()->addMessage("error^ Failed to edit entry sector");
				return $this->redirect()->toRoute('flight', array('action'=>'sector'));
			endif;
			}	
		$ViewModel = new ViewModel(array(
			'flightno' => $this->getDefinedTable(Tour\FlightNoTable::class)->get($this->_id),
			// 'esec' => $this->getDefinedTable(Tour\EntrysectorTable::class)->get($this->_id),
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    } 
	/**
     *  Flight Fare
     */
	public function flightfareAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'            => 'Flight Fare',
			'flightfare' => $this->getDefinedTable(Tour\FlightfareTable::class)->getAll(),
		));
    }
		/**
     *  Confirm hotel Action
     */
	public function confirmflightAction()
    {	
		$this->init();
		
			$data = array(
				'id'				=> $this->_id,
				'flight_status'	      		=> 4,
				'author' 	  	  	=> $this->_author,
				'modified'	  	  	=> $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0):
				$total=0;
				foreach($this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$this->_id)) as $flight):
					if($flight['entery_arrangement']==1 || $flight['exit_arrangement']==1 ){
						$amt=$flight['entry_fare_cost']+$flight['exit_fare_cost'];
						$total+=$amt;
					}
				endforeach;
				//print_r($total);exit;
				if($total!=0){
					foreach($this->getDefinedTable(Tour\GroupTable::class)->get($result) as $group);
					$rate=$total/$group['pax'];
					$data1 = array(
						'group_id' => $result,
						'costing_master'		 =>6,
						'unit' 			 =>$group['pax'],
						'amount'			 =>$rate,
						'no_nights' 			=>1,
						'currency'			 =>2,
						'total'			 =>$total,
						'grand_tot'			 =>$total,
						'author' 			 =>$this->_author,
						'created'			 =>$this->_created,
						'modified'	    	 =>$this->_modified,
					    
					);
					$result1 = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data1);
				}
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel");
			return $this->redirect()->toRoute('flight', array('action'=>'manageflight','id'=>$this->_id));
			endif;
		
	  
    }
	
}
