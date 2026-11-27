$dashboardchart_id = $form['dashboardchart_id'];
$chart = $form['chart'];
$chart_width = $form['chart_width'];
$order = $form['order'];
$delete_rows = $this->getDefinedTable(Setup\DashboardChartTable::class)->getNotIn($dashboardchart_id, array('dashboard' => $result));

for($i=0; $i < sizeof($chart); $i++):
if(isset($chart[$i]) && sizeof($chart[$i]) > 0):
if($dashboardchart_id[$i]>0):
//do Update
$chart_data = array(
'id'           => $dashboardchart_id[$i],
'dashboard'    => $result,
'chart'        => $chart[$i],
'chart_width'  => $chart_width[$i],
'order'        => $order[$i],
'author'       => $this->_author,
'modified'     => $this->_modified
);
else:
//do Insert
$chart_data = array(
'dashboard'    => $result,
'chart'        => $chart[$i],
'chart_width'  => $chart_width[$i],
'order'        => $order[$i],
'author'       => $this->_author,
'created'      => $this->_created,
'modified'     => $this->_modified
);
endif;
$chart_data = $this->_safedataObj->rteSafe($chart_data);
$chart_result = $this->getDefinedTable(Setup\DashboardChartTable::class)->save($chart_data);
if($chart_result<=0):
$this->_connection->rollback();
$this->flashMessenger()->addMessage("error^ Failed to save chart for dashboard.");
endif;
endif;
endfor;

foreach($delete_rows as $delete_row):
$this->getDefinedTable(Setup\DashboardChartTable::class)->remove($delete_row['id']);
endforeach;




