<div>
    <x-page-header title="Projects" subtitle="Projects, towers, configurations and pricing.">
        @if($canManage)
            <button type="button" wire:click="$set('showCreate', true)" class="min-h-[40px] rounded-lg bg-primary px-4 py-2 text-[13px] font-semibold text-white cursor-pointer">+ New project</button>
        @endif
    </x-page-header>

    <div class="mt-4 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @forelse($projects as $project)
            <a href="{{ route('projects.show', $project->id) }}" class="group rounded-xl border border-line bg-white p-4 transition-shadow hover:shadow-md cursor-pointer">
                <div class="flex h-28 items-center justify-center rounded-lg bg-navy-950/90 text-gold-400">
                    <x-icon name="projects" :size="40" />
                </div>
                <div class="mt-3 flex items-start justify-between gap-2">
                    <div>
                        <h2 class="text-[15px] font-semibold group-hover:text-primary">{{ $project->name }}</h2>
                        <p class="text-[12px] text-muted">{{ $project->city ?? '—' }} · {{ $project->code }}</p>
                    </div>
                    <span class="rounded-full px-2 py-0.5 text-[11px] font-medium {{ $project->status === 'active' ? 'bg-pastel-mint text-green-700' : 'bg-canvas text-muted' }}">{{ ucfirst($project->status) }}</span>
                </div>
                <div class="mt-2 flex gap-4 text-[12px] text-muted">
                    <span>{{ $project->units_count }} units</span>
                    <span>{{ $project->available_units }} available</span>
                    @if($project->rera_number)<span>RERA {{ $project->rera_number }}</span>@endif
                </div>
            </a>
        @empty
            <x-empty-state class="sm:col-span-2 xl:col-span-3" icon="projects" title="No projects yet" message="Create your first project, then generate towers, floors and units." />
        @endforelse
    </div>

    @if($showCreate)
        <div class="fixed inset-0 z-50 flex items-center justify-center px-3" role="dialog" aria-modal="true" aria-label="New project" @keydown.escape.window="$wire.set('showCreate', false)">
            <div class="fixed inset-0 bg-ink/50" wire:click="$set('showCreate', false)"></div>
            <form wire:submit="create" class="relative w-full max-w-md rounded-2xl bg-white p-6 shadow-xl">
                <h2 class="text-[17px] font-semibold">New project</h2>
                <div class="mt-4 space-y-3">
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="p-name">Project name</label>
                        <input id="p-name" wire:model="name" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('name') border-red-400 @enderror">
                        @error('name')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="p-code">Code (e.g. AST)</label>
                            <input id="p-code" wire:model="code" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px] @error('code') border-red-400 @enderror">
                            @error('code')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="mb-1 block text-[13px] font-medium" for="p-city">City</label>
                            <input id="p-city" wire:model="city" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        </div>
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="p-dev">Developer</label>
                        <input id="p-dev" wire:model="developer" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                    </div>
                    <div>
                        <label class="mb-1 block text-[13px] font-medium" for="p-rera">RERA registration (optional)</label>
                        <input id="p-rera" wire:model="reraNumber" class="min-h-[40px] w-full rounded-lg border border-line px-3 text-[13px]">
                        <p class="mt-1 text-[11px] text-muted">Recorded as declared; not verified by the system.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-1">
                        <button type="button" wire:click="$set('showCreate', false)" class="min-h-[40px] rounded-lg border border-line px-4 text-[13px] cursor-pointer">Cancel</button>
                        <button type="submit" wire:loading.attr="disabled" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white disabled:opacity-60 cursor-pointer">Create project</button>
                    </div>
                </div>
            </form>
        </div>
    @endif
</div>
