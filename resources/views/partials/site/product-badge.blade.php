@props(['product'])
@foreach ($product->badges() as $badge)
    <span class="badge {{ $badge['class'] }}">{{ $badge['label'] }}</span>
@endforeach
