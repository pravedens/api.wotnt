<?php

namespace App\Filament\Resources\Certificates\Schemas;

use Filament\Schemas\Schema;
use Filament\Infolists\Components\TextEntry;

class CertificateInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('certificate_uuid')
                    ->label('UUID'),

                TextEntry::make('user.full_name')
                    ->label('Пользователь')
                    ->placeholder('—'),

                TextEntry::make('user.email')
                    ->label('Email')
                    ->placeholder('—'),

                TextEntry::make('course.title')
                    ->label('Курс')
                    ->placeholder('—'),

                TextEntry::make('issued_at')
                    ->label('Выдан')
                    ->dateTime(),

                TextEntry::make('pdf_url')
                    ->label('PDF')
                    ->formatStateUsing(fn ($state) => $state ? 'Скачать PDF' : 'Не сгенерирован')
                    ->url(fn ($record) => $record->pdf_url, shouldOpenInNewTab: true)
                    ->color(fn ($state) => $state ? 'primary' : 'gray'),
            ]);
    }
}
