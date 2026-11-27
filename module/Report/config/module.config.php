<?php
namespace Report;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(
			'report' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/report[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\TourreportController::class,
						'action'        => 'groupreport',
					),
				),
			),
			
		),
	),	
	'view_manager' => array(
        'template_path_stack' => array(
            'accounts'=>__DIR__ . '/../view/',
        ),
		'display_exceptions' => true,
    ),
);