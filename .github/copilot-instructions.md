# Oskaraz Suite Development Rules

## Always

- Continue from current project state.
- Never recreate existing architecture.
- Never replace working code without reason.
- Prefer improving existing files.
- Follow Joomla 6 MVC.
- Use ModuleRegistry for Dashboard modules.
- Use DashboardHelper for environment information.

---

## UI

Reference design:

```
docs/component_preview.png
```

Implement this design.

Do not redesign it.

---

## Coding

- PSR-12
- PHP 8.3+
- Namespace required
- Strong typing
- Clean architecture

---

## Git

One Sprint = One Commit

Never restart completed Sprint.

---

## Dashboard

Dashboard must remain modular.

Every new module is registered only in ModuleRegistry.

Dashboard should automatically render modules.

Never hardcode module cards.

---

## Project Goal

Create a professional Joomla platform named Oskaraz Suite.