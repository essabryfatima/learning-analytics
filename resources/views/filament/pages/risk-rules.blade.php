<x-filament-panels::page>
    @if ($impact)
        <x-filament::section heading="Impact des règles modifiées" description="Simulation sur les données actuelles ; rien n'est encore enregistré">
            <dl class="la-impact">
                @foreach (\App\Enums\RiskLevel::cases() as $level)
                    @php($row = $impact[$level->value])
                    @php($diff = $row['after'] - $row['before'])
                    <div>
                        <dt>{{ $level->getLabel() }}</dt>
                        <dd>{{ $row['after'] }} <span>{{ $diff === 0 ? 'sans changement' : sprintf('%+d', $diff).' (actuel : '.$row['before'].')' }}</span></dd>
                    </div>
                @endforeach
            </dl>
        </x-filament::section>
    @endif

    <form wire:submit.prevent>
        {{ $this->form }}
    </form>
</x-filament-panels::page>
