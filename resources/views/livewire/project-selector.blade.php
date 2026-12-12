<div class="hidden md:block">
    @if(count($projects) > 0)
        <label class="sr-only" for="global-project-filter">Project filter</label>
        <select id="global-project-filter" wire:model.live="selected"
                class="min-h-[40px] w-44 rounded-lg border border-line bg-white px-3 text-[13px] font-medium text-ink focus:border-primary cursor-pointer">
            <option value="">All Projects</option>
            @foreach($projects as $project)
                <option value="{{ $project->id }}">{{ $project->name }}</option>
            @endforeach
        </select>
    @endif
</div>
