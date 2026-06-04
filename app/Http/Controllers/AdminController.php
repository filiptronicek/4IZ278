<?php

namespace App\Http\Controllers;

use App\Models\Channel;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class AdminController extends Controller
{
    public function channels(Request $request): View
    {
        $this->ensureAdmin($request);

        $query = trim((string) $request->query('q', ''));

        $channels = Channel::query()
            ->withCount(['members', 'videos'])
            ->when($query !== '', function ($builder) use ($query): void {
                $builder
                    ->where('name', 'like', "%{$query}%")
                    ->orWhere('slug', 'like', "%{$query}%");
            })
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.channels', [
            'channels' => $channels,
            'query' => $query,
        ]);
    }

    public function users(Request $request): View
    {
        $this->ensureAdmin($request);

        $query = trim((string) $request->query('q', ''));

        $users = User::query()
            ->withCount(['channels', 'videos', 'ratings'])
            ->when($query !== '', function ($builder) use ($query): void {
                $builder
                    ->where('username', 'like', "%{$query}%")
                    ->orWhere('email', 'like', "%{$query}%");
            })
            ->orderBy('username')
            ->paginate(15)
            ->withQueryString();

        return view('pages.admin.users', [
            'query' => $query,
            'users' => $users,
        ]);
    }

    public function updateUser(Request $request, User $user): RedirectResponse
    {
        $this->ensureAdmin($request);

        $validated = $request->validate([
            'role' => ['required', Rule::in(['user', 'admin'])],
        ]);

        if ($user->is($request->user()) && $validated['role'] !== 'admin') {
            throw ValidationException::withMessages([
                'role' => 'You cannot remove your own admin access.',
            ]);
        }

        $user->update([
            'role' => $validated['role'],
        ]);

        return redirect()
            ->route('admin.users', $request->only('q'))
            ->with('status', "{$user->username}'s role updated.");
    }

    private function ensureAdmin(Request $request): void
    {
        abort_unless($request->user()?->isAdmin(), 403);
    }
}
