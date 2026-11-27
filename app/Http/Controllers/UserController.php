<?php

namespace App\Http\Controllers;

use App\Http\Requests\UserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ImagePreparer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Staff management. Admin only (see routes/web.php).
 * Passwords are hashed by the model's "hashed" cast (bcrypt).
 */
class UserController extends Controller
{
    public function __construct(
        private ImagePreparer $images,
        private AuditLogger $audit,
    ) {}

    public function index(Request $request): View
    {
        $search = trim((string) $request->query('q'));

        $users = User::query()
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w
                ->where('full_name', 'like', "%{$search}%")
                ->orWhere('username', 'like', "%{$search}%")))
            ->withCount('sales')
            ->orderBy('full_name')
            ->paginate(10)
            ->withQueryString();

        return view('users.index', compact('users', 'search'));
    }

    public function create(): View
    {
        return view('users.create', ['user' => new User(['role' => User::ROLE_GUARD])]);
    }

    public function store(UserRequest $request): RedirectResponse
    {
        $data = $request->safe()->only(['username', 'full_name', 'role', 'password']);

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->storeAvatar($request);
        }

        $user = User::create($data);
        $this->audit->record('user.created', $user, ['username' => $user->username, 'role' => $user->role]);

        return redirect()->route('users.index')->with('status', "Staff account \"{$user->username}\" created.");
    }

    public function edit(User $user): View
    {
        return view('users.edit', compact('user'));
    }

    public function update(UserRequest $request, User $user): RedirectResponse
    {
        $data = $request->safe()->only(['username', 'full_name', 'role']);

        if ($request->filled('password')) {
            $data['password'] = $request->input('password');
        }

        if ($user->is($request->user()) && $data['role'] !== User::ROLE_ADMIN) {
            return back()->withInput()->withErrors(['role' => 'You cannot remove your own admin role.']);
        }

        $oldAvatar = $user->avatar;

        if ($request->hasFile('avatar')) {
            $data['avatar'] = $this->storeAvatar($request);
        } elseif ($request->boolean('remove_avatar')) {
            $data['avatar'] = null;
        }

        $user->fill($data);
        $changes = array_values(array_diff(array_keys($user->getDirty()), ['password']));
        $passwordChanged = $user->isDirty('password');
        $user->save();

        if ($oldAvatar && $oldAvatar !== $user->avatar) {
            $this->images->delete($oldAvatar);
        }

        $this->audit->record('user.updated', $user, ['changed' => $changes, 'password_changed' => $passwordChanged]);

        return redirect()->route('users.index')->with('status', "Staff account \"{$user->username}\" updated.");
    }

    public function destroy(Request $request, User $user): RedirectResponse
    {
        if ($user->is($request->user())) {
            return back()->with('error', 'You cannot delete your own account while signed in.');
        }

        if ($user->sales()->exists()) {
            return back()->with('error', "\"{$user->username}\" has recorded sales, so the account is kept for the sales history. Change the password to lock it instead.");
        }

        $this->images->delete($user->avatar);
        $user->delete();
        $this->audit->record('user.deleted', $user, ['username' => $user->username]);

        return redirect()->route('users.index')->with('status', "Staff account \"{$user->username}\" deleted.");
    }

    private function storeAvatar(UserRequest $request): string
    {
        $size = config('bantaypass.images.avatar');

        return $this->images->store($request->file('avatar'), 'avatars', $size['width'], $size['height']);
    }
}
