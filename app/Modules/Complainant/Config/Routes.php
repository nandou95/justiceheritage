<?php

use CodeIgniter\Router\RouteCollection;

/** @var RouteCollection $routes */
$routes->group('portal', ['namespace' => 'Modules\\Complainant\\Controllers', 'filter' => 'complainantAuth'], static function ($routes) {
    $routes->get('/', 'Portal::index');
    $routes->get('complaints', 'Portal::complaints');
    $routes->get('complaints/new', 'Portal::createComplaint');
    $routes->post('complaints/new', 'Portal::createComplaint');
    $routes->get('api/court-jurisdictions', 'Portal::courtJurisdictionOptions');
    $routes->get('api/people', 'Portal::peopleOptions');
    $routes->get('api/complaint-document-types', 'Portal::documentTypes');
    $routes->get('api/complaint-statuses', 'Portal::complaintStatusOptions');
    $routes->get('complaints/(:num)', 'Portal::showComplaint/$1');
    $routes->get(
        'complaints/(:num)/files/(:segment)/(:num)/(:segment)',
        'Portal::complaintFile/$1/$2/$3/$4'
    );
    $routes->get('appeals/provincial', 'Portal::provincialAppeal');
    $routes->post('appeals/provincial', 'Portal::provincialAppeal');
    $routes->get('appeals/regional', 'Portal::regionalAppeal');
    $routes->post('appeals/regional', 'Portal::regionalAppeal');
    $routes->get('ministry', 'Portal::ministry');
    $routes->get('profile', 'Portal::profile');
    $routes->post('profile', 'Portal::profile');
});
