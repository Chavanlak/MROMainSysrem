<?php

namespace App\Repository;

use App\Models\Notirepair;
use Illuminate\Support\Facades\DB;
use App\Models\Zone;
use Carbon\Carbon;
use PHPUnit\Framework\MockObject\ReturnValueNotConfiguredException;

class NotirepairRepository
{
    public static function getAllNotirepair()
    {
        return Zone::all();
    }
    public static function getAllStaffName()
    {
        return Zone::where('StaffName')->first();
    }
    public static function getAllNames()
    {
        return Zone::where('FirstName', 'LastName')->first();
    }
    public static function getSelectZoneEmail()
    {
        return Zone::whereNotNull('email')->first();
    }
    public static function getNameandZoneEmail()
    {
        return Zone::select(['StaffName', 'email'])
            ->whereNotNull('email')
            ->first();
    }
    public static function getZoneInfoByEmail($email)
    {
        return Zone::where('email', $email)
            ->first(); // ดึงข้อมูลของ zone ที่มี email ตรงกับที่ระบุ
    }
    public static function getEmailByCode($zoneId)
    {
        return Zone::where('zoneId', $zoneId)
            ->value('email'); // ดึง email ของ branch
    }
    public static function getemailZone($zonename)
    {
        return Zone::where('email', $zonename)->value('email');
    }
    // public static function save($branch){
    //     $notirepair = new Notirepair();
    //     $notirepair->branch = $branch;
    // }
    public static function saveNotiRepair($equipmentId, $DeatailNotirepair, $Zone, $branch, $branchCode)
    {
        $noti = new Notirepair();
        $noti->equipmentId = $equipmentId;
        $noti->DeatailNotirepair = $DeatailNotirepair;
        $noti->Zone = $Zone;
        $noti->branch = $branch;
        // 🛑 บันทึกรหัสสาขาใหม่ในคอลัมน์ branch_code ที่เพิ่มเข้ามา
        $noti->branchCode = $branchCode;
        //[]
        $noti->DateNotirepair = Carbon::now();
        $noti->save();
        return $noti;
    }
    // public static function findZoneEmailByName($zonename){
    //     return Zone::where('StaffName','=',$zonename)
    //         ->first(['email']);
    // }
    public static function findZoneEmailByName($zonename)
    {
        return Zone::where('StaffName', '=', $zonename)
            ->first()
            ->email;
    }

    //ส่วนของ dashbord store
    public static function getNotirepirById($notiRepairId)
    {
        return NotiRepair::where('NotirepairId', $notiRepairId)->get();
    }
    // public static function CountNotirepair(){
    //     return Notirepair::count('NotirepairId')->get();
    // }
    public static function CountNotirepair()
    {
        return Notirepair::count();
    }
    public static function HistoryNotirepair()
    {
        return Notirepair::select('NotirepairId', 'DateNotirepair', 'DeatailNotirepair', 'equipment.equipmentName')
            ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
            ->get();
    }

    //เพิ่มส่วนนี้ 5/2
    // public static function getDashboardStats()
    // {
    //     // เตรียม Subquery เพื่อหา ID สถานะล่าสุดของแต่ละใบแจ้งซ่อม
    //     $latestStatusSub = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     // ดึง Query หลักพร้อม Join สถานะล่าสุด
    //     $baseQuery = DB::connection('third')->table('notirepair')
    //         ->leftJoinSub($latestStatusSub, 'ls', 'notirepair.NotirepairId', '=', 'ls.NotirepairId')
    //         ->leftJoin('statustracking as st', 'ls.max_id', '=', 'st.statustrackingId');

    //     // 1. แจ้งซ่อมทั้งหมด (นับจากหัวข้อใหญ่)
    //     $total = DB::connection('third')->table('notirepair')->count();

    //     // 2. ซ่อมเสร็จแล้ว (เช็คจาก closedJobs เป็นหลักตาม Logic หน้า List)
    //     $complete = DB::connection('third')->table('notirepair')
    //         ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
    //         ->count();

    //     // 3. รอดำเนินการ (ยังไม่ปิดงาน และสถานะล่าสุดคือ 'กำลังดำเนินการซ่อม...')
    //     $pending = (clone $baseQuery)
    //         ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //         ->where('st.status', '=', 'กำลังดำเนินการซ่อม | ช่างStore')
    //         ->count();

    //     // 4. ได้รับของแล้ว (ยังไม่ปิดงาน และสถานะล่าสุดคือ 'ได้รับของแล้ว')
    //     $received = (clone $baseQuery)
    //         ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //         ->where('st.status', '=', 'ได้รับของแล้ว')
    //         ->count();
    //     // 5. **เพิ่มส่วนนี้**: ซ่อมเสร็จแล้วแต่พนักงานหน้าบ้านยังไม่กดปิดงาน
    //     // หมายเหตุ: เปลี่ยน 'ดำเนินการเสร็จสิ้น' เป็นชื่อสถานะที่คุณใช้จริงในฐานข้อมูล
    //     $waitingClose = (clone $baseQuery)
    //         ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //         ->where('st.status', '=', 'ดำเนินการเสร็จสิ้น')
    //         ->count();
    //     return [
    //         'total' => $total,
    //         'complete' => $complete,
    //         'pending' => $pending,
    //         'received' => $received,
    //         'waitingClose' => $waitingClose // ส่งค่ากลับไป
    //     ];
    // }
    public static function getDashboardStats()
    {
        // เตรียม Subquery เพื่อหา ID สถานะล่าสุดของแต่ละใบแจ้งซ่อม
        $latestStatusSub = DB::connection('third')->table('statustracking')
            ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
            ->groupBy('NotirepairId');

        // ดึง Query หลักพร้อม Join สถานะล่าสุด
        $baseQuery = DB::connection('third')->table('notirepair')
            ->leftJoinSub($latestStatusSub, 'ls', 'notirepair.NotirepairId', '=', 'ls.NotirepairId')
            ->leftJoin('statustracking as st', 'ls.max_id', '=', 'st.statustrackingId');

        // 1. แจ้งซ่อมทั้งหมด
        $total = DB::connection('third')->table('notirepair')->count();

        // 2. ปิดงานเรียบร้อยแล้ว (พนักงานหน้าบ้านกดปิดงานแล้ว)
        $complete = DB::connection('third')->table('notirepair')
            ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
            ->count();

        // 3. กำลังดำเนินการ (รวมส่ง Supplier และ กำลังซ่อม)
        // 3. กำลังดำเนินการ (ปรับปรุงใหม่เพื่อแก้ปัญหาค่าไม่ออก)
        // 3. กำลังดำเนินการ (ปรับปรุงใหม่)
        $pending = (clone $baseQuery)
            ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
            ->where(function ($q) {
                $q->where('st.status', 'LIKE', 'กำลังดำเนินการซ่อม%')
                    ->orWhere('st.status', 'LIKE', 'ส่งSuplierแล้ว%') // สะกดตามใน DB (p ตัวเดียว)
                    ->orWhere('st.status', 'LIKE', 'ส่งSupplierแล้ว%'); // เผื่อสะกดถูก
            })
            ->count();

        // 4. ได้รับของแล้ว (รอซ่อม)
        $received = (clone $baseQuery)
            ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
            ->where('st.status', '=', 'ได้รับของแล้ว')
            ->count();

        // 5. รอพนักงานปิดงาน (ซ่อมเสร็จแล้วแต่ closedJobs ยังเป็น 'ยังไม่ปิดงาน')
        $waitingClose = (clone $baseQuery)
            ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
            ->whereIn('st.status', [
                'ซ่อมงานเสร็จแล้ว | ช่างStore', // ตามรูป image_5a8d9d.png
                'ซ่อมงานเสร็จแล้ว | Supplier',
                'ซ่อมเสร็จสิ้น' // เผื่อสถานะสีฟ้าในตาราง
            ])
            ->count();
        //     $check = (clone $baseQuery)
        //     ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
        //     ->select('notirepair.NotirepairId', 'st.status')
        //     ->limit(10)
        //     ->get();

        // dd($check); // ดูค่า status ที่ Join ออกมาได้จริงๆ
        return [
            'total' => $total,
            'complete' => $complete,
            'pending' => $pending,
            'received' => $received,
            'waitingClose' => $waitingClose
        ];
    }
    public static function getMonthlyStats()
    {
        $labels = [];
        $dataTotal = [];
        $dataFinished = [];

        for ($i = 5; $i >= 0; $i--) {
            $month = now()->subMonths($i);
            $labels[] = $month->locale('th')->shortMonthName . ' ' . ($month->year + 543);

            // นับแจ้งซ่อมทั้งหมดในเดือนนั้น
            $dataTotal[] = DB::connection('third')->table('notirepair')
                ->whereYear('DateNotirepair', $month->year)
                ->whereMonth('DateNotirepair', $month->month)
                ->count();

            // นับงานที่ปิดงานเรียบร้อยแล้วในเดือนนั้น
            $dataFinished[] = DB::connection('third')->table('notirepair')
                ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
                ->whereYear('DateNotirepair', $month->year)
                ->whereMonth('DateNotirepair', $month->month)
                ->count();
        }

        return [
            'labels' => $labels,
            'total' => $dataTotal,
            'finished' => $dataFinished
        ];
    }
    ///ส่วน dashbod ของ Admin crud 
    public static function getAllNotirepairByadmin()
    {
        return Notirepair::all();
    }

    public static function getAllNotiRepairWithDetails()
    {
        // เรียก Model Notirepair เป็นตัวตั้ง
        return Notirepair::leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
            ->select(
                'notirepair.*',             // เอาข้อมูลแจ้งซ่อมทั้งหมด (รวม zone, branch ที่มีอยู่แล้ว)
                'equipment.equipmentName'   // ✅ ดึงเพิ่มแค่ชื่ออุปกรณ์
            )
            ->get();
    }
    //ถ้ากระบวนการการทำงานทั้งหมดเสร็จเเล้วให้กดปิดงานโดยหน้าร้าน
    //พอมีการซ่อมเสร็จสิ้นเเล้ว พนักงานหน้าร้านจะกดปุ่มปิดงาน

    // public static function findById($notirepaitid){
    //     return Notirepair::find($notirepaitid);
    // }

    //การจัดการสถานะ
    // public static function updateStatus($notiId, $status)
    // {
    //     return DB::connection('third')
    //         ->table('statustracking')
    //         ->insert([
    //             'NotirepairId' => $notiId,
    //             'status'       => $status,
    //             'statusDate'   => Carbon::now(),
    //         ]);
    // }
    public static function findById($id)
    {
        return Notirepair::find($id);
    }
    // public static function updateStatusTracking($notiId, $status)
    // {
    //     return DB::connection('third')
    //         ->table('statustracking')
    //         ->insert([
    //             'NotirepairId' => $notiId,
    //             'status'       => $status,
    //             'statusDate'   => Carbon::now(),
    //         ]);
    // }

    //15/1
    // NotirepairRepository.php

    public static function updateStatusTracking($notirepairid, $status, $staffcode, $staffname)
    {
        // ใช้ Query Builder หรือ Model ก็ได้ แต่ต้องมี staffname
        return DB::connection('third')->table('statustracking')->insert([
            'NotirepairId' => $notirepairid,
            'status'       => $status,      // 'ได้รับของคืนเรียบร้อย'
            'statusDate'   => now(),
            'staffcode'    => $staffcode,   // รหัสพนักงาน
            'staffname'    => $staffname,   // ✅ ชื่อพนักงาน (ถ้าบรรทัดนี้หายไป หน้าธุรการจะขึ้น N/A)
        ]);
    }
    //ดึงสถานะบ่าสุด
    public static function getCurrentStatus($notiId)
    {
        return DB::connection('third')
            ->table('statustracking')
            ->where('NotirepairId', $notiId)
            ->orderByDesc('statustrackingId')
            ->value('status');
    }
    public static function closeJobInMainTable($id)
    {
        return Notirepair::where('NotirepairId', $id)->update([
            'closedJobs' => 'ปิดงานเรียบร้อย',
            'DateCloseJobs' => Carbon::now()
        ]);
    }
    //ofiicer

    // public static function getTrackingListForAdmin($searchTerm = null, $perPage = 10)
    // {
    //     // 1. ดึง ID ล่าสุดของสถานะจากตาราง statustracking (DB ที่สาม)
    //     $latestStatusId = DB::connection('third')
    //         ->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as latest_id'))
    //         ->groupBy('NotirepairId');

    //     // 2. Query หลัก
    //     // $query = Notirepair::select(
    //     //         'notirepair.*',
    //     //         'equipment.equipmentName',
    //     //         DB::raw("COALESCE(latest_status.status, 'ยังไม่ได้รับของ') as current_status"),
    //     //         'latest_status.statusDate as last_status_date'
    //     //     )
    //     //     ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //     //     // Join เพื่อเอา ID ล่าสุด
    //     //     ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
    //     //         $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
    //     //     })
    //     //     // Join เพื่อเอาชื่อสถานะจริงจาก DB ที่สาม
    //     //     ->leftJoin(
    //     //         DB::raw(env('THIRD_DB_DATABASE') . '.statustracking as latest_status'),
    //     //         function ($join) {
    //     //             $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
    //     //                  ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
    //     //         }
    //     //     );
    //     // 2. Query หลัก
    //     $query = Notirepair::select(
    //         'notirepair.*',
    //         'equipment.equipmentName',
    //         // ตั้งชื่อ alias ให้ชัดเจน ป้องกันการทับกับ column ใน table หลัก
    //         DB::raw("COALESCE(latest_status.status, 'ยังไม่ได้รับของ') as current_status"),
    //         'latest_status.statusDate as last_status_date'
    //     )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
    //             $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
    //         })
    //         ->leftJoin(
    //             // ใช้ config แทน env เพื่อความเสถียร
    //             DB::raw(config('database.connections.third.database') . '.statustracking as latest_status'),
    //             function ($join) {
    //                 $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
    //                     ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
    //             }
    //         );

    //     // 3. ระบบค้นหา (ถ้ามี)
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //                 ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%");
    //         });
    //     }

    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')
    //         ->paginate($perPage)
    //         ->withQueryString();
    // }
    // NotirepairRepository.php
    // NotirepairRepository.php
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     $latestStatusId = DB::connection('third')
    //         ->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as latest_id'))
    //         ->groupBy('NotirepairId');

    //     $query = Notirepair::select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             // ตรวจสอบจากฟิลด์ closedJobs ตาม image_55bb2a.png
    //             DB::raw("CASE 
    //                 WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //                 ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //             END as current_status"),
    //             'latest_status.statusDate as last_status_date'
    //         )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
    //             $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
    //         })
    //         ->leftJoin(
    //             DB::raw(config('database.connections.third.database') . '.statustracking as latest_status'),
    //             function ($join) {
    //                 $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
    //                      ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
    //             }
    //         );

    //     // ระบบค้นหา
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //               ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //               ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%");
    //         });
    //     }

    //     // กรองตามสถานะจริงจาก image_55af92.png
    //     if ($statusFilter) {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } else {
    //             $query->where('latest_status.status', $statusFilter)
    //                   ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //         }
    //     }

    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')
    //                  ->paginate($perPage)
    //                  ->withQueryString();
    // }

    //15/1
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     // 1) Subquery หาสถานะล่าสุด (เพื่อหาคนปิดงาน)
    //     $latestStatusIdSub = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     // 2) Subquery คนรับของ
    //     $receiverSub = DB::connection('third')->table('statustracking')
    //         ->where('status', 'LIKE', '%ได้รับของ%')
    //         ->select('NotirepairId', 'staffname as receiver_name');

    //     // ✅ 3) เพิ่ม Subquery วันที่ได้รับของ (ดึง statusDate ของบรรทัด 'ได้รับของแล้ว')
    //     $receivedDateSub = DB::connection('third')->table('statustracking')
    //         ->where('status', 'ได้รับของแล้ว')
    //         ->select('NotirepairId', 'statusDate as received_at');

    //     $query = DB::connection('third')->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',
    //             'latest_status.staffname as closer_name',
    //             'rc.receiver_name',
    //             // ✅ ดึงวันที่ได้รับของออกมาใช้
    //             'rd.received_at', 
    //             DB::raw("CASE 
    //                 WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //                 ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //             END as current_status")
    //         )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusIdSub, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
    //         ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId')
    //         ->leftJoinSub($receiverSub, 'rc', 'notirepair.NotirepairId', '=', 'rc.NotirepairId')
    //         // ✅ Join เพื่อดึงวันที่รับของ
    //         ->leftJoinSub($receivedDateSub, 'rd', 'notirepair.NotirepairId', '=', 'rd.NotirepairId');

    //     // ... (ส่วน Filter searchTerm และ statusFilter เหมือนเดิมของคุณ) ...
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.DeatailNotirepair', 'like', "%$searchTerm%")
    //                 ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%");
    //         });
    //     }

    //     if ($statusFilter) {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } else {
    //             $query->where('latest_status.status', $statusFilter)
    //                 ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //         }

    //     }

    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);
    // }
    //29/1
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     // 1) Subquery หาสถานะล่าสุด (เพื่อหาคนปิดงาน) - อันนี้ถูกต้องแล้ว
    //     $latestStatusIdSub = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     // 2) Subquery คนรับของ (แก้ไข: เพิ่ม groupBy และเลือกชื่อล่าสุดโดยประมาณ)
    //     $receiverSub = DB::connection('third')->table('statustracking')
    //         ->where('status', 'LIKE', '%ได้รับของ%')
    //         ->select('NotirepairId', DB::raw('MAX(staffname) as receiver_name')) // ใช้ MAX เพื่อแก้ปัญหา SQL Strict Mode และขจัดตัวซ้ำ
    //         ->groupBy('NotirepairId');

    //     // 3) Subquery วันที่ได้รับของ (แก้ไข: เพิ่ม groupBy และเลือกวันที่ล่าสุด)
    //     $receivedDateSub = DB::connection('third')->table('statustracking')
    //         ->where('status', 'ได้รับของแล้ว')
    //         ->select('NotirepairId', DB::raw('MAX(statusDate) as received_at'))
    //         ->groupBy('NotirepairId');

    //     $query = DB::connection('third')->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',
    //             'latest_status.staffname as closer_name',
    //             'rc.receiver_name',
    //             'rd.received_at', 
    //             DB::raw("CASE 
    //                 WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //                 ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //             END as current_status")
    //         )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusIdSub, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
    //         ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId')
    //         // Join กับ Subquery ที่แก้แล้ว
    //         ->leftJoinSub($receiverSub, 'rc', 'notirepair.NotirepairId', '=', 'rc.NotirepairId')
    //         ->leftJoinSub($receivedDateSub, 'rd', 'notirepair.NotirepairId', '=', 'rd.NotirepairId');

    //     // ... (ส่วน Filter searchTerm และ statusFilter คงเดิม) ...
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.DeatailNotirepair', 'like', "%$searchTerm%")
    //                 ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%");
    //         });
    //     }

    //     // if ($statusFilter) {
    //     //     if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //     //         $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //     //     } else {
    //     //         $query->where('latest_status.status', $statusFilter)
    //     //             ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //     //     }
    //     // }
    //     if ($statusFilter && $statusFilter !== 'ทุกสถานะ') {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             // 1. ปิดงานเรียบร้อย (ดูจากฟิลด์ closedJobs)
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } 
    //         else if ($statusFilter === 'ยังไม่ได้รับของ') {
    //             // 2. ยังไม่ได้รับของ (ต้องเอาตัวที่เป็น NULL และตัวที่เขียนว่า 'ยังไม่ได้รับของ' มารวมกัน)
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                   ->where(function($q) {
    //                       $q->where('latest_status.status', '=', 'ยังไม่ได้รับของ')
    //                         ->orWhereNull('latest_status.status');
    //                   });
    //         }
    //         else {
    //             // 3. สถานะอื่นๆ ที่เหลือ (ต้องตรงกับตัวหนังสือใน Dropdown เป๊ะๆ)
    //             // เช่น: ได้รับของแล้ว, ส่งSuplierแล้ว, กำลังดำเนินการซ่อม | ช่างStore, 
    //             // ซ่อมงานเสร็จแล้ว | ช่างStore, ซ่อมงานเสร็จแล้ว | Supplier, 
    //             // ได้รับของคืนเรียบร้อย, ปฏิเสธการซ่อม
    //             $query->where('latest_status.status', '=', $statusFilter)
    //                   ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //         }
    //     }

    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);
    // }
    // new ปรับงาน
    public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10, $jobType = null)
    {
        // 1) หาสถานะล่าสุด (เพื่อหา Action ล่าสุด และคนปิดงาน)
        $latestStatusIdSub = DB::connection('third')->table('statustracking')
            ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
            ->groupBy('NotirepairId');

        // 2) หาคนรับของซ่อม (เอา MIN id ของสถานะ 'ได้รับของแล้ว' เพื่อล็อคตัวคนรับคนแรก)
        $receiverSub = DB::connection('third')->table('statustracking')
            ->where('status', '=', 'ได้รับของแล้ว')
            ->select('NotirepairId', 'staffname as receiver_name')
            ->whereIn('statustrackingId', function ($query) {
                $query->select(DB::raw('MIN(statustrackingId)'))
                    ->from('statustracking')
                    ->where('status', '=', 'ได้รับของแล้ว')
                    ->groupBy('NotirepairId');
            });

        // 3) หาวันที่ได้รับของ (เพื่อแยกคอลัมน์วันที่รับของออกมาโดยเฉพาะ)
        $receivedDateSub = DB::connection('third')->table('statustracking')
            ->where('status', '=', 'ได้รับของแล้ว')
            ->select('NotirepairId', DB::raw('MIN(statusDate) as received_at'))
            ->groupBy('NotirepairId');

        $query = DB::connection('third')->table('notirepair')
            ->select(
                'notirepair.*',
                'equipment.equipmentName',
                'latest_status.status as db_status',
                'latest_status.statusDate as last_update',
                'latest_status.staffname as closer_name', // คนที่อัปเดตล่าสุด/คนปิดงาน
                'rc.receiver_name',                      // คนที่รับของซ่อมคนแรก
                'rd.received_at',                        // วันที่รับของซ่อม
                DB::raw("CASE 
                WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
                ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
            END as current_status")
            )
            //เพิ่มการกรองงาน
            ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
            ->leftJoinSub($latestStatusIdSub, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
            ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId')
            ->leftJoinSub($receiverSub, 'rc', 'notirepair.NotirepairId', '=', 'rc.NotirepairId')
            ->leftJoinSub($receivedDateSub, 'rd', 'notirepair.NotirepairId', '=', 'rd.NotirepairId');
        // --- ส่วน Filter ที่เพิ่มเข้ามาใหม่ ---
        if ($jobType === 'interior') {
            // $query->whereIn('equipment.TypeId', [3, 4]);
            $query->whereIn('equipment.TypeId',[4]);
        } elseif ($jobType === 'store') {
            $query->where(function ($q) {
                // $q->whereNotIn('equipment.TypeId', [3, 4])->orWhereNull('equipment.TypeId');
                $q->whereNotIn('equipment.TypeId',[4])->orWhereNull('equipment.TypeId');
            });
        }

        //ไม่ให้มีการดึงข้อมูลเก่า
        $query->whereNotNull('notirepair.branchCode')
            ->where('notirepair.branchCode', '!=', '');
   
        if ($searchTerm) {
            $searchLike = str_replace(' ', '%', $searchTerm);
            $query->where(function ($q) use ($searchLike) {
                $q->where('notirepair.NotirepairId', 'like', "%$searchLike%")
                    ->orWhere('notirepair.JobId', 'like', "%$searchLike%")
                    ->orWhere('equipment.equipmentName', 'like', "%$searchLike%")
                    ->orWhere('notirepair.branchCode', 'like', "%$searchLike%")
                    ->orWhere('latest_status.status', 'like', "%$searchLike%");
            });
        }

        if ($statusFilter && $statusFilter !== 'ทุกสถานะ') {
            if ($statusFilter === 'ปิดงานเรียบร้อย') {
                $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
            } else if ($statusFilter === 'ยังไม่ได้รับของ') {
                $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
                    ->where(function ($q) {
                        $q->where('latest_status.status', '=', 'ยังไม่ได้รับของ')
                            ->orWhereNull('latest_status.status');
                    });
            } else if ($statusFilter === 'ปฏิเสธการซ่อม') { // เพิ่มเงื่อนไขแยกสำหรับปฏิเสธ
                $query->where('latest_status.status', '=', 'ปฏิเสธการซ่อม');
                // ไม่ต้องเช็ค closedJobs เพื่อให้แสดงทั้งที่ปิดแล้วและยังไม่ปิด
            } else {
                // สถานะระหว่างดำเนินการอื่นๆ
                $query->where('latest_status.status', '=', $statusFilter)
                    ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
            }
        }
        return $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);
    }
    //old เเบบไม่ปรับประเภทงาน
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     // 1) หาสถานะล่าสุด (เพื่อหา Action ล่าสุด และคนปิดงาน)
    //     $latestStatusIdSub = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     // 2) หาคนรับของซ่อม (เอา MIN id ของสถานะ 'ได้รับของแล้ว' เพื่อล็อคตัวคนรับคนแรก)
    //     $receiverSub = DB::connection('third')->table('statustracking')
    //         ->where('status', '=', 'ได้รับของแล้ว')
    //         ->select('NotirepairId', 'staffname as receiver_name')
    //         ->whereIn('statustrackingId', function ($query) {
    //             $query->select(DB::raw('MIN(statustrackingId)'))
    //                 ->from('statustracking')
    //                 ->where('status', '=', 'ได้รับของแล้ว')
    //                 ->groupBy('NotirepairId');
    //         });

    //     // 3) หาวันที่ได้รับของ (เพื่อแยกคอลัมน์วันที่รับของออกมาโดยเฉพาะ)
    //     $receivedDateSub = DB::connection('third')->table('statustracking')
    //         ->where('status', '=', 'ได้รับของแล้ว')
    //         ->select('NotirepairId', DB::raw('MIN(statusDate) as received_at'))
    //         ->groupBy('NotirepairId');

      
    //     $query = DB::connection('third')->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',
    //             'latest_status.staffname as closer_name',
    //             'rc.receiver_name',
    //             'rd.received_at',
             
    //             DB::raw("CASE 
    //             WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //             WHEN latest_status.status IS NOT NULL AND latest_status.status != '' THEN latest_status.status
    //             ELSE 'ยังไม่ได้รับของ'
    //         END as current_status")
    //         )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusIdSub, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
    //         ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId')
    //         ->leftJoinSub($receiverSub, 'rc', 'notirepair.NotirepairId', '=', 'rc.NotirepairId')
    //         ->leftJoinSub($receivedDateSub, 'rd', 'notirepair.NotirepairId', '=', 'rd.NotirepairId');

    //     //ไม่ให้มีการดึงข้อมูลเก่า
    //     $query->whereNotNull('notirepair.branchCode')
    //         ->where('notirepair.branchCode', '!=', '');

      
    //     if ($searchTerm) {
    //         $searchLike = str_replace(' ', '%', $searchTerm);
    //         $query->where(function ($q) use ($searchLike) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchLike%")
    //                 ->orWhere('notirepair.JobId', 'like', "%$searchLike%")
    //                 ->orWhere('equipment.equipmentName', 'like', "%$searchLike%")
    //                 ->orWhere('notirepair.branchCode', 'like', "%$searchLike%")
    //                 // จุดสำคัญ: ค้นหาจากตารางที่เรา Join เข้ามา (latest_status)
    //                 ->orWhere('latest_status.status', 'like', "%$searchLike%");
    //         });
    //     }

       
    //     if ($statusFilter && $statusFilter !== 'ทุกสถานะ') {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } else if ($statusFilter === 'ยังไม่ได้รับของ') {
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                 ->where(function ($q) {
    //                     $q->whereNull('latest_status.status')
    //                         ->orWhere('latest_status.status', '=', '')
    //                         ->orWhere('latest_status.status', 'like', '%ยังไม่ได้รับของ%');
    //                 });
    //         } else {
    //             // สำหรับสถานะ "ดำเนินการ..." ให้ใช้ LIKE แทน = เพื่อป้องกันเรื่อง Space บน Production
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                 ->where('latest_status.status', 'LIKE', '%' . $statusFilter . '%');
    //         }
    //     }

    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);
    // }
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     $connection = DB::connection('third');

    //     $latestStatusIdSub = $connection->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     $receiverSub = $connection->table('statustracking')
    //         ->select('NotirepairId', 'staffname as receiver_name', 'statusDate as received_at')
    //         ->where('status', '=', 'ได้รับของแล้ว')
    //         ->whereIn('statustrackingId', function ($query) use ($connection) {
    //             $query->select(DB::raw('MIN(statustrackingId)'))
    //                 ->from('statustracking')
    //                 ->where('status', '=', 'ได้รับของแล้ว')
    //                 ->groupBy('NotirepairId');
    //         });

    //     $query = $connection->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',
    //             'latest_status.staffname as closer_name',
    //             'rc.receiver_name',
    //             'rc.received_at',
    //             DB::raw("CASE 
    //                 WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //                 ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //             END as current_status")
    //         )
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusIdSub, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
    //         ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId')
    //         ->leftJoinSub($receiverSub, 'rc', 'notirepair.NotirepairId', '=', 'rc.NotirepairId');

    //     $query->where(function($q) {
    //         $q->whereNotNull('notirepair.branchCode')
    //           ->where('notirepair.branchCode', '!=', '');
    //     });

    //     if ($searchTerm) {
    //         $searchLike = '%' . str_replace(' ', '%', $searchTerm) . '%';
    //         $query->where(function ($q) use ($searchLike) {
    //             $q->where('notirepair.NotirepairId', 'like', $searchLike)
    //                 ->orWhere('notirepair.JobId', 'like', $searchLike)
    //                 ->orWhere('equipment.equipmentName', 'like', $searchLike)
    //                 ->orWhere('notirepair.branchCode', 'like', $searchLike)
    //                 ->orWhere('latest_status.status', 'like', $searchLike);
    //         });
    //     }

    //     if ($statusFilter && $statusFilter !== 'ทุกสถานะ') {
    //         switch ($statusFilter) {
    //             case 'ปิดงานเรียบร้อย':
    //                 $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //                 break;
    //             case 'ยังไม่ได้รับของ':
    //                 $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                       ->where(function ($q) {
    //                           $q->whereNull('latest_status.status')
    //                             ->orWhere('latest_status.status', '=', 'ยังไม่ได้รับของ');
    //                       });
    //                 break;
    //             case 'ปฏิเสธการซ่อม':
    //                 $query->where('latest_status.status', '=', 'ปฏิเสธการซ่อม');
    //                 break;
    //             default:
    //                 $query->where('latest_status.status', '=', $statusFilter)
    //                       ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //                 break;
    //         }
    //     }

    //     // แก้ไขส่วนนี้เพื่อลดโอกาส Error และตัวแดง
    //     $paginatedData = $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);

    //     // ถ้ายังแดงที่ withQueryString ให้เปลี่ยนเป็น ->appends(request()->query())
    //     return $paginatedData->appends(request()->query());
    // }
    // public static function findBranchName()
    // {
    //     // กำหนดชื่อฐานข้อมูล (สมมติชื่อ db_secondary และ db_third)
    //     $secondaryDB = "fujipos"; 
    //     $thirdDB = "repairemailbackup";

    //     $result = DB::table($thirdDB . '.notirepair as nr')
    //         ->select(
    //             'nr.equipmenttype',
    //             'nr.equipment',
    //             'nr.NotirepairId',
    //             'loc.Location', // ชื่อสาขาจากฐานข้อมูลที่ 2
    //             DB::raw('MAX(nr.created_at) as last_post_created_at')
    //         )
    //         // เชื่อมตารางข้าม Database
    //         ->join($secondaryDB . '.Location as loc', 'nr.MBranchInfo_Code ', '=', 'loc.id')
    //         ->groupBy(
    //             'nr.equipmenttype', 
    //             'nr.equipment', 
    //             'nr.NotirepairId', 
    //             'loc.Location'
    //         )
    //         ->get();
    //     return $result;
    // }

    public static function getNotirepairWithBranch()
    {
        // สมมติว่าตารางหลักอยู่ที่ repairemailbackup และข้อมูลสาขาอยู่ที่ fujipos (ตามภาพ sidebar)
        $dbMain = "repairemailbackup";
        $dbSecondary = "fujipos"; // หรือชื่อ DB ที่เก็บตาราง mastbranchinfo

        return DB::table($dbMain . '.notirepair as nr')
            ->select(
                'nr.NotirepairId',
                'nr.equipmentId',
                'e.equipmentName',
                'nr.branchCode',
                // 'mb.MBranchInfo_Name_Thai as branchName',
                'mb.Location as branchName',
                'nr.DateNotirepair',
                'nr.DeatailNotirepair'
            )
            // เชื่อมตารางอุปกรณ์ (อยู่ใน DB เดียวกับ notirepair)
            ->leftJoin($dbMain . '.equipment as e', 'nr.equipmentId', '=', 'e.equipmentId')

            // เชื่อมตารางข้าม Database ไปยังตารางสาขา
            ->leftJoin($dbSecondary . '.mastbranchinfo as mb', 'nr.branchCode', '=', 'mb.MBranchInfo_Code')

            ->orderBy('nr.DateNotirepair', 'desc')
            ->get();
    }

    //15/1
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     /*
    //     |--------------------------------------------------
    //     | 1) subquery หา statustrackingId ล่าสุดต่อ 1 งาน
    //     |--------------------------------------------------
    //     */
    //     $latestStatusIdSub = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     /*
    //     |--------------------------------------------------
    //     | 2) subquery คนรับของ
    //     |--------------------------------------------------
    //     */
    //     // $receiverSub = DB::connection('third')->table('statustracking as st')
    //     //     ->leftJoin(
    //     //         DB::connection('mysql')->getDatabaseName() . '.staff_rc as src',
    //     //         'st.staffcode',
    //     //         '=',
    //     //         'src.staffcode'
    //     //     )
    //     //     ->where('st.status', 'ได้รับของเเล้ว')
    //     //     ->select(
    //     //         'st.NotirepairId',
    //     //         'src.staffName as receiver_name'
    //     //     );
    // /* 2) subquery คนรับของ */
    // $receiverSub = DB::connection('third')->table('statustracking')
    //     ->where('status', 'LIKE', '%ได้รับของ%') // ใช้ LIKE ปลอดภัยกว่าสระ แ หรือ เเ
    //     ->select(
    //         'NotirepairId',
    //         'staffname as receiver_name' // ดึงจากคอลัมน์ staffname ที่คุณเพิ่งเพิ่มเข้าไป
    //     );
    //     /*
    //     |--------------------------------------------------
    //     | 3) query หลัก 
    //     |--------------------------------------------------
    //     */
    //     $query = DB::connection('third')->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',

    //             // สถานะจาก statustracking ล่าสุด
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',

    //             // ชื่อคนปิดงาน (อิงจากสถานะล่าสุด)
    //             'closer.staffName as closer_name',

    //             // ชื่อคนรับของ
    //             'rc.receiver_name',

    //             // current_status (คง logic เดิมของคุณ)
    //             DB::raw("
    //                 CASE 
    //                     WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน'
    //                         THEN 'ปิดงานเรียบร้อย'
    //                     ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //                 END as current_status
    //             ")
    //         )

    //         // equipment
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')

    //         // join หา statustracking ล่าสุด
    //         ->leftJoinSub(
    //             $latestStatusIdSub,
    //             'ls_id',
    //             'notirepair.NotirepairId',
    //             '=',
    //             'ls_id.NotirepairId'
    //         )
    //         ->leftJoin(
    //             'statustracking as latest_status',
    //             'ls_id.max_id',
    //             '=',
    //             'latest_status.statustrackingId'
    //         )

    //         // join คนปิดงาน (staff_rc)
    //         ->leftJoin(
    //             DB::connection('mysql')->getDatabaseName() . '.staff_rc as closer',
    //             'latest_status.staffcode',
    //             '=',
    //             'closer.staffcode'
    //         )

    //         // join คนรับของ
    //         ->leftJoinSub(
    //             $receiverSub,
    //             'rc',
    //             'notirepair.NotirepairId',
    //             '=',
    //             'rc.NotirepairId'
    //         );

    //     /*
    //     |--------------------------------------------------
    //     | 4) Search
    //     |--------------------------------------------------
    //     */
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //               ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //               ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%")
    //               ->orWhere('closer.staffName', 'like', "%$searchTerm%")
    //               ->orWhere('rc.receiver_name', 'like', "%$searchTerm%");
    //         });
    //     }

    //     /*
    //     |--------------------------------------------------
    //     | 5) Filter สถานะ (คง logic เดิม)
    //     |--------------------------------------------------
    //     */
    //     if ($statusFilter) {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } elseif ($statusFilter === 'ยังไม่ได้รับของ') {
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                 ->where(function ($q) {
    //                     $q->whereNull('latest_status.status')
    //                       ->orWhere('latest_status.status', 'LIKE', '%ยังไม่ได้รับของ%');
    //                 });
    //         } else {
    //             $cleanFilter = trim($statusFilter);
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                   ->where('latest_status.status', 'LIKE', "%$cleanFilter%");
    //         }
    //     }

    //     return $query
    //         ->orderBy('notirepair.DateNotirepair', 'desc')
    //         ->paginate($perPage);
    // }



    //old
    // public static function getTrackingListForAdmin($searchTerm = null, $statusFilter = null, $perPage = 10)
    // {
    //     // 1. ระบุ connection('third') เพื่อหา ID ล่าสุดจากตาราง statustracking
    //     $latestStatusQuery = DB::connection('third')->table('statustracking')
    //         ->select('NotirepairId', DB::raw('MAX(statustrackingId) as max_id'))
    //         ->groupBy('NotirepairId');

    //     // 2. ระบุ connection('third') ที่ตารางหลัก (notirepair)
    //     $query = DB::connection('third')->table('notirepair')
    //         ->select(
    //             'notirepair.*',
    //             'equipment.equipmentName',
    //             'latest_status.status as db_status',
    //             'latest_status.statusDate as last_update',
    //             // ตรวจสอบเงื่อนไขปิดงานจากฟิลด์ closedJobs
    //             DB::raw("CASE 
    //             WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //             ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //         END as current_status")
    //         )
    //         // ตารางที่ Join ต้องอยู่ใน connection เดียวกันหรือระบุชื่อ database นำหน้า
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId')
    //         ->leftJoinSub($latestStatusQuery, 'ls_id', 'notirepair.NotirepairId', '=', 'ls_id.NotirepairId')
    //         ->leftJoin('statustracking as latest_status', 'ls_id.max_id', '=', 'latest_status.statustrackingId');
    //         //letfjoin subคิวรี่ คนรับของคนปิดงาน

    //     // 3. กรองข้อมูล (Search)
    //     if ($searchTerm) {
    //         $query->where(function ($q) use ($searchTerm) {
    //             $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
    //                 ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
    //                 ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%")
    //                 ->orWhere(DB::raw("CASE 
    //                 WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //                 ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //             END"), 'like', "%$searchTerm%");
    //         });
    //     }

    //     if ($statusFilter) {
    //         if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //             $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //         } elseif ($statusFilter === 'ยังไม่ได้รับของ') {
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                 ->where(function ($q) {
    //                     $q->whereNull('latest_status.status')
    //                         ->orWhere('latest_status.status', 'LIKE', '%ยังไม่ได้รับของ%');
    //                         // ->orWhere('latest_status.status','LIKE','%ได้รับของเเล้ว%');
    //                 });
    //         } else {
    //             // สำหรับสถานะอื่นๆ เช่น 'ได้รับของแล้ว', 'ส่งSuplierแล้ว'
    //             // แนะนำให้ตัดคำยาวๆ ให้สั้นลง หรือใช้ส่วนหนึ่งของคำในการค้นหา
    //             // หรือใช้ trim() และจัดการเรื่องสระเอสองตัว (Optional)
    //             $cleanFilter = trim($statusFilter);
    //             $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //                 ->where('latest_status.status', 'LIKE', "%$cleanFilter%");
    //         }
    //     }
    //     return $query->orderBy('notirepair.DateNotirepair', 'desc')->paginate($perPage);
    // }
    // 4. กรองตามสถานะ (Status Filter)
    // if ($statusFilter) {
    //     if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //         $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //     } elseif ($statusFilter === 'ยังไม่ได้รับของ') {
    //         $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //             ->where(function ($q) {
    //                 $q->whereNull('latest_status.status')
    //                     ->orWhere('latest_status.status', '=', 'ยังไม่ได้รับของ');
    //             });
    //     } else {
    //         $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //             ->where('latest_status.status', '=', $statusFilter);
    //     }

    // }
    // 4. ส่วนการกรองจาก Dropdown (Select Filter)
    // ไฟล์ NotirepairRepository.php ส่วนการกรอง (Status Filter)
    // 4. กรองตามสถานะ (Status Filter)
    // if ($statusFilter) {
    //     if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //         $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //     } else {
    //         $query->where('latest_status.status', $statusFilter)
    //               ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //     }
    // }
    // if ($statusFilter) {
    //     if ($statusFilter === 'ปิดงานเรียบร้อย') {
    //         // กรณีปิดงาน: เช็คจากตารางหลัก
    //         $query->where('notirepair.closedJobs', '!=', 'ยังไม่ปิดงาน');
    //     } 
    //     elseif ($statusFilter === 'ยังไม่ได้รับของ') {
    //         // กรณี "ยังไม่ได้รับของ": ต้องเช็คทั้งคนที่มีสถานะนี้ และคนที่ "ยังไม่มีประวัติเลย" (NULL)
    //         $query->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน')
    //               ->where(function($q) {
    //                   $q->where('latest_status.status', 'ยังไม่ได้รับของ')
    //                     ->orWhereNull('latest_status.status'); 
    //               });
    //     }
    //     else {
    //         // สถานะอื่น ๆ (ได้รับของแล้ว, ส่งSuplierแล้ว ฯลฯ): เช็คจากตาราง Tracking
    //         $query->where('latest_status.status', '=', $statusFilter)
    //               ->where('notirepair.closedJobs', '=', 'ยังไม่ปิดงาน');
    //     }
    // }
    // if ($statusFilter) {
    //     $query->whereRaw("(CASE 
    //         WHEN notirepair.closedJobs != 'ยังไม่ปิดงาน' THEN 'ปิดงานเรียบร้อย'
    //         ELSE COALESCE(latest_status.status, 'ยังไม่ได้รับของ')
    //     END) = ?", [$statusFilter]);
    // }
}
