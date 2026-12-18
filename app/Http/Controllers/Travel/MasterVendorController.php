<?php

namespace App\Http\Controllers\Travel;

use App\Http\Controllers\Controller;
use App\Models\Travel\Vendor;
use App\Models\Travel\VendorCategoryContact;
use App\Services\Travel\VendorLifecycleService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class MasterVendorController extends Controller
{
    public function __construct(
        protected VendorLifecycleService $lifecycleService
    ) {}

    public function index(Request $request)
    {
        Gate::authorize('viewAny', Vendor::class);

        $search = $request->input('search');
        $status = $request->input('status');

        $vendors = Vendor::withCount(['users', 'activeHistories'])
            ->when($search, function ($query, $search) {
                $query->where(function ($q) use ($search) {
                    $q->where('code', 'like', "%{$search}%")
                        ->orWhere('name', 'like', "%{$search}%")
                        ->orWhere('contact_person', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('phone', 'like', "%{$search}%");
                });
            })
            ->when($status !== null && $status !== '', function ($query) use ($status) {
                $query->where('is_active', (bool) $status);
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $activeVendor = $this->lifecycleService->getActiveVendor();

        return view('travel.vendors.index', compact('vendors', 'search', 'status', 'activeVendor'));
    }

    public function create()
    {
        Gate::authorize('create', Vendor::class);

        $categories = VendorCategoryContact::CATEGORIES;

        return view('travel.vendors.create', compact('categories'));
    }

    public function store(Request $request)
    {
        Gate::authorize('create', Vendor::class);

        $categoryValidation = $this->getCategoryContactValidation();

        $baseRules = [
            'code' => ['required', 'string', 'max:50', 'unique:vendors,code'],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
            'category_contacts' => ['nullable', 'array'],
        ];

        $validated = $request->validate(
            array_merge($baseRules, $categoryValidation['rules']),
            $categoryValidation['messages'],
            $categoryValidation['attributes']
        );

        $vendorData = collect($validated)->except('category_contacts')->all();

        $vendor = DB::transaction(function () use ($vendorData, $request) {
            $vendor = Vendor::create($vendorData);
            $this->syncCategoryContacts($vendor, $request->input('category_contacts', []));
            return $vendor;
        });

        return redirect()
            ->route('travel.vendors.show', $vendor)
            ->with('success', "Vendor {$vendor->name} berhasil didaftarkan.");
    }

    public function show(Vendor $vendor)
    {
        Gate::authorize('view', $vendor);

        $vendor->load([
            'activeHistories.changedByUser',
            'users' => fn ($q) => $q->latest(),
            'categoryContacts',
            'creditLimit.updatedBy',
            'creditLimitHistories.changedBy',
        ]);

        $categories = VendorCategoryContact::CATEGORIES;
        $creditLimitService = app(\App\Services\Travel\VendorCreditLimitService::class);
        $creditSummary = $creditLimitService->getCreditSummary($vendor);

        return view('travel.vendors.show', compact('vendor', 'categories', 'creditSummary'));
    }

    public function edit(Vendor $vendor)
    {
        Gate::authorize('update', $vendor);

        $vendor->load('categoryContacts');
        $categories = VendorCategoryContact::CATEGORIES;

        return view('travel.vendors.edit', compact('vendor', 'categories'));
    }

    public function update(Request $request, Vendor $vendor)
    {
        Gate::authorize('update', $vendor);

        $categoryValidation = $this->getCategoryContactValidation();

        $baseRules = [
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('vendors', 'code')->ignore($vendor->id),
            ],
            'name' => ['required', 'string', 'max:255'],
            'contact_person' => ['nullable', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:50'],
            'email' => ['nullable', 'email', 'max:255'],
            'address' => ['nullable', 'string'],
            'bank_name' => ['nullable', 'string', 'max:100'],
            'bank_account_number' => ['nullable', 'string', 'max:100'],
            'bank_account_holder' => ['nullable', 'string', 'max:150'],
            'notes' => ['nullable', 'string'],
            'category_contacts' => ['nullable', 'array'],
        ];

        $validated = $request->validate(
            array_merge($baseRules, $categoryValidation['rules']),
            $categoryValidation['messages'],
            $categoryValidation['attributes']
        );

        $vendorData = collect($validated)->except('category_contacts')->all();

        DB::transaction(function () use ($vendor, $vendorData, $request) {
            $vendor->update($vendorData);
            $this->syncCategoryContacts($vendor, $request->input('category_contacts', []));
        });

        return redirect()
            ->route('travel.vendors.show', $vendor)
            ->with('success', "Data vendor {$vendor->name} berhasil diperbarui.");
    }

    /**
     * Synchronize vendor category contacts inside database transaction.
     */
    protected function syncCategoryContacts(Vendor $vendor, array $categoryContacts): void
    {
        foreach (VendorCategoryContact::CATEGORIES as $category) {
            $input = $categoryContacts[$category] ?? null;
            $emailTo = trim((string) ($input['email_to'] ?? ''));
            $picName = trim((string) ($input['pic_name'] ?? ''));
            $emailCc = trim((string) ($input['email_cc'] ?? ''));
            $notes = trim((string) ($input['notes'] ?? ''));

            if ($emailTo !== '') {
                // Normalize CC emails (split, trim, filter, join cleanly)
                $normalizedCc = null;
                if ($emailCc !== '') {
                    $parts = preg_split('/[;,]+/', $emailCc);
                    $cleanParts = array_values(array_filter(array_map('trim', $parts ?: [])));
                    $normalizedCc = !empty($cleanParts) ? implode(', ', $cleanParts) : null;
                }

                $vendor->categoryContacts()->updateOrCreate(
                    ['service_category' => $category],
                    [
                        'pic_name' => $picName !== '' ? $picName : null,
                        'email_to' => $emailTo,
                        'email_cc' => $normalizedCc,
                        'notes' => $notes !== '' ? $notes : null,
                    ]
                );
            } else {
                // If email_to is empty, remove any existing category contact so fallback takes effect
                $vendor->categoryContacts()->where('service_category', $category)->delete();
            }
        }
    }

    /**
     * Get category contacts validation rules, messages, and attributes.
     *
     * @return array{rules: array<string, mixed>, messages: array<string, string>, attributes: array<string, string>}
     */
    protected function getCategoryContactValidation(): array
    {
        $categories = VendorCategoryContact::CATEGORIES;
        $rules = [];
        $messages = [];
        $attributes = [];

        foreach ($categories as $cat) {
            $label = VendorCategoryContact::CATEGORY_LABELS[$cat] ?? ucfirst($cat);
            $rules["category_contacts.{$cat}"] = ['nullable', 'array'];
            $rules["category_contacts.{$cat}.pic_name"] = ['nullable', 'string', 'max:150'];
            $rules["category_contacts.{$cat}.email_to"] = [
                'nullable',
                'email',
                'max:255',
                "required_with:category_contacts.{$cat}.pic_name,category_contacts.{$cat}.email_cc,category_contacts.{$cat}.notes",
            ];
            $rules["category_contacts.{$cat}.email_cc"] = [
                'nullable',
                'string',
                function ($attribute, $value, $fail) use ($label) {
                    if (empty(trim((string) $value))) {
                        return;
                    }
                    $emails = preg_split('/[;,]+/', (string) $value);
                    foreach ($emails as $email) {
                        $clean = trim($email);
                        if ($clean !== '' && !filter_var($clean, FILTER_VALIDATE_EMAIL)) {
                            $fail("Format alamat email CC \"{$clean}\" pada kategori {$label} tidak valid. Pisahkan beberapa alamat dengan koma (,) atau titik koma (;).");
                        }
                    }
                },
            ];
            $rules["category_contacts.{$cat}.notes"] = ['nullable', 'string', 'max:1000'];

            $attributes["category_contacts.{$cat}.email_to"] = "Email Tujuan ({$label})";
            $attributes["category_contacts.{$cat}.email_cc"] = "Email CC ({$label})";
            $attributes["category_contacts.{$cat}.pic_name"] = "PIC ({$label})";
            $attributes["category_contacts.{$cat}.notes"] = "Catatan ({$label})";
            $messages["category_contacts.{$cat}.email_to.required_with"] = "Alamat Email Tujuan (To) wajib diisi jika rincian kontak kategori {$label} diisi.";
        }

        return compact('rules', 'messages', 'attributes');
    }

    public function activate(Request $request, Vendor $vendor)
    {
        Gate::authorize('activate', $vendor);

        $validated = $request->validate([
            'effective_date' => ['required', 'date'],
            'reason' => ['required', 'string', 'max:1000'],
        ]);

        $this->lifecycleService->activateVendor(
            $vendor->id,
            $validated['effective_date'],
            $validated['reason'],
            auth()->id()
        );

        return redirect()
            ->route('travel.vendors.show', $vendor)
            ->with('success', "Vendor {$vendor->name} berhasil diaktifkan sebagai rekanan utama.");
    }

    public function destroy(Vendor $vendor)
    {
        Gate::authorize('delete', $vendor);

        if ($vendor->is_active) {
            return back()->with('error', 'Vendor yang sedang aktif tidak dapat dihapus. Nonaktifkan terlebih dahulu.');
        }

        if ($vendor->users()->exists()) {
            return back()->with('error', 'Vendor memiliki akun pengguna portal terkait. Hapus akun pengguna terlebih dahulu.');
        }

        $vendor->delete();

        return redirect()
            ->route('travel.vendors.index')
            ->with('success', "Vendor {$vendor->name} berhasil dihapus.");
    }
}
