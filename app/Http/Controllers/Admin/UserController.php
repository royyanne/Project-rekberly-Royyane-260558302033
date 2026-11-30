<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\AuditLogService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserController extends Controller
{
    public function __construct(
        public AuditLogService $auditLogService,
    ) {}

    public function index(Request $request): View
    {
        $roleFilter = $request->string('role')->toString();
        $search = $request->string('search')->toString();

        $users = User::query()
            ->when($roleFilter !== '', fn ($query) => $query->where('role', $roleFilter))
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($subQuery) use ($search): void {
                    $subQuery->where('name', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%");
                });
            })
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $roles = UserRole::cases();

        return view('admin.users.index', compact('users', 'roles', 'roleFilter', 'search'));
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->withErrors(['user' => 'Anda tidak dapat menonaktifkan akun Anda sendiri.']);
        }

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:500'],
        ]);

        $oldStatus = $user->is_active;
        $newStatus = ! $oldStatus;

        $user->update(['is_active' => $newStatus]);

        $this->auditLogService->log(
            admin: $request->user(),
            action: $newStatus ? 'user.activated' : 'user.deactivated',
            target: $user,
            reason: $validated['reason'],
            oldValues: ['is_active' => $oldStatus],
            newValues: ['is_active' => $newStatus],
            request: $request,
        );

        return back()->with('success', $newStatus ? 'Akun pengguna diaktifkan.' : 'Akun pengguna dinonaktifkan.');
    }
}
