<?php

namespace App\Http\Controllers;

use App\Models\Encounter;
use App\Models\LabOrder;
use App\Models\LabTest;
use App\Models\PatientCharge;
use App\Services\LabWorkflowService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use InvalidArgumentException;
use RuntimeException;

class LabController extends Controller
{
    public function __construct(private readonly LabWorkflowService $labService)
    {
    }

    /**
     * Display the upgraded Laboratory Diagnostics Workbench.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        $tab = (string) $request->input('tab', 'queue');
        $priorityFilter = (string) $request->input('priority', 'all');
        $search = trim((string) $request->input('search', ''));

        $baseQuery = LabOrder::with([
            'encounter.patient',
            'admission.patient',
            'directPatient',
            'labTest',
            'doctor',
            'technician',
            'validator',
            'charge',
            'events.user',
        ]);

        if ($priorityFilter !== 'all' && in_array($priorityFilter, ['routine', 'urgent', 'stat'], true)) {
            $baseQuery->where('priority', $priorityFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $baseQuery->where(function ($q) use ($like) {
                $q->where('order_number', 'like', $like)
                    ->orWhereHas('labTest', fn ($tq) => $tq->where('name', 'like', $like)->orWhere('code', 'like', $like))
                    ->orWhereHas('directPatient', fn ($pq) => $pq->where('name', 'like', $like)->orWhere('patient_number', 'like', $like))
                    ->orWhereHas('encounter.patient', fn ($pq) => $pq->where('name', 'like', $like)->orWhere('patient_number', 'like', $like));
            });
        }

        $activeStatuses = ['requested', 'ordered', 'pending', 'confirmed', 'sample_collected', 'sample_received', 'processing'];
        $pendingOrders = (clone $baseQuery)
            ->whereIn('status', $activeStatuses)
            ->orderByRaw("CASE priority WHEN 'stat' THEN 1 WHEN 'urgent' THEN 2 ELSE 3 END")
            ->latest('id')
            ->get();

        $validationOrders = (clone $baseQuery)
            ->where('status', 'result_entered')
            ->latest('updated_at')
            ->get();

        $completedOrders = (clone $baseQuery)
            ->whereIn('status', ['validated', 'released', 'completed'])
            ->latest('updated_at')
            ->take(40)
            ->get();

        $exceptionOrders = (clone $baseQuery)
            ->whereIn('status', ['rejected', 'cancelled'])
            ->latest('updated_at')
            ->take(30)
            ->get();

        $labTests = LabTest::orderBy('category')->orderBy('name')->get();

        $metrics = [
            'awaiting_collection' => LabOrder::whereIn('status', ['requested', 'ordered', 'pending', 'confirmed'])->count(),
            'awaiting_processing' => LabOrder::whereIn('status', ['sample_collected', 'sample_received'])->count(),
            'processing' => LabOrder::where('status', 'processing')->count(),
            'awaiting_validation' => LabOrder::where('status', 'result_entered')->count(),
            'completed' => LabOrder::whereIn('status', ['validated', 'released', 'completed'])->count(),
            'rejected' => LabOrder::where('status', 'rejected')->count(),
            'unbilled_orders' => LabOrder::where('status', '!=', 'cancelled')
                ->whereNotIn('billing_status', ['waived', 'reversed'])
                ->whereNull('patient_charge_id')
                ->count(),
            'outstanding_lab_charges' => (float) PatientCharge::whereNotNull('lab_order_id')
                ->whereNotIn('status', ['paid', 'reversed', 'waived'])
                ->sum('total_price'),
            'critical_results' => LabOrder::where('flag', 'critical')
                ->where('status', '!=', 'cancelled')
                ->count(),
        ];

        $canValidate = $user->hasAnyRole(LabWorkflowService::VALIDATOR_ROLES);
        $canManageCatalogue = $user->hasAnyRole(LabWorkflowService::VALIDATOR_ROLES);

        return view('lab.queue', compact(
            'pendingOrders',
            'validationOrders',
            'completedOrders',
            'exceptionOrders',
            'labTests',
            'metrics',
            'tab',
            'priorityFilter',
            'search',
            'canValidate',
            'canManageCatalogue'
        ));
    }

    /**
     * Store new lab test orders atomically and idempotently post patient charges.
     */
    public function store(Request $request, $encounterId)
    {
        $validated = $request->validate([
            'lab_test_ids' => 'required|array|min:1',
            'lab_test_ids.*' => 'integer|exists:lab_tests,id',
            'priority' => 'nullable|in:routine,urgent,stat',
            'clinical_indication' => 'nullable|string|max:1000',
            'billing_type' => 'nullable|in:standard,credit,emergency_unpaid,waived',
            'waiver_reason' => 'nullable|string|max:500',
            'idempotency_key' => 'nullable|string|max:80',
        ]);

        $encounter = Encounter::with('patient')->findOrFail($encounterId);

        try {
            $orders = $this->labService->createOrdersForEncounter(
                encounter: $encounter,
                labTestIds: $validated['lab_test_ids'],
                actor: Auth::user(),
                priority: $validated['priority'] ?? 'routine',
                clinicalIndication: $validated['clinical_indication'] ?? null,
                idempotencyPrefix: $validated['idempotency_key'] ?? null,
                billingType: $validated['billing_type'] ?? 'standard',
                waiverReason: $validated['waiver_reason'] ?? null
            );
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $count = count($orders);

        return back()->with('message', "{$count} laboratory test order(s) submitted and synced to billing atomically.");
    }

    /**
     * Alias for route matching lab.order -> storeOrder
     */
    public function storeOrder(Request $request, $encounterId)
    {
        return $this->store($request, $encounterId);
    }

    /**
     * Transition a lab order through validated workflow stages.
     */
    public function update(Request $request, $orderId)
    {
        $order = LabOrder::with('encounter')->findOrFail($orderId);

        $validated = $request->validate([
            'status' => 'required|in:requested,ordered,pending,confirmed,sample_collected,sample_received,processing,result_entered,validated,released,completed,rejected,cancelled',
            'result_type' => 'nullable|in:numeric,text',
            'result_value' => 'nullable|string|max:120',
            'result' => 'nullable|string|max:2000',
            'result_unit' => 'nullable|string|max:40',
            'reference_range' => 'nullable|string|max:120',
            'flag' => 'nullable|in:normal,low,high,abnormal,critical',
            'remarks' => 'nullable|string|max:1000',
            'rejection_reason' => 'nullable|string|max:500',
            'cancellation_reason' => 'nullable|string|max:500',
        ]);

        try {
            $updated = $this->labService->transition($order, $validated['status'], Auth::user(), $validated);
        } catch (RuntimeException|InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('message', "Order {$updated->order_number} updated to \"{$updated->statusLabel()}\".");
    }

    /**
     * Backfill billing charge for any legacy unbilled lab order safely (idempotent).
     */
    public function syncBilling($orderId)
    {
        $order = LabOrder::findOrFail($orderId);

        try {
            $charge = $this->labService->ensureChargeForOrder($order, Auth::user(), 'standard');
        } catch (RuntimeException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('message', "Billing verified for {$order->order_number} (Charge: {$charge?->charge_number}).");
    }

    /**
     * Store a new laboratory test or panel in the hospital's catalogue.
     */
    public function storeTest(Request $request)
    {
        $user = Auth::user();
        abort_unless($user->hasAnyRole(LabWorkflowService::VALIDATOR_ROLES), 403, 'Only Laboratory Managers or Hospital Managers can edit the test catalogue.');

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'code' => [
                'required',
                'string',
                'max:50',
                Rule::unique('lab_tests', 'code'),
            ],
            'category' => 'required|string|max:100',
            'department' => 'nullable|string|max:100',
            'description' => 'nullable|string|max:1000',
            'price' => 'required|numeric|min:0',
            'sample_type' => 'nullable|string|max:100',
            'sample_requirements' => 'nullable|string|max:255',
            'reference_range' => 'nullable|string|max:120',
            'unit' => 'nullable|string|max:40',
            'turnaround_minutes' => 'nullable|integer|min:5|max:10080',
            'is_panel' => 'nullable|boolean',
            'panel_items_text' => 'nullable|string|max:1000',
        ]);

        $panelItems = null;
        if ($request->boolean('is_panel') && ! empty($validated['panel_items_text'])) {
            $panelItems = array_values(array_filter(array_map('trim', explode(',', $validated['panel_items_text']))));
        }

        $test = LabTest::create([
            'hospital_id' => $user->hospital_id,
            'name' => trim($validated['name']),
            'code' => strtoupper(trim($validated['code'])),
            'category' => trim($validated['category']),
            'department' => trim($validated['department'] ?? 'Pathology'),
            'description' => $validated['description'] ?? null,
            'price' => $validated['price'],
            'sample_type' => $validated['sample_type'] ?? null,
            'sample_requirements' => $validated['sample_requirements'] ?? null,
            'reference_range' => $validated['reference_range'] ?? null,
            'unit' => $validated['unit'] ?? null,
            'turnaround_minutes' => $validated['turnaround_minutes'] ?? 60,
            'is_panel' => $request->boolean('is_panel'),
            'panel_items' => $panelItems,
            'is_active' => true,
        ]);

        return back()->with('message', "Lab test \"{$test->name}\" ({$test->code}) added to catalogue.");
    }

    /**
     * Toggle active/inactive state of a lab test without altering historical orders.
     */
    public function toggleTest($testId)
    {
        abort_unless(Auth::user()->hasAnyRole(LabWorkflowService::VALIDATOR_ROLES), 403);
        $test = LabTest::findOrFail($testId);
        $test->update(['is_active' => ! $test->is_active]);

        return back()->with('message', "{$test->name} is now " . ($test->is_active ? 'active' : 'inactive') . '.');
    }

    /**
     * Update catalogue price or clinical metadata (never mutates historical charged prices).
     */
    public function updateTest(Request $request, $testId)
    {
        abort_unless(Auth::user()->hasAnyRole(LabWorkflowService::VALIDATOR_ROLES), 403);
        $test = LabTest::findOrFail($testId);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'price' => 'required|numeric|min:0',
            'sample_type' => 'nullable|string|max:100',
            'sample_requirements' => 'nullable|string|max:255',
            'reference_range' => 'nullable|string|max:120',
            'unit' => 'nullable|string|max:40',
            'turnaround_minutes' => 'nullable|integer|min:5|max:10080',
        ]);

        $test->update($validated);

        return back()->with('message', "Updated {$test->code}. Historical invoice prices remain unchanged.");
    }

    /**
     * Print official diagnostic laboratory investigation report.
     */
    public function printReport($encounterId)
    {
        $encounter = Encounter::with([
            'patient',
            'labOrders.labTest',
            'labOrders.doctor',
            'labOrders.technician',
            'labOrders.validator',
            'labOrders.charge',
        ])->findOrFail($encounterId);
        $labOrders = $encounter->labOrders;

        return view('lab.print', compact('encounter', 'labOrders'));
    }
}
