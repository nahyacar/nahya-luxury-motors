# Documentation Index

All project documentation is written in **English** and stored as Markdown with a print-ready HTML twin.

| # | Document | Markdown | Printable HTML |
|---|---|---|---|
| 1 | **Software Requirements Specification** — scope, actors, 53 functional and 12 non-functional requirements, use cases, localisation, interfaces, acceptance criteria | [SRS.md](01-requirements/SRS.md) | [SRS.html](01-requirements/SRS.html) |
| 2 | **System Design** — architecture, ERD, normalisation, indexes, advanced SQL objects, i18n design, UML models, API design, security, UI design | [Design.md](02-design/Design.md) | [Design.html](02-design/Design.html) |
| 3 | **Test Plan** - strategy, environment, 37 automated tests, 40 manual cases, traceability matrix, SQL object verification | [TestPlan.md](03-testing/TestPlan.md) | [TestPlan.html](03-testing/TestPlan.html) |
| 4 | **Final Report** — abstract, methodology, implementation, database, API, testing, challenges, future work, conclusion | [FinalReport.md](04-final-report/FinalReport.md) | [FinalReport.html](04-final-report/FinalReport.html) |
| 5 | **Presentation** — 13-slide HTML deck (arrow keys to navigate, print to PDF) | — | [Presentation.html](05-presentation/Presentation.html) |
| 6 | **API contract** — OpenAPI 3.0 | [openapi.yaml](api/openapi.yaml) | [Swagger UI](api/index.html) |
| 7 | **Postman collection** — end-to-end requests with automatic token capture | [collection.json](postman/Nahya_Luxury_Motors.postman_collection.json) | — |
| 8 | **Image attribution (internal licensing record)** — sources and licences of the vehicle photographs; not shown in the public UI | [IMAGE_CREDITS.md](05-credits/IMAGE_CREDITS.md) | — |

## UML and ERD sources

PlantUML sources live in [`02-design/diagrams/`](02-design/diagrams); rendered SVGs live in [`02-design/images/`](02-design/images).

| Diagram | Source | Rendered |
|---|---|---|
| Use Case | `use-case.puml` | `use-case.svg` |
| Class | `class.puml` | `class.svg` |
| ERD | `erd.puml` | `erd.svg` |
| Sequence — login | `sequence-login.puml` | `sequence-login.svg` |
| Sequence — sale | `sequence-sale.puml` | `sequence-sale.svg` |
| Activity — car lifecycle | `activity-lifecycle.puml` | `activity-lifecycle.svg` |
| Component | `component.puml` | `component.svg` |
| Deployment | `deployment.puml` | `deployment.svg` |

To edit a diagram, change the `.puml` file and render it with PlantUML, or paste it into <https://www.plantuml.com/plantuml>.

## Rebuilding the printable HTML

```bash
php tools/build_docs.php
```

## Viewing Swagger UI

```bash
php -S 127.0.0.1:8200 -t docs/api
```

Then open <http://127.0.0.1:8200>. The Swagger assets are vendored locally, so no internet connection is required.
