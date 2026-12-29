<?php

namespace App\Filament\Resources\FaqTestimonials\Tables;

use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class FaqTestimonialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order', 'asc')
            ->columns([
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'testimonial' ? 'Testimoni' : 'FAQ')
                    ->color(fn (string $state): string => $state === 'testimonial' ? 'success' : 'info')
                    ->sortable(),
                TextColumn::make('title_or_author')
                    ->label('Pertanyaan / Nama')
                    ->limit(50)
                    ->searchable(),
                TextColumn::make('rating')
                    ->label('Rating')
                    ->formatStateUsing(fn (mixed $state): string => $state !== null ? $state.'/5' : '-')
                    ->placeholder('-'),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                IconColumn::make('is_published')
                    ->label('Tayang')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'faq' => 'FAQ',
                        'testimonial' => 'Testimoni',
                    ]),
                TernaryFilter::make('is_published')
                    ->label('Status Tayang'),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ]);
    }
}
