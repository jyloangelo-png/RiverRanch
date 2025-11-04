<?php
require_once __DIR__ . '/../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Alignment;

class ExportExcel {
    /**
     * Export daily arrivals to Excel
     */
    public function exportDailyArrivals($data, $date_from, $date_to) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        // Set title
        $sheet->setTitle('Daily Arrivals');
        
        // Header
        $sheet->setCellValue('A1', APP_NAME);
        $sheet->setCellValue('A2', 'Daily Guest Arrivals Report');
        $sheet->setCellValue('A3', 'Period: ' . date('M d, Y', strtotime($date_from)) . ' to ' . date('M d, Y', strtotime($date_to)));
        
        // Style header
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        
        // Column headers
        $sheet->setCellValue('A5', 'Date');
        $sheet->setCellValue('B5', 'Guest Name');
        $sheet->setCellValue('C5', 'Contact Number');
        $sheet->setCellValue('D5', 'Package');
        $sheet->setCellValue('E5', 'Check-in Time');
        $sheet->setCellValue('F5', 'Check-out Time');
        $sheet->setCellValue('G5', 'Status');
        $sheet->setCellValue('H5', 'Amount');
        
        // Style column headers
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A5:H5')->applyFromArray($headerStyle);
        
        // Data
        $row = 6;
        $total = 0;
        foreach ($data as $record) {
            $sheet->setCellValue('A' . $row, date('M d, Y', strtotime($record['booking_date'])));
            $sheet->setCellValue('B' . $row, $record['full_name']);
            $sheet->setCellValue('C' . $row, $record['contact_number']);
            $sheet->setCellValue('D' . $row, $record['package_name']);
            $sheet->setCellValue('E' . $row, $record['check_in_time'] ?: 'N/A');
            $sheet->setCellValue('F' . $row, $record['check_out_time'] ?: 'N/A');
            $sheet->setCellValue('G' . $row, $record['payment_status']);
            $sheet->setCellValue('H' . $row, $record['amount']);
            
            if ($record['payment_status'] === 'Paid') {
                $total += $record['amount'];
            }
            $row++;
        }
        
        // Total row
        $sheet->setCellValue('G' . $row, 'Total:');
        $sheet->setCellValue('H' . $row, $total);
        $sheet->getStyle('G' . $row . ':H' . $row)->getFont()->setBold(true);
        
        // Auto-size columns
        foreach (range('A', 'H') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        // Download
        $this->downloadExcel($spreadsheet, "Daily_Arrivals_{$date_from}_to_{$date_to}.xlsx");
    }
    
    /**
     * Export collection report to Excel
     */
    public function exportCollectionReport($data, $summary, $date_from, $date_to) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setTitle('Collections');
        
        // Header
        $sheet->setCellValue('A1', APP_NAME);
        $sheet->setCellValue('A2', 'Daily Collection Report');
        $sheet->setCellValue('A3', 'Period: ' . date('M d, Y', strtotime($date_from)) . ' to ' . date('M d, Y', strtotime($date_to)));
        
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        
        // Column headers
        $sheet->setCellValue('A5', 'Date');
        $sheet->setCellValue('B5', 'Payment Method');
        $sheet->setCellValue('C5', 'Transactions');
        $sheet->setCellValue('D5', 'Amount');
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A5:D5')->applyFromArray($headerStyle);
        
        // Data
        $row = 6;
        $grand_total = 0;
        foreach ($data as $record) {
            $sheet->setCellValue('A' . $row, date('M d, Y', strtotime($record['collection_date'])));
            $sheet->setCellValue('B' . $row, $record['payment_method']);
            $sheet->setCellValue('C' . $row, $record['transaction_count']);
            $sheet->setCellValue('D' . $row, $record['total_amount']);
            $grand_total += $record['total_amount'];
            $row++;
        }
        
        // Total row
        $sheet->setCellValue('C' . $row, 'Grand Total:');
        $sheet->setCellValue('D' . $row, $grand_total);
        $sheet->getStyle('C' . $row . ':D' . $row)->getFont()->setBold(true);
        
        // Summary section
        if ($summary) {
            $row += 3;
            $sheet->setCellValue('A' . $row, 'Summary');
            $sheet->getStyle('A' . $row)->getFont()->setBold(true)->setSize(14);
            
            $row++;
            $sheet->setCellValue('A' . $row, 'Total Revenue:');
            $sheet->setCellValue('B' . $row, $summary['total_revenue'] ?? 0);
            
            $row++;
            $sheet->setCellValue('A' . $row, 'Cash:');
            $sheet->setCellValue('B' . $row, $summary['cash_total'] ?? 0);
            
            $row++;
            $sheet->setCellValue('A' . $row, 'GCash:');
            $sheet->setCellValue('B' . $row, $summary['gcash_total'] ?? 0);
            
            $row++;
            $sheet->setCellValue('A' . $row, 'PayMaya:');
            $sheet->setCellValue('B' . $row, $summary['paymaya_total'] ?? 0);
        }
        
        // Auto-size columns
        foreach (range('A', 'D') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $this->downloadExcel($spreadsheet, "Collection_Report_{$date_from}_to_{$date_to}.xlsx");
    }
    
    /**
     * Export frequent guests to Excel
     */
    public function exportFrequentGuests($data, $date_from, $date_to) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setTitle('Frequent Guests');
        
        // Header
        $sheet->setCellValue('A1', APP_NAME);
        $sheet->setCellValue('A2', 'Frequent Guests Report');
        $sheet->setCellValue('A3', 'Period: ' . date('M d, Y', strtotime($date_from)) . ' to ' . date('M d, Y', strtotime($date_to)));
        
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        
        // Column headers
        $sheet->setCellValue('A5', 'Rank');
        $sheet->setCellValue('B5', 'Guest Name');
        $sheet->setCellValue('C5', 'Contact Number');
        $sheet->setCellValue('D5', 'Address');
        $sheet->setCellValue('E5', 'Visits');
        $sheet->setCellValue('F5', 'Total Spent');
        $sheet->setCellValue('G5', 'Last Visit');
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A5:G5')->applyFromArray($headerStyle);
        
        // Data
        $row = 6;
        $rank = 1;
        foreach ($data as $record) {
            $sheet->setCellValue('A' . $row, $rank++);
            $sheet->setCellValue('B' . $row, $record['full_name']);
            $sheet->setCellValue('C' . $row, $record['contact_number']);
            $sheet->setCellValue('D' . $row, $record['address']);
            $sheet->setCellValue('E' . $row, $record['visit_count']);
            $sheet->setCellValue('F' . $row, $record['total_spent']);
            $sheet->setCellValue('G' . $row, date('M d, Y', strtotime($record['last_visit'])));
            $row++;
        }
        
        // Auto-size columns
        foreach (range('A', 'G') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $this->downloadExcel($spreadsheet, "Frequent_Guests_{$date_from}_to_{$date_to}.xlsx");
    }
    
    /**
     * Export booking summary to Excel
     */
    public function exportBookingSummary($data, $date_from, $date_to) {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        
        $sheet->setTitle('Booking Summary');
        
        // Header
        $sheet->setCellValue('A1', APP_NAME);
        $sheet->setCellValue('A2', 'Booking Summary Report');
        $sheet->setCellValue('A3', 'Period: ' . date('M d, Y', strtotime($date_from)) . ' to ' . date('M d, Y', strtotime($date_to)));
        
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(16);
        $sheet->getStyle('A2')->getFont()->setBold(true)->setSize(14);
        
        // Column headers
        $sheet->setCellValue('A5', 'Date');
        $sheet->setCellValue('B5', 'Package');
        $sheet->setCellValue('C5', 'Bookings');
        $sheet->setCellValue('D5', 'Paid');
        $sheet->setCellValue('E5', 'Revenue');
        
        $headerStyle = [
            'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
            'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4CAF50']],
            'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER],
        ];
        $sheet->getStyle('A5:E5')->applyFromArray($headerStyle);
        
        // Data
        $row = 6;
        $total_bookings = 0;
        $total_revenue = 0;
        foreach ($data as $record) {
            $sheet->setCellValue('A' . $row, date('M d, Y', strtotime($record['booking_date'])));
            $sheet->setCellValue('B' . $row, $record['package_name']);
            $sheet->setCellValue('C' . $row, $record['booking_count']);
            $sheet->setCellValue('D' . $row, $record['paid_count']);
            $sheet->setCellValue('E' . $row, $record['total_amount']);
            $total_bookings += $record['booking_count'];
            $total_revenue += $record['total_amount'];
            $row++;
        }
        
        // Total row
        $sheet->setCellValue('B' . $row, 'Total:');
        $sheet->setCellValue('C' . $row, $total_bookings);
        $sheet->setCellValue('E' . $row, $total_revenue);
        $sheet->getStyle('B' . $row . ':E' . $row)->getFont()->setBold(true);
        
        // Auto-size columns
        foreach (range('A', 'E') as $col) {
            $sheet->getColumnDimension($col)->setAutoSize(true);
        }
        
        $this->downloadExcel($spreadsheet, "Booking_Summary_{$date_from}_to_{$date_to}.xlsx");
    }
    
    /**
     * Download Excel file
     */
    private function downloadExcel($spreadsheet, $filename) {
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        
        $writer = new Xlsx($spreadsheet);
        $writer->save('php://output');
        exit;
    }
}
