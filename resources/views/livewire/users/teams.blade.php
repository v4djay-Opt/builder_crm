<div>
    <x-page-header title="Teams" subtitle="Group memberships for scoped assignment and manager visibility.">
        <a href="{{ route('users.index') }}" class="min-h-[40px] rounded-lg border border-line bg-white px-4 py-2 text-[13px] font-medium hover:bg-canvas">← Users</a>
    </x-page-header>

    <form wire:submit="createTeam" class="mt-4 flex max-w-md gap-2">
        <label class="sr-only" for="team-name">New team name</label>
        <input id="team-name" wire:model="newTeamName" placeholder="e.g. North Sales" class="min-h-[40px] flex-1 rounded-lg border border-line px-3 text-[13px]">
        <button type="submit" class="min-h-[40px] rounded-lg bg-primary px-4 text-[13px] font-semibold text-white cursor-pointer">Create</button>
    </form>
    @error('newTeamName')<p class="mt-1 text-[12px] text-red-600">{{ $message }}</p>@enderror

    <div class="mt-4 grid gap-4 md:grid-cols-2">
        @forelse($teams as $team)
            <div class="rounded-xl border border-line bg-white p-4">
                <h2 class="text-[15px] font-semibold">{{ $team->name }}</h2>
                <p class="text-[12px] text-muted">{{ $team->members->count() }} members</p>
                <ul class="mt-3 space-y-1">
                    @foreach($memberships as $membership)
                        @php $in = $team->members->contains('id', $membership->id); @endphp
                        <li>
                            <button type="button" wire:click="toggleMember('{{ $team->id }}', '{{ $membership->id }}')"
                                    class="flex min-h-[40px] w-full items-center justify-between rounded-lg px-3 text-left text-[13px] cursor-pointer {{ $in ? 'bg-pastel-blue text-primary' : 'hover:bg-canvas' }}"
                                    aria-pressed="{{ $in ? 'true' : 'false' }}">
                                <span>{{ $membership->user->name }} <span class="text-[11px] text-muted">{{ $membership->user->email }}</span></span>
                                @if($in)<x-icon name="check" :size="15" />@endif
                            </button>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <x-empty-state class="md:col-span-2" icon="users-cog" title="No teams yet" message="Create a team to group sales members for scoped assignment and visibility." />
        @endforelse
    </div>
</div>
