@extends('layouts.app')

@section('title', 'Edit Vendor Travel - EIMS')

@section('content')

<div class="mb-4">
    <a href="{{ route('travel.vendors.show', $vendor) }}" class="btn btn-outline-secondary btn-sm mb-2">
        <i class="bi bi-arrow-left me-1"></i> Kembali ke Detail Vendor
    </a>
    <h4 class="mb-1">Edit Vendor: {{ $vendor->name }}</h4>
    <p class="text-muted mb-0">Perbarui data profil dan kontak rekanan travel</p>
</div>

<div class="card border-0 shadow-sm">
    <div class="card-body p-4">
        <form method="POST" action="{{ route('travel.vendors.update', $vendor) }}">
            @csrf
            @method('PUT')

            <div class="row g-3">
                <div class="col-md-4">
                    <label class="form-label fw-semibold">Kode Rekanan <span class="text-danger">*</span></label>
                    <input type="text" name="code" class="form-control @error('code') is-invalid @enderror" value="{{ old('code', $vendor->code) }}" required>
                    @error('code')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-8">
                    <label class="form-label fw-semibold">Nama Biro Perjalanan / Travel Agency <span class="text-danger">*</span></label>
                    <input type="text" name="name" class="form-control @error('name') is-invalid @enderror" value="{{ old('name', $vendor->name) }}" required>
                    @error('name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Contact Person (PIC)</label>
                    <input type="text" name="contact_person" class="form-control @error('contact_person') is-invalid @enderror" value="{{ old('contact_person', $vendor->contact_person) }}">
                    @error('contact_person')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nomor Telepon / WhatsApp</label>
                    <input type="text" name="phone" class="form-control @error('phone') is-invalid @enderror" value="{{ old('phone', $vendor->phone) }}">
                    @error('phone')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Email Operasional</label>
                    <input type="email" name="email" class="form-control @error('email') is-invalid @enderror" value="{{ old('email', $vendor->email) }}">
                    @error('email')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-semibold">Alamat Kantor</label>
                    <textarea name="address" rows="2" class="form-control @error('address') is-invalid @enderror">{{ old('address', $vendor->address) }}</textarea>
                    @error('address')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <hr class="my-3 text-muted">
                <h6 class="fw-bold text-dark mb-0"><i class="bi bi-bank me-1"></i> Informasi Rekening Bank Rekanan</h6>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nama Bank</label>
                    <input type="text" name="bank_name" class="form-control @error('bank_name') is-invalid @enderror" value="{{ old('bank_name', $vendor->bank_name) }}">
                    @error('bank_name')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nomor Rekening</label>
                    <input type="text" name="bank_account_number" class="form-control @error('bank_account_number') is-invalid @enderror" value="{{ old('bank_account_number', $vendor->bank_account_number) }}">
                    @error('bank_account_number')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-4">
                    <label class="form-label fw-semibold">Nama Pemilik Rekening</label>
                    <input type="text" name="bank_account_holder" class="form-control @error('bank_account_holder') is-invalid @enderror" value="{{ old('bank_account_holder', $vendor->bank_account_holder) }}">
                    @error('bank_account_holder')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-md-12">
                    <label class="form-label fw-semibold">Catatan Internal</label>
                    <textarea name="notes" rows="2" class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $vendor->notes) }}</textarea>
                    @error('notes')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12">
                    <hr class="my-3 text-muted">
                    <div class="mb-3">
                        <h6 class="fw-bold text-dark mb-1">
                            <i class="bi bi-envelope-at me-1 text-primary"></i> Kontak Pemesanan Per Kategori Layanan
                        </h6>
                        <small class="text-muted">Konfigurasi alamat email tujuan pemesanan tiket/voucher berdasarkan kategori. Jika tidak diisi, sistem otomatis menggunakan email operasional vendor di atas sebagai fallback.</small>
                    </div>

                    @php
                        $categoryDefinitions = [
                            'flight' => ['label' => 'Pesawat (Flight)', 'icon' => 'bi-airplane', 'hint' => 'Pemesanan tiket pesawat & maskapai'],
                            'hotel' => ['label' => 'Hotel & Akomodasi', 'icon' => 'bi-building', 'hint' => 'Pemesanan voucher hotel & penginapan'],
                            'ground_transport' => ['label' => 'Transportasi Darat & Laut', 'icon' => 'bi-car-front', 'hint' => 'Tiket kereta api, bus travel, rental mobil, & kapal laut'],
                            'other' => ['label' => 'Layanan Lainnya (Other)', 'icon' => 'bi-box-seam', 'hint' => 'Layanan khusus, bagasi tambahan, atau operasional lain'],
                        ];
                    @endphp

                    @foreach($categoryDefinitions as $catKey => $catInfo)
                        @php
                            $contact = $vendor->getContactForCategory($catKey);
                        @endphp
                        <div class="card border rounded-3 mb-3 bg-light bg-opacity-50">
                            <div class="card-header bg-white py-2 border-bottom d-flex align-items-center justify-content-between">
                                <div class="d-flex align-items-center gap-2">
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-2 py-1">
                                        <i class="bi {{ $catInfo['icon'] }} me-1"></i> {{ $catInfo['label'] }}
                                    </span>
                                    <small class="text-muted d-none d-md-inline">{{ $catInfo['hint'] }}</small>
                                </div>
                                @if($contact)
                                    <span class="badge bg-success-subtle text-success border border-success-subtle small">
                                        <i class="bi bi-check-circle me-1"></i> Terkonfigurasi
                                    </span>
                                @else
                                    <span class="badge bg-secondary-subtle text-secondary border small">
                                        Mengikuti Email Utama
                                    </span>
                                @endif
                            </div>
                            <div class="card-body p-3">
                                <div class="row g-2">
                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-secondary">Contact Person (PIC)</label>
                                        <input type="text" 
                                               name="category_contacts[{{ $catKey }}][pic_name]" 
                                               class="form-control form-control-sm @error("category_contacts.{$catKey}.pic_name") is-invalid @enderror" 
                                               value="{{ old("category_contacts.{$catKey}.pic_name", $contact?->pic_name) }}" 
                                               placeholder="Nama PIC {{ $catInfo['label'] }}">
                                        @error("category_contacts.{$catKey}.pic_name")
                                            <div class="invalid-feedback small">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-secondary">
                                            Email Tujuan (To)
                                        </label>
                                        <input type="email" 
                                               name="category_contacts[{{ $catKey }}][email_to]" 
                                               class="form-control form-control-sm @error("category_contacts.{$catKey}.email_to") is-invalid @enderror" 
                                               value="{{ old("category_contacts.{$catKey}.email_to", $contact?->email_to) }}" 
                                               placeholder="booking.{{ $catKey }}@vendor.com">
                                        @error("category_contacts.{$catKey}.email_to")
                                            <div class="invalid-feedback small">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-secondary">
                                            Email Tembusan (CC) <span class="text-muted fw-normal">(Pisahkan koma)</span>
                                        </label>
                                        <input type="text" 
                                               name="category_contacts[{{ $catKey }}][email_cc]" 
                                               class="form-control form-control-sm @error("category_contacts.{$catKey}.email_cc") is-invalid @enderror" 
                                               value="{{ old("category_contacts.{$catKey}.email_cc", $contact?->email_cc) }}" 
                                               placeholder="cc1@vendor.com, cc2@vendor.com">
                                        @error("category_contacts.{$catKey}.email_cc")
                                            <div class="invalid-feedback small">{{ $message }}</div>
                                        @enderror
                                    </div>

                                    <div class="col-md-3">
                                        <label class="form-label small fw-semibold text-secondary">Catatan Kategori</label>
                                        <input type="text" 
                                               name="category_contacts[{{ $catKey }}][notes]" 
                                               class="form-control form-control-sm @error("category_contacts.{$catKey}.notes") is-invalid @enderror" 
                                               value="{{ old("category_contacts.{$catKey}.notes", $contact?->notes) }}" 
                                               placeholder="Ketentuan / jam operasional">
                                        @error("category_contacts.{$catKey}.notes")
                                            <div class="invalid-feedback small">{{ $message }}</div>
                                        @enderror
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="d-flex justify-content-end gap-2 mt-4 pt-3 border-top">
                <a href="{{ route('travel.vendors.show', $vendor) }}" class="btn btn-light">Batal</a>
                <button type="submit" class="btn btn-primary px-4">
                    <i class="bi bi-save me-1"></i> Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

@endsection
