<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Session;

use App\Repository\MastbranchRepository;
use App\Models\Mastbranchinfo;
use Illuminate\Http\Request;

class MastbranchinfoController extends Controller
{
    // public static function getBranchInfo()
    // {
    //    $branches = MastbranchRepository::selectbranch();
    //    return view('repair', ['branches' => $branches]);
    // }
    public static function showallBranch()
    {
        $branches = MastbranchRepository::getallBranch();
        return view('testmail', ['branches' => $branches]);
    }
    // public static function pullBranch(){
    //     return view('repair');
    // }
    public static function getselectBranch()
    {
        $branch = MastbranchRepository::selectbranch();
        return view('branch', compact('branch'));
    }
  

    public function saveBranch(Request $request)
{
    // ตรวจสอบค่าที่รับมาจาก dropdown ชื่อ "branch"
    dd($request->branch); 

    $request->validate([
        'branch' => 'required|string',
    ]);

    $branch = Mastbranchinfo::where('MBranchInfo_Code', $request->branch)->first();

    if (!$branch) {
        return redirect()->back()->with('error', 'ไม่พบสาขาที่เลือก');
    }

    Session::put('MBranchInfo_Code', $branch->MBranchInfo_Code);
    Session::put('Location', $branch->Location);

    return redirect()->back()->with('success', 'ยืนยันสาขาแล้ว: ' . $branch->Location);
}


    public static function getemail(Request $req){
        $branchmail = MastbranchRepository::getallBranchEmail();
        return view('repair2',compact('branchmail'));
        // dd($branchmail);
        // return redirect("/repair2")->with('branchmail', $branchmail);
    }


  


}
