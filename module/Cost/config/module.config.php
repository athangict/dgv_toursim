<?php
namespace Cost;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(
			'mas' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/mas[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\CostingmasterController::class,
						'action'        => 'costmaster',
					),
				),
			),
	
			'cost' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/cost[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\TourcostingController::class,
						'action'        => 'costing',
					),
				),
			),
			'profit' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/profit[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\ProfitController::class,
						'action'        => 'profit',
					),
				),
			),
		),
	),	
	'view_manager' => array(
        'template_path_stack' => array(
            'cost'=>__DIR__ . '/../view/',
        ),
		'display_exceptions' => true,
    ),
);