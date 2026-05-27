<?php

namespace App\Http\Controllers;

use Carbon\Carbon;
use Illuminate\Support\Facades\Session;
use App\Repository\MastbranchRepository;
use App\Repository\NotirepairRepository;
use App\Repository\EquipmentRepository;
use App\Repository\EquipmentTypeRepository;
use App\Repository\PermissionBMRepository;
use App\Repository\StatustrackingRepository;
use Illuminate\Support\Facades\Auth;
use App\Models\Notirepair;
use App\Models\FileUpload;
use Illuminate\Http\Request;
use App\Http\Requests\StoreFileRequest;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;
use App\Mail\EmailCenter;
use App\Mail\NotiMail;
use App\Repository\UserRepository;
use Illuminate\Support\Facades\DB;

use Illuminate\Notifications\Notification;

use function PHPUnit\Framework\directoryExists;

class NotiRepairController extends Controller
{

    public static function getallManegers()
    {
        $manegers = NotirepairRepository::getAllNames();
        return view('/branch', compact('manegers'));
    }

    public static function showallManegers()
    {
        $manegers = NotirepairRepository::getAllNotirepair();
        return view('zone', ['manegers' => $manegers]);
    }


    public static function showallZoneEmail()
    {
        $zoneEmail = NotirepairRepository::getSelectZoneEmail();
        return view('zoneemail', compact('zoneEmail'));
    }
    public function handleForm(Request $request)
    {
        $request->validate([
            'branch' => 'required|string',
            'zone' => 'required|string',
            'equipment' => 'required|string',
        ]);

        // เก็บลง session หรือส่งต่อ
        session([
            'selected_branch' => $request->branch,
            'selected_zone' => $request->zone,
            'selected_equipment' => $request->category,
        ]);

        return redirect('repair/form'); // หรือแสดงหน้าถัดไป
    }

    public static function ShowRepairForm()
    {
        $permis = Session::get('permis_BM');
        $manegers = NotirepairRepository::getAllNotirepair();
        $equipmenttype = EquipmentTypeRepository::getallEquipmentType();
        if ($permis == 'N' || $permis == 'n') {
            $branch = MastbranchRepository::selectbranch();
            return view('repair', compact('branch', 'manegers', 'equipmenttype'));
        } else {
            $branchid = PermissionBMRepository::getBranchCode(Session::get('staffcode'));
            $branchname = MastbranchRepository::getBranchName($branchid);
            return view('repairBM', compact('branchid', 'branchname', 'manegers', 'equipmenttype'));
        }
    }
    public function ShowRepairFormBM()
    {
        // 1. ดึงข้อมูล User ปัจจุบัน
        $staffcode = Session::get('staffcode');

        // 2. ดึงรหัสสาขาของ BM คนนี้
        $branchid = PermissionBMRepository::getBranchCode($staffcode);

        // 3. ดึงชื่อสาขา
        $branchname = MastbranchRepository::getBranchName($branchid);

        // 4. ดึงข้อมูลอื่นๆ ที่ต้องใช้ในหน้าเว็บ (Zone และ หมวดหมู่)
        $manegers = NotirepairRepository::getAllNotirepair(); // เอาไว้เลือก Zone
        $equipmenttype = EquipmentTypeRepository::getallEquipmentType(); // เอาไว้เลือกหมวดหมู่

        // 5. ส่งไปที่ View 'repairBM' (ไฟล์ที่คุณเพิ่งสร้าง)
        return view('repairBM', compact('branchid', 'branchname', 'manegers', 'equipmenttype'));
    }

    public static function saveNotiRepair(Request $req)
    {
        $formToken = $req->input('submission_token');
        $sessionToken = Session::get('submission_token');
        if (!$formToken || $formToken !== $sessionToken) {
            return redirect()->back()->with('error', 'ฟอร์มนี้ถูกส่งไปแล้ว กรุณาอย่าส่งซ้ำ');
        }
        $maxSize = 25 * 1024 * 1024;
        $countfiles = count($req->file('filepic'));
        if ($countfiles > 5) {
            return redirect()->back()->with('error', 'อัพโหลดได้ไม่เกิน 5 ไฟล์ กรุณาเลือกไฟล์ใหม่');
        }
        foreach ($req->file('filepic') as $file) {
            if ($file->getSize() > $maxSize) {
                // return response()->json(['error' => 'File size exceeds the 25 MB limit.'], 413);
                return redirect()->back()->with('error', 'ขนาดไฟล์เกิน 25 MB กรุณาเลือกไฟล์ใหม่');
            }
        }
        Session::forget('submission_token');
        // 🛑 1. ดึง Branch Code จาก Session ก่อนบันทึก
        $userBranchCode = $req->input('branchCode');

        if (empty($userBranchCode)) {
            // จัดการกรณีที่ไม่พบรหัสสาขา
            // หากโค้ดมาถึงตรงนี้ แสดงว่าค่า $req->input('branchCode') เป็น null
            return redirect()->back()->with('error', 'ไม่พบรหัสสาขาในระบบ กรุณาล็อกอินใหม่');
        }

        // บันทึกข้อมูล (โดยใช้ $userBranchCode ที่ได้มาจากการแก้ไขข้างต้น)
        $noti = NotirepairRepository::saveNotiRepair($req->category, $req->detail, $req->email2, $req->email1, $userBranchCode);
        // if ($noti) { // ตรวจสอบให้แน่ใจว่าเป็น Model instance จริงๆ
        //     $noti->branch_code = $userBranchCode;
        //     $noti->save();
        // }
        // $uploadedFiles = []; // เก็บ path ของไฟล์ที่จะส่งทางเมล

        // $mimeType = [];
        // $branchEmail = MastbranchRepository::getallBranchEmail();
        foreach ($req->file('filepic') as $file) {
            $file->getClientOriginalName();
            $filename = explode('.', $file->getClientOriginalName());
            $fileName = $filename[0] . "upload" . date("Y-m-d") . "." . $file->getClientOriginalExtension();
            $path = Storage::putFileAs('public/', $file, $fileName);
            $fileup = new FileUpload();
            $fileup->filename = $fileName;
            $fileup->filepath = $path;
            $fileup->NotirepairId = $noti->NotirepairId;
            $fileup->save();
            $realPath = Storage::path($path);
            $imageData = Storage::get($path);

            // $uploadedFiles[] = [
            //     'data' => base64_encode($imageData),
            //     'mime' => str_replace('image/', '', mime_content_type($realPath))
            // ];
        }

        $branchDisplay = $req->branchid . ' ' . $req->branch;

        if ($req->email1 == 'example@mail.com') {

            $data = [

                'title' => 'เเจ้งซ่อมอุปกรณ์',
                // 'img' => $uploadedFiles,
                // 'mime'=>$mimeType,
                'linkmail' => url("picshow/" . $noti->NotirepairId),
                'branch' => 'ไม่มีอีเมลสาขา',
                'branchname' => $branchDisplay,
                // 'branchname'=>$req->branch,
                //branch มาจาก <input type="text" name="branch" value="{{ $branchname }}">
                'name' => $req->session()->get('staffname'),
                // 'branchname'=>$branchname,

                //ใช้อันนี้
                // 'zone'=>$req->zone,
                'zone' => $req->email2,
                //zone มาจาก <input type="text" name="zone" value="{{ $zonename}}"> หน้าrepair2
                'staffname' => $req->zone,
                'equipmentname' => EquipmentRepository::getEquipmentnameByID($req->category)->equipmentName,
                'detail' => $req->detail
            ];
        } else {

            $data = [

                'title' => 'เเจ้งซ่อมอุปกรณ์',
                // 'img' => $uploadedFiles,
                // 'mime'=>$mimeType,
                'linkmail' => url("picshow/" . $noti->NotirepairId),
                // 'branchname'=>$req->branchname,
                // 'emailZone'=>$req->emailZone,
                // 'zonename'=>$req->zonename,
                'branch' => $req->email1,
                // 'branchname'=>$req->branch,
                'branchname' => $branchDisplay,
                //branch มาจาก <input type="text" name="branch" value="{{ $branchname }}">
                'name' => $req->session()->get('staffname'),
                // 'branchname'=>$branchname,

                //ใช้อันนี้
                // 'zone'=>$req->zone,
                'zone' => $req->email2,
                //zone มาจาก <input type="text" name="zone" value="{{ $zonename}}"> หน้าrepair2
                'staffname' => $req->zone,
                'equipmentname' => EquipmentRepository::getEquipmentnameByID($req->category)->equipmentName,
                'detail' => $req->detail
            ];
        }
        // dd($data);
        //   cc
        $toRecipient = $req->email3;
        $ccRecipients = [];

        if (!empty($req->email1)) {
            $ccRecipients[] = $req->email1;
        }
        if (!empty($req->email2)) {
            $ccRecipients[] = $req->email2;
        }
        $dateNotirepair = date("Ymd", strtotime($noti->DateNotirepair));
        $branchCode = $req->branchid;
        $today = Carbon::parse($noti->DateNotirepair)->toDateString();
        $dailyCount = Notirepair::whereDate('DateNotirepair', $today)->count();
        $paddedId = str_pad($dailyCount, 3, '0', STR_PAD_LEFT);
        // $subjectname = "เเจ้งปัญหา #MRO-" . $branchCode . "-" . $dateNotirepair . "-" . $paddedId;
        $JobId = "MRO-" . $branchCode . "-" . $dateNotirepair . "-" . $paddedId;
        $noti->JobId = $JobId;
        $noti->save();
        $subjectname = "แจ้งปัญหา #" . $JobId;
        // $equipmentname = EquipmentRepository::getEquipmentnameByID($req->category)->equipmentName;
        // $subjectname = "แจ้งซ่อมอุปกรณ์ " . $equipmentname . " จากสาขา " . $branchDisplay;

        Mail::to($toRecipient)
            ->cc($ccRecipients) // Add all CC recipients at once.
            ->send(new NotiMail($data, $subjectname));

        //ใช้อันนี้
        // Mail::to($req->email1)->send(new NotiMail($data));
        // Mail::to($req->email2)->send(new NotiMail($data));
        // Mail::to($req->email3)->send(new NotiMail($data));
        // dd("Email sent successfully!");
        // $recipients = [
        //     $req->email1,
        //     $req->email2,
        //     $req->email3,
        // ];

        // Mail::to($recipients)->send(new NotiMail($data));
        return redirect()->route('success');
    }


    public static function checkNotiRepair(Request $request)
    {
        $role = Session::get('role');

        if ($role === 'AdminTechnicianStore') {

            $searchTerm = $request->input('search');
            $statusFilter = $request->input('status');

            $latestStatusId = DB::connection('third')
                ->table('statustracking')
                ->select('NotirepairId', DB::raw('MAX(statustrackingId) as latest_id'))
                ->groupBy('NotirepairId');

            $query = NotiRepair::select(
                'notirepair.*',
                DB::raw("COALESCE(latest_status.status, 'ยังไม่ได้รับของ') as status"),
                'latest_status.statusDate as statusDate',
                'equipment.equipmentName as equipmentName'
            )
                ->leftJoin('equipment', 'equipment.equipmentId', '=', 'notirepair.equipmentId')
                ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
                    $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
                })
                ->leftJoin(
                    DB::raw(env('THIRD_DB_DATABASE') . '.statustracking as latest_status'),
                    function ($join) {
                        $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
                            ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
                    }
                );

            // --- เพิ่มเงื่อนไข "ยกเว้น" ของอินทีเรีย ตรงนี้ครับ ---
            $query->where(function ($q) {
                // $q->whereNotIn('equipment.TypeId', [3, 4])
                $q->whereNotIn('equipment.TypeId', [4])
                    ->orWhereNull('equipment.TypeId'); // เผื่อกรณีเคสที่ไม่มีข้อมูลอุปกรณ์ จะได้ไม่หลุดหายไป
            });
            // ------กรองข้อมูลเก่าออกด้วยการบันทึกสาขาลงในฐาน-------
            $query->whereNotNull('notirepair.branchCode')
                ->where('notirepair.branchCode', '!=', '');
            // 4.1 กรองตามสถานะ (เหมือนเดิม)
            if ($statusFilter) {
                if ($statusFilter === 'ยังไม่ได้รับของ') {
                    $query->where(function ($q) use ($statusFilter) {
                        $q->whereNull('latest_status.status')
                            ->orWhere('latest_status.status', '=', $statusFilter);
                    });
                } else {
                    $query->where('latest_status.status', '=', $statusFilter);
                }
            }

            // 4.2 ค้นหาด้วยคำ (เหมือนเดิม)
            if ($searchTerm) {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
                        ->orWhere('notirepair.JobId', 'like', "%$searchTerm%")
                        ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%")
                        ->orWhere('notirepair.branchCode', 'like', "%$searchTerm%")
                        ->orWhere('latest_status.status', 'like', "%$searchTerm%");
                });
            }

            $query->orderByRaw('COALESCE(latest_status.statusDate, notirepair.DateNotirepair) DESC');

            $branchNames = \App\Models\Mastbranchinfo::all()
                ->mapWithKeys(function ($item) {
                    return [trim($item->MBranchInfo_Code) => trim($item->Location)];
                })->toArray();

            $noti = $query->paginate(10)->withQueryString();

            return view('dashborad.notirepairlist', compact('noti', 'branchNames'));
        }

        return abort(403, 'Unauthorized');
    }


    //ปฏิเสธการซ่อม 
    public function rejectNotisRepair(Request $request, $notirepaitid)
    {
        $staffcode = Session::get('staffcode');
        $staffname = Session::get('staffname');

        try {
            DB::connection('third')->transaction(function () use ($notirepaitid, $staffcode, $staffname) {

                // 1. บันทึกลงตาราง statustracking (ประวัติ)
                DB::connection('third')->table('statustracking')->insert([
                    'NotirepairId' => $notirepaitid,
                    'status'       => 'ปฏิเสธการซ่อม',
                    'statusDate'   => now(),
                    'staffcode'    => $staffcode,
                    'staffname'    => $staffname
                ]);

                // 2. อัปเดตตารางหลัก (notirepair) เพื่อปิดงานทันที
                // ใช้ Logic เดียวกับ closedJobs แต่ระบุว่าเป็นการปฏิเสธ
                DB::connection('third')->table('notirepair')
                    ->where('NotirepairId', $notirepaitid)
                    ->update([
                        'closedJobs'    => 'ปฏิเสธการซ่อม', // ระบุผลการปิดงาน
                        'DateCloseJobs' => now()          // ลงวันที่ปิดงาน เพื่อไม่ให้งานค้างในระบบ
                    ]);
            });

            return redirect()->back()->with('success', "ปฏิเสธการแจ้งซ่อมรหัส $notirepaitid เรียบร้อยแล้ว");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
    public static function testLocation()
    {
        $location = NotirepairRepository::getNotirepairWithBranch();
        dd($location);
    }
    public static function reciveNotirepair($notirepaitid)
    {
        $recivenoti = NotiRepairRepository::getNotirepirById($notirepaitid);

        return view('dashborad.notripair', compact('recivenoti'));
    }

    //front ล่าสุด 13/1/69///
    public function acceptNotisRepair(Request $request, $notirepaitid)
    {

        $noti = NotiRepair::find($notirepaitid);

        if (!$noti) {
            return redirect()->back()->with('error', 'ไม่พบรายการแจ้งซ่อม');
        }
        // $JobId = $noti->JobId ?? $notirepaitid;
        $JobId = $noti->JobId;
        // 1. ตรวจสอบสถานะปัจจุบัน (ป้องกันการรับซ้ำ)
        $currentStatus = DB::connection('third')
            ->table('statustracking')
            ->where('NotirepairId', $notirepaitid)
            ->orderByDesc('statustrackingId')
            ->value('status');

        if ($currentStatus && $currentStatus !== 'ยังไม่ได้รับของ') {
            return redirect()->back()->with('error', 'รายการนี้ถูกรับแล้ว สถานะปัจจุบันคือ: ' . $currentStatus);
        }

        // 2. บันทึกสถานะใหม่ลงในตาราง statustracking
        DB::connection('third')
            ->table('statustracking')
            ->insert([
                'NotirepairId' => $notirepaitid,
                'status' => 'ได้รับของแล้ว',
                'staffcode' => Session::get('staffcode'),
                'staffname' => Session::get('staffname'),
                'statusDate' => Carbon::now(),

            ]);

        return redirect()->back()->with('success', 'รายการแจ้งซ่อมรหัส ' . $JobId . ' ได้รับเรื่องเรียบร้อยแล้ว');
    }




    public function closedJobs(Request $request, $notirepairid)
    {
        // 1. ค้นหาข้อมูลผ่าน Repo
        $noti = NotirepairRepository::findById($notirepairid);
        if (!$noti) {
            return redirect()->back()->with('error', 'ไม่พบรายการแจ้งซ่อม');
        }
        // เตรียม ID สำหรับแสดงผล (ถ้ามี JobId ให้ใช้ JobId ถ้าไม่มีให้ใช้ NotirepairId)
        $displayId = !empty($noti->JobId) ? $noti->JobId : $noti->NotirepairId;
        // 2. เช็คสถานะปัจจุบัน (ปรับปรุงเงื่อนไขตรงนี้)
        $currentStatus = NotirepairRepository::getCurrentStatus($notirepairid);

        // ตรวจสอบว่าสถานะต้องเป็น 'ได้รับของแล้ว' หรือมีคำว่า 'ซ่อมงานเสร็จแล้ว'
        // $isValidStatus = ($currentStatus === 'ได้รับของแล้ว' || str_contains($currentStatus, 'ซ่อมงานเสร็จแล้ว'));
        $isValidStatus = str_contains($currentStatus, 'ซ่อมงานเสร็จแล้ว');
        if (!$isValidStatus) {
            // return redirect()->back()->with('error', 'ไม่สามารถปิดงานได้ (สถานะปัจจุบันไม่ถูกต้อง)');
            return redirect()->back()->with('error', 'ไม่สามารถรับของคืนได้ เนื่องจากช่างยังซ่อมไม่เสร็จ');
        }


        $staffcode = Session::get('staffcode');
        $staffname = Session::get('staffname');

        try {
            DB::transaction(function () use ($notirepairid, $staffcode, $staffname) {
                // 1. อัปเดตตารางหลัก ให้เป็น 'ปิดงานเรียบร้อย' (รูปที่ 10)
                NotirepairRepository::closeJobInMainTable($notirepairid);

                // 2. บันทึกลงตาราง statustracking (ประวัติ)
                // ✅ แนะนำให้ใช้ 'ได้รับของคืนเรียบร้อย' ให้ตรงกับ ENUM ในรูปที่ 9 ครับ
                NotirepairRepository::updateStatusTracking(
                    $notirepairid,
                    'ได้รับของคืนเรียบร้อย',
                    $staffcode,
                    $staffname
                );
            });
            return redirect()->back()->with('success', "ปิดงานรหัส $displayId เรียบร้อยแล้ว");
            // return redirect()->back()->with('success', "ปิดงานรหัส $notirepairid เรียบร้อยแล้ว");
        } catch (\Exception $e) {
            return redirect()->back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }

    //dashbordAdminช่าง
    public function showUpdateStatusForm($notirepaitid)
    {
        // ดึงข้อมูลการแจ้งซ่อมที่ต้องการอัพเดต
        $updatenoti = StatustrackingRepository::getNotiDetails($notirepaitid);
        // if (!$updatenoti) {
        //     return redirect()->route('noti.list')->with('error', 'ไม่พบรายการแจ้งซ่อม');
        // }
        if (!$updatenoti) {
            // ✅✅ เช็ค Role ก่อนดีดกลับกรณีหาไม่เจอ
            if (Session::get('role') === 'Interior' || (Auth::check() && Auth::user()->role === 'Interior')) {
                return redirect()->route('interior.list')->with('error', 'ไม่พบรายการแจ้งซ่อม');
            }
            return redirect()->route('noti.list')->with('error', 'ไม่พบรายการแจ้งซ่อม');
        }
        // คืนค่า View dashborad.updatestatus
        return view('dashborad.updatestatus', compact('updatenoti'));
    }
    //dashbordAdminช่าง
    public static function editUpdateNoti($notirepairid)
    {
        $updatenoti = StatustrackingRepository::getNotiDetails($notirepairid);
        return view('dashborad.editnoti', compact('updatenoti'));
    }
    //edit
    // ฟังก์ชันแสดงหน้าแก้ไขข้อมูล
    public function editNoti($notirepaitid)
    {
        $noti = NotiRepair::find($notirepaitid);
        if (!$noti) {
            return redirect()->back()->with('error', 'ไม่พบรายการแจ้งซ่อม');
        }
        return view('dashborad.editnoti', compact('noti')); // สร้างไฟล์ view นี้แยกต่างหาก
    }


    public function updateNotiData(Request $request)
    {
        // $noti = NotiRepair::find($request->NotirepairId);
        $noti = NotiRepair::find($request->JobId);
        if ($noti) {
            $noti->equipmentName = $request->equipmentName;
            $noti->DeatailNotirepair = $request->DeatailNotirepair;
            $noti->save();

            // ✅✅ เช็ค Role ก่อน Redirect
            if (Session::get('role') === 'Interior' || (Auth::check() && Auth::user()->role === 'Interior')) {
                return redirect()->route('interior.list')->with('success', 'แก้ไขข้อมูลรหัส ' . ($noti->JobId ?? $noti->NotirepairId) . ' สำเร็จ');
            }

            return redirect()->route('noti.list')->with('success', 'แก้ไขข้อมูลรหัส ' . ($noti->JobId ?? $noti->NotirepairId) . ' สำเร็จ');
        }
        return redirect()->back()->with('error', 'เกิดข้อผิดพลาดในการแก้ไข');
    }
    //บันทึกการอัพเดทสถานะ
    public function updateStatus(Request $request)
    {
        $่jobId = $request->JobId;
        $notirepaitid = $request->NotirepairId;
        $statusData = $request->status;
        $statusDate = $request->statusDate;
        // $statusDate = Carbon::parse($request->statusDate)->format('d/m/Y'); //เดิมอันนี้เป็น เดือน/วัน/ปี
        // $statusDate = Carbon::createFromFormat('d/m/Y', $request->statusDate)->format('Y-m-d'); //เเต่ต้องมาพิมวันที่อยู่
        //status เป็นเเค่ชื่อที่ตั้งให้เหมือน name ใน html เเต่ตั้งชื่อให้เหมือน database
        $staffcode = Session::get('staffcode');
        $staffname = Session::get('staffname');
        // เรียกใช้ Repository เพื่ออัพเดตสถานะ
        StatustrackingRepository::updateNotiStatus($notirepaitid, $statusData, $statusDate, $staffcode, $staffname);
        // $displayId = $่jobId ?: $notirepaitid;
        $currentJob = Notirepair::where('NotirepairId', $notirepaitid)->first();
        $jobIdFromDB = $currentJob ? $currentJob->JobId : null;

        // เลือกใช้ JobId ถ้ามี ถ้าไม่มีให้ใช้ NotirepairId
        $displayId = !empty($jobIdFromDB) ? $jobIdFromDB : $notirepaitid;

        if (Session::get('role') === 'Interior' || (Auth::check() && Auth::user()->role === 'Interior')) {
            return redirect()->route('interior.list')
                ->with('success', 'อัพเดตสถานะรหัส ' . $displayId . ' เรียบร้อยแล้ว!')
                ->with('updated_id', $displayId);
        }

        // ถ้าเป็น Admin/Technician ให้กลับไปหน้าเดิม
        return redirect()->route('noti.list')
            ->with('success', 'อัพเดตสถานะรหัส ' . $displayId . ' เรียบร้อยแล้ว!')
            ->with('updated_id', $displayId);
    }
    //dashbord frontstore
    public static function getStatusNotreciveItem($notirepairid)
    {
        $noti = StatustrackingRepository::getLatestStatusByNotiRepairId($notirepairid);
        return $noti;
    }
    public static function getItemrRepair($notirepairid)
    {
        $noti = StatustrackingRepository::acceptNotirepair($notirepairid);
        return view('dashborad.storefront', compact('noti'));
    }

    public function getNotiForStoreFront(Request $request)
    {
        $role = Session::get('role');

        if ($role === 'Frontstaff') {

            // --- ส่วนที่ 1: ดึงรหัสสาขาและเตรียมการกรอง ---
            $staffcode = Session::get('staffcode');

            if (empty($staffcode)) {
                return back()->with('error', 'ไม่พบรหัสพนักงานใน Session กรุณาล็อกอินใหม่');
            }

            try {
                // ดึงรหัสสาขา
                $frontstaffBranchCode = PermissionBMRepository::getBranchCode($staffcode);
            } catch (\Throwable $th) {
                return back()->with('error', 'ไม่สามารถดึงข้อมูลสาขาจากตาราง PermissionBM ได้');
            }

            if (empty($frontstaffBranchCode)) {
                return back()->with('error', 'ไม่พบข้อมูลสาขาในตาราง permission_bm สำหรับพนักงานคนนี้');
            }

            // รับค่าคำค้นหา และ สถานะ
            // $searchTerm = $request->input('search');
            $searchTerm = trim($request->input('search'));
            $statusFilter = $request->input('status'); // <--- รับค่า status จากหน้า View

            // Subquery: หา statustrackingId ล่าสุด
            $latestStatusId = DB::connection('third')
                ->table('statustracking')
                ->select('NotirepairId', DB::raw('MAX(statustrackingId) as latest_id'))
                ->groupBy('NotirepairId');

            $query = NotiRepair::select(
                'notirepair.branch',
                'notirepair.*',
                DB::raw("COALESCE(latest_status.status, 'ยังไม่ได้รับของ') as status"),
                'latest_status.statusDate as statusDate',
                'equipment.equipmentName as equipmentName'
            )
                ->leftJoin('equipment', 'equipment.equipmentId', '=', 'notirepair.equipmentId')

                // 🛑 กรองสาขา (สำคัญมาก ต้องกรองก่อน Search)
                ->where('notirepair.branchCode', $frontstaffBranchCode)

                ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
                    $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
                })
                ->leftJoin(
                    DB::raw(env('THIRD_DB_DATABASE') . '.statustracking as latest_status'),
                    function ($join) {
                        $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
                            ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
                    }
                )
                ->orderBy('notirepair.DateNotirepair', 'desc');

            // --- ส่วนที่ 2: Logic การค้นหา (Text Search) ---
            if ($searchTerm) {
                $query->where(function ($q) use ($searchTerm) {
                    $q->where('notirepair.NotirepairId', 'like', "%$searchTerm%")
                        ->orWhere('notirepair.JobId', 'like', "%$searchTerm%")
                        ->orWhere('equipment.equipmentName', 'like', "%$searchTerm%")
                        ->orWhere('notirepair.DeatailNotirepair', 'like', "%$searchTerm%")
                        ->orWhere('latest_status.status', 'like', "%$searchTerm%")
                        ->orWhere('latest_status.statusDate', 'like', "%$searchTerm%");
                });
            }

            // --- ส่วนที่ 2.1: เพิ่ม Logic กรองสถานะ (Status Filter) ---
            if ($statusFilter) {
                if ($statusFilter === 'ยังไม่ได้รับของ') {
                    // กรณี "ยังไม่ได้รับของ" คือค่า Default เมื่อไม่มีในตาราง tracking (เป็น NULL) หรือมีสถานะนี้จริง
                    $query->where(function ($q) use ($statusFilter) {
                        $q->where('latest_status.status', '=', $statusFilter)
                            ->orWhereNull('latest_status.status'); // สำคัญ: ถ้าไม่มีข้อมูล Join ให้ถือว่าเป็น "ยังไม่ได้รับของ"
                    });
                } else {
                    // กรณีสถานะอื่นๆ กรองตามปกติ
                    $query->where('latest_status.status', '=', $statusFilter);
                }
            }

            // ใช้ paginate(10) และ withQueryString เพื่อให้กดเปลี่ยนหน้าแล้วค่าค้นหายังอยู่
            $noti = $query->paginate(10)->withQueryString();

            return view('dashborad.storefront', compact('noti'));
        }

        // กรณีไม่ใช่ Frontstaff
        return abort(403);
    }
    public function receiveBack($NotirepairId)
    {
        try {
            // บันทึกสถานะใหม่ลงในตาราง statustracking (DB ตัวที่สาม)
            DB::connection('third')->table('statustracking')->insert([
                'NotirepairId' => $NotirepairId,
                'status' => 'ปิดงาน (พนักงานรับของคืนแล้ว)',
                'statusDate' => now(),
                'staffcode' => Session::get('staffcode'),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            return back()->with('success', 'ยืนยันการรับอุปกรณ์คืนเรียบร้อยแล้ว');
        } catch (\Exception $e) {
            return back()->with('error', 'เกิดข้อผิดพลาด: ' . $e->getMessage());
        }
    }
    public static function checkall()
    {
        $check = StatustrackingRepository::getAllStatustracking();
        return $check;
    }
    //dashbordofficer
    public static function showState() {}
    //dashbord store 
    public static function NotiRepairHistory()
    {
        // $notirepairList = NotirepairRepository::HistoryNotirepair();
        // $notirepairList = NotirepairRepository::getAllNotirepairByadmin();
        $notirepairList = NotirepairRepository::HistoryNotirepair();
        // $equipmentList = EquipmentRepository::getallEquipment(); //เอาไอดีคนที่กดรับกดปิดงานฝั่งหน้าร้าน
        // dd($notirepairList);
        return view('dashborad.historynoti', compact('notirepairList'));
    }
    //dashbord AdminIt
    public static function ShowallNotirepair()
    {
        $notirepairList = NotirepairRepository::getAllNotiRepairWithDetails();
        return view('dashborad.adminall', compact('notirepairList'));
    }
    public function getCountNotirepair(Request $request)
    {
        $stats = NotirepairRepository::getDashboardStats();
        $chartStats = NotirepairRepository::getMonthlyStats();
        // แก้ Error withQueryString() โดยใช้ appends() แทน
        // สมมติว่าคุณมีการดึง list ข้อมูลในหน้านี้ด้วย
        // $items = $query->paginate(10)->appends($request->query());

        return view('dashborad.dashbord', [
            'countList'     => $stats['total'],
            'countComplete' => $stats['complete'],
            'countPending'  => $stats['pending'],
            'countItem'     => $stats['received'],
            'countWaiting'  => $stats['waitingClose'],

            // ข้อมูลกราฟเบื้องต้น
            // 'chart_labels'        => ['ม.ค.', 'ก.พ.', 'มี.ค.', 'เม.ย.', 'พ.ค.', 'มิ.ย.'],
            // 'chart_data_total'    => [0, 0, 0, 0, 0, 0], 
            // 'chart_data_finished' => [0, 0, 0, 0, 0, 0],
            'chart_labels'        => $chartStats['labels'],
            'chart_data_total'    => $chartStats['total'],
            'chart_data_finished' => $chartStats['finished'],
        ]);
    }
    public static function getCountComplteStatus()
    {
        $countComplete = StatustrackingRepository::CountCompleteStatus();
        return view('dashborad.dashbord', compact('countComplete'));
    }
    //old เเบบไม่เเบ่งงาน
    //     public function officerTracking(Request $request)
    //     {
    //     $search = $request->input('search');
    //     $status = $request->input('status');

    //     // 1. ดึงรายการ (Repository กรองแค่ branchCode ไม่ได้กรอง TypeId)
    //     $jobs = NotirepairRepository::getTrackingListForAdmin($search, $status, 10)
    //                 ->appends($request->query());

    //     // 2. คำนวณยอด (ใช้ Logic เดียวกับ Repository เป๊ะๆ)
    //     $baseQuery = DB::connection('third')->table('notirepair')
    //         ->whereNotNull('notirepair.branchCode')
    //         ->where('notirepair.branchCode', '!=', '');
    //         // ลบเงื่อนไข TypeId [3,4] ออกเพื่อให้ยอดตรงกับที่ Repository ดึงมา 21 งาน

    //     // ยอดรวมทั้งหมด (นับจากฐานข้อมูลที่กรอง branchCode แล้ว)
    //     $totalCount = (clone $baseQuery)->count();

    //     // งานที่รอดำเนินการ
    //     // $pendingCount = (clone $baseQuery)
    //     //     ->where('closedJobs', '=', 'ยังไม่ปิดงาน')
    //     //     ->count();

    //     // // งานที่ปิดงานแล้ว
    //     // $closedJobsCount = (clone $baseQuery)
    //     //     ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
    //     //     ->count();
    //     $pendingCount = (clone $baseQuery)
    //     ->where(function($q) {
    //         $q->where('closedJobs', '=', 'ยังไม่ปิดงาน')
    //           ->orWhereNull('closedJobs')  // <--- เพิ่มบรรทัดนี้เพื่อดึงงานเก่าที่เป็น NULL
    //           ->orWhere('closedJobs', '=', ''); // เผื่อกรณีเป็นค่าว่าง String
    //     })
    //     ->count();

    // // งานที่ปิดงานแล้ว (เช็คเฉพาะรายการที่มีการระบุว่าไม่ใช่ 'ยังไม่ปิดงาน' และห้ามเป็น NULL)
    // $closedJobsCount = (clone $baseQuery)
    //     ->whereNotNull('closedJobs')
    //     ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
    //     ->where('closedJobs', '!=', '')
    //     ->count();
    //     // 3. ดึงชื่อสาขา
    //     $branchNames = \App\Models\Mastbranchinfo::all()
    //         ->mapWithKeys(function ($item) {
    //             return [trim($item->MBranchInfo_Code) => trim($item->Location)];
    //         })->toArray();

    //     return view('dashborad.office', compact(
    //         'jobs', 'totalCount', 'pendingCount', 'closedJobsCount', 'branchNames'
    //     ));
    // }
    //เเบ่งงาน
    public function officerTracking(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $jobType = $request->input('job_type'); // รับค่าที่เพิ่มมาใหม่

        $jobs = NotirepairRepository::getTrackingListForAdmin($search, $status, 10, $jobType)
            ->appends($request->query()); // <--- ใช้ตัวนี้แทน withQueryString()

        $baseQuery = DB::connection('third')->table('notirepair')
            ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId') // Join เพื่อกรอง TypeId
            ->whereNotNull('notirepair.branchCode')
            ->where('notirepair.branchCode', '!=', '')
            ->where(function ($q) {
                // $q->whereNotIn('equipment.TypeId', [3, 4]) 
                $q->whereNotIn('equipment.TypeId', [4])
                    // กรอง Interior ออก (ถ้าต้องการให้ยอดนับเฉพาะ Store)
                    ->orWhereNull('equipment.TypeId');
            });
        // กรองตามประเภทงานสำหรับตัวเลข Dashboard
        if ($jobType === 'interior') {
            // $baseQuery->whereIn('equipment.TypeId', [3, 4]);
            $baseQuery->whereIn('equipment.TypeId', [4]);
        } elseif ($jobType === 'store') {
            $baseQuery->where(function ($q) {
                // $q->whereNotIn('equipment.TypeId', [3, 4])->orWhereNull('equipment.TypeId');
                $q->whereNotIn('equipment.TypeId', [4])->orWhereNull('equipment.TypeId');
            });
        }
        // ยอดรวมทั้งหมด (ทุกอย่างในระบบ)
        $totalCount = (clone $baseQuery)->count();

        // งานที่รอดำเนินการ (เช็คจากฟิลด์ closedJobs ว่ายังเป็น 'ยังไม่ปิดงาน')
        $pendingCount = (clone $baseQuery)
            ->where('closedJobs', '=', 'ยังไม่ปิดงาน')
            ->count();

        // งานที่ปิดงานแล้ว (เช็คจากฟิลด์ closedJobs ว่า "ไม่ใช่" 'ยังไม่ปิดงาน')
        // วิธีนี้จะแม่นยำกว่าการเช็คคำว่า 'ปิดงานเรียบร้อย' ตรงๆ เพราะบางทีใน DB อาจมีค่าอื่น
        $closedJobsCount = (clone $baseQuery)
            ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
            ->count();

        // 3. ดึงชื่อสาขา (เหมือนเดิม)
        $branchNames = \App\Models\Mastbranchinfo::all()
            ->mapWithKeys(function ($item) {
                return [trim($item->MBranchInfo_Code) => trim($item->Location)];
            })->toArray();
        // ใช้ paginate(10) และ withQueryString เพื่อให้กดเปลี่ยนหน้าแล้วค่าค้นหายังอยู่
        return view('dashborad.office', compact(
            'jobs',
            'totalCount',
            'pendingCount',
            'closedJobsCount',
            'branchNames'
        ));
    }
    //วันนี้
    // public function officerTracking(Request $request)
    // {
    //     $search = $request->input('search');
    //     $status = $request->input('status');

    //     // 1. ดึงข้อมูลรายการ (ใช้ Repo เดิม ซึ่งดึง "ทุกอุปกรณ์" อยู่แล้ว ไม่มีการกรอง TypeId ออก)
    //     // $jobs = NotirepairRepository::getTrackingListForAdmin($search, $status);
    //     // $jobs = NotirepairRepository::getTrackingListForAdmin($search, $status, 10)
    //     // ->withQueryString();
    //     $jobs = NotirepairRepository::getTrackingListForAdmin($search, $status, 10)
    //         ->appends($request->query()); // <--- ใช้ตัวนี้แทน withQueryString()
    //     // 2. คำนวณยอดจากตารางหลัก (notirepair) เพื่อให้ 1 ใบแจ้งซ่อม = 1 หน่วยนับ
    //     // $baseQuery = DB::connection('third')->table('notirepair');
    //     // 2. คำนวณยอด - ต้องกรองไฟล์เก่าออกเพื่อให้ตัวเลขตรงกับที่เห็นในตาราง
    //     $baseQuery = DB::connection('third')->table('notirepair')
    //         ->leftJoin('equipment', 'notirepair.equipmentId', '=', 'equipment.equipmentId') // Join เพื่อกรอง TypeId
    //         ->whereNotNull('notirepair.branchCode')
    //         ->where('notirepair.branchCode', '!=', '')
    //         ->where(function ($q) {
    //             $q->whereNotIn('equipment.TypeId', [3, 4]) // กรอง Interior ออก (ถ้าต้องการให้ยอดนับเฉพาะ Store)
    //                 ->orWhereNull('equipment.TypeId');
    //         });
    //     // ยอดรวมทั้งหมด (ทุกอย่างในระบบ)
    //     $totalCount = (clone $baseQuery)->count();

    //     // งานที่รอดำเนินการ (เช็คจากฟิลด์ closedJobs ว่ายังเป็น 'ยังไม่ปิดงาน')
    //     $pendingCount = (clone $baseQuery)
    //         ->where('closedJobs', '=', 'ยังไม่ปิดงาน')
    //         ->count();

    //     // งานที่ปิดงานแล้ว (เช็คจากฟิลด์ closedJobs ว่า "ไม่ใช่" 'ยังไม่ปิดงาน')
    //     // วิธีนี้จะแม่นยำกว่าการเช็คคำว่า 'ปิดงานเรียบร้อย' ตรงๆ เพราะบางทีใน DB อาจมีค่าอื่น
    //     $closedJobsCount = (clone $baseQuery)
    //         ->where('closedJobs', '!=', 'ยังไม่ปิดงาน')
    //         ->count();

    //     // 3. ดึงชื่อสาขา (เหมือนเดิม)
    //     $branchNames = \App\Models\Mastbranchinfo::all()
    //         ->mapWithKeys(function ($item) {
    //             return [trim($item->MBranchInfo_Code) => trim($item->Location)];
    //         })->toArray();
    //     // ใช้ paginate(10) และ withQueryString เพื่อให้กดเปลี่ยนหน้าแล้วค่าค้นหายังอยู่
    //     return view('dashborad.office', compact(
    //         'jobs',
    //         'totalCount',
    //         'pendingCount',
    //         'closedJobsCount',
    //         'branchNames'
    //     ));
    // }
    //ล่าสุด 5/2
    public function interiorNotiRepair(Request $request)
    {
        // 1. ตรวจสอบสิทธิ์แบบ Early Return (ถ้าไม่ใช่ Interior ให้ดีดออกทันที)
        // การเขียนแบบนี้ทำให้ไม่ต้องใส่ else และป้องกันหน้าขาว
        if (Session::get('role') !== 'Interior') {
            return abort(403, 'Unauthorized: คุณไม่มีสิทธิ์เข้าถึงหน้านี้');
        }

        // --- เริ่มการทำงาน (เมื่อเป็น Interior แน่นอนแล้ว) ---
        $staffcode = Session::get('staffcode');
        $searchTerm = trim($request->input('search'));
        $statusFilter = $request->input('status');

        // Subquery หา status ล่าสุด
        $latestStatusId = DB::connection('third')
            ->table('statustracking')
            ->select('NotirepairId', DB::raw('MAX(statustrackingId) as latest_id'))
            ->groupBy('NotirepairId');

        // Query หลัก
        $query = NotiRepair::select(
            'notirepair.*',
            DB::raw("COALESCE(latest_status.status, 'ยังไม่ได้รับของ') as status"),
            'latest_status.statusDate as statusDate',
            'equipment.equipmentName as equipmentName',
            'equipment.TypeId'
        )
            ->leftJoin('equipment', 'equipment.equipmentId', '=', 'notirepair.equipmentId')
            ->leftJoinSub($latestStatusId, 'latest_id_table', function ($join) {
                $join->on('notirepair.NotirepairId', '=', 'latest_id_table.NotirepairId');
            })
            ->leftJoin(
                // แนะนำ: หากขึ้น Production ควรใช้ config('database.connections.third.database') แทน env()
                DB::raw(env('THIRD_DB_DATABASE') . '.statustracking as latest_status'),
                function ($join) {
                    $join->on('latest_status.NotirepairId', '=', 'notirepair.NotirepairId')
                        ->on('latest_status.statustrackingId', '=', 'latest_id_table.latest_id');
                }
            )
            // *** Interior เห็นเฉพาะ Type 3 และ 4 ***

            //ดึงสาขาเพื่อกรองข้อมูลใหม่ไม่เอาข้อมูลเก่า
            // ->whereIn('equipment.TypeId', [3, 4]);
            ->whereIn('equipment.TypeId',[4]);
        $query->whereNotNull('notirepair.branchCode')
            ->where('notirepair.branchCode', '!=', '');
        // --- Search Logic ---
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

        // --- Status Filter Logic ---
        if ($statusFilter) {
            if ($statusFilter === 'ยังไม่ได้รับของ') {
                $query->where(function ($q) use ($statusFilter) {
                    $q->whereNull('latest_status.status')
                        ->orWhere('latest_status.status', '=', $statusFilter);
                });
            } else {
                $query->where('latest_status.status', '=', $statusFilter);
            }
        }

        // Ordering & Pagination
        $query->orderByRaw('COALESCE(latest_status.statusDate, notirepair.DateNotirepair) DESC');
        $noti = $query->paginate(10)->withQueryString();

        // ดึงชื่อสาขา
        $branchNames = \App\Models\Mastbranchinfo::all()
            ->mapWithKeys(function ($item) {
                return [trim($item->MBranchInfo_Code) => trim($item->Location)];
            })->toArray();

        // Return View
        // *** เช็คชื่อโฟลเดอร์ให้ชัวร์ครับ: dashboard หรือ dashborad ***
        // ถ้าโฟลเดอร์ชื่อ dashboard (ถูกหลัก) ให้แก้เป็น view('dashboard.interior', ...)
        return view('dashborad.interior', compact('noti', 'branchNames'));
    }
}
