<form method="GET" class="glass-panel mb-6 flex flex-wrap items-end gap-4 p-5">
    @if(isset($clients))
        <div class="min-w-[200px] flex-1">
            <label class="glass-label">Client</label>
            <select name="client_id" class="glass-select">
                <option value="">All parties</option>
                @foreach($clients as $client)
                    <option value="{{ $client->id }}" @selected($clientId == $client->id)>{{ $client->name }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if(!isset($fy))
        <div>
            <label class="glass-label">From</label>
            <input type="date" name="from" value="{{ $from ?? '' }}" class="glass-input">
        </div>
        <div>
            <label class="glass-label">To</label>
            <input type="date" name="to" value="{{ $to ?? '' }}" class="glass-input">
        </div>
    @endif
    @if(isset($fy))
        <div>
            <label class="glass-label">Financial year</label>
            <select name="fy" class="glass-select">
                @foreach($fyOptions as $label => $range)
                    <option value="{{ $label }}" @selected($fy === $label)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
    @endif
    @if(!isset($fy))
        <div class="min-w-[200px] flex-1">
            <label class="glass-label">Search</label>
            <input type="search" name="search" value="{{ $search ?? '' }}" placeholder="Search…" class="glass-input">
        </div>
    @endif
    <button type="submit" class="btn-primary">Apply</button>
    @if(request()->routeIs('reports.*'))
        <a href="{{ request()->fullUrlWithQuery(['export' => 'json']) }}" class="btn-secondary">Export JSON</a>
    @endif
</form>
