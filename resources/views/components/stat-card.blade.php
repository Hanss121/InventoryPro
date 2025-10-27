@props([
    'title' => '',
    'value' => '',
    'color' => 'gray', // default warna jika tidak dikirim
])

<div @class([
    'rounded-2xl shadow p-5 text-white transition transform hover:scale-105',
    'bg-green-500' => $color === 'green',
    'bg-blue-500' => $color === 'blue',
    'bg-red-500' => $color === 'red',
    'bg-indigo-500' => $color === 'indigo',
    'bg-purple-500' => $color === 'purple',
    'bg-gray-500' => $color === 'gray',
])>
    <h4 class="text-sm font-medium">{{ $title }}</h4>
    <p class="text-2xl font-bold">{{ $value }}</p>
</div>
