<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Final Booking Confirmation {{ $booking->booking_number }} — PT Rapid Infrastruktur Indonesia</title>
</head>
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
                                Konfirmasi Final Pemesanan{{ $booking->category_label ? ' — ' . $booking->category_label : '' }}
                            </h2>

                            <p style="margin:0 0 16px;">
                                Kepada Yth. <strong>{{ $vendor?->name ?? 'Vendor' }}</strong>,
                            </p>

                            <p style="margin:0 0 20px;">
                                Dengan ini kami memberikan <strong>Konfirmasi Final Pemesanan (Final Booking Confirmation)</strong> untuk perjalanan dinas PT Rapid Infrastruktur Indonesia dengan rincian:
                            </p>

                            <!-- RINGKASAN INFORMASI BOOKING -->
                            <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="border-collapse:collapse; font-size:14px; margin-bottom:24px;">
                                <tr>
                                    <td style="padding:8px 0; width:195px; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">No. Booking</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1769aa; border-bottom:1px solid #f1f5f9;">{{ $booking->booking_number }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Kategori Layanan</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">
                                        {{ $booking->category_label }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">No. Inquiry</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">{{ $inquiry?->inquiry_number ?? '-' }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Paket Terpilih</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#1e293b; border-bottom:1px solid #f1f5f9;">{{ $packageLabel }}</td>
                                </tr>
                                <tr>
                                    <td style="padding:8px 0; color:#64748b; vertical-align:top; border-bottom:1px solid #f1f5f9;">Total Biaya Disetujui</td>
                                    <td style="padding:8px 0; font-weight:bold; color:#15803d; border-bottom:1px solid #f1f5f9;">
                                        @if($booking->booking_type === 'return' && (float) $booking->total_actual_amount <= 0)
                                            Belum ditetapkan
                                        @else
                                            Rp {{ number_format($booking->total_actual_amount, 0, ',', '.') }}
                                        @endif
                                    </td>
                                </tr>
                            </table>

                            <!-- DAFTAR PENUMPANG DAN LAYANAN -->
                            <h3 style="margin:0 0 10px; font-size:16px; color:#1e293b;">
                                Daftar Penumpang dan Layanan
                            </h3>

                            @forelse($passengerEntries as $idx => $entry)
                                <div style="margin:0 0 12px; border:1px solid #cbd5e1; border-radius:6px; background-color:#f8fafc; padding:12px 14px;">
                                    <div style="font-size:14px; font-weight:bold; color:#0f172a; margin-bottom:8px;">
                                        {{ $idx + 1 }}. {{ $entry['name'] }}
                                    </div>
                                    <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:13px; color:#334155; border-collapse:collapse; margin-bottom:{{ !empty($entry['services']) ? '10px' : '0' }};">
                                        <tr>
                                            <td style="padding:4px 0; width:150px; color:#64748b; border-bottom:1px solid #e2e8f0;">NIK / Identitas</td>
                                            <td style="padding:4px 0; font-family:monospace; color:#334155; border-bottom:1px solid #e2e8f0;"><strong>{{ $entry['nik'] }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">Place of Birth</td>
                                            <td style="padding:4px 0; color:#475569; border-bottom:1px solid #e2e8f0;">{{ $entry['place_of_birth'] ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">Date of Birth</td>
                                            <td style="padding:4px 0; color:#475569; border-bottom:1px solid #e2e8f0;">{{ $entry['date_of_birth'] ?? '-' }}</td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; color:#64748b; border-bottom:1px solid #e2e8f0;">Rute</td>
                                            <td style="padding:4px 0; color:#1e293b; border-bottom:1px solid #e2e8f0;"><strong>{{ $entry['route'] }}</strong></td>
                                        </tr>
                                        <tr>
                                            <td style="padding:4px 0; color:#64748b;">Rencana Tiket</td>
                                            <td style="padding:4px 0; color:#475569;">{{ $entry['ticket_plan'] }}</td>
                                        </tr>
                                    </table>

                                    @if(!empty($entry['services']))
                                        @foreach($entry['services'] as $svc)
                                            <div style="border:1px solid #e2e8f0; border-radius:4px; background-color:#ffffff; padding:8px 10px; margin-bottom:8px; font-size:12px;">
                                                <table role="presentation" width="100%" cellspacing="0" cellpadding="0" border="0" style="font-size:12px; color:#1e293b; border-collapse:collapse;">
                                                    @if(!empty($svc['segment_label']))
                                                        <tr>
                                                            <td style="padding:3px 0; width:140px; color:#64748b;">Segmen</td>
                                                            <td style="padding:3px 0;">
                                                                <span style="display:inline-block; padding:1px 6px; border-radius:3px; font-size:11px; font-weight:bold; background-color:#f1f5f9; color:#334155; border:1px solid #e2e8f0;">
                                                                    {{ $svc['segment_label'] }}
                                                                </span>
                                                            </td>
                                                        </tr>
                                                    @endif
                                                    <tr>
                                                        <td style="padding:3px 0; width:140px; color:#64748b;">{{ !empty($svc['segment_label']) ? 'Maskapai / Layanan' : 'Layanan' }}</td>
                                                        <td style="padding:3px 0;">
                                                            <strong>{{ $svc['name'] }}</strong>
                                                            @if(!empty($svc['details']))
                                                                <span style="color:#64748b;">({{ $svc['details'] }})</span>
                                                            @endif
                                                        </td>
                                                    </tr>
                                                    @if(!empty($svc['flight_number']))
                                                        <tr>
                                                            <td style="padding:3px 0; color:#64748b;">No. Penerbangan</td>
                                                            <td style="padding:3px 0;"><strong>{{ $svc['flight_number'] }}</strong></td>
                                                        </tr>
                                                    @endif
                                                    @if(!empty($svc['route']))
                                                        <tr>
                                                            <td style="padding:3px 0; color:#64748b;">Rute Segmen</td>
                                                            <td style="padding:3px 0;"><strong>{{ $svc['route'] }}</strong></td>
                                                        </tr>
                                                    @endif
                                                    <tr>
                                                        <td style="padding:3px 0; color:#64748b;">Jadwal</td>
                                                        <td style="padding:3px 0;">{{ $svc['schedule'] }}</td>
                                                    </tr>
                                                    <tr>
                                                        <td style="padding:3px 0; color:#64748b;">Biaya</td>
                                                        <td style="padding:3px 0; font-weight:bold; color:#1e293b;">{{ $svc['cost_label'] }}</td>
                                                    </tr>
                                                </table>
                                            </div>
                                        @endforeach
                                        @if(count($entry['services']) > 1 && !empty($entry['total_cost_label']))
                                            <div style="text-align:right; font-size:12px; color:#0f172a; margin-top:4px;">
                                                <strong>Subtotal Penumpang: {{ $entry['total_cost_label'] }}</strong>
                                            </div>
                                        @endif
                                    @endif
                                </div>
                            @empty
                                <p style="color:#64748b; font-size:13px;">Belum ada penumpang yang dipetakan untuk booking ini.</p>
                            @endforelse

                            <!-- LAYANAN BERSAMA -->
                            @if(!empty($sharedServices))
                                <h3 style="margin:20px 0 10px; font-size:16px; color:#1e293b;">
                                    Layanan Bersama
                                </h3>
                                <div style="margin:0 0 20px; border:1px solid #cbd5e1; border-radius:6px; background-color:#f8fafc; padding:12px 14px; font-size:13px; color:#334155;">
                                    <ul style="margin:0; padding-left:18px;">
                                        @foreach($sharedServices as $shared)
                                            <li style="margin-bottom:6px;">
                                                <strong>{{ $shared['name'] }}</strong>@if(!empty($shared['details'])) ({{ $shared['details'] }})@endif
                                                &mdash; Jadwal: <strong>{{ $shared['schedule'] }}</strong>
                                                &mdash; Biaya: <strong>{{ $shared['cost_label'] }}</strong>
                                                @if(!empty($shared['passenger_names']))
                                                    &mdash; digunakan oleh <strong>{{ $shared['passenger_names'] }}</strong>.
                                                @endif
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- LEGACY UNMAPPED SERVICES FALLBACK (ONLY FOR PRE-MIGRATION LEGACY DEPARTURE BOOKINGS) -->
                            @if(!empty($unmappedServices))
                                <h3 style="margin:20px 0 10px; font-size:16px; color:#1e293b;">
                                    Layanan yang Dipesan
                                </h3>
                                <div style="margin:0 0 20px; border:1px solid #cbd5e1; border-radius:6px; background-color:#f8fafc; padding:12px 14px; font-size:13px; color:#334155;">
                                    <ul style="margin:0; padding-left:18px;">
                                        @foreach($unmappedServices as $legacySvc)
                                            <li style="margin-bottom:4px;">
                                                <strong>{{ strtoupper($legacySvc->service_type) }}:</strong> {{ $legacySvc->service_name }}
                                                (Rp {{ number_format($legacySvc->actual_cost, 0, ',', '.') }})
                                            </li>
                                        @endforeach
                                    </ul>
                                </div>
                            @endif

                            <!-- INSTRUKSI TAMBAHAN -->
                            @if(!empty($notes))
                                <div style="background-color:#f8fafc; padding:12px 14px; border:1px solid #e2e8f0; border-left:3px solid #1769aa; border-radius:4px; margin:16px 0 20px; font-size:13px; color:#334155;">
                                    <strong>Instruksi Tambahan:</strong><br>
                                    {!! nl2br(e($notes)) !!}
                                </div>
                            @endif

                            <p style="margin:0 0 20px; color:#475569;">
                                Mohon segera memproses tiket/voucher perjalanan dan mengirimkan e-ticket atau hotel voucher resmi dengan membalas email ini.
                            </p>

                            <p style="margin:0; color:#475569;">
                                Hormat kami,<br>
                                <strong>{{ $senderName }}</strong>
                            </p>
                        </td>
                    </tr>

                    <!-- FOOTER -->
                    <tr>
                        <td style="padding:16px 32px; background-color:#f8fafc; border-top:1px solid #e2e8f0; font-size:11px; line-height:1.6; color:#94a3b8;">
                            Email ini dikirim melalui Engineering Information Management System (EIMS) PT Rapid Infrastruktur Indonesia. Booking Reference: {{ $booking->booking_number }}.
                        </td>
                    </tr>
                </table>
            </td>
        </tr>
    </table>
</body>
</html>
