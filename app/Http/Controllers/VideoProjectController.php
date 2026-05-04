<?php

namespace App\Http\Controllers;

use App\Http\Requests\VideoProjectRequest;
use App\Models\Brand;
use App\Models\Client;
use App\Models\VideoProject;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class VideoProjectController extends Controller
{
    private const STATUSES = [
        'new_inquiry'        => 'New inquiry',
        'quotation_sent'     => 'Quotation sent',
        'booked'             => 'Booked',
        'pre_production'     => 'Pre-production',
        'shooting_scheduled' => 'Shoot scheduled',
        'shooting_completed' => 'Shoot completed',
        'editing'            => 'Editing',
        'client_review'      => 'Client review',
        'revision'           => 'Revision',
        'delivered'          => 'Delivered',
        'closed'             => 'Closed',
        'cancelled'          => 'Cancelled',
    ];

    private const TYPES = [
        'event'       => 'Event',
        'commercial'  => 'Commercial',
        'documentary' => 'Documentary',
        'social_ad'   => 'Social ad',
        'product'     => 'Product',
        'corporate'   => 'Corporate',
    ];

    private const FORMATS = [
        'mp4'         => 'MP4',
        'fhd'         => 'FHD (1080p)',
        '4k'          => '4K',
        'social_cuts' => 'Social cuts',
    ];

    public function index(Request $request): View
    {
        $q       = trim((string) $request->query('q', ''));
        $brandId = $request->query('brand_id');
        $type    = $request->query('type');
        $status  = $request->query('status');

        $projects = VideoProject::query()
            ->with(['brand:id,name,color', 'client:id,name'])
            ->when($q !== '', fn ($qb) => $qb->where(function ($w) use ($q) {
                $w->where('number', 'like', "%{$q}%")
                  ->orWhere('title', 'like', "%{$q}%");
            }))
            ->when($brandId, fn ($qb, $bid) => $qb->where('brand_id', $bid))
            ->when($type, fn ($qb, $t) => $qb->where('project_type', $t))
            ->when($status, fn ($qb, $s) => $qb->where('status', $s))
            ->orderBy('shoot_date')
            ->paginate(20)
            ->withQueryString();

        $totals = [
            'count'      => VideoProject::count(),
            'shooting'   => VideoProject::whereIn('status', ['shooting_scheduled','shooting_completed'])->count(),
            'editing'    => VideoProject::whereIn('status', ['editing','client_review','revision'])->count(),
            'delivered'  => VideoProject::where('status', 'delivered')->count(),
        ];

        return view('timeless.index', [
            'projects' => $projects,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'filters'  => compact('q', 'brandId', 'type', 'status'),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'totals'   => $totals,
        ]);
    }

    public function create(): View
    {
        $project = new VideoProject([
            'project_type' => 'event',
            'status'       => 'new_inquiry',
        ]);

        return view('timeless.form', $this->formData($project));
    }

    public function store(VideoProjectRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['number'] = $this->nextNumber($data['brand_id']);

        $project = VideoProject::create($data);

        return redirect()
            ->route('timeless.show', $project)
            ->with('success', "Video project {$project->number} created.");
    }

    public function show(VideoProject $timeless): View
    {
        $timeless->load(['brand', 'client']);
        return view('timeless.show', [
            'project'  => $timeless,
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'formats'  => self::FORMATS,
        ]);
    }

    public function edit(VideoProject $timeless): View
    {
        return view('timeless.form', $this->formData($timeless));
    }

    public function update(VideoProjectRequest $request, VideoProject $timeless): RedirectResponse
    {
        $timeless->update($request->validated());

        return redirect()
            ->route('timeless.show', $timeless)
            ->with('success', "Video project {$timeless->number} updated.");
    }

    public function destroy(VideoProject $timeless): RedirectResponse
    {
        $number = $timeless->number;
        $timeless->delete();

        return redirect()
            ->route('timeless.index')
            ->with('success', "Video project {$number} archived.");
    }

    private function formData(VideoProject $project): array
    {
        return [
            'project'  => $project,
            'brands'   => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'clients'  => Client::orderBy('name')->get(['id','name','phone']),
            'statuses' => self::STATUSES,
            'types'    => self::TYPES,
            'formats'  => self::FORMATS,
        ];
    }

    private function nextNumber(int $brandId): string
    {
        $brand  = Brand::find($brandId);
        $prefix = ($brand?->code ?: 'TIME') . '-VID';
        $year   = date('Y');
        $count  = VideoProject::where('brand_id', $brandId)
            ->whereYear('created_at', $year)
            ->withTrashed()
            ->count() + 1;
        return $prefix . '-' . $year . '-' . str_pad((string) $count, 4, '0', STR_PAD_LEFT);
    }
}
