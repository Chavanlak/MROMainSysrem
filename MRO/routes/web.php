<?php

use App\Http\Controllers\UserController;

use App\Http\Controllers\EmailController;
use App\Http\Controllers\MastbranchinfoController;
use App\Http\Controllers\NotiRepairController;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\FileUploadController;
use App\Mail\EmailCenter;
use App\Mail\TestMail;
// use App\Http\Controllers\NotiRepairContoller;
use App\Http\Controllers\StatustrackingController;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Mail;
use App\Http\Controllers\ExportController;
use Illuminate\Support\Facades\Route;


Route::get('/logintest',function(){
    return view('login');
});

// Route::get('/',function(){
//     return view('index');
// });


Route::get('/',[UserController::class, 'login'])->name('login');
Route::get('/testlog',[UserController::class, 'login'])->name('login');
Route::post('/loginpost',[UserController::class,'loginPost']);

Route::get('logineror',[UserController::class,'logineror']);

Route::post('/logout', [UserController::class, 'logout'])->name('logout');

Route::get('/send-multiple-gmails', [EmailController::class, 'sendMultipleGmails']);
Route::get('/branch', [MastbranchinfoController::class, 'getselectBranch']);
Route::post('/branchpost', [MastbranchinfoController::class, 'saveBranch']);
Route::get('/Zone',[NotiRepairController::class,'showallManegers']);


Route::middleware(['customauth'])->group(function () {
    
    Route::get('/repair', [NotiRepairController::class, 'ShowRepairForm']);
    Route::get('/repair/repair2', [EquipmentController::class, 'ShowAllEquipment']);
    // Route::get('/repairBM', [NotiRepairController::class, 'ShowRepairFormBM']);
    Route::get('/backtorepair', [EquipmentController::class, 'backtorepair']);
    Route::post('/repair/submit', [NotiRepairController::class, 'saveNotiRepair']);
});


Route::get('/repair/mail', [NotiRepairController::class, 'getemail'])->middleware('customauth');
Route::get('/uploadfile',[FileUploadController::class,'createFile']);
// Route::post('/store',[FileUploadController::class,'uploadeFile']);
Route::post('/store',[FileUploadController::class,'store']);


Route::get('/email', function () {
    $name = 'Test Mail';
    Mail::to('tgirepaircenter@gmail.com')->send(new TestMail($name));

});
Route::get('/testmail', [EmailController::class, 'sendEmailTother']);
Route::get('/emailpic', [EmailController::class, 'saveNotiRepair']);

Route::get('/sendmail', [EmailController::class, 'index']);
Route::get('/picshow/{notirepairId}',[FileUploadController::class,'getPicturePathfromNotiRepairId']);

Route::get('/email', function () {
    return view('email');
});
Route::get('/success', function () {
    return view('success');
})->middleware('customauth')->name('success');

Route::middleware(['RoleMiddleware:AdminTechnicianStore'])->group(function () {
    
    // หน้า Dashboard รายการแจ้งซ่อม
    Route::get('/noti', [NotiRepairController::class, 'checkNotiRepair'])->name('noti.list');

    // หน้าฟอร์มอัพเดตสถานะ (GET)
    Route::get('/updatestatus/form/{notirepaitid}', [NotiRepairController::class, 'showUpdateStatusForm'])->name('noti.show_update_form');
    //เเก่้ไขสถานะ
    Route::get('/noti/edit/{notirepaitid}', [NotiRepairController::class, 'editUpdateNoti'])->name('noti.edit');
    // ปุ่มบันทึกสถานะใหม่ (POST Form)
    Route::post('/updaterecive', [NotiRepairController::class, 'updateStatus'])->name('notiupdate');
    Route::post('/noti/accept/{notirepaitid}', [NotiRepairController::class, 'acceptNotisRepair'])->name('noti.accept');
// Route สำหรับการปฏิเสธซ่อม
    Route::post('/noti/reject/{notirepaitid}', [NotiRepairController::class, 'rejectNotisRepair'])->name('noti.reject');
    

});

Route::middleware(['RoleMiddleware:Interior'])->group(function () {
    
    // Dashboard (อันนี้ถูกแล้ว)
    Route::get('/interior/noti', [NotiRepairController::class, 'interiorNotiRepair'])->name('interior.list');

    // --- แก้ URL ให้มี /interior นำหน้า และเปลี่ยนชื่อ Route ---
    
    // หน้าฟอร์มอัปเดตสถานะ (แก้ไข URL)
    Route::get('/interior/updatestatus/form/{notirepaitid}', [NotiRepairController::class, 'showUpdateStatusForm'])->name('interior.show_update_form');
    
    // แก้ไขสถานะ (แก้ไข URL และเปลี่ยนชื่อเป็น interior.edit)
    Route::get('/interior/noti/edit/{notirepaitid}', [NotiRepairController::class, 'editUpdateNoti'])->name('interior.edit');
    
    // ปุ่มบันทึก (แก้ไข URL)
    Route::post('/interior/updaterecive', [NotiRepairController::class, 'updateStatus'])->name('interior.update');

    // ปุ่มรับงาน/ปฏิเสธงาน (แก้ไข URL)
    Route::post('/interior/noti/accept/{notirepaitid}', [NotiRepairController::class, 'acceptNotisRepair'])->name('interior.accept');
    Route::post('/interior/noti/reject/{notirepaitid}', [NotiRepairController::class, 'rejectNotisRepair'])->name('interior.reject');
});


    


Route::middleware(['RoleMiddleware:Frontstaff'])->group(function () {

    // หน้า Dashboard สำหรับหน้าร้าน
    Route::get('/noti/storefront', [NotiRepairController::class, 'getNotiForStoreFront'])->name('noti.storefront');
        // ปุ่มกดรับของ (POST Action)
    // Route::post('/noti/accept/{notirepaitid}', [NotiRepairController::class, 'acceptNotisRepair'])->name('noti.accept');
    Route::post('/noti/close/{notirepaitid}', [NotiRepairController::class, 'closedJobs'])->name('noti.close');

});
Route::get('/ofiicer',[NotiRepairController::class,'officerTracking'])->name('officer.tracking')->middleware('RoleMiddleware:AdminOfficer');


Route::post('/logoutstore', [UserController::class, 'logoutstore']);

Route::get('/ch',[NotiRepairController::class,'checkall']);

// Route::get('/admin',function(){
//     return view('dashborad.admin');
// });
Route::get('/addemail',[EmailController::class,'showEmail'])->name('addemail');
Route::post('/emailpost',[EmailController::class,'getEmailByAdmin']);

Route::post('/typenamepost',[EmailController::class,'getEquipmenttypeByAdmin']);
Route::post('/equipmentpost',[EmailController::class,'getEquipmentByAdmin']);

//delete
Route::get('/deleteequipment/{equipmentId}',[EmailController::class,'removeEquipment']);

//allnotirepair
Route::get('/showallnoti',[NotiRepairController::class,'ShowallNotirepair']);
Route::get('/cm',function(){
    return view('cm');
});

Route::get('/export-repair', [ExportController::class, 'exportRepairReport'])->name('export.repair');

//dashbord
Route::get('/countnotirpair',[NotiRepairController::class,'getCountNotirepair']);
//his
Route::get('/history',[NotiRepairController::class,'NotiRepairHistory']);
// Route::get('/history', function () {
//     return view('dashborad.historynoti');
// });

//check branch
Route::get('/branchuser',[NotiRepairController::class,'ShowBranch']);
