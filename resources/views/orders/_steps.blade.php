{{-- Where the customer is in the checkout: 1 details → 2 check & pay → 3 done --}}
<ol class="steps" aria-label="Checkout steps">
    @foreach ([1 => 'Your details', 2 => 'Check & pay', 3 => 'Access'] as $nr => $label)
        <li class="{{ $nr < $step ? 'done' : ($nr === $step ? 'current' : '') }}" @if ($nr === $step) aria-current="step" @endif>
            <span class="dot">{{ $nr < $step ? '✓' : $nr }}</span>{{ $label }}
        </li>
    @endforeach
</ol>
