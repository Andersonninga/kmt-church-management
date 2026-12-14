@props(['status'])
{{-- Class names are written out in full so a compiled Tailwind build finds
     them; generating them in PHP would leave the pill unstyled. --}}
@php($classes = match ($status) {
    App\Enums\ApprovalStatus::Pending => 'bg-amber-100 text-amber-800',
    App\Enums\ApprovalStatus::Approved => 'bg-emerald-100 text-emerald-800',
    App\Enums\ApprovalStatus::Rejected => 'bg-rose-100 text-rose-800',
})
<span {{ $attributes->merge(['class' => 'inline-flex items-center rounded-full px-2 py-0.5 text-xs font-medium '.$classes]) }}>
    {{ $status->label() }}
</span>
