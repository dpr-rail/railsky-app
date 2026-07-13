<div class="space-y-4">
    @forelse($messages as $message)
        <div class="border rounded-lg p-4 {{ $message->id === $record->id ? 'bg-primary-50 border-primary-200' : 'bg-gray-50' }}">
            <div class="flex justify-between items-start mb-2">
                <div>
                    <span class="font-semibold text-sm">
                        {{ $message->report_type_name }}
                    </span>
                    <span class="text-xs text-gray-500 ml-2">
                        {{ $message->created_at->format('d.m.Y H:i') }}
                    </span>
                </div>
                <div>
                    <span class="inline-flex items-center rounded-md px-2 py-1 text-xs font-medium
                        {{ match($message->status) {
                            'sent' => 'bg-success-50 text-success-700 ring-1 ring-inset ring-success-600/20',
                            'failed' => 'bg-danger-50 text-danger-700 ring-1 ring-inset ring-danger-600/20',
                            'queued' => 'bg-warning-50 text-warning-700 ring-1 ring-inset ring-warning-600/20',
                            default => 'bg-gray-50 text-gray-700 ring-1 ring-inset ring-gray-600/20',
                        } }}">
                        {{ $message->status_name }}
                    </span>
                </div>
            </div>

            <div class="text-sm">
                <strong>{{ __('railsky.admin.authority_report.thread.subject_label') }}</strong> {{ $message->subject }}
            </div>

            @if($message->body)
                <div class="mt-2 text-sm text-gray-700">
                    {{ $message->body }}
                </div>
            @endif

            @if($message->notes)
                <div class="mt-2 text-sm text-gray-600 italic">
                    <strong>{{ __('railsky.admin.authority_report.thread.notes_label') }}</strong> {{ $message->notes }}
                </div>
            @endif

            @if($message->sent_at)
                <div class="mt-2 text-xs text-gray-500">
                    {{ __('railsky.admin.authority_report.thread.sent_by', ['date' => $message->sent_at->format('d.m.Y H:i'), 'user' => $message->sentByUser->name ?? __('railsky.admin.authority_report.thread.system_fallback')]) }}
                </div>
            @endif

            @if($message->pdf_path)
                <div class="mt-2">
                    <a href="{{ route('authority-report.download-pdf', $message) }}"
                       target="_blank"
                       class="text-xs text-primary-600 hover:text-primary-700 underline">
                        {{ __('railsky.admin.authority_report.thread.download_pdf_link') }}
                    </a>
                </div>
            @endif
        </div>
    @empty
        <div class="text-center text-gray-500 py-4">
            {{ __('railsky.admin.authority_report.thread.no_messages') }}
        </div>
    @endforelse
</div>
