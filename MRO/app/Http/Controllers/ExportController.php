<?php

namespace App\Http\Controllers;

use App\Repository\ExportRepository;
use Illuminate\Http\Request;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ExportController extends Controller
{
    public function exportRepairReport(Request $request)
    {
        // ปลดล็อค Limit เพื่อรองรับข้อมูลจำนวนมาก
        set_time_limit(0);
        ini_set('memory_limit', '-1');

        $spreadsheet = new Spreadsheet();

        // ลบ Sheet แรกที่ติดมาตอนสร้าง
        $spreadsheet->removeSheetByIndex(0);

        // ดึงข้อมูลจาก Repository
        // $repairData = ExportRepository::exportExcelRepair();
        // รับค่าจาก select (ถ้าไม่มีให้เป็น all)
        $type = $request->query('report_type', 'all');

        // ส่งค่า $type เข้าไปใน Repository
        $repairData = ExportRepository::ReportClosedJobs($type);        // สร้าง Sheet ใหม่
        $sheetName = "Repair Report";
        $activeSheet = new Worksheet($spreadsheet, $sheetName);
        $spreadsheet->addSheet($activeSheet);

        // ใส่ข้อมูลจาก Array ลงใน Sheet (เร็วที่สุด)
        $activeSheet->fromArray($repairData);

        // ตั้งค่าความกว้างคอลัมน์ (Fixed Width เพื่อ Performance)
        $activeSheet->getDefaultColumnDimension()->setWidth(20);
        $activeSheet->getColumnDimension('A')->setWidth(12); // Job ID
        $activeSheet->getColumnDimension('C')->setWidth(40); // รายละเอียด
        $activeSheet->getColumnDimension('D')->setWidth(25); // ชื่อเครื่อง

        // ดาวน์โหลดไฟล์
        $fileName = "RepairReportClosedJobs_" . date('Ymd_Hi') . ".xlsx";
        $writer = new Xlsx($spreadsheet);

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $fileName . '"');
        header('Cache-Control: max-age=0');

        $writer->save('php://output');
        exit;
    }

    // public function exportExcelClosedJobInteroir(Request $request)
    // {
    //     // ปลดล็อค Limit เพื่อรองรับข้อมูลจำนวนมาก
    //     set_time_limit(0);
    //     ini_set('memory_limit', '-1');

    //     $spreadsheet = new Spreadsheet();

    //     // ลบ Sheet แรกที่ติดมาตอนสร้าง
    //     $spreadsheet->removeSheetByIndex(0);

    //     // ดึงข้อมูลจาก Repository
    //     $repairData = ExportRepository::exportExcelRepair();

    //     // สร้าง Sheet ใหม่
    //     $sheetName = "Repair Report";
    //     $activeSheet = new Worksheet($spreadsheet, $sheetName);
    //     $spreadsheet->addSheet($activeSheet);

    //     // ใส่ข้อมูลจาก Array ลงใน Sheet (เร็วที่สุด)
    //     $activeSheet->fromArray($repairData);

    //     // ตั้งค่าความกว้างคอลัมน์ (Fixed Width เพื่อ Performance)
    //     $activeSheet->getDefaultColumnDimension()->setWidth(20);
    //     $activeSheet->getColumnDimension('A')->setWidth(12); // Job ID
    //     $activeSheet->getColumnDimension('C')->setWidth(40); // รายละเอียด
    //     $activeSheet->getColumnDimension('D')->setWidth(25); // ชื่อเครื่อง

    //     // ดาวน์โหลดไฟล์
    //     $fileName = "RepairReportClosedJobsInterior_" . date('Ymd_Hi') . ".xlsx";
    //     $writer = new Xlsx($spreadsheet);

    //     header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
    //     header('Content-Disposition: attachment; filename="' . $fileName . '"');
    //     header('Cache-Control: max-age=0');

    //     $writer->save('php://output');
    //     exit;
    // }
}
