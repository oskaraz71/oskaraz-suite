# oKomunikacija 1.4.15: kelios grupės ir atidėtas siuntimas

## Gavėjai

Gavėjų grupės pasirenkamos žymimais laukeliais. Pasirinkus kelias, atrenkami bet kurios pasirinktos grupės nariai. Nepasirinkus grupių, lieka visų tinkamų vartotojų atranka. Blokuotų vartotojų bei administratorių atrankos taisyklės išliko.

Pasikartojantys el. paštai šalinami neatsižvelgiant į raidžių dydį, prieš pritaikant svetainės vartotojų limitą. Papildomai įrašyti adresai taip pat tikrinami prieš bendrą sąrašą. Viename siuntime tas pats adresas įtraukiamas vieną kartą.

## Vienkartinis planuoklio parengimas Joomla

1. Įdiekite **pkg_okomunikacija-1.4.15.zip** kaip atnaujinimą. Tai bendras komponento ir užduoties įskiepio paketas. Esamo komponento neišdiekite.
2. Joomla įskiepiuose įjunkite **Task – oKomunikacija**.
3. Joomla **Sistema → Suplanuotos užduotys / Scheduled Tasks** sukurkite užduotį **oKomunikacija – suplanuotų laiškų siuntimas**.
4. Nustatykite vykdymą kas minutę ir įjunkite užduotį.
5. Užtikrinkite, kad serveryje reguliariai vykdomas Joomla planuoklis. Patikimiausia – serverio cron kas minutę:

```cron
* * * * * /kelias/iki/php /kelias/iki/joomla/cli/joomla.php scheduler:run --all
```

Pakeiskite abu kelius tikrais serverio keliais. Tai serverio nustatymas, ne komanda vietiniame Windows terminale. Jei svetainėje cron jau paleidžia Joomla planuoklį, papildomo kurti nereikia. Joomla „Lazy Scheduler“ priklauso nuo svetainės lankymo ir negarantuoja paleidimo numatytą minutę. Galima naudoti ir Joomla saugaus žiniatinklio paleidimo mechanizmą, jei jis jau parengtas.

Komponentas tikrina, ar įskiepis ir užduotis įjungti; jis negali patvirtinti, kad hostingo cron veikia. Kol užduotis neparengta, planavimas rodo paaiškinimą ir neišsaugo neveiksiančio siuntimo. Įprastas siuntimas dabar veikia ir be įskiepio.

## Naudojimas

Pasirinkite grupes, papildomus adresus ir peržiūrėkite gavėjus. Po peržiūros pasirinkite **Siųsti pasirinktu laiku**, įrašykite datą bei laiką ir spauskite **Patvirtinti siuntimą**.

Laikas įvedamas **Joomla svetainės laiko juostoje**, kuri parodyta šalia lauko. Duomenų bazėje saugomas UTC laikas. Praėjęs arba negaliojantis laikas atmetamas. Gavėjai ir kiekvienam jų paruoštas laiškas užfiksuojami planavimo metu: vėlesni šablono, grupių ar renginio pakeitimai suplanuoto siuntimo nepakeičia. Kintamasis `{today}` taip pat atitinka planavimo dieną.

Siuntimas prasideda per pirmą planuoklio paleidimą po pasirinkto laiko. Vienu paleidimu apdorojama iki 25 laiškų; didesni sąrašai užbaigiami per kitus paleidimus. Administravimo langas gali būti uždarytas.

Skirtuke **Suplanuoti** rodoma tema, laikas, gavėjų skaičius ir būsenos. Galite atšaukti dar nepradėtus laiškus. Jau siunčiamo laiško atšaukti nebegalima. Paprastas komponento naudotojas mato ir atšaukia savo siuntimus, Super User – visus.

Jei procesas nutrūksta po laiško perdavimo pašto serveriui, jo pristatymo baigtis gali būti neaiški. Tokie įrašai lieka „Pradėti / tikrinti“ ir automatiškai nekartojami. Nesėkmingi laiškai taip pat automatiškai nekartojami. Tai apsaugo nuo automatinių dublikatų; pristatymą tikrinkite pagal pašto serverio žurnalą prieš planuodami pakartotinį siuntimą.

## Projekto build

Paleiskite įprastą projekto `build.ps1` ir pasirinkite **oKomunikacija + planuoklis (visas paketas)**, versiją **1.4.15**, tipą **Standalone**.

Arba:

```powershell
cd C:\Projektai\oskaraz-suite
powershell -NoProfile -ExecutionPolicy Bypass -File .\build\build-product.ps1 -ProjectRoot "C:\Projektai\oskaraz-suite" -ProductId communication_full -Version 1.4.15
```

Rezultatas: `dist/standalone/pkg_okomunikacija-1.4.15.zip`. Kartu sukuriami atskiri komponento ir įskiepio ZIP. Bendro paketo versijos atnaujinimo pasirinkimas per build atnaujina ir abiejų jo dalių manifestus.

## Duomenys ir patikra

Pridėta lentelė `#__memberreminders_queue`. Naujo diegimo metu ji sukuriama kartu su kitomis lentelėmis; atnaujinant – pirmą kartą naudojant siuntimo eilę. Senos lentelės ir duomenys nekeičiami. Eilės įrašuose saugomas laiško tekstas ir gavėjų adresai, kaip ir siuntimo istorijoje.

Patikrinti 31 eilės ir gavėjų scenarijai, naudojant tikrą Joomla duomenų bazės biblioteką su atskira SQLite atminties baze bei Joomla programos pakaitalais: grupių sąjunga, dublikatai, limitas, laiko juosta, klaidingos datos, atidėjimas, atšaukimas, teisės, pakartotinis formos pateikimas, persidengiantys vykdytojai, nutrūkęs siuntimas, siuntimo klaidos, transakcijos atšaukimas, paketo dydis ir modelio turinio momentinė kopija. Visi penki administravimo skirtukų PHP šablonai atvaizduoti bandymo aplinkoje be perspėjimų. Patikrinta PHP sintaksė, build ir ZIP manifestai.

Tikras SMTP siuntimas, diegimas gyvoje Joomla, MySQL vykdymas ir hostingo cron nebandyti. Po įdiegimo suplanuokite vieną bandomąjį laišką tik savo adresui ir patikrinkite „Suplanuoti“ bei „Istorija“ būsenas.

Testas projekto šaltiniuose: `tests/communication/queue-and-groups.php`. Jį paleisti su PHP, kuriame įjungti `pdo_sqlite` ir `sqlite3`, ir argumentu perduoti Joomla katalogą. Testas naudoja Joomla bibliotekas, bet ne svetainės konfigūraciją ar duomenų bazę, ir nesiunčia tikrų laiškų.
