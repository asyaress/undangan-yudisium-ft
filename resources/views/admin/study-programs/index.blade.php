@extends('layouts.dashboard')

@section('title', 'Program Studi')
@section('breadcrumb_parent', 'Kelola Data')
@section('breadcrumb_active', 'Program Studi')
@section('page_subtitle', 'Master prodi untuk pengelompokan mahasiswa dan import absensi.')

@section('content')
@include('layouts.partials.block-header')

<div class="row gy-4">
    <div class="col-xl-4">
        <div class="card shadow-1 radius-8 h-100">
            <div class="card-body p-24">
                <h6 class="fw-semibold mb-16">Tambah Program Studi</h6>
                <form method="post" action="{{ route('admin.study-programs.store') }}" class="d-grid gap-3">
                    @csrf
                    <div>
                        <label class="form-label fw-semibold text-primary-light">Kode</label>
                        <input class="form-control" name="code" placeholder="01" maxlength="2" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-primary-light">Nama Prodi</label>
                        <input class="form-control" name="name" placeholder="Teknik Sipil" required>
                    </div>
                    <div>
                        <label class="form-label fw-semibold text-primary-light">Urutan</label>
                        <input class="form-control" name="sort_order" type="number" min="0" placeholder="1">
                    </div>
                    <label class="d-flex align-items-center gap-2 mb-0">
                        <input class="form-check-input" name="is_active" type="checkbox" value="1" checked>
                        <span class="text-sm fw-medium">Aktif</span>
                    </label>
                    <button class="btn btn-primary-600 d-inline-flex align-items-center justify-content-center gap-2" type="submit">
                        <i class="ri-add-line"></i> Tambah
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-xl-8">
        <div class="card shadow-1 radius-8 admin-table-card">
            <div class="card-body p-0">
                <div class="d-flex align-items-center justify-content-between flex-wrap gap-16 px-20 py-16 border-bottom border-neutral-200">
                    <div>
                        <h6 class="fw-semibold mb-0">Daftar Program Studi</h6>
                        <p class="admin-muted mb-0 mt-4">Edit langsung di baris, lalu simpan.</p>
                    </div>
                    <span class="admin-chip admin-chip--info">{{ $studyPrograms->count() }} prodi</span>
                </div>

                @if ($studyPrograms->isEmpty())
                    @include('admin.partials.empty-state', [
                        'icon' => 'ri-book-open-line',
                        'title' => 'Belum ada program studi',
                        'text' => 'Tambah prodi di formulir sebelah kiri untuk mulai mengelompokkan mahasiswa.',
                    ])
                @else
                    <div class="table-responsive">
                        <table class="table bordered-table mb-0">
                            <thead>
                                <tr>
                                    <th>Kode</th>
                                    <th>Nama Prodi</th>
                                    <th>Urutan</th>
                                    <th>Mahasiswa</th>
                                    <th>Status</th>
                                    <th></th>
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
                                                <label class="d-flex align-items-center gap-2 mb-0">
                                                    <input class="form-check-input" name="is_active" type="checkbox" value="1" @checked($studyProgram->is_active)>
                                                    <span class="text-sm">Aktif</span>
                                                </label>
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
