@props(['value'])
<div>
    <p class="text-sm text-slate-care">Avance: {{ $value }} %</p>
    <div class="mt-1 h-2 rounded-full bg-line" role="progressbar" aria-label="Avance del curso" aria-valuenow="{{ $value }}" aria-valuemin="0" aria-valuemax="100">
        <div class="bar-fill h-2 rounded-full {{ $value === 100 ? 'bg-approved' : 'bg-brand' }}" style="width: {{ $value }}%"></div>
    </div>
</div>
