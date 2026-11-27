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
use Accounts\Model As Accounts;
use Acl\Model As Acl;
use Administration\Model As Administration;
class HotelController extends AbstractActionController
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
	protected $_lowest_role; // lowest role of system\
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
 *  Display Hotel details Action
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
     *  Hotel Reservation  Action
     */
	//public function hotelresAction()
  //  {	
	//	$this->init();
		
		//$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->getAll();
		//return new ViewModel(array(
		//	'title' 		=> 'Hotel Reservation',
		//	'onGoingHotel'  => $onGoingGroup,
		//	'hotel_obj'     => $this->getDefinedTable(Tour\ProgramTable::class),
		//	'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
		//	'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
		//	'group_obj'	    => $this->getDefinedTable(Tour\GroupTable::class),
	//	));
   // }
   	public function hotelresAction()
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
		$onGoingHotel = $this->getDefinedTable(Tour\GroupTable::class)->getDateWise($year, $month);
		$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->get(array('tm_transaction_id'=>[1,2]));
		return new ViewModel(array(
			'title' 		=> 'Hotel Reservation',
			'onGoingHotel'  => $onGoingGroup,
			'onGoingHotel'=>$onGoingHotel,
			'data' => $data,
			'hotel_obj'     => $this->getDefinedTable(Tour\ProgramTable::class),
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
			'group_obj'	    => $this->getDefinedTable(Tour\GroupTable::class),
		));
    }
	/**
 *  Hotel Reservation Miscellaneous Action
 */
	public function mischotelresAction()
    {	
		$this->init();
		
		$onGoingGroup=$this->getDefinedTable(Tour\GroupTable::class)->get(array('hotel_status'=>1,'tm_transaction_id'=>3));
		//echo '<pre>'; print_r($result); exit;  
        return new ViewModel(array(
			'title' 		=> 'Hotel Reservation',
			'onGoingHotel'  => $onGoingGroup,
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'users_obj'	    => $this->getDefinedTable(Administration\UsersTable::class),
		));
    }
	/**
     *  Manage Ongoing Group Hotel Reservation  Action
     */
	public function manageongoingAction()
    {	
		$this->init();
		//echo 'hello'; exit
		$params = explode("-", $this->_id);
		if(sizeof($params) == 2 ){
			
			$flag = $this->getDefinedTable(Acl\NotifyTable::class)->getColumn($params['1'], 'flag');
			if($flag == "0") {
				$notify = array('id' => $params['1'], 'flag'=>'1');
               	$this->getDefinedTable(Acl\NotifyTable::class)->save($notify);
			}
		}
		$group_id = $params['0'];
		$getFlightId = $this->getDefinedTable(Tour\FlightTable::class)->get(array('app_group_id'=>$group_id));
		foreach($getFlightId as $getFlightIds);
	    /*$begin = new DateTime($getFlightIds['entry_date']);
		$end = new DateTime($getFlightIds['exit_date']);
		
		$interval = DateInterval::createFromDateString('1 day');
		$period = new DatePeriod($begin, $interval, $end);
		$d = array();
		foreach ($period as $dt):
			$date = $dt->format("m-d-Y");
			array_push($d,$date);
		endforeach;
		$actualDays = count($d);
		$getArrayCount = $this->getDefinedTable(GrouphotelTable::class)->get(array('app_group_id'=>$group_id));
		$count = count($getArrayCount);
		*/
		/* $hotel_resArr = $this->getDefinedTable(Tour\GrouphotelTable::class)->get(array('app_group_id'=>$group_id, 'booking_status'=>[0,1,3]));
		$total_night = 0;
		foreach($hotel_resArr as $hres){
			$total_night += $hres['no_of_nights'];
		} */
        return new ViewModel(array(
			'title' 			 => 'Hotel Reservation',
			'id'				 => $group_id,
			'entry_date'   		 => $getFlightIds['entry_date'],
			'exit_date'    		 => $getFlightIds['exit_date'], 
			'onGoingHotel' 		 => $this->getDefinedTable(Tour\GroupTable::class)->get(array('id'=>$group_id)),
			'trans_obj'	   		 => $this->getDefinedTable(Tour\TransactionTable::class),
			'hotel_detail'		 => $this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$group_id)),
			'hotel_obj'     	 => $this->getDefinedTable(Tour\HotelTable::class),
			'dzo_obj'			 => $this->getDefinedTable(Administration\DistrictTable::class),
			// 'sp_hotel_obj'		 => $this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'sp_hotel_obj'              => $this->getDefinedTable(Tour\HotelTable::class),
			// 'sp_hotel_obj'              => $this->getDefinedTable(Tour\HotelTable::class)->get(array('dzongkhag_id' => $dzoId)),
			'subgroupdata'       => $this->getDefinedTable(Tour\GroupTable::class)->get(array('parent'=>$this->_id)),
			'group_obj'          => $this->getDefinedTable(Tour\GroupTable::class),
			'grouphotel'		 => $this->getDefinedTable(Tour\GroupHotelTable::class)->get(array('group'=>$group_id)),
			'roomcat'		     => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'hotelcat_obj'	     => $this->getDefinedTable(Tour\HotelcatTable::class),
			'mealObj'	     	=> $this->getDefinedTable(Tour\MealPlanTable::class),
			'hotelStatusObj'     => $this->getDefinedTable(Acl\StatusTable::class),
			'hotel_indiv_detail' => $this->getDefinedTable(Tour\Individual_hotelTable::class)->get(array('app_group_id'=>$group_id)),
			'individualObj'	     => $this->getDefinedTable(Tour\IndividualTable::class),
			'user_id'	         => $this->_login_id,
			'notifyObj'	         => $this->getDefinedTable(Acl\NotifyTable::class),
			'notificationObj'    => $this->getDefinedTable(Acl\NotificationTable::class),
			'attachmentObj'	     => $this->getDefinedTable(Acl\AttachmentTable::class),
			'groupObj' 		     => $this->getDefinedTable(Tour\GroupTable::class),
			'rommcatObj' 		 => $this->getDefinedTable(Tour\RoomcatTable::class),
			'Activity_type' 	 => $this->getDefinedTable(Tour\ActivitytypeTable::class)->getAll(),
			
			
		));
    }
/**
 *  Add  ongoing group hotel Action
*/
	public function addongoinghotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'group'	      		=> $form['group_id'],
			  	'res_date'	      	=> $form['res_date'],
				'from_date'	      	=> $form['from_date'],
				'to_date'	      	=> $form['to_date'],
				'dzongkhag'	      	=> $form['dzongkhagId'],
				'hotel'	      		=> $form['hotelId'],
				'hotel_cat'	      	=> $form['hotel_cat'],
				'room_cat'	      	=> $form['room_cat'],
				'room_type'	      	=> (!empty($form['room_type']) && $form['room_type'] != 0) ? $form['room_type'] : 0,
				'no_of_night'	    => $form['no_of_night'],
				'no_of_room'	    => $form['room'],
				'no_pax'	      	=> $form['no_pax'],
				'meal_plan'	      	=> $form['meal_plan'],
				'room_rate'	      	=> $form['room_rate'],
				'season'	      	=> $form['season'],
				'contact'			=> $form['contact'],
				'published_rate'	=> $form['published_rate'],
				'status'	      	=> $form['booking'],
				'remarks'	      	=> $form['remarks'],
				'contact'			=> $form['contact'],
				'author' 	  	  	=> $this->_author,
			    'created'	  	  	=> $this->_created,
				'modified'	  	  	=> $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\GroupHotelTable::class)->save($data);
			if($result > 0): 
				$data1 = array(
					'id'	      		=> $form['group_id'],
					'hotel_status'	      	=> 2,
					'modified'	  	  	=> $this->_modified,
				   
				);
				$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($data1);
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			endif;
		}
		return new ViewModel(array(
			'title'		=> 'Add Hotel',
			'group_id'	=>$this->_id,
			//'date'	  	=>$date,
			'program'	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'dzo'		=>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotelStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'hotelObj' => $this->getDefinedTable(Tour\GroupHotelTable::class),
			'roomtype' => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'hotelcat' => $this->getDefinedTable(Tour\HotelcatTable::class)->getAll(),
			'mealplan' => $this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
			
		));
    }

	public function delhotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id' =>$form['group_id'],
			);
			//print_r($data); exit;
			$get_group=$this->getDefinedTable(Tour\GroupHotelTable::class)->getColumn($form['group_id'], 'group' );
			$id=$this->getDefinedTable(Tour\GroupHotelTable::class)->getColumn($form['group_id'], 'id' );
			//$get_indiv_id=$this->getDefinedTable(Tour\Individual_flightTable::class)->getColumn($form['group_id'], 'individual_id');
			$paxs_data =array(
				'id' =>$get_group,
			
			);
			$indiv_id = array( 
				'app_group_id' =>$get_group,
			);
		    //echo'<pre>';print_r($indiv_id); exit;
			$result = $this->getDefinedTable(Tour\GroupHotelTable::class)->delete($data);
			$result1 = $this->getDefinedTable(Tour\GroupTable::class)->save($paxs_data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Succes sfully Deleted");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing', 'id'=>$get_group));
			else: 
				$this->flashMessenger()->addMessage("error^ Failed to edit details");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$get_group));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'group_id'   => $this->_id,
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	/**
     *  Edit  ongoing group hotel Action
     */
	public function editongoinghotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			//echo '<pre>'; print_r($form); exit;
			$data = array(
				'id'				=> $this->_id,
				'group'	      		=> $form['group_id'],
			  	'res_date'	      	=> $form['res_date'],
				'from_date'	      	=> $form['from_date'],
				'to_date'	      	=> $form['to_date'],
				'dzongkhag'	      	=> $form['dzongkhagId'],
				'hotel'	      		=> $form['hotelId'],
				'hotel_cat'	      	=> $form['hotel_cat'],
				'room_cat'	      	=> $form['room_cat'],
				'room_type'	      	=> (!empty($form['room_type']) && $form['room_type'] != 0) ? $form['room_type'] : 0,
				'no_of_night'	    => $form['no_of_night'],
				'no_of_room'	    => $form['room'],
				'no_pax'	      	=> $form['no_pax'],
				'meal_plan'	      	=> $form['meal_plan'],
				'room_rate'	      	=> $form['room_rate'],
				'contact'			=> $form['contact'],
				'published_rate'	=> $form['published_rate'],
				'status'	      	=> $form['booking'],
				'remarks'	      	=> $form['remarks'],
				'contact'			=> $form['contact'],
			    'created'	  	  	=> $this->_created,
				'modified'	  	  	=> $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\GroupHotelTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			endif;
		}
		return new ViewModel(array(
			'hotel_data' => $this->getDefinedTable(Tour\GroupHotelTable ::class)->get($this->_id),
			'program'	=>$this->getDefinedTable(Tour\ProgramTable::class)->get(array('app_group_id'=>$this->_id)),
			'dzo'		=>$this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotelStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'hotelObj' => $this->getDefinedTable(Tour\GroupHotelTable::class),
			'roomtype' => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'hotelcat' => $this->getDefinedTable(Tour\HotelcatTable::class)->getAll(),
			'mealplan' => $this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
			'hotels' => $this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'mealplan' => $this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
			
		));
	  
    }
	/**
     *  Confirm hotel Action
     */
	public function confirmhotelAction()
    {	
		$this->init();
		
			$data = array(
				'id'				=> $this->_id,
				'hotel_status'	      		=> 4,
				'author' 	  	  	=> $this->_author,
				'modified'	  	  	=> $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0):
				foreach($this->getDefinedTable(Tour\GroupTable::class)->get($result) as $group);
				foreach($this->getDefinedTable(Tour\GroupHotelTable::class)->getDistinct('hotel',array('group'=>$result)) as $hotel):
					$subhead=$this->getDefinedTable(Tour\HotelTable::class)->getColumn($hotel['hotel'],'subhead');
					$amt_a=0;$amt_p=0;$no_night=0;$no_room=0;
						$room_rate=0;$count=0;
					foreach($this->getDefinedTable(Tour\GroupHotelTable::class)->get(array('group'=>$result,'hotel'=>$hotel)) as $hoteld){
						$amt_a+=$hoteld['no_of_room']*$hoteld['no_of_night']*$hoteld['room_rate'];
						$amt_p+=$hoteld['no_of_room']*$hoteld['no_of_night']*$hoteld['published_rate'];
						$no_night+=$hoteld['no_of_night'];
						$no_room+=$hoteld['no_of_room'];
						$room_rate+=$hoteld['published_rate'];
						$count++;
						
					}
					
					$data1 = array(
					'group_id' => $result,
					'costing_master'		 =>5,
					'unit' 			 =>$no_room,
					'amount'			 =>$room_rate/$count,
					'no_nights' 			=>$no_night,
					'currency'			 =>2,
					'subhead'			 =>$hotel, 
					'total'			 =>$amt_p,
					'grand_tot'			 =>$amt_p,
					'status' 		 =>2,
					'author' 			 =>$this->_author,
					'created'			 =>$this->_created,
					'modified'	    	 =>$this->_modified,
				   
				);
				$result1 = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data1);
				endforeach;
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$this->_id));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$this->_id));
			endif;
		
	}
	  
	/**
     *  Add individual hotel Action
     */
	public function addindividualhotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
					'id'	  		   => $form['id'],
					'app_group_id'	   => $form['group_id'],
					'room_cat'	       => $form['room_cat'],
					'room_preference'  => $form['room_preference'],
					'dietary_restric'  => $form['dietary_restric'],
					'health_condition' => $form['health_condition'],
					'treking_equip'    => $form['treking_equip'],
					'trek_remarks' 	   => $form['trek_remarks'],
					'author' 		   => $this->_author,
					'created'		   => $this->_created,
					'modified'	       => $this->_modified,
				);
			//echo'<pre>';print_r($data); exit;
			$result = $this->getDefinedTable(Tour\Individual_hotelTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel details");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			endif;
		}
		$ViewModel = new ViewModel(array(
			'id'	          => $this->_id,
			'hotel_name'	  => $this->getDefinedTable(Tour\ProgramTable::class)->get($this->_id),
			'flight'		  => $this->getDefinedTable(Tour\FlightTable::class)->get($this->_id),
			'indiv_hotel'     => $this->getDefinedTable(Tour\Individual_hotelTable::class)->get($this->_id),
			'flightStatusObj' => $this->getDefinedTable(Acl\StatusTable::class),
			'room_type' 	  => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }

	/*
	 * Function to load hotel
	*
	**/
	public function gethotelAction()
	{
		
		$form = $this->getRequest()->getPost();
		$dzoId = $form['dzoId'];
		$hotecat=$form['hotcatId'];
	    $hotel   = $this->getDefinedTable(Tour\HotelTable::class)->get(array('dzongkhag_id' => $dzoId,'hotel_category'=>$hotecat));
		
		
		$hotel_name = "<option value=''></option>";
		foreach($hotel as $hotels):
			//. dot is important 
			$hotel_name.="<option value='".$hotels['id']."'>".$hotels['hotel_name']."</option>";
		endforeach;
		
		echo json_encode(array(
				'hotel' => $hotel_name,
		));
		exit;
	}
	/*
	 * Function to load room type
	*
	**/
	public function getroomtypeAction()
	{
		
		$form = $this->getRequest()->getPost();
		$hotelId=$form['hotelId'];
	    $hoteld   = $this->getDefinedTable(Tour\HotelDetailsTable::class)->get(array('hotel' => $hotelId));
		
		$room_type = "<option value=''></option>";
		foreach($hoteld as $hotelds):
			$roomt= $this->getDefinedTable(Tour\RoomcatTable::class)->getColumn($hotelds['room_type'],'room_type');
			//. dot is important 
			$room_type.="<option value='".$hotelds['room_type']."'>".$roomt."</option>";
		endforeach;
		foreach($this->getDefinedTable(Tour\HotelTable::class)->get($hotelId) as $hotels){
			$contact=$hotels['phone'];
		}
		echo json_encode(array(
				'roomtype' => $room_type,
				'contact' => $contact,
		));
		exit;
	}
	/*
	 * Function to load room rate
	*
	**/
	public function getroomrateAction()
	{
		
		$form = $this->getRequest()->getPost();
		$hotelId=$form['hotelId'];
		$roomtype=$form['roomtype'];
		$roomcat=$form['roomcat'];
		$season=$form['season'];
	    $hoteld   = $this->getDefinedTable(Tour\HotelDetailsTable::class)->get(array('hotel' => $hotelId,'room_type'=>$roomtype));
	
		foreach($hoteld as $hotelds):
			if($roomcat==1 && $season==1){
				$rate=$hotelds['peak_agency_rate_single'];
			}
			else if($roomcat==2 && $season==1){
				$rate=$hotelds['peak_agency_rate_double'];
			}
			else if($roomcat==2 && $season==2){
				$rate=$hotelds['off_agency_rate_double'];
			}
			else{
				$rate=$hotelds['off_agency_rate_single'];
			}
			$published_rate=$hotelds['published_rate'];
		endforeach;
		
		echo json_encode(array(
				'roomrate' => $rate,
				'published_rate'=>$published_rate,
		));
		exit;
	}
	/*
	 * Function to  
	*
	**/
	public function getstandAction()
	{
		$this->init(); 
		$form = $this->getRequest()->getPost();
		$hotel_id = $form['hotelID'];
		$categoryID = $this->getDefinedTable(Tour\HotelTable::class)->getColumn($hotel_id, 'tm_logging_category_id');
		$stand = $this->getDefinedTable(Tour\HotelcatTable::class)->get($categoryID);
		
		$result = "<option value=''></option>";
		foreach($stand as $std){
			$result .= "<option value='". $std['id'] ."'>". $std['category']."</option>";
		}
		
		echo json_encode([
			'standcat' => $result
		]);
		exit;
		// $viewModel =  new ViewModel(array(
			// 'stand' => $this->getDefinedTable(Tour\HotelcatTable::class)->get($categoryID),
		// ));
		
		//$viewModel->setTerminal(true);		 
		//return  $viewModel;
	}
	/*
	 * Function to validate reservation nights
	**/
	public function validhotelresAction()
	{
		$form = $this->getRequest()->getPost();
		
		$NoOfNights = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'], 'no_of_night');
		$sumHotelRes = $this->getDefinedTable(Tour\GrouphotelTable::class)->getSum(['app_group_id'=>$form['group_id'],'booking_status'=>[0,1,3]], 'no_of_night');
		
		if($sumHotelRes >= 1){
			$total_night = $sumHotelRes + $form['no_of_night'];
		}else{
			$total_night = $form['no_of_night'];
		}
		$result = ($total_night <= $NoOfNights)?'1':'0';
		
		echo json_encode(array(
					'val' => $result,
		));
		exit;
	}
	
	
	/**
     *  delete record Action
     */
	public function removehoteldtlAction()
	{
		$this->init();
		$arr = explode('-',$this->_id);
		$result = $this->getDefinedTable(Tour\GrouphotelTable::class)->remove($arr[0]);
		if($result){
			$this->flashMessenger()->addMessage("success^ Action successful");
			return $this->redirect()->toRoute('hotel',['action' => 'manageongoing', 'id' => $arr[1]]);
		}else{
			$this->flashMessenger()->addMessage("error^ Action denied");
			return $this->redirect()->toRoute('hotel',['action' => 'manageongoing', 'id' => $arr[1]]);
		}
		
	}
/**
 *  cancel hotel Action
 */
	public function hotelcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'app_group_id');
			
			$groupName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$getHotelId= $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'sp_hotel_id');
			$getHotelName= $this->getDefinedTable(Tour\HotelTable::class)->getColumn($getHotelId,'hotel_name');
			$getDzongkhagId= $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'dzongkhag_id');
			$getDzongkhagName= $this->getDefinedTable(Administration\DistrictTable::class)->getColumn($getDzongkhagId,'district');
			$result = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id]);
			$result1 = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id,'cancel_hotel'=>1,]);
			//if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID, 'hotel_status'=>1]);
		
				$notification = [
					'route'			=> 'hotel',
					'action'		=> 'manageongoing',
					'key'			=> $app_groupID,
					'description'	=> 'Hotel has been cancel for'.' '.$groupName.' '.'and please change according to instruction in message',
					'message'	    => '[<span class="text-info">for</span>'.' '.'<span class="text-danger">'.$getDzongkhagName.'</span>'.' '.'<span class="text-info">Dzongkhag and for</span> '.' <span class="text-danger">'.$getHotelName.'</span>'.' '.'<span class="text-info"> hotel </span>]'. ' '.'make changes as follow ['.' '.'<span class="text-danger">'.$form['notify'].'</span>'.']',
					'created'		=> $this->_created,
				];
				//echo'<pre>';print_r($notification);exit;
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				//notifiy
				$hotel_reservation = $this->getDefinedTable(Administration\UsersTable::class)->get(['role'=>24]);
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
     *  Notify the File Manager  by hotel Action
     */
	public function hotelnotifyfileAction()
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
				'hotel_status'=>2,
				'hotel_done'=>1,
			);
			
			$getTGno = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($form['group_id'],'tg_no');
			//notification
			$notification = [
				'route'			=> 'application',
				'action'		=> 'allnotifications',
				'key'			=> $form['group_id'],
				'description'	=> 'Hotel Reservation Done for Tour Group No <span class="text-info">'.$getTGno.'</span>',
				'message'	    =>$form['notify'],
				'created'		=> $this->_created,
			];
			
			$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
			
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
				}else{
					$this->flashMessenger()->addMessage("error^ File uploading failed. File format not accepted.");
				}
			}//attac ends here
			
			$result=$this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Notified");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to notify");
				return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing','id'=>$form['group_id']));
			endif;
			
		}
		$ViewModel = new ViewModel(array(
			'group_id' 	 =>$this->_id,	
			
		));
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
    }
	
	
	/*
	 *  Notify from File manager
	*
	**/
	/* modified by pema selden*/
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
				'route'		=> 'application',
				'action'	=> 'allnotifications',
				'key'		=> $id,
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
						return $this->redirect()->toRoute('hotel', array('action'=>'manageongoing', 'id'=>$id));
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
/**
 *  cancel Subgroup hotel Action
*/
	public function subhotelcancelAction()
	{
		$this->init();
		if($this->getRequest()->isPost()){
			$form = $this->getRequest()->getPost();
			$app_groupID = $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'app_group_id');
			
			$groupName = $this->getDefinedTable(Tour\GroupTable::class)->getColumn($app_groupID,'group_name');
			
			$getHotelId= $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'sp_hotel_id');
			$getHotelName= $this->getDefinedTable(Tour\HotelTable::class)->getColumn($getHotelId,'hotel_name');
			$getDzongkhagId= $this->getDefinedTable(Tour\ProgramTable::class)->getColumn($this->_id,'dzongkhag_id');
			$getDzongkhagName= $this->getDefinedTable(Tour\DzongkhagTable::class)->getColumn($getDzongkhagId,'name');
			$result = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id]);
			$result1 = $this->getDefinedTable(Tour\ProgramTable::class)->save(['id'=>$this->_id,'cancel_hotel'=>1,]);
			//if($result){
				$this->getDefinedTable(Tour\GroupTable::class)->save(['id'=>$app_groupID, 'hotel_status'=>1]);
		
				$notification = [
					'route'			=> 'hotel',
					'action'		=> 'manageongoing',
					'key'			=> $app_groupID,
					'description'	=> 'Hotel has been cancel for'.' '.$groupName.' '.'and please change according to instruction in message',
					'message'	    => '[<span class="text-info">for</span>'.' '.'<span class="text-danger">'.$getDzongkhagName.'</span>'.' '.'<span class="text-info">Dzongkhag and for</span> '.' <span class="text-danger">'.$getHotelName.'</span>'.' '.'<span class="text-info"> hotel </span>]'. ' '.'make changes as follow ['.' '.'<span class="text-danger">'.$form['notify'].'</span>'.']',
					'created'		=> $this->_created,
				];
				//echo'<pre>';print_r($notification);exit;
				$notification_result = $this->getDefinedTable(Acl\NotificationTable::class)->save($notification);
				//notifiy
				$hotel_reservation = $this->getDefinedTable(Setup\UsersTable::class)->get(['role'=>24]);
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
			
				 return $this->redirect()->toRoute('tour',['action' => 'suboverview', 'id' => $app_groupID]);
		}
		$viewModel = new ViewModel([
			'id'	=> $this->_id,
		]);
		$viewModel->setTerminal(true);
		return $viewModel;
	}
		/**
     *  Display Flight Names  Action
     */
	public function hotelcatAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'=> 'Hotel Category ',
			'hotelcat' => $this->getDefinedTable(Tour\HotelcatTable::class)->getAll(),
		));
    }
	/**
     *  ADD Hotel Category  Action
    */
	public function addhotelcatAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			  	'category'	      => $form['category'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\HotelcatTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotelcat'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add hotel category");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotelcat'));
			endif;
		}
		
       $ViewModel = new ViewModel();
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 
	/**
     *  Edit Hotel Category  Action
    */
	public function edithotelcatAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		  =>$form['id'],
			  	'category'	  =>$form['category'],
				'author' 	  	  => $this->_author,
			    'created'	  	  => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\HotelcatTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotelcat'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit hotel category");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotelcat'));
			endif;
		}
        $ViewModel = new ViewModel(array(
			'hotel_cat' => $this->getDefinedTable(Tour\HotelcatTable::class)->get($this->_id),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  room categories
     */
	public function roomcatAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'            => 'Room Category',
			'roomcat' => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
		));
	}
	/**
     *  add room categories
     */
	public function addroomcatAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'room_type' 	      => $form['room_type'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\RoomcatTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('hotel', array('action'=>'roomcat'));
		}
		$ViewModel = new ViewModel(array(	
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	/**
     *  add room categories
     */
	public function editroomcatAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'				  => $form['id'],
				'room_type' 	      => $form['room_type'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\RoomcatTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully edited");
				}
			else{
					$this->flashMessenger()->addMessage("error^ failed to edit");
				}			
			return $this->redirect()->toRoute('hotel', array('action'=>'roomcat'));
		}
		$ViewModel = new ViewModel(array(
			'editroom_type' => $this->getDefinedTable(Tour\RoomcatTable::class)->get($this->_id),
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
		/**
     *  Display Hotel  Action
     */
	public function hotelAction()
    {	
		$this->init();
		
        return new ViewModel(array(
			'title'          => 'Hotel Detail',
			'hotel' 		  =>$this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'cat_obj'         => $this->getDefinedTable(Tour\HotelcatTable::class),
			'dzo_obj'         => $this->getDefinedTable(Administration\DistrictTable::class),
		));
    }
	/**
   /**
     *  Add Hotel Action
     */
	public function addhotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'dzongkhag_id'    		 =>$form['dzongkhag_id'],
				'hotel_name' 	  		 =>$form['hotel_name'],
				'hotel_category' 		=>$form['category_id'],
				'status' 	  			 =>$form['status'],
				'phone' 	  			 =>$form['phone'],
				'location' 		=>$form['location'],
				'meal_plan' 	  			 =>$form['meal'],
				'capacity' 	  			 =>0,//$form['capacity'],
				'author' 	  			 => $this->_author,
			    'created'	  			 => $this->_created,
			   
			);
			$result = $this->getDefinedTable(Tour\HotelTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the hotel details");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel'));
			endif;
		}
		
         $ViewModel = new ViewModel(array(
			'hotel' => $this->getDefinedTable(Tour\HotelTable::class)->get($this->_id),
			'cat' => $this->getDefinedTable(Tour\HotelcatTable::class)->getAll(),
			'meal' => $this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
			'district' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'subhead' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>13)),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Edit Hotel  Action
    */
	public function edithotelAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
			    'id'	   		         =>$this->_id,
				'dzongkhag_id'    		 =>$form['dzongkhag_id'],
				'hotel_name' 	  		 =>$form['hotel_name'],
				'hotel_category' 		=>$form['category_id'],
				'phone' 	  			 =>$form['phone'],
				'location' 		=>$form['location'],
				'meal_plan' 	  			 =>$form['meal'],
				'capacity' 	  			 =>$form['capacity'],
				'author' 	  			 => $this->_author,
			    'modified'	  			 => $this->_modified,
			);
			$result = $this->getDefinedTable(Tour\HotelTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Edited");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel'));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to edit hotel");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel'));
			endif;
		}
		
       $ViewModel = new ViewModel(array(
		    'hotel' => $this->getDefinedTable(Tour\HotelTable::class)->get($this->_id),
			'cate' => $this->getDefinedTable(Tour\HotelcatTable::class)->getAll(),
			'dzo' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'subheads' => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>13)),
			'meal' => $this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
	   ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    } 
	/**
     *  Display Hotel  Action
     */
	public function viewhotelAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'          => 'Hotel Detail',
			'hotel' 		  =>$this->getDefinedTable(Tour\HotelTable::class)->get($this->_id),
			'hoteld' 		  =>$this->getDefinedTable(Tour\HotelDetailsTable::class)->get(array('hotel'=>$this->_id)),
			'cat_obj'         => $this->getDefinedTable(Tour\HotelcatTable::class),
			'dzo_obj'         => $this->getDefinedTable(Administration\DistrictTable::class),
			'roomcat'         => $this->getDefinedTable(Tour\RoomcatTable::class),
		));
    }
	/**
     *  Meal Plan
     */
	public function mealplanAction()
    {	
		$this->init();
        return new ViewModel(array(
			'title'            => 'Meal Plan',
			'mealplan' 		  =>$this->getDefinedTable(Tour\MealPlanTable::class)->getAll(),
		));
	}
	/**
     *  add room categories
     */
	public function addmealplanAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'meal' 	      => $form['meal'],
				'description' 	      => $form['description'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\MealPlanTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully Added");
				}
			else{
					$this->flashMessenger()->addMessage("error^ Failed to Add");
				}			
			return $this->redirect()->toRoute('hotel', array('action'=>'mealplan'));
		}
		$ViewModel = new ViewModel(array(	
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	/**
     *  add room categories
     */
	public function editmealplanAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{				
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'				  => $this->_id,
				'meal' 	      => $form['meal'],
				'description' 	      => $form['description'],
				'author'     	 	  => $this->_author,
				'created'   	 	  => $this->_created,
				'modified'  	 	  => $this->_modified
			);
			
			$result = $this->getDefinedTable(Tour\MealPlanTable::class)->save($data);
			if($result > 0)
				{ 
					 $this->flashMessenger()->addMessage("success^ Successfully edited");
				}
			else{
					$this->flashMessenger()->addMessage("error^ failed to edit");
				}			
			return $this->redirect()->toRoute('hotel', array('action'=>'mealplan'));
		}
		$ViewModel = new ViewModel(array(
			'mealplan' => $this->getDefinedTable(Tour\MealPlanTable::class)->get($this->_id),
		));
		
		$ViewModel->setTerminal(True);
		return $ViewModel;
    }
	/**
     *  Add Hotel Action
     */
	public function addhotelrateAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'hotel'    		 =>$form['hotel'],
				'room_type' 	  		 =>$form['room_type'],
				// 'published_rate' 		=>$form['published_rate'],
				// 'peak_agency_rate_single' 		=>$form['peak_agency_rate_single'],
				// 'peak_agency_rate_double' 		=>$form['peak_agency_rate_double'],
				// 'off_agency_rate_single' 		=>$form['off_agency_rate_single'],
				// 'off_agency_rate_double' 		=>$form['off_agency_rate_double'],
				'status' 	  			 =>1,
				'author' 	  			 => $this->_author,
			    'created'	  			 => $this->_created,
				'modified'	  			 => $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\HotelDetailsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'viewhotel','id'=>$form['hotel']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the hotel details");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel','id'=>$form['hotel']));
			endif;
		}
		
         $ViewModel = new ViewModel(array(
			'hotel_id' => $this->_id,
			'room' => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'district' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
	/**
     *  Add Hotel Action
     */
	public function edithotelrateAction()
    {	
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
			$data = array(
				'id'				=> $this->_id,
				'hotel'    		 	=>$form['hotel'],
				'room_type' 	  	=>$form['room_type'],
				// 'published_rate' 		=>$form['published_rate'],
				// 'peak_agency_rate_single' 		=>$form['peak_agency_rate_single'],
				// 'peak_agency_rate_double' 		=>$form['peak_agency_rate_double'],
				// 'off_agency_rate_single' 		=>$form['off_agency_rate_single'],
				// 'off_agency_rate_double' 		=>$form['off_agency_rate_double'],
				'status' 	  		=>1,
				'author' 	  		=> $this->_author,
				'modified'	  		=> $this->_modified,
			   
			);
			$result = $this->getDefinedTable(Tour\HotelDetailsTable::class)->save($data);
			if($result > 0): 
				$this->flashMessenger()->addMessage("success^ Successfully Added");
				return $this->redirect()->toRoute('hotel', array('action'=>'viewhotel','id'=>$form['hotel']));
			else:
				$this->flashMessenger()->addMessage("error^ Failed to add the hotel details");
				return $this->redirect()->toRoute('hotel', array('action'=>'hotel','id'=>$form['hotel']));
			endif;
		}
		
         $ViewModel = new ViewModel(array(
			'hotel_id' => $this->_id,
			'room' => $this->getDefinedTable(Tour\RoomcatTable::class)->getAll(),
			'rates' => $this->getDefinedTable(Tour\HotelDetailsTable::class)->get($this->_id),
			'district' => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
	    ));
	   $ViewModel->setTerminal(True);
	   return $ViewModel;
    }
}
