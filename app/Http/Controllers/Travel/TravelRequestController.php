<?php

namespace App\Http\Controllers\Travel;

use App\Enums\Travel\PassengerTravelPurpose;
use App\Http\Controllers\Controller;
use App\Models\Employee;
use App\Models\Project;
use App\Models\Spd;
use App\Models\Travel\TravelBooking;
use App\Models\Travel\TravelRequest;
use App\Models\Travel\Vendor;
use App\Services\Notification\TravelRequestNotificationService;
use App\Services\Travel\TravelRequestService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\View\View;

class TravelRequestController extends Controller
{
    protected TravelRequestNotificationService $notificationService;

    public function __construct(
        protected TravelRequestService $service,
        ?TravelRequestNotificationService $notificationService = null
    ) {
        $this->notificationService = $notificationService ?? app(TravelRequestNotificationService::class);
    }

    /**
     * Display the Central Travel Queue (for HR/GA HO and Site HR/GA).
     */
    public function index(Request $request): View|RedirectResponse
    {
        Gate::authorize('viewAny', TravelRequest::class);

        $query = TravelRequest::with([
            'spd.employee.division',
            'spd.creator.employee',
            'spds.employee.division',
            'spds.project',
            'project',
            'creator.employee.division',
            'passengers.spd',
            'passengers.project',
        ])->latest('id');

        // Enforce strict scoping: HR/GA Site ONLY manages their own Project Travel requests (never SPD Travel)
        $user = $request->user();
        $isHoAdmin = $user->hasRole(['Super Admin', 'Admin', 'HRD', 'Management']) || $user->can('travel.manage');

        if (!$isHoAdmin) {
            if ($user->hasRole('HR/GA Site') || $user->can('travel.site-request')) {
                $query->where('source_type', 'project')->where('created_by', $user->id);
            } else {
                $employeeId = $user->employee?->id;
                $query->where(function ($q) use ($user, $employeeId) {
                    $q->where('created_by', $user->id);
                    if ($employeeId) {
                        $q->orWhereHas('spd', fn ($sq) => $sq->where('employee_id', $employeeId))
                            ->orWhereHas('spds', fn ($sq) => $sq->where('spds.employee_id', $employeeId))
                            ->orWhereHas('passengers', fn ($pq) => $pq->where('employee_id', $employeeId));
                    }
                });
            }
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('source_type')) {
            $query->where('source_type', $request->input('source_type'));
        }

        if ($request->filled('project_id')) {
            $query->where('project_id', $request->input('project_id'));
        }

        if ($request->filled('search')) {
            $search = $request->input('search');
            $query->where(function ($q) use ($search) {
                $q->where('request_number', 'LIKE', "%{$search}%")
                    ->orWhere('origin', 'LIKE', "%{$search}%")
                    ->orWhere('destination', 'LIKE', "%{$search}%")
                    ->orWhereHas('passengers', function ($p) use ($search) {
                        $p->where('passenger_name', 'LIKE', "%{$search}%")
                            ->orWhere('id_card_number', 'LIKE', "%{$search}%")
                            ->orWhere('origin', 'LIKE', "%{$search}%")
                            ->orWhere('destination', 'LIKE', "%{$search}%");
                    });
            });
        }

        $perPage = (int) $request->input('per_page', 10);
        if (!in_array($perPage, [5, 10, 25, 50, 100], true)) {
            $perPage = 10;
        }

        $travelRequests = $query->paginate($perPage)->withQueryString();

        if ($travelRequests->currentPage() > $travelRequests->lastPage() && $travelRequests->total() > 0) {
            return redirect()->route('travel.requests.index', array_merge($request->query(), [
                'page' => $travelRequests->lastPage(),
            ]));
        }

        $projects = Project::orderBy('name')->get();

        $mergeableSpds = collect();
        if (Gate::allows('mergeSpds', TravelRequest::class)) {
            $mergeableSpds = Spd::with(['employee', 'project'])
                ->where('status', 'approved')
                ->whereDoesntHave('travelRequests', function ($q) {
                    $q->where('status', '!=', 'cancelled')
                        ->where(function ($inner) {
                            $inner->where('is_auto_synced', false)
                                ->orWhere('status', '!=', 'pending')
                                ->orWhereHas('inquiries')
                                ->orWhereHas('bookings');
                        });
                })
                ->whereDoesntHave('travelRequest', function ($q) {
                    $q->where('status', '!=', 'cancelled')
                        ->where(function ($inner) {
                            $inner->where('is_auto_synced', false)
                                ->orWhere('status', '!=', 'pending')
                                ->orWhereHas('inquiries')
                                ->orWhereHas('bookings');
                        });
                })
                ->latest('id')
                ->get();
        }

        $availableSpdCount = $mergeableSpds->count();

        return view('travel.requests.index', compact('travelRequests', 'projects', 'mergeableSpds', 'availableSpdCount', 'perPage'));
    }

    /**
     * Show form for creating a Project Travel Request.
     */
    public function create(): View
    {
        Gate::authorize('create', TravelRequest::class);

        $projects = Project::orderBy('name')->get();

        return view('travel.requests.create', compact('projects'));
    }

    /**
     * Store a new Project Travel Request.
     */
    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', TravelRequest::class);

        // Normalisasi alias field hotel jika ada
        if (!$request->filled('hotel_city') && $request->filled('hotel_location')) {
            $request->merge(['hotel_city' => $request->input('hotel_location')]);
        }
        if (!$request->filled('hotel_rooms') && $request->filled('room_count')) {
            $request->merge(['hotel_rooms' => $request->input('room_count')]);
        }

        $rawPassengers = $request->input('passengers', []);
        $isUnifiedMode = !empty($rawPassengers) && is_array($rawPassengers) && collect($rawPassengers)->contains(fn ($p) => is_array($p) && !empty($p['service_type']));

        if ($isUnifiedMode) {
            $rules = [
                'project_id' => 'required|exists:projects,id',
                'travel_category' => 'required|in:domestic,international',
                'request_date' => 'required|date',
                'preferred_airline' => 'nullable|string|max:100',
                'preferred_hotel' => 'nullable|string|max:100',
                'need_flight' => 'nullable|boolean',
                'need_hotel' => 'nullable|boolean',
                'need_local_transport' => 'nullable|boolean',
                'notes' => 'nullable|string',
                'passengers' => 'required|array|min:1',
                'passengers.*.employee_id' => 'nullable|integer|exists:employees,id',
                'passengers.*.passenger_name' => 'required|string|max:200',
                'passengers.*.id_card_type' => 'required|in:ktp,passport',
                'passengers.*.id_card_number' => 'nullable|string|max:50',
                'passengers.*.gender' => 'nullable|in:male,female',
                'passengers.*.place_of_birth' => 'nullable|string|max:255',
                'passengers.*.date_of_birth' => 'nullable|date',
                'passengers.*.phone_number' => 'nullable|string|max:50',
                'passengers.*.specific_needs' => 'nullable|string|max:255',
                'passengers.*.travel_purpose' => ['required', \Illuminate\Validation\Rule::enum(PassengerTravelPurpose::class)],
                'passengers.*.service_type' => 'required|in:flight,hotel,train,bus,car_rental,ferry,other',
                'passengers.*.ticket_booking_plan' => 'nullable|in:pp,one_way',
                'passengers.*.origin' => 'nullable|string|max:150',
                'passengers.*.destination' => 'nullable|string|max:150',
                'passengers.*.departure_date' => 'nullable|date',
                'passengers.*.departure_time_window' => 'nullable|string|max:100',
                'passengers.*.return_date' => 'nullable|date',
                'passengers.*.return_time_window' => 'nullable|string|max:100',
                'passengers.*.hotel_city' => 'nullable|string|max:150',
                'passengers.*.hotel_check_in' => 'nullable|date',
                'passengers.*.hotel_check_out' => 'nullable|date',
                'passengers.*.hotel_rooms' => 'nullable|integer',
                'passengers.*.ground_origin' => 'nullable|string|max:150',
                'passengers.*.ground_destination' => 'nullable|string|max:150',
                'passengers.*.ground_plan' => 'nullable|in:pp,one_way',
                'passengers.*.ground_departure_date' => 'nullable|date',
                'passengers.*.ground_departure_time' => 'nullable|string|max:100',
                'passengers.*.ground_return_date' => 'nullable|date',
                'passengers.*.ground_return_time' => 'nullable|string|max:100',
                'passengers.*.other_location' => 'nullable|string|max:150',
                'passengers.*.other_start_date' => 'nullable|date',
                'passengers.*.other_end_date' => 'nullable|date',
            ];

            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);

            $validator->after(function ($v) use ($request) {
                $passengers = $request->input('passengers', []);
                foreach ($passengers as $idx => $p) {
                    if (!is_array($p)) {
                        continue;
                    }
                    $itemNum = $idx + 1;
                    $type = $p['service_type'] ?? 'flight';

                    if (in_array($type, ['flight', 'train', 'bus', 'ferry'], true)) {
                        $origin = $p['origin'] ?? ($p['ground_origin'] ?? null);
                        $destination = $p['destination'] ?? ($p['ground_destination'] ?? null);
                        $depDate = $p['departure_date'] ?? ($p['ground_departure_date'] ?? null);
                        $plan = $p['ticket_booking_plan'] ?? ($p['ground_plan'] ?? 'pp');
                        $retDate = $p['return_date'] ?? ($p['ground_return_date'] ?? null);

                        if (empty($origin)) {
                            $v->errors()->add("passengers.{$idx}.origin", "Kota Asal wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (empty($destination)) {
                            $v->errors()->add("passengers.{$idx}.destination", "Kota Tujuan wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (empty($depDate)) {
                            $v->errors()->add("passengers.{$idx}.departure_date", "Tanggal Berangkat wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if ($plan === 'pp') {
                            if (empty($retDate)) {
                                $v->errors()->add("passengers.{$idx}.return_date", "Tanggal Kembali wajib diisi untuk peserta #{$itemNum} dengan rencana tiket PP.");
                            } elseif (!empty($depDate) && $retDate < $depDate) {
                                $v->errors()->add("passengers.{$idx}.return_date", "Tanggal Kembali peserta #{$itemNum} harus sama atau setelah tanggal berangkat.");
                            }
                        }
                    } elseif ($type === 'hotel') {
                        $hotelCity = $p['hotel_city'] ?? ($p['destination'] ?? null);
                        $checkIn = $p['hotel_check_in'] ?? ($p['departure_date'] ?? null);
                        $checkOut = $p['hotel_check_out'] ?? ($p['return_date'] ?? null);
                        $rooms = $p['hotel_rooms'] ?? ($p['room_count'] ?? null);

                        if (empty($hotelCity)) {
                            $v->errors()->add("passengers.{$idx}.hotel_city", "Kota / Lokasi Hotel wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (empty($checkIn)) {
                            $v->errors()->add("passengers.{$idx}.hotel_check_in", "Tanggal Check-in Hotel wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (empty($checkOut)) {
                            $v->errors()->add("passengers.{$idx}.hotel_check_out", "Tanggal Check-out Hotel wajib diisi untuk peserta #{$itemNum}.");
                        } elseif (!empty($checkIn) && $checkOut < $checkIn) {
                            $v->errors()->add("passengers.{$idx}.hotel_check_out", "Tanggal Check-out Hotel peserta #{$itemNum} harus sama atau setelah tanggal check-in.");
                        }
                        if ($rooms === null || $rooms === '' || (int)$rooms < 1) {
                            $v->errors()->add("passengers.{$idx}.hotel_rooms", "Jumlah Kamar untuk peserta #{$itemNum} wajib minimal 1.");
                        }
                    } elseif (in_array($type, ['car_rental', 'other'], true)) {
                        $depDate = $p['other_start_date'] ?? ($p['departure_date'] ?? null);
                        $retDate = $p['other_end_date'] ?? ($p['return_date'] ?? null);
                        $location = $p['other_location'] ?? ($p['destination'] ?? null);

                        if (empty($location)) {
                            $v->errors()->add("passengers.{$idx}.destination", "Lokasi / Keterangan Layanan wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (empty($depDate)) {
                            $v->errors()->add("passengers.{$idx}.departure_date", "Tanggal Mulai Layanan wajib diisi untuk peserta #{$itemNum}.");
                        }
                        if (!empty($retDate) && !empty($depDate) && $retDate < $depDate) {
                            $v->errors()->add("passengers.{$idx}.return_date", "Tanggal Selesai peserta #{$itemNum} harus sama atau setelah tanggal mulai.");
                        }
                    }
                }
            });

            $validated = $validator->validate();

            // Bersihkan data kembali jika memilih One Way agar tidak tersimpan data perjalanan yang tidak relevan
            foreach ($validated['passengers'] as $idx => $p) {
                $plan = $p['ticket_booking_plan'] ?? ($p['ground_plan'] ?? 'pp');
                if ($plan === 'one_way') {
                    $validated['passengers'][$idx]['return_date'] = null;
                    $validated['passengers'][$idx]['return_time_window'] = null;
                    $validated['passengers'][$idx]['ground_return_date'] = null;
                    $validated['passengers'][$idx]['ground_return_time'] = null;
                }
            }

            $validated['need_flight'] = collect($validated['passengers'])->contains(fn ($p) => ($p['service_type'] ?? 'flight') === 'flight');
            $validated['need_hotel'] = collect($validated['passengers'])->contains(fn ($p) => ($p['service_type'] ?? '') === 'hotel');
            $validated['need_local_transport'] = collect($validated['passengers'])->contains(fn ($p) => in_array($p['service_type'] ?? '', ['train', 'bus', 'car_rental', 'ferry', 'other'], true));
        } else {
            // Legacy cards mode (supports existing tests & APIs)
            $hasFlightParam = $request->has('need_flight');
            $needHotel = $request->boolean('need_hotel');
            $needFlight = $hasFlightParam ? $request->boolean('need_flight') : !$needHotel;
            $hasHotelFields = $request->hasAny([
                'hotel_city',
                'hotel_location',
                'hotel_check_in',
                'hotel_check_out',
                'hotel_rooms',
                'room_count',
                'hotel_guests',
                'hotel_form_enabled',
            ]);
            $validateHotelSection = ($needHotel && (!$needFlight || $hasHotelFields)) || $hasHotelFields;

            $rules = [
                'project_id' => 'required|exists:projects,id',
                'travel_category' => 'required|in:domestic,international',
                'request_date' => 'required|date',
                'preferred_airline' => 'nullable|string|max:100',
                'preferred_hotel' => 'nullable|string|max:100',
                'need_flight' => 'nullable|boolean',
                'need_hotel' => 'nullable|boolean',
                'need_local_transport' => 'nullable|boolean',
                'notes' => 'nullable|string',
                'origin' => 'nullable|string|max:150',
                'destination' => 'nullable|string|max:150',
                'departure_date' => 'nullable|date',
                'departure_time_window' => 'nullable|string|max:100',
                'return_date' => 'nullable|date',
                'return_time_window' => 'nullable|string|max:100',
                'ticket_booking_plan' => 'nullable|in:pp,one_way',
            ];

            if ($needFlight) {
                $rules['passengers'] = 'required|array|min:1';
                $rules['passengers.*.employee_id'] = 'nullable|integer|exists:employees,id';
                $rules['passengers.*.passenger_name'] = 'required|string|max:200';
                $rules['passengers.*.id_card_type'] = 'required|in:ktp,passport';
                $rules['passengers.*.id_card_number'] = 'nullable|string|max:50';
                $rules['passengers.*.gender'] = 'nullable|in:male,female';
                $rules['passengers.*.place_of_birth'] = 'nullable|string|max:255';
                $rules['passengers.*.date_of_birth'] = 'nullable|date';
                $rules['passengers.*.phone_number'] = 'nullable|string|max:50';
                $rules['passengers.*.specific_needs'] = 'nullable|string|max:255';
                $rules['passengers.*.travel_purpose'] = ['nullable', \Illuminate\Validation\Rule::enum(PassengerTravelPurpose::class)];
                $rules['passengers.*.origin'] = 'required_without:origin|nullable|string|max:150';
                $rules['passengers.*.destination'] = 'required_without:destination|nullable|string|max:150';
                $rules['passengers.*.ticket_booking_plan'] = 'nullable|in:pp,one_way';
                $rules['passengers.*.departure_date'] = 'required_without:departure_date|nullable|date';
                $rules['passengers.*.departure_time_window'] = 'nullable|string|max:100';
                $rules['passengers.*.return_date'] = 'nullable|date';
                $rules['passengers.*.return_time_window'] = 'nullable|string|max:100';
            } else {
                $rules['passengers'] = 'nullable|array';
            }

            if ($validateHotelSection) {
                $rules['hotel_city'] = 'required|string|max:150';
                $rules['hotel_check_in'] = 'required|date';
                $rules['hotel_check_out'] = 'required|date|after:hotel_check_in';
                $rules['hotel_rooms'] = 'required|integer|min:1';
                $rules['hotel_guests'] = 'required|array|min:1';
                $rules['hotel_guests.*.employee_id'] = 'nullable|integer|exists:employees,id';
                $rules['hotel_guests.*.passenger_name'] = 'required_without:hotel_guests.*.employee_id|nullable|string|max:200';
                $rules['hotel_guests.*.id_card_type'] = 'nullable|in:ktp,passport';
                $rules['hotel_guests.*.id_card_number'] = 'nullable|string|max:50';
                $rules['hotel_guests.*.gender'] = 'nullable|in:male,female';
                $rules['hotel_guests.*.place_of_birth'] = 'nullable|string|max:255';
                $rules['hotel_guests.*.date_of_birth'] = 'nullable|date';
                $rules['hotel_guests.*.phone_number'] = 'nullable|string|max:50';
                $rules['hotel_guests.*.specific_needs'] = 'nullable|string|max:255';
                $rules['hotel_guests.*.travel_purpose'] = ['nullable', \Illuminate\Validation\Rule::enum(PassengerTravelPurpose::class)];
            }

            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, [
                'hotel_city.required' => 'Kota atau lokasi hotel wajib diisi.',
                'hotel_check_in.required' => 'Tanggal check-in hotel wajib diisi.',
                'hotel_check_out.required' => 'Tanggal check-out hotel wajib diisi.',
                'hotel_check_out.after' => 'Tanggal check-out hotel harus setelah tanggal check-in.',
                'hotel_rooms.required' => 'Jumlah kamar hotel wajib diisi.',
                'hotel_rooms.min' => 'Jumlah kamar hotel wajib berupa bilangan positif minimal 1.',
                'hotel_guests.required' => 'Minimal satu tamu hotel wajib ditambahkan.',
                'hotel_guests.min' => 'Minimal satu tamu hotel wajib ditambahkan.',
            ]);

            $validator->after(function ($v) use ($request, $needFlight, $needHotel) {
                if (!$needFlight && !$needHotel) {
                    $v->errors()->add('need_flight', 'Pilih minimal satu kebutuhan layanan perjalanan (Tiket Pesawat atau Hotel).');
                }

                if ($needFlight) {
                    $passengers = $request->input('passengers', []);
                    foreach ($passengers as $idx => $passenger) {
                        $plan = $passenger['ticket_booking_plan'] ?? ($request->input('ticket_booking_plan') ?? 'pp');
                        $retDate = $passenger['return_date'] ?? $request->input('return_date');
                        $depDate = $passenger['departure_date'] ?? $request->input('departure_date');

                        if ($plan === 'pp' && empty($retDate)) {
                            $v->errors()->add("passengers.{$idx}.return_date", "Tanggal kembali wajib diisi untuk penumpang dengan rencana tiket PP.");
                        }

                        if ($plan === 'pp' && !empty($retDate) && !empty($depDate) && $retDate < $depDate) {
                            $v->errors()->add("passengers.{$idx}.return_date", "Tanggal kembali harus sama atau setelah tanggal berangkat.");
                        }
                    }
                }
            });

            $validated = $validator->validate();
            $validated['need_flight'] = $needFlight;
            $validated['need_hotel'] = $needHotel;
        }

        $travelRequest = $this->service->createProjectTravelRequest($validated, $request->user()->id);

        if ($travelRequest->source_type === 'project') {
            $this->notificationService->notifyProjectRequestSubmitted($travelRequest, (int) $request->user()->id);
        }

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('success', "Permintaan perjalanan {$travelRequest->request_number} berhasil dibuat.");
    }

    /**
     * Display a specific Travel Request.
     */
    public function show(TravelRequest $travelRequest): View
    {
        Gate::authorize('view', $travelRequest);

        if ($travelRequest->source_type === 'spd') {
            app(TravelRequestService::class)->syncPassengersForRequest($travelRequest);
        }

        $travelRequest->load([
            'spd.employee.division',
            'spd.creator.employee',
            'spds.employee.division',
            'spds.project',
            'project',
            'creator.employee.division',
            'passengers.employee',
            'passengers.spd',
            'passengers.project',
            'inquiries.vendor',
            'inquiries.quotations.services',
            'inquiries.emailMessages.attachments',
            'bookings.services',
            'bookings.tickets',
            'bookings.emailMessages.attachments',
        ]);

        $activeVendorId = \App\Models\Travel\TravelVendorControl::find(1)?->active_vendor_id;
        $activeVendor = $activeVendorId ? \App\Models\Travel\Vendor::find($activeVendorId) : \App\Models\Travel\Vendor::where('is_active', true)->first();

        return view('travel.requests.show', compact('travelRequest', 'activeVendor'));
    }

    /**
     * Merge multiple Approved SPDs into a single Travel Request (HR/GA HO only).
     */
    public function mergeSpds(Request $request): RedirectResponse
    {
        Gate::authorize('mergeSpds', TravelRequest::class);

        $validated = $request->validate([
            'spd_ids' => ['required', 'array', 'min:1'],
            'spd_ids.*' => ['required', 'integer', 'distinct', 'exists:spds,id'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ]);

        $travelRequest = $this->service->mergeApprovedSpds(
            $validated['spd_ids'],
            $request->user()->id,
            $validated['notes'] ?? null
        );

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('success', "Berhasil menggabungkan " . count($validated['spd_ids']) . " SPD Approved ke dalam Travel Request {$travelRequest->request_number}.");
    }

    /**
     * Approve a Travel Request by HR/GA HO.
     */
    public function approve(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        Gate::authorize('approve', $travelRequest);

        $user = $request->user();
        $hrName = $user->employee?->full_name ?: $user->username;

        $transitioned = DB::transaction(function () use ($travelRequest, $hrName): bool {
            $lockedTr = TravelRequest::where('id', $travelRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $canReview = $lockedTr->status === 'pending' ||
                ($lockedTr->status === 'in_inquiry' && !$lockedTr->inquiries()->exists());

            if (!$canReview) {
                return false;
            }

            $oldStatus = $lockedTr->status;
            $lockedTr->update([
                'status' => 'approved',
                'notes' => ($lockedTr->notes ? $lockedTr->notes . "\n" : '') .
                    "[Disetujui oleh HR/GA HO: {$hrName} pada " . now()->format('d/m/Y H:i') . "]",
            ]);

            app(\App\Services\SystemActivityLogger::class)->log([
                'module' => 'Travel',
                'feature' => 'Travel Request',
                'action' => \App\Services\SystemActivityLogger::ACTION_APPROVE,
                'description' => "Travel Request {$lockedTr->request_number} disetujui oleh HR/GA HO.",
                'subject' => $lockedTr,
                'status' => \App\Services\SystemActivityLogger::STATUS_SUCCESS,
                'old_values' => ['status' => $oldStatus],
                'new_values' => ['status' => 'approved'],
                'properties' => ['request_number' => $lockedTr->request_number],
            ]);

            return true;
        });

        if (!$transitioned) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Hanya permintaan dengan status pending yang dapat disetujui.');
        }

        $travelRequest->refresh();
        $this->notificationService->notifyRequestApproved($travelRequest, (int) $user->id);

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('success', "Permintaan perjalanan {$travelRequest->request_number} berhasil disetujui oleh HR/GA HO. Sekarang dapat diproses untuk inquiry ke vendor.");
    }

    /**
     * Return a Travel Request for revision by HR/GA HO.
     */
    public function requestRevision(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        Gate::authorize('requestRevision', $travelRequest);

        $validated = $request->validate([
            'revision_notes' => 'required|string|min:5|max:1000',
        ]);

        $user = $request->user();
        $hrName = $user->employee?->full_name ?: $user->username;

        $revisionOrdinal = DB::transaction(function () use ($travelRequest, $hrName, $validated): int {
            $lockedTr = TravelRequest::where('id', $travelRequest->id)
                ->lockForUpdate()
                ->firstOrFail();

            $ordinal = $this->notificationService->nextRevisionOrdinalForLockedRequest($lockedTr);

            $lockedTr->update([
                'notes' => ($lockedTr->notes ? $lockedTr->notes . "\n" : '') .
                    "[Catatan Revisi dari HR/GA HO ({$hrName}) pada " . now()->format('d/m/Y H:i') . "]: " . $validated['revision_notes'],
            ]);

            app(\App\Services\SystemActivityLogger::class)->log([
                'module' => 'Travel',
                'feature' => 'Travel Request',
                'action' => \App\Services\SystemActivityLogger::ACTION_RETURN,
                'description' => "Catatan revisi dikirim untuk Travel Request {$lockedTr->request_number}.",
                'subject' => $lockedTr,
                'status' => \App\Services\SystemActivityLogger::STATUS_SUCCESS,
                'new_values' => ['revision_notes' => $validated['revision_notes']],
                'properties' => [
                    'request_number' => $lockedTr->request_number,
                    'revision_ordinal' => $ordinal,
                ],
            ]);

            return $ordinal;
        });

        $travelRequest->refresh();
        $this->notificationService->notifyRevisionRequested(
            $travelRequest,
            $validated['revision_notes'],
            (int) $user->id,
            $revisionOrdinal
        );

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('info', "Catatan revisi untuk permintaan {$travelRequest->request_number} berhasil dikirim ke pemohon.");
    }

    /**
     * Cancel a Travel Request with cascade synchronization to child bookings and concurrency locking.
     */
    public function cancel(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        Gate::authorize('cancel', $travelRequest);

        $validated = $request->validate([
            'cancellation_reason' => 'nullable|string|max:1000',
        ]);

        $reason = $validated['cancellation_reason'] ?? 'Dibatalkan oleh ' . $request->user()->username;

        try {
            DB::transaction(function () use ($travelRequest, $reason, $request) {
                // 1. Kunci Travel Request terlebih dahulu
                $tr = TravelRequest::where('id', $travelRequest->id)
                    ->lockForUpdate()
                    ->firstOrFail();

                if (in_array($tr->status, ['completed', 'cancelled'], true)) {
                    throw new \DomainException("Permintaan perjalanan sudah berstatus {$tr->status} dan tidak dapat dibatalkan.");
                }

                // 2. Muat seluruh child bookings yang belum cancelled
                $activeBookings = $tr->bookings()
                    ->where('status', '!=', 'cancelled')
                    ->orderBy('id', 'asc')
                    ->get();

                // 3. Kunci seluruh vendor terkait dalam urutan ID ascending untuk mencegah deadlock
                $vendorIds = $activeBookings->pluck('vendor_id')->filter()->unique()->sort()->values();
                if ($vendorIds->isNotEmpty()) {
                    Vendor::whereIn('id', $vendorIds)->orderBy('id', 'asc')->lockForUpdate()->get();
                }

                // 4. Kunci child bookings secara berurutan dan periksa apakah ada yang memiliki verified ticket / travel order
                $lockedBookings = [];
                foreach ($activeBookings as $bkg) {
                    $lockedBkg = TravelBooking::where('id', $bkg->id)->lockForUpdate()->firstOrFail();
                    if ($lockedBkg->hasVerifiedTicketsOrOrders()) {
                        throw new \DomainException("Travel Request tidak dapat dibatalkan karena Booking #{$lockedBkg->booking_number} telah memiliki tiket terverifikasi atau Travel Order.");
                    }
                    $lockedBookings[] = $lockedBkg;
                }

                // 5. Batalkan seluruh child bookings dan child services (All-or-Nothing)
                foreach ($lockedBookings as $lockedBkg) {
                    $lockedBkg->update([
                        'status' => 'cancelled',
                        'notes' => ($lockedBkg->notes ? $lockedBkg->notes . "\n" : '') . "[Dibatalkan melalui pembatalan Travel Request oleh " . $request->user()->username . " pada " . now()->format('d/m/Y H:i') . "]: " . $reason,
                    ]);
                    $lockedBkg->services()->where('status', '!=', 'cancelled')->update(['status' => 'cancelled']);
                }

                // 6. Batalkan parent Travel Request
                $tr->update([
                    'status' => 'cancelled',
                    'notes' => ($tr->notes ? $tr->notes . "\n" : '') . "[Cancelled by " . $request->user()->username . " at " . now()->toDateTimeString() . "]: " . $reason,
                ]);

                // 7. Update status SPD jika ada
                if ($tr->spd && $tr->spd->status !== 'cancelled') {
                    $tr->spd->update(['status' => 'cancelled']);
                }
            });
        } catch (\DomainException $e) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', $e->getMessage());
        } catch (\Exception $e) {
            return redirect()->route('travel.requests.show', $travelRequest)
                ->with('error', 'Terjadi kesalahan saat membatalkan permintaan perjalanan: ' . $e->getMessage());
        }

        $travelRequest->refresh();
        if ($travelRequest->status === 'cancelled') {
            $this->notificationService->notifyRequestCancelled(
                $travelRequest,
                (string) $reason,
                (int) $request->user()->id
            );
        }

        return redirect()->route('travel.requests.show', $travelRequest)
            ->with('success', "Permintaan perjalanan {$travelRequest->request_number} telah dibatalkan.");
    }

    /**
     * Delete a Travel Request.
     */
    public function destroy(Request $request, TravelRequest $travelRequest): RedirectResponse
    {
        Gate::authorize('delete', $travelRequest);

        $result = app(TravelRequestService::class)->deleteTravelRequest($travelRequest, $request->user());

        if (!$result['success']) {
            return redirect()->route('travel.requests.index')
                ->with('error', $result['message']);
        }

        return redirect()->route('travel.requests.index')
            ->with('success', $result['message']);
    }
}
