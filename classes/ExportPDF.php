<?php
require_once __DIR__ . '/../vendor/autoload.php';

use Dompdf\Dompdf;
use Dompdf\Options;

class ExportPDF {
    private $dompdf;
    
    public function __construct() {
        $options = new Options();
        $options->set('isHtml5ParserEnabled', true);
        $options->set('isRemoteEnabled', true);
        $this->dompdf = new Dompdf($options);
    }
    
    /**
     * Generate daily arrivals report PDF
     */
    public function generateDailyArrivals($data, $date_from, $date_to) {
        $html = $this->getDailyArrivalsHTML($data, $date_from, $date_to);
        $this->generatePDF($html, "Daily_Arrivals_Report_{$date_from}_to_{$date_to}.pdf");
    }
    
    /**
     * Generate collection report PDF
     */
    public function generateCollectionReport($data, $summary, $date_from, $date_to) {
        $html = $this->getCollectionReportHTML($data, $summary, $date_from, $date_to);
        $this->generatePDF($html, "Collection_Report_{$date_from}_to_{$date_to}.pdf");
    }
    
    /**
     * Generate frequent guests report PDF
     */
    public function generateFrequentGuests($data, $date_from, $date_to) {
        $html = $this->getFrequentGuestsHTML($data, $date_from, $date_to);
        $this->generatePDF($html, "Frequent_Guests_Report_{$date_from}_to_{$date_to}.pdf");
    }
    
    /**
     * Generate booking summary PDF
     */
    public function generateBookingSummary($data, $date_from, $date_to) {
        $html = $this->getBookingSummaryHTML($data, $date_from, $date_to);
        $this->generatePDF($html, "Booking_Summary_{$date_from}_to_{$date_to}.pdf");
    }
    
    /**
     * Generate PDF
     */
    private function generatePDF($html, $filename) {
        $this->dompdf->loadHtml($html);
        $this->dompdf->setPaper('A4', 'portrait');
        $this->dompdf->render();
        $this->dompdf->stream($filename, ['Attachment' => true]);
    }
    
    /**
     * Get daily arrivals HTML
     */
    private function getDailyArrivalsHTML($data, $date_from, $date_to) {
        $html = $this->getHeaderHTML("Daily Guest Arrivals Report", $date_from, $date_to);
        
        $html .= '<table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Guest Name</th>
                    <th>Contact</th>
                    <th>Package</th>
                    <th>Check-in</th>
                    <th>Status</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>';
        
        $total = 0;
        foreach ($data as $row) {
            $html .= '<tr>
                <td>' . date('M d, Y', strtotime($row['booking_date'])) . '</td>
                <td>' . htmlspecialchars($row['full_name']) . '</td>
                <td>' . htmlspecialchars($row['contact_number']) . '</td>
                <td>' . htmlspecialchars($row['package_name']) . '</td>
                <td>' . ($row['check_in_time'] ?: 'N/A') . '</td>
                <td>' . $row['payment_status'] . '</td>
                <td>₱' . number_format($row['amount'], 2) . '</td>
            </tr>';
            if ($row['payment_status'] === 'Paid') {
                $total += $row['amount'];
            }
        }
        
        $html .= '</tbody>
            <tfoot>
                <tr>
                    <td colspan="6" style="text-align: right;"><strong>Total Paid:</strong></td>
                    <td><strong>₱' . number_format($total, 2) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
        
        $html .= $this->getFooterHTML();
        return $html;
    }
    
    /**
     * Get collection report HTML
     */
    private function getCollectionReportHTML($data, $summary, $date_from, $date_to) {
        $html = $this->getHeaderHTML("Daily Collection Report", $date_from, $date_to);
        
        $html .= '<table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Payment Method</th>
                    <th>Transactions</th>
                    <th>Amount</th>
                </tr>
            </thead>
            <tbody>';
        
        $grand_total = 0;
        foreach ($data as $row) {
            $html .= '<tr>
                <td>' . date('M d, Y', strtotime($row['collection_date'])) . '</td>
                <td>' . $row['payment_method'] . '</td>
                <td>' . $row['transaction_count'] . '</td>
                <td>₱' . number_format($row['total_amount'], 2) . '</td>
            </tr>';
            $grand_total += $row['total_amount'];
        }
        
        $html .= '</tbody>
            <tfoot>
                <tr>
                    <td colspan="3" style="text-align: right;"><strong>Grand Total:</strong></td>
                    <td><strong>₱' . number_format($grand_total, 2) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
        
        if ($summary) {
            $html .= '<div style="margin-top: 30px;">
                <h3>Summary</h3>
                <p><strong>Total Revenue:</strong> ₱' . number_format($summary['total_revenue'] ?? 0, 2) . '</p>
                <p><strong>Cash:</strong> ₱' . number_format($summary['cash_total'] ?? 0, 2) . '</p>
                <p><strong>GCash:</strong> ₱' . number_format($summary['gcash_total'] ?? 0, 2) . '</p>
                <p><strong>PayMaya:</strong> ₱' . number_format($summary['paymaya_total'] ?? 0, 2) . '</p>
            </div>';
        }
        
        $html .= $this->getFooterHTML();
        return $html;
    }
    
    /**
     * Get frequent guests HTML
     */
    private function getFrequentGuestsHTML($data, $date_from, $date_to) {
        $html = $this->getHeaderHTML("Frequent Guests Report", $date_from, $date_to);
        
        $html .= '<table>
            <thead>
                <tr>
                    <th>#</th>
                    <th>Guest Name</th>
                    <th>Contact</th>
                    <th>Visits</th>
                    <th>Total Spent</th>
                    <th>Last Visit</th>
                </tr>
            </thead>
            <tbody>';
        
        $rank = 1;
        foreach ($data as $row) {
            $html .= '<tr>
                <td>' . $rank++ . '</td>
                <td>' . htmlspecialchars($row['full_name']) . '</td>
                <td>' . htmlspecialchars($row['contact_number']) . '</td>
                <td>' . $row['visit_count'] . '</td>
                <td>₱' . number_format($row['total_spent'], 2) . '</td>
                <td>' . date('M d, Y', strtotime($row['last_visit'])) . '</td>
            </tr>';
        }
        
        $html .= '</tbody></table>';
        $html .= $this->getFooterHTML();
        return $html;
    }
    
    /**
     * Get booking summary HTML
     */
    private function getBookingSummaryHTML($data, $date_from, $date_to) {
        $html = $this->getHeaderHTML("Booking Summary Report", $date_from, $date_to);
        
        $html .= '<table>
            <thead>
                <tr>
                    <th>Date</th>
                    <th>Package</th>
                    <th>Bookings</th>
                    <th>Paid</th>
                    <th>Revenue</th>
                </tr>
            </thead>
            <tbody>';
        
        $total_bookings = 0;
        $total_revenue = 0;
        foreach ($data as $row) {
            $html .= '<tr>
                <td>' . date('M d, Y', strtotime($row['booking_date'])) . '</td>
                <td>' . htmlspecialchars($row['package_name']) . '</td>
                <td>' . $row['booking_count'] . '</td>
                <td>' . $row['paid_count'] . '</td>
                <td>₱' . number_format($row['total_amount'], 2) . '</td>
            </tr>';
            $total_bookings += $row['booking_count'];
            $total_revenue += $row['total_amount'];
        }
        
        $html .= '</tbody>
            <tfoot>
                <tr>
                    <td colspan="2" style="text-align: right;"><strong>Total:</strong></td>
                    <td><strong>' . $total_bookings . '</strong></td>
                    <td></td>
                    <td><strong>₱' . number_format($total_revenue, 2) . '</strong></td>
                </tr>
            </tfoot>
        </table>';
        
        $html .= $this->getFooterHTML();
        return $html;
    }
    
    /**
     * Get header HTML
     */
    private function getHeaderHTML($title, $date_from, $date_to) {
        return '
        <!DOCTYPE html>
        <html>
        <head>
            <meta charset="UTF-8">
            <style>
                body { font-family: Arial, sans-serif; font-size: 12px; }
                .header { text-align: center; margin-bottom: 30px; }
                .header h1 { color: #333; margin: 10px 0; }
                .header p { color: #666; margin: 5px 0; }
                table { width: 100%; border-collapse: collapse; margin: 20px 0; }
                th { background-color: #4CAF50; color: white; padding: 10px; text-align: left; }
                td { padding: 8px; border-bottom: 1px solid #ddd; }
                tr:hover { background-color: #f5f5f5; }
                tfoot td { font-weight: bold; background-color: #f0f0f0; }
                .footer { text-align: center; margin-top: 30px; font-size: 10px; color: #666; }
            </style>
        </head>
        <body>
            <div class="header">
                <h1>' . APP_NAME . '</h1>
                <h2>' . $title . '</h2>
                <p>Period: ' . date('M d, Y', strtotime($date_from)) . ' to ' . date('M d, Y', strtotime($date_to)) . '</p>
                <p>Generated on: ' . date('F d, Y h:i A') . '</p>
            </div>';
    }
    
    /**
     * Get footer HTML
     */
    private function getFooterHTML() {
        return '
            <div class="footer">
                <p>This is a computer-generated report. No signature required.</p>
                <p>&copy; ' . date('Y') . ' ' . APP_NAME . '</p>
            </div>
        </body>
        </html>';
    }
}
