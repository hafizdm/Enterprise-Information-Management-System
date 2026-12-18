<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Permintaan Penawaran Perjalanan Dinas — PT Rapid Infrastruktur Indonesia</title>
</head>

@php
    $inquiryVendor = $vendor ?? $inquiry->vendor ?? null;
    $resolvedCategory = $category ?? $inquiry->service_category ?? null;
    $resolvedContact = $categoryContact ?? ($resolvedCategory ? $inquiryVendor?->getContactForCategory($resolvedCategory) : null);
    $picDisplay = $resolvedContact?->pic_name ?: $inquiryVendor?->pic_name;
    $passengersList = $categoryPassengers ?? $inquiry->category_passengers ?? $travelRequest->passengers;
@endphp

<body style="margin:0; padding:0; background-color:#f4f6f8; font-family:Arial, Helvetica, sans-serif; color:#273444;">
    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="background-color:#f4f6f8; padding:24px 12px;">
        <tr>
            <td align="center">
                <table role="presentation" width="840" cellspacing="0" cellpadding="0" border="0" style="width:100%; max-width:840px; table-layout:fixed; background-color:#ffffff; border:1px solid #e2e8f0;">

                    <!-- RAPID HEADER -->
                    <tr>
                        <td style="padding:28px 32px; border-bottom:3px solid #1769aa;">
                            <img
                                src="{{ asset('images/company-logo.png') }}"
                                alt="RAPID"
                                width="240"
                                style="display:block; width:240px; max-width:100%; height:auto; border:0;"
                            >
                            <div style="margin-top:8px; font-size:13px; color:#64748b;">
                                PT Rapid Infrastruktur Indonesia &mdash; Engineering Information Management System (EIMS)
                            </div>
                        </td>
                    </tr>

                    <!-- EMAIL BODY -->
                    <tr>
                        <td style="padding:28px 32px; font-size:14px; line-height:1.7;">

                            <h2 style="margin:0 0 12px; font-size:20px; color:#1e293b;">
                                Permintaan Penawaran Perjalanan Dinas{{ $resolvedCategory ? ' — ' . ($inquiry->category_label) : '' }}
                            </h2>

                            <p style="margin:0 0 16px;">
                                Kepada Yth. <strong>{{ $inquiryVendor?->name ?? 'Rekanan Travel' }}</strong>@if($picDisplay) (u.p. {{ $picDisplay }})@endif,
                            </p>

                            <p style="margin:0 0 20px;">
                                Mohon bantuan penawaran harga (quotation) untuk kebutuhan
                                @if($resolvedCategory === 'flight')
                                    <strong>Tiket Pesawat (Flight)</strong>
                                @elseif($resolvedCategory === 'hotel')
                                    <strong>Akomodasi Hotel</strong>
                                @elseif($resolvedCategory === 'ground_transport')
                                    <strong>Transportasi Darat &amp; Laut</strong>
                                @elseif($resolvedCategory === 'other')
                                    <strong>Layanan Perjalanan Lainnya</strong>
                                @else
                                    perjalanan dinas
                                @endif
                                PT Rapid Infrastruktur Indonesia dengan rincian sebagai berikut:
                            </p>

                            <!-- RINGKASAN PERMINTAAN PERJALANAN -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; font-size:14px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:8px 0; width:195px; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">No. Inquiry</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1769aa; border-bottom:1px solid #f1f5f9;">{{ $inquiry->inquiry_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">No. Travel Request</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">{{ $travelRequest->request_number }}</td>
                                </tr>

                                @if($resolvedCategory === 'hotel')
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Kategori Layanan</td>
                                        <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">Akomodasi Hotel</td>
                                    </tr>
                                    @if($travelRequest->preferred_hotel)
                                        <tr>
                                            <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Preferensi Hotel</td>
                                            <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">
                                                {{ $travelRequest->preferred_hotel }}
                                            </td>
                                        </tr>
                                    @endif
                                @elseif($resolvedCategory === 'flight')
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Kategori Layanan</td>
                                        <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">Tiket Pesawat (Flight)</td>
                                    </tr>
                                    @if($travelRequest->preferred_airline)
                                        <tr>
                                            <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Preferensi Maskapai</td>
                                            <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">
                                                {{ $travelRequest->preferred_airline }}
                                            </td>
                                        </tr>
                                    @endif
                                @elseif($resolvedCategory === 'ground_transport')
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Kategori Layanan</td>
                                        <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">Transportasi Darat &amp; Laut</td>
                                    </tr>
                                @elseif($resolvedCategory === 'other')
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Kategori Layanan</td>
                                        <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">Layanan Perjalanan Lainnya</td>
                                    </tr>
                                @else
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Layanan yang Dibutuhkan</td>
                                        <td style="padding:8px 0; border-bottom:1px solid #f1f5f9;">
                                            @php
                                                $services = [];
                                                if ($travelRequest->need_flight) $services[] = 'Tiket Pesawat / Transportasi Utama';
                                                if ($travelRequest->need_hotel) $services[] = 'Akomodasi Hotel';
                                                if ($travelRequest->need_local_transport) $services[] = 'Transportasi Lokal';
                                            @endphp
                                            <strong>{{ count($services) ? implode(', ', $services) : '-' }}</strong>
                                        </td>
                                    </tr>
                                    @if($travelRequest->preferred_airline)
                                        <tr>
                                            <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Preferensi Maskapai</td>
                                            <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">
                                                {{ $travelRequest->preferred_airline }}
                                            </td>
                                        </tr>
                                    @endif
                                    @if($travelRequest->preferred_hotel)
                                        <tr>
                                            <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Preferensi Hotel</td>
                                            <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">
                                                {{ $travelRequest->preferred_hotel }}
                                            </td>
                                        </tr>
                                    @endif
                                @endif

                                @if($inquiry->deadline_at)
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Batas Waktu Penawaran</td>
                                        <td style="padding:8px 0; font-weight:bold; color:#dc2626; border-bottom:1px solid #f1f5f9;">
                                            {{ $inquiry->deadline_at->format('d M Y H:i') }} WIB
                                        </td>
                                    </tr>
                                @endif
                                @if($inquiry->notes)
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Catatan Khusus Inquiry</td>
                                        <td style="padding:8px 0; border-bottom:1px solid #f1f5f9;">{{ $inquiry->notes }}</td>
                                    </tr>
                                @endif
                                @php
                                    $requestorNotes = $travelRequest->requestor_notes;
                                @endphp
                                @if(filled($requestorNotes))
                                    <tr>
                                        <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Catatan Tambahan</td>
                                        <td style="padding:8px 0; border-bottom:1px solid #f1f5f9;">{!! nl2br(e($requestorNotes)) !!}</td>
                                    </tr>
                                @endif
                            </table>

                            @if($resolvedCategory === 'hotel')
                                <!-- DAFTAR TAMU HOTEL -->
                                <h3 style="margin:0 0 10px; font-size:16px; color:#1e293b;">
                                    Daftar Tamu Hotel ({{ $passengersList->count() }} Tamu)
                                </h3>

                                <div style="width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; margin-bottom:24px;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%; min-width:920px; border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0; table-layout:auto;">
                                        <thead>
                                            <tr style="background-color:#f8fafc; color:#475569;">
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; width:28px; white-space:nowrap;">No.</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:120px;">Nama Tamu Hotel</th>
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; white-space:nowrap;">Jenis Identitas</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Identitas</th>
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; white-space:nowrap;">Gender</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Place of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Date of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Telepon</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:100px;">Kota / Lokasi Hotel</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Check-In</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Check-Out</th>
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; white-space:nowrap;">Jumlah Kamar</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:110px;">Preferensi / Catatan</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($passengersList as $idx => $p)
                                                @php
                                                    $hotelCity = $p->destination ?? $travelRequest->hotel_city ?? $p->spd?->destination ?? '-';
                                                    $checkIn = $p->departure_date ?? $travelRequest->hotel_check_in ?? $p->spd?->date_departure;
                                                    $checkOut = $p->return_date ?? $travelRequest->hotel_check_out ?? $p->spd?->date_return;
                                                    $roomsVal = ($p->ticket_booking_plan === 'hotel' && is_numeric($p->return_time_window))
                                                        ? (int) $p->return_time_window
                                                        : ($travelRequest->hotel_rooms ?? 1);
                                                    $hotelPref = $p->preferred_hotel ?: ($travelRequest->preferred_hotel ?: null);
                                                    $pobDisplay = trim((string) ($p->place_of_birth ?? '')) !== '' ? trim((string) $p->place_of_birth) : '-';
                                                    $dobDisplay = $p->date_of_birth ? $p->date_of_birth->locale('id')->translatedFormat('d M Y') : '-';
                                                @endphp
                                                <tr>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; color:#64748b; white-space:nowrap;">{{ $idx + 1 }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">{{ $p->passenger_name }}</td>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; white-space:nowrap;">
                                                        <span style="display:inline-block; padding:1px 5px; font-size:10px; font-weight:bold; background-color:#f1f5f9; color:#334155; border-radius:3px; border:1px solid #e2e8f0;">
                                                            {{ strtoupper($p->id_card_type ?? 'KTP') }}
                                                        </span>
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-family:monospace; color:#334155; white-space:nowrap;">{{ $p->id_card_number ?: '-' }}</td>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">{{ $p->gender ? ucfirst($p->gender) : '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; overflow-wrap:break-word; word-break:normal;">{{ $pobDisplay }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">{{ $dobDisplay }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">{{ $p->phone_number ?: '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">{{ $hotelCity }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">{{ $checkIn ? \Carbon\Carbon::parse($checkIn)->format('d M Y') : '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">{{ $checkOut ? \Carbon\Carbon::parse($checkOut)->format('d M Y') : '-' }}</td>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; white-space:nowrap;">{{ $roomsVal }} Kamar</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; overflow-wrap:break-word; word-break:normal;">
                                                        @if($hotelPref) <div>{{ $hotelPref }}</div> @endif
                                                        @if($p->specific_needs) <div>{{ $p->specific_needs }}</div> @endif
                                                        @if(!$hotelPref && !$p->specific_needs) - @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="13" style="padding:12px; text-align:center; color:#64748b;">Tidak ada data tamu akomodasi.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @elseif($resolvedCategory === 'ground_transport' || $resolvedCategory === 'other')
                                <!-- DAFTAR PESERTA LAYANAN DARAT/LAUT ATAU LAINNYA -->
                                <h3 style="margin:0 0 10px; font-size:16px; color:#1e293b;">
                                    Daftar Peserta &amp; Rincian Layanan ({{ $passengersList->count() }} Peserta)
                                </h3>

                                <div style="width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; margin-bottom:24px;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%; min-width:920px; border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0; table-layout:auto;">
                                        <thead>
                                            <tr style="background-color:#f8fafc; color:#475569;">
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; width:28px; white-space:nowrap;">No.</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:120px;">Nama Peserta</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Jenis Layanan</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Identitas</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Place of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Date of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Telepon</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Asal / Lokasi</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Tujuan / Keterangan</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Mulai / Berangkat</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Selesai / Kembali</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:110px;">Catatan Khusus</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($passengersList as $idx => $p)
                                                @php
                                                    $pobDisplay = trim((string) ($p->place_of_birth ?? '')) !== '' ? trim((string) $p->place_of_birth) : '-';
                                                    $dobDisplay = $p->date_of_birth ? $p->date_of_birth->locale('id')->translatedFormat('d M Y') : '-';
                                                @endphp
                                                <tr>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; color:#64748b; white-space:nowrap;">{{ $idx + 1 }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">{{ $p->passenger_name }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#334155; white-space:nowrap;">{{ $p->service_type_label }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-family:monospace; color:#334155; white-space:nowrap;">{{ strtoupper($p->id_card_type ?? 'KTP') }} {{ $p->id_card_number ?: '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; overflow-wrap:break-word; word-break:normal;">{{ $pobDisplay }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">{{ $dobDisplay }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">{{ $p->phone_number ?: '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; overflow-wrap:break-word; word-break:normal;">{{ $p->origin ?: '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">{{ $p->destination ?: '-' }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">
                                                        {{ $p->departure_date ? $p->departure_date->format('d M Y') : '-' }}
                                                        @if($p->departure_time_window)
                                                            <div style="font-size:11px; color:#64748b;">({{ $p->departure_time_window }})</div>
                                                        @endif
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">
                                                        @if($p->return_date)
                                                            {{ $p->return_date->format('d M Y') }}
                                                            @if($p->return_time_window)
                                                                <div style="font-size:11px; color:#64748b;">({{ $p->return_time_window }})</div>
                                                            @endif
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; overflow-wrap:break-word; word-break:normal;">{{ $p->specific_needs ?: '-' }}</td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="12" style="padding:12px; text-align:center; color:#64748b;">Tidak ada data peserta untuk kategori layanan ini.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            @else
                                <!-- DAFTAR PENUMPANG FLIGHT ATAU LEGACY -->
                                <h3 style="margin:0 0 10px; font-size:16px; color:#1e293b;">
                                    Daftar Penumpang{{ $resolvedCategory === 'flight' ? ' Penerbangan' : '' }} ({{ $passengersList->count() }} Orang)
                                </h3>

                                <div style="width:100%; max-width:100%; overflow-x:auto; -webkit-overflow-scrolling:touch; margin-bottom:24px;">
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="width:100%; min-width:920px; border-collapse:collapse; font-size:12px; border:1px solid #e2e8f0; table-layout:auto;">
                                        <thead>
                                            <tr style="background-color:#f8fafc; color:#475569;">
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; width:28px; white-space:nowrap;">No.</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:120px;">Nama Penumpang</th>
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; white-space:nowrap;">Jenis Identitas</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Identitas</th>
                                                <th align="center" style="padding:8px 6px; border:1px solid #e2e8f0; white-space:nowrap;">Gender</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Place of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Date of Birth</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Nomor Telepon</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Origin</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; min-width:95px;">Destination</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Berangkat</th>
                                                <th align="left" style="padding:8px 8px; border:1px solid #e2e8f0; white-space:nowrap;">Tanggal Kembali</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($passengersList as $idx => $p)
                                                @php
                                                    $origin = $p->origin ?? $p->spd?->from ?? '-';
                                                    $destination = $p->destination ?? $p->spd?->destination ?? '-';
                                                    $plan = ($p->ticket_booking_plan ?? $p->spd?->ticket_booking_plan ?? 'pp') === 'one_way' ? 'one_way' : 'pp';
                                                    $depDate = $p->departure_date ?? $p->spd?->date_departure;
                                                    $depTime = $p->departure_time_window;
                                                    $retDate = ($plan === 'one_way') ? null : ($p->return_date ?? ($p->spd?->ticket_booking_plan !== 'one_way' ? $p->spd?->date_return : null));
                                                    $retTime = ($plan === 'one_way') ? null : $p->return_time_window;
                                                    $pobDisplay = trim((string) ($p->place_of_birth ?? '')) !== '' ? trim((string) $p->place_of_birth) : '-';
                                                    $dobDisplay = $p->date_of_birth ? $p->date_of_birth->locale('id')->translatedFormat('d M Y') : '-';
                                                @endphp
                                                <tr data-route="{{ $origin }} &rarr; {{ $destination }}">
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; color:#64748b; white-space:nowrap;">{{ $idx + 1 }}</td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">
                                                        {{ $p->passenger_name }}
                                                    </td>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; white-space:nowrap;">
                                                        <span style="display:inline-block; padding:1px 5px; font-size:10px; font-weight:bold; background-color:#f1f5f9; color:#334155; border-radius:3px; border:1px solid #e2e8f0;">
                                                            {{ strtoupper($p->id_card_type ?? 'KTP') }}
                                                        </span>
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-family:monospace; color:#334155; white-space:nowrap;">
                                                        {{ $p->id_card_number ?: '-' }}
                                                    </td>
                                                    <td align="center" style="padding:8px 6px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">
                                                        {{ $p->gender ? ucfirst($p->gender) : '-' }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; overflow-wrap:break-word; word-break:normal;">
                                                        {{ $pobDisplay }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">
                                                        {{ $dobDisplay }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#475569; white-space:nowrap;">
                                                        {{ $p->phone_number ?: '-' }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">
                                                        {{ $origin }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; font-weight:bold; color:#1e293b; overflow-wrap:break-word; word-break:normal;">
                                                        {{ $destination }}
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">
                                                        @if($depDate)
                                                            {{ $depDate->format('d M Y') }}
                                                            @if($depTime)
                                                                <div style="font-size:11px; color:#64748b;">({{ $depTime }})</div>
                                                            @endif
                                                        @else
                                                            -
                                                        @endif
                                                    </td>
                                                    <td style="padding:8px 8px; border:1px solid #f1f5f9; color:#1e293b; white-space:nowrap;">
                                                        @if($plan === 'one_way' || !$retDate)
                                                            -
                                                        @else
                                                            {{ $retDate->format('d M Y') }}
                                                            @if($retTime)
                                                                <div style="font-size:11px; color:#64748b;">({{ $retTime }})</div>
                                                            @endif
                                                        @endif
                                                    </td>
                                                </tr>
                                            @empty
                                                <tr>
                                                    <td colspan="12" style="padding:12px; text-align:center; color:#64748b;">Tidak ada data penumpang.</td>
                                                </tr>
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>

                                @if($passengersList->isNotEmpty())
                                    <div style="margin:0 0 16px; border:1px solid #cbd5e1; border-radius:6px; background-color:#f8fafc; padding:12px 14px;">
                                        <div style="font-size:13px; font-weight:bold; color:#1e293b; margin-bottom:8px;">
                                            Rincian Segmen Perjalanan Per Penumpang (Keberangkatan &amp; Kepulangan)
                                        </div>
                                        <p style="margin:0 0 10px; font-size:12px; color:#334155;">
                                            <strong>Catatan Penawaran PP (Pulang-Pergi):</strong> Untuk penumpang dengan rencana tiket <strong>PP</strong>, maskapai/operator, nomor penerbangan, jadwal, detail layanan, serta biaya pada segmen <strong>Keberangkatan (Departure)</strong> dan segmen <strong>Kepulangan (Return)</strong> <strong>dapat berbeda</strong>. Mohon merinci penawaran harga dan jadwal secara terpisah untuk masing-masing segmen perjalanan per penumpang.
                                        </p>

                                        @foreach($passengersList as $idx => $p)
                                            @php
                                                $segOrigin = $p->origin ?? $p->spd?->from ?? '-';
                                                $segDest = $p->destination ?? $p->spd?->destination ?? '-';
                                                $segPlan = ($p->ticket_booking_plan ?? $p->spd?->ticket_booking_plan ?? 'pp') === 'one_way' ? 'one_way' : 'pp';
                                                $segDepDate = $p->departure_date ?? $p->spd?->date_departure;
                                                $segDepTime = $p->departure_time_window;
                                                $segRetDate = ($segPlan === 'one_way') ? null : ($p->return_date ?? ($p->spd?->ticket_booking_plan !== 'one_way' ? $p->spd?->date_return : null));
                                                $segRetTime = ($segPlan === 'one_way') ? null : $p->return_time_window;
                                            @endphp
                                            <div style="border:1px solid #e2e8f0; border-radius:4px; background-color:#ffffff; padding:8px 10px; margin-bottom:8px; font-size:12px;">
                                                <div style="font-weight:bold; color:#0f172a; margin-bottom:4px;">
                                                    {{ $idx + 1 }}. {{ $p->passenger_name }}
                                                    <span style="font-weight:normal; color:#475569;">({{ $segPlan === 'one_way' ? 'One Way' : 'PP' }})</span>
                                                </div>
                                                <div style="color:#334155; margin-bottom:{{ $segPlan === 'pp' ? '4px' : '0' }};">
                                                    <strong>Segmen 1 &mdash; Keberangkatan (Departure):</strong>
                                                    {{ $segOrigin }} &rarr; {{ $segDest }}
                                                    &bull; Tanggal: {{ $segDepDate ? \Carbon\Carbon::parse($segDepDate)->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}
                                                    @if($segDepTime)
                                                        ({{ $segDepTime }})
                                                    @endif
                                                </div>
                                                @if($segPlan === 'pp')
                                                    <div style="color:#334155;">
                                                        <strong>Segmen 2 &mdash; Kepulangan (Return):</strong>
                                                        {{ $segDest }} &rarr; {{ $segOrigin }}
                                                        &bull; Tanggal: {{ $segRetDate ? \Carbon\Carbon::parse($segRetDate)->locale('id')->translatedFormat('d F Y') : 'Belum tersedia' }}
                                                        @if($segRetTime)
                                                            ({{ $segRetTime }})
                                                        @endif
                                                    </div>
                                                @endif
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            @endif

                            <p style="margin:0 0 20px; color:#475569;">
                                @if($resolvedCategory === 'hotel')
                                    Mohon mengirimkan opsi penawaran harga beserta tipe kamar, ketersediaan, dan batas waktu masa berlaku penawaran (time limit) dengan mencantumkan nomor referensi <strong>{{ $inquiry->inquiry_number }}</strong>.
                                @elseif($resolvedCategory === 'flight')
                                    Mohon mengirimkan opsi penawaran harga beserta rincian jadwal penerbangan, maskapai, dan batas waktu masa berlaku penawaran (time limit) dengan mencantumkan nomor referensi <strong>{{ $inquiry->inquiry_number }}</strong>.
                                @else
                                    Mohon mengirimkan opsi penawaran harga beserta rincian layanan dan batas waktu masa berlaku penawaran (time limit) dengan mencantumkan nomor referensi <strong>{{ $inquiry->inquiry_number }}</strong>.
                                @endif
                            </p>

                            <p style="margin:0; color:#475569;">
                                Hormat kami,<br>
                                <strong>HR/GA Head Office &mdash; PT Rapid Infrastruktur Indonesia</strong>
                            </p>

                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding:16px 32px; background-color:#f8fafc; border-top:1px solid #e2e8f0; font-size:11px; line-height:1.6; color:#94a3b8;">
                            Email ini dikirim melalui Engineering Information Management System (EIMS) PT Rapid Infrastruktur Indonesia. Referensi Inquiry: {{ $inquiry->inquiry_number }}.
                        </td>
                    </tr>

                </table>
            </td>
        </tr>
    </table>
</body>
</html>
