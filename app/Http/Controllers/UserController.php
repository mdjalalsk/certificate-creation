<?php

namespace App\Http\Controllers;

use App\Http\Requests\User\StoreUserRequest;
use App\Http\Requests\User\UpdateUserRequest;
use App\Models\User;
use App\Repositories\Contracts\UserRepositoryInterface;
use App\Services\UserService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Admin-only CRUD for employee records: the searchable/paginated index,
 * profile view, and create/update/delete actions. All business logic
 * (avatar handling, password hashing) lives in UserService; this class only
 * authorizes the request and shapes the Inertia response.
 */
class UserController extends Controller
{
    public function __construct(
        private readonly UserRepositoryInterface $users,
        private readonly UserService $userService,
    ) {}

    /**
     * Render the paginated, filterable (search/status/department/sort)
     * employee table.
     */
    public function index(Request $request): Response
    {
        $this->authorize('viewAny', User::class);

        $sort = $request->string('sort')->value() === 'desc' ? 'desc' : 'asc';

        $users = $this->users->search(
            term: $request->string('search')->value() ?: null,
            status: $request->string('status')->value() ?: null,
            department: $request->string('department')->value() ?: null,
            sort: $sort,
        );

        return Inertia::render('users/index', [
            'users' => $users->through(fn (User $user) => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'department' => $user->department,
                'status' => $user->status,
                'avatar_url' => $user->avatar,
            ]),
            'filters' => [
                'search' => $request->string('search')->value(),
                'status' => $request->string('status')->value(),
                'department' => $request->string('department')->value(),
                'sort' => $sort,
            ],
            'departments' => $this->users->departments(),
        ]);
    }

    /**
     * Render a single employee's profile page, including their certificate
     * history.
     */
    public function show(User $user): Response
    {
        $this->authorize('view', $user);

        $user->load(['certificates' => fn ($query) => $query->latest()]);

        return Inertia::render('users/show', [
            'user' => [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'phone' => $user->phone,
                'department' => $user->department,
                'status' => $user->status,
                'role' => $user->role,
                'avatar_url' => $user->avatar,
                'created_at' => $user->created_at?->format('F j, Y'),
            ],
            'certificates' => $user->certificates->map(fn ($certificate) => [
                'id' => $certificate->id,
                'certificate_number' => $certificate->certificate_number,
                'status' => $certificate->status,
                'issued_at' => $certificate->created_at?->format('F j, Y'),
            ]),
        ]);
    }

    /**
     * Create a new employee record (StoreUserRequest already authorized and
     * validated the request, including the optional avatar upload).
     */
    public function store(StoreUserRequest $request): RedirectResponse
    {
        $this->userService->create($request->safe()->except('avatar'), $request->file('avatar'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User created.')]);

        return to_route('users.index');
    }

    /**
     * Update an existing employee record (UpdateUserRequest already
     * authorized and validated the request; password/avatar are only
     * changed if new values were actually submitted).
     */
    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        $this->userService->update($user, $request->safe()->except('avatar'), $request->file('avatar'));

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User updated.')]);

        return to_route('users.index');
    }

    /**
     * Delete an employee record and their stored avatar. Admins cannot
     * delete their own account (enforced by UserPolicy::delete).
     */
    public function destroy(User $user): RedirectResponse
    {
        $this->authorize('delete', $user);

        $this->userService->delete($user);

        Inertia::flash('toast', ['type' => 'success', 'message' => __('User deleted.')]);

        return to_route('users.index');
    }
}
