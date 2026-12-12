<?php

namespace App\Filament\Admin\Resources\ExamTypeResource\Schemas;

use Filament\Forms;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

/**
 * Shared field definitions for App\Models\ExamCertificateLayout, used both by
 * CertificateLayoutsRelationManager (nested under an exam type) and by the
 * global "Bescheinigungslayouts" settings table, so both stay in sync.
 */
class ExamCertificateLayoutForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema->components(self::fields());
    }

    /**
     * @return array<int, Component>
     */
    public static function fields(): array
    {
        return [
            Section::make(__('railsky.sections.basic_information'))
                ->schema([
                    Forms\Components\TextInput::make('name')
                        ->required()
                        ->maxLength(255)
                        ->label(t('railsky.training.labels.layout_name')),

                    Forms\Components\Textarea::make('description')
                        ->rows(2)
                        ->label(t('railsky.labels.description')),
                ]),

            Section::make(__('railsky.training.sections.competency_display_configuration'))
                ->description(t('railsky.training.help.competency_config_description'))
                ->schema([
                    Forms\Components\Toggle::make('competency_display_config.show_competencies')
                        ->label(t('railsky.training.labels.show_competencies'))
                        ->default(true)
                        ->live()
                        ->helperText(t('railsky.training.help.show_competencies_help')),

                    Forms\Components\Select::make('competency_display_config.display_style')
                        ->label(t('railsky.training.labels.display_style'))
                        ->options([
                            'list' => __('railsky.training.options.display_style.list'),
                            'table' => __('railsky.training.options.display_style.table'),
                            'grouped' => __('railsky.training.options.display_style.grouped'),
                        ])
                        ->default('list')
                        ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                    Forms\Components\TextInput::make('competency_display_config.competency_section_title')
                        ->label(t('railsky.training.labels.section_title'))
                        ->default('Nachgewiesene Kompetenzen')
                        ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                    Grid::make(3)
                        ->schema([
                            Forms\Components\Toggle::make('competency_display_config.show_assessment_date')
                                ->label(t('railsky.training.labels.show_assessment_date'))
                                ->default(true),

                            Forms\Components\Toggle::make('competency_display_config.show_examiner_name')
                                ->label(t('railsky.training.labels.show_examiner_name'))
                                ->default(false),

                            Forms\Components\Toggle::make('competency_display_config.show_pass_fail_status')
                                ->label(t('railsky.training.labels.show_pass_fail_status'))
                                ->default(true),
                        ])
                        ->visible(fn (Get $get) => $get('competency_display_config.show_competencies')),

                    Forms\Components\Toggle::make('competency_display_config.group_by_exam_part')
                        ->label(t('railsky.training.labels.group_by_exam_part'))
                        ->default(false)
                        ->helperText(t('railsky.training.help.group_by_exam_part_help'))
                        ->visible(fn (Get $get) => $get('competency_display_config.show_competencies') && $get('competency_display_config.display_style') === 'grouped'),
                ]),

            Section::make(__('railsky.training.sections.header_footer'))
                ->schema([
                    Forms\Components\RichEditor::make('header_html')
                        ->label(t('railsky.training.labels.header_html'))
                        ->helperText(t('railsky.training.help.header_html_help')),

                    Forms\Components\RichEditor::make('footer_html')
                        ->label(t('railsky.training.labels.footer_html'))
                        ->helperText(t('railsky.training.help.footer_html_help')),
                ])
                ->collapsed(),

            Section::make(__('railsky.training.sections.layout_configuration'))
                ->schema([
                    Forms\Components\KeyValue::make('layout_config')
                        ->label(t('railsky.training.labels.style_configuration'))
                        ->helperText(t('railsky.training.help.layout_style_config_help'))
                        ->addActionLabel(__('railsky.training.actions.add_style_property'))
                        ->keyLabel(__('railsky.training.labels.css_property'))
                        ->valueLabel(__('railsky.training.labels.css_value'))
                        ->default([
                            'header_style' => 'text-align: center; padding: 20px;',
                            'footer_style' => 'text-align: center; padding: 10px; font-size: 12px;',
                            'competency_list_style' => 'list-style-type: none; padding: 0;',
                        ]),
                ])
                ->collapsed(),

            Forms\Components\Toggle::make('is_active')
                ->default(true)
                ->label(t('railsky.labels.active')),
        ];
    }
}
