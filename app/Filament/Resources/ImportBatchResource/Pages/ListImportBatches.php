<?php

namespace App\Filament\Resources\ImportBatchResource\Pages;

use App\Enums\ImportStatus;
use App\Enums\ImportType;
use App\Filament\Resources\ImportBatchResource;
use App\Services\Import\CsvImportService;
use Filament\Actions\Action;
use Filament\Actions\ActionGroup;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Forms\Get;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ListImportBatches extends ListRecords
{
    protected static string $resource = ImportBatchResource::class;

    protected function getHeaderActions(): array
    {
        return [
            ActionGroup::make(array_map(
                fn (ImportType $type) => Action::make('template_'.$type->value)
                    ->label($type->getLabel())
                    ->action(fn () => $this->template($type)),
                $this->allowedTypes(),
            ))->label('Modèles CSV')->icon('heroicon-m-document-arrow-down')->color('gray')->button(),
            Action::make('import')
                ->label('Importer un CSV')
                ->icon('heroicon-m-arrow-up-tray')
                ->modalSubmitActionLabel('Importer')
                ->form([
                    Select::make('type')->label('Type de données')->required()->live()
                        ->options(collect($this->allowedTypes())->mapWithKeys(fn (ImportType $t) => [$t->value => $t->getLabel()])),
                    Placeholder::make('columns')->label('Colonnes attendues')
                        ->visible(fn (Get $get) => filled($get('type')))
                        ->content(fn (Get $get) => $this->columnsHelp(ImportType::tryFrom((string) $get('type')))),
                    FileUpload::make('file')->label('Fichier CSV')->required()->storeFiles(false)->maxSize(5120)
                        ->acceptedFileTypes(['text/csv', 'text/plain', 'application/csv', 'application/vnd.ms-excel'])
                        ->helperText('5 Mo et 20 000 lignes maximum. Séparateur et encodage détectés automatiquement.'),
                    Toggle::make('dry_run')->label('Simuler sans enregistrer')
                        ->helperText('Contrôle toutes les lignes et affiche les erreurs, sans modifier les données.'),
                    Toggle::make('evaluate')->label("Évaluer le risque après l'import")->default(true)
                        ->helperText("À désactiver si d'autres fichiers doivent suivre."),
                ])
                ->action(fn (array $data) => $this->runImport($data)),
        ];
    }

    private function runImport(array $data): void
    {
        /** @var TemporaryUploadedFile $file */
        $file = $data['file'];
        $batch = app(CsvImportService::class)->import(
            auth()->user(), ImportType::from($data['type']), $file->getRealPath(),
            $file->getClientOriginalName(), (bool) $data['dry_run'], (bool) $data['evaluate'],
        );
        $file->delete();

        $notification = Notification::make()
            ->title($batch->status->getLabel())
            ->body($batch->status === ImportStatus::Failed && $batch->total_rows === 0 ? $batch->message
                : "Lignes créées : {$batch->created_rows}. Mises à jour : {$batch->updated_rows}. Rejetées : {$batch->failed_rows}.");

        match ($batch->status) {
            ImportStatus::Failed => $notification->danger(),
            ImportStatus::Partial => $notification->warning(),
            default => $notification->success(),
        };

        $notification->send();
        $this->redirect(ImportBatchResource::getUrl('view', ['record' => $batch]));
    }

    private function template(ImportType $type): StreamedResponse
    {
        $class = CsvImportService::importerClass($type);

        return response()->streamDownload(function () use ($class) {
            echo "\u{FEFF}"; // Excel reconnaît ainsi l'UTF-8.
            $output = fopen('php://output', 'w');

            foreach ([array_keys($class::columns()), ...$class::examples()] as $row) {
                fputcsv($output, $row, ';', '"', '');
            }
        }, "modele-{$type->value}.csv", ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function columnsHelp(?ImportType $type): string
    {
        if ($type === null) {
            return '';
        }

        $columns = CsvImportService::importerClass($type)::columns();

        return implode(', ', array_map(
            fn (string $name, bool $required) => $required ? $name : "{$name} (facultatif)",
            array_keys($columns), $columns,
        ));
    }

    /** @return list<ImportType> */
    private function allowedTypes(): array
    {
        return array_values(array_filter(
            ImportType::cases(),
            fn (ImportType $t) => auth()->user()->isResponsable() || ! $t->responsableOnly(),
        ));
    }
}
