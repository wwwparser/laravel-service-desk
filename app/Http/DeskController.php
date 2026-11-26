<?php

namespace App\Http;

use App\Models\Ticket;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

class DeskController
{
    public function index(Request $request): Response
    {
        $user = $request->user();
        $scope = Ticket::where('workspace_id', $user->workspace)
            ->when($user->role === 'requester', fn ($query) => $query->where('requester', $user->id));
        $counts = (clone $scope)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $status = $request->query('status');
        $status = in_array($status, ['new', 'working', 'done'], true) ? $status : null;
        $tickets = $scope->when($status, fn ($query) => $query->where('status', $status))
            ->latest('id')->paginate(6)->appends(['status' => $status]);
        $selected = null;
        if ($request->integer('ticket')) {
            $selected = Ticket::findOrFail($request->integer('ticket'));
            Gate::authorize('view', $selected);
            $selected->load(['events' => fn ($query) => $query->oldest('id')]);
        }

        return Inertia::render('Home', compact('tickets', 'counts', 'status', 'selected') + ['role' => $user->role]);
    }

    public function role(Request $request): RedirectResponse
    {
        $input = $request->validate(['role' => 'required|in:requester,dispatcher']);
        $request->session()->put('demo_role', $input['role']);

        return redirect('/');
    }

    public function store(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'requester', 403);
        $input = $request->validate([
            'title' => 'required|string|max:100', 'description' => 'required|string|max:600',
            'priority' => 'required|in:normal,high',
        ]);
        $user = $request->user();
        $ticket = DB::transaction(function () use ($input, $user): Ticket {
            $ticket = Ticket::create($input + ['workspace_id' => $user->workspace, 'requester' => $user->id, 'status' => 'new']);
            $ticket->events()->create(['actor' => $user->name, 'message' => 'Заявка создана']);

            return $ticket;
        });

        return redirect()->route('desk', ['ticket' => $ticket->id]);
    }

    public function transition(Request $request, Ticket $ticket): RedirectResponse
    {
        Gate::authorize('update', $ticket);
        $target = $request->validate(['status' => 'required|in:working,done'])['status'];
        $previous = $target === 'working' ? 'new' : 'working';
        DB::transaction(function () use ($ticket, $target, $previous, $request): void {
            // Переход проверяется в UPDATE, поэтому два диспетчера не создадут одинаковую запись журнала.
            $updated = Ticket::whereKey($ticket->id)->where('status', $previous)->update(['status' => $target]);
            if ($updated !== 1) {
                throw ValidationException::withMessages(['status' => 'Статус уже изменён. Обновите список.']);
            }
            $ticket->events()->create([
                'actor' => $request->user()->name,
                'message' => $target === 'working' ? 'Заявка взята в работу' : 'Заявка закрыта',
            ]);
        }, 3);

        return redirect()->route('desk', ['ticket' => $ticket->id]);
    }
}
