<?php

namespace Database\Seeders;

use App\Models\BotFlow;
use App\Models\BotStep;
use Illuminate\Database\Seeder;

class BotFlowSeeder extends Seeder
{
    public function run(): void
    {
        $flow = BotFlow::updateOrCreate(
            ['name' => 'Default sales triage', 'brand_id' => null],
            [
                'trigger_keywords' => ['hi','hello','hey','start','menu','habari'],
                'start_step_key'   => 'menu',
                'is_default'       => true,
                'is_active'        => true,
                'config'           => ['fallback' => 'Type menu to see options.'],
            ]
        );

        $steps = [
            [
                'key'     => 'menu',
                'type'    => 'buttons',
                'prompt'  => "Hello {{client.name}}! Welcome to {{brand.name}}. How can we help?",
                'options' => [
                    ['id' => 'btn_invoice', 'title' => 'My invoice'],
                    ['id' => 'btn_job',     'title' => 'Track my job'],
                    ['id' => 'btn_human',   'title' => 'Talk to person'],
                ],
                'next' => [
                    'btn_invoice'  => 'ask_invoice_no',
                    'btn_job'      => 'ask_job_no',
                    'btn_human'    => 'do_handoff',
                    'My invoice'   => 'ask_invoice_no',
                    'Track my job' => 'ask_job_no',
                    'Talk to person' => 'do_handoff',
                ],
                'position' => 0,
            ],
            [
                'key'    => 'ask_invoice_no',
                'type'   => 'text',
                'prompt' => 'Please send your invoice number (e.g. IDS-INV-2026-0123).',
                'next'   => ['default' => 'do_lookup_invoice'],
                'position' => 10,
            ],
            [
                'key'           => 'do_lookup_invoice',
                'type'          => 'action',
                'action'        => 'lookup_invoice',
                'action_config' => ['from' => 'ask_invoice_no'],
                'next'          => ['default' => 'menu_again'],
                'position'      => 11,
            ],
            [
                'key'    => 'ask_job_no',
                'type'   => 'text',
                'prompt' => 'Please send your job number.',
                'next'   => ['default' => 'do_lookup_job'],
                'position' => 20,
            ],
            [
                'key'           => 'do_lookup_job',
                'type'          => 'action',
                'action'        => 'lookup_job',
                'action_config' => ['from' => 'ask_job_no'],
                'next'          => ['default' => 'menu_again'],
                'position'      => 21,
            ],
            [
                'key'           => 'do_handoff',
                'type'          => 'action',
                'action'        => 'handoff',
                'next'          => null,
                'position'      => 30,
            ],
            [
                'key'    => 'menu_again',
                'type'   => 'buttons',
                'prompt' => 'Anything else?',
                'options' => [
                    ['id' => 'btn_menu', 'title' => 'Back to menu'],
                    ['id' => 'btn_done', 'title' => 'No, thanks'],
                ],
                'next' => [
                    'btn_menu' => 'menu',
                    'btn_done' => 'do_end',
                    'Back to menu' => 'menu',
                    'No, thanks'   => 'do_end',
                ],
                'position' => 40,
            ],
            [
                'key'      => 'do_end',
                'type'     => 'action',
                'action'   => 'end',
                'next'     => null,
                'position' => 41,
            ],
        ];

        foreach ($steps as $s) {
            BotStep::updateOrCreate(
                ['flow_id' => $flow->id, 'key' => $s['key']],
                array_merge($s, ['flow_id' => $flow->id])
            );
        }
    }
}
