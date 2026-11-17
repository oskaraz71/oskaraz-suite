# oDiagnostic 0.1.0

Joomla 6 administravimo komponentas `com_oskarazdiagnostics`. Naudoja esamą Oskaraz diagnostikos ikoną ir Suite kortelę. Suite integracijos versija: 0.4.11.

## Įdiegimas

1. Pasidarykite svetainės ir DB kopiją. Pirmą diegimą atlikite bandomojoje kopijoje.
2. Joomla plėtinių diegimo lange įkelkite `com_oskarazdiagnostics-0.1.0.zip`.
3. Įkelkite `com_oskarazsuite-0.4.11.zip`, jei norite atnaujinto sitemap aptikimo ir diagnostikos mygtuko apsaugos.
4. Komponentai → oDiagnostic. „Suite“ kortelė pasirodo per esamą ModuleRegistry.

Reikia PHP 8.3+, cURL, DOM, SimpleXML, mbstring, Joomla 6 ir MySQL/MariaDB su InnoDB. Diegimo patikra praneša apie trūkstamus PHP modulius. Komponentas neįdiegiamas į viešą svetainę automatiškai.

## Funkcijos

- Vieno viešo URL galutinio HTML ir HTTP atsako patikra: title, visas head meta sąrašas, robots / Googlebot / X-Robots-Tag, canonical, Open Graph, Twitter, html lang, hreflang, H1 ir JSON-LD sintaksė.
- Aptinka tuščias pagrindines žymas, pasikartojančias žymas, noindex, prieštaringas robots direktyvas, netaisyklingą JSON-LD.
- Sitemap adresai iš robots.txt ir įprastų failų; dinaminis OSMap adresas palaikomas. XML tikrinamas atskiru veiksmu. Sitemap indeksai atskiriami nuo puslapių sąrašų.
- Iki 50 URL partija, vienas puslapis užklausoje, 600 ms tarpas, sustabdymas po dabartinės užklausos. Galima pakeisti eilę kitais adresais. Dublikatų palyginimas apima tik partiją. XML sesijoje saugoma iki 500 unikalių adresų, rodomas viso XML įrašų skaičius.
- Joomla straipsnių ir viešosios svetainės meniu naršyklės pavadinimo bei meta aprašymo redagavimas. Sąrašas po 30 įrašų su paieška.
- Rankinė pakeitimų peržiūra, optimistinis konfliktų tikrinimas, Joomla checkout apsauga, transakcija, istorija ir grąžinimas.
- Pasiūlymas iš esamo straipsnio teksto (be AI, pirmi 180 simbolių). Nei tekstas, nei puslapis nesiunčiami AI tiekėjams.
- Iki 100 URL ataskaitų kiekvienam administratoriui (istorijoje rodomos 20), paskutinės patikros JSON eksportas.

## Integracija su Open Graph

Esamas `oskarazopengraph` įskiepis jau naudoja straipsnio `metadesc`; jei tuščia — straipsnio tekstą. oDiagnostic naujų OG žymų neįterpia. Socialinis pavadinimas šiame įskiepyje lieka straipsnio antraštė, todėl naršyklės pavadinimo pakeitimas nebūtinai pakeis og:title. Meniu ar šablono prioritetai taip pat gali veikti galutinę išvestį — po išsaugojimo patikrinkite viešą URL.

Suite nebeatlieka klaidingos vien fizinių sitemap failų paieškos: robots.txt deklaraciją rodo kaip „Nurodytas robots.txt“. Tai nėra XML ar Google indeksavimo patvirtinimas. Dashboard neinicijuoja tinklo užklausų.

## Ribos ir sauga

- Tik to paties protokolo, domeno ir prievado anoniminės užklausos; slapukai nepersiunčiami. Tik viešas IPv4; lokaliems / privačių IP serveriams HTTP auditas sąmoningai neleidžiamas. DNS adresas prisegamas cURL užklausai, tikrinamas kiekvienas peradresavimas.
- Iki 3 peradresavimų, iki 10 s vienai užklausai, iki 3 MB atsako. Svetainės robots.txt rodoma, bet išsamus User-agent taisyklių interpretavimas šioje versijoje neatliekamas. Tai administratoriaus užsakytos diagnostinės patikros, ne neribotas svetainės skenavimas.
- Reikia `core.manage` komponentui. Rašymui papildomai `core.edit` ir straipsnio ACL (arba edit.own); meniu redagavimas pirmoje versijoje tik com_menus administratoriams. Visi veiksmai su POST/CSRF žetonu.
- Išsaugojimas keičia tik title/description laukus bei straipsnio modified/modified_by. Nenaudojamas visas native model save, todėl trečiųjų šalių content-save įvykiai nepaleidžiami; pakeitimai registruojami oDiagnostic istorijoje. Neleidžiama perrašyti atidarytų įrašų. Išorinę CDN talpyklą prireikus išvalyti atskirai.
- JSON-LD tikrinama sintaksė, ne visos Schema.org taisyklės. Canonical ir vaizdų tiksliniai URL papildomai netikrinami. JavaScript nevykdomas. „Nerasta“ ir „nepavyko patikrinti“ nėra sutapatinami.
- Tiesioginis SP Page Builder / JEvents laukų redagavimas, OG laukų individualūs override, AI integracija, pilnas svetainės crawl, Search Console API ir suplanuotos patikros dar neįtraukti.
- Pašalinant komponentą ištrinamos jo ataskaitų ir istorijos lentelės; Joomla turinio metaduomenys paliekami.

## Build

Iš projekto šaknies (PHP CLI turi būti PATH):

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\audit-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId diagnostics
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId diagnostics -Version 0.1.0 -NoOpen
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot C:\Projektai\oskaraz-suite -ProductId osuite -Version 0.4.11 -NoOpen
```

Rezultatai: `dist/standalone`. Esami build skriptai nekeisti, įjungtas `diagnostics` įrašas products.json.

## Patikra

```powershell
php tests/diagnostics/analysis.php
php tests/diagnostics/joomla.php C:\kelias\iki\Joomla-6.2.0
```

Antras testas naudoja Joomla bibliotekas ir atminties SQLite, ne svetainės configuration.php ar tikrą DB. Tikrinami MVC provider, teisės, istorijos transakcija, grąžinimas, užrakintų ir pasikeitusių įrašų apsauga. MySQL FOR UPDATE SQLite testuose pašalinamas adapteriu, todėl realus MySQL lygiagrečių užklausų užrakinimas šiuo testu nepatvirtinamas.

Naršyklės testai: `tests/diagnostics/render.php` sugeneruoja demonstracinius HTML į pasirinktą katalogą (nukopijuoti media/ į media/com_oskarazdiagnostics/), `tests/diagnostics/ui.cjs` naudoja Playwright ir Edge. Tai šablono ir sąveikos testas, ne pilnas diegimas į veikiančią Joomla.

Po diegimo į bandomąją svetainę: patikrinti pagrindinio URL auditą, OSMap XML, vieną straipsnio aprašymo pakeitimą ir grąžinimą, vartotoją be redagavimo teisių, galutinį HTML bei Suite kortelę.
