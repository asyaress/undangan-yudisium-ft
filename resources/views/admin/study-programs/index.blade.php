{{-- Form: edudash/add-new-student | Daftar: edudash/student-list --}}
@extends('layouts.dashboard')

@section('title', 'Program Studi')
@section('breadcrumb_parent', 'Pengaturan')
@section('breadcrumb_active', 'Program Studi')
@section('page_subtitle', 'Master prodi untuk pengelompokan mahasiswa dan import absensi.')

@section('content')
@include('layouts.partials.block-header')

<div class="row gy-4">
    <div class="col-xl-4">
        <div class="shadow-1 radius-12 bg-base overflow-hidden h-100">
            <div class="card-header border-bottom bg-base py-16 px-24">
                <h6 class="text-lg fw-semibold mb-0">Tambah Program Studi</h6>
            </div>
            <div class="card-body p-20">
                <form method="post" action="{{ route('admin.study-programs.store') }}">
                    @csrf
                    <div class="row gy-3">
                        <div class="col-12">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Kode <span class="text-danger-600">*</span></label>
                            <input class="form-control" name="code" placeholder="01" maxlength="2" required>
                        </div>
                        <div class="col-12">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Nama Prodi <span class="text-danger-600">*</span></label>
                            <input class="form-control" name="name" placeholder="Teknik Sipil" required>
                        </div>
                        <div class="col-12">
                            <label class="text-sm fw-semibold text-primary-light d-inline-block mb-8">Urutan</label>
                            <input class="form-control" name="sort_order" type="number" min="0" placeholder="1">
                        </div>
                        <div class="col-12">
                            <div class="form-switch switch-primary d-flex align-items-center gap-3">
                                <input class="form-check-input" name="is_active" type="checkbox" role="switch" value="1" id="studyProgramIsActive" checked>
                                <label class="form-check-label line-height-1 fw-medium text-secondary-light" for="studyProgramIsActive">Aktif</label>
                            </div>
                        </div>
                        <div class="col-12">
                            <button class="btn btn-primary-600 d-inline-flex align-items-center justify-content-center gap-2 w-100" type="submit">
                                <i class="ri-add-line"></i> Tambah
                            </button>
                        </div>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card h-100">
            <div class="card-body p-0 dataTable-wrapper">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-12 border-bottom border-neutral-200">
                    <div>
                        <h6 class="fw-semibold mb-0">Daftar Program Studi</h6>
                        <p class="text-sm text-secondary-light mb-0 mt-4">Edit langsung di baris, lalu simpan.</p>
                    </div>
                    <span class="bg-info-100 text-info-600 px-12 py-4 radius-4 fw-medium text-sm">{{ $studyPrograms->count() }} prodi</span>
                </div>

                @if ($studyPrograms->isEmpty())
                    @include('admin.partials.empty-state', [
                        'icon' => 'ri-book-open-line',
                        'title' => 'Belum ada program studi',
                        'text' => 'Tambah prodi di formulir sebelah kiri untuk mulai mengelompokkan mahasiswa.',
                    ])
                @else
                    <div class="p-0 table-responsive">
                        <table class="table bordered-table mb-0">
                            <thead>
                                <tr>
                                    <th scope="col">Kode</th>
                                    <th scope="col">Nama Prodi</th>
                                    <th scope="col">Urutan</th>
                                    <th scope="col">Mahasiswa</th>
                                    <th scope="col">Status</th>
                                    <th scope="col"></th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach ($studyPrograms as $studyProgram)
                                    <tr>
                                        <form method="post" action="{{ route('admin.study-programs.update', $studyProgram) }}">
                                            @csrf
                                            @method('PUT')
                                            <td style="width:110px;"><input class="form-control" name="code" value="{{ $studyProgram->code }}" maxlength="2" required></td>
                                            <td><input class="form-control" name="name" value="{{ $studyProgram->name }}" required></td>
                                            <td style="width:110px;"><input class="form-control" name="sort_order" type="number" min="0" value="{{ $studyProgram->sort_order }}"></td>
                                            <td>{{ number_format($studyProgram->participants_count) }}</td>
                                            <td>
                                                <div class="form-switch switch-primary d-flex align-items-center gap-2">
                                                    <input class="form-check-input" name="is_active" type="checkbox" role="switch" value="1" id="studyActive{{ $studyProgram->id }}" @checked($studyProgram->is_active)>
                                                    <label class="form-check-label text-sm" for="studyActive{{ $studyProgram->id }}">Aktif</label>
                                                </div>
                                            </td>
                                            <td>
                                                <button class="btn btn-primary-600 btn-sm" type="submit">Simpan</button>
                                            </td>
                                        </form>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
