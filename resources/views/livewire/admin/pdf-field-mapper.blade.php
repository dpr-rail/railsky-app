<div class="pdf-field-mapper">
    <style>
        .placeholder-badge {
            display: inline-block;
            padding: 4px 12px;
            margin: 4px;
            background: #3b82f6;
            color: white;
            border-radius: 9999px;
            font-size: 0.75rem;
            cursor: move;
            user-select: none;
            transition: all 0.2s;
        }

        .placeholder-badge:hover {
            background: #2563eb;
            transform: scale(1.05);
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        .placeholder-badge:active {
            cursor: grabbing;
        }

        .field-dropzone {
            min-height: 40px;
            padding: 8px;
            border: 2px dashed #d1d5db;
            border-radius: 8px;
            background: #f9fafb;
            transition: all 0.2s;
        }

        .field-dropzone.drag-over {
            border-color: #3b82f6;
            background: #eff6ff;
        }

        .field-dropzone .current-value {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            padding: 4px 12px;
            background: #10b981;
            color: white;
            border-radius: 6px;
            font-size: 0.875rem;
        }

        .field-dropzone .current-value .remove-btn {
            cursor: pointer;
            opacity: 0.8;
        }

        .field-dropzone .current-value .remove-btn:hover {
            opacity: 1;
        }

        .field-row {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 16px;
            margin-bottom: 12px;
            padding: 12px;
            background: white;
            border-radius: 8px;
            border: 1px solid #e5e7eb;
        }

        .field-name {
            font-weight: 600;
            color: #374151;
            display: flex;
            align-items: center;
        }

        .placeholder-category {
            margin-bottom: 16px;
        }

        .category-title {
            font-weight: 600;
            color: #1f2937;
            margin-bottom: 8px;
            font-size: 0.875rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .placeholder-grid {
            display: flex;
            flex-wrap: wrap;
            gap: 4px;
        }

        .json-output {
            background: #1f2937;
            color: #f3f4f6;
            padding: 16px;
            border-radius: 8px;
            font-family: 'Courier New', monospace;
            font-size: 0.875rem;
            overflow-x: auto;
            white-space: pre;
        }

        .action-buttons {
            display: flex;
            gap: 8px;
            margin-bottom: 16px;
        }

        .btn {
            padding: 8px 16px;
            border-radius: 6px;
            font-size: 0.875rem;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: none;
        }

        .btn-primary {
            background: #3b82f6;
            color: white;
        }

        .btn-primary:hover {
            background: #2563eb;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-secondary:hover {
            background: #4b5563;
        }

        .empty-state {
            text-align: center;
            padding: 48px;
            color: #6b7280;
        }

        .empty-state-icon {
            font-size: 48px;
            margin-bottom: 16px;
        }
    </style>

    @if(count($pdfFields) > 0)
        <div class="action-buttons">
            <button wire:click="autoSuggest" class="btn btn-primary">
                ✨ {{ __('railsky.admin.pdf_field_mapper.auto_suggest_button') }}
            </button>
            <button onclick="copyJsonToClipboard()" class="btn btn-secondary">
                📋 {{ __('railsky.admin.pdf_field_mapper.copy_json_button') }}
            </button>
        </div>

        <!-- Available Placeholders (Draggable) -->
        <div style="margin-bottom: 24px; padding: 16px; background: #f9fafb; border-radius: 8px;">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 16px; color: #1f2937;">
                🎯 {{ __('railsky.admin.pdf_field_mapper.available_placeholders_heading') }}
            </h3>

            @foreach($availablePlaceholders as $category => $placeholders)
                <div class="placeholder-category">
                    <div class="category-title">{{ ucfirst($category) }}</div>
                    <div class="placeholder-grid">
                        @foreach($placeholders as $key => $label)
                            <span
                                class="placeholder-badge"
                                draggable="true"
                                data-placeholder="{{ $category }}.{{ $key }}"
                                ondragstart="handleDragStart(event)"
                                title="{{ $label }}">
                                {{ $category }}.{{ $key }}
                            </span>
                        @endforeach
                    </div>
                </div>
            @endforeach
        </div>

        <!-- PDF Form Fields (Drop Zones) -->
        <div style="margin-bottom: 24px;">
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 16px; color: #1f2937;">
                📄 {{ __('railsky.admin.pdf_field_mapper.pdf_form_fields_heading', ['count' => count($pdfFields)]) }}
            </h3>

            @foreach($pdfFields as $fieldName)
                <div class="field-row">
                    <div class="field-name">
                        <span style="color: #6b7280; font-size: 0.75rem; margin-right: 8px;">#</span>
                        {{ $fieldName }}
                    </div>
                    <div
                        class="field-dropzone"
                        data-field-name="{{ $fieldName }}"
                        ondrop="handleDrop(event)"
                        ondragover="handleDragOver(event)"
                        ondragleave="handleDragLeave(event)">
                        @if(isset($fieldMapping[$fieldName]) && !empty($fieldMapping[$fieldName]) && $fieldMapping[$fieldName] !== '{{}}')
                            <div class="current-value">
                                <span>{{ $fieldMapping[$fieldName] }}</span>
                                <span class="remove-btn" wire:click="clearMapping('{{ $fieldName }}')">✕</span>
                            </div>
                        @else
                            <span style="color: #9ca3af; font-size: 0.875rem;">{{ __('railsky.admin.pdf_field_mapper.drop_placeholder_here') }}</span>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>

        <!-- JSON Output -->
        <div>
            <h3 style="font-size: 1.125rem; font-weight: 600; margin-bottom: 16px; color: #1f2937;">
                📝 {{ __('railsky.admin.pdf_field_mapper.json_mapping_heading') }}
            </h3>
            <div class="json-output" id="json-output">{{ $this->getJsonMapping() }}</div>
        </div>

        <script>
            let draggedPlaceholder = null;

            function handleDragStart(event) {
                draggedPlaceholder = event.target.dataset.placeholder;
                event.dataTransfer.effectAllowed = 'copy';
                event.target.style.opacity = '0.5';
            }

            function handleDragOver(event) {
                event.preventDefault();
                event.dataTransfer.dropEffect = 'copy';
                event.currentTarget.classList.add('drag-over');
            }

            function handleDragLeave(event) {
                event.currentTarget.classList.remove('drag-over');
            }

            function handleDrop(event) {
                event.preventDefault();
                event.currentTarget.classList.remove('drag-over');

                const fieldName = event.currentTarget.dataset.fieldName;
                const placeholder = '{{' + draggedPlaceholder + '}}';

                // Update via Livewire
                @this.call('updateMapping', fieldName, placeholder);

                // Reset dragged element opacity
                document.querySelectorAll('.placeholder-badge').forEach(el => {
                    el.style.opacity = '1';
                });
            }

            // Reset opacity when drag ends
            document.addEventListener('dragend', function(event) {
                document.querySelectorAll('.placeholder-badge').forEach(el => {
                    el.style.opacity = '1';
                });
            });

            function copyJsonToClipboard() {
                const jsonText = document.getElementById('json-output').textContent;
                navigator.clipboard.writeText(jsonText).then(() => {
                    alert({{ Js::from(__('railsky.admin.pdf_field_mapper.json_copied_alert')) }});
                }).catch(err => {
                    console.error('Fehler beim Kopieren:', err);
                });
            }

            // Listen for fieldMappingUpdated event to refresh JSON output
            Livewire.on('fieldMappingUpdated', () => {
                // JSON output will be automatically updated by Livewire
            });
        </script>

    @else
        <div class="empty-state">
            <div class="empty-state-icon">📄</div>
            <h3 style="font-size: 1.25rem; font-weight: 600; margin-bottom: 8px;">{{ __('railsky.admin.pdf_field_mapper.no_pdf_uploaded_title') }}</h3>
            <p>{{ __('railsky.admin.pdf_field_mapper.no_pdf_uploaded_body') }}</p>
        </div>
    @endif
</div>
