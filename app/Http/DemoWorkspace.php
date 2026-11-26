<?php

namespace App\Http;

use App\Models\Ticket;
use Closure;
use Illuminate\Auth\GenericUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class DemoWorkspace
{
    public function handle(Request $request, Closure $next): Response
    {
        $workspace = $request->session()->get('workspace');
        if (! $workspace || ! DB::table('workspaces')->where('id', $workspace)->exists()) {
            $workspace = DB::transaction(function (): int {
                $id = DB::table('workspaces')->insertGetId(['created_at' => now()]);
                foreach ([
                    [1, 'Не работает проектор в переговорной', 'На экране нет сигнала после подключения ноутбука.', 'high', 'new'],
                    [1, 'Заменить картридж принтера', 'Принтер в кабинете 204 печатает с полосами.', 'normal', 'working'],
                    [2, 'Проверить розетку на ресепшене', 'В правой розетке пропало питание.', 'high', 'done'],
                ] as [$requester, $title, $description, $priority, $status]) {
                    $ticket = Ticket::create([
                        'workspace_id' => $id, 'requester' => $requester, 'title' => $title,
                        'description' => $description, 'priority' => $priority, 'status' => $status,
                    ]);
                    $ticket->events()->create(['actor' => $requester === 1 ? 'Ольга' : 'Иван', 'message' => 'Заявка создана']);
                    if ($status !== 'new') {
                        $ticket->events()->create(['actor' => 'Диспетчер', 'message' => 'Заявка взята в работу']);
                    }
                    if ($status === 'done') {
                        $ticket->events()->create(['actor' => 'Диспетчер', 'message' => 'Заявка закрыта']);
                    }
                }

                return $id;
            });
            $request->session()->put('workspace', $workspace);
        }

        $role = $request->session()->get('demo_role', 'requester');
        Auth::setUser(new GenericUser([
            'id' => $role === 'dispatcher' ? 3 : 1,
            'name' => $role === 'dispatcher' ? 'Диспетчер' : 'Ольга',
            'role' => $role,
            'workspace' => $workspace,
        ]));

        return $next($request);
    }
}
