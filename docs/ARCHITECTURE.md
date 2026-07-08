# Oskaraz Suite Architecture

## Tikslas

Oskaraz Suite – modulinė Joomla 6 platforma, jungianti kelis komponentus ir sisteminius įskiepius į vieną administravimo aplinką.

---

## Struktūra

```
packages/
│
├── component/
│   └── com_oskarazsuite
│
├── plugins/
│   ├── system/
│   │   ├── oskarazopengraph
│   │   ├── oskarazsecurity
│   │   └── oskarazseo
│
├── library/
│   └── lib_oskarazsuite
│
└── package/
    └── pkg_oskarazsuite
```

---

## Branduolys

Library:

```
Oskaraz\Suite\Core
```

Pagrindinės klasės:

- Application
- Environment
- Version
- Logger
- Installer
- ModuleRegistry

---

## Dashboard

Dashboard yra pagrindinis Oskaraz Suite valdymo centras.

Visi moduliai registruojami tik per:

```
ModuleRegistry
```

Dashboard nenaudoja statinių kortelių.

---

## UI

Etalonas:

```
docs/component_preview.png
```

Joks naujas UI nekuriamas.

Tik įgyvendinamas patvirtintas maketas.

---

## Kodavimo principai

- Joomla 6 MVC
- PHP 8.3+
- PSR-12
- Namespace visur
- Viena atsakomybė klasei
- Jokio dubliuojamo kodo