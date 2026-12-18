<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\Vendor;
use App\Services\Travel\VendorCreditLimitService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;

class VendorCreditLimitController extends Controller
{
    public function __construct(
        protected VendorCreditLimitService $creditLimitService
    ) {}

    /**
     * Store or update Vendor Credit Limit by Administrator.
     */
    public function update(Request $request, Vendor $vendor): RedirectResponse
    {
        Gate::authorize('manageCreditLimit', $vendor);

        $rawLimit = $request->input('credit_limit');
        if (is_string($rawLimit)) {
            $rawLimit = trim(str_replace(['Rp', ' '], '', $rawLimit));
            if (preg_match('/^\d{1,3}(\.\d{3})+$/', $rawLimit)) {
                $rawLimit = str_replace('.', '', $rawLimit);
            } elseif (preg_match('/^\d{1,3}(\.\d{3})+(,\d+)?$/', $rawLimit)) {
                $rawLimit = str_replace('.', '', $rawLimit);
                $rawLimit = str_replace(',', '.', $rawLimit);
            }
            $request->merge(['credit_limit' => $rawLimit]);
        }

        $validated = $request->validate([
            'credit_limit' => ['required', 'numeric', 'min:0'],
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'min:3', 'max:1000'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'credit_limit.required' => 'Plafon kredit wajib diisi.',
            'credit_limit.numeric' => 'Plafon kredit harus berupa angka yang valid.',
            'credit_limit.min' => 'Plafon kredit tidak boleh bernilai negatif.',
            'effective_date.required' => 'Tanggal efektif wajib diisi.',
            'effective_date.date' => 'Format tanggal efektif tidak valid.',
            'reason.required' => 'Alasan penetapan/perubahan limit wajib diisi.',
            'reason.min' => 'Alasan penetapan/perubahan limit minimal 3 karakter.',
        ]);

        $this->creditLimitService->setCreditLimit(
            $vendor,
            (float) $validated['credit_limit'],
            $validated['effective_date'],
            $validated['reason'],
            $validated['notes'] ?? null,
            $request->user()
        );

        return redirect()->route('travel.vendors.show', $vendor)
            ->with('success', "Credit Limit untuk vendor {$vendor->name} berhasil diperbarui.");
    }
}
