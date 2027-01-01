<?php

namespace App\Http\Controllers;

use App\Models\AdminAuditLog;
use App\Models\CashierSession;
use App\Models\Encounter;
use App\Models\FinancialAdjustment;
use App\Models\Inventory;
use App\Models\Invoice;
use App\Models\LabOrder;
use App\Models\Patient;
use App\Models\Payment;
use App\Models\Prescription;
use App\Models\ServiceCatalogue;
use App\Models\User;
use App\Models\Ward;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AdminOperationsController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Service Catalogue & Pricing Manager
    |--------------------------------------------------------------------------
    */
    public function services(Request $request)
    {
        $search = trim((string) $request->input('search', ''));
        $category = (string) $request->input('category', 'all');
        $status = (string) $request->input('status', 'all');

        $query = ServiceCatalogue::query();

        if ($search !== '') {
            $like = '%' . $search . '%';
            $query->where(function ($q) use ($like) {
                $q->where('name', 'like', $like)
                    ->orWhere('code', 'like', $like)
                    ->orWhere('department', 'like', $like);
            });
        }

        if ($category !== 'all') {
            $query->where('category', $category);
        }

        if ($status === 'active') {
            $query->where('is_active', true);
        } elseif ($status === 'inactive') {
            $query->where('is_active', false);
        }

        $services = $query->orderBy('category')->orderBy('name')->paginate(25)->withQueryString();
        $categories = ServiceCatalogue::select('category')->distinct()->orderBy('category')->pluck('category');

        $summary = [
            'total' => ServiceCatalogue::count(),
            'active' => ServiceCatalogue::where('is_active', true)->count(),
            'inactive' => ServiceCatalogue::where('is_active', false)->count(),
            'departments' => ServiceCatalogue::distinct('department')->count('department'),
        ];

        return view('admin.services', compact('services', 'categories', 'summary', 'search', 'category', 'status'));
    }

    public function storeService(Request $request)
    {
        $validated = $request->validate([
            'code' => 'required|string|max:50|unique:service_catalogues,code',
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'department' => 'required|string|max:100',
            'unit_price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
        ]);

        $service = ServiceCatalogue::create([
            'code' => strtoupper(trim($validated['code'])),
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'department' => trim($validated['department']),
            'unit_price' => $validated['unit_price'],
            'cost_price' => $validated['cost_price'] ?? 0,
            'is_active' => true,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);

        AdminAuditLog::record(
            action: 'catalogue.created',
            summary: "Added service {$service->code} — {$service->name} (KES " . number_format((float) $service->unit_price, 2) . ').',
            severity: 'info',
            targetType: 'ServiceCatalogue',
            targetId: (int) $service->id,
            targetLabel: $service->code
        );

        return back()->with('message', "Service {$service->code} added to the master catalogue.");
    }

    public function updateService(Request $request, ServiceCatalogue $service)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string|max:100',
            'department' => 'required|string|max:100',
            'unit_price' => 'required|numeric|min:0',
            'cost_price' => 'nullable|numeric|min:0',
            'is_active' => 'nullable|boolean',
        ]);

        $oldPrice = (float) $service->unit_price;
        $newPrice = (float) $validated['unit_price'];

        $service->update([
            'name' => trim($validated['name']),
            'category' => trim($validated['category']),
            'department' => trim($validated['department']),
            'unit_price' => $newPrice,
            'cost_price' => $validated['cost_price'] ?? 0,
            'is_active' => $request->has('is_active') ? $request->boolean('is_active') : $service->is_active,
            'updated_by' => Auth::id(),
        ]);

        $priceChanged = round($oldPrice, 2) !== round($newPrice, 2);

        AdminAuditLog::record(
            action: $priceChanged ? 'catalogue.price_changed' : 'catalogue.updated',
            summary: "Updated {$service->code} ({$service->name})"
                . ($priceChanged ? ': KES ' . number_format($oldPrice, 2) . ' → KES ' . number_format($newPrice, 2) : '') . '.',
            severity: $priceChanged ? 'warning' : 'info',
            targetType: 'ServiceCatalogue',
            targetId: (int) $service->id,
            targetLabel: $service->code
        );

        return back()->with('message', "Updated {$service->code} successfully.");
    }

    public function toggleService(ServiceCatalogue $service)
    {
        $service->update([
            'is_active' => ! $service->is_active,
            'updated_by' => Auth::id(),
        ]);

        $state = $service->is_active ? 'enabled' : 'disabled';

        AdminAuditLog::record(
            action: 'catalogue.toggled',
            summary: "Marked service {$service->code} ({$service->name}) as {$state}.",
            severity: 'info',
            targetType: 'ServiceCatalogue',
            targetId: (int) $service->id,
            targetLabel: $service->code
        );

        return back()->with('message', "{$service->code} is now {$state}.");
    }

    /*
    |--------------------------------------------------------------------------
    | Security, Active Sessions & Audit Log Center
    |--------------------------------------------------------------------------
    */
    public function security(Request $request)
    {
        $actionFilter = (string) $request->input('action', 'all');
        $severityFilter = (string) $request->input('severity', 'all');
        $search = trim((string) $request->input('search', ''));

        $auditQuery = AdminAuditLog::with('actor');

        if ($actionFilter !== 'all') {
            $auditQuery->where('action', $actionFilter);
        }

        if ($severityFilter !== 'all' && in_array($severityFilter, ['info', 'warning', 'critical'], true)) {
            $auditQuery->where('severity', $severityFilter);
        }

        if ($search !== '') {
            $like = '%' . $search . '%';
            $auditQuery->where(function ($q) use ($like) {
                $q->where('summary', 'like', $like)
                    ->orWhere('target_label', 'like', $like)
                    ->orWhere('ip_address', 'like', $like);
            });
        }

        $auditLogs = $auditQuery->latest('id')->paginate(25)->withQueryString();
        $distinctActions = AdminAuditLog::select('action')->distinct()->orderBy('action')->pluck('action');

        $activeSessions = collect();
        $hospitalId = (int) Auth::user()->hospital_id;
        if (Schema::hasTable('sessions')) {
            $currentSessionId = $request->session()->getId();
            $rows = DB::table('sessions')
                ->join('users', 'sessions.user_id', '=', 'users.id')
                ->whereNotNull('sessions.user_id')
                ->where('users.hospital_id', $hospitalId)
                ->select(
                    'sessions.id',
                    'sessions.user_id',
                    'sessions.ip_address',
                    'sessions.user_agent',
                    'sessions.last_activity',
                    'users.name',
                    'users.email',
                    'users.usertype',
                    'users.is_active'
                )
                ->orderByDesc('sessions.last_activity')
                ->get();

            $activeSessions = $rows->map(function ($row) use ($currentSessionId) {
                $row->is_current = hash_equals((string) $currentSessionId, (string) $row->id);
                $row->last_seen = \Carbon\Carbon::createFromTimestamp((int) $row->last_activity);

                return $row;
            });
        }

        $posture = [
            'active_admins' => User::where('hospital_id', $hospitalId)->whereIn('usertype', ['admin', 'hospital_manager'])->where('is_active', true)->count(),
            'inactive_staff' => User::where('hospital_id', $hospitalId)->whereNotIn('usertype', ['patient', 'system_admin'])->where('is_active', false)->count(),
            'open_cashier_shifts' => CashierSession::where('status', 'open')->count(),
            'pending_approvals' => FinancialAdjustment::where('approval_status', 'pending')->count(),
            'audit_events_24h' => AdminAuditLog::where('created_at', '>=', now()->subDay())->count(),
            'active_sessions' => $activeSessions->count(),
        ];

        return view('admin.security', compact(
            'auditLogs',
            'distinctActions',
            'activeSessions',
            'posture',
            'actionFilter',
            'severityFilter',
            'search'
        ));
    }

    public function revokeSession(Request $request, string $sessionId)
    {
        if (hash_equals($request->session()->getId(), $sessionId)) {
            return back()->with('error', 'Use Log Out to end your own active session.');
        }

        if (! Schema::hasTable('sessions')) {
            return back()->with('error', 'Database sessions are not enabled.');
        }

        $target = DB::table('sessions')
            ->join('users', 'sessions.user_id', '=', 'users.id')
            ->where('sessions.id', $sessionId)
            ->where('users.hospital_id', (int) Auth::user()->hospital_id)
            ->select('sessions.*')
            ->first();
        if (! $target) {
            return back()->with('error', 'Session not found in your facility or already expired.');
        }

        DB::table('sessions')->where('id', $sessionId)->delete();

        $userName = $target->user_id ? (User::whereKey($target->user_id)->value('name') ?? "User #{$target->user_id}") : 'Guest';

        AdminAuditLog::record(
            action: 'security.session_revoked',
            summary: "Revoked active session for {$userName} (IP: " . ($target->ip_address ?: 'unknown') . ').',
            severity: 'warning',
            targetType: 'User',
            targetId: $target->user_id ? (int) $target->user_id : null,
            targetLabel: $userName
        );

        return back()->with('message', "Session for {$userName} terminated immediately.");
    }

    public function revokeOtherSessions(Request $request)
    {
        if (! Schema::hasTable('sessions')) {
            return back()->with('error', 'Database sessions are not enabled.');
        }

        $currentId = $request->session()->getId();
        $hospitalUserIds = User::where('hospital_id', (int) Auth::user()->hospital_id)->pluck('id');
        $deleted = DB::table('sessions')
            ->whereIn('user_id', $hospitalUserIds)
            ->where('id', '!=', $currentId)
            ->delete();

        AdminAuditLog::record(
            action: 'security.global_session_reset',
            summary: "Revoked {$deleted} other active session(s) across your hospital workstations.",
            severity: 'critical',
            targetType: 'System',
            targetLabel: 'Hospital Sessions'
        );

        return back()->with('message', "Signed out {$deleted} other active session(s) across your hospital.");
    }

    /*
    |--------------------------------------------------------------------------
    | Executive Reports & Safe CSV Exports
    |--------------------------------------------------------------------------
    */
    public function reports()
    {
        $revenueByMethod = Payment::where('status', 'completed')
            ->select('payment_method', DB::raw('SUM(amount) as total'), DB::raw('COUNT(*) as tx_count'))
            ->groupBy('payment_method')
            ->orderByDesc('total')
            ->get();

        $encountersByType = Encounter::select('type', DB::raw('COUNT(*) as total'))
            ->groupBy('type')
            ->pluck('total', 'type');

        $encountersByStatus = Encounter::select('status', DB::raw('COUNT(*) as total'))
            ->groupBy('status')
            ->orderByDesc('total')
            ->get();

        $wards = Ward::withCount([
            'beds',
            'beds as occupied_beds_count' => fn ($q) => $q->where('status', 'occupied'),
            'beds as available_beds_count' => fn ($q) => $q->where('status', 'available'),
            'beds as cleaning_beds_count' => fn ($q) => $q->where('status', 'cleaning'),
        ])->get();

        $topMedications = Prescription::with('drug')
            ->select('inventory_id', DB::raw('SUM(quantity_prescribed) as total_qty'), DB::raw('COUNT(*) as rx_count'))
            ->groupBy('inventory_id')
            ->orderByDesc('total_qty')
            ->take(8)
            ->get();

        $metrics = [
            'total_patients' => Patient::count(),
            'total_encounters' => Encounter::count(),
            'completed_labs' => LabOrder::where('status', 'completed')->count(),
            'dispensed_rx' => Prescription::where('status', 'dispensed')->count(),
            'total_revenue' => (float) Payment::where('status', 'completed')->sum('amount'),
            'outstanding_invoices' => (float) Invoice::where('status', '!=', 'paid')
                ->selectRaw('COALESCE(SUM(total_amount - amount_paid), 0) as due')
                ->value('due'),
            'inventory_value' => (float) Inventory::selectRaw('COALESCE(SUM(stock_quantity * unit_price), 0) as val')->value('val'),
            'active_staff' => User::where('hospital_id', (int) Auth::user()->hospital_id)->whereNotIn('usertype', ['patient', 'system_admin'])->where('is_active', true)->count(),
        ];

        return view('admin.reports', compact(
            'revenueByMethod',
            'encountersByType',
            'encountersByStatus',
            'wards',
            'topMedications',
            'metrics'
        ));
    }

    public function exportCsv(string $dataset): StreamedResponse
    {
        $allowed = ['patients', 'encounters', 'invoices', 'staff', 'audit-logs'];
        abort_unless(in_array($dataset, $allowed, true), 404);

        AdminAuditLog::record(
            action: 'report.exported',
            summary: "Exported CSV dataset: {$dataset}.",
            severity: $dataset === 'patients' ? 'warning' : 'info',
            targetType: 'Export',
            targetLabel: $dataset
        );

        $filename = 'lifecare-' . $dataset . '-' . date('Ymd-His') . '.csv';

        return response()->streamDownload(function () use ($dataset) {
            $out = fopen('php://output', 'w');

            $write = function (array $row) use ($out) {
                $safe = array_map(function ($value) {
                    $str = (string) ($value ?? '');
                    // Neutralize Excel/spreadsheet formula injection
                    if ($str !== '' && in_array($str[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                        return "'" . $str;
                    }

                    return $str;
                }, $row);
                fputcsv($out, $safe);
            };

            if ($dataset === 'patients') {
                $write(['Patient Number', 'Name', 'Gender', 'DOB', 'Phone', 'National ID', 'Allergies', 'Registered At']);
                Patient::orderBy('id')->chunk(200, function ($rows) use ($write) {
                    foreach ($rows as $p) {
                        $write([$p->patient_number, $p->name, $p->gender, $p->dob, $p->phone, $p->national_id, $p->allergies, $p->created_at]);
                    }
                });
            } elseif ($dataset === 'encounters') {
                $write(['Encounter Number', 'Patient', 'Type', 'Status', 'Created At', 'Updated At']);
                Encounter::with('patient')->orderBy('id')->chunk(200, function ($rows) use ($write) {
                    foreach ($rows as $e) {
                        $write([$e->encounter_number, $e->patient?->name, $e->type, $e->status, $e->created_at, $e->updated_at]);
                    }
                });
            } elseif ($dataset === 'invoices') {
                $write(['Invoice Number', 'Patient', 'Total Amount', 'Amount Paid', 'Discount', 'Status', 'Created At']);
                Invoice::with('encounter.patient')->orderBy('id')->chunk(200, function ($rows) use ($write) {
                    foreach ($rows as $inv) {
                        $write([
                            $inv->invoice_number,
                            $inv->encounter?->patient?->name ?? 'Walk-in OTC',
                            $inv->total_amount,
                            $inv->amount_paid,
                            $inv->discount_amount ?? 0,
                            $inv->status,
                            $inv->created_at,
                        ]);
                    }
                });
            } elseif ($dataset === 'staff') {
                $write(['Name', 'Email', 'Role', 'Department', 'Room', 'Phone', 'Active', 'Last Login']);
                User::where('hospital_id', (int) Auth::user()->hospital_id)
                    ->whereNotIn('usertype', ['patient', 'system_admin'])
                    ->orderBy('name')
                    ->chunk(200, function ($rows) use ($write) {
                        foreach ($rows as $u) {
                            $write([$u->name, $u->email, $u->usertype, $u->department, $u->room, $u->phone, $u->isActive() ? 'Yes' : 'No', $u->last_login_at]);
                        }
                    });
            } elseif ($dataset === 'audit-logs') {
                $write(['Timestamp', 'Actor', 'Action', 'Severity', 'Target', 'Summary', 'IP Address']);
                AdminAuditLog::with('actor')->latest('id')->chunk(200, function ($rows) use ($write) {
                    foreach ($rows as $log) {
                        $write([$log->created_at, $log->actor?->name ?? 'System', $log->action, $log->severity, $log->target_label, $log->summary, $log->ip_address]);
                    }
                });
            }

            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }
}
