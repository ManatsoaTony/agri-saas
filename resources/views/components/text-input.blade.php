@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'rounded-xl border-gray-300 shadow-sm transition focus:border-green-700 focus:ring-green-700 disabled:cursor-not-allowed disabled:bg-gray-100 disabled:text-gray-500']) }}>
