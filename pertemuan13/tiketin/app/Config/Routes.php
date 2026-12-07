<?php

use CodeIgniter\Router\RouteCollection;

/**
 * @var RouteCollection $routes
 */

// Publik
$routes->get('/', 'HomeController::index');
$routes->get('events', 'EventController::index');
$routes->get('events/(:segment)', 'EventController::show/$1');

// Autentikasi (bawaan StarterPanel, disesuaikan)
$routes->get('login', 'Auth::index');
$routes->post('login', 'Auth::login');
$routes->get('register', 'Auth::register');
$routes->post('register', 'Auth::registration');
$routes->get('logout', 'Auth::logout');

// Webhook pembayaran: tanpa sesi dan tanpa CSRF, diverifikasi dengan signature.
$routes->post('webhooks/midtrans', 'PaymentController::webhook');

// Semua peran yang sudah login
$routes->group('', ['filter' => 'isLoggedIn'], static function ($routes) {
    $routes->get('dashboard', 'DashboardController::index');
    $routes->get('profile', 'ProfileController::index');
    $routes->post('profile', 'ProfileController::update');
    $routes->post('profile/password', 'ProfileController::password');
});

// Customer
$routes->group('', ['filter' => ['isLoggedIn', 'role:customer']], static function ($routes) {
    $routes->get('checkout/(:segment)', 'CheckoutController::show/$1');
    $routes->post('checkout/(:segment)', 'CheckoutController::store/$1');

    $routes->get('my-bookings', 'BookingController::index');
    $routes->get('my-bookings/(:segment)', 'BookingController::show/$1');
    $routes->post('my-bookings/(:segment)/pay', 'PaymentController::pay/$1');
    $routes->post('my-bookings/(:segment)/sync', 'PaymentController::sync/$1');
    $routes->post('my-bookings/(:segment)/simulate', 'PaymentController::simulate/$1');
    $routes->post('my-bookings/(:segment)/cancel', 'BookingController::cancel/$1');
    $routes->post('my-bookings/(:segment)/issue', 'BookingController::retryIssue/$1');

    $routes->get('my-tickets', 'TicketController::index');
    $routes->get('my-tickets/(:segment)/pdf', 'TicketController::pdf/$1');
    $routes->get('my-tickets/booking/(:segment)/pdf', 'TicketController::bookingPdf/$1');
});

// Super Admin dan Organizer: acara, transaksi, peserta, laporan
$routes->group('', ['filter' => ['isLoggedIn', 'role:admin,organizer']], static function ($routes) {
    $routes->get('manage-events', 'ManageEventController::index');
    $routes->get('manage-events/new', 'ManageEventController::create');
    $routes->post('manage-events', 'ManageEventController::store');
    $routes->get('manage-events/(:num)', 'ManageEventController::show/$1');
    $routes->get('manage-events/(:num)/edit', 'ManageEventController::edit/$1');
    $routes->post('manage-events/(:num)', 'ManageEventController::update/$1');
    $routes->post('manage-events/(:num)/status', 'ManageEventController::status/$1');

    $routes->post('manage-events/(:num)/tickets', 'TicketCategoryController::store/$1');
    $routes->post('manage-events/(:num)/tickets/(:num)', 'TicketCategoryController::update/$1/$2');

    $routes->post('manage-events/(:num)/officers', 'OfficerAssignmentController::store/$1');
    $routes->post('manage-events/(:num)/officers/(:num)/delete', 'OfficerAssignmentController::delete/$1/$2');

    $routes->get('transactions', 'TransactionController::index');
    $routes->get('transactions/(:segment)', 'TransactionController::show/$1');
    $routes->get('attendees', 'TransactionController::attendees');

    $routes->get('reports', 'ReportController::index');
    $routes->get('reports/export/(:segment)/(:segment)', 'ReportController::export/$1/$2');
});

// Ticket Officer
$routes->group('checkin', ['filter' => ['isLoggedIn', 'role:officer']], static function ($routes) {
    $routes->get('/', 'CheckinController::index');
    $routes->get('(:num)', 'CheckinController::scanner/$1');
    $routes->post('(:num)/validate', 'CheckinController::validateTicket/$1');
    $routes->get('(:num)/history', 'CheckinController::history/$1');
});

// Super Admin
$routes->group('', ['filter' => ['isLoggedIn', 'role:admin']], static function ($routes) {
    $routes->get('users', 'UserController::index');
    $routes->post('users', 'UserController::store');
    $routes->post('users/(:num)', 'UserController::update/$1');

    $routes->get('event-categories', 'EventCategoryController::index');
    $routes->post('event-categories', 'EventCategoryController::store');
    $routes->post('event-categories/(:num)', 'EventCategoryController::update/$1');

    $routes->get('payment-reviews', 'PaymentReviewController::index');
    $routes->post('payment-reviews/(:num)', 'PaymentReviewController::resolve/$1');
});
