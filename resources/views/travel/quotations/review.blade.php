@extends('layouts.app')

@section('title', 'Review Penawaran Vendor ' . $inquiry->inquiry_number)

@section('content')
<div class="container-fluid px-4 py-4">
    <div class="mb-3">
        <a href="{{ route('travel.requests.show', $inquiry->travelRequest) }}" class="btn btn-outline-secondary btn-sm">
            <i class="bi bi-arrow-left me-1"></i> Kembali ke Permintaan Perjalanan
        </a>
    </div>

    <div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-3">
        <div>
            <h1 class="h3 mb-0 text-gray-800">Evaluasi & Pemilihan Penawaran Rekanan</h1>
            <p class="text-muted small mb-0 mt-1">Inquiry <strong>{{ $inquiry->inquiry_number }}</strong> dari vendor <strong>{{ $inquiry->vendor->name }}</strong> untuk permintaan <strong>{{ $inquiry->travelRequest->request_number }}</strong>.</p>
        </div>
        <div class="d-flex align-items-center gap-2 flex-wrap">
            @can('createQuotation', $inquiry)
                <a href="{{ route('travel.quotations.create', $inquiry) }}" class="btn btn-outline-primary btn-sm">
                    <i class="bi bi-plus-circle me-1"></i> Input Opsi Penawaran Lain
                </a>
            @endcan
        </div>
    </div>

    @if(session('success'))
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif
    @if(session('error'))
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            {{ session('error') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    @endif

    <div class="row g-4 mb-4">
        @forelse($inquiry->quotations as $package)
            <div class="col-lg-6">
                <div class="card shadow-sm h-100 border {{ $package->status === 'selected' ? 'border-success border-2' : '' }}">
                    <div class="card-header bg-white py-3 d-flex justify-content-between align-items-center">
                        <div>
                            <h5 class="card-title mb-0 fw-bold">{{ $package->package_name }}</h5>
                            <div class="small text-muted">{{ $package->quotation_number }}</div>
                        </div>
                        <div>
                            @php
                                $statusClass = [
                                    'submitted' => 'bg-info text-dark',
                                    'selected' => 'bg-success',
                                    'rejected' => 'bg-danger',
                                    'expired' => 'bg-secondary',
                                ][$package->status] ?? 'bg-secondary';
                            @endphp
                            <span class="badge {{ $statusClass }}">
                                {{ strtoupper($package->status) }}
                            </span>
                        </div>
                    </div>
                    <div class="card-body">
                        <div class="mb-3">
                            <span class="text-muted small">Total Biaya Penawaran:</span>
                            <div class="fs-4 fw-bold text-primary">Rp {{ number_format($package->total_estimated_cost, 0, ',', '.') }}</div>
                            <div class="small text-muted">Masa Berlaku: {{ $package->valid_until ? $package->valid_until->format('d/m/Y H:i') : '-' }}</div>
                        </div>

                        @php
                            $individualServices = $package->services->filter(
                                fn ($s) => $s->isIndividualServiceType() && $s->passengers->isNotEmpty()
                            );
                            $sharedServices = $package->services->filter(
                                fn ($s) => !$s->isIndividualServiceType() && $s->passengers->isNotEmpty()
                            );
                            $unmappedServices = $package->services->filter(
                                fn ($s) => $s->passengers->isEmpty()
                            );

                            $passengerGroups = collect();
                            foreach ($individualServices as $svc) {
                                foreach ($svc->passengers as $pax) {
                                    if (!$passengerGroups->has($pax->id)) {
                                        $passengerGroups->put($pax->id, [
                                            'passenger' => $pax,
                                            'services' => collect(),
                                        ]);
                                    }
                                    $passengerGroups[$pax->id]['services']->push($svc);
                                }
                            }

                            $orderedPaxIds = $inquiry->travelRequest->passengers->pluck('id')->all();
                            $passengerGroups = $passengerGroups->sortBy(function ($group, $paxId) use ($orderedPaxIds) {
                                $pos = array_search($paxId, $orderedPaxIds, true);
                                return $pos === false ? PHP_INT_MAX : $pos;
                            });
                        @endphp

                        @if($passengerGroups->isNotEmpty())
                            <h6 class="fw-semibold mb-2">Rincian Tiket Per Penumpang</h6>
                            <div class="d-flex flex-column gap-3 mb-3">
                                @foreach($passengerGroups as $group)
                                    @php
                                        $pax = $group['passenger'];
                                        $isOneWayPax = ($pax->ticket_booking_plan ?? 'pp') === 'one_way';
                                        $planLabel = $isOneWayPax ? 'One Way' : 'PP';
                                        $paxServices = $group['services']->sortBy(
                                            fn ($s) => ($s->trip_segment ?? 'departure') === 'return' ? 1 : 0
                                        );
                                        $paxSubtotal = (float) $paxServices->sum('estimated_cost');
                                    @endphp
                                    <div class="border rounded p-2 bg-light-subtle">
                                        <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 pb-2 mb-2 border-bottom">
                                            <div>
                                                <span class="fw-bold">{{ $pax->passenger_name }}</span>
                                                <span class="text-muted mx-1">&mdash;</span>
                                                <span class="badge {{ $isOneWayPax ? 'bg-secondary-subtle text-secondary-emphasis border border-secondary-subtle' : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' }}">
                                                    {{ $planLabel }}
                                                </span>
                                                <span class="badge bg-light text-dark border ms-1 fw-normal">
                                                    {{ strtoupper($pax->id_card_type ?? 'KTP') }} {{ $pax->id_card_number ?: '-' }}
                                                </span>
                                            </div>
                                            <div class="small fw-bold text-primary">
                                                Total penumpang: Rp {{ number_format($paxSubtotal, 0, ',', '.') }}
                                            </div>
                                        </div>

                                        <div class="row g-2">
                                            @foreach($paxServices as $svc)
                                                @php
                                                    $rawSegment = $svc->trip_segment;
                                                    $isReturnSeg = ($rawSegment === 'return');
                                                    $segRoute = ($pax->origin && $pax->destination)
                                                        ? ($isReturnSeg ? "{$pax->destination} → {$pax->origin}" : "{$pax->origin} → {$pax->destination}")
                                                        : 'Rute belum tersedia';
                                                    $segDate = $isReturnSeg
                                                        ? ($pax->return_date ?? $svc->service_date)
                                                        : ($pax->departure_date ?? $svc->service_date);
                                                    $legacyRetDate = ($rawSegment === null && !$isOneWayPax) ? $pax->return_date : null;
                                                @endphp
                                                <div class="{{ $paxServices->count() > 1 ? 'col-md-6' : 'col-12' }}">
                                                    <div class="card border h-100 shadow-none">
                                                        <div class="card-body p-2 small">
                                                            <div class="d-flex justify-content-between align-items-start gap-2 mb-1">
                                                                <div>
                                                                    @if($rawSegment !== null)
                                                                        <span class="badge {{ $isReturnSeg ? 'bg-info-subtle text-info-emphasis border border-info-subtle' : 'bg-primary-subtle text-primary-emphasis border border-primary-subtle' }}">
                                                                            {{ $isReturnSeg ? 'Return (Kepulangan)' : 'Departure (Keberangkatan)' }}
                                                                        </span>
                                                                    @endif
                                                                    <span class="badge bg-light text-dark border {{ $rawSegment !== null ? 'ms-1' : '' }}">{{ strtoupper($svc->service_type) }}</span>
                                                                </div>
                                                                <span class="fw-bold text-nowrap">Rp {{ number_format($svc->estimated_cost, 0, ',', '.') }}</span>
                                                            </div>
                                                            <div class="fw-bold">{{ $svc->service_name }}</div>
                                                            @if($svc->flight_number)
                                                                <div class="text-muted">No. Penerbangan: <strong class="text-dark">{{ $svc->flight_number }}</strong></div>
                                                            @endif
                                                            <div class="text-dark mt-1">
                                                                <span class="text-muted">Rute:</span> <strong>{{ $segRoute }}</strong>
                                                            </div>
                                                            <div class="text-dark">
                                                                <span class="text-muted">{{ $legacyRetDate ? 'Berangkat:' : 'Tanggal:' }}</span>
                                                                {{ $segDate ? $segDate->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}
                                                                @if($svc->service_time)
                                                                    <span class="text-muted">&bull; {{ $svc->service_time }}</span>
                                                                @endif
                                                            </div>
                                                            @if($legacyRetDate)
                                                                <div class="text-dark">
                                                                    <span class="text-muted">Kembali:</span>
                                                                    {{ $legacyRetDate->locale('id')->translatedFormat('d F Y') }}
                                                                </div>
                                                            @endif
                                                            @if($svc->service_details)
                                                                <div class="text-muted mt-1">{{ $svc->service_details }}</div>
                                                            @endif
                                                        </div>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        @endif

                        @if($sharedServices->isNotEmpty())
                            <h6 class="fw-semibold mb-2">Layanan Bersama</h6>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Layanan</th>
                                            <th>Penumpang yang Dilayani</th>
                                            <th>Detail</th>
                                            <th>Jadwal Penggunaan</th>
                                            <th class="text-end">Biaya</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sharedServices as $svc)
                                            @php
                                                $svcPax = $svc->passengers;
                                            @endphp
                                            <tr>
                                                <td>
                                                    <span class="badge bg-light text-dark border">{{ strtoupper($svc->service_type) }}</span>
                                                    <span class="badge bg-info text-dark border ms-1">Layanan Bersama</span>
                                                    <div class="fw-bold small mt-1">{{ $svc->service_name }}</div>
                                                </td>
                                                <td class="small">
                                                    @foreach($svcPax as $pax)
                                                        <div class="mb-1">
                                                            <span class="badge bg-light text-dark border fw-normal">
                                                                <strong>{{ $pax->passenger_name }}</strong>
                                                                &mdash; {{ strtoupper($pax->id_card_type ?? 'KTP') }} {{ $pax->id_card_number ?: '-' }}
                                                            </span>
                                                        </div>
                                                    @endforeach
                                                </td>
                                                <td class="small">{{ $svc->service_details ?: '-' }}</td>
                                                <td class="small">
                                                    @if($svc->service_type === 'hotel')
                                                        <div><strong>Check-In:</strong> {{ $svc->service_date ? $svc->service_date->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}</div>
                                                        <div><strong>Check-Out:</strong> {{ $svc->service_end_date ? $svc->service_end_date->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}</div>
                                                    @else
                                                        <div>
                                                            {{ $svc->service_date ? $svc->service_date->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}
                                                            @if($svc->service_end_date)
                                                                s/d {{ $svc->service_end_date->locale('id')->translatedFormat('d F Y') }}
                                                            @endif
                                                        </div>
                                                        @if($svc->service_time)
                                                            <div class="text-muted">{{ $svc->service_time }}</div>
                                                        @endif
                                                    @endif
                                                </td>
                                                <td class="text-end small fw-bold">Rp {{ number_format($svc->estimated_cost, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if($unmappedServices->isNotEmpty())
                            <h6 class="fw-semibold mb-2">Rincian Layanan Termasuk (Belum Dipetakan):</h6>
                            <div class="table-responsive mb-3">
                                <table class="table table-sm table-bordered align-middle mb-0">
                                    <thead class="table-light small">
                                        <tr>
                                            <th>Layanan</th>
                                            <th>Penumpang yang Dilayani</th>
                                            <th>Detail</th>
                                            <th>Tanggal / Jadwal</th>
                                            <th class="text-end">Biaya</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($unmappedServices as $svc)
                                            <tr>
                                                <td>
                                                    <span class="badge bg-light text-dark border">{{ strtoupper($svc->service_type) }}</span>
                                                    @if($svc->trip_segment)
                                                        <span class="badge {{ $svc->trip_segment === 'return' ? 'bg-info-subtle text-info-emphasis' : 'bg-primary-subtle text-primary-emphasis' }} border ms-1">
                                                            {{ $svc->trip_segment === 'return' ? 'Return' : 'Departure' }}
                                                        </span>
                                                    @endif
                                                    <div class="fw-bold small mt-1">{{ $svc->service_name }}</div>
                                                    @if($svc->flight_number)
                                                        <div class="small text-muted">No. Penerbangan: {{ $svc->flight_number }}</div>
                                                    @endif
                                                </td>
                                                <td class="small">
                                                    <span class="text-muted fst-italic">Belum dipetakan</span>
                                                </td>
                                                <td class="small">{{ $svc->service_details ?: '-' }}</td>
                                                <td class="small">
                                                    <div>{{ $svc->service_date ? $svc->service_date->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}</div>
                                                    @if($svc->service_time)
                                                        <div class="text-muted">Jam: {{ $svc->service_time }}</div>
                                                    @endif
                                                </td>
                                                <td class="text-end small fw-bold">Rp {{ number_format($svc->estimated_cost, 0, ',', '.') }}</td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        @endif

                        @if($package->vendor_notes)
                            <div class="bg-light p-2 rounded small mb-3">
                                <strong>Catatan Vendor:</strong> {{ $package->vendor_notes }}
                            </div>
                        @endif
                    </div>
                    <div class="card-footer bg-white border-top-0 pt-0 pb-3">
                        @if($package->status === 'submitted')
                            @can('select', $package)
                                <form method="POST" action="{{ route('travel.quotations.select', $package) }}" onsubmit="return confirm('Pilih paket ini dan konfirmasi booking?');">
                                    @csrf
                                    <button type="submit" class="btn btn-success w-100">
                                        <i class="bi bi-check-circle me-1"></i> Pilih Opsi Ini & Konfirmasi Booking
                                    </button>
                                </form>
                            @endcan
                        @elseif($package->status === 'selected')
                            <div class="alert alert-success small mb-0 text-center">
                                <i class="bi bi-check-circle-fill me-1"></i> Opsi ini telah dipilih dan dikonfirmasi ke rekanan vendor.
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @empty
            <div class="col-12">
                <div class="card shadow-sm">
                    <div class="card-body text-center py-5 text-muted">
                        <i class="bi bi-inbox fs-1 d-block mb-2"></i>
                        Belum ada paket penawaran yang dikirimkan oleh vendor rekanan.
                    </div>
                </div>
            </div>
        @endforelse
    </div>
</div>
@endsection
