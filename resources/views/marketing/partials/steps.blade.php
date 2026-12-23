{{-- $title, $steps: [[t, d], …] --}}
<section class="ss-mk-section">
    <h2 class="ss-mk-h2">{{ $title }}</h2>
    <ol class="ss-mk-steps">
        @foreach ($steps as $i => $s)
            <li>
                <span class="ss-mk-num">{{ $i + 1 }}</span>
                <div>
                    <h3 class="ss-mk-h3">{{ $s['t'] }}</h3>
                    <p>{{ $s['d'] }}</p>
                </div>
            </li>
        @endforeach
    </ol>
</section>
