<?php

namespace App\Http\Controllers;

use App\Http\Requests\AutomationRuleRequest;
use App\Models\AutomationRule;
use App\Models\Brand;
use App\Models\User;
use App\Services\AutomationEngine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AutomationController extends Controller
{
    public function index(): View
    {
        $rules = AutomationRule::with(['brand:id,name,color', 'createdBy:id,name'])
            ->orderByDesc('is_active')
            ->orderBy('name')
            ->paginate(25);

        return view('automation.index', [
            'rules'    => $rules,
            'triggers' => AutomationRule::TRIGGERS,
            'actions'  => AutomationRule::ACTIONS,
        ]);
    }

    public function create(): View
    {
        return view('automation.form', $this->formData(new AutomationRule([
            'is_active'      => true,
            'trigger'        => 'invoice.overdue',
            'action'         => 'log_communication',
            'trigger_config' => ['days' => 1],
            'action_config'  => [
                'channel'      => 'whatsapp',
                'message_type' => 'reminder',
                'body'         => 'Hi {client_name}, this is a reminder that invoice {number} is overdue. Outstanding: {amount}. Thank you.',
            ],
        ])));
    }

    public function store(AutomationRuleRequest $request, AutomationEngine $engine): RedirectResponse
    {
        $data = $request->validated();
        $data['created_by_id'] = $request->user()->id;
        $data['trigger_config'] = $data['trigger_config'] ?? null;
        $data['action_config']  = $data['action_config'] ?? null;

        $rule = AutomationRule::create($data);

        return redirect()
            ->route('automation.show', $rule)
            ->with('success', "Rule \"{$rule->name}\" created.");
    }

    public function show(AutomationRule $automation): View
    {
        $automation->load(['brand:id,name,color', 'createdBy:id,name']);
        $runs = $automation->runs()->latest('id')->limit(20)->get();

        return view('automation.show', [
            'rule'     => $automation,
            'runs'     => $runs,
            'triggers' => AutomationRule::TRIGGERS,
            'actions'  => AutomationRule::ACTIONS,
        ]);
    }

    public function edit(AutomationRule $automation): View
    {
        return view('automation.form', $this->formData($automation));
    }

    public function update(AutomationRuleRequest $request, AutomationRule $automation): RedirectResponse
    {
        $automation->update($request->validated());

        return redirect()
            ->route('automation.show', $automation)
            ->with('success', "Rule \"{$automation->name}\" updated.");
    }

    public function destroy(AutomationRule $automation): RedirectResponse
    {
        $name = $automation->name;
        $automation->delete();

        return redirect()
            ->route('automation.index')
            ->with('success', "Rule \"{$name}\" deleted.");
    }

    public function runNow(AutomationRule $automation, Request $request, AutomationEngine $engine): RedirectResponse
    {
        $dry = $request->boolean('dry');

        if (! $automation->is_active && ! $dry) {
            return back()->with('error', 'Activate the rule before running it.');
        }

        $r = $engine->run($automation, $dry);
        $msg = ($dry ? '[dry-run] ' : '') . "Candidates: {$r['candidates']} · applied: {$r['applied']} · skipped: {$r['skipped']} · failed: {$r['failed']}";

        return redirect()->route('automation.show', $automation)->with('success', $msg);
    }

    private function formData(AutomationRule $rule): array
    {
        return [
            'rule'      => $rule,
            'brands'    => Brand::where('is_active', true)->orderBy('sort_order')->get(['id','name','color']),
            'assignees' => User::where('status', 'active')->orderBy('name')->get(['id','name']),
            'triggers'  => AutomationRule::TRIGGERS,
            'actions'   => AutomationRule::ACTIONS,
        ];
    }
}
