<?php
defined('BASEPATH') OR exit('No direct script access allowed');

/**
 * Load Composer Autoload
 * Pastikan PhpSpreadsheet ter-load
 */
require_once FCPATH . 'vendor/autoload.php';

/**
 * Library: Excel_export
 * 
 * Helper library untuk export Excel menggunakan PhpSpreadsheet
 * 
 * @author      System
 * @version     2.0 - Compatible dengan PhpSpreadsheet versi terbaru
 * 
 * REQUIREMENT:
 * composer require phpoffice/phpspreadsheet
 * 
 * USAGE:
 * $this->load->library('Excel_export');
 * $this->excel_export->create('Judul');
 * $this->excel_export->setHeaders(['No', 'Nama', 'Total']);
 * $this->excel_export->addRow([1, 'John', 1000000]);
 * $this->excel_export->download('filename.xlsx');
 */

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;

class Excel_export {
    
    protected $CI;
    protected $spreadsheet;
    protected $sheet;
    protected $currentRow = 1;
    protected $headerRow = 1;
    protected $columnCount = 0;
    
    // Style presets - initialized in constructor
    protected $styles = [];
    
    public function __construct() {
        $this->CI =& get_instance();
        
        // Initialize styles di constructor (setelah autoload di-load)
        $this->styles = [
            'title' => [
                'font' => ['bold' => true, 'size' => 16],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            'subtitle' => [
                'font' => ['bold' => true, 'size' => 12],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER]
            ],
            'header' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '4472C4']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'header_success' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '28A745']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'header_warning' => [
                'font' => ['bold' => true, 'color' => ['rgb' => '000000']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'FFC107']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'header_danger' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'DC3545']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'header_info' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '17A2B8']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'header_secondary' => [
                'font' => ['bold' => true, 'color' => ['rgb' => 'FFFFFF']],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => '6C757D']],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'data' => [
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['vertical' => Alignment::VERTICAL_CENTER]
            ],
            'data_center' => [
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_CENTER, 'vertical' => Alignment::VERTICAL_CENTER]
            ],
            'data_right' => [
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]],
                'alignment' => ['horizontal' => Alignment::HORIZONTAL_RIGHT, 'vertical' => Alignment::VERTICAL_CENTER]
            ],
            'footer' => [
                'font' => ['bold' => true],
                'fill' => ['fillType' => Fill::FILL_SOLID, 'startColor' => ['rgb' => 'E9ECEF']],
                'borders' => ['allBorders' => ['borderStyle' => Border::BORDER_THIN]]
            ],
            'currency' => [
                'numberFormat' => ['formatCode' => '#,##0']
            ],
            'percentage' => [
                'numberFormat' => ['formatCode' => '0.00%']
            ],
            'date' => [
                'numberFormat' => ['formatCode' => 'DD/MM/YYYY']
            ]
        ];
        
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet();
    }
    
    /**
     * Get column letter from number (1 = A, 2 = B, etc)
     * Menggunakan Coordinate class dari PhpSpreadsheet
     */
    protected function getColumnLetter($columnNumber) {
        return Coordinate::stringFromColumnIndex($columnNumber);
    }
    
    /**
     * Get cell address from column number and row
     */
    protected function getCellAddress($col, $row) {
        return $this->getColumnLetter($col) . $row;
    }
    
    /**
     * Create new spreadsheet with title
     */
    public function create($title = '', $subtitle = '') {
        $this->spreadsheet = new Spreadsheet();
        $this->sheet = $this->spreadsheet->getActiveSheet();
        $this->currentRow = 1;
        
        // Set document properties
        $this->spreadsheet->getProperties()
            ->setCreator('Payroll System')
            ->setTitle($title)
            ->setSubject($title)
            ->setDescription('Generated by Payroll System');
        
        if (!empty($title)) {
            $this->addTitle($title);
        }
        
        if (!empty($subtitle)) {
            $this->addSubtitle($subtitle);
        }
        
        return $this;
    }
    
    /**
     * Add title row
     */
    public function addTitle($title, $colspan = 10) {
        $this->sheet->setCellValue('A' . $this->currentRow, $title);
        $this->sheet->mergeCells('A' . $this->currentRow . ':' . $this->getColumnLetter($colspan) . $this->currentRow);
        $this->sheet->getStyle('A' . $this->currentRow)->applyFromArray($this->styles['title']);
        $this->sheet->getRowDimension($this->currentRow)->setRowHeight(25);
        $this->currentRow++;
        
        return $this;
    }
    
    /**
     * Add subtitle row
     */
    public function addSubtitle($subtitle, $colspan = 10) {
        $this->sheet->setCellValue('A' . $this->currentRow, $subtitle);
        $this->sheet->mergeCells('A' . $this->currentRow . ':' . $this->getColumnLetter($colspan) . $this->currentRow);
        $this->sheet->getStyle('A' . $this->currentRow)->applyFromArray($this->styles['subtitle']);
        $this->currentRow++;
        
        return $this;
    }
    
    /**
     * Add empty row
     */
    public function addEmptyRow($count = 1) {
        $this->currentRow += $count;
        return $this;
    }
    
    /**
     * Set headers
     */
    public function setHeaders($headers, $style = 'header') {
        $this->headerRow = $this->currentRow;
        $this->columnCount = count($headers);
        
        $col = 1;
        foreach ($headers as $header) {
            $cellAddress = $this->getCellAddress($col, $this->currentRow);
            $this->sheet->setCellValue($cellAddress, $header);
            $col++;
        }
        
        // Apply style
        $range = 'A' . $this->currentRow . ':' . $this->getColumnLetter($this->columnCount) . $this->currentRow;
        $this->sheet->getStyle($range)->applyFromArray($this->styles[$style] ?? $this->styles['header']);
        $this->sheet->getRowDimension($this->currentRow)->setRowHeight(20);
        
        $this->currentRow++;
        
        return $this;
    }
    
    /**
     * Add data row
     */
    public function addRow($data, $styles = []) {
        $col = 1;
        foreach ($data as $value) {
            $cellAddress = $this->getCellAddress($col, $this->currentRow);
            $this->sheet->setCellValue($cellAddress, $value);
            $col++;
        }
        
        // Apply default data style
        $range = 'A' . $this->currentRow . ':' . $this->getColumnLetter(count($data)) . $this->currentRow;
        $this->sheet->getStyle($range)->applyFromArray($this->styles['data']);
        
        // Apply column-specific styles
        if (!empty($styles)) {
            foreach ($styles as $colIndex => $styleName) {
                $colLetter = $this->getColumnLetter($colIndex + 1);
                $cell = $colLetter . $this->currentRow;
                if (isset($this->styles[$styleName])) {
                    $this->sheet->getStyle($cell)->applyFromArray($this->styles[$styleName]);
                }
            }
        }
        
        $this->currentRow++;
        
        return $this;
    }
    
    /**
     * Add multiple data rows
     */
    public function addRows($rows, $styles = []) {
        foreach ($rows as $row) {
            $this->addRow($row, $styles);
        }
        return $this;
    }
    
    /**
     * Add footer/total row
     */
    public function addFooter($data, $style = 'footer') {
        $col = 1;
        foreach ($data as $value) {
            $cellAddress = $this->getCellAddress($col, $this->currentRow);
            $this->sheet->setCellValue($cellAddress, $value);
            $col++;
        }
        
        $range = 'A' . $this->currentRow . ':' . $this->getColumnLetter(count($data)) . $this->currentRow;
        $this->sheet->getStyle($range)->applyFromArray($this->styles[$style] ?? $this->styles['footer']);
        
        $this->currentRow++;
        
        return $this;
    }
    
    /**
     * Set column widths
     */
    public function setColumnWidths($widths) {
        $col = 1;
        foreach ($widths as $width) {
            $colLetter = $this->getColumnLetter($col);
            if ($width === 'auto') {
                $this->sheet->getColumnDimension($colLetter)->setAutoSize(true);
            } else {
                $this->sheet->getColumnDimension($colLetter)->setWidth($width);
            }
            $col++;
        }
        return $this;
    }
    
    /**
     * Auto-size all columns
     */
    public function autoSizeColumns($columnCount = null) {
        $count = $columnCount ?? $this->columnCount;
        for ($i = 1; $i <= $count; $i++) {
            $this->sheet->getColumnDimension($this->getColumnLetter($i))->setAutoSize(true);
        }
        return $this;
    }
    
    /**
     * Format column as currency
     */
    public function formatCurrency($columns) {
        foreach ((array)$columns as $col) {
            $colLetter = is_numeric($col) ? $this->getColumnLetter($col) : $col;
            $range = $colLetter . ($this->headerRow + 1) . ':' . $colLetter . ($this->currentRow - 1);
            $this->sheet->getStyle($range)->getNumberFormat()->setFormatCode('#,##0');
        }
        return $this;
    }
    
    /**
     * Format column as percentage
     */
    public function formatPercentage($columns) {
        foreach ((array)$columns as $col) {
            $colLetter = is_numeric($col) ? $this->getColumnLetter($col) : $col;
            $range = $colLetter . ($this->headerRow + 1) . ':' . $colLetter . ($this->currentRow - 1);
            $this->sheet->getStyle($range)->getNumberFormat()->setFormatCode('0.0%');
        }
        return $this;
    }
    
    /**
     * Center align columns
     */
    public function centerColumns($columns) {
        foreach ((array)$columns as $col) {
            $colLetter = is_numeric($col) ? $this->getColumnLetter($col) : $col;
            $range = $colLetter . ($this->headerRow + 1) . ':' . $colLetter . ($this->currentRow - 1);
            $this->sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_CENTER);
        }
        return $this;
    }
    
    /**
     * Right align columns
     */
    public function rightAlignColumns($columns) {
        foreach ((array)$columns as $col) {
            $colLetter = is_numeric($col) ? $this->getColumnLetter($col) : $col;
            $range = $colLetter . ($this->headerRow + 1) . ':' . $colLetter . ($this->currentRow - 1);
            $this->sheet->getStyle($range)->getAlignment()->setHorizontal(Alignment::HORIZONTAL_RIGHT);
        }
        return $this;
    }
    
    /**
     * Add new worksheet
     */
    public function addSheet($title) {
        $this->sheet = $this->spreadsheet->createSheet();
        $this->sheet->setTitle($title);
        $this->currentRow = 1;
        $this->columnCount = 0;
        return $this;
    }
    
    /**
     * Set active sheet by index
     */
    public function setActiveSheet($index = 0) {
        $this->spreadsheet->setActiveSheetIndex($index);
        $this->sheet = $this->spreadsheet->getActiveSheet();
        return $this;
    }
    
    /**
     * Get current row number
     */
    public function getCurrentRow() {
        return $this->currentRow;
    }
    
    /**
     * Set cell value directly
     */
    public function setCellValue($cell, $value) {
        $this->sheet->setCellValue($cell, $value);
        return $this;
    }
    
    /**
     * Merge cells
     */
    public function mergeCells($range) {
        $this->sheet->mergeCells($range);
        return $this;
    }
    
    /**
     * Apply style to range
     */
    public function applyStyle($range, $styleName) {
        if (isset($this->styles[$styleName])) {
            $this->sheet->getStyle($range)->applyFromArray($this->styles[$styleName]);
        }
        return $this;
    }
    
    /**
     * Download the Excel file
     */
    public function download($filename) {
        // Clean output buffer
        if (ob_get_length()) ob_end_clean();
        
        // Set headers
        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment;filename="' . $filename . '"');
        header('Cache-Control: max-age=0');
        header('Cache-Control: max-age=1');
        header('Expires: Mon, 26 Jul 1997 05:00:00 GMT');
        header('Last-Modified: ' . gmdate('D, d M Y H:i:s') . ' GMT');
        header('Cache-Control: cache, must-revalidate');
        header('Pragma: public');
        
        $writer = new Xlsx($this->spreadsheet);
        $writer->save('php://output');
        exit;
    }
    
    /**
     * Save to file
     */
    public function save($filepath) {
        $writer = new Xlsx($this->spreadsheet);
        $writer->save($filepath);
        return $this;
    }
    
    /**
     * Format number to Rupiah string
     */
    public function formatRupiah($number) {
        return number_format($number ?? 0, 0, ',', '.');
    }
    
    /**
     * Get spreadsheet instance for advanced usage
     */
    public function getSpreadsheet() {
        return $this->spreadsheet;
    }
    
    /**
     * Get active sheet for advanced usage
     */
    public function getSheet() {
        return $this->sheet;
    }
}