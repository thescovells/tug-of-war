# Tug of War — Strategic Alignment & Longitudinal Delphi Survey Tool

**Tug of War** is an open-source, multi-tenant strategic alignment survey and 2D matrix analytics tool built by [TheScovells](https://scovell.xyz/).

> **The Unscrapable Insight:** Leadership teams almost always think they are aligned—until you ask everyone privately to choose between two real trade-offs. Tug of War surfaces hidden divergence across departments and tracks whether your strategy workshops actually move the room closer together over time.

- **Live App:** [scovell.xyz/tug-of-war](https://scovell.xyz/tug-of-war/)
- **All Tools:** [scovell.xyz/tools-database](https://scovell.xyz/tools-database/)
- **Source Code License:** GPL 3.0
- **Written & Visual Content License:** CC BY-SA 4.0

---

## Key Features

- **Bipole Semantic Differential Scales (-2 to +2):** Force real strategic trade-offs with randomized question ordering and optional 3-point epistemic certainty weighting (Gut Feel / Moderately Sure / Highly Confident).
- **2D Quadrant Matrices & Convex Hulls:** Pair any two rating scales into custom 2D quadrant matrices, filter by profiling dimensions (Role, Department, Tenure) with automatic anonymity masking (`< 3` respondents), and inspect sub-group Convex Hulls.
- **Longitudinal Delphi Waves:** Deploy the same survey structure across multiple Waves and visualize directional convergence arrows and Consensus Shift ($\Delta SD$) over time.
- **Manual Builder & Transactional CSV Import:** Create surveys interactively or import Profiling, Rating, and Matrix CSVs, with automatic schema locking once responses arrive.
- **Passwordless Magic Links:** Frictionless email magic links with strict `/tug-of-war/` cookie isolation (`tug_of_war_session`) and CSRF protection.

---

## API Overview

Endpoints under `/tug-of-war/api/`:
- `api/request_magic_link.php` — Passwordless Magic Link sign-in.
- `api/create_project_manual.php`, `api/edit_project_manual.php`, `api/import_csv.php`, `api/delete_project.php` — Project & CSV schema management.
- `api/submit_survey.php`, `api/clear_wave_data.php`, `api/delete_wave.php` — Anonymous survey submissions and wave management.
- `api/get_results.php` — Aggregated 1D/2D stats, epistemic weighted means, Consensus Scores, and longitudinal wave comparisons.

Visit `/tug-of-war/api.php` in a browser for full documentation.

---

## Self-Hosting & Deployment

- **Requirements:** PHP 8.1+ (`pdo_mysql`) and MySQL 8.0+ / MariaDB 10.4+.
- **Database Setup:** Execute `table_definitions.sql` to create the 9 `direction_*` tables.
- **Configuration:**
  - Inside `scovell.xyz`, `config.php` automatically loads `../api/db-config.php`.
  - For standalone hosting, copy `config.example.php` to `config.local.php` and define `DB_HOST`, `DB_NAME`, `DB_USER`, and `DB_PASS`.
