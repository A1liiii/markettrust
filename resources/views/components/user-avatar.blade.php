@props([
    'user' => null,
    'username' => null,
    'avatarUrl' => null,
    'size' => 'w-10 h-10',
    'shape' => 'rounded-full',
    'textSize' => 'text-sm',
    'fontWeight' => 'font-bold',
    'fallback' => 'U',
    'imgClass' => '',
    'fallbackClass' => '',
])

@php
    $resolvedUsername = $username ?? $user?->username;
    $resolvedAvatarUrl = $avatarUrl ?? $user?->avatar_url;
    $initial = \App\Models\User::resolveAvatarInitial($resolvedUsername, $fallback);
    $color = \App\Models\User::resolveAvatarColor($resolvedUsername, $fallback);
    $altText = $resolvedUsername ?: 'Pengguna';
    $sharedClasses = trim("{$size} {$shape} shrink-0");
@endphp

@if (! empty($resolvedAvatarUrl))
    <img
        src="{{ $resolvedAvatarUrl }}"
        alt="{{ $altText }}"
        {{ $attributes->merge(['class' => trim("{$sharedClasses} object-cover {$imgClass}")]) }}
        onerror="this.classList.add('hidden'); if (this.nextElementSibling) { this.nextElementSibling.classList.remove('hidden'); this.nextElementSibling.classList.add('flex'); }"
    >
    <div
        {{ $attributes->except('id')->merge(['class' => trim("hidden {$sharedClasses} text-white items-center justify-center select-none {$textSize} {$fontWeight} {$fallbackClass}")]) }}
        style="{{ $color['style'] }}"
        data-avatar-default="true"
        data-avatar-initial="{{ $initial }}"
        data-avatar-color="{{ $color['name'] }}"
        role="img"
        aria-label="Avatar {{ $altText }}"
    >
        {{ $initial }}
    </div>
@else
    <div
        {{ $attributes->merge(['class' => trim("flex {$sharedClasses} text-white items-center justify-center select-none {$textSize} {$fontWeight} {$fallbackClass}")]) }}
        style="{{ $color['style'] }}"
        data-avatar-default="true"
        data-avatar-initial="{{ $initial }}"
        data-avatar-color="{{ $color['name'] }}"
        role="img"
        aria-label="Avatar {{ $altText }}"
    >
        {{ $initial }}
    </div>
@endif
