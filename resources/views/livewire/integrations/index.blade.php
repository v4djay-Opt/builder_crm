<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-navy-900">Integrations & Automation</h1>
        <p class="mt-1 text-sm text-gray-500">Meta/Google lead sync, website API, import/export and automation rules.</p>
    </div>

    @if($flashMessage)<div class="rounded-lg border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800">{{ $flashMessage }}</div>@endif
    @if($errorMessage)<div class="rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800">{{ $errorMessage }}</div>@endif

    <div class="flex gap-1 rounded-xl bg-gray-100 p-1 w-fit flex-wrap">
        @foreach(['connections' => 'Connections', 'mappings' => 'Form Mappings', 'logs' => 'Sync Logs', 'website' => 'Website API', 'import' => 'Import', 'automation' => 'Automation'] as $key => $label)
            <button wire:click="$set('tab', '{{ $key }}')" class="rounded-lg px-3 py-2 text-sm font-medium {{ $tab === $key ? 'bg-white text-navy-800 shadow-sm' : 'text-gray-500' }}">{{ $label }}</button>
        @endforeach
    </div>

    @if($tab === 'connections')
        <div class="grid gap-4 md:grid-cols-3">
            @foreach(['meta' => 'Meta (Facebook/Instagram)', 'google' => 'Google Ads lead forms', 'website' => 'Website lead API'] as $provider => $label)
                @php $conn = $connections->firstWhere('provider', $provider); @endphp
                <div class="card">
                    <div class="flex items-center justify-between">
                        <h3 class="font-semibold text-gray-800">{{ $label }}</h3>
                        <span class="rounded-full px-2 py-0.5 text-xs font-medium {{ ($conn?->status ?? 'UNCONFIGURED') === 'HEALTHY' ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $conn?->status ?? 'UNCONFIGURED' }}</span>
                    </div>
                    @if($provider === 'meta')
                        <p class="mt-2 text-xs text-gray-500">Webhook: <code class="text-[10px]">{{ url('/api/webhooks/meta') }}</code></p>
                        @unless(config('services.meta.app_id'))
                            <p class="mt-2 rounded bg-amber-50 px-2 py-1.5 text-xs text-amber-700">Meta app credentials not configured (META_APP_ID/SECRET missing). Live connection blocked — production approval required. Demo fixtures only.</p>
                        @endunless
                    @elseif($provider === 'google')
                        @unless(config('services.google_ads.webhook_key'))
                            <p class="mt-2 rounded bg-amber-50 px-2 py-1.5 text-xs text-amber-700">Google lead webhook key not configured.</p>
                        @endunless
                    @else
                        <p class="mt-2 text-xs text-gray-500">Token-authenticated POST endpoint — manage keys in the Website API tab.</p>
                    @endif
                    @if($conn)<p class="mt-2 text-xs text-gray-400">Last check: {{ $conn->last_health_check_at?->diffForHumans() ?? 'never' }}</p>@endif
                </div>
            @endforeach
        </div>
        @if($pages->count())
            <div class="card p-0 overflow-hidden">
                <div class="border-b border-gray-100 px-4 py-3 text-sm font-semibold text-gray-700">Connected pages</div>
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 text-left text-xs text-gray-500"><tr><th class="px-4 py-2">Page</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2">Subscription</th><th class="px-4 py-2">Status</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($pages as $page)
                            <tr><td class="px-4 py-2">{{ $page->name ?? $page->page_id }}</td><td class="px-4 py-2">{{ $page->provider }}</td><td class="px-4 py-2">{{ $page->subscription_status }}</td><td class="px-4 py-2">{{ $page->status }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    @elseif($tab === 'mappings')
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500"><tr><th class="px-4 py-2">Form</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2">Project</th><th class="px-4 py-2">Team</th><th class="px-4 py-2">Status</th><th class="px-4 py-2"></th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($mappings as $mapping)
                        <tr>
                            <td class="px-4 py-2 font-medium">{{ $mapping->form_name ?? $mapping->form_id }} <span class="text-xs text-gray-400">v{{ $mapping->version }}</span></td>
                            <td class="px-4 py-2">{{ $mapping->provider }}</td>
                            <td class="px-4 py-2">
                                <select wire:model="mappingProjectId" class="input text-xs py-1">
                                    <option value="">—</option>
                                    @foreach($projects as $project)<option value="{{ $project->id }}">{{ $project->name }}</option>@endforeach
                                </select>
                            </td>
                            <td class="px-4 py-2">
                                <select wire:model="mappingTeamId" class="input text-xs py-1">
                                    <option value="">—</option>
                                    @foreach($teams as $team)<option value="{{ $team->id }}">{{ $team->name }}</option>@endforeach
                                </select>
                            </td>
                            <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $mapping->status === 'active' ? 'bg-emerald-100 text-emerald-700' : 'bg-amber-100 text-amber-700' }}">{{ $mapping->status }}</span></td>
                            <td class="px-4 py-2 text-right"><button wire:click="saveMapping('{{ $mapping->id }}')" class="text-xs font-medium text-navy-700">Save</button></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No forms discovered yet — unmapped forms appear here automatically.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($tab === 'logs')
        <div class="card p-0 overflow-hidden">
            <table class="w-full text-sm">
                <thead class="bg-gray-50 text-left text-xs text-gray-500"><tr><th class="px-4 py-2">Time</th><th class="px-4 py-2">Provider</th><th class="px-4 py-2">Leadgen ID</th><th class="px-4 py-2">Status</th><th class="px-4 py-2">Attempts</th><th class="px-4 py-2">Error</th></tr></thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($events as $event)
                        <tr>
                            <td class="px-4 py-2 text-gray-500">{{ $event->created_at->format('d M H:i') }}{{ $event->is_fixture ? ' 🧪' : '' }}</td>
                            <td class="px-4 py-2">{{ $event->provider }}</td>
                            <td class="px-4 py-2 font-mono text-xs">{{ \Illuminate\Support\Str::limit($event->leadgen_id, 12) }}</td>
                            <td class="px-4 py-2"><span class="rounded-full px-2 py-0.5 text-xs {{ $event->status === 'processed' ? 'bg-emerald-100 text-emerald-700' : ($event->status === 'dead' ? 'bg-red-100 text-red-700' : 'bg-amber-100 text-amber-700') }}">{{ $event->status }}</span></td>
                            <td class="px-4 py-2">{{ $event->attempts }}</td>
                            <td class="px-4 py-2 text-xs text-gray-400">{{ $event->error_code ?? '—' }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-4 py-6 text-center text-gray-400">No webhook events yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    @elseif($tab === 'website')
        <div class="card">
            <h3 class="font-semibold text-gray-800">Website API keys</h3>
            <p class="mt-1 text-xs text-gray-500">POST to <code>{{ url('/api/v1/leads') }}</code> with <code>Authorization: Bearer &lt;key&gt;</code>. Keys are shown once at creation.</p>
            @if($newRawKey)
                <div class="mt-3 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2">
                    <p class="text-xs font-medium text-emerald-800">New key — copy now, it will not be shown again:</p>
                    <code class="text-xs break-all">{{ $newRawKey }}</code>
                </div>
            @endif
            <div class="mt-3 flex gap-2">
                <input wire:model="keyLabel" placeholder="Key label (e.g. Main website)" class="input flex-1">
                <button wire:click="createWebsiteKey" class="btn-primary">Create key</button>
            </div>
            <ul class="mt-3 divide-y divide-gray-100">
                @foreach($keys as $key)
                    <li class="flex items-center justify-between py-2 text-sm">
                        <span>{{ $key->label }} <code class="text-xs text-gray-400">{{ $key->key_prefix }}…</code></span>
                        <span class="flex items-center gap-3 text-xs">
                            <span class="text-gray-400">{{ $key->revoked_at ? 'revoked' : ($key->last_used_at ? 'used '.$key->last_used_at->diffForHumans() : 'never used') }}</span>
                            @unless($key->revoked_at)<button wire:click="revokeKey('{{ $key->id }}')" class="text-red-600 font-medium">Revoke</button>@endunless
                        </span>
                    </li>
                @endforeach
            </ul>
        </div>
    @elseif($tab === 'import')
        <div class="card">
            <h3 class="font-semibold text-gray-800">Import leads from CSV</h3>
            <p class="mt-1 text-xs text-gray-500">Required column: <code>name</code>. Optional: <code>phone, email, project_id</code>. Paste CSV content:</p>
            <textarea wire:model="csvText" rows="8" class="input mt-3 font-mono text-xs" placeholder="name,phone,email&#10;Rahul Sharma,9876501234,rahul@example.com"></textarea>
            <button wire:click="runImport" class="btn-primary mt-3">Import</button>
            @if($importResult)
                <div class="mt-3 rounded-lg bg-gray-50 px-3 py-2 text-sm">
                    <span class="font-medium text-emerald-700">{{ $importResult['imported'] }} imported</span> ·
                    <span class="text-amber-700">{{ $importResult['duplicates'] }} duplicates attached</span> ·
                    <span class="text-gray-500">{{ $importResult['review'] }} needs review</span>
                    @foreach($importResult['errors'] as $err)<p class="text-xs text-red-600 mt-1">{{ $err }}</p>@endforeach
                </div>
            @endif
        </div>
    @else
        <div class="card">
            <h3 class="font-semibold text-gray-800">Automation rules</h3>
            <div class="mt-3 flex flex-wrap gap-2">
                <input wire:model="ruleName" placeholder="Rule name" class="input flex-1 min-w-40">
                <select wire:model="ruleTrigger" class="input">
                    <option value="lead.created">When lead created</option>
                    <option value="lead.stage_changed">When stage changes</option>
                </select>
                <select wire:model="ruleAction" class="input">
                    <option value="create_followup">Create follow-up</option>
                    <option value="mark_priority">Mark priority</option>
                    <option value="notify">Notify owner</option>
                    <option value="assign_owner">Assign owner</option>
                </select>
                <button wire:click="createRule" class="btn-primary">Add rule</button>
            </div>
            <ul class="mt-4 divide-y divide-gray-100">
                @forelse($rules as $rule)
                    <li class="flex items-center justify-between py-2.5 text-sm">
                        <div>
                            <span class="font-medium text-gray-800">{{ $rule->name }}</span>
                            <span class="text-xs text-gray-400"> · {{ str_replace('.', ' → ', $rule->trigger) }} → {{ str_replace('_', ' ', $rule->action) }} · fired {{ $rule->run_count }}×</span>
                        </div>
                        <button wire:click="toggleRule('{{ $rule->id }}')" class="rounded-full px-2.5 py-1 text-xs font-medium {{ $rule->enabled ? 'bg-emerald-100 text-emerald-700' : 'bg-gray-100 text-gray-500' }}">{{ $rule->enabled ? 'Enabled' : 'Disabled' }}</button>
                    </li>
                @empty
                    <li class="py-4 text-sm text-gray-400">No rules yet.</li>
                @endforelse
            </ul>
        </div>
    @endif
</div>
