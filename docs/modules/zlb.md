# ZLB (Zugleitbetrieb)

Feature code: `inf_train_control` (under `infrastructure_module`).

Train-control-by-phone workflow: dispatchers issue commands (Zugmeldebuch entries)
covering sections a–f, verified via an SMS PIN sent to the train driver, who confirms
via a public (no-login) page at `/zlb/befehl`. Includes a Fernsprechbuch (telephone log)
page and PDF export of both books and individual commands.

## Setting it up

1. **Enable the feature.** Administration → Settings → Module & Features:
   `infrastructure_module` must be on, then toggle `inf_train_control` underneath it.
2. **Create a line first.** ZLB configuration is always tied to an `InfLine` — create
   one under Settings → Infrastructure → Streckennetz if you haven't already (see
   [`infrastructure.md`](infrastructure.md)).
3. **Create a ZLB configuration.** Settings → Infrastructure → Zugleitbetrieb (ZLB) →
   *ZLB-Konfigurationen*: name, the line it belongs to, and the Zugleiter-Standort
   (dispatcher location). Set it active.
4. **Add station configs.** From the configuration's own page, add each station
   (`InfElement`) that's part of this ZLB section in order (sort order), with the
   section operation mode to the next station. This defines what the Zugmeldebuch
   entries and command sections a–f actually cover.
5. **Configure the SMS provider.** Settings → Infrastructure → Zugleitbetrieb (ZLB) →
   the SMS settings card at the bottom of that section. Pick a provider (Twilio, Vonage,
   sipgate, seven.io, or a Yeastar TG100 gateway for on-prem SIM-based sending), fill in
   its credentials, and set the PIN length (4–8 digits, default 6) and PIN validity
   (5–60 minutes, default 15). Use the **Test-SMS senden** button to confirm delivery
   before relying on it operationally — it uses whatever's currently in the form, even
   unsaved.
6. **Issue a command.** From the Zugmeldebuch page for your configuration, open the
   command modal, fill in sections a–f, and send. The train driver's phone receives an
   SMS PIN; they confirm at the public `/zlb/befehl` page (no login required — the PIN
   itself is the authentication) within the configured validity window.

## Reference

- **Zugmeldebuch** (train movement log) and **Fernsprechbuch** (telephone log): both
  under Settings → Infrastructure → Zugleitbetrieb (ZLB), export to PDF individually or
  as a full book.
- **Command reasons**: configurable list under the same section — define why a command
  was issued (used in the PDF and for reporting).
