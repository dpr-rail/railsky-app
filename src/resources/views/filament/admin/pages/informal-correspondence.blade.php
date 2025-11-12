<x-filament-panels::page>
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Left column: Existing threads -->
        <div class="lg:col-span-1">
            <div class="bg-white rounded-lg shadow p-4">
                <h3 class="text-lg font-semibold mb-4">Bestehende Konversationen</h3>

                @php
                    $threads = $this->getExistingThreads();
                @endphp

                @if($threads->isEmpty())
                    <p class="text-sm text-gray-500 italic">Keine Konversationen vorhanden</p>
                @else
                    <div class="space-y-3">
                        @foreach($threads as $thread)
                            <div class="border rounded-lg p-3 hover:bg-gray-50 cursor-pointer transition"
                                 wire:click="$set('data.parent_id', {{ $thread->id }})">
                                <div class="flex justify-between items-start mb-1">
                                    <span class="text-xs font-mono text-gray-500">{{ $thread->thread_id }}</span>
                                    <span class="text-xs px-2 py-0.5 rounded-full
                                        {{ match($thread->status) {
                                            'sent' => 'bg-success-100 text-success-700',
                                            'failed' => 'bg-danger-100 text-danger-700',
                                            'queued' => 'bg-warning-100 text-warning-700',
                                            default => 'bg-gray-100 text-gray-700',
                                        } }}">
                                        {{ $thread->status_name }}
                                    </span>
                                </div>

                                <p class="text-sm font-medium text-gray-900 mb-1">{{ $thread->subject }}</p>

                                <div class="flex justify-between items-center text-xs text-gray-500">
                                    <span>{{ $thread->employee->full_name }}</span>
                                    <span>{{ $thread->created_at->format('d.m.Y') }}</span>
                                </div>

                                @if($thread->body)
                                    <p class="text-xs text-gray-600 mt-2 line-clamp-2">{{ Str::limit($thread->body, 100) }}</p>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>

            <div class="mt-4 bg-blue-50 border border-blue-200 rounded-lg p-4">
                <h4 class="text-sm font-semibold text-blue-900 mb-2">💡 Hinweis</h4>
                <p class="text-xs text-blue-800">
                    Wählen Sie einen Mitarbeiter aus, um bestehende Konversationen zu sehen.
                    Klicken Sie auf eine Konversation, um darauf zu antworten, oder lassen Sie das Feld "Antwort auf" leer, um eine neue Konversation zu starten.
                </p>
            </div>
        </div>

        <!-- Right column: Form -->
        <div class="lg:col-span-2">
            <form wire:submit="create">
                {{ $this->form }}

                <div class="mt-6 flex gap-3">
                    @foreach ($this->getFormActions() as $action)
                        {{ $action }}
                    @endforeach
                </div>
            </form>

            <x-filament-actions::modals />
        </div>
    </div>
</x-filament-panels::page>
