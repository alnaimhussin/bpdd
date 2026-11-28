<?php

namespace Config;

use CodeIgniter\Config\Services;
use CodeIgniter\Router\RouteCollection;

$routes = Services::routes();
$routes->setDefaultNamespace('App\\Controllers');
$routes->setDefaultController('DashboardController');
$routes->setDefaultMethod('index');
$routes->setTranslateURIDashes(false);
$routes->set404Override();
$routes->setAutoRoute(false);

$routes->get('/', static function () {
    return session()->get('bpdd_user')
        ? redirect()->to(site_url('dashboard'))
        : redirect()->to(site_url('login'));
});
$routes->get('health', static fn () => service('response')->setJSON(['status' => 'ok', 'app' => 'BPDD']));
$routes->get('login', 'AuthController::login');
$routes->post('login', 'AuthController::attempt');
// Public, anonymous access to tables published as public
$routes->get('published-tables', 'PublicTablesController::index');
$routes->get('published-tables/(:num)', 'PublicTablesController::show/$1');
$routes->get('published-tables/(:num)/download.csv', 'PublicTablesController::download/$1');
$routes->get('published-tables/(:num)/report.pdf', 'PublicTablesController::report/$1');
$routes->get('published-observations', 'PublicObservationsController::index');
$routes->get('published-observations/(:num)', 'PublicObservationsController::show/$1');

$routes->group('', ['filter' => 'auth'], static function (RouteCollection $routes): void {
    $routes->post('logout', 'AuthController::logout');
    $routes->get('dashboard', 'DashboardController::index');
  $routes->get('presentation', 'PresentationController::index');
  $routes->get('user-guide', 'GuideController::index');
    $routes->get('account/password', 'AuthController::changePassword');
    $routes->post('account/password', 'AuthController::savePassword');
    $routes->get('projects', 'ProjectController::index');
    $routes->get('projects/new', 'ProjectController::create');
    $routes->post('projects', 'ProjectController::store');
    $routes->get('projects/(:num)', 'ProjectController::show/$1');
    $routes->get('projects/(:num)/edit', 'ProjectController::edit/$1');
    $routes->post('projects/(:num)/update', 'ProjectController::update/$1');
    $routes->post('projects/(:num)/documents', 'SourceDocumentController::uploadForProject/$1');

    $routes->get('observations', 'ObservationsController::index');
    $routes->get('data', 'DataController::index');
    $routes->get('data/template.csv', 'DataController::template');
    $routes->post('data/import', 'DataController::importCsv');
    $routes->get('data/import/results', 'DataController::importResults');
    $routes->get('data/import/errors.csv', 'DataController::errorsCsv');
    $routes->get('data/export.csv', 'DataController::exportCsv');
    $submitRoles = 'role:system_administrator,ppdo_administrator,office_submitter,office_data_steward';
    $routes->get('observations/new', 'ObservationsController::new', ['filter' => $submitRoles]);
    $routes->post('observations', 'ObservationsController::create', ['filter' => $submitRoles]);
    $routes->get('observations/(:num)/edit', 'ObservationsController::edit/$1', ['filter' => $submitRoles]);
    $routes->post('observations/(:num)/update', 'ObservationsController::update/$1', ['filter' => $submitRoles]);
    $routes->get('observations/(:num)', 'ObservationsController::show/$1');
    $routes->get('observations/(:num)/report.pdf', 'ObservationsController::report/$1');
    $routes->post('observations/(:num)/submit', 'ObservationsController::submit/$1');
    $routes->post('observations/(:num)/review', 'ObservationsController::review/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer']);
    $routes->post('observations/(:num)/approve', 'ObservationsController::approve/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_approver']);
    $routes->post('observations/(:num)/documents', 'SourceDocumentController::upload/$1');
    $routes->post('submissions/(:num)/documents', 'SourceDocumentController::uploadForSubmission/$1');
    $routes->get('documents/(:num)/download', 'SourceDocumentController::download/$1');
    $routes->post('documents/(:num)/delete', 'SourceDocumentController::delete/$1');
    $routes->get('admin/catalog', 'CatalogController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('admin/tags', 'TagController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('admin/geo-map', 'GeoController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/geo-map/import', 'GeoController::import', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/geo-map/units', 'GeoController::create', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('admin/geo-map/units.geojson', 'GeoController::unitsGeoJson', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('admin/geo-map/template.csv', 'GeoController::template', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('data-dashboard', 'DataDashboardController::index', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('data-dashboard/chart', 'DataDashboardController::chartData', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('summary-report', 'SummaryReportController::index', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('summary-report.pdf', 'SummaryReportController::pdf', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('submission-progress', 'SubmissionProgressController::index', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('submission-progress.csv', 'SubmissionProgressController::csv', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver']);
  $routes->get('admin/table-report', 'TableReportController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('admin/table-report.csv', 'TableReportController::csv', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('admin/table-report/print', 'TableReportController::printable', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('admin/table-report/print-maps', 'TableReportController::printMaps', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('admin/maps', 'MapController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->post('admin/maps', 'MapController::store', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->post('admin/maps/(:num)/update', 'MapController::update/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->post('admin/maps/(:num)/delete', 'MapController::delete/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
  $routes->get('admin/maps/(:num)/image', 'MapController::image/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('restricted-data', 'RestrictedDataController::index', ['filter' => 'role:system_administrator,data_protection_officer']);
    $routes->get('admin/audit', 'AuditController::index', ['filter' => 'role:system_administrator,data_protection_officer']);
    $routes->get('admin/mail', 'MailController::index', ['filter' => 'role:system_administrator']);
    $routes->get('admin/mail/settings', 'MailSettingsController::index', ['filter' => 'role:system_administrator']);
    $routes->post('admin/mail/settings', 'MailSettingsController::save', ['filter' => 'role:system_administrator']);
    $routes->post('admin/mail/settings/test', 'MailSettingsController::test', ['filter' => 'role:system_administrator']);
    $routes->post('admin/mail/(:num)/resend', 'MailController::resend/$1', ['filter' => 'role:system_administrator']);
    $routes->get('admin/backups', 'BackupController::index', ['filter' => 'role:system_administrator']);
    $routes->post('admin/backups/create', 'BackupController::create', ['filter' => 'role:system_administrator']);
    $routes->get('admin/backups/(:segment)/download', 'BackupController::download/$1', ['filter' => 'role:system_administrator']);
    $routes->post('admin/backups/(:segment)/delete', 'BackupController::delete/$1', ['filter' => 'role:system_administrator']);
    $routes->get('restricted-data/observations.csv', 'RestrictedDataController::observationsCsv', ['filter' => 'role:system_administrator,data_protection_officer']);
    $routes->get('export-approvals', 'ExportApprovalController::index');
    $routes->post('export-approvals', 'ExportApprovalController::store');
    $routes->post('export-approvals/(:num)/decide', 'ExportApprovalController::decide/$1', ['filter' => 'role:system_administrator,data_protection_officer']);
    $routes->post('admin/tags', 'TagController::create', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/tags/(:num)/update', 'TagController::update/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/tags/(:num)/delete', 'TagController::delete/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/tags/assign', 'TagController::assign', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/offices', 'CatalogController::createOffice', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/indicators', 'CatalogController::createIndicator', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/sub-sectors', 'CatalogController::createSubSector', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/assignments', 'CatalogController::assignIndicator', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/periods', 'CatalogController::createPeriod', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/geographies', 'CatalogController::createGeography', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->get('admin/users', 'UserController::index', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/users', 'UserController::store', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/users/(:num)/password', 'UserController::password/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/users/(:num)/update', 'UserController::update/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);
    $routes->post('admin/users/(:num)/toggle', 'UserController::toggle/$1', ['filter' => 'role:system_administrator,ppdo_administrator']);

    // Data tables that offices fill (CSV template -> check -> save)
    $routes->get('data-forms', 'DataFormController::index', ['filter' => $submitRoles]);
    $routes->get('data-forms/(:num)', 'DataFormController::show/$1', ['filter' => $submitRoles]);
    $routes->get('data-forms/(:num)/template', 'DataFormController::template/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/check', 'DataFormController::check/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/commit', 'DataFormController::commit/$1', ['filter' => $submitRoles]);
    $routes->get('data-forms/(:num)/export', 'DataFormController::export/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/clear', 'DataFormController::clear/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/submit', 'DataFormController::submit/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/source', 'DataFormController::saveSource/$1', ['filter' => $submitRoles]);
    $routes->get('data-forms/(:num)/map', 'DataFormController::mapForm/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/map', 'DataFormController::mapSave/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/rows', 'DataFormController::addRow/$1', ['filter' => $submitRoles]);
    $routes->post('data-forms/(:num)/rows/(:num)/delete', 'DataFormController::deleteRow/$1/$2', ['filter' => $submitRoles]);

    // Published tables (read-only, classification enforced in the controller)
    $routes->get('data-tables', 'DataFormReadController::index');
    $routes->get('data-tables/(:num)', 'DataFormReadController::show/$1');
    $routes->get('data-tables/(:num)/download.csv', 'DataFormReadController::download/$1');
    $routes->get('data-tables/(:num)/report.pdf', 'DataFormReadController::report/$1');
  $routes->get('data-tables/(:num)/print', 'DataFormReadController::printable/$1');

    // Data reviews (PPDO): queue, validate, return, publish
    $reviewRoles = 'role:system_administrator,ppdo_administrator,ppdo_reviewer,ppdo_approver';
    $routes->get('data-forms/review', 'DataFormReviewController::index', ['filter' => $reviewRoles]);
    $routes->get('data-forms/review/(:num)', 'DataFormReviewController::show/$1', ['filter' => $reviewRoles]);
    $routes->post('data-forms/review/(:num)/validate', 'DataFormReviewController::validateSubmission/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer']);
    $routes->post('data-forms/review/(:num)/return', 'DataFormReviewController::returnForCorrection/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_reviewer']);
    $routes->post('data-forms/review/(:num)/publish', 'DataFormReviewController::publish/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_approver']);
$routes->post('data-forms/review/(:num)/sync-linked', 'DataFormReviewController::syncLinked/$1', ['filter' => 'role:system_administrator,ppdo_administrator,ppdo_approver']);

    // The table register and its questions (administrators)
    $routes->group('admin/data-forms', ['filter' => 'role:system_administrator,ppdo_administrator'], static function (RouteCollection $routes): void {
        $routes->get('/', 'DataFormAdminController::index');
        $routes->get('new', 'DataFormAdminController::create');
        $routes->post('/', 'DataFormAdminController::save');
        $routes->get('(:num)', 'DataFormAdminController::show/$1');
        $routes->get('(:num)/edit', 'DataFormAdminController::edit/$1');
        $routes->post('(:num)/update', 'DataFormAdminController::update/$1');
        $routes->post('(:num)/delete', 'DataFormAdminController::delete/$1');
        $routes->get('(:num)/questions', 'DataFormAdminController::columns/$1');
        $routes->post('(:num)/questions', 'DataFormAdminController::saveColumns/$1');
        $routes->post('(:num)/questions/paste', 'DataFormAdminController::pasteColumns/$1');
    });
});
