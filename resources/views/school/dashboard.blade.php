@extends('school.layouts.app')
@section('title', 'Dashboard')
@section('content')
<div class="dashboard-heading">
    <div><h1>Good {{ now()->hour < 12 ? 'Morning' : (now()->hour < 17 ? 'Afternoon' : 'Evening') }}, {{ str(auth()->user()->name)->before(' ') }}</h1><p>Here is what is happening at {{ $school->name }} today.</p></div>
    <a class="btn btn-primary" href="{{ route('school.tickets.create', $school->slug) }}"><i class="bi bi-plus-lg"></i> New Ticket</a>
</div>
<div class="stats-grid">@foreach($stats as $stat)<article class="stat-card"><span class="stat-icon {{ $stat['tone'] }}"><i class="bi {{ $stat['icon'] }}"></i></span><div><small>{{ $stat['label'] }}</small><strong>{{ $stat['value'] }}</strong><em>{{ $totalTickets ? 'Live school data' : 'Ready for first ticket' }}</em></div></article>@endforeach</div>
<div class="dashboard-grid">
    <section class="panel ticket-overview"><div class="panel-title"><div><h2>Tickets Overview</h2><p>Current workload by status</p></div><span class="badge text-bg-light">Live</span></div>
        @php $statusBars=['new'=>'New','assigned'=>'Assigned','in_progress'=>'In Progress','waiting_for_response'=>'Waiting','resolved'=>'Resolved','closed'=>'Closed']; $maxStatus=max(1,(int)collect($statusBars)->keys()->max(fn($key)=>(int)($statusCounts[$key]??0))); @endphp
        <div class="status-bars">@foreach($statusBars as $key=>$label)@php $count=(int)($statusCounts[$key]??0); @endphp<div class="status-row"><span>{{ $label }}</span><div><i style="width:{{ ($count/$maxStatus)*100 }}%"></i></div><strong>{{ $count }}</strong></div>@endforeach</div>
    </section>
    <section class="panel category-panel"><div class="panel-title"><div><h2>Tickets by Category</h2><p>Top issue areas</p></div></div>
        @if($categoryCounts->isEmpty())<div class="empty-mini"><i class="bi bi-pie-chart"></i><p>Category insights will appear after tickets are created.</p></div>@else<div class="category-donut"><strong>{{ $totalTickets }}</strong><small>Total</small></div><div class="category-list">@foreach($categoryCounts as $category)<div><span>{{ $category->name }}</span><strong>{{ $category->aggregate }}</strong></div>@endforeach</div>@endif
    </section>
    <section class="panel quick-panel" id="quick-actions"><div class="panel-title"><div><h2>Quick Actions</h2><p>Start a school workflow</p></div></div><div class="quick-grid">
        @foreach([['bi-shield-exclamation','Report Grievance','red','grievance'],['bi-tools','Request Help','blue','helpdesk'],['bi-exclamation-diamond','Report Incident','purple','incident'],['bi-lightbulb','Suggest Something','green','suggestion'],['bi-star','Appreciate Staff','orange','appreciation'],['bi-bag','Lost & Found','teal','lost_and_found']] as [$icon,$label,$tone,$type])<a href="{{ route('school.tickets.create', [$school->slug, 'type'=>$type]) }}"><span class="{{ $tone }}"><i class="bi {{ $icon }}"></i></span>{{ $label }}</a>@endforeach
    </div></section>
    <section class="panel recent-panel"><div class="panel-title"><div><h2>Recent Tickets</h2><p>Latest requests across your school</p></div><a href="{{ route('school.tickets.index', $school->slug) }}">View All</a></div>
        @if($recentTickets->isEmpty())<div class="dashboard-empty"><i class="bi bi-ticket-detailed"></i><h3>No tickets yet</h3><p>Create the first ticket to start tracking school requests and concerns.</p><a class="btn btn-primary" href="{{ route('school.tickets.create', $school->slug) }}">Create First Ticket</a></div>
        @else<div class="table-responsive"><table class="table align-middle"><thead><tr><th>Ticket ID</th><th>Subject</th><th>Category</th><th>Priority</th><th>Status</th><th>Assigned To</th></tr></thead><tbody>@foreach($recentTickets as $ticket)<tr><td><a class="fw-bold text-decoration-none" href="{{ route('school.tickets.show', [$school->slug, $ticket->public_id]) }}">{{ $ticket->ticket_number }}</a></td><td>{{ $ticket->subject }}<small>By {{ $ticket->requester->name }}</small></td><td><span class="soft-badge">{{ $ticket->category->name }}</span></td><td><span class="priority priority-{{ $ticket->priority->value }}">{{ ucfirst($ticket->priority->value) }}</span></td><td><span class="status status-{{ $ticket->status->value }}">{{ str($ticket->status->value)->replace('_',' ')->title() }}</span></td><td>{{ $ticket->assignee?->name ?? 'Unassigned' }}</td></tr>@endforeach</tbody></table></div>@endif
    </section>
    <section class="panel activity-panel"><div class="panel-title"><div><h2>Recent Activity</h2><p>Latest updates</p></div></div>@forelse($recentTickets->take(5) as $ticket)<div class="activity-item"><span><i class="bi bi-ticket"></i></span><div><strong>{{ $ticket->subject }}</strong><small>{{ str($ticket->status->value)->replace('_',' ')->title() }} &middot; {{ $ticket->created_at->diffForHumans() }}</small></div></div>@empty<div class="empty-mini"><i class="bi bi-activity"></i><p>Activity appears here as your team works on tickets.</p></div>@endforelse</section>
</div>
@endsection
