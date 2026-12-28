<?php

namespace App\Filament\Resources\Certificates;

use App\Filament\Resources\Certificates\Pages\ListCertificates;
use App\Filament\Resources\Certificates\Pages\ViewCertificate;
use App\Filament\Resources\Certificates\Schemas\CertificateInfolist;
use App\Models\Certificate;
use App\Services\CertificateService;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use UnitEnum;

class CertificateResource extends Resource
{
    protected static ?string $model = Certificate::class;

    protected static string|UnitEnum|null $navigationGroup = 'Ученичество';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedRectangleStack;

    protected static ?string $recordTitleAttribute = 'title';

    public static function infolist(Schema $schema): Schema
    {
        return CertificateInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('certificate_uuid')->label('UUID'),
                TextColumn::make('user.name')->label('Пользователь'),
                TextColumn::make('course.title')->label('Курс'),
                TextColumn::make('issued_at')->label('Выдан')->dateTime(),
            ])
            ->recordActions([
                ViewAction::make(),
                Action::make('regenerate')
                    ->label('Перегенерировать')
                    ->icon('heroicon-o-arrow-path')
                    ->requiresConfirmation()
                    ->action(function (Certificate $record) {
                        app(CertificateService::class)->generate($record);
                        Notification::make()
                            ->title('PDF перегенерирован')
                            ->success()
                            ->send();
                    }),
                Action::make('download')
                    ->label('Скачать')
                    ->icon('heroicon-o-arrow-down-tray')
                    ->url(fn (Certificate $record) => $record->pdf_url)
                    ->openUrlInNewTab()
                    ->visible(fn (Certificate $record) => (bool) $record->pdf_url),
            ])
            ->defaultSort('issued_at', 'desc');
    }

    public static function getRelations(): array
    {
        return [
            //
        ];
    }

    public static function getPages(): array
    {
        return [
            'index' => ListCertificates::route('/'),
            'view' => ViewCertificate::route('/{record}'),
        ];
    }
}
