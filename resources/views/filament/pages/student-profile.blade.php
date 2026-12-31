<x-filament-panels::page>
    <dl class="la-ident">
        <div><dt>Matricule</dt><dd>{{ $this->record->student_number }}</dd></div>
        <div><dt>Classe</dt><dd>{{ $this->record->schoolClass->code }} ({{ $this->record->schoolClass->name }})</dd></div>
        @if ($this->record->email)
            <div><dt>E-mail</dt><dd>{{ $this->record->email }}</dd></div>
        @endif
    </dl>

    {{ $this->filtersForm }}

    <x-filament-widgets::widgets
        :columns="['default' => 1, 'lg' => 2]"
        :data="['filters' => $this->filters, 'record' => $this->record]"
        :widgets="$this->getWidgets()"
    />
</x-filament-panels::page>
