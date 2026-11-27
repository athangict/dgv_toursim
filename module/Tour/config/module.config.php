<?php
namespace Tour;

use Laminas\Router\Http\Segment;

return array(
    'router' => array(
        'routes' => array(
			'iti' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/iti[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\ItineraryController::class,
						'action'        => 'package',
					),
				),
			),	
					
			'tour' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/tour[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\TouristController::class,
						'action'        => 'ongoing',
					),
				),
			),	
					
			'hotel' => array(
				'type'    => 'Segment',
				'options' => array(
					'route'    => '/hotel[/:action[/:id]]',
					'constraints' => array(
								'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
								'id'     	 => '[a-zA-Z0-9_-]*',
							),
					'defaults' => array(
						'controller' => Controller\HotelController::class,
						'action'        => 'index',
					),
				),
			),	
        	'exe' => array(
        			'type'    => 'Segment',
        			'options' => array(
        					'route'    => '/exe[/:action[/:id]]',
        					'constraints' => array(
        							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
        					),
        					'defaults' => array(
        							'controller'    => Controller\ExecutiveController::class,
        							'action'        => 'index',
        					),
        			),
        	),
			'flight' => array(
        			'type'    => 'Segment',
        			'options' => array(
        					'route'    => '/flight[/:action[/:id]]',
        					'constraints' => array(
        							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
        					),
        					'defaults' => array(
        							'controller'    => Controller\FlightController::class,
        							'action'        => 'index',
        					),
        			),
        	),
			'visa' => array(
        			'type'    => 'Segment',
        			'options' => array(
        					'route'    => '/visa[/:action[/:id]]',
        					'constraints' => array(
        							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
        					),
        					'defaults' => array(
        							'controller' => Controller\VisaController::class,
        							'action'        => 'index',
        					),
        			),
        	),
            'trans' => array(
        			'type'    => 'Segment',
        			'options' => array(
        					'route'    => '/trans[/:action[/:id]]',
        					'constraints' => array(
        							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
        					),
        					'defaults' => array(
        							'controller' => Controller\TransportController::class,
        							'action'        => 'index',
        					),
        			),
        	),
			 'misc' => array(
        			'type'    => 'Segment',
        			'options' => array(
        					'route'    => '/misc[/:action[/:id]]',
        					'constraints' => array(
        							'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
									'id'     	 => '[a-zA-Z0-9_-]*',
        					),
        					'defaults' => array(
        							'controller' => Controller\MiscelleneousController::class,
        							'action'        => 'index',
        					),
        			),
        	),
            'trek' => array(
                'type'    => 'Segment',
                'options' => array(
                        'route'    => '/trek[/:action[/:id]]',
                        'constraints' => array(
                                'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'id'     	 => '[a-zA-Z0-9_-]*',
                        ),
                        'defaults' => array(
                                'controller' => Controller\TrekController::class,
                                'action'        => 'trek',
                        ),
                ),
            ),
			'target' => array(
                'type'    => 'Segment',
                'options' => array(
                        'route'    => '/target[/:action[/:id]]',
                        'constraints' => array(
                                'action'     => '[a-zA-Z][a-zA-Z0-9_-]*',
                                'id'     	 => '[a-zA-Z0-9_-]*',
                        ),
                        'defaults' => array(
                                'controller' => Controller\TargetController::class,
                                'action'        => 'index',
                        ),
                ),
            ),
		),
	),	
	'view_manager' => array(
        'template_path_stack' => array(
            'tour'=>__DIR__ . '/../view/',
        ),
		'display_exceptions' => true,
    ),
);