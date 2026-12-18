<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Notifikasi Balasan Vendor EIMS</title>
</head>
<body style="font-family: Arial, Helvetica, sans-serif; background-color: #f1f5f9; margin: 0; padding: 20px; color: #1e293b; line-height: 1.5;">
    <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="max-width: 650px; margin: 0 auto; background-color: #ffffff; border-radius: 8px; border: 1px solid #cbd5e1; overflow: hidden;">
        <!-- Header -->
        <tr>
            <td style="background-color: #1e3a8a; padding: 20px; color: #ffffff;">
                <table width="100%" cellpadding="0" cellspacing="0">
                    <tr>
                        <td>
                            <div style="font-size: 11px; text-transform: uppercase; letter-spacing: 1px; color: #93c5fd; font-weight: bold; margin-bottom: 4px;">EIMS Travel Management</div>
                            <h2 style="margin: 0; font-size: 18px; font-weight: bold; color: #ffffff;">Pemberitahuan: Balasan Penawaran Rekanan Vendor</h2>
                        </td>
                        <td align="right" style="vertical-align: top;">
                            <span style="display: inline-block; background-color: #2563eb; color: #ffffff; padding: 4px 10px; border-radius: 4px; font-size: 12px; font-weight: bold;">
                                {{ $inquiry->inquiry_number }}
                            </span>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <!-- Body Content -->
        <tr>
            <td style="padding: 24px;">
                <p style="margin-top: 0; font-size: 14px;">Halo <strong>Tim HR/GA HO (Mia)</strong>,</p>
                <p style="font-size: 14px; margin-bottom: 18px;">
                    Rekanan vendor <strong>{{ $inquiry->vendor?->name ?? 'Vendor' }}</strong> (<code>{{ $vendorMessage->sender_email }}</code>) telah mengirimkan balasan untuk Travel Inquiry <strong>#{{ $inquiry->inquiry_number }}</strong>.
                </p>

                <!-- Detail Table -->
                <table width="100%" cellpadding="8" cellspacing="0" style="background-color: #f8fafc; border: 1px solid #e2e8f0; border-radius: 6px; font-size: 13px; margin-bottom: 20px;">
                    <tr>
                        <td width="35%" style="color: #64748b; border-bottom: 1px solid #e2e8f0;">No. Permintaan (TR):</td>
                        <td style="font-weight: bold; border-bottom: 1px solid #e2e8f0;">{{ $inquiry->travelRequest?->request_number ?? '-' }}</td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; border-bottom: 1px solid #e2e8f0;">Proyek / Departemen:</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">{{ $inquiry->travelRequest?->project?->name ?? 'General' }}</td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; border-bottom: 1px solid #e2e8f0;">Rute Perjalanan:</td>
                        <td style="font-weight: bold; color: #1e40af; border-bottom: 1px solid #e2e8f0;">
                            {{ $inquiry->travelRequest?->origin ?? '-' }} &rarr; {{ $inquiry->travelRequest?->destination ?? '-' }}
                        </td>
                    </tr>
                    <tr>
                        <td style="color: #64748b; border-bottom: 1px solid #e2e8f0;">Waktu Diterima:</td>
                        <td style="border-bottom: 1px solid #e2e8f0;">
                            {{ $vendorMessage->sent_or_received_at ? $vendorMessage->sent_or_received_at->format('d/m/Y H:i') : now()->format('d/m/Y H:i') }} WIB
                        </td>
                    </tr>
                    <tr>
                        <td style="color: #64748b;">Subjek Email Balasan:</td>
                        <td>{{ $vendorMessage->subject }}</td>
                    </tr>
                </table>

                <!-- Quoted Snippet from Vendor -->
                <div style="margin-bottom: 24px;">
                    <div style="font-size: 12px; font-weight: bold; color: #475569; margin-bottom: 6px; text-transform: uppercase;">
                        Cuplikan Isi Pesan Vendor:
                    </div>
                    <div style="background-color: #f8fafc; border-left: 4px solid #3b82f6; padding: 12px 14px; font-size: 13px; color: #334155; border-radius: 0 4px 4px 0; max-height: 180px; overflow-y: auto;">
                        {!! nl2br(e(Str::limit($vendorMessage->body_text ?: $vendorMessage->body_preview, 450))) !!}
                    </div>
                </div>

                <!-- Action Section Header -->
                <div style="text-align: center; margin-bottom: 12px;">
                    <span style="font-size: 12px; font-weight: bold; text-transform: uppercase; color: #64748b; letter-spacing: 0.5px;">
                        Tindakan Selanjutnya pada EIMS:
                    </span>
                </div>

                <!-- 3 Action Buttons -->
                <table width="100%" cellpadding="0" cellspacing="0" style="margin-bottom: 24px;">
                    <tr>
                        <!-- Button 1: Review Quotation -->
                        <td align="center" style="padding: 6px;">
                            <a href="{{ $reviewUrl }}"
                               style="display: block; background-color: #1d4ed8; color: #ffffff; text-decoration: none; padding: 12px 16px; border-radius: 6px; font-size: 13px; font-weight: bold; text-align: center;">
                                &#128065; Review Quotation
                            </a>
                        </td>
                        <!-- Button 2: Request Revision -->
                        <td align="center" style="padding: 6px;">
                            <a href="{{ $revisionUrl }}"
                               style="display: block; background-color: #d97706; color: #ffffff; text-decoration: none; padding: 12px 16px; border-radius: 6px; font-size: 13px; font-weight: bold; text-align: center;">
                                &#9998; Request Revision
                            </a>
                        </td>
                        <!-- Button 3: Cancel Inquiry -->
                        <td align="center" style="padding: 6px;">
                            <a href="{{ $cancelUrl }}"
                               style="display: block; background-color: #dc2626; color: #ffffff; text-decoration: none; padding: 12px 16px; border-radius: 6px; font-size: 13px; font-weight: bold; text-align: center;">
                                &#10006; Cancel Inquiry
                            </a>
                        </td>
                    </tr>
                </table>

                <!-- Security Note -->
                <div style="background-color: #f1f5f9; border: 1px dashed #cbd5e1; border-radius: 6px; padding: 12px; font-size: 12px; color: #64748b; margin-bottom: 12px;">
                    <strong><i style="color: #0284c7;">&#9432; Catatan Keamanan:</i></strong>
                    Tautan di atas merupakan pintasan aman menuju halaman Inquiry terkait di aplikasi EIMS. Anda tetap diwajibkan untuk login dengan akun terotorisasi dan melakukan konfirmasi pada form yang tersedia di EIMS. Tindakan tidak akan pernah dieksekusi secara otomatis hanya dengan mengklik tombol.
                </div>
            </td>
        </tr>

        <!-- Footer -->
        <tr>
            <td style="background-color: #f8fafc; border-top: 1px solid #e2e8f0; padding: 16px 24px; font-size: 11px; color: #94a3b8; text-align: center;">
                Notifikasi ini dibuat secara otomatis oleh <strong>EIMS Travel Management System</strong> untuk mailbox operasional HR/GA Head Office (<code>{{ $hoMailbox }}</code>).<br>
                Utas percakapan ini disinkronkan secara internal dengan percakapan email vendor terkait.
            </td>
        </tr>
    </table>
</body>
</html>
