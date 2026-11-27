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
use Administration\Model As Administration;
use Tour\Model As Tour;
use Acl\Model As Acl;

class ItineraryController extends AbstractActionController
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
     *  Package details Action
	 *	where we will add the itinerary to program
     */
	public function activitytypeAction()
    {	
		$this->init();
		  return new ViewModel(array(
			'title'         => 'Activity Type Details',
			'activitytype' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			
		));
    }
	public function activitiesAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title' => 'Activities Detail',
			'activitytype_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'activities' => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),	
		));
    }
	/**
     *  Display Sub Activity  Action
     */
	public function subactivityAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title' => 'Activities Detail',
			'subactivity'=> $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),	
			'activityObj'=>$this->getDefinedTable(Tour\ActivitiesTable::class),
			'monumentObj'=>$this->getDefinedTable(Tour\MonumentTable::class),
			'camptObj'=>$this->getDefinedTable(Tour\CampsiteTable::class),
			'parkObj'=>$this->getDefinedTable(Tour\ParkTable::class),
		));
    }
	/**
     *  Display Monument and Sites  Action
     */
	public function sitesAction()
    {	 
		$this->init();
        return new ViewModel(array(
			'title'=> 'Monuments & Sites',
			'dzo_obj'=> $this->getDefinedTable(Administration\DistrictTable::class),
			'monu'=> $this->getDefinedTable(Tour\MonumentTable::class)->getAll(),	
		));
    }
	public function addmonuAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'dzongkhag_id' 		  => $form['dzongkhag_id'],
				'name' 	  			  => $form['monuments'],
				'description' 	 	  => $form['description'],
				'fee' 	 	  => $form['fee'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\MonumentTable::class)->save($data);
			if($result > 0)
			{ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to Add");
			}			
			return $this->redirect()->toRoute('iti', array('action'=>'sites'));
		}
		$ViewModel = new ViewModel(array(	
			'dzo' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
     *  Edit Park Action
     */
	public function editmonuAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id' 				  => $form['edit_id'],
				'dzongkhag_id' => $form['dzongkhag_id'],
				'name'  	 		  => $form['monuments'],
				'description'  	      => $form['description'],
				'fee' 	 	  => $form['fee'],
				'author'        	  => $this->_author,
				'created'       	  => $this->_created,
				'modified'     		  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\MonumentTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Edited Activity type");
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to Edit Activity type");
				}			
			return $this->redirect()->toRoute('iti', array('action' => 'sites'));
		}
		
		$ViewModel = new ViewModel(array(	
				'dzo' 	  => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),	
				'camp'    		  => $this->getDefinedTable(Tour\MonumentTable::class)->get($this->_id),			
				'monu'=> $this->getDefinedTable(Tour\MonumentTable::class)->getAll(),	
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function campAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'=> 'Camp Detail',
			'dzo_obj'=> $this->getDefinedTable(Administration\DistrictTable::class),
			'camp'=> $this->getDefinedTable(Tour\CampsiteTable::class)->getAll(),	
		));
    }
	/**
     *  Display Park  Action
     */
	public function parkAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'=> 'Park Detail',
			'dzo_obj'=> $this->getDefinedTable(Administration\DistrictTable::class),
			'park'=> $this->getDefinedTable(Tour\ParkTable::class)->getAll(),	
		));
    }

	public function addactivitytypeAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
				'name'       => $form['activity_type_name'],
				'description'=> $form['desc'],
		        'author'     => $this->_author,
		        'created'    => $this->_created,
		        'modified'   => $this->_modified
			);
			$result = $this->getDefinedTable(Tour\ActivitytypeTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			 return $this->redirect()->toRoute('iti', array('action'=>'activitytype'));
		}
		
		$ViewModel = new ViewModel(array(
			
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
	
    }
	/**
     *  Tour master Edit activity type Action
     */
	public function editactivitytypeAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
					'id' 				 => $form['edit_id'],
					'name'     			 => $form['activity_type_name'],
					'description'        => $form['desc'],
					'author'      		 => $this->_author,
					'modified'     		 => $this->_modified
			);
			$result = $this->getDefinedTable(Tour\ActivitytypeTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Edited Activity type");
				}
				else{
					 $this->flashMessenger()->addMessage("error^ Failed to Edit Activity type");
				}			
			  return $this->redirect()->toRoute('iti', array('action' =>'activitytype'));
		}
		$ViewModel = new ViewModel(array(
				'activity_type'	  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->get($this->_id),	
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
     *  Tour master Add Activity Action
     */
	public function addactivityAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'name' 	  			  => $form['activities_name'],
				'fees' 	 	  		=> $form['fees'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\ActivitiesTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('iti', array('action'=>'activities'));
		}
		$ViewModel = new ViewModel(array(	
			'activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}

	/**
     *  Tour master Edit Activity Action
     */
	public function editactivityAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
				'id' 				  => $form['edit_id'],
				'name'  	 		  => $form['activities_name'],
				'fees'  	      		=> $form['fees'],
				'author'        	  => $this->_author,
				'created'       	  => $this->_created,
				'modified'     		  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\ActivitiesTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Edited Activity type");
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to Edit Activity type");
				}			
			return $this->redirect()->toRoute('iti', array('action' => 'activities'));
		} 
		
		$ViewModel = new ViewModel(array(	
				'activity_type' 	  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),	
				'activity'    		  => $this->getDefinedTable(Tour\ActivitiesTable::class)->get($this->_id),			
				
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function addcampAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'dzongkhag_id' 		  => $form['dzongkhag_id'],
				'name' 	  			  => $form['name'],
				'description' 	 	  => $form['description'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\CampsiteTable::class)->save($data);
			if($result > 0)
			{ 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
			}
			else{
				$this->flashMessenger()->addMessage("error^ Failed to Add");
			}			
			return $this->redirect()->toRoute('iti', array('action'=>'camp'));
		}
		$ViewModel = new ViewModel(array(	
			'dzo' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	
	/**
     *  Edit Park Action
     */
	public function editcampAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id' 				  => $form['edit_id'],
				'dzongkhag_id' => $form['dzongkhag_id'],
				'name'  	 		  => $form['name'],
				'description'  	      => $form['description'],
				'author'        	  => $this->_author,
				'created'       	  => $this->_created,
				'modified'     		  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\CampsiteTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Edited Activity type");
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to Edit Activity type");
				}			
			return $this->redirect()->toRoute('iti', array('action' => 'camp'));
		}
		
		$ViewModel = new ViewModel(array(	
				'dzo' 	  => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),	
				'camp'    		  => $this->getDefinedTable(Tour\CampsiteTable::class)->get($this->_id),			
				
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
     *  Add Park Action
     */
	public function addparkAction()
	{
		$this->init(); 
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'dzongkhag_id' 		  => $form['dzongkhag_id'],
				'name' 	  			  => $form['name'],
				'fee' 	  			  => $form['fee'],
				'description' 	 	  => $form['description'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\ParkTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('iti', array('action'=>'park'));
		}
		$ViewModel = new ViewModel(array(	
			'dzo' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
     *  Edit Park Action
     */
	public function editparkAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();	
			$data = array(
				'id' 				  => $form['edit_id'],
				'dzongkhag_id' 		  => $form['dzongkhag_id'],
				'name'  	 		  => $form['name'],
				'fee'  	 		      => $form['fee'],
				'description'  	      => $form['description'],
				'author'        	  => $this->_author,
				'created'       	  => $this->_created,
				'modified'     		  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\ParkTable::class)->save($data);
			if($result > 0){ 
					 $this->flashMessenger()->addMessage("success^ Successfully Edited Activity type");
				}
				else{
					$this->flashMessenger()->addMessage("error^ Failed to Edit Activity type");
				}			
			return $this->redirect()->toRoute('iti', array('action' => 'park'));
		}
		
		$ViewModel = new ViewModel(array(	
				'dzo'=> $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),	
				'park'=> $this->getDefinedTable(Tour\ParkTable::class)->get($this->_id),			
				
		));
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	public function packageAction()
    {	
		$this->init();
		
        return new ViewModel(array(
			'title'     		=> 'Program Details',
			'package'     		=> $this->getDefinedTable(Tour\PackageTable::class)->getAll(),
			'packageObj' 	=> $this->getDefinedTable(Tour\PackageNameTable::class),
			'activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
		));
    }
	
	/**
     *  Add Package details Action
	 *	where we will add the itinerary to program
     */
	
	public function addpackageAction()
     {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
				$data = array(
					'package'	 				=>$form['package'],
					//'remark' 	 	  => $form['remark'],
					'status'				=> 2,
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified,
				);
				//echo '<pre>'; print_r($paxs_data); exit;
				$result = $this->getDefinedTable(Tour\PackageTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('iti', array('action'=>'create','id'=>$result));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to edit details");
					return $this->redirect()->toRoute('iti', array('action'=>'package'));
				endif;
		
		}
		$ViewModel = new ViewModel(array(
		'title'     		=> 'Select Package',
		'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
		'package'		=> $this->getDefinedTable(Tour\PackageNameTable::class)->getpackage(),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *  Edit Package details Action
	 *	where we will add the itinerary to program
     */
	public function editpackageAction()
     {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
				$data = array(
					'id'					=>$form['id'],
					'name'	 				=>$form['package'],
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified,
				);
				//echo '<pre>'; print_r($paxs_data); exit;
				$result = $this->getDefinedTable(Tour\PackageTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('iti', array('action'=>'create','id'=>$result));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to edit details");
					return $this->redirect()->toRoute('iti', array('action'=>'package'));
				endif;
		
		}
		 $ViewModel = new ViewModel(array(
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'package_data' => $this->getDefinedTable(Tour\PackageTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *  Create Itinerary for package  Action
     */
	public function createAction()
    {	
		$this->init();
		
		
        return new ViewModel(array(
			'title'     		=> 'Itinerary Details',
			'package'     		=> $this->getDefinedTable(Tour\PackageTable::class)->get($this->_id),
			'Activity_type_obj' => $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'Activity_obj' 		=> $this->getDefinedTable(Tour\ActivitiesTable::class),
			'dzongkhagObj' 			=> $this->getDefinedTable(Administration\DistrictTable::class),
			'campobj' 			=> $this->getDefinedTable(Tour\CampsiteTable::class),
			'parkobj' 			=> $this->getDefinedTable(Tour\ParkTable::class),
			'monuobj' 			=> $this->getDefinedTable(Tour\MonumentTable::class),
			'itinerary' 		=> $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$this->_id)),
			'sub_obj' => $this->getDefinedTable(Tour\SubActivityTable::class),
			'itineraryDObj' 		=> $this->getDefinedTable(Tour\ItineraryDtlsTable::class),
			'packageObj' 	=> $this->getDefinedTable(Tour\PackageNameTable::class),
		));
    }
	/**
     *  Add itinerary details Action
     */
	public function additineraryAction()
     {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
				$activity = (sizeof($form['activity'])<1)?array('0'):$form['activity'];
			    $activity = implode(',',$activity);
				$place = (sizeof($form['place'])<1)?array('0'):$form['place'];
				$place = implode(',',$place);
				
				$data = array(
					'app_package_id'	    =>$form['package_id'],	
					'tm_activities_id'	 	=>$form['activity_ordered'],
					'act_name'	 			=>$form['activity_name'],
					'dzongkhag'	 			=>$place,
					'remarks'	 			=>$form['remarks'],
					//'tm_park_id'	 		=>$form['park'],
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified, 
					
				);
				$get_days=$this->getDefinedTable(Tour\PackageTable::class)->getColumn($form['package_id'], 'no_of_days' );
				$paxs_data =array(
					'id' 		 =>$form['package_id'],
					'no_of_days' =>$get_days + 1,
				);
				//echo '<pre>'; print_r($paxs_data); exit;
				$result = $this->getDefinedTable(Tour\ItineraryTable::class)->save($data);
				$result1 = $this->getDefinedTable(Tour\PackageTable::class)->save($paxs_data);
				if($result > 0): 
					if($form['sub_id']==1){
						$subactivity=$form['subactivity'];
						$subactivitym=$form['subactivitym'];

						for($i=0;$i<sizeof($subactivity);$i++){
							$sub_data =array(
							'itinerary'				=> $result,
							'sub_act'	 			=>$subactivity[$i],
							'sub_act_manual'	 	=>$subactivitym[$i],
							'author' 			    =>$this->_author,
							'created'			    =>$this->_created,
							'modified'	    	    =>$this->_modified, 
						);
							$result2 = $this->getDefinedTable(Tour\ItineraryDtlsTable::class)->save($sub_data);
						}
					}
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('iti', array('action'=>'create', 'id'=>$form['package_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add details");
					return $this->redirect()->toRoute('iti', array('action'=>'create', 'id'=>$form['package_id']));
				endif;
		
		}
		return new ViewModel( array(
			'package_id'	 =>$this->_id,
			'Activity_type'  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activities'     => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'dzo' 			 => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'csite' 		 => $this->getDefinedTable(Tour\CampsiteTable::class)->getAll(),
			'park' 			 => $this->getDefinedTable(Tour\ParkTable::class)->getAll(),
			'sub' => $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
			'dzongkhag' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'itineraryDObj' 		=> $this->getDefinedTable(Tour\ItineraryDtlsTable::class),
			
		));
	}
	/**
     *  Edit itinerary details Action
     */
	public function edititineraryAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
			$activity = (sizeof($form['activity'])<1)?array('0'):$form['activity'];
			    $activity = implode(',',$activity);
				$place = (sizeof($form['place'])<1)?array('0'):$form['place'];
				$place = implode(',',$place);
				
				$data = array(
					'id'=>$form['id'],
					'app_package_id'	    =>$form['package_id'],	
					'tm_activities_id'	 	=>$form['activity_ordered'],
					'act_name'	 			=>$form['activity_name'],
					'dzongkhag'	 			=>$place,
					'remarks'	 			=>$form['remarks'],
					//'tm_park_id'	 		=>$form['park'],
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified, 
					
				);
			//echo'<pre>';print_r($data);exit;
			//$getPackageId=$this->getDefinedTable(Tour\ItineraryTable::class)->getColumn($form['package_id'], 'app_package_id' );
			//echo'<pre>';print_r($getPackageId);exit;
			$result = $this->getDefinedTable(Tour\ItineraryTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully edited");
				
				return $this->redirect()->toRoute('iti', array('action'=>'create', 'id'=>$form['package_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('iti', array('action'=>'create', 'id'=>$form['package_id']));
		
			endif;
		
		}
		 return new ViewModel( array(
		    'package_id'	 =>$this->_id,
			'package_id'	 => $this->getDefinedTable(Tour\ItineraryTable::class)->getColumn($this->_id,'app_package_id'),
			'itinerary'	 	 => $this->getDefinedTable(Tour\ItineraryTable::class)->get($this->_id),
			'Activity_type'  => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Activities'     => $this->getDefinedTable(Tour\ActivitiesTable::class)->getAll(),
			'dzong' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'csite' 		 => $this->getDefinedTable(Tour\CampsiteTable::class)->getAll(),
			'park' 			 => $this->getDefinedTable(Tour\ParkTable::class)->getAll(),
			'sub' => $this->getDefinedTable(Tour\SubActivityTable::class)->getAll(),
  			'itineraryDObj' 		=> $this->getDefinedTable(Tour\ItineraryDtlsTable::class),
		));
	}

	/**
	 *  Commit Package/Itinerary
	 */
	public function commitAction()
	{
		$this->init();
		//print_r($this->_id);exit;
			$data = array(
				'id'	   		=> $this->_id,
				'status' 	     => 4,
				'modified'	     => $this->_modified,
			); 
		// echo'<pre>';print_r($data); exit;
			$data = $this->_safedataObj->rteSafe($data);	 
			$result = $this->getDefinedTable(Tour\PackageTable::class)->save($data);
			if($result):
				$this->flashMessenger()->addMessage("success^ Commited Successfully");
			endif;
			return $this->redirect()->toRoute("iti", array('action'=>'create','id'=>$this->_id));
	}
	/*
	 * Function to load activities
	*
	**/
	public function getactivityAction()
	{
		$this->init();
		$viewModel =  new ViewModel(array(
			'activity'   => $this->getDefinedTable(Tour\ActivitiesTable::class)->get(array('tm_activity_type_id' => $this->_id)),
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	}
/* /*
 * Function to load Campsite:updated***********************************************************************************
 *
*/
	/* public function getcsiteAction()
	{
		$this->init();
		$viewModel =  new ViewModel(array(
			'csite'   => $this->getDefinedTable(Tour\CampsiteTable::class)->get(array('dzongkhag_id' => $this->_id)),
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} */
	/*
 * Function to load Campsite:updated***********************************************************************************
 *
*/
	/* public function getparkAction()
	{
		$this->init();
		$viewModel =  new ViewModel(array(
			'park'   => $this->getDefinedTable(Tour\ParkTable::class)->get(array('dzongkhag_id' => $this->_id)),
		));
		 
		$viewModel->setTerminal(true);		 
		return  $viewModel;
	} */
/************************************************************************************************************************* */
	/**
     *  Create custom package by users Action
     */
	public function subcustompackageAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$getItineraryData = $this->getDefinedTable(Tour\ItineraryTable::class)->get(array('app_package_id'=>$form['package']));
			$getSubgroupId = $this->getDefinedTable(Tour\SubgroupTable::class)->get(array('app_group_id' =>$form['group_id']));
			foreach($getSubgroupId as $getSubgroupIds);
			$getNoOfNights=$this->getDefinedTable(Tour\SubgroupTable::class)->getColumn($getSubgroupIds['id'],'no_of_nights');
			$noOfTourDays=$getNoOfNights +1;
			$checkProgram = $this->getDefinedTable(Tour\SubprogramTable::class)->get(array('app_group_id'=>$form['group_id']));
			if(sizeof($checkProgram) >0):
				$this->flashMessenger()->addMessage("error^ Package already added");
				return $this->redirect()->toRoute('tour', array('action'=>'program','id'=>$form['group_id']));
			else:
				$activityType =$form['ActivityId'];
				$activity     =$form['SubActivityId'];
				$dzongkhag    =$form['dzongkhagId'];
				$camsite      =$form['camsiteId'];
				$park         =$form['parkId'];
				for($i=0; $i < sizeof($activityType); $i++):
					$data = array(
						'app_group_id'			=>$form['group_id'],
						'package'				=>$form['package'],
						'tm_activity_type_id'	=>$this->getDefinedTable(Tour\ActivitytypeTable::class)->getColumn($activityType[$i],'name'),
						'tm_activities_id'	 	=>$this->getDefinedTable(Tour\ActivitiesTable::class)->getColumn($activity[$i],'name'),
						'dzongkhag'	 			=>$this->getDefinedTable(Tour\DzongkhagTable::class)->getColumn($dzongkhag[$i],'name'),
						'tm_camp_id' 			=>$this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($camsite[$i],'name'),
						'tm_park_id' 			=>$this->getDefinedTable(Tour\ParkTable::class)->getColumn($park[$i],'name'),
						'author' 			    =>$this->_author,
						'created'			    =>$this->_created,
						'modified'	    	    =>$this->_modified,
					);
					$result = $this->getDefinedTable(Tour\SubprogramTable::class)->save($data);
				endfor;
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['group_id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to add details");
					return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['group_id']));
				endif;
			endif;
		}
		 $flightData = $this->getDefinedTable(Tour\SubgroupflightTable::class)->get(array('app_group_id'=>$this->_id));
		 foreach($flightData as $flightDatas); 
		 $entryDate=$flightDatas['from_date'];
		 $exitDate=$flightDatas['to_date'];
		 $ViewModel = new ViewModel(array(
			'group_id'		=>$this->_id,
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'Dzo' 			=> $this->getDefinedTable(Tour\DzongkhagTable::class)->getAll(),
			'entrydate'		=> $entryDate,
			'exitdate'		=> $exitDate,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *   Remove sub Program details Action
     */
	public function delsubprogramAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$getProgram = $this->getDefinedTable(Tour\SubprogramTable::class)->get(array('app_group_id'=>$form['id']));
			if($form['del'] ==0):
				foreach($getProgram as $getPrograms):
					$delData =array(
						'id' =>$getPrograms['id'],
					);
					$result = $this->getDefinedTable(Tour\SubprogramTable::class)->remove($delData);
				endforeach;
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully removed");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to remove details");
					return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['id']));
				endif;
			else:
				foreach($getProgram as $getPrograms):
					$data =array(
						'id' =>$getPrograms['id'],
						'del_status' =>1
					);
					$result = $this->getDefinedTable(Tour\SubprogramTable::class)->save($data);
				endforeach;
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Program is saved");
					return $this->redirect()->toRoute('tour', array('action'=>'overview', 'id'=>$form['id']));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to perform the task");
					return $this->redirect()->toRoute('tour', array('action'=>'overview','id'=>$form['id']));
				endif;
			endif;
		}
        $ViewModel = new ViewModel(array(
			'id' => $this->_id,
		
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
	 * getsites
	 * **/
	public function getsitesAction()
	{
		$form = $this->getRequest()->getPost();
		$site=$form['siteid'];
		$dzoid=$form['dzoid'];
		if($site==1){
			$sitelist= $this->getDefinedTable(Tour\MonumentTable::class)->get(array('dzongkhag_id'=>$dzoid));
		}
		elseif($site==2){
			$sitelist= $this->getDefinedTable(Tour\ParkTable::class)->get(array('dzongkhag_id'=>$dzoid));
		}
		elseif($site==3){
			$sitelist= $this->getDefinedTable(Tour\CampsiteTable::class)->get(array('dzongkhag_id'=>$dzoid));
		}
		
		$siteop = "<option value='-1'>None</option>";
		foreach($sitelist as $sitelist):
			$siteop.="<option value='".$sitelist['id']."'>".$sitelist['name']."</option>";
		endforeach;
		echo json_encode(array(
				'siteop' => $siteop,
		));
		exit;
	}
	/**
	 * getsites
	 * **/
	public function getsubactivityAction()
	{
		$form = $this->getRequest()->getPost();
		$actid=$form['act_id'];
		$sublist= $this->getDefinedTable(Tour\SubActivityTable::class)->get(array('activity_id'=>$actid));
		
		$subactivity = "<option value='-1'>None</option>";
		foreach($sublist as $sublist):
			if($sublist['site_op']==1){
				$name= $this->getDefinedTable(Tour\MonumentTable::class)->getColumn($sublist['sites'],'name');
			}
			else if($sublist['site_op']==2){
				$name= $this->getDefinedTable(Tour\ParkTable::class)->getColumn($sublist['sites'],'name');
			}
			else if($sublist['site_op']==3){
				$name= $this->getDefinedTable(Tour\CampsiteTable::class)->getColumn($sublist['sites'],'name');
			}
			else{
				$name=$sublist['sub_activity_name'];
			}
			$subactivity.="<option value='".$sublist['id']."'>".$name."</option>";
		endforeach;
		echo json_encode(array(
				'subactivity' => $subactivity,
		));
		exit;
	}
	public function packagenAction()
    {	
		$this->init();
		
        return new ViewModel(array(
			'title'     		=> 'PackageDetails',
			'package'     		=> $this->getDefinedTable(Tour\PackageNameTable::class)->getAll(),
			'Activity_type_obj' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class),
			'activity_type' 	=> $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
		));
    }
		/**
     *  Add Package details Action
	 *	where we will add the itinerary to program
     */
	
	 public function addpackagenAction()
     {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
				$data = array(
					'name'	 				=>$form['package'],
					'description'	 				=>$form['description'],
					//'status'				=> 2,
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified,
				);
				//echo '<pre>'; print_r($paxs_data); exit;
				$result = $this->getDefinedTable(Tour\PackageNameTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('iti', array('action'=>'packagen'));
				else:
					$this->flashMessenger()->addMessage("error^ Failed to edit details");
					return $this->redirect()->toRoute('iti', array('action'=>'packagen'));
				endif;
		
		}
		$ViewModel = new ViewModel(array(
		'title'     		=> 'New Package',
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
     *  Edit Package details Action
	 *	where we will add the itinerary to program
     */
	public function editpackagenAction()
     {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				//echo '<pre>'; print_r($form); exit;
				$data = array(
					'id'					=>$form['id'],
					'name'	 				=>$form['package'],
					'description'	 				=>$form['description'],
					'author' 			    =>$this->_author,
					'created'			    =>$this->_created,
					'modified'	    	    =>$this->_modified,
				);
				//echo '<pre>'; print_r($paxs_data); exit;
				$result = $this->getDefinedTable(Tour\PackageNameTable::class)->save($data);
				if($result > 0): 
					$this->flashMessenger()->addMessage("success^ Successfully Added");
					return $this->redirect()->toRoute('iti', array('action'=>'packagen'));
					
				else:
					$this->flashMessenger()->addMessage("error^ Failed to edit details");
					return $this->redirect()->toRoute('iti', array('action'=>'packagen'));
				endif;
		
		}
		 $ViewModel = new ViewModel(array(
			'Activity_type' => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			'package_data' => $this->getDefinedTable(Tour\PackageNameTable::class)->get($this->_id),
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
}
