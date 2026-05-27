@extends('layout.mainlayout')

@section('title', 'Dashboard ภาพรวม')

@section('content')
<div class="container-fluid">
    {{-- หัวข้อและปุ่ม Export --}}
  <div class="d-flex justify-content-between align-items-center mb-4 border-bottom pb-3">
        <h4 class="fw-bold text-dark">
            <i class="bi bi-graph-up-arrow me-2"></i>Dashboard ภาพรวม
        </h4>
    
        <form action="{{ route('export.repair') }}" method="GET" class="row g-2 align-items-center">
            <div class="col-auto">
                <div class="input-group input-group-sm">
                    <label class="input-group-text bg-white" for="report_type">ประเภทรายงาน</label>
                    <select name="report_type" id="report_type" class="form-select shadow-none">
                        {{-- <option value="all">ทั้งหมด (All Jobs)</option> --}}
                        <option value="all">การปิดงานทั้งหมด</option>
                        <option value="interior">การปิดงาน(อินทีเรีย)</option>
                        <option value="store">การปิดงาน(Store)</option>
                    </select>
                </div>
            </div>
            <div class="col-auto">
                <button type="submit" class="btn btn-primary btn-sm px-3 shadow-sm">
                    <i class="bi bi-cloud-arrow-down-fill me-1"></i> Export Excel
                </button>
            </div>
        </form>
    </div>

    {{-- ส่วนที่ 1: Card สถิติ (5 คอลัมน์) --}}
    <div class="row g-3 mb-4 row-cols-2 row-cols-md-3 row-cols-xl-5">
        {{-- Card 1: แจ้งซ่อมทั้งหมด --}}
        <div class="col-12 col-md-auto flex-fill">
            <div class="card border-0 shadow-sm h-100 py-2" style="border-left: 5px solid #0d6efd !important;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">แจ้งซ่อมทั้งหมด</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">{{ number_format($countList) }}</div>
                </div>
            </div>
        </div>

        {{-- Card 2: ได้รับของ (รอซ่อม) --}}
        <div class="col">
            <div class="card border-0 shadow-sm h-100 py-2" style="border-left: 5px solid #0dcaf0 !important;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-info text-uppercase mb-1">ได้รับของ (รอซ่อม)</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">{{ number_format($countItem) }}</div>
                </div>
            </div>
        </div>

        {{-- Card 3: กำลังดำเนินการ --}}
        <div class="col">
            <div class="card border-0 shadow-sm h-100 py-2" style="border-left: 5px solid #ffc107 !important;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">กำลังดำเนินการ</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">{{ number_format($countPending) }}</div>
                </div>
            </div>
        </div>

        {{-- Card 4: รอพนักงานปิดงาน --}}
        <div class="col">
            <div class="card border-0 shadow-sm h-100 py-2" style="border-left: 5px solid #6610f2 !important;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-uppercase mb-1" style="color: #6610f2;">รอพนักงานปิดงาน</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">{{ number_format($countWaiting) }}</div>
                </div>
            </div>
        </div>

        {{-- Card 5: ปิดงานเรียบร้อย --}}
        <div class="col">
            <div class="card border-0 shadow-sm h-100 py-2" style="border-left: 5px solid #198754 !important;">
                <div class="card-body">
                    <div class="text-xs font-weight-bold text-success text-uppercase mb-1">ปิดงานเรียบร้อย</div>
                    <div class="h3 mb-0 font-weight-bold text-gray-800">{{ number_format($countComplete) }}</div>
                </div>
            </div>
        </div>
    </div>

    {{-- ส่วนที่ 2: กราฟแสดงผล --}}
    <div class="row">
        <div class="col-12 my-4">
            <div class="card shadow-sm border-0">
                <div class="card-header py-3 bg-white border-bottom-0">
                    <h6 class="m-0 fw-bold text-primary">สถิติการแจ้งซ่อมและการปิดงาน (6 เดือนย้อนหลัง)</h6>
                </div>
                <div class="card-body">
                    <div style="height: 350px;">
                        <canvas id="myAreaChart"></canvas>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<style>
    @media (max-width: 576px) {
        .text-xs { font-size: 0.65rem; }
        .h3 { font-size: 1.25rem; }
    }
</style>
@endsection

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
    document.addEventListener("DOMContentLoaded", function() {
        const labels = @json($chart_labels);
        const dataTotal = @json($chart_data_total);
        const dataFinished = @json($chart_data_finished);

        const ctx = document.getElementById('myAreaChart').getContext('2d');
        new Chart(ctx, {
            type: 'line', 
            data: {
                labels: labels,
                datasets: [{
                    label: 'แจ้งซ่อมทั้งหมด',
                    data: dataTotal,
                    backgroundColor: 'rgba(13, 110, 253, 0.1)', 
                    borderColor: 'rgba(13, 110, 253, 1)',      
                    borderWidth: 2,
                    tension: 0.4, 
                    fill: true
                },
                {
                    label: 'ซ่อมเสร็จแล้ว',
                    data: dataFinished,
                    backgroundColor: 'rgba(25, 135, 84, 0.1)', 
                    borderColor: 'rgba(25, 135, 84, 1)',      
                    borderWidth: 2,
                    tension: 0.4,
                    fill: true
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: { position: 'bottom' }
                },
                scales: {
                    y: { 
                        beginAtZero: true,
                        grid: { borderDash: [2, 4], color: "#e9ecef" }
                    },
                    x: { grid: { display: false } }
                }
            }
        });
    });
</script>
@endpush