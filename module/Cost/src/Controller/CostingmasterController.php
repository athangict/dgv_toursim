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
use Cost\Model as Cost;
use Accounts\Model as Accounts;

class CostingmasterController extends AbstractActionController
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
	/**
	 * Seasonal tariff in dollar master 
	 */
	public function costmasterAction(){
		$this->init();
		// echo "<pre>";print_r("text tt"); exit;
		//$name =$this->getDefinedTable(Cost\SeasonalDollarTariffTable::class)->getAll();
		//echo "<pre>";print_r($name); exit;
		
		return new ViewModel([
			'title'     => 'Costing Master',
			'costmaster'    => $this->getDefinedTable(Cost\CostMasterTable::class)->getAll(),
			'ch_codeObj'  => $this->getDefinedTable(Cost\CostingCodeTable::class),

		]);
	}

	/**
	 * Add Seasonal tariff in dollar master 
	 */
	public function addcostmasterAction()
	{
		$this->init();
		if($this->getRequest()->isPost())
		{ 
			$form = $this->getRequest()->getpost();
			//$checkCode= $this->getDefinedTable(Cost\SeasonalDollarTariffTable::class)->isPresent('ct_head_code',$form['code']);
			// if($checkCode===true):
			// 	$this->flashMessenger()->addMessage("notice^  Code already in use");
			// 	return $this->redirect()->toRoute('cost', array('action'=>'sdtariff'));
			// endif;
		    $data = [
				'name'		 =>$form['name'],
				'fixed_rate' =>$form['fixed'],
				'rate' =>$form['rate'],
				'status' 		 =>1,
				'author' 			 =>$this->_author,
			    'created'			 =>$this->_created,
			    'modified'	    	 =>$this->_modified,
			]; 
		     $data = $this->_safedataObj->rteSafe($data);
			// $this->_dbconnection->beginTransaction(); //***Transaction begins
			$result = $this->getDefinedTable(Cost\CostMasterTable::class)->save($data);
			if($result > 0):
				// $this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^  Tariff added");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			else:
				// $this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to add");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			endif;
		}
		$ViewModel = new ViewModel([
			'ch_code' => $this->getDefinedTable(Cost\CostingCodeTable::class)->getAll(),
		]);
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
	/**
	 * Edit Seasonal tariff in dollar master 
	 */
	public function editcostmasterAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost())
		{ 
			$form = $this->getRequest()->getpost();
		    $data = [
				'id'				 =>$this->_id,
				'name'		 =>$form['name'],
				'rate' =>$form['rate'],
				'fixed_rate' =>$form['fixed'],
				'status' 		 =>1,
				'author' 			 =>$this->_author,
			    'created'			 =>$this->_created,
			    'modified'	    	 =>$this->_modified,
			]; 
		    $data = $this->_safedataObj->rteSafe($data);
			// $this->_dbconnection->beginTransaction(); //***Transaction begins //error
			$result = $this->getDefinedTable(Cost\CostMasterTable::class)->save($data);
			if($result > 0):
				// $this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^  Tariff updated");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			else:
				// $this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to update");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			endif;
		}
		$ViewModel = new ViewModel([
			'ch_code' 			  => $this->getDefinedTable(Cost\CostingCodeTable::class)->getAll(),
			'ch_codeObj' 	      => $this->getDefinedTable(Cost\CostingCodeTable::class),
			'costing'        =>$this->getDefinedTable(Cost\CostMasterTable::class)->get(['id'=>$this->_id])
		]);
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}
/**
	 * update cost master 
	 */
	public function updatecostmasterAction()
	{
		$this->init();
		
		if($this->getRequest()->isPost())
		{ 
			$form = $this->getRequest()->getpost();
		    $data = [
				'id'				 	=>$this->_id,
				'ex_head' 			 	=>$form['ex_head'],
				'ex_sub_head'			=>$form['ex_subhead'],
				'status' 		 		=>1,
			    'modified'	    	 =>$this->_modified,
			]; 
		    $data = $this->_safedataObj->rteSafe($data);
			// $this->_dbconnection->beginTransaction(); //***Transaction begins //error
			$result = $this->getDefinedTable(Cost\CostMasterTable::class)->save($data);
			if($result > 0):
				// $this->_dbconnection->commit();//***Transaction Commits
				$this->flashMessenger()->addMessage("success^  Tariff updated");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			else:
				// $this->_dbconnection->rollback();//***Transaction Rolback
				$this->flashMessenger()->addMessage("error^ Failed to update");
				return $this->redirect()->toRoute('mas', array('action'=>'costmaster'));
			endif;
		}
		$ViewModel = new ViewModel([
			'ch_code' 			  => $this->getDefinedTable(Cost\CostingCodeTable::class)->getAll(),
			'ch_codeObj' 	      => $this->getDefinedTable(Cost\CostingCodeTable::class),
			'costing'        =>$this->getDefinedTable(Cost\CostMasterTable::class)->get(['id'=>$this->_id]),
			'headObj'        =>$this->getDefinedTable(Accounts\HeadTable::class),
			'subhead'        =>$this->getDefinedTable(Accounts\SubheadTable::class)->getAll(),
		]);
	    $ViewModel->setTerminal(True);
	    return $ViewModel;
	}

	public function getSubheadAction()
	{
		$form = $this->getRequest()->getPost();
		$headlId=$form['headId'];
	    $subhead   = $this->getDefinedTable(Accounts\SubheadTable::class)->get(array('sh.head' => $headlId));
		
		$subhead_option = "<option value=''></option>";
		foreach($subhead as $subheads): 
			$subhead_option.="<option value='".$subheads['id']."'>".$subheads['name']."</option>";
		endforeach;
		echo json_encode(array(
				'subhead' => $subhead_option,
		));
		exit;
	}
}
