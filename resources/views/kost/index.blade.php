@extends('layouts.app')

@section('title', 'Cari Kost - Kosdedor RT 07 Trini')

@section('content')
<div class="container py-4 py-lg-5">
    <div class="row g-4 align-items-start">
        <!-- Sidebar Filter Kiri -->
        <div class="col-lg-3">
            <div class="bg-white p-3 p-lg-4 rounded-3" style="border: 1px solid var(--kd-border);">
                <h6 class="fw-bold mb-3" style="color: #1E1611; font-size: 16px;">Filter</h6>

                <form action="{{ route('kost.index') }}" method="GET" id="filterKostForm">
                    @if(request('q'))
                        <input type="hidden" name="q" value="{{ request('q') }}">
                    @endif

                    <!-- Tipe -->
                    <div class="mb-3">
                        <label for="filter-tipe" class="form-label fw-semibold" style="font-size: 12.5px; color: #3D2A1E;">Tipe</label>
                        <select id="filter-tipe" name="tipe" class="form-select" style="font-size: 13px; border-color: var(--kd-border); border-radius: 8px;" onchange="this.form.submit()">
                            <option value="Semua" {{ in_array(request('tipe', 'Semua'), ['Semua', 'Semua tipe']) ? 'selected' : '' }}>Semua</option>
                            <option value="Putra" {{ request('tipe') === 'Putra' ? 'selected' : '' }}>Putra</option>
                            <option value="Putri" {{ request('tipe') === 'Putri' ? 'selected' : '' }}>Putri</option>
                            <option value="Campur" {{ request('tipe') === 'Campur' ? 'selected' : '' }}>Campur</option>
                        </select>
                    </div>

                    <!-- Harga maksimal (Rp) -->
                    <div class="mb-3">
                        <label for="filter-harga" class="form-label fw-semibold" style="font-size: 12.5px; color: #3D2A1E;">Harga maksimal (Rp)</label>
                        <input id="filter-harga" type="number" name="harga_max" class="form-control" style="font-size: 13px; border-color: var(--kd-border); border-radius: 8px;" placeholder="mis. 900000" value="{{ request('harga_max') }}" onchange="this.form.submit()">
                    </div>

                    <!-- Checkboxes Fasilitas & Status -->
                    <div class="d-flex flex-column gap-2 mb-3" style="font-size: 13px; color: #3D2A1E;">
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="ac" value="1" id="filter-ac" {{ request()->boolean('ac') ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="form-check-label" for="filter-ac">AC</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="km_dalam" value="1" id="filter-km" {{ request()->boolean('km_dalam') ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="form-check-label" for="filter-km">Kamar mandi dalam</label>
                        </div>
                        <div class="form-check mb-0">
                            <input class="form-check-input" type="checkbox" name="tersedia" value="1" id="filter-tersedia" {{ request()->boolean('tersedia') ? 'checked' : '' }} onchange="this.form.submit()">
                            <label class="form-check-label" for="filter-tersedia">Hanya yang tersedia</label>
                        </div>
                    </div>

                    <!-- Peta Ilustrasi -->
                    <div class="rounded-3 overflow-hidden mb-2" style="border: 1px solid var(--kd-border); background: #EAE0D5;">
                        <svg viewBox="0 0 240 135" class="w-100 d-block" xmlns="http://www.w3.org/2000/svg" role="img" aria-label="Peta ilustrasi area RT 07 Trini">
                            <rect width="240" height="135" fill="#E8DDD0"/>
                            <path d="M-10 45 L140 -10 M-10 95 L250 15 M30 145 L250 65 M120 145 L250 100" stroke="#F8F3EC" stroke-width="8" stroke-linecap="round"/>
                            <path d="M40 -10 L105 145 M145 -10 L195 145" stroke="#F8F3EC" stroke-width="6" stroke-linecap="round"/>
                            <!-- Pin 1 -->
                            <g transform="translate(55, 52)">
                                <path d="M0 -14 C-5 -14 -8 -10 -8 -6 C-8 0 0 8 0 8 C0 8 8 0 8 -6 C8 -10 5 -14 0 -14 Z" fill="#C83E2B"/>
                                <circle cx="0" cy="-6" r="2.5" fill="#fff"/>
                            </g>
                            <!-- Pin 2 -->
                            <g transform="translate(152, 40)">
                                <path d="M0 -14 C-5 -14 -8 -10 -8 -6 C-8 0 0 8 0 8 C0 8 8 0 8 -6 C8 -10 5 -14 0 -14 Z" fill="#C83E2B"/>
                                <circle cx="0" cy="-6" r="2.5" fill="#fff"/>
                            </g>
                            <!-- Pin 3 -->
                            <g transform="translate(115, 86)">
                                <path d="M0 -14 C-5 -14 -8 -10 -8 -6 C-8 0 0 8 0 8 C0 8 8 0 8 -6 C8 -10 5 -14 0 -14 Z" fill="#C83E2B"/>
                                <circle cx="0" cy="-6" r="2.5" fill="#fff"/>
                            </g>
                            <!-- Pin 4 -->
                            <g transform="translate(86, 108)">
                                <path d="M0 -14 C-5 -14 -8 -10 -8 -6 C-8 0 0 8 0 8 C0 8 8 0 8 -6 C8 -10 5 -14 0 -14 Z" fill="#C83E2B"/>
                                <circle cx="0" cy="-6" r="2.5" fill="#fff"/>
                            </g>
                        </svg>
                    </div>
                    <p class="text-muted mb-0" style="font-size: 11px; line-height: 1.4;">
                        Peta ilustrasi. Nanti diganti Google Maps / Leaflet.
                    </p>
                </form>
            </div>
        </div>

        <!-- Konten Daftar Kost Kanan -->
        <div class="col-lg-9">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h5 class="fw-bold mb-0" style="color: #1E1611; font-size: 18px;">Daftar kost</h5>
                <span class="text-muted" style="font-size: 12.5px;">{{ $kosts->count() }} kost</span>
            </div>

            <div class="row g-3 g-lg-4">
                @forelse($kosts as $kost)
                    @php
                        $cardBg = ($kost->bg_color && $kost->bg_color !== '#ccfbf1') ? $kost->bg_color : '#EDE0D4';
                    @endphp
                    <div class="col-lg-4 col-md-6">
                        <div class="kost-card">
                            <!-- Top Icon / Banner -->
                            <div class="kost-card-hero" style="background-color: {{ $cardBg }};">
                                <span class="{{ $kost->status === 'Tersedia' ? 'badge-tersedia' : 'badge-penuh' }} position-absolute top-0 start-0 m-3">
                                    {{ $kost->status }}
                                </span>
                                <button type="button" class="fav-btn" title="Simpan favorit" onclick="event.preventDefault(); event.stopPropagation(); this.classList.toggle('is-fav'); this.innerHTML = this.classList.contains('is-fav') ? '♥' : '♡';">
                                    ♡
                                </button>
                                <span>{{ $kost->icon_emoji ?? '🏠' }}</span>
                            </div>

                            <div class="p-3 d-flex flex-column flex-grow-1">
                                <h6 class="fw-bold mb-1" style="color: #1E1611; font-size: 15px;">
                                    <a href="{{ route('kost.show', $kost->id) }}" class="text-decoration-none stretched-link" style="color: #1E1611;">
                                        {{ $kost->nama_kost }}
                                    </a>
                                </h6>
                                <p class="text-muted mb-2" style="font-size: 12px;">{{ $kost->jarak_kampus }}</p>

                                <div class="d-flex align-items-baseline gap-1 my-2">
                                    <span class="fw-bold" style="color: #3D2A1E; font-size: 18px;">Rp {{ number_format($kost->harga_per_bulan, 0, ',', '.') }}</span>
                                    <span class="text-muted" style="font-size: 12px;">/ bulan</span>
                                </div>

                                <div class="mt-auto pt-1">
                                    @if($kost->terverifikasi_rt)
                                        <span class="badge-verified-rt">Terverifikasi RT 07</span>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 bg-white rounded-3" style="border: 1px solid var(--kd-border);">
                        <h6 class="text-muted mb-2">Belum ada data kost yang sesuai dengan filter.</h6>
                        <a href="{{ route('kost.index') }}" class="btn btn-outline-teal mt-1">Reset Filter</a>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection
