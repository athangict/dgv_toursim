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
use Acl\Model As Acl;
use Administration\Model As Administration;
use Tour\Model As Tour;
class VisaController extends AbstractActionController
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
	protected $_fileExts; // lowest role of system
	protected $_maxSize; // lowest role of system
	 // highest role of system
    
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
     *  Display Entry Sector  Action
     */
	public function entrysectorAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'        => 'Entry Sector Details',
			'entry_sector' => $this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),
		));
    }
	/**
     *  Add Entry Sector Action
     */
	 public function addentrysecAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'sector'		  =>$form['sector'],
				'mode' 	 		  =>$form['mode'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\EntrysectorTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('visa', array('action'=>'entrysector'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the entry sector");
				return $this->redirect()->toRoute('visa', array('action'=>'entrysector'));
			endif;
		}
		
     $ViewModel = new ViewModel(array(
			'esec' => $this->getDefinedTable(Tour\EntrysectorTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit Entry Sector  Action
    */
	public function editentrysecAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
			    'id'	   		  =>$form['id'],
			    'sector'		  =>$form['sector'],
				'mode' 	 		  =>$form['mode'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\EntrysectorTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('visa', array('action'=>'entrysector'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit entry sector");
				return $this->redirect()->toRoute('visa', array('action'=>'entrysector'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
			'esec' => $this->getDefinedTable(Tour\EntrysectorTable::class)->get($this->_id),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 
/**
 *  Display Visa details Action
 */
    public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title' => 'Dashboard',
				'menus' => $this->getDefinedTable(Acl\AclTable::class)->renderDashboard($this->_user),
		));
    }
	/********************************************************International*************************************************************/
	/**
     *  International visa  Action
     */
	//public function visainterAction()
    //{	
		//$this->init();
		
		//$international_visa=$this->getDefinedTable(Tour\GroupTable::class)->get(array('visa_status'=>1,'tm_transaction_id'=>1));

		//echo '<pre>'; print_r($result); exit;
        //return new ViewModel(array(
			//'title' 		=> 'International visa',
			//'visa'  => $international_visa,
			//'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
		//));
    //}
		public function visainterAction()
    {	
		$this->init();
		// $year = date('Y');
		// $month = '-1'; // Default to all months
	
		if ($this->getRequest()->isPost()) {
			$form = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			
		}
		else{
			$month     = date('m');
			$year      = date('Y');
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
		);
		$visa = $this->getDefinedTable(Tour\GroupTable::class)->getDateWise($year, $month);
		$international_visa=$this->getDefinedTable(Tour\GroupTable::class)->get(array('visa_status'=>1,'tm_transaction_id'=>1));

	 // echo '<pre>'; print_r($data); exit;
        return new ViewModel(array(
			'title' 		=> 'International visa',
			'visa'  => $international_visa,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'data' => $data,
			'visa' =>$visa
		));
    }
	/**
     *  Manage Visa Action New one
     */
	public function managevisaAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) ==2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id= $params['0'];
		 return new ViewModel(array(
			'title'				=>'Visa',
			'id'			    =>$group_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($group_id),
			'trans_obj' 		=> $this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$group_id)),
			'nationality_obj'   => $this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'       => $this->getDefinedTable(Administration\CountryTable::class),
			'entry_sector_obj'  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'flight_data' 		=> $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id)),
			'package_obj'       => $this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzo_obj' 			=> $this->getDefinedTable(Tour\DzongkhagTable::class),
			'visastatus' 			=> $this->getDefinedTable(Tour\VisaStatusTable::class),
			'individual_data'   => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$group_id)),
			
			'user_id'	=> $this->_login_id,
			'notifyObj'	=> $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'	=> $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'	=> $this->getDefinedTable(Acl\AttachmentTable::class),
			'groupObj'	       => $this->getDefinedTable(Tour\GroupTable::class),
		));
    }
	/**
     *  Notify the File Manager  by hotel Action
     */
	public function visanotifyfileAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = array_merge_recursive(
					$this->getRequest()->getPost()->toArray(),
					$this->getRequest()->getFiles()->toArray()
			);
			$data = array(
				'id' =>$form['group_id'],
				'visa_status'=>2,
				//'hotel_done'=>1,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Visa  Done for Tour Group No <span class="text-info">'.$getTGno.'</span>',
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
				$folder_name = $this->getDefinedTable(Acl\ProcessTable::class)->getColumn(36, $column='file_folder');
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
									'process'     	=> 36,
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
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$form['group_id']));
			endif;
			
		}
		$ViewModel = new ViewModel(array(
			'hotel_data' =>$this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Manage International  Action
     */
	public function manageinterAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) ==2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id= $params['0'];
		$subgroupvisa = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->get(array('app_group_id'=>$this->_id));
        return new ViewModel(array(
			'title'				=>'Visa',
			'id'			    =>$group_id,
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($group_id),
			'trans_obj' 		=> $this->getDefinedTable(Tour\TransactionTable::class),
			'tourist_type_obj'  => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'program_data'  	=> $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$group_id)),
			'nationality_obj'   => $this->getDefinedTable(Tour\NationalityTable::class),
			'entry_sector_obj'  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exit_sector_obj'   => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'flight_data' 		=> $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id)),
			'package_obj'       => $this->getDefinedTable(Tour\PackageTable::class),
			'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzo_obj' 			=> $this->getDefinedTable(Tour\DzongkhagTable::class),
			'individual_data'   => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$group_id)),
			'subgroupdata'    => $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id'=>$this->_id)),
			'subgroupvisa'  => $subgroupvisa,
			
		));
    }
	/**
     *    Individual details Action
     */
	public function individualviewAction()
   {	
		$this->init();
        return new ViewModel(array(
			'title'     		=> 'Individual Details',
			'id' => $this->_id,
			//'individual_data'  => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'individual_data'  => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			//'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'group_data' 		=> $this->getDefinedTable(Tour\GroupTable::class)->get(array('tm_tour_group_no_id'=>$this->_id)),
			'nationality_obj'  =>$this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'      =>$this->getDefinedTable(Administration\CountryTable::class),
			'esec_obj'      =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsec_obj'      =>$this->getDefinedTable(Tour\ExitsectorTable::class),
		
		));
    }
	/*
	*Add Individual Details
	*/
	public function addindividualAction()
	{
		$this->init(); 
		$fileManagerDir = $this->_config['file_manager']['public_dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts= $this->_config['file_manager']['public_file_types'];
		//if(!is_dir($fileManagerDir)) {
			//mkdir($fileManagerDir, 0777);
		//}
	//	$this->_dir =realpath($fileManagerDir);
		
		$request = $this->getRequest();
		if ($request->isPost()) {
			$form = array_merge_recursive(
					$request->getPost()->toArray(),
					$request->getFiles()->toArray()
			);
        	
			//$folder_name = 'profile';
           // $file = $form['image-file'];
			//$ext = substr(strrchr($file['name'], "."), 1);
		
			// if(in_array($ext, $this->_fileExts)){
			// 	if($file['size'] > $this->_maxSize ){
			// 		$this->flashMessenger()->addMessage("error^ File size is to large. System only accepts ".$this->_maxSize."KB");
			// 	}else{
			// 		$a= rand(0,10);
			// 		$b=chr(rand(97,122));
			// 		$c=chr(rand(97,122));
			// 		$d= rand(0,11000);
			// 		$e=chr(rand(97,122));
			// 		$f= rand(0,10);
			// 		$date = date('ym',strtotime(date('Y-m-d')));
			// 		$file_name =  $date.$a.$b.$c.$d.$e.$f.'.' . $ext; //file path of the main picture
					
			// 	    $upload_path = $this->_dir. DIRECTORY_SEPARATOR . 'profile' .DIRECTORY_SEPARATOR. $file_name;
			// 		$result = rename($file['tmp_name'],  $upload_path);		
						
			$form = $this->getRequest()->getpost();	
			/*Calculate diff bw dates*/
		//	$d1 =  date( date('Y-m-d', strtotime($form['issue_date'])));
			//$d2 =  date( date('Y-m-d', strtotime($form['expiry_date'])));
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
									'email' 	     		=>$form['email'],
									'country_of_issue' 	    =>$form['country_of_issue'],
									'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
									'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
									'visit_bhutan' 			=>$form['visit_bhutan'],
									'document_type' 		=>$form['document_type'],
									'entry'					=>$form['entry'],
									'exit'					=>$form['exit'],
									'city' 		            =>$form['city'],
									'pro_image'			    =>$file_name,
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
								'email' 	     		=>$form['email'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'visit_bhutan' 			=>$form['visit_bhutan'],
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
			//else:
			// 	 $this->flashMessenger()->addMessage("Sorry^ Visa has expired");
			// 	 return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$form['group_id']));	
			// endif; 
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$form['group_id']));	
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to add details");
			    	return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$form['group_id']));
				}			
			}
		
	return new ViewModel(array(
			'title'           => 'Upload Image',
			'group_id'	      =>$this->_id,
			'individual_data' =>$this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$this->_id)),
			'nationality'     =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'         =>$this->getDefinedTable(Administration\CountryTable::class)->getAll(),	
			'esector'         =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
		));
	
    }
	public function getVisaByPassportAction()
{
    $this->init();

    $request = $this->getRequest();
    $passport = $request->getPost('passport');

    if (!$passport) {
        return $this->getResponse()->setContent(json_encode([
            'status' => false,
            'msg' => 'Passport missing'
        ]));
    }

    $visaTable = $this->getDefinedTable(\Tour\Model\VisaTable::class);

    $resultSet = $visaTable->select(['passport' => trim($passport)]);
    $data = $resultSet->current();

    if (!$data) {
        $passportAdapter = $this->_container->get('passport_db_adapter');
        $sql = new \Laminas\Db\Sql\Sql($passportAdapter);
        $select = $sql->select('app_individual');
        $select->where(['passport' => trim($passport)]);
        $statement = $sql->prepareStatementForSqlObject($select);
        $result = $statement->execute();
        $data = $result->current();
    }

    return $this->getResponse()->setContent(json_encode([
        'status' => true,
        'data' => (array)$data
    ]));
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
								'entry'					=>$form['entry'],
								'exit'					=>$form['exit'],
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
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$form['group_id']));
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
	
/*
	*Add Individual Details
	*/
	public function updateAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				$data = array(
									'id'			=>$this->_id,
									'status'			    =>$form['status'],
									'author' 			    =>$this->_author,
									'created'			    =>$this->_created,
									'modified'	    	    =>$this->_modified,
				);
				$result = $this->getDefinedTable(Tour\IndividualTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$form['group']));	
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to add details");
			    	return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$form['group']));
				}			
			}
			$ViewModel = new ViewModel(array(
					'title'           => 'Update Visa Status',
					'visastatus'		 =>$this->getDefinedTable(Tour\VisaStatusTable::class)->getAll(),
					'indvidual'     =>$this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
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
		//	echo'<pre>';print_r($indiv_id); exit;
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->delete($data);
			$result2 = $this->getDefinedTable(Tour\Individual_flightTable::class)->delete($indiv_id);
			$result3 = $this->getDefinedTable(Tour\Individual_hotelTable::class)->delete($indiv_id);
			//$result4 = $this->getDefinedTable(Tour\Individual_trekTable::class)->delete($indiv_id);
			$result5 = $this->getDefinedTable(Tour\Individual_domesflightTable::class)->delete($indiv_id);
			$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($paxs_data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Deleted");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$get_group));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$get_group));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'group_id'   => $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Notify Transport Action
     */
	public function notifytransportAction()
    {
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id' =>$form['group_id'],
				//'transport_msg' =>$form['transport_msg'],
			);
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'hotel',
				'action'	=> 'manageinter',
				'key'		=> $form['group_id'],
				'description'	=> 'Reserve Transport for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$transport_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>5]);
			foreach($transport_reservation as $transport_reservations){
				$notify = [
					'notification'	=> $notification_result,
					'user'			=> $transport_reservations['id'],
					'type'			=> 1,
					'author' 	    =>$this->_author,
					'created'		=> $this->_created,
				];
				$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result >0):
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('visa', array('action'=>'manageinter', 'id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ could not  notified for Transport reservation");
				return $this->redirect()->toRoute('visa', array('action'=>'manageinter', 'id'=>$form['group_id']));
			endif;
		}
		$viewModel =  new ViewModel(array(
			'id' => $this->_id,
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
	/**
     *  Apply Visa  Action
     */
	public function applyvisaAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
				'status' =>4,
			);
			//echo '<pre>'; print_r($form); exit;
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $form['group_id'],
				'description'	=> 'Apply visa Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	   =>$form['notify'],
				'created'		=> $this->_created,
			];
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
			//notifiy
			$fManager = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>2]);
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
				return $this->redirect()->toRoute('visa', array('action'=>'manageinter','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('visa', array('action'=>'manageinter','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'Individual_data' =>$this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/***************************************************************Regional****************************************************************************/
	
	
	/**
     *   Regional  Action
     */	
     public function visaregionalAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) ==2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id= $params['0'];
		
		$regional=$this->getDefinedTable(Tour\GroupTable::class)->get(array('visa_status'=>1,'tm_transaction_id'=>2));

		//echo '<pre>'; print_r($result); exit;
        return new ViewModel(array(
			'title' 		=> 'Regional Permit',
			'permit'  => $regional,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
		));
    }
	
/********************************************************************Miscelleneous************************************************************************/
/**
     * Miscelleneous  permit   Action
     */
	public function miscvisaAction()
    {	
		$this->init();
		$params = explode("-", $this->_id);
		if(sizeof($params) ==2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id= $params['0'];
		$regional=$this->getDefinedTable(Tour\GroupTable::class)->get(array('visa_status'=>1,'tm_transaction_id'=>3));
		

		//echo '<pre>'; print_r($result); exit;
        return new ViewModel(array(
			'title' 		=> 'Regional Permit',
			'permit'  => $regional,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
		));
    }
	
	
	

	/**************************************************************************SUBGROUP********************************************************************************************/
	/*** Add Subgroup Indidvidual****//*** Date 19/07/19 **/
	
	public function subaddindividualAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
								'app_group_id'			=>$form['group_id'],
								'app_sub_group_id'	   =>$form['subgroupid'],
								'tm_transaction_id'     =>$trans_type_id,
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'cur_nationality' 		=>$form['cur_nationality'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'm_status' 	     		=>$form['m_status'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'phone' 			    =>$form['phone'],
								'occupation' 	         =>$form['occupation'],
								'visa_fdate' 		    =>date('Y-m-d', strtotime($form['visa_fdate'])),
								'visa_tdate' 		    =>date('Y-m-d', strtotime($form['visa_tdate'])),
								'eport' 		     	=>$form['eport'],
								'export' 				=>$form['export'],
								'purpose' 				=>$form['purpose'],
								'accom' 				=>$form['accom'],
								'accom_name' 			=>$form['accom_name'],
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'visit_detls' 			=>$form['visit_detls'],
								'document_type' 		=>$form['document_type'],
								'per_addrss' 		    =>$form['per_addrss'],
								'visa_status' 		    =>$form['visa_status'],
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('visa', array('action'=>'manageinter', 'id'=>$form['group_id']));	
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to add details");
			    	return $this->redirect()->toRoute('visa', array('action'=>'manageinter','id'=>$form['group_id']));
				}			
			
		}
		$subgroupdata = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id'=>$this->_id));
		foreach ($subgroupdata as $subgroupdata ){
			$sub_pax = $subgroupdata['pax'];
			$subgroupid = $subgroupdata['id'];
		}
		$ViewModel = new ViewModel(array(
					'title'           => 'Upload Image',
					'group_id'	      =>$this->_id,
					'subgroupid'      => $subgroupid,
					//'subindividual_data' =>$this->getDefinedTable(SubindividualTable::class)->get(array('app_group_id'=>$this->_id)),
					'nationality'     =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
					'country'         =>$this->getDefinedTable(Tour\CountryTable::class)->getAll(),	
					'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
					'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),
				));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	
    }
	/**
     *  Edit  Subgroup individual details Action
   */
	public function subeditindividualAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$trans_type_id=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tm_transaction_id');
			$data = array(
								'id'					=>$form['id'],
								'app_group_id'			=>$form['group_id'],
								'app_sub_group_id'	   =>$form['subgroupid'],
								'tm_transaction_id'     =>$trans_type_id,
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'cur_nationality' 		=>$form['cur_nationality'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'm_status' 	     		=>$form['m_status'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'phone' 			    =>$form['phone'],
								'occupation' 	         =>$form['occupation'],
								'visa_fdate' 		    =>date('Y-m-d', strtotime($form['visa_fdate'])),
								'visa_tdate' 		    =>date('Y-m-d', strtotime($form['visa_tdate'])),
								'eport' 		     	=>$form['eport'],
								'export' 				=>$form['export'],
								'purpose' 				=>$form['purpose'],
								'accom' 				=>$form['accom'],
								'accom_name' 			=>$form['accom_name'],
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'visit_detls' 			=>$form['visit_detls'],
								'document_type' 		=>$form['document_type'],
								'per_addrss' 		    =>$form['per_addrss'],
								'visa_status' 		    =>$form['visa_status'],
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			//echo '<pre>'; print_r($paxs_data); exit;
			$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('visa', array('action'=>'individualview', 'id'=>$form['id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'individualview','id'=>$form['id']));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'individual_data'    => $this->getDefinedTable(Tour\SubgroupindividualTable::class)->get($this->_id),
			'nationality_data'   =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'			 =>$this->getDefinedTable(Tour\CountryTable::class)->getAll(),
			'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
			'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),	
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	
	/**
     * Subgroup delete record Action:date 22/07/19
     */
	public function delsubindividualAction()
	{
		$this->init();
		$app_groupID = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->getColumn($this->_id,'app_group_id');
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('visa',['action' => 'manageinter', 'id' => $app_groupID]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('visa',['action' => 'manageinter', 'id' => $app_groupID]);
		}
		
	}
		
		/*** Add Subgroup Indidvidual****//*** Date 19/07/19 **/
	
	public function subaddindividualregAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
								'app_group_id'			=>$form['group_id'],
								'app_sub_group_id'	   =>$form['subgroupid'],
								'tm_transaction_id'     =>$trans_type_id,
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'cur_nationality' 		=>$form['cur_nationality'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'm_status' 	     		=>$form['m_status'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'phone' 			    =>$form['phone'],
								'occupation' 	         =>$form['occupation'],
								'visa_fdate' 		    =>date('Y-m-d', strtotime($form['visa_fdate'])),
								'visa_tdate' 		    =>date('Y-m-d', strtotime($form['visa_tdate'])),
								'eport' 		     	=>$form['eport'],
								'export' 				=>$form['export'],
								'purpose' 				=>$form['purpose'],
								'accom' 				=>$form['accom'],
								'accom_name' 			=>$form['accom_name'],
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'visit_detls' 			=>$form['visit_detls'],
								'document_type' 		=>$form['document_type'],
								'per_addrss' 		    =>$form['per_addrss'],
								'visa_status' 		    =>$form['visa_status'],
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->save($data);
			if($result > 0){ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
						return $this->redirect()->toRoute('visa', array('action'=>'manageregional', 'id'=>$form['group_id']));	
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to add details");
			    	return $this->redirect()->toRoute('visa', array('action'=>'manageregional','id'=>$form['group_id']));
				}			
			
		}
		$subgroupdata = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id'=>$this->_id));
		foreach ($subgroupdata as $subgroupdata ){
			$sub_pax = $subgroupdata['pax'];
			$subgroupid = $subgroupdata['id'];
		}
		$ViewModel = new ViewModel(array(
					'title'           => 'Upload Image',
					'group_id'	      =>$this->_id,
					'subgroupid'      => $subgroupid,
					//'subindividual_data' =>$this->getDefinedTable(SubindividualTable::class)->get(array('app_group_id'=>$this->_id)),
					'nationality'     =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
					'country'         =>$this->getDefinedTable(Tour\CountryTable::class)->getAll(),	
					'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
					'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),
				));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	
    }
	/**
     *  Edit  Subgroup individual details Action
   */
	public function subeditindividualregAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$trans_type_id=$this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tm_transaction_id');
			$data = array(
				'id'					=>$form['id'],
								'app_group_id'			=>$form['group_id'],
								'app_sub_group_id'	   =>$form['subgroupid'],
								'tm_transaction_id'     =>$trans_type_id,
								'fname'	 				=>$form['fname'],
								'mname' 		 		=>$form['mname'],
								'lname'					=>$form['lname'],
								'dob'  					=>date('Y-m-d', strtotime($form['dob'])),
								'plc_of_birth' 			=>$form['plc_of_birth'],
								'cur_nationality' 		=>$form['cur_nationality'],
								'nationality_birth' 	=>$form['nationality_birth'],
								'gender' 			    =>$form['gender'],
								'm_status' 	     		=>$form['m_status'],
								'passport' 	     		=>$form['passport'],
								'country_of_issue' 	    =>$form['country_of_issue'],
								'issue_date' 			=>date('Y-m-d', strtotime($form['issue_date'])),
								'expiry_date' 			=>date('Y-m-d', strtotime($form['expiry_date'])),
								'phone' 			    =>$form['phone'],
								'occupation' 	         =>$form['occupation'],
								'visa_fdate' 		    =>date('Y-m-d', strtotime($form['visa_fdate'])),
								'visa_tdate' 		    =>date('Y-m-d', strtotime($form['visa_tdate'])),
								'eport' 		     	=>$form['eport'],
								'export' 				=>$form['export'],
								'purpose' 				=>$form['purpose'],
								'accom' 				=>$form['accom'],
								'accom_name' 			=>$form['accom_name'],
								'visit_bhutan' 			=>$form['visit_bhutan'],
								'visit_detls' 			=>$form['visit_detls'],
								'document_type' 		=>$form['document_type'],
								'per_addrss' 		    =>$form['per_addrss'],
								'visa_status' 		    =>$form['visa_status'],
								'author' 			    =>$this->_author,
								'created'			    =>$this->_created,
								'modified'	    	    =>$this->_modified,
			);
			//echo '<pre>'; print_r($paxs_data); exit;
			$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('visa', array('action'=>'individualviewreg', 'id'=>$form['id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'individualviewreg','id'=>$form['id']));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'individual_data'    => $this->getDefinedTable(Tour\SubgroupindividualTable::class)->get($this->_id),
			'nationality_data'   =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'			 =>$this->getDefinedTable(Tour\CountryTable::class)->getAll(),
			'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
			'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),	
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     * Subgroup delete record Action:date 22/07/19
    */
	public function delsubindividualregAction()
	{
		$this->init();
		$app_groupID = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->getColumn($this->_id,'app_group_id');
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('visa',['action' => 'manageregional', 'id' => $app_groupID]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('visa',['action' => 'manageregional', 'id' => $app_groupID]);
		}
		
	}
	/**
     *    Individual Subgroup details Action
     */
	public function subindividualviewAction()
   {	
		$this->init();
		$subgroupvisa = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->get($this->_id);
        return new ViewModel(array(
			'title'     		=> 'Individual Details',
			'id' => $this->_id,
			'nationality_obj'  =>$this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'      =>$this->getDefinedTable(Tour\CountryTable::class),
			'subgroupdata'     => $this->getDefinedTable(Tour\SubgroupTable::class)->get($this->_id),
			'subgroupvisa'     => $subgroupvisa,
			'esec_obj'      =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsec_obj'      =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			
		));
    }
	/**
     *    Individual Subgroup details Action
     */
	public function subindividualviewregAction()
   {	
		$this->init();
			$subgroupvisa = $this->getDefinedTable(Tour\SubgroupindividualTable::class)->get($this->_id);
        return new ViewModel(array(
			'title'     		=> 'Individual Details',
			'id' 				=> $this->_id,
			'nationality_obj'   =>$this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj'       =>$this->getDefinedTable(Tour\CountryTable::class),
			'subgroupdata'      => $this->getDefinedTable(Tour\SubgroupTable::class)->get($this->_id),
			'subgroupvisa'      => $subgroupvisa,
			'esec_obj'      =>$this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsec_obj'      =>$this->getDefinedTable(Tour\ExitsectorTable::class),
			
			));
    }
	/**
	 * @return image | pdf
	 * @usage documents are kept at highly secured non-public locations and this method reads and renders the document over the browser
	 */
	public function renderAction()
	{
		$this->init();
		$fileManagerDir = $this->_config['file_manager']['public_dir']; 
        $this->_maxSize = $this->_config['file_manager']['maxSize'];
        $this->_fileExts = $this->_config['file_manager']['public_file_types'];
		if(!is_dir($fileManagerDir)) {
			mkdir($fileManagerDir, 0777);
		}
		$this->_dir =realpath($fileManagerDir);
		$id = $this->_id;
		$passport = $this->getDefinedTable(Tour\IndividualTable::class)->get($id);
		
		foreach ($passport as $dtl):
		    $attachment = $dtl['pro_image'];
			$pass_no = $dtl['passport'];
		endforeach;
		$file = $this->_dir. DIRECTORY_SEPARATOR . 'profile' .DIRECTORY_SEPARATOR. $attachment;
		echo $this->__file($file, substr($pass_no,0,20));
		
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
		case 'png':
		case 'jpg':
		case 'jpeg':
		case 'gif':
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
 *  cancel Visa Action
 */
	public function visacancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\IndividualTable::class)->getColumn($this->_id,'app_group_id');
			
			$groupName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$getTouristId= $this->getDefinedTable(Tour\IndividualTable::class)->getColumn($this->_id,'fname');
			$getPass= $this->getDefinedTable(Tour\IndividualTable::class)->getColumn($this->_id,'passport');
			
			$result = $this->getDefinedTable(Tour\IndividualTable::class)->save(['id'=>$this->_id]);
			//if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID, 'visa_status'=>1]);
		
				$notification = [
					'route'			=> 'visa',
					'action'		=> 'managevisa',
					'key'			=> $app_groupID,
					'description'	=> 'Visa has been cancel for'.' '.$groupName.' '.'and please change according to instruction in message',
					'message'	    => '[<span class="text-info">for</span>'.' '.'<span class="text-danger">'.$getTouristId.'</span>'.' '.'<span class="text-info">with passport no</span> '.' <span class="text-danger">'.$getPass.'</span>'.' '.'<span class="text-info"> hotel </span>]'. ' '.'make changes as follow ['.' '.'<span class="text-danger">'.$form['notify'].'</span>'.']',
					'created'		=> $this->_created,
				];
			//	print_r($notification); exit;
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				
				//notifiy
				$hotel_reservation = $this->getDefinedTable(Acl\UsersTable::class)->get(['role'=>27]);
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
				
			/* }else{
				$this->flashMessenger()->addMessage("error^ Action not performed");
				return $this->redirect()->toRoute('tour',['action' => 'overview', 'id' => $app_groupID]);
			} */ 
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
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$this->_id));
			endif;
		}
		$parent_id =$this->getDefinedTable(Tour\GroupTable::class)->getColumn($this->_id, 'parent');
		  $ViewModel = new ViewModel(array(
			'id' 		=> $this->_id,
			'individual_data'    => $this->getDefinedTable(Tour\IndividualTable::class)->get($this->_id),
			'nationality_data'   =>$this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'country'			 =>$this->getDefinedTable(Setup\CountryTable::class)->getAll(),
			'esector'            =>$this->getDefinedTable(Tour\EntrysectorTable::class)->getAll(),	
			'exsector'           =>$this->getDefinedTable(Tour\ExitsectorTable::class)->getAll(),	
			'driver'          	 => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'individual'         => $this->getDefinedTable(Tour\IndividualTable::class)->get(array('app_group_id'=>$parent_id)),
			'indiv_obj'         => $this->getDefinedTable(Tour\IndividualTable::class),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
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
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa', 'id'=>$get_group));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('visa', array('action'=>'managevisa','id'=>$get_group));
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
     *    Apply Permit Action 
	      Meena
     */
	public function parkpermitAction()
   {	
		$this->init();
		
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();	
			/*application number*/
			$year = date('Y', strtotime($form['app_date']));
			$month = date('m', strtotime($form['app_date']));
			$appNumber = 'PP'.$year.$month;
			$getNextSerialNo = $this->getDefinedTable(Tour\Park_permitTable::class)->getApplicationNo($appNumber);
			$year_length = strlen((string)$year);
			$month_length = strlen((string)$month);
			$num_length = 2 + $year_length + $month_length;
			$tr_no_list = array();
			foreach($getNextSerialNo as $getNextSerialNos):
				array_push($tr_no_list, substr($getNextSerialNos['app_date'], $num_length)); 
			endforeach;
			if(sizeof($getNextSerialNo) > 0):
				$next_serial = max($tr_no_list) + 1;
			else:
				$next_serial = 1;
			endif;
			switch(strlen($next_serial)){
				case 1: $next_tr_serial = "000".$next_serial;  break;
				case 2: $next_tr_serial = "00".$next_serial;  break;
				case 3: $next_tr_serial = "0".$next_serial;   break;
				default: $next_tr_serial = $next_serial;       break; 
			}
			$app_no = $appNumber.$next_tr_serial;
			$data = array(				
					'application_no' 	       =>$app_no,
					'app_group_id' 	   =>$form['app_group_id'],
					'app_date' 		   =>$form['app_date'],
					'from_date' 	   =>$form['from_date'],
					'to_date'          =>$form['to_date'],
					'pax'              =>$form['pax'],
					'age_range_to'     =>$form['age_range_to'],
					'age_range_from'   =>$form['age_range_from'],
					'visa_officer_name'=>$form['visa_officer_name'],
					'contact'          =>$form['contact'],
					'package_id'       =>$form['package_id'],
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
			);	
			//echo'<pre>';print_r($data);exit;
			$data = $this->_safedataObj->rteSafe($data);			
			$result = $this->getDefinedTable(Tour\Park_permitTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add details");
			endif;
			return $this->redirect()->toRoute('visa', array('action'=>'view','id' =>$form['app_group_id']));
		}
		
		 return new ViewModel(array(
			'app_group_id'	          => $this->_id,
			'program' => $this->getDefinedTable(Tour\ProgramTable::class)->getprogram(['app_group_id'=>$this->_id]),
			'group' => $this->getDefinedTable(Tour\GroupTable::class)->get(['id'=>$this->_id]),
			'assign_guide_data' => $this->getDefinedTable(Tour\AssignguideTable::class)->get(['app_group_id'=>$this->_id]),
			'individual_data' => $this->getDefinedTable(Tour\IndividualTable::class)->get(['app_group_id'=>$this->_id]),
			'packageObj' => $this->getDefinedTable(Tour\PackageTable::class),
			'guideObj' => $this->getDefinedTable(Tour\GuideTable::class),
		));
	   /*  $ViewModel->setTerminal(True);
	    return $ViewModel; */
    }
	
	/**
     *    Apply Permit Overview Action 
	      Meena
     */
	public function permitoverviewAction()
   {	
		$this->init();
		 return new ViewModel(array(			 
			'id'	          => $this->_id,
			'permit' => $this->getDefinedTable(Tour\Park_permitTable::class)->get($this->_id), 
			'programObj' => $this->getDefinedTable(Tour\ProgramTable::class),
			'assign_guide_dataObj' => $this->getDefinedTable(Tour\AssignguideTable::class),		
			'packageObj' => $this->getDefinedTable(Tour\PackageTable::class),
			'guideObj' => $this->getDefinedTable(Tour\GuideTable::class),
			'program' => $this->getDefinedTable(Tour\ProgramTable::class)->getprogram(['app_group_id'=>$this->_id]),
			'group' => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'individual_dataObj' => $this->getDefinedTable(Tour\IndividualTable::class),
		));
	    
    }
	/**
     *    Apply Permit Overview Action 
	      Meena
     */
	public function viewAction()
   {	
		$this->init();
		$app_group_id=$this->_id;
		return new ViewModel(array(
			'app_group_id'	          => $this->_id,
			'permit' => $this->getDefinedTable(Tour\Park_permitTable::class)->get(['app_group_id'=>$app_group_id]),
			'groupObj' => $this->getDefinedTable(Tour\GroupTable::class), 
		));
    }
	/**
     *    Apply edit Permit Overview Action 
	      Meena
     */
	public function editpermitAction()
   {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();	
			/*application number*/
			$year = date('Y', strtotime($form['app_date']));
			$month = date('m', strtotime($form['app_date']));
			$appNumber = 'PP'.$year.$month;
			$getNextSerialNo = $this->getDefinedTable(Tour\Park_permitTable::class)->getApplicationNo($appNumber);
			$year_length = strlen((string)$year);
			$month_length = strlen((string)$month);
			$num_length = 2 + $year_length + $month_length;
			$tr_no_list = array();
			foreach($getNextSerialNo as $getNextSerialNos):
				array_push($tr_no_list, substr($getNextSerialNos['app_date'], $num_length)); 
			endforeach;
			if(sizeof($getNextSerialNo) > 0):
				$next_serial = max($tr_no_list) + 1;
			else:
				$next_serial = 1;
			endif;
			switch(strlen($next_serial)){
				case 1: $next_tr_serial = "000".$next_serial;  break;
				case 2: $next_tr_serial = "00".$next_serial;  break;
				case 3: $next_tr_serial = "0".$next_serial;   break;
				default: $next_tr_serial = $next_serial;       break; 
			}
			$app_no = $appNumber.$next_tr_serial;
			//$assign_guide_data = $this->getDefinedTable(Tour\AssignguideTable::class)->get(['app_group_id'=>$form['app_group_id']]);
			$data = array(			     								
					'id'               =>$this->_id,
					'application_no'   =>$app_no,
					'app_group_id' 	   =>$form['app_group_id'],
					'app_date' 		   =>$form['app_date'],
					'from_date' 	   =>$form['from_date'],
					'to_date'          =>$form['to_date'],
					'age_range_to'     =>$form['age_range_to'],
					'age_range_from'   =>$form['age_range_from'],
					'pax'              =>$form['pax'],
					'visa_officer_name' =>$form['visa_officer_name'],
					'contact'          =>$form['contact'],
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
			);	
			//echo'<pre>';print_r($data);exit;
			$data = $this->_safedataObj->rteSafe($data);			
			$result = $this->getDefinedTable(Tour\Park_permitTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add details");
			endif;
			return $this->redirect()->toRoute('visa', array('action'=>'view','id' => $form['app_group_id']));
		}
		
		return new ViewModel(array(
			'id'	          => $this->_id,
			'permit' => $this->getDefinedTable(Tour\Park_permitTable::class)->get($this->_id), 
			'program' => $this->getDefinedTable(Tour\ProgramTable::class)->getAll(),
			'assign_guide_dataObj' => $this->getDefinedTable(Tour\AssignguideTable::class),		
			'packageObj' => $this->getDefinedTable(Tour\PackageTable::class),
			'guideObj' => $this->getDefinedTable(Tour\GuideTable::class),
			'group' => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'individual_dataObj' => $this->getDefinedTable(Tour\IndividualTable::class),
		));
    }
	/**
    *  Delete/Disable Park permit Action
    */
	public function delparkpermitAction()
	{
		$this->init();
		
		$data = $this->_id;
		//echo $data;
		$this->getDefinedTable(Tour\Park_permitTable::class)->remove($data);
	    $this->flashMessenger()->addMessage("success^ Successfully Deleted");
		
		$redirectUrl = $this->getRequest()->getHeader('Referer')->getUri();
		return $this->redirect()->toUrl($redirectUrl);
	}
	
}
