# Point Skeleton

Keep framework and template-library integrations within their published APIs. Keep storage private and use isolated temporary databases when testing. Run composer check before updating the release report. Record individually executed quality checks and unresolved compatibility questions.

## Reguli de Securitate (Semgrep & CodeQL)
- Înainte de a marca orice task de programare drept finalizat, verifică securitatea codului nou sau modificat.
- Dacă ai acces la tool-ul MCP `semgrep` sau la CLI-ul `semgrep`, rulează o scanare pe fișierele modificate (`semgrep scan --config auto <fisiere>`).
- Dacă utilizatorul cere un audit complet sau modificările ating zone critice (autentificare, autorizare, interogări SQL, parsare fișiere, execuție comenzi), rulează și analiza `codeql` dacă este disponibilă local.
- Remediază orice vulnerabilitate detectată înainte de a prezenta răspunsul final și asigură-te că testele proiectului trec.
