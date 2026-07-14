# ZLB (Zugleitbetrieb)

Feature code: `inf_train_control` (under `infrastructure_module`).

Train-control-by-phone workflow: dispatchers issue commands (Zugmeldebuch entries)
covering sections a–f, verified via an SMS PIN sent to the train driver, who confirms
via a public (no-login) page at `/zlb/befehl`. Includes a Fernsprechbuch (telephone log)
page and PDF export of both books and individual commands.

Configuration: ZLB station configs and location messages (RelationManagers on
`ZlbConfigurationResource`), SMS provider settings under Settings → Infrastructure →
ZLB.
