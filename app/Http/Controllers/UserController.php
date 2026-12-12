<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PurchaseOrder;
use App\Models\Quotation;
use App\Models\Rfq;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // Hanya Admin & Super Admin yang sampai di sini (sudah dijaga Middleware di routes)
        $query = User::query();

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('username', 'like', "%{$search}%");
            });
        }

        if ($request->filled('role')) {
            $query->where('role', $request->role);
        }

        $users = $query->withTrashed()->orderByDesc('created_at')->paginate(10)->withQueryString();

        return view('users.index', compact('users'));
    }

    public function create()
    {
        return view('users.create');
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'username'       => 'required|string|max:50|unique:users',
            'email'          => 'required|email|max:255|unique:users',
            'password'       => 'required|string|min:8',
            'role'           => 'required|in:Super Admin,Admin,Admin Purchase,Leader,Sales,Sales Marketing',
            'job_title'      => 'nullable|string|max:100',
            'crm_title'      => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:20',
            'status'         => 'required|in:Active,Inactive',
            'monthly_target' => 'nullable|numeric|min:0',
            'signature_file' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
        ]);

        if ($validated['role'] === 'Super Admin' && !auth()->user()->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Hanya Super Admin yang dapat membuat akun dengan hak akses Super Admin.'])->withInput();
        }

        $validated['password'] = Hash::make($validated['password']);
        $validated['role'] = match ($validated['role']) {
            'Admin Purchase' => 'Admin',
            'Sales Marketing' => 'Sales',
            default => $validated['role'],
        };

        if ($request->hasFile('signature_file')) {
            $validated['signature_path'] = $request->file('signature_file')->store('signatures', 'public');
        }

        User::create($validated);

        return redirect()->route('users.index')->with('success', 'Berhasil menambahkan karyawan baru!');
    }

    public function edit(User $user)
    {
        // Untuk fitur migrate customer, kita butuh daftar Sales yang aktif selain dia sendiri
        $activeSales = User::whereIn('role', ['Sales', 'Sales Marketing'])
            ->where('status', 'Active')
            ->where('id', '!=', $user->id)
            ->get();

        return view('users.edit', compact('user', 'activeSales'));
    }

    public function update(Request $request, User $user)
    {
        $validated = $request->validate([
            'name'           => 'required|string|max:255',
            'username'       => ['required', 'string', 'max:50', Rule::unique('users')->ignore($user->id)],
            'email'          => ['required', 'email', 'max:255', Rule::unique('users')->ignore($user->id)],
            'password'       => 'nullable|string|min:8',
            'role'           => 'required|in:Super Admin,Admin,Admin Purchase,Leader,Sales,Sales Marketing',
            'job_title'      => 'nullable|string|max:100',
            'crm_title'      => 'nullable|string|max:100',
            'phone'          => 'nullable|string|max:20',
            'status'         => 'required|in:Active,Inactive',
            'monthly_target' => 'nullable|numeric|min:0',
            'signature_file' => 'nullable|image|mimes:png,jpg,jpeg|max:2048',
            'remove_signature' => 'nullable',
        ]);

        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Hanya Super Admin yang berhak mengedit akun Super Admin.'])->withInput();
        }

        if ($validated['role'] === 'Super Admin' && !auth()->user()->isSuperAdmin()) {
            return back()->withErrors(['role' => 'Hanya Super Admin yang dapat menaikkan hak akses menjadi Super Admin.'])->withInput();
        }

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $validated['role'] = match ($validated['role']) {
            'Admin Purchase' => 'Admin',
            'Sales Marketing' => 'Sales',
            default => $validated['role'],
        };

        if ($request->boolean('remove_signature')) {
            if ($user->signature_path && Storage::disk('public')->exists($user->signature_path)) {
                Storage::disk('public')->delete($user->signature_path);
            }
            $validated['signature_path'] = null;
        } elseif ($request->hasFile('signature_file')) {
            if ($user->signature_path && Storage::disk('public')->exists($user->signature_path)) {
                Storage::disk('public')->delete($user->signature_path);
            }
            $validated['signature_path'] = $request->file('signature_file')->store('signatures', 'public');
        }

        $user->update($validated);

        return redirect()->route('users.index')->with('success', "Data {$user->name} berhasil diupdate!");
    }

    public function migrateCustomers(Request $request, User $user)
    {
        if (!$user->isSales()) {
            return back()->with('error', 'Migrasi database klien hanya berlaku untuk akun Sales.');
        }

        $request->validate([
            'new_sales_id' => [
                'required',
                'integer',
                Rule::exists('users', 'id')->where(function ($query) use ($user) {
                    $query->where('id', '!=', $user->id)
                        ->whereIn('role', ['Sales', 'Sales Marketing'])
                        ->where('status', 'Active')
                        ->whereNull('deleted_at');
                }),
            ],
        ], [
            'new_sales_id.required' => 'Silakan pilih Sales pengganti terlebih dahulu.',
            'new_sales_id.exists'   => 'Sales pengganti harus merupakan akun Sales yang aktif dan berbeda dari akun asal.',
        ]);

        $newSales = User::findOrFail($request->new_sales_id);

        $excludedRfqStatuses = [
            Rfq::STATUS_GOAL,
            'Goal',
            'goal',
            Rfq::STATUS_CANCELLED,
            'cancelled',
        ];

        [$customerCount, $rfqCount, $poCount] = DB::transaction(function () use ($user, $newSales, $excludedRfqStatuses) {
            // 1. Pindahkan semua database customer milik sales lama ke sales baru
            $customerCount = Customer::where('sales_id', $user->id)->update([
                'sales_id' => $newSales->id,
            ]);

            // 2. Pindahkan HANYA RFQ yang masih berjalan (Pending / Quotation / PO Pending),
            //    kunci RFQ historis yang sudah GOAL atau Cancelled tetap atas nama Sales lama.
            $activeRfqQuery = Rfq::where('sales_id', $user->id)
                ->whereNotIn('status', $excludedRfqStatuses);

            $activeRfqIds = (clone $activeRfqQuery)->pluck('id');

            $rfqCount = $activeRfqQuery->update([
                'sales_id'   => $newSales->id,
                'sales_name' => $newSales->name,
            ]);

            // 3. Pindahkan Quotation yang terhubung ke RFQ berjalan tersebut (atau draf tanpa RFQ)
            Quotation::where('sales_id', $user->id)
                ->where(function ($q) use ($activeRfqIds) {
                    if ($activeRfqIds->isNotEmpty()) {
                        $q->whereIn('rfq_id', $activeRfqIds)->orWhereNull('rfq_id');
                    } else {
                        $q->whereNull('rfq_id');
                    }
                })
                ->update([
                    'sales_id' => $newSales->id,
                ]);

            // 4. Pindahkan HANYA PurchaseOrder yang masih berjalan (Pending / Revisi),
            //    kunci PO historis yang sudah Goal / Tidak Goal tetap tercatat atas nama Sales lama untuk audit & export.
            $poCount = PurchaseOrder::where('sales_id', $user->id)
                ->whereIn('status', [PurchaseOrder::STATUS_PENDING, PurchaseOrder::STATUS_REVISI])
                ->where(function ($q) use ($excludedRfqStatuses) {
                    $q->whereNull('rfq_id')
                        ->orWhereHas('rfq', fn ($rq) => $rq->withTrashed()->whereNotIn('status', $excludedRfqStatuses));
                })
                ->update([
                    'sales_id' => $newSales->id,
                ]);

            return [$customerCount, $rfqCount, $poCount];
        });

        $this->clearDashboardCacheForSales([$user->id, $newSales->id]);

        return redirect()->back()->with(
            'success',
            "Berhasil memigrasikan {$customerCount} database pelanggan, {$rfqCount} RFQ berjalan, dan {$poCount} PO berjalan ke {$newSales->name}. Data PO/RFQ yang sudah GOAL tetap terjaga atas nama {$user->name} untuk keakuratan audit omset."
        );
    }

    /**
     * Bersihkan cache dashboard untuk daftar sales terdampak beserta cache global admin & analytics.
     *
     * @param array<int, int|null> $salesIds
     */
    private function clearDashboardCacheForSales(array $salesIds): void
    {
        $ym = now()->format('Y-m');
        $currFilterKey = now()->startOfMonth()->format('Ymd') . '_' . now()->endOfMonth()->format('Ymd');

        foreach (array_unique(array_filter($salesIds)) as $salesId) {
            Cache::forget('dash:cust_stats:' . $salesId);
            Cache::forget('dash:rfq_stats:' . $salesId);
            Cache::forget('dash:quo_stats:' . $salesId);
            Cache::forget('dash:cust_health:' . $salesId);
            Cache::forget('dash:po_stats:' . $salesId);
            Cache::forget('dash:rev:' . $salesId . ':' . $ym);
            Cache::forget('dash:goal_cnt:' . $salesId . ':' . $ym);
            Cache::forget('dash:stats:' . $salesId . ':' . $ym);
            Cache::forget("dash:rev:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:goal_cnt:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:stats:{$salesId}:{$currFilterKey}");
            Cache::forget("dash:pipeline:{$salesId}:{$currFilterKey}");
            Cache::forget('dash:pipeline:' . $salesId);
            Cache::forget('dash:chart:' . $salesId);
            Cache::forget('dash:recent:' . $salesId);
            Cache::forget("dash:recent_goal:{$salesId}");
            Cache::forget('dash:recent_quo:' . $salesId);
        }

        Cache::forget('dash:admin:quo_global');
        Cache::forget('dash:admin:global');
        Cache::forget('dash:admin:total_rfq');
        Cache::forget('dash:admin:total_rfq_items');
        Cache::forget('dash:admin:action_queue');
        Cache::forget('dash:admin:conversion');
        Cache::forget('dash:admin:rev:' . $ym);
        Cache::forget("dash:admin:rev:{$currFilterKey}");
        Cache::forget("dash:admin:pipeline:{$currFilterKey}");
        Cache::forget('dash:admin:pipeline');
        Cache::forget("dash:admin:goal_cnt:{$currFilterKey}");
        Cache::forget('dash:admin:chart');
        Cache::forget('dash:admin:perf:' . $ym);
        Cache::forget("dash:admin:perf:{$currFilterKey}");
        Cache::forget('dash:admin:recent_quo');
        Cache::forget('dash:admin:recent');
        Cache::forget('analytics:customer_stats');
        Cache::forget('analytics:pending_review_count');
        Cache::forget('analytics:revenue_this_month');
        Cache::forget('analytics:monthly_revenue');
    }


    public function destroy(User $user)
    {
        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin tidak dapat dinonaktifkan oleh role selain Super Admin.');
        }

        if ($user->id === auth()->id()) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun sendiri.');
        }

        $name = $user->name;
        $user->delete();

        return redirect()->route('users.index')->with('success', "Akun {$name} berhasil dinonaktifkan.");
    }

    public function restore(User $user)
    {
        if ($user->isSuperAdmin() && !auth()->user()->isSuperAdmin()) {
            return back()->with('error', 'Akun Super Admin hanya dapat diaktifkan kembali oleh Super Admin.');
        }

        $user->restore();

        return redirect()->route('users.index')->with('success', "Akun {$user->name} berhasil diaktifkan kembali.");
    }
}
