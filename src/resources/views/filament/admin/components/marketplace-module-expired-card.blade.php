@php
    $canReactivateByTenant = $item->subscription->canBeReactivatedByTenant();
    $canReactivateBySuperAdmin = $item->subscription->canBeReactivatedBySuperAdmin();
    $isReadOnly = $item->subscription->status === \App\Models\SubscriptionItem::STATUS_READ_ONLY;
    $isDeactivated = $item->subscription->status === \App\Models\SubscriptionItem::STATUS_DEACTIVATED;
    $isCancelled = $item->subscription->status === \App\Models\SubscriptionItem::STATUS_CANCELLED;
    $canDelete = in_array($item->subscription->status, [
        \App\Models\SubscriptionItem::STATUS_CANCELLED,
        \App\Models\SubscriptionItem::STATUS_EXPIRED,
        \App\Models\SubscriptionItem::STATUS_READ_ONLY,
        \App\Models\SubscriptionItem::STATUS_DEACTIVATED,
    ]);

    $statusColor = match($item->subscription->status) {
        \App\Models\SubscriptionItem::STATUS_EXPIRED, \App\Models\SubscriptionItem::STATUS_CANCELLED => '#f59e0b',
        \App\Models\SubscriptionItem::STATUS_READ_ONLY => '#ef4444',
        \App\Models\SubscriptionItem::STATUS_DEACTIVATED => '#6b7280',
        default => '#9ca3af'
    };

    $statusText = match($item->subscription->status) {
        \App\Models\SubscriptionItem::STATUS_EXPIRED => 'ABGELAUFEN',
        \App\Models\SubscriptionItem::STATUS_CANCELLED => 'BEENDET',
        \App\Models\SubscriptionItem::STATUS_READ_ONLY => 'NUR LESEZUGRIFF',
        \App\Models\SubscriptionItem::STATUS_DEACTIVATED => 'DEAKTIVIERT',
        default => 'INAKTIV'
    };
@endphp

<div style="background: white; border: 1px solid #e5e7eb; border-radius: 12px; overflow: hidden; box-shadow: 0 1px 3px rgba(0,0,0,0.1); opacity: 0.85;">
    {{-- Header with Status --}}
    <div style="background: linear-gradient(135deg, {{ $statusColor }} 0%, {{ $statusColor }}dd 100%); padding: 24px; color: white;">
        <div style="display: flex; justify-content: space-between; align-items: start; margin-bottom: 12px;">
            <span style="background: rgba(255,255,255,0.2); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600; text-transform: uppercase;">
                MODULE
            </span>
            <span style="background: rgba(255,255,255,0.3); padding: 4px 12px; border-radius: 12px; font-size: 11px; font-weight: 600;">
                {{ $statusText }}
            </span>
        </div>

        <h3 style="font-size: 24px; font-weight: 700; margin: 0 0 8px 0;">
            {{ $item->name }}
        </h3>

        <div style="font-size: 13px; opacity: 0.9; margin-top: 12px; display: flex; flex-direction: column; gap: 4px;">
            <div style="display: flex; justify-content: space-between;">
                <span>Laufzeit endete:</span>
                <strong>{{ $item->subscription->subscription_end->format('d.m.Y') }}</strong>
            </div>

            @if($isReadOnly)
                @php
                    $daysRemaining = $item->subscription->daysRemainingInReadOnlyPeriod();
                @endphp
                <div style="background: rgba(255,255,255,0.2); padding: 8px 12px; border-radius: 6px; margin-top: 8px;">
                    <div style="font-weight: 600; margin-bottom: 4px;">⏳ Lesezugriff aktiv</div>
                    <div style="font-size: 12px;">
                        Noch {{ $daysRemaining }} {{ $daysRemaining === 1 ? 'Tag' : 'Tage' }} bis zur Deaktivierung
                    </div>
                </div>
            @endif

            @if($isDeactivated)
                <div style="background: rgba(255,255,255,0.2); padding: 8px 12px; border-radius: 6px; margin-top: 8px;">
                    <div style="font-weight: 600; margin-bottom: 4px;">🔒 Zugriff deaktiviert</div>
                    <div style="font-size: 12px;">
                        Reaktivierung nur durch Super-Admin möglich
                    </div>
                </div>
            @endif
        </div>
    </div>

    {{-- Reactivation Section --}}
    <div style="padding: 24px;">
        @if($canReactivateByTenant)
            <div style="background: #fef3c7; padding: 16px; border-radius: 8px; border: 2px solid #f59e0b; margin-bottom: 16px;">
                <div style="font-size: 16px; font-weight: 700; color: #92400e; margin-bottom: 8px;">
                    💡 Reaktivierung möglich
                </div>
                <div style="font-size: 13px; color: #92400e; margin-bottom: 12px;">
                    Sie können das Modul noch {{ $daysRemaining ?? 0 }} {{ ($daysRemaining ?? 0) === 1 ? 'Tag' : 'Tage' }} lang selbst reaktivieren. Danach ist nur noch eine Reaktivierung durch den Super-Admin für 90 Tage möglich.
                </div>
            </div>

            <div style="display: flex; flex-direction: column; gap: 12px;">
                <button
                    wire:click="bookModuleWithFeatures('{{ $item->code }}', [], 1, false, 'yearly')"
                    style="width: 100%; background: linear-gradient(135deg, #10b981 0%, #059669 100%); color: white; padding: 16px 24px; border: none; border-radius: 8px; font-weight: 700; font-size: 18px; cursor: pointer; box-shadow: 0 4px 6px rgba(16, 185, 129, 0.3);"
                >
                    🎉 Jetzt reaktivieren (Jährlich)
                </button>

                <button
                    wire:click="bookModuleWithFeatures('{{ $item->code }}', [], 1, false, 'monthly')"
                    style="width: 100%; background: white; color: #374151; padding: 14px 24px; border: 2px solid #d1d5db; border-radius: 8px; font-weight: 600; font-size: 16px; cursor: pointer;"
                >
                    Reaktivieren (Monatlich)
                </button>
            </div>
        @elseif($canReactivateBySuperAdmin)
            <div style="background: #fee2e2; padding: 16px; border-radius: 8px; border: 2px solid #ef4444; text-align: center;">
                <div style="font-size: 16px; font-weight: 700; color: #991b1b; margin-bottom: 8px;">
                    🔒 Reaktivierung nur durch Super-Admin
                </div>
                <div style="font-size: 13px; color: #991b1b;">
                    Das Modul kann nur noch durch den Super-Admin reaktiviert werden.
                </div>
            </div>
        @else
            <div style="background: #f3f4f6; padding: 16px; border-radius: 8px; text-align: center;">
                <div style="font-size: 16px; font-weight: 700; color: #6b7280; margin-bottom: 8px;">
                    ❌ Reaktivierung nicht mehr möglich
                </div>
                <div style="font-size: 13px; color: #6b7280;">
                    Das Modul kann nicht mehr reaktiviert werden. Bitte kontaktieren Sie den Support.
                </div>
            </div>
        @endif

        {{-- Super-Delete Section --}}
        @if($canDelete && $item->item_type === \App\Models\BillableItem::TYPE_MODULE)
            <div style="margin-top: 24px; padding-top: 24px; border-top: 2px solid #fee2e2;">
                <div style="background: #fef2f2; padding: 16px; border-radius: 8px; border: 2px solid #fca5a5; margin-bottom: 12px;">
                    <div style="font-size: 14px; font-weight: 700; color: #991b1b; margin-bottom: 8px;">
                        ⚠️ Gefahrenzone: Daten-Löschung
                    </div>
                    <div style="font-size: 13px; color: #7f1d1d; line-height: 1.5;">
                        <strong>Achtung:</strong> Diese Aktion löscht <strong>ALLE</strong> Daten für dieses Modul unwiderruflich aus dem System.
                        <ul style="margin: 8px 0 0 0; padding-left: 20px;">
                            <li>Alle Mitarbeiterdaten, Qualifikationen, Untersuchungen</li>
                            <li>Alle Ereignisse, Überwachungen, Sperrungen</li>
                            <li>Alle Führerscheine, Zusatzbescheinigungen</li>
                            <li><strong>Diese Aktion kann NICHT rückgängig gemacht werden!</strong></li>
                        </ul>
                        <div style="margin-top: 8px; padding: 8px; background: #fee2e2; border-radius: 4px;">
                            📧 Sie erhalten nach der Löschung einen vollständigen Audit-Log per E-Mail.
                        </div>
                    </div>
                </div>

                <button
                    wire:click="superDeleteModuleData('{{ $item->code }}')"
                    wire:confirm="⚠️ ERSTE BESTÄTIGUNG ⚠️\n\nSie sind dabei, ALLE Daten für '{{ $item->name }}' unwiderruflich zu löschen!\n\nDies umfasst:\n- Alle Mitarbeiterdaten\n- Alle Qualifikationen & Untersuchungen\n- Alle Ereignisse & Überwachungen\n- Alle Führerscheine & Zusatzbescheinigungen\n\nDiese Aktion kann NICHT rückgängig gemacht werden!\n\nKlicken Sie auf 'Confirm' um fortzufahren."
                    wire:confirm-text="Confirm"
                    wire:confirm-button="Confirm"
                    wire:confirm-cancel-button="Cancel"
                    style="width: 100%; background: linear-gradient(135deg, #dc2626 0%, #991b1b 100%); color: white; padding: 14px 24px; border: none; border-radius: 8px; font-weight: 700; font-size: 15px; cursor: pointer; box-shadow: 0 4px 6px rgba(220, 38, 38, 0.4);"
                    onmouseover="this.style.transform='scale(0.98)'"
                    onmouseout="this.style.transform='scale(1)'"
                    onclick="if (!confirm('⚠️⚠️⚠️ ZWEITE BESTÄTIGUNG ⚠️⚠️⚠️\n\nLetzte Chance!\n\nSind Sie ABSOLUT SICHER, dass Sie ALLE Daten für \'{{ $item->name }}\' unwiderruflich löschen möchten?\n\nDIESE AKTION KANN NICHT RÜCKGÄNGIG GEMACHT WERDEN!\n\nGeben Sie zum Bestätigen bitte \'LÖSCHEN\' ein (ohne Anführungszeichen):')) { event.preventDefault(); return false; } var confirm_text = prompt('Bitte geben Sie LÖSCHEN ein (in Großbuchstaben):'); if (confirm_text !== 'LÖSCHEN') { alert('Falsche Eingabe. Löschvorgang abgebrochen.'); event.preventDefault(); return false; }"
                >
                    🗑️ Alle Daten unwiderruflich löschen
                </button>

                <div style="margin-top: 8px; text-align: center; font-size: 12px; color: #6b7280;">
                    Zweifache Bestätigung erforderlich
                </div>
            </div>
        @endif
    </div>
</div>
