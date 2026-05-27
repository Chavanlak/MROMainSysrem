<?php

namespace App\Repository;

use Illuminate\Support\Facades\DB;
use App\Models\Notirepair;

class ExportRepository
{
    public static function exportExcelRepair()
    {

        $branchMap = \App\Models\Mastbranchinfo::pluck('location', 'branchCode')->toArray();
        // 1. Query ข้อมูลหลักด้วย toBase() เพื่อความเร็วและประหยัด RAM
        $dataList = Notirepair::select([
            // 'repairemail.notirepair.JobId',
            // 'repairemail.notirepair.DateNotirepair',
            // 'repairemail.notirepair.DeatailNotirepair',
            // 'repairemail.equipment.equipmentName',
            // 'repairemail.notirepair.DateCloseJobs',
            // 'repairemail.notirepair.closedJobs',
            // 'repairemail.notirepair.branchCode'
            'notirepair.JobId',
            'notirepair.DateNotirepair',
            'notirepair.DeatailNotirepair',
            'equipment.equipmentName',
            'notirepair.DateCloseJobs',
            'notirepair.closedJobs',
            'notirepair.branchCode'
        ])
            ->join('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
            // ->join('repairemail.equipment', 'repairemail.notirepair.equipmentId', '=', 'repairemail.equipment.equipmentId')
            // ->where('repairemail.notirepair.closedJobs', 'ปิดงานเรียบร้อย')
            ->where('notirepair.closedJobs', 'ปิดงานเรียบร้อย')
            // ->orderBy('repairemail.notirepair.JobId', 'asc')
            ->orderBy('notirepair.JobId', 'asc')
            ->toBase()
            ->get();

        // 2. จัดรูปแบบ Headers
        $headers = [
            'Job ID',
            'วันที่แจ้งซ่อม',
            'รายละเอียดซ่อม',
            'ชื่ออุปกรณ์',
            'วันที่ปิดงาน',
            'สถานะ',
            'รหัสสาขา',
            'ชื่อสาขา'
        ];

        $finalData = [];
        $finalData[] = $headers; // ใส่ Header เป็นแถวแรก

        // 3. วนลูปจัดข้อมูลลง Array
        foreach ($dataList as $row) {
            $branchName = $branchMap[$row->branchCode] ?? '-';
            $finalData[] = [
                $row->JobId,
                $row->DateNotirepair,
                $row->DeatailNotirepair,
                $row->equipmentName,
                $row->DateCloseJobs,
                $row->closedJobs,
                $row->branchCode,
                $branchName
            ];
        }

        return $finalData;
    }
    public static function ReportClosedJobs($type)
    {
        $branchNames = \App\Models\Mastbranchinfo::all()
        ->mapWithKeys(function ($item) {
            return [trim($item->MBranchInfo_Code) => trim($item->Location)];
        })->toArray();        $query = Notirepair::select([
            'notirepair.JobId',
            'notirepair.DateNotirepair',
            'notirepair.DeatailNotirepair',
            'equipment.equipmentName',
            'notirepair.DateCloseJobs',
            'notirepair.closedJobs',
            'notirepair.branchCode'
        ])
            ->join('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
            ->where('notirepair.closedJobs', 'ปิดงานเรียบร้อย');

        if ($type == 'interior') {
            // ID 3 และ 4 เป็นของ interior
            // $query->whereIn('equipment.TypeId', [3, 4]);
            $query->whereIn('equipment.TypeId',4);

        } elseif ($type == 'store') {
            // ที่เหลือเป็นของ store (ใช้ whereNotIn)
            $query->whereNotIn('equipment.TypeId',4);
        }

        // 3. ดึงข้อมูล
        $dataList = $query->orderBy('notirepair.JobId', 'asc')
            ->toBase()
            ->get();

        // 4. จัดรูปแบบ Headers และ Array (เหมือนเดิม)
        $headers = ['Job ID', 'วันที่แจ้งซ่อม', 'รายละเอียดซ่อม', 'ชื่ออุปกรณ์', 'วันที่ปิดงาน', 'สถานะ', 'รหัสสาขา','ชื่อสาขา'];
        $finalData = [];
        $finalData[] = $headers;

        foreach ($dataList as $row) {
            $branchName = $branchNames[trim($row->branchCode)] ?? 'ไม่พบชื่อสาขา';
            $finalData[] = [
                $row->JobId,
                $row->DateNotirepair,
                $row->DeatailNotirepair,
                $row->equipmentName,
                $row->DateCloseJobs,
                $row->closedJobs,
                $row->branchCode,
                $branchName
            ];
        }

        return $finalData;
    }

    // public static function exportExcelClosedJobInteroir()
    // {
    //     $datalist = Notirepair::select([
    //         'notirepair.JobId',
    //         'notirepair.DateNotirepair',
    //         'notirepair.DeatailNotirepair',
    //         'equipment.equipmentName',
    //         'notirepair.DateCloseJobs',
    //         'notirepair.closedJobs',
    //         'notirepair.branchCode'
    //     ])
    //         ->join('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->join('equipmenttype', 'equipment.TypeId', '=', 'equipmenttype' . 'TypeId')
    //         ->join('emailrepair', 'equipmenttype.emailRepairId', '=', 'emailrepair.emailRepairId')
    //         ->whereIn('repairemail.equipmenttype.TypeId', [3, 4])
    //         ->where('notirepair.closedJobs', 'ปิดงานเรียบร้อย')
    //         ->orWhere('equipmentType')
    //         ->orderBy('notirepair.JobId', 'asc')
    //         ->get();

    //     $headers = [
    //         'Job ID',
    //         'วันที่แจ้งซ่อม',
    //         'รายละเอียดซ่อม',
    //         'ชื่ออุปกรณ์',
    //         'วันที่ปิดงาน',
    //         'สถานะ',
    //         'รหัสสาขา'
    //     ];
    //     $finalData = [];
    //     $finalData[] = $headers;

    //     foreach ($datalist as $row){
    //         $finalData[] = [
    //             $row->JobId,
    //             $row->DateNotirepair,
    //             $row->DeatailNotirepair,
    //             $row->equipmentName,
    //             $row->DateCloseJobs,
    //             $row->closedJobs,
    //             $row->branchCode,
    //         ];
    //     }
    //     return $finalData;
    // }

}
