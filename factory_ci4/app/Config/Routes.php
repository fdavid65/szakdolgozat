<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */
$routes->get('/', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('dashboard', 'Dashboard::index', ['filter' => 'auth']);
$routes->get('dashboard/printers/live', 'Dashboard::printersLive', ['filter' => 'auth']);
$routes->get('dashboard/orders/live', 'Dashboard::ordersLive', ['filter' => 'auth']);
$routes->get('dashboard/system-connections/live', 'Dashboard::systemConnectionsLive', ['filter' => 'auth']);
$routes->group('orders', ['filter' => 'auth'], static function ($routes) {
	$routes->get('/', 'Orders::index');
	$routes->get('sync', 'Orders::sync');
	$routes->get('(:num)/production-job-preview', 'Orders::productionJobPreview/$1');
	$routes->post('(:num)/production-job', 'Orders::createProductionJob/$1');
});
$routes->get('jobs', 'Production::index', ['filter' => 'auth']);
$routes->post('jobs/retry-assignment', 'Production::retryAssignment', ['filter' => 'auth']);
$routes->get('jobs/job/(:num)/evaluation', 'Production::evaluateJob/$1', ['filter' => 'auth']);
$routes->post('jobs/dispatch/(:num)', 'Production::dispatchJob/$1', ['filter' => 'auth']);
$routes->post('jobs/status/(:num)', 'Production::changeStatus/$1', ['filter' => 'auth']);
$routes->get('quality-checks', 'Production::qualityChecks', ['filter' => 'auth']);
$routes->get('quality-checks/queue', 'Production::queue', ['filter' => 'auth']);
$routes->post('quality-checks/check/(:num)', 'Production::checkItem', ['filter' => 'auth']);
$routes->post('quality-checks/store', 'Production::saveQualityCheck', ['filter' => 'auth']);
$routes->post('quality-checks/delete/(:num)', 'Production::deleteQualityCheck/$1', ['filter' => 'auth']);
$routes->get('printers', 'Printers::index', ['filter' => 'auth']);
$routes->get('inventory', 'Inventory::index', ['filter' => 'auth']);
$routes->get('inventory/create', 'Inventory::create', ['filter' => 'auth']);
$routes->post('inventory/store', 'Inventory::store', ['filter' => 'auth']);
$routes->get('inventory/edit/(:num)', 'Inventory::edit/$1', ['filter' => 'auth']);
$routes->post('inventory/update/(:num)', 'Inventory::update/$1', ['filter' => 'auth']);
$routes->get('inventory/delete/(:num)', 'Inventory::delete/$1', ['filter' => 'auth']);

$routes->get('inventory-locations', 'Inventory::locations', ['filter' => 'auth']);
$routes->get('inventory-locations/create', 'Inventory::locationCreate', ['filter' => 'auth']);
$routes->post('inventory-locations/store', 'Inventory::locationStore', ['filter' => 'auth']);
$routes->get('inventory-locations/edit/(:num)', 'Inventory::locationEdit/$1', ['filter' => 'auth']);
$routes->post('inventory-locations/update/(:num)', 'Inventory::locationUpdate/$1', ['filter' => 'auth']);
$routes->get('inventory-locations/delete/(:num)', 'Inventory::locationDelete/$1', ['filter' => 'auth']);

$routes->get('materials', 'FilamentController::materialsIndex', ['filter' => 'auth']);
$routes->get('materials/create', 'FilamentController::materialsCreate', ['filter' => 'auth']);
$routes->get('materials/edit/(:num)', 'FilamentController::materialsEdit/$1', ['filter' => 'auth']);
$routes->post('materials/save', 'FilamentController::materialsSave', ['filter' => 'auth']);
$routes->post('materials/delete', 'FilamentController::materialsDelete', ['filter' => 'auth']);
$routes->get('spools', 'SpoolController::index', ['filter' => 'auth']);
$routes->get('spools/create', 'SpoolController::create', ['filter' => 'auth']);
$routes->post('spools/store', 'SpoolController::store', ['filter' => 'auth']);
$routes->get('spools/edit/(:num)', 'SpoolController::edit/$1', ['filter' => 'auth']);
$routes->post('spools/update/(:num)', 'SpoolController::update/$1', ['filter' => 'auth']);
$routes->post('spools/delete/(:num)', 'SpoolController::delete/$1', ['filter' => 'auth']);
$routes->get('filament/locations', 'FilamentController::locations', ['filter' => 'auth']);

$routes->get('products', 'ProductController::index', ['filter' => 'auth']);
$routes->get('products/sync', 'ProductController::sync', ['filter' => 'auth']);
$routes->get('products/details/(:num)', 'ProductController::details/$1', ['filter' => 'auth']);
$routes->get('products/eligibility/(:num)', 'ProductController::getEligibilityData/$1', ['filter' => 'auth']);
$routes->post('products/dispatch-print', 'ProductController::dispatchPrintJob', ['filter' => 'auth']);
$routes->group('production-specs', ['filter' => 'auth'], static function ($routes) {
	$routes->get('/', 'ProductionSpecController::index');
	$routes->get('create/(:num)', 'ProductionSpecController::create/$1');
	$routes->post('store', 'ProductionSpecController::store');
	$routes->get('edit/(:num)', 'ProductionSpecController::edit/$1');
	$routes->post('update/(:num)', 'ProductionSpecController::update/$1');
});

$routes->get('login', 'Auth::login');
$routes->post('login', 'Auth::attempt');
$routes->get('logout', 'Auth::logout');

$routes->group('dev', ['filter' => ['auth', 'admin']], static function ($routes) {
	$routes->get('test-order', 'Dev\TestOrderController::index');
	$routes->post('test-order', 'Dev\TestOrderController::store');
});

$routes->get('printers/create', 'Printers::create', ['filter' => 'auth']);
$routes->post('printers/store', 'Printers::store', ['filter' => 'auth']);
$routes->get('printers/edit/(:num)', 'Printers::edit/$1', ['filter' => 'auth']);
$routes->post('printers/update/(:num)', 'Printers::update/$1', ['filter' => 'auth']);
$routes->get('printers/delete/(:num)', 'Printers::delete/$1', ['filter' => 'auth']);
$routes->get('printer/state/(:any)', 'PrinterController::state/$1', ['filter' => 'auth']);
$routes->post('printer/pause/(:any)', 'Printers::pause/$1', ['filter' => 'auth']);
$routes->post('printer/resume/(:any)', 'Printers::resume/$1', ['filter' => 'auth']);
$routes->post('printer/stop/(:any)', 'Printers::stop/$1', ['filter' => 'auth']);
$routes->post('fleet/action', 'FleetController::executeAction', ['filter' => 'auth']);

$routes->group('users', ['filter' => ['auth', 'admin']], static function ($routes) {
	$routes->get('/', 'Users::index');
	$routes->get('create', 'Users::create');
	$routes->post('store', 'Users::store');
	$routes->get('edit/(:num)', 'Users::edit/$1');
	$routes->post('update/(:num)', 'Users::update/$1');
	$routes->get('delete/(:num)', 'Users::delete/$1');
});

$routes->get('profile', 'Users::profile', ['filter' => 'auth']);
$routes->post('profile', 'Users::updateProfile', ['filter' => 'auth']);

$routes->get('events', 'Events::index', ['filter' => ['auth', 'admin']]);

$routes->group('cameras', ['filter' => 'auth'], static function ($routes) {
	$routes->get('/', 'PrinterCameras::index');
	$routes->get('live-status', 'PrinterCameras::liveStatus');
	$routes->get('create', 'PrinterCameras::create');
	$routes->post('store', 'PrinterCameras::store');
	$routes->get('edit/(:num)', 'PrinterCameras::edit/$1');
	$routes->post('update/(:num)', 'PrinterCameras::update/$1');
	$routes->get('delete/(:num)', 'PrinterCameras::delete/$1');
});
$routes->get('proxy/camera/internal/(:segment)', 'CameraProxy::streamInternal/$1', ['filter' => 'auth']);
$routes->get('proxy/camera/external/(:segment)', 'CameraProxy::streamExternal/$1', ['filter' => 'auth']);

$routes->post('api/orders/webhook', '\\App\\Controllers\\Api\\OrderWebhook::handle');
$routes->post('api/products/webhook', '\\App\\Controllers\\Api\\ProductWebhook::handle');
$routes->post('orders', '\\App\\Controllers\\Api\\OrderWebhook::handle');
$routes->get('api/internal/orders/status', 'Orders::statusApi', ['filter' => 'auth']);
$routes->get('api/internal/orders/details/(:num)', 'Orders::details/$1', ['filter' => 'auth']);
$routes->get('api/printers', 'Api\\PrinterApi::index');
$routes->get('api/cameras', 'Api\\CameraController::index');
$routes->get('api/cameras/(:num)', 'Api\\CameraController::show/$1');
$routes->post('api/cameras/stream-event', 'Api\\CameraController::logStreamEvent');
