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
│   │   └── oskarazseo
├── component/
│   ├── com_oskarazsuite
│   └── com_osecurity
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

## oSecurity

`com_osecurity` yra atskiras, Oskaraz Suite Dashboard registruojamas administravimo komponentas. Jo taisyklių branduolys pirmiausia tikrinamas nepriklausomu `tools/osecurity` kopijų skeneriu.

- 0.1.x versijos yra tik skaitančios.
- Kontrolinių sumų bazė nelaikoma nepasirašyta viešame kataloge.
- Automatinio trynimo nėra.
- Būsimas karantinas galimas tik su atsargine kopija ir aiškiu administratoriaus patvirtinimu.

---

## Kodavimo principai

- Joomla 6 MVC
- PHP 8.3+
- PSR-12
- Namespace visur
- Viena atsakomybė klasei
- Jokio dubliuojamo kodo
