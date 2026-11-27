<?php
namespace Application\Controller;

use Laminas\Mvc\Controller\AbstractActionController;
use Laminas\View\Model\ViewModel;
use Laminas\View\Renderer\RendererInterface;
use Application\Service\MyTcpdf;



class PrintController extends AbstractActionController
{

    /**
     * @var \TCPDF
     */
    protected $tcpdf;

    /**
     * @var RendererInterface
     */
    protected $renderer;

    public function __construct($tcpdf, $renderer)
    {
       // $this->tcpdf = $tcpdf;
       $tcpdf = new MyTcpdf(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
        $this->renderer = $renderer;
    }

    public function indexAction()
   {
		if($this->getRequest()->isPost()):
			$data = $this->getRequest()->getPost();
		endif;
        //echo '<pre>'; print_r($data['dom']); exit;
        $html= '<style>
		.widget-header{text-align:center}
        ul.list-unstyled{list-style-type:none;}
        li.center{text-align:center;}

        table{width:100%; word-wrap: break-word; padding:5px;}
      th{ font-weight: bold;}
		table.table-bordered, table.table-bordered th, table.table-bordered td {
		  border: 1px solid black;
		  border-collapse: collapse;
		  font-size:12px;
		}
		.bill{font-size:12px;}
        h5{text-align:center;font-size:14px!important;margin:10px;}
        .table-primary{background-color:#d2e1f3;color:#1e293b;border-color:#c0cfe1}
        .table-success{background-color:#d5f0da;color:#1e293b;border-color:#c3dcca}
        .table-info{background-color:#d9ebf9;color:#1e293b;border-color:#c6d8e6}
        .table-warning{background-color:#fde1cd;color:#1e293b;border-color:#e7cfbe}
        .table-danger{background-color:#f7d7d7;color:#1e293b;border-color:#e1c6c7}
        .text-start{text-align:left!important}
        .text-end{text-align:right!important}
        .text-center{text-align:center!important}
        .fs-1{font-size:24px!important}
        .fs-2{font-size:20px!important}
        .fs-3{font-size:16px!important}
        .fs-4{font-size:14px!important}
        .fs-5{font-size:12px!important}
        .fs-6{font-size:11px!important}
        .fw-bold{font-weight:700}

        .text-wrap{white-space:normal!important}
        input{white-space:normal!important}
    </style>' . $data['dom'];
		 // Initialize TCPDF
		//$pdf = $this->tcpdf;
         $pdf = new MyTcpdf(PDF_PAGE_ORIENTATION, PDF_UNIT, PDF_PAGE_FORMAT, true, 'UTF-8', false);
		$pdf->SetTitle($data['title']);
		$pdf->SetFont('times', '', 12, '', false);
		
		$pdf->SetMargins(20, 40, 20); // Increase the values as needed
		$pdf->SetHeaderMargin(5);
		//$pdf->SetFooterMargin(10);
        

		// Language settings
		$lg = [];
		$lg['a_meta_charset'] = 'UTF-8';
		$pdf->setLanguageArray($lg);

		// Add a page with the specified orientation and size
		$pdf->AddPage($data['orentation'], $data['size']);

		// Determine the absolute path to the public folder
		$publicPath = getcwd() . '/public/';

		$pdf->setPrintHeader(true);   // enable header
		//$pdf->Ln(30);
		
		// Write HTML content to the PDF
		$pdf->writeHTML($html, true, false, true, false, '');

		// Output the PDF
		$pdf->Output();
    }
}
