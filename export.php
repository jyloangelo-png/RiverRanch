<?php
require_once 'config/config.php';
require_once 'classes/Report.php';
require_once 'classes/Booking.php';
require_once 'classes/ExportPDF.php';
require_once 'classes/ExportExcel.php';

requireLogin();

$type = $_GET['type'] ?? '';
$format = $_GET['format'] ?? '';
$date_from = $_GET['date_from'] ?? date('Y-m-01');
$date_to = $_GET['date_to'] ?? date('Y-m-d');

$report = new Report();
$booking = new Booking();

try {
    if ($format === 'pdf') {
        $exporter = new ExportPDF();
        
        switch ($type) {
            case 'arrivals':
                $data = $report->getDailyArrivals($date_from, $date_to);
                $exporter->generateDailyArrivals($data, $date_from, $date_to);
                break;
                
            case 'collections':
                $data = $booking->getDailyCollections($date_from, $date_to);
                $summary = $report->getRevenueSummary($date_from, $date_to);
                $exporter->generateCollectionReport($data, $summary, $date_from, $date_to);
                break;
                
            case 'frequent':
                $data = $report->getFrequentGuests($date_from, $date_to, 50);
                $exporter->generateFrequentGuests($data, $date_from, $date_to);
                break;
                
            case 'summary':
                $data = $booking->getDailySummary($date_from, $date_to);
                $exporter->generateBookingSummary($data, $date_from, $date_to);
                break;
                
            default:
                die('Invalid export type');
        }
    } elseif ($format === 'excel') {
        $exporter = new ExportExcel();
        
        switch ($type) {
            case 'arrivals':
                $data = $report->getDailyArrivals($date_from, $date_to);
                $exporter->exportDailyArrivals($data, $date_from, $date_to);
                break;
                
            case 'collections':
                $data = $booking->getDailyCollections($date_from, $date_to);
                $summary = $report->getRevenueSummary($date_from, $date_to);
                $exporter->exportCollectionReport($data, $summary, $date_from, $date_to);
                break;
                
            case 'frequent':
                $data = $report->getFrequentGuests($date_from, $date_to, 50);
                $exporter->exportFrequentGuests($data, $date_from, $date_to);
                break;
                
            case 'summary':
                $data = $booking->getDailySummary($date_from, $date_to);
                $exporter->exportBookingSummary($data, $date_from, $date_to);
                break;
                
            default:
                die('Invalid export type');
        }
    } else {
        die('Invalid export format');
    }
} catch (Exception $e) {
    error_log('Export error: ' . $e->getMessage());
    die('Export failed. Please try again.');
}
