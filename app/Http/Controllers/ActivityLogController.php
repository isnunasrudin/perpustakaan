<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Inertia\Inertia;
use Inertia\Response;

class ActivityLogController extends Controller
{
    public function index(Request $request): Response
    {
        $search = trim((string) $request->query('q', ''));
        $userId = $request->integer('user_id') ?: null;
        $action = (string) $request->query('action', '');
        $from = $request->query('dari');
        $to = $request->query('sampai');

        $logs = ActivityLog::query()
            ->with('user:id,name,username')
            ->when($search !== '', fn ($query) => $query->where('description', 'like', "%{$search}%"))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when(in_array($action, ['created', 'updated', 'deleted'], true), fn ($query) => $query->where('action', $action))
            ->when($from, fn ($query) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('Logs/Index', [
            'logs' => $logs,
            'users' => User::query()->orderBy('name')->get(['id', 'name']),
            'actions' => [
                ['value' => 'created', 'label' => 'Menambah'],
                ['value' => 'updated', 'label' => 'Mengubah'],
                ['value' => 'deleted', 'label' => 'Menghapus'],
            ],
            'filters' => [
                'q' => $search,
                'user_id' => $userId,
                'action' => $action,
                'dari' => $from,
                'sampai' => $to,
            ],
        ]);
    }
}
