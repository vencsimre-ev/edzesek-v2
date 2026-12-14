@props(['balance'])

<section class="rounded border border-success bg-success-subtle p-3 p-md-4 mb-4" aria-label="Felhasználható alkalmak">
    <div class="d-flex flex-wrap gap-4">
        <div><span class="d-block text-secondary">Felhasználható</span><strong class="fs-2 text-success">{{ $balance['available'] }} alkalom</strong></div>
        <div><span class="d-block text-secondary">Felhasznált</span><strong class="fs-4">{{ $balance['used'] }} alkalom</strong></div>
        @if($balance['reserved'] > 0)
            <div><span class="d-block text-secondary">Előre befizetett edzésre félretéve</span><strong class="fs-4">{{ $balance['reserved'] }} alkalom</strong></div>
        @endif
        @if($balance['unsettled'] > 0)
            <div><span class="d-block text-danger">Rendezetlen</span><strong class="fs-4 text-danger">{{ $balance['unsettled'] }} alkalom</strong></div>
        @endif
    </div>
    <p class="small text-secondary mb-0 mt-3">Minden megtartott edzésen egy alkalmat számolunk el az aktív résztvevőknek.</p>
</section>
