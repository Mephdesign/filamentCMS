<?php

namespace App\Filament\Resources\GalleryResource\Pages;

use App\Filament\Resources\GalleryResource;
use App\Services\SiteContext;
use Filament\Actions;
use Filament\Resources\Pages\EditRecord;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class EditGallery extends EditRecord
{
    protected static string $resource = GalleryResource::class;
    public static function getEloquentQuery(): Builder
    {
        return parent::getEloquentQuery()
            ->where('site_id', SiteContext::getCurrentSiteId());
    }
    protected function getHeaderActions(): array
    {
        return [
            Actions\DeleteAction::make()
                ->before(function ($record) {
                    // Usuwanie wszystkich wgranych zdjęć z pamięci dyskowej podczas kasowania galerii
                    if (is_array($record->images)) {
                        foreach ($record->images as $image) {
                            \Illuminate\Support\Facades\Storage::disk('public')->delete($image);
                        }
                    }
                }),
        ];
    }

    protected function getRedirectUrl(): string
    {
        return $this->getResource()::getUrl('index');
    }
    protected function mutateFormDataBeforeSave(array $data): array
    {
        Log::info('Gallery EDIT - before save', [
            'record_id' => $this->record->id,
            'user_id' => Auth::id(),
            'site_id' => $this->record->site_id,
            'base_path' => base_path(),
            'storage_root' => config('filesystems.disks.public.root'),
            'app_url' => config('app.url'),
            'images_old' => $this->record->images,
            'images_new' => $data['images'] ?? null,
        ]);

        return $data;
    }

    protected function afterSave(): void
    {
        Log::info('Gallery EDIT - after save', [
            'record_id' => $this->record->id,
            'images' => $this->record->fresh()->images,
        ]);
    }
}
