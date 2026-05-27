@extends('layout.mainlayout')

@section('title', 'รายการแจ้งซ่อม (หน้าร้าน)')

@section('content')
    <h5 class="fw-bold text-dark mb-3">
        <i class="bi bi-list-task"></i> รายการแจ้งซ่อมทั้งหมด (หน้าร้าน)
    </h5>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <i class="bi bi-check-circle-fill me-2"></i> {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
    @endif
    <div class="card-body p-3">
        {{-- action="" ปล่อยว่างไว้เพื่อให้ส่งค่ากลับมาที่หน้าเดิม --}}
        <form action="" method="GET">
            <div class="row g-2 align-items-center">

                {{-- 1. ช่องค้นหา (ปรับให้แคบลงเป็น col-lg-4 ตามที่ขอ) --}}
                <div class="col-12 col-lg-4">
                    <div class="input-group position-relative shadow-none border rounded-3">
                        <span class="input-group-text bg-transparent border-0 pe-1">
                            <i class="bi bi-search text-muted"></i>
                        </span>
                        <input type="text" name="search" class="form-control border-0 ps-2 pe-5"
                            placeholder="ค้นหา รหัส, อุปกรณ์.." value="{{ request('search') }}"
                            style="box-shadow: none; background: transparent;">

                        {{-- ปุ่ม X สำหรับล้างคำค้นหา --}}
                        @if (request('search'))
                            <a href="{{ url()->current() }}"
                                class="position-absolute end-0 top-50 translate-middle-y me-2 text-muted"
                                style="z-index: 5;">
                                <i class="bi bi-x-circle-fill"></i>
                            </a>
                        @endif
                    </div>
                </div>

                {{-- 2. ตัวเลือกสถานะ (ให้กว้างขึ้นเป็น col-lg-6 เพื่อให้อ่านสถานะยาวๆ ได้ครบ) --}}
                {{-- <div class="col-8 col-lg-2">
                    <select name="status" class="form-select border rounded-3 shadow-none">
                        <option value="">ทุกสถานะ</option>
                        @php
                            $statuses = [
                                'ยังไม่ได้รับของ',
                                'ได้รับของแล้ว',
                                'ส่งSuplierแล้ว',
                                'กำลังดำเนินการซ่อม | ช่างStore',
                                'ซ่อมงานเสร็จแล้ว | ช่างStore',
                                'ซ่อมงานเสร็จแล้ว | Supplier',
                                'ได้รับของคืนเรียบร้อย',
                                'ปฏิเสธการซ่อม',
                            ];
                        @endphp
                        @foreach ($statuses as $st)
                            <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>
                                {{ $st }}
                            </option>
                        @endforeach
                       
                    </select>
                </div> --}}
                <div class="col-8 col-lg-2">
                    <select name="status" class="form-select border rounded-3 shadow-none">
                        <option value="">ทุกสถานะ</option>
                        @php
                            $statuses = [
                                'ยังไม่ได้รับของ' => 'ยังไม่ดำเนินการ',
                                'ได้รับของแล้ว' => 'ได้รับงานซ่อมแล้ว',
                                'ส่งSuplierแล้ว' => 'ส่งSuplierแล้ว',
                                'กำลังดำเนินการซ่อม | ช่างStore' => 'กำลังดำเนินการซ่อม | ช่างStore',
                                'ซ่อมงานเสร็จแล้ว | ช่างStore' => 'ซ่อมงานเสร็จแล้ว | ช่างStore',
                                'ซ่อมงานเสร็จแล้ว | Supplier' => 'ซ่อมงานเสร็จแล้ว | Supplier',
                                'ได้รับของคืนเรียบร้อย' => 'ปิดงานเรียบร้อย',
                                // 'ปิดงานเรียบร้อย' => 'ปิดงานเรียบร้อย',
                                'ปฏิเสธการซ่อม' => 'ปฏิเสธการซ่อม',
                            ];
                        @endphp
                        
                        @foreach ($statuses as $val => $label)
                            <option value="{{ $val }}" {{ request('status') == $val ? 'selected' : '' }}>
                                {{ $label }}
                            </option>
                        @endforeach
                    </select>
                </div>
                {{-- 3. ปุ่มค้นหา --}}
                <div class="col-4 col-lg-1">
                    <button type="submit" class="btn btn-primary w-100 fw-bold rounded-3">
                        <i class="bi bi-search me-1"></i> ค้นหา
                    </button>
                </div>

            </div>
        </form>
    </div>
    {{-- Desktop View --}}
    <div class="card shadow-sm d-none d-md-block border-0">
        <div class="card-body table-responsive">
            <table id="storeTable" class="table table-hover align-middle">
                {{-- <thead class="table-primary text-center">
                    <tr>
                        <th style="width: 12%">รหัสแจ้งซ่อม</th>
                        <th style="width: 15%">อุปกรณ์</th>
                        <th style="width: 25%">รายละเอียด</th>
                        <th style="width: 12%">วันที่แจ้ง</th>
                        <th style="width: 12%">อัปเดตล่าสุด</th>
                        <th style="width: 12%">สถานะ</th>
                        <th style="width: 12%">จัดการ</th>
                    </tr>
                </thead> --}}
                <thead class="table-primary text-center">
                    <tr>
                        <th class="text-center">ลำดับ</th>
                        <th class="text-center">รหัสแจ้งซ่อม</th>
                        <th class="text-center">อุปกรณ์</th>
                        <th class="text-center">รายละเอียด</th>
                        <th class="text-center">วันที่แจ้งซ่อม</th>
                        <th class="text-center">อัปเดตล่าสุด</th>
                        <th class="text-center">สถานะปัจจุบัน</th>
                        <th class="text-center">จัดการ</th>
                    </tr>
                </thead>
                <tbody class="text-center">
                    @foreach ($noti as $item)
                        @php
                            $status = $item->status ?? 'ยังไม่ได้รับของ';
                            $isRefused = str_contains($status, 'ปฏิเสธการซ่อม');
                            $isClosed = $item->closedJobs === 'ปิดงานเรียบร้อย';
                            // $isClosed = ($item->closedJobs === 'ปิดงานเรียบร้อย') || $isRefused;
                            $isRepairFinished = str_contains($status, 'ซ่อมงานเสร็จแล้ว');

                            // กำหนดสี Badge
                            $color = $isClosed ? 'success' : ($isRepairFinished ? 'info' : 'secondary');
                            if ($status === 'ยังไม่ได้รับของ') {
                                $color = 'danger';
                            }
                            if ($status === 'ได้รับของแล้ว') {
                                $color = 'primary';
                            }

                            $displayStatus = $isClosed
                                ? // ? // ? 'ปิดงานเรียบร้อย': ($isRepairFinished? 'ซ่อมเสร็จสิ้น': $status);
                                // 'ปิดงานเรียบร้อย'
                                // : ($isRepairFinished
                                //     ? 'ซ่อมเสร็จสิ้น'
                                //     : ($status === 'ยังไม่ได้รับของ'
                                //         ? 'ยังไม่ดำเนินการ'
                                //         : $status));
                                'ปิดงานเรียบร้อย'
                                : ($isRepairFinished
                                    ? 'ซ่อมเสร็จสิ้น'
                                    : match ($status) {
                                        'ยังไม่ได้รับของ' => 'ยังไม่ดำเนินการ',
                                        'ได้รับของแล้ว' => 'ได้รับงานซ่อมแล้ว', // เพิ่มบรรทัดนี้
                                        default => $status,
                                    });
                        @endphp
                        <tr>
                            <td>
                                {{-- สูตร: (หน้าปัจจุบัน - 1) * จำนวนต่อหน้า + ลำดับในหน้านี้ --}}
                                {{ ($noti->currentPage() - 1) * $noti->perPage() + $loop->iteration }}
                            </td>
                            <td>
                                <span class="text-primary fw-bold" style="font-size: 0.75rem;">
                                    #{{ $item->JobId ?? $item->NotirepairId }}
                                </span>
                            </td>
                            <td class="fw-bold">{{ $item->equipmentName }}</td>
                            {{-- <td class="text-start small">
                                <div class="text-truncate" style="max-width: 250px;" title="{{ $item->DeatailNotirepair }}">
                                    {{ $item->DeatailNotirepair }}
                                </div>
                            </td> --}}
                            <td class="text-start small">
                                <div style="white-space: normal; min-width: 250px;">
                                    {{ $item->DeatailNotirepair }}
                                </div>
                                {{-- //ตัดให้เหลือ2บรรทัด  --}}
                                {{-- <div class="text-truncate-multiline" title="{{$item->DeatailNotirepair}}">{{$item->DeatailNotirepair}}</div> --}}
                            </td>
                            {{-- <td class="text-start small">
                                <div class="text-truncate-multiline clickable-detail" 
                                     title="คลิกเพื่อดูรายละเอียด"
                                     onclick="showFullDetail('{{ $item->NotirepairNo }}', '{{ addslashes($item->DeatailNotirepair) }}')"
                                     style="cursor: pointer;">
                                    {{ $item->DeatailNotirepair }}
                                </div>
                            </td> --}}
                            {{-- <td class="text-start small">
                                <div style="
                                    display: -webkit-box;
                                    -webkit-line-clamp: 3;           /* โชว์สูงสุด 3 บรรทัด (แก้เลขได้) */
                                    -webkit-box-orient: vertical;
                                    overflow: hidden;
                                    white-space: normal;             /* ให้ตัดคำลงบรรทัดใหม่ได้ */
                                    min-width: 250px;
                                " title="{{ $item->DeatailNotirepair }}">
                                    {{ $item->DeatailNotirepair }}
                                </div>
                            </td> --}}
                            <td class="small">
                                {{ $item->DateNotirepair ? date('d-m-Y H:i', strtotime($item->DateNotirepair)) : '-' }}
                            </td>
                            <td class="small">
                                {{ $item->statusDate ? date('d-m-Y H:i', strtotime($item->statusDate)) : '-' }}</td>
                            <td>
                                <span class="badge bg-{{ $color }} fw-normal">{{ $displayStatus }}</span>
                            </td>
                            <td>
                                <div class="d-flex justify-content-center">
                                    @if ($isClosed || $isRefused)
                                        {{-- <span class="text-success small fw-bold"><i class="bi bi-check-circle-fill"></i> สำเร็จ</span> --}}
                                        <span class="text-success small fw-bold"><i class="bi bi-check-circle-fill"></i>
                                            ปิดงานเรียบร้อย</span>
                                    @elseif ($isRepairFinished)
                                        <button type="button"
                                            class="btn btn-info btn-sm px-3 text-white fw-bold btn-receive-back"
                                            data-id="{{ $item->NotirepairId }}"
                                            data-jobid="{{ $item->JobId ?? $item->NotirepairId }}"
                                            data-name="{{ $item->equipmentName }}">
                                            <i class="bi bi-arrow-repeat"></i> รับของคืน/ปิดงาน
                                        </button>
                                        <form id="form-receive-{{ $item->NotirepairId }}"
                                            action="{{ route('noti.close', $item->NotirepairId) }}" method="POST"
                                            style="display: none;">
                                            @csrf
                                        </form>
                                    @else
                                        <span class="text-muted small italic">รอช่างดำเนินการ</span>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

   {{-- Mobile View: แสดงเฉพาะจอเล็กกว่า 768px --}}
<div class="d-md-none">
    @foreach ($noti as $item)
        @php
            // 1. ดึงสถานะตั้งต้น
            $status = $item->status ?? 'ยังไม่ได้รับของ';

            // 2. เช็คเงื่อนไขสถานะ (อิงตามความต้องการของคุณ)
            // เช็คว่าปิดงานโดยสมบูรณ์หรือยัง (รวมถึงการเช็คจาก property อื่นถ้ามี)
            $isClosed = ($status === 'ได้รับของคืนเรียบร้อย' || ($item->closedJobs ?? '') === 'ปิดงานเรียบร้อย');
            
            // เช็คปฏิเสธการซ่อม (Exact Match)
            $isRefused = ($status === 'ปฏิเสธการซ่อม');
            
            // เช็คซ่อมเสร็จแล้ว (Store/Supplier) เพื่อรอปิดงาน
            $isRepairFinished = str_contains($status, 'ซ่อมงานเสร็จแล้ว');

            // 3. กำหนดคำที่จะแสดงผลบน Badge (Display Text)
            $displayStatus = match (true) {
                $isClosed => 'ปิดงานเรียบร้อย',
                $isRefused => 'ปฏิเสธการซ่อม',
                $isRepairFinished => $status, // จะแสดงค่าเต็ม เช่น "ซ่อมงานเสร็จแล้ว | ช่างStore"
                $status === 'ยังไม่ได้รับของ' => 'ยังไม่ดำเนินการ',
                $status === 'ได้รับของแล้ว' => 'ได้รับงานซ่อมแล้ว',
                default => $status,
            };

            // 4. กำหนดสี Class (Bootstrap)
            $colorClass = match (true) {
                $isClosed => 'success',
                $isRefused => 'dark',
                $isRepairFinished => 'success', // ซ่อมเสร็จแล้วให้เป็นสีเขียว
                $status === 'ยังไม่ได้รับของ' => 'danger',
                $status === 'ได้รับของแล้ว' => 'primary',
                str_contains($status, 'กำลังดำเนินการ') => 'warning',
                default => 'secondary',
            };

            // 5. กำหนดสีเส้นขอบการ์ด (Theme Color)
            $themeColor = match ($colorClass) {
                'success' => '#198754',
                'info'    => '#0dcaf0',
                'danger'  => '#dc3545',
                'primary' => '#0d6efd',
                'dark'    => '#212529',
                'warning' => '#ffc107',
                default   => '#6c757d',
            };
        @endphp

        <div class="card mb-3 border-0 shadow-sm" style="border-radius: 15px; overflow: hidden;">
            <div class="d-flex">
                {{-- แถบสีด้านข้าง --}}
                <div style="width: 6px; background-color: {{ $themeColor }}; flex-shrink: 0;"></div>

                <div class="card-body p-3">
                    {{-- ส่วนหัว: ลำดับ และ สถานะ --}}
                    <div class="d-flex justify-content-between align-items-start mb-2">
                        <div>
                            <span class="badge bg-light text-dark border" style="font-size: 0.65rem;">
                                ลำดับที่ {{ ($noti->currentPage() - 1) * $noti->perPage() + $loop->iteration }}
                            </span>
                            <div class="text-primary fw-bold mt-1" style="font-size: 0.8rem;">
                                #{{ $item->JobId ?? $item->NotirepairId }}
                            </div>
                        </div>
                        {{-- จุดที่แก้ไข: แสดงสถานะที่ผ่านการกรองแล้ว --}}
                        <span class="badge bg-{{ $colorClass }} rounded-pill px-3" style="font-size: 0.7rem;">
                            {{ $displayStatus }}
                        </span>
                    </div>

                    {{-- ชื่ออุปกรณ์ --}}
                    <h6 class="fw-bold text-dark mb-1">{{ $item->equipmentName }}</h6>

                    {{-- รายละเอียดงาน --}}
                    <p class="text-muted small mb-3" style="white-space: normal; word-break: break-word;">
                        <i class="bi bi-info-circle me-1"></i>{{ $item->DeatailNotirepair }}
                    </p>

                    {{-- ส่วนท้าย: วันที่แจ้ง และ ปุ่มกระทำการ --}}
                    <div class="d-flex justify-content-between align-items-center pt-2 border-top">
                        <div class="text-muted" style="font-size: 0.7rem;">
                            <i class="bi bi-clock me-1"></i> {{ date('d/m/y H:i', strtotime($item->DateNotirepair)) }}
                        </div>

                        <div class="flex-shrink-0">
                            @if ($isClosed)
                                <span class="text-success small fw-bold">
                                    <i class="bi bi-patch-check-fill me-1"></i> ปิดงานเรียบร้อย
                                </span>
                            @elseif ($isRefused)
                                <span class="text-success small fw-bold">
                                    <i class="bi bi-patch-check-fill me-1"></i> ปิดงานเรียบร้อย
                                </span>
                            @elseif ($isRepairFinished)
                                <button type="button"
                                    class="btn btn-info btn-sm px-3 py-1 text-white fw-bold btn-receive-back"
                                    data-id="{{ $item->NotirepairId }}"
                                    data-jobid="{{ $item->JobId ?? $item->NotirepairId }}"
                                    data-name="{{ $item->equipmentName }}"
                                    style="border-radius: 8px; font-size: 0.75rem;">
                                    รับของคืน/ปิดงาน
                                </button>
                            @else
                                <span class="badge bg-light text-muted border fw-normal">รอช่างดำเนินการ</span>
                            @endif
                        </div>
                    </div>
                </div>
            </div>
        </div>
    @endforeach
</div>

    {{-- <div class="mt-4 d-flex justify-content-center">
        {{ $noti->links('pagination::bootstrap-5') }}
    </div> --}}
    {{-- Pagination --}}
    {{-- Custom Pagination with First & Last Buttons --}}
    <div class="mt-4 d-flex justify-content-center">
        @if (isset($noti) && $noti->hasPages())
            <nav>
                <ul class="pagination pagination-sm shadow-sm">

                    {{-- ปุ่มไปหน้าแรกสุด (First Page) --}}
                    @if ($noti->onFirstPage())
                        <li class="page-item disabled"><span class="page-link text-muted"><i
                                    class="bi bi-chevron-double-left"></i></span></li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $noti->url(1) }}" title="หน้าแรกสุด">
                                <i class="bi bi-chevron-double-left"></i>
                            </a>
                        </li>
                    @endif

                    {{-- ปุ่มย้อนกลับ (Previous) --}}
                    @if ($noti->onFirstPage())
                        <li class="page-item disabled"><span class="page-link text-muted"><i
                                    class="bi bi-chevron-left"></i></span></li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $noti->previousPageUrl() }}"><i
                                    class="bi bi-chevron-left"></i></a>
                        </li>
                    @endif

                    {{-- แสดงตัวเลขหน้า (จำกัดช่วงหน้าปัจจุบัน +/- 2) --}}
                    @foreach ($noti->getUrlRange(max(1, $noti->currentPage() - 2), min($noti->lastPage(), $noti->currentPage() + 2)) as $page => $url)
                        <li class="page-item {{ $page == $noti->currentPage() ? 'active' : '' }}">
                            <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                        </li>
                    @endforeach

                    {{-- ปุ่มถัดไป (Next) --}}
                    @if ($noti->hasMorePages())
                        <li class="page-item">
                            <a class="page-link" href="{{ $noti->nextPageUrl() }}"><i
                                    class="bi bi-chevron-right"></i></a>
                        </li>
                    @else
                        <li class="page-item disabled"><span class="page-link text-muted"><i
                                    class="bi bi-chevron-right"></i></span></li>
                    @endif

                    {{-- ปุ่มไปหน้าสุดท้าย (Last Page) --}}
                    @if ($noti->currentPage() == $noti->lastPage())
                        <li class="page-item disabled"><span class="page-link text-muted"><i
                                    class="bi bi-chevron-double-right"></i></span></li>
                    @else
                        <li class="page-item">
                            <a class="page-link" href="{{ $noti->url($noti->lastPage()) }}" title="หน้าสุดท้าย">
                                <i class="bi bi-chevron-double-right"></i>
                            </a>
                        </li>
                    @endif

                </ul>
            </nav>
        @endif
    </div>
@endsection
@push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            if (window.matchMedia('(min-width: 768px)').matches) {
                $('#storeTable').DataTable({
                    "searching": false,
                    "paging": false,
                    "ordering": true, // เปิดการเรียงลำดับสำหรับตาราง
                    "info": false,
                    "autoWidth": false,
                    "order": [], // ปล่อยให้เรียงตามที่ฐานข้อมูลส่งมาในตอนแรก
                    "columnDefs": [{
                            "targets": "_all",
                            "orderable": true // บังคับเปิด Sorting ให้ทุกคอลัมน์ (Index 0-7)
                        },
                        {
                            "targets": [0, 1, 2, 4, 5, 6, 7],
                            "className": "text-center" // จัดกึ่งกลาง ยกเว้นรายละเอียด
                        },
                        {
                            "targets": 3,
                            "className": "text-start" // คอลัมน์รายละเอียดให้ชิดซ้าย
                        }
                    ],
                    "language": {
                        "emptyTable": "ไม่พบข้อมูล"
                    }
                });
            }

            // SweetAlert สำหรับรับของคืน
            $(document).on('click', '.btn-receive-back', function() {
                const notiId = $(this).data('id');
                const jobId = $(this).data('jobid');
                const equipName = $(this).data('name');

                Swal.fire({
                    // title: 'ยืนยันการรับของคืน?',
                    title: 'ยืนยันการปิดงาน?',
                    text: `รหัส ${jobId} (${equipName}) ซ่อมเสร็จและส่งคืนหน้าร้านแล้วใช่ไหม?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0dcaf0',
                    cancelButtonColor: '#6c757d',
                    // confirmButtonText: 'ใช่, รับของคืนแล้ว',
                    confirmButtonText: 'ยืนยัน',
                    cancelButtonText: 'ยกเลิก',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $(`#form-receive-${notiId}`).submit();
                    }
                });
            });
        });
    </script>
@endpush
{{-- @push('scripts')
    <script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
    <script>
        $(document).ready(function() {
            // 1. Initialize DataTable (เฉพาะ Desktop)
            if (window.matchMedia('(min-width: 768px)').matches) {
                $('#storeTable').DataTable({
                    "searching": false, // ใช้ช่องค้นหาของระบบ Paginate เดิม
                    "paging": false,    // ใช้ระบบ Paginate ของ Laravel
                    "ordering": true,   // เปิดให้กดเรียงลำดับหัวตารางได้
                    "info": false,
                    "autoWidth": false,
                    "language": {
                        "emptyTable": "ไม่พบข้อมูล",
                        "zeroRecords": "ไม่พบข้อมูลที่ตรงกัน"
                    }
                });
            }

            // 2. SweetAlert สำหรับรับของคืน
            $(document).on('click', '.btn-receive-back', function() {
                const notiId = $(this).data('id');
                const jobId = $(this).data('jobid');
                const equipName = $(this).data('name');

                Swal.fire({
                    title: 'ยืนยันการรับของคืน?',
                    text: `รหัส ${jobId} (${equipName}) ซ่อมเสร็จและส่งคืนหน้าร้านแล้วใช่ไหม?`,
                    icon: 'question',
                    showCancelButton: true,
                    confirmButtonColor: '#0dcaf0',
                    cancelButtonColor: '#6c757d',
                    confirmButtonText: 'ใช่, รับของคืนแล้ว',
                    cancelButtonText: 'ยกเลิก',
                    reverseButtons: true
                }).then((result) => {
                    if (result.isConfirmed) {
                        $(`#form-receive-${notiId}`).submit();
                    }
                });
            });
        });
    </script>
@endpush --}}
