<?php

namespace App\Http\Controllers;

use App\Models\ActivityLog;
use App\Models\Alumnus;
use App\Models\Author;
use App\Models\Book;
use App\Models\BookCopy;
use App\Models\Category;
use App\Models\Classroom;
use App\Models\CollectionType;
use App\Models\Fine;
use App\Models\Loan;
use App\Models\LoanExtension;
use App\Models\LoanRule;
use App\Models\Major;
use App\Models\Publisher;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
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
            ->with(['user:id,name,username,role,deleted_at', 'subject'])
            ->when($search !== '', fn ($query) => $query->where(function ($query) use ($search): void {
                $query->whereLike('description', "%{$search}%")
                    ->orWhereLike('actor_username', "%{$search}%")
                    ->orWhereLike('route_name', "%{$search}%")
                    ->orWhereLike('ip', "%{$search}%")
                    ->orWhereHas('user', fn ($user) => $user->whereLike('name', "%{$search}%"));
            }))
            ->when($userId, fn ($query) => $query->where('user_id', $userId))
            ->when(array_key_exists($action, ActivityLog::ACTIONS), fn ($query) => $query->where('action', $action))
            ->when($from, fn ($query) => $query->where('created_at', '>=', Carbon::parse($from)->startOfDay()))
            ->when($to, fn ($query) => $query->where('created_at', '<=', Carbon::parse($to)->endOfDay()))
            ->latest('id')
            ->paginate(25)
            ->withQueryString()
            ->through(function (ActivityLog $log): ActivityLog {
                $log->setAttribute('subject_url', $this->subjectUrl($log->subject));
                $log->unsetRelation('subject');

                return $log;
            });

        return Inertia::render('Logs/Index', [
            'logs' => $logs,
            'users' => User::withTrashed()->whereIn('id', ActivityLog::query()->whereNotNull('user_id')->select('user_id'))->orderBy('name')->get(['id', 'name', 'username']),
            'actions' => collect(ActivityLog::ACTIONS)->map(fn (string $label, string $value): array => ['value' => $value, 'label' => $label])->values()->all(),
            'filters' => [
                'q' => $search,
                'user_id' => $userId,
                'action' => $action,
                'dari' => $from,
                'sampai' => $to,
            ],
        ]);
    }

    private function subjectUrl(?Model $subject): ?string
    {
        return match (true) {
            $subject instanceof Book => route('books.show', $subject),
            $subject instanceof BookCopy => route('circulation.copy', ['code' => $subject->inventory_code]),
            $subject instanceof Classroom => route('classrooms.show', $subject),
            $subject instanceof Major => route('majors.edit', $subject),
            $subject instanceof CollectionType => route('categories.edit', $subject),
            $subject instanceof Category => route('books.index', ['category_id' => $subject->id]),
            $subject instanceof Loan => route('loans.show', $subject),
            $subject instanceof Fine => route('fines.index', ['fine_id' => $subject->id, 'status' => 'semua']),
            $subject instanceof LoanRule => route('rules.edit', $subject),
            $subject instanceof LoanExtension => route('loans.show', $subject->loan_id),
            $subject instanceof Author, $subject instanceof Publisher => route('books.index', ['q' => $subject->name]),
            $subject instanceof Setting => route('settings.index'),
            $subject instanceof Alumnus => route('alumni.show', $subject),
            $subject instanceof User => route('users.edit', $subject),
            default => null,
        };
    }
}
