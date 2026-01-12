@extends('base')

@section('action')
<a href="{{ route('minutes-of-meeting.create') }}" class="btn btn-flex btn-primary h-40px fs-7 fw-bold">Add MoM</a>
@endsection

@section('content')
<div class="card mb-5">
    <div class="card-body">

        <div class="d-flex flex-wrap gap-3 align-items-center mb-4">

            <!-- Date Range -->
            <input class="form-control form-control-solid w-300px"
                placeholder="20/07/2025 - 31/12/2025"/>

            <!-- Filter pekerjaan -->
            <select class="form-select form-select-solid w-300px">
                <option>Filter berdasarkan pekerjaan</option>
                <option>BOQ A.1</option>
                <option>BOQ A.2</option>
            </select>

            <div class="ms-auto d-flex gap-2">
                <button class="btn btn-warning btn-sm">
                    <i class="ki-solid ki-arrows-circle fs-4"></i>
                    Muat Ulang
                </button>
            </div>
        </div>

        <!-- Category Pills -->
        <div class="d-flex flex-wrap gap-2">
            <span class="badge badge-light-primary">Notulensi Rapat</span>
            <span class="badge badge-light-success">Berita Acara</span>
            <span class="badge badge-light-info">Surat</span>
            <span class="badge badge-light-warning">Dokumen Lain</span>
            <span class="badge badge-light-dark">Semua</span>
        </div>

    </div>
</div>

<div class="card">
    <div class="card-body overflow-auto">

        <div class="d-flex gap-6" style="min-width: max-content">

            <!-- BULAN -->
            <div class="w-350px">

                <h4 class="text-gray-700 mb-5 text-center">
                    October 2025
                </h4>

                <div class="timeline">

                    <!-- ITEM -->
                    <div class="timeline-item">

                        <div class="timeline-line"></div>

                        <div class="timeline-icon symbol symbol-circle symbol-35px">
                            <div class="symbol-label bg-light-info">
                                <i class="ki-duotone ki-message-text fs-4 text-info"></i>
                            </div>
                        </div>

                        <div class="timeline-content mb-6 mt-n1">

                            <div class="card shadow-sm">
                                <div class="card-body">
                                    <div class="fw-bold fs-6">01 October 2025</div>

                                    <span class="badge badge-light mb-3">
                                        E-Talenta
                                    </span>

                                    <div class="d-flex justify-content-between fs-7 mb-2">
                                        <span>Online</span>
                                        <span class="fw-semibold">20:00 - 21:00</span>
                                    </div>

                                    <div class="text-muted fs-7 mb-3">
                                        Zoom Meeting
                                    </div>

                                    <hr>

                                    <div class="d-flex flex-column gap-2">
                                        <a href="#" class="btn btn-light-danger btn-sm text-start">
                                            <i class="ki-solid ki-file fs-4 me-2"></i>
                                            Surat_Konfirmasi.pdf
                                        </a>

                                        <a href="#" class="btn btn-light-primary btn-sm text-start">
                                            <i class="ki-solid ki-eye fs-4 me-2"></i>
                                            Detail
                                        </a>
                                    </div>

                                </div>
                            </div>

                        </div>
                    </div>
                    <!-- END ITEM -->
                </div>
            </div>
        </div>
    </div>
</div>

@endsection