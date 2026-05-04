<?php

namespace App\Http\Controllers;

use App\Http\Requests\ProjectRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\Project;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ProjectController extends Controller
{
    private const STATUSES = [
        'draft'         => 'Draft',
        'requirements'  => 'Gathering requirements',
        'proposal'      => 'Proposal',
        'approved'      => 'Approved',
        'in_progress'   => 'In progress',
        'client_review' => 'Client review',
        'revision'      => 'Revision',
        'completed'     => 'Completed',
        'delivered'     => 'Delivered',
        'closed'        => 'Closed',
        'cancelled'     => 'Cancelled',
    ];

    private const TYPES = [
        'software'      => 'Software',
        'website'       => 'Website',
        'mobile_app'    => 'Mobile app',
        'branding'      => 'Branding',
        'seo'           => 'SEO',
        'social'        => 'Social media',
        'ai_training'   => 'AI training',
        'video'         => 'Video',
        'custom_design' => 'Custom design',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $status  = $request->query('status');
        $type    = $request->query('type');

        $projects = Project::query()
            ->with(['brand:id,name,color', 'client:id,name', 'manager:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('name', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->when($type, fn ($qb, $t) => $qb->where('project_type', $t))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'     => Project::count(),
            'open'      => Project::whereNotIn('status', ['delivered','closed','cancelled'])->count(),
            'overdue'   => Project::whereNotIn('status', ['delivered','closed','cancelled'])
                                  ->whereNotNull('deadline')
                                  ->whereDate('deadline', '<', now()->toDateString())
                                  ->count(),
            'budget'    => (float) Project::sum('budget'),
        ];

        return view('projects.index', [
            'projects' => $projects,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('q', 'brandId', 'status', 'type'),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        return view('projects.form', [
            'project'  => new Project(['status' => 'draft', 'progress' => 0, 'budget' => 0, 'project_type' => 'software']),
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone']),
            'managers' => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function store(ProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['progress'] = $data['progress'] ?? 0;
        $data['budget']   = $data['budget']   ?? 0;
        $data['number']   = $this->nextNumber($data['brand_id']);

        $project = Project::create($data);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "Project {$project->number} created.");
    }

    public function show(Project $project): View
    {
        $project->load(['brand', 'client', 'manager:id,name']);
        return view('projects.show', [
            'project'  => $project,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function edit(Project $project): View
    {
        return view('projects.form', [
            'project'  => $project,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone']),
            'managers' => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
        ]);
    }

    public function update(ProjectRequest $request, Project $project): RedirectResponse
    {
        $data = $request->validated();
        $data['progress'] = $data['progress'] ?? $project->progress;
        $data['budget']   = $data['budget']   ?? $project->budget;
        $project->update($data);

        return redirect()
            ->route('projects.show', $project)
            ->with('success', "Project {$project->number} updated.");
    }

    public function destroy(Project $project): RedirectResponse
    {
        $number = $project->number;
        $project->delete();

        return redirect()
            ->route('projects.index')
            ->with('success', "Project {$number} archived.");
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'PRJ') . '-PRJ';
        $year   = date('Y');
        $count  = Project::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
