# Oskaraz Suite

**Oskaraz Suite** – modulinė Joomla 6 platforma, skirta profesionaliam svetainių administravimui, SEO, saugumui, komunikacijai ir diagnostikai.

---

# Projekto tikslas

Sukurti vieningą administravimo aplinką, kurioje visi Oskaraz plėtiniai veiktų kaip viena sistema.

Projektas kuriamas naudojant:

- Joomla 6.x
- PHP 8.3+
- MVC
- PSR-12
- GitHub
- PowerShell Build System

---

# Projekto struktūra

```
oskaraz-suite/

├── .github/
│   └── copilot-instructions.md
│
├── build/
│   └── build.ps1
│
├── docs/
│   ├── ARCHITECTURE.md
│   ├── CHANGELOG.md
│   ├── DECISIONS.md
│   ├── PROJECT_STATUS.md
│   ├── ROADMAP.md
│   └── component_preview.png
│
├── packages/
│   ├── component/
│   │   └── com_oskarazsuite
│   │
│   ├── library/
│   │   └── lib_oskarazsuite
│   │
│   ├── plugins/
│   │
│   └── package/
│       └── pkg_oskarazsuite
│
├── dist/
│
└── README.md
```

---

# Komponentai

## Oskaraz Suite

Pagrindinis administravimo komponentas.

Funkcijos:

- Dashboard
- Modulių registras
- Sistemos būsena
- Greiti veiksmai
- Atnaujinimų valdymas

---

## Open Graph

System Plugin

Funkcijos:

- Open Graph
- Twitter Cards
- Canonical URL
- Social Preview

---

## Communication

Komponentas skirtas:

- narių komunikacijai
- kampanijoms
- priminimams
- el. pašto siuntimui

---

## oSecurity

Administrator Component

Funkcijos:

- Failų vientisumo tikrinimas
- Įsilaužimų stebėsena
- Kenkėjiško kodo paieška
- Saugumo rekomendacijos
- Atsarginių kopijų amžiaus perspėjimai
- Tik skaitantis kopijų skeneris (`tools/osecurity`)

Išsamus komponento veikimo, saugaus naudojimo ir apribojimų aprašymas: [`docs/OSECURITY-LT.md`](docs/OSECURITY-LT.md).

---

## SEO

System Plugin

Funkcijos:

- Meta analizė
- Schema.org
- Robots
- Sitemap
- SEO diagnostika

---

## Diagnostics

Komponentas skirtas:

- PHP
- Joomla
- Serverio
- Teisių
- Konfigūracijos diagnostikai

---

# Dashboard

Dashboard yra pagrindinis Oskaraz Suite valdymo centras.

UI etalonas:

```
docs/component_preview.png
```

Dashboard nekuriamas iš naujo.

Visi pakeitimai atliekami tik pagal šį maketą.

---

# Modulių registras

Visi moduliai registruojami tik:

```
ModuleRegistry
```

Dashboard automatiškai sugeneruoja modulių korteles.

Jokių hardcodintų kortelių.

---

# Development

## Branch

```
main
```

---

## Sprintai

Vienas sprintas = vienas Git commit.

Po kiekvieno sprinto:

- Commit
- Push
- Build
- Test

---

# Build

PowerShell

```
cd build
.\build.ps1
```

Rezultatas:

```
dist/
```

---

# Kodavimo standartai

- Joomla 6 MVC
- PHP 8.3+
- Namespace
- PSR-12
- Viena atsakomybė klasei
- Jokio dubliuojamo kodo

---

# Versijavimas

Semantinis versijavimas.

Pavyzdys:

```
0.4.0
0.5.0
0.6.0
1.0.0
```

---

# Licencija

GNU GPL v2 arba naujesnė.

---

# Autorius

**Oskaras Jankauskas**

https://oskaraz.lt
