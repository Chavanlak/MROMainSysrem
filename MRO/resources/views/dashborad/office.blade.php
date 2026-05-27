@extends('layout.mainlayout')
@section('title', 'ตารางติดตามงานซ่อม')
@section('content')
    <style>
        /* ปรับแต่งหัวตารางและข้อมูลให้ดูเป็นระเบียบ */
        #officeTrackingTable thead th {
            background-color: #f8f9fa;
            color: #333;
            font-weight: 600;
            text-align: center !important;
            vertical-align: middle;
            border-bottom: 2px solid #dee2e6;
            white-space: nowrap;
        }

        /* ปรับปรุงความสวยงามของสถานะและตัวอักษรเล็ก */
        .extra-small {
            font-size: 0.72rem;
            line-height: 1;
        }

        .badge-status {
            min-width: 100px;
            font-weight: 500;
        }

        /* ให้ DataTable แสดงผลเต็มความกว้างและจัดการช่องว่าง */
        .dataTables_wrapper .dataTables_filter {
            display: none;
            /* ซ่อนช่องค้นหาของ DataTable เพราะเราใช้ Form ด้านบนแล้ว */
        }

        .text-clamp-2 {
            display: -webkit-box;
            -webkit-line-clamp: 2;
            /* โชว์ 2 บรรทัด */
            -webkit-box-orient: vertical;
            overflow: hidden;
            text-overflow: ellipsis;
            white-space: normal;
            line-height: 1.4;
            max-width: 300px;
            /* ปรับความกว้างสูงสุดตามใจชอบ */
        }

        /* คลุม Group ให้ดูเป็นเนื้อเดียวกัน */
        .input-group.position-relative {
            background-color: #fff;
            transition: all 0.2s ease-in-out;
        }

        /* เอฟเฟกต์ตอนกด Focus ที่ช่องค้นหา */
        .input-group.position-relative:focus-within {
            border-color: #0d6efd !important;
            box-shadow: 0 0 0 0.25rem rgba(13, 110, 253, 0.15) !important;
        }

        /* ปรับสีไอคอนกากบาทให้ดูซอฟต์ลง และเปลี่ยนสีเมื่อเอาเมาส์ไปชี้ */
        .bi-x-circle-fill {
            font-size: 1.1rem;
            color: #ccc;
            transition: color 0.2s;
        }

        .bi-x-circle-fill:hover {
            color: #999;
        }
    </style>

    <div class="container-fluid p-0">
        {{-- Header --}}
        <div class="d-flex justify-content-between align-items-center mb-3">
            <h5 class="fw-bold text-dark mb-0">
                <i class="bi bi-list-task text-primary me-2"></i> ตารางติดตามงาน (ธุรการ)
            </h5>

        </div>

        {{-- Summary Cards --}}
        <div class="row g-3 mb-4">
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm" style="border-radius: 12px;">
                    <div class="card-body p-3 text-center text-md-start">
                        <small class="text-muted d-block">งานทั้งหมด</small>
                        <span class="h5 fw-bold">{{ number_format($totalCount) }}</span>
                    </div>
                </div>
            </div>
            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm" style="border-radius: 12px; border-left: 4px solid #ffc107;">
                    <div class="card-body p-3 text-center text-md-start">
                        <small class="text-muted d-block text-warning">รอดำเนินการ (งาน store)</small>
                        <span class="h5 fw-bold text-warning">{{ number_format($pendingCount) }}</span>
                    </div>
                </div>
            </div>

            <div class="col-6 col-md-3">
                <div class="card border-0 shadow-sm" style="border-radius: 12px; border-left: 4px solid #198754;">
                    <div class="card-body p-3 text-center text-md-start">
                        <small class="text-muted d-block text-success">ปิดงานแล้ว</small>
                        <span class="h5 fw-bold text-success">{{ number_format($closedJobsCount ?? 0) }}</span>
                    </div>
                </div>
            </div>
        </div>


        <div class="card-body p-3">
            <form action="{{ route('officer.tracking') }}" method="GET">
                <div class="row g-2 align-items-center">

                    {{-- ช่องค้นหาหลัก --}}
                    <div class="col-12 col-lg-4">
                        {{-- ใช้ position-relative เพื่อให้ปุ่ม x วางทับในช่องได้ --}}
                        <div class="input-group position-relative shadow-none border rounded-3">
                            <span class="input-group-text bg-transparent border-0 pe-1">
                                <i class="bi bi-search text-muted"></i>
                            </span>

                            <input type="text" name="search" id="searchInput" class="form-control border-0 ps-2 pe-5"
                                {{-- เว้น padding ขวา (pe-5) เพื่อไม่ให้ข้อความทับปุ่ม x --}} placeholder="ค้นหา รหัสแจ้งซ่อม, สาขา, อุปกรณ์..."
                                value="{{ request('search') }}" style="box-shadow: none; background: transparent;">

                            {{-- ปุ่มกากบาท (จะปรากฏเฉพาะเมื่อมีข้อความ) --}}
                            @if (request('search'))
                                <a href="{{ route('officer.tracking') }}"
                                    class="position-absolute end-0 top-50 translate-middle-y me-2 text-muted"
                                    style="z-index: 5; text-decoration: none;">
                                    <i class="bi bi-x-circle-fill"></i>
                                </a>
                            @endif
                        </div>
                    </div>

                    {{-- ตัวเลือกสถานะ --}}
                    <div class="col-8 col-lg-2">
                        {{-- <select name="status" class="form-select border rounded-3 shadow-none">
                            <option value="">ทุกสถานะ</option>
                            @foreach (['ยังไม่ได้รับของ', 'ได้รับของแล้ว', 'ส่งSuplierแล้ว', 'กำลังดำเนินการซ่อม | ช่างStore', 'ซ่อมงานเสร็จแล้ว | ช่างStore', 'ซ่อมงานเสร็จแล้ว | Supplier', 'ปิดงานเรียบร้อย', 'ปฏิเสธการซ่อม'] as $st)
                                <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>
                                    {{ $st }}
                                </option>
                            @endforeach
                        </select> --}}
                        {{-- <select name="status" class="form-select border rounded-3 shadow-none">
                            <option value="">ทุกสถานะ</option>
                            @foreach (['ยังไม่ได้รับของ', 'ได้รับของแล้ว', 'ส่งSuplierแล้ว', 'กำลังดำเนินการซ่อม | ช่างStore', 'ซ่อมงานเสร็จแล้ว | ช่างStore', 'ซ่อมงานเสร็จแล้ว | Supplier', 'ปิดงานเรียบร้อย', 'ปฏิเสธการซ่อม'] as $st)
                                <option value="{{ $st }}" {{ request('status') == $st ? 'selected' : '' }}>
                                
                                    @if ($st === 'ยังไม่ได้รับของ')
                                        ยังไม่ดำเนินการ
                                    @elseif($st === 'ได้รับของแล้ว')
                                        ได้รับงานซ่อมแล้ว
                                    @else
                                        {{ $st }}
                                    @endif
                                </option>
                            @endforeach
                        </select> --}}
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
                                    'ปิดงานเรียบร้อย' => 'ปิดงานเรียบร้อย',
                                    'ปฏิเสธการซ่อม' => 'ปฏิเสธการซ่อม',
                                    // 'งานstore',
                                    // 'งานInterior'
                                ];
                            @endphp

                            @foreach ($statuses as $val => $label)
                                <option value="{{ $val }}" {{ request('status') == $val ? 'selected' : '' }}>
                                    {{ $label }}
                                </option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-8 col-lg-2">
                        <select name="job_type" class="form-select border rounded-3 shadow-none">
                            <option value="" {{ request('job_type') == '' ? 'selected' : '' }}>งานทั้งหมด</option>
                            <option value="store" {{ request('job_type') == 'store' ? 'selected' : '' }}>งาน Store</option>
                            <option value="interior" {{ request('job_type') == 'interior' ? 'selected' : '' }}>งาน Interior</option>
                        </select>
                    </div>
                    {{-- ปุ่มค้นหาแบบ Compact --}}
                    <div class="col-4 col-lg-1">
                        <button type="submit"
                            class="btn btn-primary w-100 fw-bold rounded-3 d-flex align-items-center justify-content-center">
                            <i class="bi bi-search me-2 d-none d-sm-inline"></i> ค้นหา
                        </button>
                    </div>

                </div>
            </form>
        </div>

        {{-- Desktop View --}}
        <div class="card shadow-sm d-none d-md-block border-0" style="border-radius: 12px; overflow: hidden;">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table id="officeTrackingTable" class="table table-hover align-middle mb-0 w-100">
                        <thead>
                            <tr class="text-center align-middle">
                                {{-- <th style="width: 8%;">JobId</th> --}}
                                <th>ลำดับ</th>
                                <th style="width: 8%;">รหัสแจ้งซ่อม</th>
                                <th style="width: 10%;">สาขา</th>
                                <th class="text-start" style="width: 15%;">อุปกรณ์</th>
                                {{-- <th class="text-center">อุปกรณ์</th> --}}
                                {{-- จุดสำคัญ: ให้พื้นที่รายละเอียด 35% ของหน้าจอ --}}
                                {{-- <th style="width: 35%;">รายละเอียด</th>  --}}
                                <th>รายละเอียด</th>
                                <th style="width: 10%;">สถานะปัจจุบัน</th>
                                <th style="width: 8%;">วันที่รับของซ่อม</th>
                                <th style="width: 8%;">ผู้รับของซ่อม</th>
                                <th style="width: 6%;">อัปเดตล่าสุด</th>
                                <th style="width: 8%;">วันที่ปิดงาน/โดย</th>
                            </tr>
                        </thead>
                        <tbody class="text-center">
                            @forelse ($jobs as $job)
                                @php
                                    $currentStatus = trim($job->current_status ?? '');
                                    $closedStatus = trim($job->closedJobs ?? 'ยังไม่ปิดงาน');

                                    // 1. เช็คปฏิเสธการซ่อม
                                    $isRefused =
                                        str_contains($currentStatus, 'ปฏิเสธการซ่อม') ||
                                        str_contains($closedStatus, 'ปฏิเสธการซ่อม');

                                    // 2. งานที่ซ่อมเสร็จแล้ว (จากฝั่งช่าง/Supplier) แต่ระบบยังไม่ปิด
                                    $isFinished = str_contains($currentStatus, 'ซ่อมงานเสร็จแล้ว');

                                    // 3. งานที่ปิดงานแล้วจริงๆ (เช็คว่าสถานะใน DB เปลี่ยนจาก "ยังไม่ปิดงาน" เป็นอย่างอื่นแล้ว)
                                    // เพิ่มการเช็ค $isFinished เข้าไปด้วยว่าถ้ายังเป็นแค่ "ซ่อมเสร็จ" ต้องไม่ถือว่า "ปิดงานปกติ"
                                    $isClosedNormal =
                                        $closedStatus !== 'ยังไม่ปิดงาน' &&
                                        !$isRefused &&
                                        $closedStatus === 'ปิดงานเรียบร้อย';
                                    $statusStyle = match (true) {
                                        // 1. ปฏิเสธการซ่อม
                                        $isRefused => [
                                            'bg' => 'dark',
                                            'icon' => 'bi-x-circle-fill',
                                            'text' => 'white',
                                            'display' => 'ปฏิเสธการซ่อม',
                                        ],
                                        // 2. ซ่อมงานเสร็จแล้ว (แต่แอดมินยังไม่ได้กดปิดงานกฟพา)
                                        $isFinished && !$isClosedNormal => [
                                            'bg' => 'success',
                                            'icon' => 'bi-check-circle',
                                            'text' => 'white',
                                            'display' => $currentStatus,
                                        ],
                                        // --- เพิ่มเงื่อนไขตรงนี้ครับ ---
                                        $currentStatus === 'ได้รับของแล้ว' || $currentStatus === 'ได้รับงานซ่อมแล้ว'
                                            => [
                                            'bg' => 'primary', // เปลี่ยนเป็นสีน้ำเงินตาม Card มือถือ
                                            'icon' => 'bi-box-seam',
                                            'text' => 'white',
                                            'display' => 'ได้รับงานซ่อมแล้ว', // บังคับให้แสดงคำนี้
                                        ],
                                        // 3. ปิดงานเรียบร้อย (กดปุ่มปิดงานแล้ว)
                                        $isClosedNormal => [
                                            'bg' => 'success',
                                            'icon' => 'bi-check-all',
                                            'text' => 'white',
                                            'display' => 'ปิดงานเรียบร้อย',
                                        ],
                                        // 4. ยังไม่ดำเนินการ
                                        $currentStatus === 'ยังไม่ได้รับของ' || empty($currentStatus) => [
                                            'bg' => 'secondary',
                                            'icon' => 'bi-clock-history',
                                            'text' => 'white',
                                            'display' => 'ยังไม่ดำเนินการ',
                                        ],
                                        // 5. กำลังดำเนินการอื่นๆ
                                        default => [
                                            'bg' => 'warning',
                                            'icon' => 'bi-gear-fill',
                                            'text' => 'dark',
                                            'display' => $currentStatus,
                                        ],
                                    };
                                @endphp
                                <tr>
                                    <td>{{ ($jobs->currentPage() - 1) * $jobs->perPage() + $loop->iteration }}</td>
                                    {{-- <td class="fw-bold text-primary" >#{{ $job->JobId ?? $job->NotirepairId }}</td> --}}
                                    <td>
                                        <span class="text-primary fw-bold" style="font-size: 0.75rem;">
                                            #{{ $job->JobId ?? $job->NotirepairId }}
                                        </span>
                                    </td>

                                    <td>
                                        <div class="fw-bold text-dark">{{ $job->branchCode }}</div>
                                        <div class="small text-muted">
                                            {{ $branchNames[$job->branchCode] ?? 'ไม่พบชื่อสาขา' }}</div>
                                    </td>

                                    <td class="text-start small">
                                        {{-- ลบ text-truncate และ max-width ออก ใส่ white-space: normal แทน --}}
                                        <div class="fw-medium text-dark" style="white-space: normal;">
                                            {{ $job->equipmentName }}
                                        </div>
                                    </td>

                                    <td class="text-start small">
                                        <div style="white-space: normal; min-width: 250px;">
                                            {{ $job->DeatailNotirepair }}
                                        </div>
                                    </td>

                                    <td>
                                        <span
                                            class="badge badge-status bg-{{ $statusStyle['bg'] }} text-{{ $statusStyle['text'] }} shadow-sm">
                                            <i class="{{ $statusStyle['icon'] }} me-1"></i>
                                            {{ $statusStyle['display'] }}
                                        </span>
                                    </td>

                                    <td>
                                        @if ($job->received_at)
                                            <div class="small">{{ date('d/m/Y', strtotime($job->received_at)) }}</div>
                                            <div class="text-muted extra-small">
                                                {{ date('H:i', strtotime($job->received_at)) }}</div>
                                        @else
                                            <span class="text-muted small">-</span>
                                        @endif
                                    </td>
                                    {{-- ผู้รับของซ่อม --}}
                                    <td class="small">{{ $job->receiver_name ?? '-' }}</td>

                                    <td>
                                        <div class="small">
                                            {{ $job->last_update ? date('d/m/Y', strtotime($job->last_update)) : '-' }}
                                        </div>
                                        <div class="text-muted extra-small">
                                            {{ $job->last_update ? date('H:i', strtotime($job->last_update)) : '' }}</div>
                                    </td>

                                    {{-- <td>
                                        @if ($isRefused)
                                            <div class="text-กฟพา fw-bold small">ปิดงานเรียบร้อย</div>
                                            @if ($job->DateCloseJobs)
                                                <div class="text-muted extra-small">
                                                    {{ date('d/m/Y H:i', strtotime($job->DateCloseJobs)) }}</div>
                                            @endif
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-person-x"></i>
                                                {{ Str::limit($job->closer_name ?? '-', 20) }}
                                            </div>
                                        @elseif ($job->closedJobs !== 'ยังไม่ปิดงาน')
                                            <div class="text-success fw-bold small">ปิดงานเรียบร้อย</div>
                                            @if ($job->DateCloseJobs)
                                                <div class="text-muted extra-small">
                                                    {{ date('d/m/Y H:i', strtotime($job->DateCloseJobs)) }}</div>
                                            @endif
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-person-check"></i>
                                                {{ Str::limit($job->closer_name ?? '-', 20) }}
                                            </div>
                                        @else
                                            <span
                                                class="badge bg-light text-muted fw-normal border extra-small">ยังไม่ดำเนินการ</span>
                                        @endif
                                    </td> --}}
                                    <td>
                                        @if ($isRefused)
                                            {{-- เคสปฏิเสธซ่อม --}}
                                            <div class="text-danger fw-bold small">ปฏิเสธการซ่อม</div>
                                            <div class="text-muted extra-small">
                                                {{ date('d/m/Y H:i', strtotime($job->DateCloseJobs)) }}</div>
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-person-x"></i>
                                                {{ Str::limit($job->closer_name ?? '-', 20) }}
                                            </div>
                                        @elseif ($isClosedNormal)
                                            {{-- เคสปิดงานปกติ (ต้องผ่านเงื่อนไข $isClosedNormal ด้านบน) --}}
                                            <div class="text-success fw-bold small">ปิดงานเรียบร้อย</div>
                                            @if ($job->DateCloseJobs)
                                                <div class="text-muted extra-small">
                                                    {{ date('d/m/Y H:i', strtotime($job->DateCloseJobs)) }}</div>
                                            @endif
                                            <div class="text-muted extra-small">
                                                <i class="bi bi-person-check"></i>
                                                {{ Str::limit($job->closer_name ?? '-', 20) }}
                                            </div>
                                        @else
                                            {{-- ถ้ายังไม่ปิดงาน หรือแค่ซ่อมเสร็จแต่รอปิดงาน ให้ขึ้นว่ายังไม่ดำเนินการ --}}
                                            <span
                                                class="badge bg-light text-muted fw-normal border extra-small">รอการปิดงาน</span>
                                        @endif
                                    </td>
                                </tr>
                            @empty
                            @endforelse

                        </tbody>
                    </table>
                </div>
            </div>
        </div>


        {{-- Mobile View --}}
        <div class="d-md-none">
            @forelse ($jobs as $job)
            @php
            $currentStatus = trim($job->current_status ?? '');
            $closedStatus = trim($job->closedJobs ?? 'ยังไม่ปิดงาน');
        
            // 1. เช็คปฏิเสธการซ่อม
            $isRefused = str_contains($currentStatus, 'ปฏิเสธการซ่อม') || str_contains($closedStatus, 'ปฏิเสธการซ่อม');
        
            // 2. เช็คว่าปิดงานเรียบร้อยหรือยัง (Logic เดียวกับ Desktop)
            $isClosedNormal = $closedStatus !== 'ยังไม่ปิดงาน' && !$isRefused && $closedStatus === 'ปิดงานเรียบร้อย';
        
            // 3. เช็คสถานะ "ได้รับงานซ่อมแล้ว"
            $isReceived = ($currentStatus === 'ได้รับของแล้ว' || $currentStatus === 'ได้รับงานซ่อมแล้ว');
        
            $rowNumber = ($jobs->currentPage() - 1) * $jobs->perPage() + $loop->iteration;
        
            // ปรับสีขอบ (Border): ปฏิเสธ(ดำ) | ปิดงาน(เขียว) | ได้รับของแล้ว(น้ำเงิน) | อื่นๆ(เหลือง)
            $borderColor = match(true) {
                $isRefused => '#212529',
                $isClosedNormal => '#198754',
                $isReceived => '#0d6efd', // สีน้ำเงิน Primary
                default => '#ffc107',
            };
        @endphp

                <div class="card mb-3 border-0 shadow-sm"
                    style="border-radius: 15px; border-left: 5px solid {{ $borderColor }} !important;">
                    <div class="card-body p-3">
                        <div class="d-flex justify-content-between align-items-start mb-2">
                            <div>
                                <span class="badge bg-light text-dark border" style="font-size: 0.65rem;">
                                    ลำดับที่ {{ $rowNumber }}
                                </span>
                                <br>
                                <span class="fw-bold text-primary">#{{ $job->JobId ?? $job->NotirepairId }}</span>
                                <div class="h6 fw-bold mt-1 mb-0">{{ $job->equipmentName }}</div>
                            </div>
                            <span class="badge bg-light text-dark border">{{ $job->branchCode }}</span>
                        </div>

                        <div class="mb-2 small">
                            <span class="text-muted">สถานะ:</span>
                            <span class="fw-bold">
                                @if ($isRefused)
                                    <span class="text-danger"><i class="bi bi-x-circle-fill me-1"></i>ปฏิเสธการซ่อม</span>
                                @elseif ($isClosedNormal)
                                    <span class="text-success"><i class="bi bi-check-circle-fill me-1"></i>ปิดงานเรียบร้อย</span>
                                @elseif ($currentStatus === 'ยังไม่ได้รับของ' || empty($currentStatus))
                                    <span class="text-secondary">ยังไม่ดำเนินการ</span>
                                @elseif ($isReceived)
                                    {{-- ใช้ตัวแปร $isReceived ที่เราประกาศไว้ด้านบน --}}
                                    <span class="text-primary"><i class="bi bi-box-seam me-1"></i>ได้รับงานซ่อมแล้ว</span>
                                @else
                                    <span class="text-warning">{{ $currentStatus }}</span>
                                @endif
                            </span>
                        </div>

                        <div class="mb-2 small text-muted">
                            {{ $job->DeatailNotirepair }}
                        </div>

                        <div class="p-2 mb-2 bg-light rounded-3 extra-small">
                            {{-- ผู้รับของซ่อม --}}
                            <div class="d-flex justify-content-between mb-1">
                                <span class="text-muted">ผู้รับของ:</span>
                                <span class="text-dark fw-medium">
                                    @if (!empty($job->receiver_name) && $job->receiver_name !== '-')
                                        {{ $job->receiver_name }}
                                    @else
                                        -
                                    @endif
                                </span>
                                {{-- <span class="text-dark fw-medium">
                            @if (!empty($job->receiver_name) && $job->receiver_name !== '-')
                                {{ $job->receiver_name }}
                                @php
                                    $staff = DB::table('staff_rc')
                                        ->where('staffname', trim($job->receiver_name))
                                        ->first();
                                @endphp
                                @if ($staff)
                                    <small class="text-secondary">
                                        ({{ strtolower($staff->role) === 'admintechnicianstore' ? 'Store' : (strtolower($staff->role) === 'interior' ? 'Interior' : $staff->role) }})
                                    </small>
                                @endif
                            @else
                                -
                            @endif
                        </span> --}}
                            </div>

                            {{-- แสดงผู้ปิดงาน กรณีปิดงานแล้วหรือปฏิเสธ --}}
                            @if ($isClosedNormal || $isRefused)
                                <div class="d-flex justify-content-between border-top pt-1 mt-1">
                                    <span class="text-muted">{{ $isRefused ? 'ผู้ปฏิเสธ:' : 'ผู้ปิดงาน:' }}</span>
                                    <span class="text-dark fw-medium">{{ $job->closer_name ?? '-' }}</span>
                                </div>
                            @endif
                        </div>

                        <div class="row g-0 pt-2 border-top text-center">
                            <div class="col-6 border-end">
                                <small class="text-muted d-block extra-small">อัปเดตล่าสุด</small>
                                <small
                                    class="fw-bold">{{ $job->last_update ? date('d/m/y H:i', strtotime($job->last_update)) : '-' }}</small>
                            </div>
                            <div class="col-6">
                                <small class="text-muted d-block extra-small">วันที่ปิดงาน</small>
                                @if ($isClosedNormal || $isRefused)
                                    <small class="fw-bold {{ $isRefused ? 'text-danger' : 'text-success' }}">
                                        {{ $job->DateCloseJobs ? date('d/m/y', strtotime($job->DateCloseJobs)) : 'จบงานแล้ว' }}
                                    </small>
                                @else
                                    {{-- <small class="text-muted fw-bold">ยังไม่ปิดงาน</small> --}}
                                    <small class="text-muted fw-bold">รอการปิดงาน</small>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <div class="text-center py-5 bg-white rounded shadow-sm">ไม่พบข้อมูล</div>
            @endforelse
        </div>
        {{-- Pagination --}}
        {{-- <div class="mt-4 d-flex justify-content-center">
            {{ $jobs->appends(request()->query())->links('pagination::bootstrap-5') }}
        </div> --}}
        {{-- Pagination แบบเดียวกับ Storefront --}}
        <div class="mt-4 d-flex justify-content-center">
            @if (isset($jobs) && $jobs->hasPages())
                <nav>
                    <ul class="pagination pagination-sm shadow-sm">

                        {{-- ปุ่มไปหน้าแรกสุด (First Page) --}}
                        @if ($jobs->onFirstPage())
                            <li class="page-item disabled"><span class="page-link text-muted"><i
                                        class="bi bi-chevron-double-left"></i></span></li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $jobs->url(1) }}" title="หน้าแรกสุด">
                                    <i class="bi bi-chevron-double-left"></i>
                                </a>
                            </li>
                        @endif

                        {{-- ปุ่มย้อนกลับ (Previous) --}}
                        @if ($jobs->onFirstPage())
                            <li class="page-item disabled"><span class="page-link text-muted"><i
                                        class="bi bi-chevron-left"></i></span></li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $jobs->previousPageUrl() }}"><i
                                        class="bi bi-chevron-left"></i></a>
                            </li>
                        @endif

                        {{-- แสดงตัวเลขหน้า (จำกัดช่วงหน้าปัจจุบัน +/- 2) --}}
                        @foreach ($jobs->getUrlRange(max(1, $jobs->currentPage() - 2), min($jobs->lastPage(), $jobs->currentPage() + 2)) as $page => $url)
                            <li class="page-item {{ $page == $jobs->currentPage() ? 'active' : '' }}">
                                <a class="page-link" href="{{ $url }}">{{ $page }}</a>
                            </li>
                        @endforeach

                        {{-- ปุ่มถัดไป (Next) --}}
                        @if ($jobs->hasMorePages())
                            <li class="page-item">
                                <a class="page-link" href="{{ $jobs->nextPageUrl() }}"><i
                                        class="bi bi-chevron-right"></i></a>
                            </li>
                        @else
                            <li class="page-item disabled"><span class="page-link text-muted"><i
                                        class="bi bi-chevron-right"></i></span></li>
                        @endif

                        {{-- ปุ่มไปหน้าสุดท้าย (Last Page) --}}
                        @if ($jobs->currentPage() == $jobs->lastPage())
                            <li class="page-item disabled"><span class="page-link text-muted"><i
                                        class="bi bi-chevron-double-right"></i></span></li>
                        @else
                            <li class="page-item">
                                <a class="page-link" href="{{ $jobs->url($jobs->lastPage()) }}" title="หน้าสุดท้าย">
                                    <i class="bi bi-chevron-double-right"></i>
                                </a>
                            </li>
                        @endif

                    </ul>
                </nav>
            @endif
        </div>
    </div>

    @push('scripts')
        <script>
            $(document).ready(function() {
                // เรียกใช้งาน DataTable เมื่ออยู่บนหน้าจอ Desktop
                if ($('#officeTrackingTable').length > 0 && window.innerWidth >= 768) {
                    var table = $('#officeTrackingTable').DataTable({
                        "paging": false, // ใช้ Laravel Pagination แทน
                        "info": false, // ซ่อนข้อมูลจำนวนรายการ (เพราะเรามี Summary Card แล้ว)
                        "searching": false, // ซ่อนช่องค้นหา (เราใช้ Form ด้านบน)
                        "ordering": true, // เปิดใช้งานการเรียงลำดับ
                        "order": [
                            [6, "desc"]
                        ], // ตั้งต้นให้เรียงจาก อัปเดตล่าสุด
                        "autoWidth": false,
                        "responsive": true,
                        "language": {
                            "emptyTable": "ไม่พบข้อมูลรายการแจ้งซ่อม",
                            "zeroRecords": "ไม่พบข้อมูลที่ตรงกัน"
                        }
                    });

                    // บังคับให้หัวตารางที่ถูกสร้างใหม่โดย DataTable มีการจัดวางที่ถูกต้อง
                    $('#officeTrackingTable thead th').addClass('text-center align-middle');
                }
            });
        </script>
    @endpush
@endsection
