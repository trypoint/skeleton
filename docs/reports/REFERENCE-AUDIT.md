# Reference audit

Read-only working trees under the reference directory. Tags below are the highest visible stable tags from the examined checkouts, supplemented with the published Point release tags. All seven Composer manifests declare MIT. No reference implementation was copied.

| Reference | Branch and exact audited HEAD | Stable tag | Implemented patterns observed |
|---|---|---|---|
| Official Slim Skeleton | main `0ef01549870b3234a3a9f602904a39c3ed73f44c` | 4.5.0 | Slim PSR-7, PHP-DI, Monolog, application/domain/infrastructure layers, in-memory user repository, session middleware and JSON actions |
| Odan Slim 4 Skeleton | master `62141d4ef297680a186b50fca4829d9fcc281d12` | 0.30.3 | Slim and Nyholm, explicit PHP-DI config and middleware, home actions, exception handling, environment-specific PHP configuration, static analysis and HTTP tests |
| Samuel Slim Starter | master `43482eb1e19422abc78cf05fb90be53110d4a298` | 4.0.1 | CakePHP query builder and validation, PHP views, CORS and exception middleware, migrations and request-level tests |
| Samuel Slim Example Project | master `11dbf6883f8c9636ddedb7371fd76de4a8d4840b` | 4.0.2 | Adds modular user workflows, session and authorization middleware, password recovery, verification, Symfony Mailer and login event records |
| Samuel Slim API Starter | master `fa5ee92642d654d2a55d6f5604c522a8fdd98da2` | 4.0.0 | JSON actions, CORS tests, CakePHP database and validation, migrations and seeding |
| Point Framework | main `9cad6761a19bb10183d49d97981a06e07a58a7cd` | 0.1.0 | AppFactory, SimpleContainer, FastRoute, PSR-7/15/17, configurable middleware and base-path routing |
| Point PHP View | main `841158a21690252bb886c58da4ab3c09d672494e` | 0.1.0 | PHP template layouts, snippet sections, contextual escaping, PSR response rendering and optional middleware |

Locked Point release commit is `762716d572d883b4f7eaeec6058c389724ec39d8`. Locked PHP View commit is the audited HEAD. Slim deployment guides and optional container integrations are guidance or extension points. Their presence does not establish successful deployment on the target hosts. The starter borrows explicit composition and HTTP-level verification as design ideas.

Lithe CSS has local alpha distributions under `dist/`. Upstream release provenance and a distribution license were not verified for those assets. The starter ships its own minimal CSS.

Reference transitive trees, complete middleware order and every security flow were not exhaustively audited. The alpha benchmark uses the official and Odan dependency sets with matched handlers, plus a bare Point baseline. See [measurements and limitations](PERFORMANCE-REPORT.md).
