# oPranešimai 0.1.0

Pirmoji bandomoji Oskaraz Suite pranešimų ir kvietimų PWA versija. Administratorius siunčia Joomla narių grupėms. Nariai perskaito ir, jei paprašyta, pasirenka „Taip“ arba „Ne“. Tarpusavio pokalbių, laisvo teksto atsakymų ir SMS nėra.

## Galimybės

- Nario dėžutė, neskaitytų pranešimų skaičius ir kvietimų filtras; ankstesnių įrašų puslapiai po 30.
- Kelios gavėjų grupės. Vienas gavėjas pagal Joomla paskyros ID įtraukiamas vieną kartą; užblokuoti nariai neįtraukiami. Iki 5000 aktyvių gavėjų vienam siuntimui.
- Pranešimai be atsakymo arba kvietimai su „Taip / Ne“. Perskaitymas ir atsakymas fiksuojami atskirai. Atsakymą galima pakeisti; saugoma dabartinė reikšmė ir jos laikas, ne visa pakeitimų istorija.
- Administratoriaus naujausių 100 siuntimų sąrašas, gavėjų lentelė ir CSV eksportas: visi gavėjai arba tik atsakę „Taip“. Datos CSV faile UTC, sąsajoje — įrenginio laiku.
- Įdiegiama PWA ir bendri telefono perspėjimai per Web Push. Dėžutė veikia ir neįjungus telefono perspėjimų.
- Suite 0.4.9 papildyta oPranešimų kortele. Sprendimo Kodas logotipas ir esamų produktų funkcijos nekeičiami.

## Projekto atnaujinimas ir build

Visus atnaujinimo rinkinio failus išskleiskite į tą patį katalogą. Paleiskite jame:

```powershell
powershell -NoProfile -ExecutionPolicy Bypass -File .\Atnaujinti-oPranesimus-0.1.0.ps1
```

Numatytasis projektas: `C:\Projektai\oskaraz-suite`. Kitam projektui nurodykite `-ProjectRoot "D:\Projektai\oskaraz-suite"`.

Skriptas patikrina šaltinių ZIP SHA-256 ir visų keičiamų projekto failų ankstesnes kontrolines sumas. Jei failas jau pakeistas kitur, sustoja prieš rašymą. Ankstesni failai išsaugomi projekto `backups` kataloge. Pakartotinis to paties atnaujinimo paleidimas saugus: jau atitinkantys failai praleidžiami. Skriptas negali garantuoti viso perkėlimo atominės operacijos nutrūkus maitinimui ar įvykus disko klaidai; tokiu atveju naudokite atsarginę kopiją.

Perkėlus šaltinius, abi instaliacijos sukuriamos automatiškai. Vėliau projekto šaknyje:

```powershell
.\build.ps1
```

Pasirinkite **oPranešimai + telefono perspėjimai (visas paketas)** ir versiją. Tiesioginė komanda dabartinei versijai:

```powershell
.\build\build-product.ps1 -ProjectRoot $PWD.Path -ProductId notifications_full -Version 0.1.0
```

Naujai versijai, kai jau pakeisti šaltiniai:

```powershell
.\build\build-product.ps1 -ProjectRoot $PWD.Path -ProductId notifications_full -Version 0.1.1 -UpdateManifestVersion
```

Tai atnaujina komponento, planuoklio ir paketo manifestų versijas. Keičiant PWA statinius failus taip pat atnaujinkite `media/app/sw.js` talpyklos identifikatorių ir matomą versiją `index.html`.

Rezultatai: `dist\standalone\pkg_opranesimai-0.1.0.zip` ir `dist\standalone\com_oskarazsuite-0.4.9.zip`.

## Joomla diegimas

1. Pirmiausia naudokite bandomąją svetainės kopiją. Įprastame Joomla plėtinių diegiklyje įdiekite **pkg_opranesimai-0.1.0.zip**. Jo viduje yra komponentas ir užduoties įskiepis.
2. Norėdami kortelės Suite centre, įdiekite **com_oskarazsuite-0.4.9.zip**. Tai jūsų dabartinių 0.4.8 šaltinių kopija, papildyta viena produkto kortele ir jos piktograma.
3. Joomla komponentuose atverkite **oPranešimai**, tuomet **Atverti pranešimų dėžutę**. Dėžutės adresas: `https://jusu-svetaine.lt/media/com_opranesimai/app/index.html`. Jei Joomla yra pakatalogyje, jį palikite adrese.
4. Prisijunkite svetainės paskyra. Administratoriaus ir svetainės sesijos gali būti atskiros. Siuntimo valdikliai rodomi paskyroms, turinčioms `core.manage` teisę komponentui. Paprastiems nariams jos nesuteikite. Nariui pakanka aktyvios Joomla paskyros ir įtraukimo į gavėjus.
5. Pasirinkite grupes, temą, tekstą ir, jei reikia, atsakymo prašymą. Pirmam bandymui naudokite tik bandomųjų paskyrų grupę.

Minimali diegiklio patikra: Joomla 5.3+, PHP 8.2+, mbstring; duomenų bazė MySQL / MariaDB. Sąsaja lietuviška. Tikslinėje Joomla 6 svetainėje dar būtinas realus diegimo bandymas.

## Perspėjimai telefone

1. Svetainė turi veikti per **HTTPS** su patikimu sertifikatu. Už tarpinio serverio Joomla turi teisingai atpažinti HTTPS. API leidžia HTTP tik localhost kūrimo aplinkai.
2. PHP turi turėti **OpenSSL, cURL, mbstring** ir Joomla komplektuojamą **Lcobucci JWT** biblioteką. Atskiro Composer diegimo nereikia. Windows serveryje OpenSSL turi turėti galiojantį konfigūracijos failą.
3. Joomla bendruose nustatymuose įrašykite galiojantį siuntėjo el. paštą. Jis naudojamas Web Push paslaugų kontaktui; el. laiškai šiuo komponentu nesiunčiami.
4. Dėžutėje administratoriaus paskyra spauskite **Parengti telefono pranešimus**. Tam reikia komponento `core.admin` teisės. Privatus VAPID raktas sukuriamas vieną kartą ir lieka Joomla duomenų bazėje.
5. Įjunkite įskiepį **Task – oPranešimai**. Joomla **Sistema → Planuojamos užduotys** sukurkite užduotį **oPranešimai: telefono pranešimai**, vykdomą kas minutę. Naudokite savo prieglobos serverio cron Joomla planuokliui paleisti; vien lankytojų užklausomis grindžiamas paleidimas negarantuoja laiku veikiančio pristatymo.
6. Telefone atverkite dėžutę. Android naršyklėje naudokite diegimo pasiūlymą arba naršyklės meniu. iPhone: Safari → Bendrinti → Pridėti prie pradžios ekrano; atverkite įdiegtą programėlę. iOS Web Push reikalinga bent 16.4 ir įdiegta pradžios ekrano programėlė.
7. Programėlėje prisijunkite ir spauskite **Įjungti pranešimus**. Leidimą duoda pats narys. Vienai paskyrai leidžiami iki 5 įrenginių.

Pranešimas dėžutėje atsiranda iš karto po įrašymo; atverta dėžutė atsinaujina kas 15 sekundžių. Uždarytai programėlei perspėjimą pristato planuoklis ir naršyklės Web Push paslauga. Vienas planuoklio paleidimas apdoroja iki 25 įrenginių, ne ilgiau kaip maždaug 25 sekundes. Didesnė auditorija pristatoma dalimis. Įjungtas telefono energijos taupymas, ryšys ar OS nustatymai gali paveikti pristatymą. Tai nėra garantuoto skubaus pristatymo kanalas.

Palaikomi Google/Chrome, Mozilla/Firefox, Apple ir Windows pranešimų paslaugų HTTPS adresai. Pranešimų turinys šioms paslaugoms nesiunčiamas — siunčiamas tuščias signalas, o telefone rodoma bendra žinutė „Gavote naują pranešimą“. Perspėjimas galioja 5 minutes; neperskaitytas pranešimas lieka Joomla dėžutėje. Naują įrenginį prijungus po siuntimo, ankstesni perspėjimai jam nebekuriami, bet ankstesnius pranešimus galima skaityti dėžutėje.

## Saugumo ribos

- Esamas Joomla prisijungimas ir jo MFA, jei įjungta. PWA nekuria atskiro slaptažodžio ar viešo anoniminio siuntimo kanalo.
- Kiekviena API užklausa patikrina aktyvią paskyrą. Kiekvieno pranešimo skaitymas ir atsakymas susiejami su prisijungusio gavėjo ID. Administratorius mato savo siuntimų rezultatus, pagrindinis administratorius — visus.
- Keitimai priimami tik POST užklausomis su Joomla CSRF žetonu. Veiksmų ribojimas pagal sesiją ir siuntimų ribojimas pagal paskyrą. Tai nepakeičia prieglobos apsaugos nuo didelio srauto ar Joomla prisijungimo apsaugos.
- Pranešimų tekstas pateikiamas kaip tekstas, ne vykdomas HTML. CSV langeliai apsaugoti nuo įprastos skaičiuoklės formulių injekcijos. SQL parametrai cituojami arba verčiami skaičiais.
- Tik leistinų Web Push paslaugų HTTPS adresai, be peradresavimų; TLS sertifikatai tikrinami.
- Service worker talpina tik viešus programėlės failus. API, žetonai ir žinutės netalpinami neprisijungus. Jau atvertas turinys gali likti įrenginio operatyviojoje atmintyje, kol uždaromas puslapis ar atsijungiama.
- DB ir jos atsarginėse kopijose yra žinutės, gavėjai, atsakymai, įrenginių prenumeratos ir privatus VAPID raktas. HTTPS šifruoja ryšį; tai nėra galutinis šifravimas tarp siuntėjo ir gavėjo. Prieigos prie serverio, kopijų apsauga ir duomenų saugojimo terminai lieka svetainės valdytojo atsakomybė. Šioje versijoje automatinio senų įrašų valymo nėra.
- Pašalinus komponentą pašalinamos ir jo lentelės. Prieš pašalinimą išsaugokite reikalingus dalyvių sąrašus bei DB kopiją.

## Patikros

Atliktos PHP ir JavaScript sintaksės, Joomla klasių suderinamumo, izoliuotos duomenų bazės logikos, API teisių ir CSRF, VAPID parašo, pakartotinių pristatymų ir manifestų / ZIP struktūros patikros. Sąsaja peržiūrėta kompiuterio ir telefono pločio ekranuose su demonstraciniais duomenimis; kelios grupės pažymimos kartu.

Automatiniai PHP bandymai naudoja izoliuotą SQLite duomenų bazę ir Joomla 5.3.4 bibliotekas, neskaito svetainės konfigūracijos, nekeičia veikiančios svetainės ir nesiunčia tikrų pranešimų. Tikros Joomla 6 instaliacijos, MySQL migracijos ir Android / iPhone Web Push pristatymo bandymo šioje aplinkoje neatlikta. Prieš siųsdami nariams patikrinkite tai su dviem bandomosiomis paskyromis: gavėju ir kitu nariu, neturinčiu prieigos prie kvietimo.

Testai projekto kataloge `tests/notifications`: `services.php`, `api.php`, `compatibility.php`. Pirmas jų argumentas — vietinės Joomla kopijos kelias. Reikalingi CLI plėtiniai: pdo_sqlite, sqlite3, openssl, mbstring, curl.

Pavyzdys, jei šie plėtiniai jau įjungti PHP CLI:

```powershell
php tests/notifications/services.php C:/laragon/www/Barberis
php tests/notifications/api.php C:/laragon/www/Barberis
php tests/notifications/compatibility.php C:/laragon/www/Barberis
```

Web Push šaltiniai: [RFC 8292 — VAPID](https://www.rfc-editor.org/rfc/rfc8292), [MDN — PushEvent.data](https://developer.mozilla.org/en-US/docs/Web/API/PushEvent/data), [WebKit — Web Push iOS / iPadOS](https://webkit.org/blog/13878/web-push-for-web-apps-on-ios-and-ipados/).
