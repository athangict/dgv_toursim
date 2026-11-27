<?php
/**
 * Bhutanese Programmer @2019
 */
namespace Report\Controller;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Tour\Model As Tour;
use Administration\Model As Administration;
use Acl\Model As Acl;
class TourreportController extends AbstractActionController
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
	
    public function indexAction()
    {	
		$this->init();
        return new ViewModel(array(
				'title' => 'Dashboard',
		));
    }
	/*
	*	Tourism report action
	*/
	public function tourreportAction()
	{
		$this->init();
		return new ViewModel([
			'title'		=> 'Tour report',
		]);
	}
	/*
	*	Tourism group report action
	*/
	public function groupreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$tourgroup = $form['tourgroup'];
			$transdata = $form['trans'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$tourgroup = '-1';
			$transdata = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'tourgroup' 	=> $tourgroup,
				'trans_data' 	=> $transdata,
		);
  //$group= $this->getDefinedTable(FlightTable::class)->getDateWiseReport($year, $month, $tourgroup,$transdata);
	//echo '<pre>'; print_r($group); exit;
		return new ViewModel([
			'title'			  => 'Group report',
			'data'      	  => $data,
			'minYear' 		  => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'tourGroup' 	  => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
			'transaction' 	  => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'groupdata' 	  => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
			'group_obj'	     => $this->getDefinedTable(Tour\GroupTable::class),
			'touristtype_obj' => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'agent_obj' 		 => $this->getDefinedTable(Tour\AgentTable::class),
			
		]);
	}
	/*
	*	Tourism File Manager work report action
	*/
	public function filemanagerreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$file      = $form['file'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$file = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'file_manager' 	=> $file
		);
		return new ViewModel([
			'title'			  => 'Group report',
			'data'      	  => $data,
			'minYear' 		  => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	  => $this->getDefinedTable(Tour\GroupTable::class),
			'user_data' 	  => $this->getDefinedTable(Administration\UsersTable::class)->get(array('role'=>2)),
		]);
	}
	/*
	*	Tourism Guide report action
	*/
		public function guidereportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$guide      = $form['guide'];
			$transdata = $form['trans'];
			// $gname      = $form['gname'];
			$tourgroup = $form['tourgroup'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$guide = '';
			$transdata = '';
			// $gname = '';
			$tourgroup = '';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'guide' 	    => $guide,
				'trans_data' 	=> $transdata,
				'trans_data' 	=> $transdata,
				'tourgroup' 	    => $tourgroup,
		);
	//echo '<pre>';print_r($data);exit;
		return new ViewModel([
			'title'			     => 'Group report',
			'data'      	     => $data,
			'minYear' 		     => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	     => $this->getDefinedTable(Tour\GroupTable::class),
			'flight_obj'	     => $this->getDefinedTable(Tour\AssignguideTable::class),
			'guide_data' 	     => $this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'guide_type_obj'     => $this->getDefinedTable(Tour\GuidetypeTable::class),
			'gualification_obj'  => $this->getDefinedTable(Tour\QualificationTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'transaction' 	     => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
			'tourGroup' 	  => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
		]);
	}
	
	/*
	*	Tourism driver report action
	*/
	public function driverreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$driver    = $form['driver'];
			$gname     = $form['gname'];
			$trans     = $form['trans'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$driver    = '-1';
			$gname    = '-1';
			$trans     = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'driver' 	    => $driver,
				'gname' 	    => $gname,
				'trans' 	    => $trans

		);
	/* $dattaa = $this->getDefinedTable(TransportTable::class)->getDriverReport($year, $month, $driver, $vehicle);
		print_r($dattaa ); exit; */
		return new ViewModel([
			'title'			     => 'Driver report',
			'data'      	     => $data,
			'minYear' 		     => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	     => $this->getDefinedTable(Tour\GroupTable::class),
			'trans_obj'	         => $this->getDefinedTable(Tour\TransportTable::class),
			'driver_data' 	     => $this->getDefinedTable(Tour\DriverTable::class)->getAll(),
			'gualification_obj'  => $this->getDefinedTable(Tour\QualificationTable::class),
			'vec_obj'  			 => $this->getDefinedTable(Tour\VehicleTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'transaction' 	     => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
			'vect_obj' => $this->getDefinedTable(Tour\VehicleTypeTable::class),
		]);
	}
	/*
	*	Tourism Guide report action
	*/
	public function hotelreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$dzo      = $form['dzo'];
			$trans      = $form['trans'];
			$hotel      = $form['hotel'];
			$gname      = $form['gname'];
			
		}else{
			$month     = date('m');
			$year      = date('Y');
			$dzo 	   = '-1';
			$trans 	   = '-1';
			$hotel 	   = '-1';
			$gname 	   = -'-1';
		
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'dzo' 	        => $dzo,
				'trans' 	    => $trans,
				'hotel' 	    => $hotel,
				'gname' 	    => $gname
				
		);
		/* $dattaa 	= $this->getDefinedTable(GrouphotelTable::class)->getHotelReport($year, $month, $dzo);
		print_r($dattaa ); exit; */
		return new ViewModel([
			'title'			     => 'Hotel report',
			'data'      	     => $data,
			'minYear' 		     => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	     => $this->getDefinedTable(Tour\GroupTable::class),
			'hotel_obj' 	     => $this->getDefinedTable(Tour\GroupHotelTable::class),
			'dzo_obj' 	         => $this->getDefinedTable(Administration\DistrictTable::class),
			'hotel_data' 	     => $this->getDefinedTable(Tour\ProgramTable::class)->getAll(),
			'hotel_cat_obj'      => $this->getDefinedTable(Tour\HotelcatTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'hoteldtls_obj' 	 => $this->getDefinedTable(Tour\HotelTable::class),
			'transaction' 	     => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'dzo' 	             => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'hotel' 	         => $this->getDefinedTable(Tour\HotelTable::class)->getAll(),
			'status_obj' 	     => $this->getDefinedTable(Acl\StatusTable::class),
			'room_cat_obj' 	     => $this->getDefinedTable(Tour\RoomcatTable::class),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
		]);
	}
	/*
	*	Tourism Individual report action
	*/
	public function individualreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$nationality_birth      = $form['nationality_birth'];
			$gender      = $form['gender'];
			$trans = $form['trans'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$nationality_birth = '';
			$gender = '-1';  
			$trans = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'nationality_birth' 	    => $nationality_birth,
			    'gender' 	    => $gender,
				'trans' 	    => $trans,
		);
	
		return new ViewModel([
			'title'			     => 'Individual report',
			'data'      	     => $data,
			'minYear' 		     => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	     => $this->getDefinedTable(Tour\GroupTable::class),
			'flight_obj'	     => $this->getDefinedTable(Tour\FlightTable::class),
			'miscflight_obj'	 => $this->getDefinedTable(Tour\MiscentryTable::class),
			'guide_data' 	     => $this->getDefinedTable(Tour\GuideTable::class)->getAll(),
			'guide_type_obj'     => $this->getDefinedTable(Tour\GuidetypeTable::class),
			'national' => $this->getDefinedTable(Tour\NationalityTable::class)->getAll(),
			'gualification_obj'  => $this->getDefinedTable(Tour\QualificationTable::class),
			'nation_obj' 		 => $this->getDefinedTable(Tour\NationalityTable::class),
			'country_obj' 		 => $this->getDefinedTable(Administration\CountryTable::class),
			'eport_obj' 		 => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'export_obj' 		 => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'transaction' 	     => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
		]);
	}
	/*
	*	Tourism Flight report action
	*/
	public function flightreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$tourgroup = $form['tourgroup'];
			$transdata = $form['trans'];
			$gname      = $form['gname'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$tourgroup = '-1';
			$transdata = '-1';
			$gname = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'tourgroup' 	=> $tourgroup,
				'trans_data' 	=> $transdata,
				'gname' 	    => $gname,
		);
		  //$group= $this->getDefinedTable(FlightTable::class)->getDateWiseReport($year, $month, $tourgroup,$transdata);
			//echo '<pre>'; print_r($group); exit;
		return new ViewModel([
			'title'			  => 'Flight report',
			'data'      	  => $data,
			'minYear' 		  => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'tourGroup' 	  => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
			'transaction' 	  => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'flighname' 	  => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
			'groupdata' 	  => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
			'group_obj'	      => $this->getDefinedTable(Tour\GroupTable::class),
			'flight_obj'	  => $this->getDefinedTable(Tour\FlightnameTable::class),
			'esector_obj'	  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsector_obj'	  => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'touristtype_obj' => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'individual_obj'  => $this->getDefinedTable(Tour\IndividualTable::class),
			'touristtype_obj' => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'status_obj'      => $this->getDefinedTable(Acl\StatusTable::class),
			'flightfareObj'      => $this->getDefinedTable(Tour\FlightfareTable::class),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
		
		]);
	}
	/*
	*	Tourism Flight report action
	*/
	public function domesflightreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$tourgroup = $form['tourgroup'];
			$transdata = $form['trans'];
			$eflight = $form['eflight'];
			$exflight = $form['exflight'];
		}else{
			$month     = date('m');
			$year      = date('Y');
			$tourgroup = '-1';
			$transdata = '-1';
			$eflight = '-1';
			$exflight = '-1';
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'tourgroup' 	=> $tourgroup,
				'trans_data' 	=> $transdata,
				'eflight' 	    => $eflight,
				'exflight' 	    => $exflight,
		);
		  //$group= $this->getDefinedTable(FlightTable::class)->getDateWiseReport($year, $month, $tourgroup,$transdata);
			//echo '<pre>'; print_r($group); exit;
		return new ViewModel([
			'title'			  => 'Group report',
			'data'      	  => $data,
			'minYear' 		  => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'tourGroup' 	  => $this->getDefinedTable(Tour\TourgroupnoTable::class)->getAll(),
			'transaction' 	  => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'flighname' 	  => $this->getDefinedTable(Tour\FlightnameTable::class)->getAll(),
			'groupdata' 	  => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
			'group_obj'	      => $this->getDefinedTable(Tour\GroupTable::class),
			'flight_obj'	  => $this->getDefinedTable(Tour\FlightnameTable::class),
			'esector_obj'	  => $this->getDefinedTable(Tour\EntrysectorTable::class),
			'exsector_obj'	  => $this->getDefinedTable(Tour\ExitsectorTable::class),
			'touristtype_obj' => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'individual_obj'  => $this->getDefinedTable(Tour\IndividualTable::class),
			'touristtype_obj' => $this->getDefinedTable(Tour\TouristtypeTable::class),
			'status_obj'      => $this->getDefinedTable(Acl\StatusTable::class),
			'flightfareObj'   => $this->getDefinedTable(Tour\FlightfareTable::class),
			'indObj'          =>$this->getDefinedTable(Tour\Individual_flightTable::class),
			// 'indiv_flight'	   => $this->getDefinedTable(Tour\Individual_flightTable::class)->get(array('app_group_id'=>$group_id)),
		]);
	}
	/*
	*	Tourism Hotel report action
	*/
	public function trekreportAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form      = $this->getRequest()->getPost();
			$year      = $form['year'];
			$month     = $form['month'];
			$month     = ($month == 0)? '-1':$month;
			$year      = ($year == 0)? date('Y'):$year;
			$dzo       = $form['dzo'];
			$trans     = $form['trans'];
			$camp 	   = $form['camp'];
			$campmangr = $form['campmangr'];
			$gname = $form['gname'];
			
		}else{
			$month     = date('m');
			$year      = date('Y');
			$dzo 	   = '-1';
			$trans 	   = '-1';
			$camp 	   = '-1';
			$campmangr = '-1';
			$gname = '-1';
		
		}
		$data = array(
				'year' 		    => $year,
				'month' 	    => $month,
				'dzo' 	        => $dzo,
				'trans' 	    => $trans,
				'camp' 	        => $camp,
				'campmangr' 	=> $campmangr,
				'gname' 		=> $gname
				
		);
		/* $dattaa 	= $this->getDefinedTable(GrouphotelTable::class)->getHotelReport($year, $month, $dzo);
		print_r($dattaa ); exit; */
		return new ViewModel([
			'title'			     => 'Hotel report',
			'data'      	     => $data,
			'minYear' 		     => $this->getDefinedTable(Tour\FlightTable::class)->getMin('entry_date'),
			'group_obj' 	     => $this->getDefinedTable(Tour\GroupTable::class),
			'trek_obj' 	         => $this->getDefinedTable(Tour\ProgramTable::class),
			'dzo_obj' 	         => $this->getDefinedTable(Administration\DistrictTable::class),
			'hotel_data' 	     => $this->getDefinedTable(Tour\ProgramTable::class)->getAll(),
			'camp_obj'      	 => $this->getDefinedTable(Tour\CampsiteTable::class),
			'users_obj' 		 => $this->getDefinedTable(Administration\UsersTable::class),
			'campmanger_obj' 	 => $this->getDefinedTable(Tour\CampmanagerTable::class),
			'transaction' 	     => $this->getDefinedTable(Tour\TransactionTable::class)->getAll(),
			'dzo' 	             => $this->getDefinedTable(Administration\DistrictTable::class)->getAll(),
			'campmangr' 	     => $this->getDefinedTable(Tour\CampmanagerTable::class)->getAll(),
			'camp' 	     		 => $this->getDefinedTable(Tour\CampsiteTable::class)->getAll(),
			'status_obj' 	     => $this->getDefinedTable(Acl\StatusTable::class),
			'groupname' 	     => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
		]);
	}
}
