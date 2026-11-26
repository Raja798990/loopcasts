<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff look-up of customers: who they are, what they bought, which subscription runs.
 * Read-only on purpose: customers change their own details; staff rights are given in the terminal.
 */
class UserController extends Controller
{
    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount('orders')
            ->when($search !== '', fn ($q) => $q->where(fn ($q) => $q
                ->where('email', 'like', "%{$search}%")
                ->orWhere('name', 'like', "%{$search}%")
                ->orWhere('company', 'like', "%{$search}%")))
            ->orderBy('email')
            ->paginate(25)
            ->withQueryString();

        return view('admin.users.index', [
            'users' => $users,
            'search' => $search,
            'total' => User::count(),
        ]);
    }

    public function show(User $user): View
    {
        return view('admin.users.show', [
            'user' => $user,
            'current' => $user->currentSubscription(),
            'subscriptions' => $user->subscriptions()->with('product')->latest('starts_on')->get(),
            'orders' => $user->orders()->with(['product', 'course'])->latest('id')->get(),
        ]);
    }
}
