# Alpha release candidate decision

| Classification | Decision | Evidence or blocker |
|---|---|---|
| Development snapshot | PASS | Windows PHP 8.4.27 and 8.5.10 passed Composer checks and isolated SQLite setup. Local create-project and Composer start preserve existing configuration and data. |
| Public alpha readiness | PARTIAL | The experimental scope, package metadata, tagged release proposal and both artifacts are prepared. Hosted Windows and Ubuntu CI and public tag-backed Composer resolution remain open. |
| Production readiness | BLOCKED | Real managed hosting, independent security review and production authentication requirements remain open. |

MySQL 9.7.0 and MariaDB 11.4.10 passed local verification alongside SQLite. Nginx HTTPS covered both hosting layouts. Apache HTTPS covered configurable DocumentRoot. The standard project is independent of Point Installer. The hosting ZIP contains an optional private copy.

Production account routes remain disabled. The candidate contains a development account example, scoped versioned REST API, and local or optional browser setup. See the [requirements matrix](REQUIREMENTS-MATRIX.md) for all unfinished features.

The candidate started as a source snapshot. GitHub and Git transport returned repository not found for the proposed trypoint/skeleton target. Hosted validation requires a confirmed repository and authorization to push the candidate. The local host has no usable Linux environment. WSL reports virtualization is disabled and no distro is installed. Hosted CI was configured and was not executed. The Packagist Composer metadata endpoint returned HTTP 404. The proposed canonical repository is github.com/trypoint/skeleton. A confirmed remote, approved source commit and successful hosted CI are required before the publication approval gate. Real shared hosting and independent security review are pending.

No tag was created or pushed and nothing was published. See [test evidence](TEST-RESULTS.md), [security gate](SECURITY-REPORT.md) and the [publication packet](PUBLICATION-PACKET.md).
