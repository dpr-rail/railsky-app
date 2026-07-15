# ZLB (Zugleitbetrieb)

Feature code: `inf_train_control` (under `infrastructure_module`).

Train-control-by-phone workflow: dispatchers log train movements (Zugmeldebuch entries)
with Fahrerlaubnis/Ankunft/Verspätung/Abfahrt messages exchanged between stations.
Includes a Fernsprechbuch (telephone log) page and PDF export of both books.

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
   entries cover.
5. **Log train movements.** From the Zugmeldebuch page for your configuration, add
   entries and record the Fahrerlaubnis/Ankunft/Verspätung/Abfahrt messages per station.

## Reference

- **Zugmeldebuch** (train movement log) and **Fernsprechbuch** (telephone log): both
  under Settings → Infrastructure → Zugleitbetrieb (ZLB), export to PDF individually or
  as a full book.
