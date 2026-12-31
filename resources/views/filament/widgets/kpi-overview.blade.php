<x-filament-widgets::widget>
    <section class="la-hero">
        <div class="la-hero-principal">
            <b data-compter>{{ $high['value'] }}</b>
            <div>
                <h2><x-heroicon-m-exclamation-triangle /> Risque élevé</h2>
                <p>{{ $high['detail'] }}</p>
            </div>
        </div>
        <div class="la-hero-autres">
            @foreach ($others as $item)
                <div class="la-{{ $item['color'] }}">
                    <x-filament::icon :icon="$item['icon']" />
                    <p><b data-compter>{{ $item['value'] }}</b> <strong>{{ $item['label'] }}</strong><br>{{ $item['detail'] }}</p>
                </div>
            @endforeach
        </div>
        <div class="la-anneaux">
            @foreach ($rings as $ring)
                <div class="la-anneau la-{{ $ring['color'] }}">
                    <div style="--part:{{ $ring['part'] }}">
                        <svg viewBox="0 0 120 120" aria-hidden="true">
                            <circle cx="60" cy="60" r="52" pathLength="100" />
                            <circle cx="60" cy="60" r="52" pathLength="100" class="la-arc" />
                        </svg>
                        <b data-compter>{{ $ring['value'] }}</b>
                    </div>
                    <strong>{{ $ring['label'] }}</strong>
                    <small>{{ $ring['detail'] }}</small>
                </div>
            @endforeach
        </div>
    </section>
</x-filament-widgets::widget>
