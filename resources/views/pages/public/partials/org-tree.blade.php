@props(['nodes', 'adminMode' => false])
<ul class="org-tree-list">
   @foreach ($nodes as $node)
      @php
         $position = $node['position'];
         $person = $node['person'];
         $appointment = $node['appointment'];
      @endphp
      <li class="org-tree-item" data-level="{{ $position->level }}">
         <div class="org-node card shadow-none border" @if ($adminMode) draggable="true" data-position-id="{{ $position->id }}" @endif>
            <div class="card-body p-2 text-center">
               @if ($person?->photo)
                  <img src="{{ asset('storage/'.$person->photo) }}" alt="{{ $person->display_name }}" class="rounded-circle mb-2" style="width:52px;height:52px;object-fit:cover;">
               @else
                  <div class="avatar mx-auto mb-2"><span class="avatar-initial rounded-circle bg-label-primary"><i class="ri-user-line"></i></span></div>
               @endif
               <div class="fw-semibold text-heading org-position-name">{{ $position->position_name }}</div>
               <div class="text-muted org-person-name">{{ $person?->display_name ?? 'Belum terverifikasi' }}</div>
               @if ($appointment)
                  <div class="small text-muted">{{ $appointment->start_date?->format('d M Y') }} — {{ $appointment->end_date?->format('d M Y') ?? 'Sekarang' }}</div>
               @endif
               @if ($adminMode)
                  <div class="d-flex justify-content-center gap-1 mt-2">
                     <a href="{{ route('organization-positions.edit', $position) }}" class="btn btn-xs btn-outline-primary">Edit</a>
                     <a href="{{ route('organization-positions.create', ['parent_id' => $position->id, 'organization_period_id' => $position->organization_period_id]) }}" class="btn btn-xs btn-outline-secondary">+ Bawahan</a>
                  </div>
               @endif
            </div>
         </div>
         @if (!empty($node['children']))
            <ul class="org-tree-list org-children">
               @include('pages.public.partials.org-tree', ['nodes' => $node['children'], 'adminMode' => $adminMode])
            </ul>
         @endif
      </li>
   @endforeach
</ul>

<style>
   .org-chart-viewport { overflow: auto; background: #f8f9fb; border: 1px solid #e5e7eb; border-radius: .5rem; padding: 1rem; }
   .org-chart-canvas { transform-origin: 0 0; display: inline-block; min-width: 100%; }
   .org-tree-list { display: flex; justify-content: center; gap: .75rem; list-style: none; margin: 0; padding: 0; }
   .org-tree-item { display: flex; flex-direction: column; align-items: center; position: relative; padding-top: 1.25rem; }
   .org-tree-item::before { content: ''; position: absolute; top: 0; left: 50%; width: 1px; height: 1.25rem; background: #b6b9c4; }
   .org-tree-list > .org-tree-item::before { display: none; }
   .org-tree-list > .org-tree-item:first-child::before,
   .org-tree-list > .org-tree-item:last-child::before { display: none; }
   .org-children { position: relative; margin-top: 1.25rem; }
   .org-children::before { content: ''; position: absolute; top: -1.25rem; left: 50%; width: 1px; height: 1.25rem; background: #b6b9c4; }
   .org-node { width: 190px; background: #fff; }
   .org-node.drag-over { outline: 2px dashed #696cff; outline-offset: 2px; }
   .org-search-hidden { opacity: .18; }
   .org-collapsed > .org-children { display: none; }
   @media print { .org-chart-controls { display: none !important; } .org-chart-viewport { overflow: visible; border: 0; } }
</style>
