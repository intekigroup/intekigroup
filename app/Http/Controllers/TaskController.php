<?php

namespace App\Http\Controllers;

use App\Http\Requests\TaskRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public const STATUSES = [
        'todo'              => 'To do',
        'in_progress'       => 'In progress',
        'waiting_client'    => 'Waiting on client',
        'waiting_approval'  => 'Waiting approval',
        'completed'         => 'Completed',
        'cancelled'         => 'Cancelled',
    ];

    public const PRIORITIES = [
        'low'    => 'Low',
        'normal' => 'Normal',
        'high'   => 'High',
        'urgent' => 'Urgent',
    ];

    public function index(Request $request): View
    {
        $view       = $request->query('view', 'list'); // list | board
        $q          = trim((string) $request->query('q', ''));
        $brandId    = $request->query('brand_id');
        $assigneeId = $request->query('assigned_to_id');
        $priority   = $request->query('priority');
        $status     = $request->query('status');

        $base = Task::query()
            ->with(['brand:id,name,color', 'client:id,name', 'assignedTo:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('title', 'like', "%{$q}%")
                  ->orWhere('description', 'like', "%{$q}%");
            }))
            ->when($brandId,    fn ($qb, $b) => $qb->where('brand_id', $b))
            ->when($assigneeId, fn ($qb, $a) => $qb->where('assigned_to_id', $a))
            ->when($priority,   fn ($qb, $p) => $qb->where('priority', $p))
            ->when($status,     fn ($qb, $s) => $qb->where('status', $s));

        $kpis = [
            'open'        => Task::whereNotIn('status', ['completed','cancelled'])->count(),
            'overdue'     => Task::whereNotIn('status', ['completed','cancelled'])->whereDate('due_date', '<', now())->count(),
            'in_progress' => Task::where('status', 'in_progress')->count(),
            'due_today'   => Task::whereNotIn('status', ['completed','cancelled'])->whereDate('due_date', now()->toDateString())->count(),
        ];

        $shared = [
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'assignees'  => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
            'kpis'       => $kpis,
            'filters'    => compact('q', 'brandId', 'assigneeId', 'priority', 'status', 'view'),
        ];

        if ($view === 'board') {
            $columns = [];
            foreach (self::STATUSES as $key => $label) {
                $columns[$key] = (clone $base)->where('status', $key)->latest('id')->limit(50)->get();
            }
            return view('tasks.board', $shared + ['columns' => $columns]);
        }

        $tasks = $base->latest('id')->paginate(25)->withQueryString();
        return view('tasks.index', $shared + ['tasks' => $tasks]);
    }

    public function create(Request $request): View
    {
        return view('tasks.form', $this->formData(new Task([
            'priority'       => 'normal',
            'status'         => 'todo',
            'brand_id'       => $request->query('brand_id') ?: $request->user()?->default_brand_id,
            'client_id'      => $request->query('client_id'),
            'assigned_to_id' => $request->user()?->id,
            'related_type'   => $request->query('related_type'),
            'related_id'     => $request->query('related_id'),
            'title'          => $request->query('title'),
            'checklist'      => [],
        ])));
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by_id'] = $request->user()->id;

        $task = Task::create($data);

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', "Task \"{$task->title}\" created.");
    }

    public function show(Task $task): View
    {
        $task->load(['brand:id,name,color', 'client:id,name', 'assignedTo:id,name', 'createdBy:id,name']);

        return view('tasks.show', [
            'task'       => $task,
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
        ]);
    }

    public function edit(Task $task): View
    {
        return view('tasks.form', $this->formData($task));
    }

    public function update(TaskRequest $request, Task $task): RedirectResponse
    {
        $task->update($request->validated());

        return redirect()
            ->route('tasks.show', $task)
            ->with('success', "Task \"{$task->title}\" updated.");
    }

    public function quickStatus(Request $request, Task $task): RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', 'in:todo,in_progress,waiting_client,waiting_approval,completed,cancelled'],
        ]);

        $task->update(['status' => $data['status']]);

        return back()->with('success', "Status set to " . (self::STATUSES[$data['status']] ?? $data['status']) . '.');
    }

    public function destroy(Task $task): RedirectResponse
    {
        $title = $task->title;
        $task->delete();

        return redirect()
            ->route('tasks.index')
            ->with('success', "Task \"{$title}\" archived.");
    }

    private function formData(Task $task): array
    {
        return [
            'task'       => $task,
            'brands'     => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'    => Client::orderBy('name')->get(['id','name']),
            'assignees'  => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses'   => self::STATUSES,
            'priorities' => self::PRIORITIES,
        ];
    }
}
