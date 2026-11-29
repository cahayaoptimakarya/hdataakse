@extends('layouts.admin')

@section('title', 'Jurnal Umum')
@section('page_title', 'Jurnal Umum')

@section('content')
@php
    $rp = fn ($v) => 'Rp '.number_format((float) $v, 0, ',', '.');
    $statusBadge = [
        'berhasil' => ['badge-light-success', 'Berhasil'],
        'gagal' => ['badge-light-danger', 'Gagal'],
        'ditolak' => ['badge-light-warning', 'Ditolak'],
        'dibatalkan' => ['badge-light', 'Dibatalkan'],
    ];
    $tabUrl = fn ($t) => route('admin.keuangan.jurnal-umum.index', ['tab' => $t]);
@endphp
<div class="card">
    <div class="card-header border-0 pt-6">
        <div class="card-title">
            <h2 class="fw-bolder mb-0">Jurnal Umum</h2>
        </div>
        <div class="card-toolbar gap-2">
            @if($tab === 'transaksi')
                <button type="button" class="btn btn-light-primary" id="btn_tx_add"><i class="fa-solid fa-plus me-1"></i> Tambah transaksi</button>
            @endif
            <a href="{{ $tabUrl('import') }}" class="btn btn-primary"><i class="fa-solid fa-file-import me-1"></i> Import Jurnal</a>
        </div>
    </div>
    <div class="card-body pt-0">
        <ul class="nav nav-tabs nav-line-tabs mb-6 fs-6">
            <li class="nav-item"><a class="nav-link @if($tab === 'transaksi') active @endif" href="{{ $tabUrl('transaksi') }}">Daftar Transaksi</a></li>
            <li class="nav-item"><a class="nav-link @if($tab === 'riwayat') active @endif" href="{{ $tabUrl('riwayat') }}">Riwayat Import</a></li>
            <li class="nav-item"><a class="nav-link @if($tab === 'import') active @endif" href="{{ $tabUrl('import') }}">Import Excel</a></li>
        </ul>

        @if($tab === 'transaksi')
            <form method="GET" class="ui-filter mb-5">
                <input type="hidden" name="tab" value="transaksi">
                <div class="row g-3 align-items-end">
                    <div class="col-12 col-md-6 col-lg-4">
                        <label class="form-label">Cari</label>
                        <input type="text" name="q" value="{{ $filters['q'] }}" class="form-control form-control-solid form-control-sm" placeholder="Keterangan, toko, kategori...">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Dari tanggal</label>
                        <input type="date" name="tanggal_dari" value="{{ $filters['tanggal_dari'] }}" class="form-control form-control-solid form-control-sm">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Sampai tanggal</label>
                        <input type="date" name="tanggal_sampai" value="{{ $filters['tanggal_sampai'] }}" class="form-control form-control-solid form-control-sm">
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Divisi</label>
                        <select name="division_id" class="form-select form-select-solid form-select-sm">
                            <option value="">Semua</option>
                            @foreach($divisionOptions as $o)
                                <option value="{{ $o->id }}" @selected($filters['division_id'] === $o->id)>{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Toko (Sub Divisi)</label>
                        <select name="sub_divisi_id" class="form-select form-select-solid form-select-sm" data-control="select2" data-allow-clear="true" data-placeholder="Semua">
                            <option value=""></option>
                            @foreach($subDivisiOptions->groupBy('division_name') as $group => $items)
                                <optgroup label="{{ $group }}">
                                    @foreach($items as $o)
                                        <option value="{{ $o->id }}" @selected($filters['sub_divisi_id'] === $o->id)>{{ $o->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Akun</label>
                        <select name="akun_id" class="form-select form-select-solid form-select-sm">
                            <option value="">Semua</option>
                            @foreach($akunOptions as $o)
                                <option value="{{ $o->id }}" @selected($filters['akun_id'] === $o->id)>{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Kategori (Sub Akun)</label>
                        <select name="sub_akun_id" class="form-select form-select-solid form-select-sm" data-control="select2" data-allow-clear="true" data-placeholder="Semua">
                            <option value=""></option>
                            @foreach($subAkunOptions->groupBy('akun_name') as $group => $items)
                                <optgroup label="{{ $group }}">
                                    @foreach($items as $o)
                                        <option value="{{ $o->id }}" @selected($filters['sub_akun_id'] === $o->id)>{{ $o->name }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-3">
                        <label class="form-label">Batch import</label>
                        <select name="batch_id" class="form-select form-select-solid form-select-sm">
                            <option value="">Semua</option>
                            @foreach($batchOptions as $o)
                                <option value="{{ $o->id }}" @selected($filters['batch_id'] === $o->id)>{{ $o->kode() }} · {{ \Illuminate\Support\Str::limit($o->file_name, 22) }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6 col-lg-2">
                        <label class="form-label">Per halaman</label>
                        <select name="per_page" class="form-select form-select-solid form-select-sm">
                            @foreach([25, 50, 100] as $n)
                                <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-12 d-flex flex-wrap gap-2 align-items-center">
                        <label class="form-check form-check-sm form-check-custom form-check-solid me-2">
                            <input class="form-check-input" type="checkbox" name="tanpa_tanggal" value="1" @checked($filters['tanpa_tanggal'])>
                            <span class="form-check-label">Hanya tanpa tanggal</span>
                        </label>
                        <a href="{{ $tabUrl('transaksi') }}" class="btn btn-light btn-sm ms-auto">Reset</a>
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                    </div>
                </div>
            </form>

            <div class="d-flex flex-wrap gap-6 gap-md-8 px-4 py-3 mb-4 border rounded bg-white">
                <div><div class="text-muted fs-7">Jumlah transaksi</div><div class="fw-bolder fs-4">{{ number_format($summary->jumlah ?? 0, 0, ',', '.') }}</div></div>
                <div><div class="text-muted fs-7">Total debet</div><div class="fw-bolder fs-4">{{ $rp($summary->total_debet ?? 0) }}</div></div>
                <div><div class="text-muted fs-7">Total kredit (biaya)</div><div class="fw-bolder fs-4">{{ $rp($summary->total_kredit ?? 0) }}</div></div>
                <div><div class="text-muted fs-7">Toko terlibat</div><div class="fw-bolder fs-4">{{ number_format($summary->jumlah_toko ?? 0, 0, ',', '.') }}</div></div>
            </div>

            <div class="table-responsive">
                <table class="table table-row-dashed table-striped align-middle fs-6 gy-3 ui-stack">
                    <thead>
                        <tr class="text-start text-gray-500 fw-bolder fs-7 text-uppercase">
                            <th class="ps-3">Tanggal</th>
                            <th>Batch</th>
                            <th>Keterangan</th>
                            <th>Toko · Divisi</th>
                            <th>Kategori · Akun</th>
                            <th class="text-end">Debet</th>
                            <th class="text-end">Kredit</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($transaksi as $row)
                            <tr>
                                <td class="ps-3 text-nowrap" data-label="Tanggal">
                                    @if($row->tanggal)
                                        {{ \Illuminate\Support\Carbon::parse($row->tanggal)->translatedFormat('d M Y') }}
                                    @else
                                        <span class="badge badge-light-warning">Tanpa tanggal</span>
                                    @endif
                                </td>
                                <td data-label="Batch">
                                    @if($row->import_batch_id)
                                        <a href="{{ route('admin.keuangan.jurnal-umum.index', ['tab' => 'transaksi', 'batch_id' => $row->import_batch_id]) }}" class="badge badge-light-primary">#{{ str_pad($row->import_batch_id, 4, '0', STR_PAD_LEFT) }}</a>
                                    @else
                                        <span class="text-muted fs-7">lama</span>
                                    @endif
                                </td>
                                <td style="min-width:220px" class="ui-stack-main" data-label="">{{ $row->keterangan ?? '-' }}</td>
                                <td class="text-nowrap" data-label="Toko">{{ $row->toko }}<div class="text-muted fs-7">{{ $row->divisi }}</div></td>
                                <td class="text-nowrap" data-label="Kategori">{{ $row->kategori }}<div class="text-muted fs-7">{{ $row->akun }}</div></td>
                                <td class="text-end text-nowrap" data-label="Debet">{!! (float) $row->debet ? e($rp($row->debet)) : '<span class="text-muted">–</span>' !!}</td>
                                <td class="text-end text-nowrap" data-label="Kredit">{!! (float) $row->kredit ? e($rp($row->kredit)) : '<span class="text-muted">–</span>' !!}</td>
                                <td class="text-end text-nowrap pe-3" data-label="">
                                    <button type="button" class="btn btn-sm btn-icon btn-light btn-tx-edit" data-id="{{ $row->id }}" title="Ubah"><i class="fa-solid fa-pen fs-7"></i></button>
                                    <button type="button" class="btn btn-sm btn-icon btn-light-danger btn-tx-delete" data-id="{{ $row->id }}" data-label="{{ $row->keterangan }}" title="Hapus"><i class="fa-solid fa-trash fs-7"></i></button>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="8" data-label="" class="text-center text-muted py-10">Tidak ada transaksi untuk filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex flex-wrap justify-content-between align-items-center mt-4">
                <div class="text-muted fs-7">
                    @if($transaksi->total())
                        Menampilkan {{ $transaksi->firstItem() }}–{{ $transaksi->lastItem() }} dari {{ number_format($transaksi->total(), 0, ',', '.') }} transaksi
                    @endif
                </div>
                <div class="ui-pager">{{ $transaksi->onEachSide(1)->links('pagination::bootstrap-5') }}</div>
            </div>
        @endif

        @if($tab === 'riwayat')
            <div class="text-muted fs-7 mb-4">
                Setiap file yang di-import dicatat sebagai satu batch. Import yang salah bisa dibatalkan sendiri tanpa menghapus data lain.
                File yang sama persis, atau baris yang sudah pernah masuk, otomatis ditolak.
            </div>
            <div class="table-responsive">
                <table class="table table-row-dashed table-striped align-middle fs-6 gy-3 ui-stack">
                    <thead>
                        <tr class="text-start text-gray-500 fw-bolder fs-7 text-uppercase">
                            <th class="ps-3">Batch</th>
                            <th>Waktu import</th>
                            <th>Nama file</th>
                            <th>Oleh</th>
                            <th>Rentang tanggal</th>
                            <th class="text-end">Baris masuk</th>
                            <th class="text-end">Baris error</th>
                            <th class="text-end">Total kredit</th>
                            <th>Status</th>
                            <th class="text-end pe-3">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($batches as $b)
                            @php [$badgeClass, $badgeText] = $statusBadge[$b->status] ?? ['badge-light', $b->status]; @endphp
                            <tr>
                                <td class="ps-3" data-label="Batch"><span class="badge badge-light-primary">{{ $b->kode() }}</span></td>
                                <td class="text-nowrap" data-label="Waktu">{{ $b->created_at->format('d/m/Y H:i') }}</td>
                                <td data-label="File">{{ $b->file_name }}</td>
                                <td data-label="Oleh">{{ $b->user?->name ?? '-' }}</td>
                                <td class="text-nowrap" data-label="Rentang">
                                    @if($b->tanggal_awal)
                                        {{ $b->tanggal_awal->format('d/m/Y') }}@if($b->tanggal_akhir && !$b->tanggal_akhir->equalTo($b->tanggal_awal)) – {{ $b->tanggal_akhir->format('d/m/Y') }}@endif
                                    @else
                                        <span class="text-muted">–</span>
                                    @endif
                                </td>
                                <td class="text-end" data-label="Baris masuk">{{ number_format($b->rows_count, 0, ',', '.') }}</td>
                                <td class="text-end" data-label="Baris error">{{ $b->error_count ?: '0' }}</td>
                                <td class="text-end text-nowrap" data-label="Total kredit">{{ $b->rows_count ? $rp($b->total_kredit) : '–' }}</td>
                                <td data-label="Status">
                                    <span class="badge {{ $badgeClass }}">{{ $badgeText }}</span>
                                    @if($b->message)<div class="text-muted fs-8 mt-1">{{ $b->message }}</div>@endif
                                    @if($b->status === 'dibatalkan' && $b->cancelled_at)
                                        <div class="text-muted fs-8 mt-1">{{ $b->cancelled_at->format('d/m/Y H:i') }}@if($b->cancelledBy) oleh {{ $b->cancelledBy->name }}@endif</div>
                                    @endif
                                </td>
                                <td class="text-end pe-3 text-nowrap" data-label="">
                                    @if($b->status === 'berhasil')
                                        <a href="{{ route('admin.keuangan.jurnal-umum.index', ['tab' => 'transaksi', 'batch_id' => $b->id]) }}" class="btn btn-sm btn-light">Lihat</a>
                                        <button type="button" class="btn btn-sm btn-light-danger btn-cancel-batch" data-url="{{ route('admin.keuangan.jurnal-umum.batches.destroy', $b) }}" data-kode="{{ $b->kode() }}" data-rows="{{ $b->rows_count }}">Batalkan</button>
                                    @elseif($b->error_file_path)
                                        <a href="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($b->error_file_path) }}" class="btn btn-sm btn-light"><i class="fa-solid fa-download me-1"></i> File error</a>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="10" data-label="" class="text-center text-muted py-10">Belum ada riwayat import.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div class="d-flex justify-content-end mt-4">{{ $batches->links('pagination::bootstrap-5') }}</div>
        @endif

        @if($tab === 'import')
        <form id="jurnal_import_form" class="form">
            @csrf
            <div class="mb-10">
                <label for="jurnal_import_file" class="required form-label fw-bold">File Excel</label>
                <input type="file" name="file" id="jurnal_import_file" class="form-control form-control-solid" accept=".xlsx,.xls,application/vnd.openxmlformats-officedocument.spreadsheetml.sheet,application/vnd.ms-excel" required>
                <div class="text-danger small mt-2" id="jurnal_import_error"></div>
                <div class="form-text mt-2">
                    Header wajib: <code>tanggal</code>, <code>keterangan</code>, <code>toko</code>, <code>kategori</code>, <code>debet</code>, <code>kredit</code>.
                    <a href="{{ route('admin.keuangan.jurnal-umum.template') }}" class="ms-1">Download template</a>
                </div>
            </div>
            @php
                $bulanNama = \App\Support\Periode::NAMA_BULAN;
                $tahunIni = (int) now()->year;
                $lalu = now()->startOfMonth()->subMonth();
            @endphp
            <div class="mb-4">
                <label class="form-check form-check-sm form-check-custom form-check-solid">
                    <input class="form-check-input" type="checkbox" id="imp_manual">
                    <span class="form-check-label">Atur periode dan setelan tanggal secara manual</span>
                </label>
                <div class="form-text">Biasanya tidak perlu: periode dan setelan tanggal Excel dideteksi otomatis dari isi file, lalu ditampilkan di pratinjau.</div>
            </div>
            <div class="row g-5 mb-10" id="imp_manual_box" style="display:none;">
                <div class="col-md-6">
                    <label class="form-label fw-bold">Periode file</label>
                    <div class="d-flex gap-2 align-items-center flex-wrap">
                        <select id="imp_bulan_awal" class="form-select form-select-solid w-auto">
                            @foreach($bulanNama as $no => $nama)
                                <option value="{{ $no }}" @selected($no === $lalu->month)>{{ $nama }}</option>
                            @endforeach
                        </select>
                        <select id="imp_tahun_awal" class="form-select form-select-solid w-auto">
                            @foreach(range($tahunIni + 1, $tahunIni - 5) as $th)
                                <option value="{{ $th }}" @selected($th === $lalu->year)>{{ $th }}</option>
                            @endforeach
                        </select>
                        <span class="ui-muted">s/d</span>
                        <select id="imp_bulan_akhir" class="form-select form-select-solid w-auto">
                            <option value="">(bulan yang sama)</option>
                            @foreach($bulanNama as $no => $nama)
                                <option value="{{ $no }}">{{ $nama }}</option>
                            @endforeach
                        </select>
                        <select id="imp_tahun_akhir" class="form-select form-select-solid w-auto" style="display:none;">
                            @foreach(range($tahunIni + 1, $tahunIni - 5) as $th)
                                <option value="{{ $th }}" @selected($th === $lalu->year)>{{ $th }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-text">Bulan transaksi yang ada di file ini. Baris dengan tanggal di luar periode akan ditolak.</div>
                </div>
                <div class="col-md-6">
                    <label for="imp_format_tanggal" class="form-label fw-bold">Setelan tanggal Excel pembuat file</label>
                    <select id="imp_format_tanggal" class="form-select form-select-solid">
                        <option value="dmy">Indonesia (hari/bulan), mis. 01/11/2026 = 1 November</option>
                        <option value="mdy">Amerika (bulan/hari), mis. 01/11/2026 = 11 Januari</option>
                    </select>
                    <div class="form-text">Hanya berlaku untuk sel berformat tanggal Excel. Tanggal berupa teks selalu dibaca dd/mm/yyyy.</div>
                </div>
            </div>
            <div class="mb-10">
                <div class="fw-bold mb-2">Syarat Import</div>
                <ul class="text-muted fs-7 mb-0">
                    <li>Format file Excel (.xlsx/.xls), ukuran maksimal 5 MB.</li>
                    <li>Header berada di baris pertama.</li>
                    <li><code>tanggal</code> wajib diisi. Paling aman berupa teks <code>dd/mm/yyyy</code> (format kolom tanggal di Excel sebagai <b>Text</b> sebelum mengetik). Periode file dan setelan tanggal Excel (Indonesia/Amerika) dideteksi dari isi file; baris yang tetap di luar periode ditolak.</li>
                    <li><code>toko</code> akan dicocokkan ke tabel <code>sub_divisions</code> (kolom <code>name</code>).</li>
                    <li><code>kategori</code> akan dicocokkan ke tabel <code>sub_akun_biaya</code> (kolom <code>name</code>).</li>
                    <li><code>debet</code> dan <code>kredit</code> bernilai angka >= 0. Boleh pakai pemisah ribuan.</li>
                    <li>Baris kosong akan diabaikan. Maksimal 20 error akan ditampilkan pada ringkasan.</li>
                    <li>Jika ada error, sistem akan menyediakan file Excel berisi semua baris error untuk diunduh.</li>
                    <li>File yang sama persis dengan import sebelumnya akan ditolak. Baris yang sama persis (tanggal, toko, kategori, debet, kredit, keterangan) dengan data yang sudah ada juga ditolak sebagai duplikat.</li>
                    <li>Setiap import tercatat di tab <a href="{{ route('admin.keuangan.jurnal-umum.index', ['tab' => 'riwayat']) }}">Riwayat Import</a> dan bisa dibatalkan per import.</li>
                </ul>
            </div>
            <div class="d-flex align-items-center gap-3">
                <button type="submit" class="btn btn-primary" id="btn_import_submit">
                    <span class="indicator-label">Cek file (pratinjau)</span>
                    <span class="indicator-progress">Memeriksa…
                        <span class="spinner-border spinner-border-sm align-middle ms-2"></span>
                    </span>
                </button>
                <button type="button" class="btn btn-light-danger" id="btn_jurnal_clear">
                    Hapus Semua
                </button>
            </div>
        </form>

        <div class="ui-panel mt-8" id="import_preview" style="display:none;">
            <div class="hd"><h3>Pratinjau import</h3><span class="ui-sp"></span><small>Belum ada data yang disimpan</small></div>
            <div class="p-5">
                <div id="pv_setelan"></div>
                <div class="ui-kpis mb-4" id="pv_kpis"></div>
                <div class="fw-semibold fs-7 text-uppercase ui-muted mb-2">Per bulan</div>
                <div class="table-responsive mb-5"><table class="table table-sm align-middle mb-0 no-ui"><thead><tr><th>Bulan</th><th class="text-end">Baris</th><th class="text-end">Debet</th><th class="text-end">Kredit</th></tr></thead><tbody id="pv_bulan"></tbody></table></div>
                <div class="row g-4">
                    <div class="col-lg-4"><div class="fw-semibold fs-7 text-uppercase ui-muted mb-2">Per toko</div><div id="pv_toko"></div></div>
                    <div class="col-lg-8"><div class="fw-semibold fs-7 text-uppercase ui-muted mb-2">Contoh baris (10 pertama)</div>
                        <div class="table-responsive"><table class="table table-sm align-middle mb-0 no-ui"><thead><tr><th>Tanggal</th><th>Keterangan</th><th>Toko</th><th>Kategori</th><th class="text-end">Kredit</th></tr></thead><tbody id="pv_rows"></tbody></table></div>
                    </div>
                </div>
                <div class="d-flex gap-2 justify-content-end mt-5">
                    <button type="button" class="btn btn-light" id="pv_cancel">Batal</button>
                    <button type="button" class="btn btn-primary" id="pv_save"><i class="fa-solid fa-check me-1"></i> Simpan import</button>
                </div>
            </div>
        </div>

        <div class="row mt-10" id="import_summary" style="display:none;">
            <div class="col-md-6 col-lg-4">
                <div class="border rounded p-4">
                    <div class="fw-bold">Ringkasan import</div>
                    <div class="d-flex justify-content-between mt-3">
                        <span>Masuk</span>
                        <span id="import_created">0</span>
                    </div>
                    <div class="d-flex justify-content-between mt-2">
                        <span>Dilewati</span>
                        <span id="import_skipped">0</span>
                    </div>
                </div>
            </div>
            <div class="col-lg-8 mt-6 mt-lg-0">
                <div class="border rounded p-4">
                    <div class="fw-bold mb-3">Error (maks. 20)</div>
                    <ul class="mb-0" id="import_errors"></ul>
                    <div class="mt-4" id="error_file_wrapper" style="display:none;">
                        <a href="#" class="btn btn-light-danger" id="error_file_link" download>Unduh file error</a>
                    </div>
                </div>
            </div>
        </div>
        @endif
    </div>
</div>
<div class="modal fade" id="modal_tx" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <form class="modal-content" id="tx_form" novalidate>
            <div class="modal-header py-4">
                <h3 class="modal-title fs-4" id="tx_title">Tambah transaksi</h3>
                <button type="button" class="btn btn-sm btn-icon btn-light" data-bs-dismiss="modal" aria-label="Tutup"><i class="fa-solid fa-xmark"></i></button>
            </div>
            <div class="modal-body">
                <div class="alert alert-light-warning py-3 fs-7 d-none" id="tx_batch_note">Transaksi ini berasal dari import. Bila batch importnya dibatalkan, transaksi ini ikut terhapus.</div>
                <div class="row g-4">
                    <div class="col-md-4">
                        <label class="form-label required">Tanggal</label>
                        <input type="date" name="tanggal" class="form-control form-control-solid" required>
                    </div>
                    <div class="col-md-8">
                        <label class="form-label required">Keterangan</label>
                        <input type="text" name="keterangan" class="form-control form-control-solid" maxlength="255" required placeholder="Mis. Bayar listrik Oktober">
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Toko</label>
                        <select name="sub_divisi_id" class="form-select form-select-solid" data-ui-select required data-placeholder="Pilih toko">
                            <option value=""></option>
                            @foreach(collect($subDivisiOptions)->groupBy('division_name') as $div => $opts)
                                <optgroup label="{{ $div }}">
                                    @foreach($opts as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-6">
                        <label class="form-label required">Kategori</label>
                        <select name="sub_akun_biaya_id" class="form-select form-select-solid" data-ui-select required data-placeholder="Pilih kategori">
                            <option value=""></option>
                            @foreach(collect($subAkunOptions)->groupBy('akun_name') as $akun => $opts)
                                <optgroup label="{{ $akun }}">
                                    @foreach($opts as $o)<option value="{{ $o->id }}">{{ $o->name }}</option>@endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label">Debet (uang masuk)</label>
                        <input type="text" name="debet" class="form-control form-control-solid" data-money inputmode="numeric" placeholder="0">
                    </div>
                    <div class="col-6">
                        <label class="form-label">Kredit (biaya)</label>
                        <input type="text" name="kredit" class="form-control form-control-solid" data-money inputmode="numeric" placeholder="0">
                    </div>
                </div>
                <div class="text-danger fs-7 mt-4 d-none" id="tx_error"></div>
            </div>
            <div class="modal-footer py-3">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary" id="tx_save">Simpan</button>
            </div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const importUrl = '{{ route('admin.keuangan.jurnal-umum.store') }}';
    const destroyUrl = '{{ route('admin.keuangan.jurnal-umum.destroy') }}';
    const csrfToken = '{{ csrf_token() }}';
    const listUrl = '{{ route('admin.keuangan.jurnal-umum.index') }}';

    // ---------- Tambah / ubah / hapus transaksi ----------
    document.addEventListener('DOMContentLoaded', () => {
        const modalEl = document.getElementById('modal_tx');
        if (!modalEl) return;
        const txUrl = @json(url('admin/keuangan/jurnal-umum/transaksi'));
        const modal = bootstrap.Modal.getOrCreateInstance(modalEl);
        const form = document.getElementById('tx_form');
        const err = document.getElementById('tx_error');
        const saveBtn = document.getElementById('tx_save');
        let editId = null;

        const setVal = (name, v) => {
            const el = form.elements[name];
            if (name === 'tanggal' && el._flatpickr) { v ? el._flatpickr.setDate(v, true) : el._flatpickr.clear(); return; }
            if (el.hasAttribute('data-money') && window.UI?.setMoney) { window.UI.setMoney(el, v || ''); return; }
            el.value = v ?? '';
            if (window.jQuery && jQuery(el).data('select2')) jQuery(el).trigger('change');
        };
        const fill = (d) => {
            ['tanggal', 'keterangan', 'sub_divisi_id', 'sub_akun_biaya_id'].forEach((k) => setVal(k, d[k]));
            setVal('debet', d.debet ? String(Math.round(d.debet)) : '');
            setVal('kredit', d.kredit ? String(Math.round(d.kredit)) : '');
            document.getElementById('tx_batch_note').classList.toggle('d-none', !d.import_batch_id);
            err.classList.add('d-none');
        };
        const openModal = () => { modal.show(); };

        document.getElementById('btn_tx_add')?.addEventListener('click', () => {
            editId = null;
            document.getElementById('tx_title').textContent = 'Tambah transaksi';
            modalEl.addEventListener('shown.bs.modal', () => fill({ tanggal: new Date().toISOString().slice(0, 10) }), { once: true });
            openModal();
        });
        document.querySelectorAll('.btn-tx-edit').forEach((btn) => btn.addEventListener('click', async () => {
            editId = btn.dataset.id;
            document.getElementById('tx_title').textContent = 'Ubah transaksi';
            btn.disabled = true;
            try {
                const res = await fetch(`${txUrl}/${editId}`, { headers: { Accept: 'application/json' } });
                if (!res.ok) throw new Error('Gagal memuat transaksi.');
                const d = await res.json();
                modalEl.addEventListener('shown.bs.modal', () => fill(d), { once: true });
                openModal();
            } catch (e) {
                if (typeof Swal !== 'undefined') Swal.fire('Error', e.message, 'error');
            } finally { btn.disabled = false; }
        }));

        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            err.classList.add('d-none');
            const body = new FormData(form);
            if (editId) body.append('_method', 'PUT');
            saveBtn.disabled = true;
            try {
                const res = await fetch(editId ? `${txUrl}/${editId}` : txUrl, {
                    method: 'POST', body, headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' },
                });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) {
                    const first = json.errors ? Object.values(json.errors)[0][0] : null;
                    throw new Error(first || json.message || 'Gagal menyimpan.');
                }
                modal.hide();
                if (typeof Swal !== 'undefined') await Swal.fire({ icon: 'success', title: json.message, timer: 1200, showConfirmButton: false });
                window.location.reload();
            } catch (e2) {
                err.textContent = e2.message;
                err.classList.remove('d-none');
            } finally { saveBtn.disabled = false; }
        });

        document.querySelectorAll('.btn-tx-delete').forEach((btn) => btn.addEventListener('click', async () => {
            const label = btn.dataset.label || 'transaksi ini';
            if (typeof Swal !== 'undefined') {
                const c = await Swal.fire({ title: 'Hapus transaksi?', text: label, icon: 'warning', showCancelButton: true, confirmButtonText: 'Ya, hapus', cancelButtonText: 'Batal' });
                if (!c.isConfirmed) return;
            } else if (!window.confirm('Hapus transaksi?')) return;
            btn.disabled = true;
            try {
                const res = await fetch(`${txUrl}/${btn.dataset.id}`, { method: 'DELETE', headers: { 'X-CSRF-TOKEN': csrfToken, Accept: 'application/json' } });
                const json = await res.json().catch(() => ({}));
                if (!res.ok) throw new Error(json.message || 'Gagal menghapus.');
                window.location.reload();
            } catch (e) {
                btn.disabled = false;
                if (typeof Swal !== 'undefined') Swal.fire('Error', e.message, 'error');
            }
        }));
    });

    document.addEventListener('DOMContentLoaded', () => {
        const form = document.getElementById('jurnal_import_form');
        const fileInput = document.getElementById('jurnal_import_file');
        const submitBtn = document.getElementById('btn_import_submit');
        const errorEl = document.getElementById('jurnal_import_error');
        const summaryEl = document.getElementById('import_summary');
        const createdEl = document.getElementById('import_created');
        const skippedEl = document.getElementById('import_skipped');
        const errorsEl = document.getElementById('import_errors');
        const errorFileWrapper = document.getElementById('error_file_wrapper');
        const errorFileLink = document.getElementById('error_file_link');
        const clearBtn = document.getElementById('btn_jurnal_clear');

        const setLoading = (loading) => {
            if (!submitBtn) return;
            if (loading) {
                submitBtn.setAttribute('data-kt-indicator', 'on');
                submitBtn.disabled = true;
            } else {
                submitBtn.removeAttribute('data-kt-indicator');
                submitBtn.disabled = false;
            }
        };

        const previewEl = document.getElementById('import_preview');
        const esc = (v) => String(v ?? '').replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));
        const rp = (v) => 'Rp ' + new Intl.NumberFormat('id-ID', { maximumFractionDigits: 0 }).format(Number(v || 0));
        const tgl = (v) => { const m = String(v || '').match(/^(\d{4})-(\d{2})-(\d{2})/); return m ? `${m[3]}/${m[2]}/${m[1]}` : '–'; };
        let saveForReal = false;
        const namaBulan = @json(array_values(\App\Support\Periode::NAMA_BULAN));
        const fmtSel = document.getElementById('imp_format_tanggal');
        const bulanAkhirSel = document.getElementById('imp_bulan_akhir');
        const tahunAkhirSel = document.getElementById('imp_tahun_akhir');
        const manualChk = document.getElementById('imp_manual');
        manualChk?.addEventListener('change', () => { document.getElementById('imp_manual_box').style.display = manualChk.checked ? '' : 'none'; });
        const isiManual = (st) => {
            if (!st) return;
            manualChk.checked = true;
            manualChk.dispatchEvent(new Event('change'));
            const [ta, ba] = st.periode_awal.split('-');
            const [tb, bb] = st.periode_akhir.split('-');
            document.getElementById('imp_bulan_awal').value = String(Number(ba));
            document.getElementById('imp_tahun_awal').value = ta;
            bulanAkhirSel.value = st.periode_akhir === st.periode_awal ? '' : String(Number(bb));
            tahunAkhirSel.value = tb;
            bulanAkhirSel.dispatchEvent(new Event('change'));
            fmtSel.value = st.format_tanggal;
        };
        bulanAkhirSel?.addEventListener('change', () => { tahunAkhirSel.style.display = bulanAkhirSel.value ? '' : 'none'; });
        const ym = (b, t) => `${t}-${String(b).padStart(2, '0')}`;
        const bulanLabel = (v) => { const m = String(v || '').match(/^(\d{4})-(\d{2})/); return m ? `${namaBulan[Number(m[2]) - 1]} ${m[1]}` : '–'; };
        fileInput?.addEventListener('change', () => { if (previewEl) previewEl.style.display = 'none'; });
        document.getElementById('pv_cancel')?.addEventListener('click', () => { previewEl.style.display = 'none'; if (fileInput) fileInput.value = ''; });
        document.getElementById('pv_save')?.addEventListener('click', () => { saveForReal = true; form.requestSubmit(); });
        const showPreview = (json) => {
            document.getElementById('pv_kpis').innerHTML = [
                ['Baris siap masuk', new Intl.NumberFormat('id-ID').format(json.created)],
                ['Total kredit', rp(json.total_kredit)],
                ['Total debet', rp(json.total_debet)],
                ['Rentang tanggal', json.tanggal_awal ? `${tgl(json.tanggal_awal)} – ${tgl(json.tanggal_akhir)}` : '–'],
            ].map(([l, v]) => `<div class="ui-kpi"><div class="l">${l}</div><div class="v" style="font-size:17px">${esc(v)}</div></div>`).join('');
            const st = json.setelan || {};
            const fmtNama = st.format_tanggal === 'mdy' ? 'Amerika (bulan/hari)' : 'Indonesia (hari/bulan)';
            const bulanList = (json.per_bulan || []).map((b) => b.bulan);
            const idx = (v) => Number(v.slice(0, 4)) * 12 + Number(v.slice(5, 7));
            const lompat = bulanList.some((b, i) => i > 0 && idx(b) - idx(bulanList[i - 1]) > 1);
            document.getElementById('pv_setelan').innerHTML =
                `<div class="alert ${lompat ? 'alert-light-warning' : 'alert-light-primary'} py-3 fs-7 mb-4">`
                + `${st.otomatis ? 'Terdeteksi otomatis' : 'Diatur manual'}: periode <b>${esc(st.periode || json.periode || '')}</b> · setelan tanggal Excel <b>${fmtNama}</b>`
                + (st.dibalik ? ` (${st.dibalik} sel tanggal dibaca bulan/hari)` : '')
                + (lompat ? '<br><b>Perhatian:</b> ada bulan yang terpisah jauh dari yang lain. Cek tabel per bulan di bawah, mungkin ada tanggal yang salah ketik.' : '')
                + `<br><a href="#" id="pv_ubah">Ubah periode atau setelan</a></div>`;
            document.getElementById('pv_ubah')?.addEventListener('click', (ev) => {
                ev.preventDefault();
                isiManual(st);
                previewEl.style.display = 'none';
                form.scrollIntoView({ behavior: 'smooth', block: 'start' });
            });
            document.getElementById('pv_bulan').innerHTML = (json.per_bulan || []).map((b) =>
                `<tr><td>${esc(bulanLabel(b.bulan))}</td><td class="text-end">${new Intl.NumberFormat('id-ID').format(b.jumlah)}</td><td class="text-end text-nowrap">${rp(b.debet)}</td><td class="text-end text-nowrap">${rp(b.kredit)}</td></tr>`).join('');
            document.getElementById('pv_toko').innerHTML = (json.per_toko || []).map((t) =>
                `<div class="d-flex justify-content-between py-1 border-bottom"><span>${esc(t.name)} <span class="ui-muted fs-8">${t.jumlah} baris</span></span><span>${rp(t.total)}</span></div>`).join('');
            document.getElementById('pv_rows').innerHTML = (json.sample || []).map((r) =>
                `<tr><td class="text-nowrap">${tgl(r.tanggal)}</td><td>${esc(r.keterangan)}</td><td>${esc(r.toko)}</td><td>${esc(r.kategori)}</td><td class="text-end text-nowrap">${rp(r.kredit)}</td></tr>`).join('');
            previewEl.style.display = 'block';
            previewEl.scrollIntoView({ behavior: 'smooth', block: 'start' });
        };

        form?.addEventListener('submit', async (e) => {
            e.preventDefault();
            const isPreview = !saveForReal;
            saveForReal = false;
            if (previewEl) previewEl.style.display = 'none';
            if (errorEl) errorEl.textContent = '';
            if (summaryEl) summaryEl.style.display = 'none';
            if (errorsEl) errorsEl.innerHTML = '';
            if (errorFileWrapper) errorFileWrapper.style.display = 'none';
            if (errorFileLink) errorFileLink.removeAttribute('href');

            const file = fileInput?.files?.[0];
            if (!file) {
                if (errorEl) errorEl.textContent = 'Pilih file Excel terlebih dahulu.';
                return;
            }

            const formData = new FormData();
            formData.append('file', file);
            if (isPreview) formData.append('preview', '1');
            if (manualChk?.checked) {
                formData.append('periode_awal', ym(document.getElementById('imp_bulan_awal').value, document.getElementById('imp_tahun_awal').value));
                if (bulanAkhirSel?.value) formData.append('periode_akhir', ym(bulanAkhirSel.value, tahunAkhirSel.value));
                formData.append('format_tanggal', fmtSel?.value || 'dmy');
            }

            setLoading(true);
            try {
                const res = await fetch(importUrl, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                    body: formData,
                });
                const text = await res.text();
                let json;
                try { json = JSON.parse(text); } catch (err) {
                    if (errorEl) errorEl.textContent = 'Respons server tidak valid.';
                    return;
                }
                if (!res.ok) {
                    if (errorEl) errorEl.textContent = json.message || 'Gagal import.';
                    return;
                }
                if (json.preview && !json.all_failed) {
                    showPreview(json);
                    return;
                }
                if (createdEl) createdEl.textContent = json.created ?? 0;
                if (skippedEl) skippedEl.textContent = json.skipped ?? 0;
                if (errorsEl && Array.isArray(json.errors)) {
                    json.errors.forEach(err => {
                        const li = document.createElement('li');
                        li.textContent = err;
                        errorsEl.appendChild(li);
                    });
                }
                if (summaryEl) summaryEl.style.display = 'flex';
                if (json.setelan && errorsEl) {
                    const li = document.createElement('li');
                    li.className = 'text-muted';
                    li.textContent = `${json.setelan.otomatis ? 'Terdeteksi otomatis' : 'Diatur manual'}: periode ${json.setelan.periode}, setelan tanggal ${json.setelan.format_tanggal === 'mdy' ? 'Amerika' : 'Indonesia'}.`;
                    errorsEl.prepend(li);
                }
                if (json.saran_format_tanggal && fmtSel && typeof Swal !== 'undefined') {
                    const nama = json.saran_format_tanggal === 'mdy' ? 'Amerika (bulan/hari)' : 'Indonesia (hari/bulan)';
                    const pilih = await Swal.fire({
                        title: 'Tanggal di luar periode',
                        html: `${json.out_of_period} baris bertanggal di luar periode. Bila file ini dibaca dengan setelan tanggal <b>${nama}</b>, semua baris masuk periode.<br><br>Biasanya ini terjadi karena Excel di komputer pembuat file memakai setelan ${nama}.`,
                        icon: 'question',
                        showCancelButton: true,
                        confirmButtonText: `Pakai setelan ${nama.split(' ')[0]} dan cek ulang`,
                        cancelButtonText: 'Tidak, lihat errornya',
                    });
                    if (pilih.isConfirmed) {
                        isiManual(Object.assign({}, json.setelan, { format_tanggal: json.saran_format_tanggal }));
                        setTimeout(() => form.requestSubmit(), 0);
                        return;
                    }
                }
                if (json.error_file_url && errorFileWrapper && errorFileLink) {
                    errorFileLink.href = json.error_file_url;
                    errorFileWrapper.style.display = 'block';
                }
                if (typeof Swal !== 'undefined') {
                    if (json.error_file_url) {
                        const warnText = json.all_failed
                            ? (json.preview ? 'File ini belum bisa di-import karena ada baris error. Perbaiki dulu barisnya.' : 'Semua data tidak dimasukkan ke database karena ada error.')
                            : 'Sebagian data gagal diimport. Download file error untuk detail.';
                        Swal.fire({
                            title: json.preview ? 'Ada baris yang perlu diperbaiki' : 'Import selesai dengan error',
                            text: warnText,
                            icon: 'warning',
                            showCancelButton: true,
                            confirmButtonText: 'Download',
                            cancelButtonText: 'Tutup',
                        }).then((result) => {
                            if (result.isConfirmed && json.error_file_url) {
                                window.location.href = json.error_file_url;
                            }
                        });
                    } else {
                        Swal.fire({
                            title: 'Import berhasil',
                            text: `${json.created ?? 0} baris jurnal masuk sebagai batch ${json.batch ?? ''}.`,
                            icon: 'success',
                            showCancelButton: true,
                            confirmButtonText: 'Lihat transaksinya',
                            cancelButtonText: 'Tutup',
                        }).then((result) => {
                            if (result.isConfirmed && json.batch_id) {
                                window.location.href = `${listUrl}?tab=transaksi&batch_id=${json.batch_id}`;
                            }
                        });
                    }
                }
            } catch (err) {
                if (errorEl) errorEl.textContent = 'Gagal import.';
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', 'Gagal import', 'error');
                }
            } finally {
                setLoading(false);
            }
        });

        document.querySelectorAll('.btn-cancel-batch').forEach((btn) => {
            btn.addEventListener('click', async () => {
                const kode = btn.dataset.kode;
                const rows = btn.dataset.rows;
                if (typeof Swal !== 'undefined') {
                    const confirm = await Swal.fire({
                        title: `Batalkan import ${kode}?`,
                        text: `${rows} baris jurnal dari import ini akan dihapus. Data dari import lain tidak terpengaruh.`,
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonText: 'Ya, batalkan',
                        cancelButtonText: 'Tidak',
                    });
                    if (!confirm.isConfirmed) return;
                } else if (!window.confirm(`Batalkan import ${kode}?`)) {
                    return;
                }
                btn.disabled = true;
                try {
                    const res = await fetch(btn.dataset.url, {
                        method: 'DELETE',
                        headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                    });
                    const json = await res.json().catch(() => ({}));
                    if (!res.ok) throw new Error(json.message || 'Gagal membatalkan import.');
                    if (typeof Swal !== 'undefined') await Swal.fire('Berhasil', json.message, 'success');
                    window.location.reload();
                } catch (err) {
                    btn.disabled = false;
                    if (typeof Swal !== 'undefined') Swal.fire('Error', err.message, 'error');
                }
            });
        });

        clearBtn?.addEventListener('click', async () => {
            const doDelete = async () => {
                const res = await fetch(destroyUrl, {
                    method: 'DELETE',
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                        'Accept': 'application/json',
                    },
                });
                const text = await res.text();
                let json;
                try { json = JSON.parse(text); } catch (err) {
                    throw new Error('Respons server tidak valid.');
                }
                if (!res.ok) {
                    throw new Error(json.message || 'Gagal menghapus data.');
                }
                return json;
            };

            if (typeof Swal !== 'undefined') {
                const confirm = await Swal.fire({
                    title: 'Hapus semua jurnal?',
                    text: 'Tindakan ini tidak dapat dibatalkan.',
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: 'Hapus',
                    cancelButtonText: 'Batal',
                });
                if (!confirm.isConfirmed) return;
            }

            try {
                const json = await doDelete();
                if (typeof Swal !== 'undefined') {
                    if (json?.was_empty) {
                        Swal.fire('Info', json.message || 'Data jurnal umum sudah kosong.', 'info');
                    } else {
                        const deleted = json?.deleted ?? 0;
                        const msg = deleted > 0
                            ? `Berhasil menghapus ${deleted} data jurnal umum.`
                            : (json.message || 'Semua data jurnal umum berhasil dihapus.');
                        Swal.fire('Berhasil', msg, 'success');
                    }
                }
            } catch (err) {
                if (typeof Swal !== 'undefined') {
                    Swal.fire('Error', err.message || 'Gagal menghapus data.', 'error');
                }
            }
        });
    });
</script>
@endpush
