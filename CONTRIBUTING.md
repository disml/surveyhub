# Contributing to SurveyHub

## Branching Strategy
- `main` — stable, reviewed code only
- `backend/erisa` — backend PHP logic
- `frontend/dorinha` — CSS, JS, UI
- `database/dsim` — schema, migrations
- `design/eno` — docs, wireframes, assets

## Commit Guidelines
- Keep messages short and imperative: `add login page`, `fix null error`
- One logical change per commit
- Never commit directly to `main`

## Code Style
- PHP: PSR-12, no short tags
- CSS: BEM-ish, use CSS variables only
- JS: ES6+, jQuery for DOM
- Always use PDO prepared statements

## Pull Requests
- At least one reviewer (Florian) before merge
- All branches must be up to date with main before PR

## Team
| Name | GitHub | Role |
|---|---|---|
| Florian Shkurta | florianshkurta-web | Project Manager |
| Eno Hoxha | EnoHxh | Analyst / Designer |
| Erisa Sinani | erisa12s | Backend Developer |
| Dorina Hysko | dorinahysko | Frontend Developer |
| Dorjan Kasamaj | dsim | Database Admin |
