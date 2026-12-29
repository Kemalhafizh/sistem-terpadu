@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'font-medium text-sm text-[#1E7E34] dark:text-[#32D74B]']) }}>
        {{ $status }}
    </div>
@endif
