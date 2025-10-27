@props(['title', 'value', 'color' => 'blue', 'icon' => 'chart-bar'])

<div
    class="from-{{ $color }}-500 to-{{ $color }}-700 rounded-xl bg-gradient-to-r p-6 text-white shadow-lg">
    <div class="flex items-center justify-between">
        <h5 class="text-sm font-medium">{{ $title }}</h5>
        <i class="fas fa-{{ $icon }} text-2xl opacity-80"></i>
    </div>
    <p class="mt-4 text-2xl font-bold">{{ $value }}</p>
</div>
