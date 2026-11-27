<?php
/**
 * CostingConroller -->sherpa@athang.com
 */
namespace Cost\Controller;
use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\Db\TableGateway\TableGateway;
use Laminas\Stdlib\ArrayObject;
use Laminas\Validator\File\Size;
use Laminas\Validator\File\Extension;
use Laminas\Authentication\AuthenticationService;
use Interop\Container\ContainerInterface;
use Acl\Model as Acl; 
use Accounts\Model as Accounts; 
use Cost\Model as Cost;
use Tour\Model as Tour;
use Administration\Model As Administration;
class TourcostingController extends AbstractActionController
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
	 * indexAction of CostingController
	 */
    public function indexAction()
    {	
		$this->init();
        return new ViewModel([
				'title' => 'Dashboard',
		]);
    }
	/* Seasonal tariff in dollar master 
	*/
   public function costingAction(){
	   $this->init();
	   // echo "<pre>";print_r("text tt"); exit;
	   //$name =$this->getDefinedTable(Cost\SeasonalDollarTariffTable::class)->getAll();
	   //echo "<pre>";print_r($name); exit;
	   
	   return new ViewModel([
		   'title'     => 'Costing',
		   'costmaster'    => $this->getDefinedTable(Cost\CostMasterTable::class)->getAll(),
		   'group'  => $this->getDefinedTable(Tour\GroupTable::class)->getAll(),
		   'trans_obj'  => $this->getDefinedTable(Tour\TransactionTable::class),
		   'user_obj'   => $this->getDefinedTable(Administration\UsersTable::class),

	   ]);
   }
	/**
	 * Calculate tariff base on number of nights
	 */
	public function calculateAction() 
	{
		$this->init();
		return new ViewModel([
			'title'      		   => 'Calculate',
			'costmasterObj'       => $this->getDefinedTable(Cost\CostMasterTable::class),
			'group'	       => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'costings'      	       => $this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)),
			'trans_obj'	       => $this->getDefinedTable(Tour\TransactionTable::class),
			'currencyObj'	       =>  $this->getDefinedTable(Accounts\CurrencyTable::class),
			'partyObj'	       => $this->getDefinedTable(Accounts\SubheadTable::class),
			'id'					=> $this->_id,
		]);
	}
	/**
	 * Calculate tariff base on number of nights
	 */
	public function addcostingAction() 
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				
				$costing_master		 =$form['cost'];
				$unit 			 =$form['unit'];
				$nights 			 =$form['nights'];
				$amount			 =$form['amount'];
				$currency			 =$form['currency'];
				$exchange			= $form['exchange_rate'];
				$total			 =$form['total'];
				$remarks			 =$form['remarks'];
				$amount_p=$form['amount_p'];
				foreach($costing_master	as $index=>$costing_masters){
					
						$data = [
							
							'group_id' 				=> $this->_id,
							'costing_master'		 =>$costing_master[$index],
							'unit' 			 		=>$unit[$index],
							'no_nights' 			=>$nights[$index],
							'amount'			 =>$amount[$index],
							'currency'			 =>$currency[$index],
							'total'			 =>$total[$index],
							'grand_tot'			 =>$total[$index],
							'remarks'			 =>$remarks[$index],
							'status' 		 =>2,
							'author' 			 =>$this->_author,
							'modified'	    	 =>$this->_modified,
						]; 
						$data = $this->_safedataObj->rteSafe($data);
						$result = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data);	
				}
			if($result):
				// $this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^  Tariff added");
				return $this->redirect()->toRoute('cost', array('action'=>'calculate','id'=> $this->_id));
			else:
				// $this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add");
				return $this->redirect()->toRoute('cost', array('action'=>'calculate','id'=> $this->_id));
			endif;		
			
		}
		return new ViewModel([
			'title'      		   => 'Calculate',
			'costmaster'      	       => $this->getDefinedTable(Cost\CostMasterTable::class)->getAll(),
			'currencies'	       => $this->getDefinedTable(Accounts\CurrencyTable::class)->getAll(),
			'costmasterObj'       => $this->getDefinedTable(Cost\CostMasterTable::class),
			'group'	       => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'costings'      	       => $this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)),
			'trans_obj'	       => $this->getDefinedTable(Tour\TransactionTable::class),
			'currencyObj'	       =>  $this->getDefinedTable(Accounts\CurrencyTable::class),
			'partyObj'	       => $this->getDefinedTable(Accounts\SubheadTable::class),
			'id'					=> $this->_id,
		]);
	}/**
	 * Calculate tariff base on number of nights
	 */
	public function editcostingAction() 
	{
		$this->init();
		if($this->getRequest()->isPost())
		{
			$form = $this->getRequest()->getpost();
				$id=				$form['cost_id'];
				$costing_master		 =$form['cost'];
				$unit 			 =$form['unit'];
				$nights 			 =$form['nights'];
				$amount			 =$form['amount'];
				$currency			 =$form['currency'];
				$total			 =$form['total'];
				$remarks			 =$form['remarks'];
				foreach($costing_master	as $index=>$costing_masters){
						$data = [
							'id'		=>$id[$index],
							'group_id' 				=> $this->_id,
							'costing_master'		 =>$costing_master[$index],
							'unit' 			 		=>$unit[$index],
							'no_nights' 			=>$nights[$index],
							'amount'			 =>$amount[$index],
							'grand_tot'			 =>$total[$index],
							'currency'			 =>$currency[$index],
							'total'			 =>$total[$index],
							'remarks'			 =>$remarks[$index],
							'status' 		 =>2,
							'author' 			 =>$this->_author,
							'modified'	    	 =>$this->_modified,
						]; 
						$data = $this->_safedataObj->rteSafe($data);
						$result = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data);
						
				}
			if($result):
				// $this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^  Tariff added");
				return $this->redirect()->toRoute('cost', array('action'=>'calculate','id'=> $this->_id));
			else:
				// $this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add");
				return $this->redirect()->toRoute('cost', array('action'=>'calculate','id'=> $this->_id));
			endif;		
			
		}
		return new ViewModel([
			'title'      		   => 'Calculate',
			'costmaster'      	       => $this->getDefinedTable(Cost\CostMasterTable::class)->getAll(),
			'group'	       => $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'costings'      	       => $this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)),
			'trans_obj'	       => $this->getDefinedTable(Tour\TransactionTable::class),
			'currencies'	       => $this->getDefinedTable(Accounts\CurrencyTable::class)->getAll(),
			'partyObj'	       => $this->getDefinedTable(Accounts\SubheadTable::class),
			'id'					=> $this->_id,
		]);
	}
	/*
	* Invoice for Finance
	*/
   public function invoiceAction(){
	   $this->init();
	   // echo "<pre>";print_r("text tt"); exit;
	   //$name =$this->getDefinedTable(Cost\SeasonalDollarTariffTable::class)->getAll();
	   //echo "<pre>";print_r($name); exit;
	   
	   return new ViewModel([
		   'title'     		=> 'Invoice for Finance',
		   'costmasterObj'		=> $this->getDefinedTable(Cost\CostMasterTable::class),
			'group'	       	=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			'costings'      => $this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)),
			'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			'currenciesObj'	=> $this->getDefinedTable(Accounts\CurrencyTable::class),
			 'subheadObj'	=> $this->getDefinedTable(Accounts\SubheadTable::class),
			'id'			=> $this->_id,

	   ]);
   }
   /*
	* Invoice for Finance
	*/
	public function invoicecAction(){
		$this->init();
		// echo "<pre>";print_r("text tt"); exit;
		//$name =$this->getDefinedTable(Cost\SeasonalDollarTariffTable::class)->getAll();
		//echo "<pre>";print_r($name); exit;
		
		return new ViewModel([
			'title'     		=> 'Invoice for Client',
			'costmasterObj'		=> $this->getDefinedTable(Cost\CostMasterTable::class),
			 'group'	       	=> $this->getDefinedTable(Tour\GroupTable::class)->get($this->_id),
			 'costings'      => $this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)),
			 'cost'      => $this->getDefinedTable(Cost\CostingTable::class)->get(array('group'=>$this->_id)),
			 'trans_obj'	    => $this->getDefinedTable(Tour\TransactionTable::class),
			 'currenciesObj'	=> $this->getDefinedTable(Accounts\CurrencyTable::class),
			 'subheadObj'	=> $this->getDefinedTable(Accounts\SubheadTable::class),
			 'id'			=> $this->_id,
			 'hotel'	=> $this->getDefinedTable(Tour\GroupHotelTable::class)->get(array('group'=>$this->_id)),
			 'hotelObj'	=> $this->getDefinedTable(Tour\HotelTable::class),
			 'flightObj'	=> $this->getDefinedTable(Tour\Individual_flightTable::class),
			 'flightsecObj'	=> $this->getDefinedTable(Tour\FlightNoTable::class),
 
		]);
	}
		 public function submitAction()
    {
		$this->init();
		$id = $this->_id;
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$data = array(
				'id'			=> $this->_id,
				'invoice_status'  => 4,
				'modified'       => $this->_modified
			);
			$this->_connection->beginTransaction(); //***Transaction begins here***//
			$result = $this->getDefinedTable(Tour\GroupTable::class)->save($data);
			if($result){
			/**
			 * Generating voucher no
			 */
			$loc = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
			$locp = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($loc,'prefix');
			$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(4,'prefix');
			$date = date('ym',strtotime($form['date']));
			$tmp_VCNo = $locp.'-'.$prefix.$date;
			$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
			$pltp_no_list = array();
			foreach($results as $results):
				array_push($pltp_no_list, substr($results['voucher_no'], 13));
			endforeach;
			$next_serial = max($pltp_no_list) + 1;
				
			switch(strlen($next_serial)){
				case 1: $next_dc_serial = "0000".$next_serial; break;
				case 2: $next_dc_serial = "000".$next_serial;  break;
				case 3: $next_dc_serial = "00".$next_serial;   break;
				case 4: $next_dc_serial = "0".$next_serial;    break;
				default: $next_dc_serial = $next_serial;       break;
			}	
			$voucher_no = $tmp_VCNo.$next_dc_serial;
				/**
				 * Generating voucher no ended
				 */
			$region=$this->getDefinedTable(Administration\LocationTable::class)->getColumn($loc,'region');
			$total=0;
			$grand_total=0;
			$gst=0;
			foreach($this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$this->_id)) as $cost){
				if($cost['currency']==1){
					$total+=$cost['total'];
					$gst+=$cost['gst_amount'];
					$grand_total+=$cost['grand_tot'];
				}
				else{
					$total+=$cost['total']*$form['exchange_rate'];
					$gst+=$cost['gst_amount']*$form['exchange_rate'];
					$grand_total+=$cost['grand_tot']*$form['exchange_rate'];
				}
			}

			
			$data1 = array(
				'voucher_date' => $form['date'],
				'voucher_type' => 4,
				'region'     =>$region,
				//'currency' =>$currency,
				'doc_id' => 'Tour Costing',
				'voucher_no' => $voucher_no,
				'voucher_amount' => $grand_total,
				'remark' => $form['remark'],
				'status' => 3, // status initiated 
				'author' =>$this->_author,
				'created' =>$this->_created,  
				'modified' =>$this->_modified,
			);
			//echo '<pre>';print_r($data1);exit;
			$data1 = $this->_safedataObj->rteSafe($data1);
			$resultt = $this->getDefinedTable(Accounts\TransactionTable::class)->save($data1);
			if($resultt > 0){
			$tdetailsdata = array(
					'transaction' => $resultt,
					'voucher_dates' => $form['date'],
					'voucher_types' => 4,
					'location' => 1,
					'head' =>17,
					'sub_head' =>54,
					'bank_ref_type' => '',
					'debit' =>'0.000',
					'credit' =>$total,
					'ref_no'=> '', 
					'type' => '1',//user inputted  data
					'status' => 3, // status initiated
					'activity'=>$loc,
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
				);
				$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
			//	echo '<pre>';print_r($tdetailsdata );exit;
				$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->	save($tdetailsdata);
				if($gst>0){
						$gstdata = array(
					'transaction' => $resultt,
					'voucher_dates' => $form['date'],
					'voucher_types' => 4,
					'location' => 1,
					'head' =>14,
					'sub_head' =>202,
					'bank_ref_type' => '',
					'debit' =>'0.000',
					'credit' =>$gst,
					'ref_no'=> '', 
					'type' => '1',//user inputted  data
					'status' => 3, // status initiated
					'activity'=>$loc,
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
				);
				$gstdata = $this->_safedataObj->rteSafe($gstdata);
			//	echo '<pre>';print_r($gstdata );exit;
				$result2 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->	save($gstdata);
				}
			
				$head = $this->getDefinedTable(Accounts\SubheadTable::class)->getColumn($form['party'],'head');
				$tdetailsdata1 = array(
					'transaction' => $resultt,
					'voucher_dates' =>$form['date'],
					'voucher_types' => 4,
					'location' => $loc,
					'head' => $head,
					'sub_head' => $form['party'],
					'bank_ref_type' => '',
					'bank_trans_journal'=>'',
					'debit' =>$grand_total,
					'credit' => '0.00',
					'activity'=>$loc,
					'ref_no'=> "", 
					'against'=>0,
					'type' => '1',//user inputted  data
					'status' => 3, // status initiated
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
				);
				$tdetailsdata1 = $this->_safedataObj->rteSafe($tdetailsdata1);
				$result2 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
				$cost=$this->getDefinedTable(Cost\CostingTable::class)->get(array('group'=>$this->_id));
				if(sizeof($cost)>0){
					foreach($cost as $costs);
					$data1=array(
					'id'			=> $costs['id'],
					'party'  => $form['party'],	
					'exchange_rate'=>$form['exchange_rate'],
					'transaction'=>$resultt,
					);
				}
				else{
					$data1=array(
					'party'  => $form['party'],	
					'exchange_rate'=>$form['exchange_rate'],
					'transaction'=>$resultt,);
				}
				
				$result1 = $this->getDefinedTable(Cost\CostingTable::class)->save($data1);
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully submitted Invoice");
				
			}
		}	
			else{
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("Failed^ Successfully Submit Invoice");
			}
			return $this->redirect()->toRoute('cost', array('action' => 'invoicec', 'id'=>$this->_id));
			}
		$ViewModel = new ViewModel([
			'title'        => 'Submit Invoice',
			'party'         => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>7)),
			'id'		=> $this->_id,
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}


	/**
	 * send expense to finance
	 */
    public function sendfinanceAction()
    {
		$this->init();
		$id = $this->_id;
		$this->_connection->beginTransaction(); //***Transaction begins here***//
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			$cost_id=$form['cost_id'];
			$total=0;
			$subhead;
			for($i=0;$i<sizeof($cost_id);$i++){
				foreach($this->getDefinedTable(Cost\CostingDetailTable::class)->get($cost_id[$i]) as $row);
				$subhead=$row['subhead'];
				$amount=($row['total']==1)?$row['total']:$row['total']*$row['exchange_rate'];
				$total+=$amount;
				$data = array(
				'id'			=> $cost_id[$i],
				'status'  => 4,
				'modified'       => $this->_modified,
			);
			
			$result = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data);
			}
			
			if($result){
			/**
			 * Generating voucher no
			 */
			$loc = $this->getDefinedTable(Administration\UsersTable::class)->getColumn($this->_author,'location');
			$locp = $this->getDefinedTable(Administration\LocationTable::class)->getColumn($loc,'prefix');
			$prefix = $this->getDefinedTable(Accounts\JournalTable::class)->getcolumn(4,'prefix');
			$date = date('ym',strtotime($form['date']));
			$tmp_VCNo = $locp.'-'.$prefix.$date;
			$results = $this->getDefinedTable(Accounts\TransactionTable::class)->getSerial($tmp_VCNo);
			$pltp_no_list = array();
			foreach($results as $results):
				array_push($pltp_no_list, substr($results['voucher_no'], 13));
			endforeach;
			$next_serial = max($pltp_no_list) + 1;
				
			switch(strlen($next_serial)){
				case 1: $next_dc_serial = "0000".$next_serial; break;
				case 2: $next_dc_serial = "000".$next_serial;  break;
				case 3: $next_dc_serial = "00".$next_serial;   break;
				case 4: $next_dc_serial = "0".$next_serial;    break;
				default: $next_dc_serial = $next_serial;       break;
			}	
			$voucher_no = $tmp_VCNo.$next_dc_serial;
				/**
				 * Generating voucher no ended
				 */
			$region=$this->getDefinedTable(Administration\LocationTable::class)->getColumn($loc,'region');
			foreach($this->getDefinedTable(Cost\CostingDetailTable::class)->get($result) as $row);
			$data1 = array(
				'voucher_date' => $form['date'],
				'voucher_type' => 4,
				'region'     =>$region,
				//'currency' =>$currency,
				'doc_id' => 'Tour Costing',
				'voucher_no' => $voucher_no,
				'voucher_amount' => $total,
				'remark' => $form['remark'],
				'status' => 3, // status initiated 
				'author' =>$this->_author,
				'created' =>$this->_created,  
				'modified' =>$this->_modified,
			);
			//echo '<pre>';print_r($data1);exit;
			$data1 = $this->_safedataObj->rteSafe($data1);
			$resultt = $this->getDefinedTable(Accounts\TransactionTable::class)->save($data1);
			if($resultt > 0){
			$tdetailsdata = array(
					'transaction' => $resultt,
					'voucher_dates' => $form['date'],
					'voucher_types' => 4,
					'location' => 1,
					'head' =>$this->getDefinedTable(Accounts\SubheadTable::class)->getColumn($subhead,'head'),
					'sub_head' =>$subhead,
					'bank_ref_type' => '',
					'debit' =>'0.000',
					'credit' =>$total,
					'ref_no'=> '', 
					'type' => '1',//user inputted  data
					'status' => 3, // status initiated
					'activity'=>$loc,
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
				);
				$tdetailsdata = $this->_safedataObj->rteSafe($tdetailsdata);
			//	echo '<pre>';print_r($tdetailsdata );exit;
				$result1 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata);
				for($i=0;$i<sizeof($cost_id);$i++){
					foreach($this->getDefinedTable(Cost\CostingDetailTable::class)->get($cost_id[$i]) as $rows);
					$ex_head=$this->getDefinedTable(Cost\CostMasterTable::class)->getColumn($rows['costing_master'],'ex_head');
					$ex_subhead=$this->getDefinedTable(Cost\CostMasterTable::class)->getColumn($rows['costing_master'],'ex_sub_head');
					$amount=$rows['total']*$row['exchange_rate'];
					$tdetailsdata1 = array(
					'transaction' => $resultt,
					'voucher_dates' =>$form['date'],
					'voucher_types' => 4,
					'location' => $loc,
					'head' => $ex_head,
					'sub_head' => $ex_subhead,
					'bank_ref_type' => '',
					'bank_trans_journal'=>'',
					'debit' =>$amount,
					'credit' => '0.00',
					'activity'=>$loc,
					'ref_no'=> "", 
					'against'=>0,
					'type' => '1',//user inputted  data
					'status' => 3, // status initiated
					'author' =>$this->_author,
					'created' =>$this->_created,
					'modified' =>$this->_modified,
				);
				$tdetailsdata1 = $this->_safedataObj->rteSafe($tdetailsdata1);
				$result2 = $this->getDefinedTable(Accounts\TransactiondetailTable::class)->save($tdetailsdata1);
				}
				$this->_connection->commit();
				$this->flashMessenger()->addMessage("success^ Successfully submitted Invoice");
				
			}
		}	
			else{
				$this->_connection->rollback();
				$this->flashMessenger()->addMessage("Failed^ Successfully Submit Invoice");
			}
			return $this->redirect()->toRoute('cost', array('action' => 'invoice', 'id'=>$form['id']));
			}
		/*$ViewModel = new ViewModel([
			'title'        => 'Send Finance',
			'party'         => $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head'=>7)),
			'id'		=> $this->_id,
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;*/
	}
	
	/**
	 * update billing details Action
	 */
    public function updateAction()
    {
		$this->init();
		$id = $this->_id;
		$cost=$this->getDefinedTable(Cost\CostingTable::class)->get(array('group'=>$id));
		foreach($cost as $costs);
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			if(!empty($cost)){
			$data = array(
				'id'			=> $costs['id'],
				'date'  => $form['date'],
				'group'=>$id,
				'bill_to'=> $form['bill_to'],
				'subject'=>$form['subject'],
				'address'=>$form['address'],
				'company'=>$form['company'],
			);
			$result = $this->getDefinedTable(Cost\CostingTable::class)->save($data);
			}
			else{
				$invoice=$this->getDefinedTable(Cost\CostingTable::class)->getMax('invoice');
				$invoice_no=(empty($invoice))?1:$invoice+1;
				//print_r($invoice_no);exit;
				$data = array(
				'date'  => $form['date'],
				'group'=>$id,
				'invoice'=>$invoice_no,
				'bill_to'=> $form['bill_to'],
				'subject'=>$form['subject'],
				'address'=>$form['address'],
				'company'=>$form['company'],
			);
			$result = $this->getDefinedTable(Cost\CostingTable::class)->save($data);
			}
			if($result){
			
				$this->flashMessenger()->addMessage("success^ Successfully updated billing address");
				
			}	
			else{
				$this->flashMessenger()->addMessage("Failed^ to update billing address");
			}
			return $this->redirect()->toRoute('cost', array('action' => 'invoicec', 'id'=>$this->_id));
			}
		$ViewModel = new ViewModel([
			'title'        => 'Update Billing Adress',
			'cost'         => $this->getDefinedTable(Cost\CostingTable::class)->get(array('group'=>$this->_id)),
			'id'		=> $this->_id,
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/**
	 * Add Service Charge Action
	 */
    public function addservicechargeAction()
    {
		$this->init();
		$id = $this->_id;
		$cost=$this->getDefinedTable(Cost\CostingDetailTable::class)->get(array('group_id'=>$id,'costing_master'=>10));
		foreach($cost as $costs);
		if($this->getRequest()->isPost()){
            $form = $this->getRequest()->getPost();
			if(!empty($cost)){
			$data = array(
				'id'			=> $costs['id'],
				'costing_master'  => 10,
				'group_id'=>$id,
				'amount'=>$form['tot'],
				'unit'=>1,
				'no_nights'=>1,
				'currency'=>2,
				'total'=>$form['amount'],
				'gst_rate'=>$form['gst_rate'],
				'gst_amount'=>$form['gst_amt'],
				'grand_tot'=>$form['total'],
				'percentage'=>$form['percentage'],
				'author'=>$this->_author,
				'modified'       => $this->_modified
			);
			$result = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data);
			}
			else{
				$data = array(
				'costing_master'  => 10,
				'group_id'=>$id,
				'amount'=>$form['tot'],
				'unit'=>1,
				'no_nights'=>1,
				'currency'=>2,
				'total'=>$form['amount'],
				'percentage'=>$form['percentage'],
				'gst_rate'=>$form['gst_rate'],
				'gst_amount'=>$form['gst_amt'],
				'grand_tot'=>$form['total'],
				'author'=>$this->_author,
				'created'=>$this->_created,
				'modified'       => $this->_modified
			);
			$result = $this->getDefinedTable(Cost\CostingDetailTable::class)->save($data);
			}
			if($result){
			
				$this->flashMessenger()->addMessage("success^ Successfully submitted Invoice");
				
			}	
			else{
				$this->flashMessenger()->addMessage("Failed^ Successfully Submit Invoice");
			}
			return $this->redirect()->toRoute('cost', array('action' => 'invoicec', 'id'=>$this->_id));
			}
		$ViewModel = new ViewModel([
			'title'        => 'Add Service Charge',
			'tot'         => $this->getDefinedTable(Cost\CostingDetailTable::class)->getSumS(array('group_id'=>$this->_id),'total'),
			'costObj'         => $this->getDefinedTable(Cost\CostingDetailTable::class),
			'costmasterObj'         => $this->getDefinedTable(Cost\CostMasterTable::class),
			'gstrate'         => $this->getDefinedTable(Cost\GstRateTable::class)->getAll(),
			'id'		=> $this->_id,
			
		]); 
		$ViewModel->setTerminal(True);
		return $ViewModel;
	}
	/*
	 * Function to load hotel
	*
	**/
	public function getrateAction()
	{
		
		$form = $this->getRequest()->getPost();
		$costId = $form['costId'];
	    $rate   = $this->getDefinedTable(Cost\CostMasterTable::class)->getColumn($costId,'rate');
		echo json_encode(array(
				'rate' => $rate,
		));
		exit;
	}
	public function getamountAction()
	{
		
		$form = $this->getRequest()->getPost();
		$costHead = $form['costing'];
		$groupId = $form['groupId'];
		$tot=0;
		for($i=0;$i<sizeof($costHead );$i++){
			$amount=$this->getDefinedTable(Cost\CostingDetailTable::class)->getColumn((array('group_id'=>$groupId,'costing_master'=>$costHead[$i])),'total');
			$tot+=$amount;
		}
		echo json_encode(array(
				'tot' => $tot,
		));
		exit;
	}

	
}
